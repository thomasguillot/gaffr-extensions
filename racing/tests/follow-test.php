<?php
/**
 * Tests how the entries of a live blog change a table of results.
 *
 * @package gaffr-racing
 */

/**
 * The rules, and a race with Gaffr.
 */
class Gaffr_Racing_Follow_Test extends WP_UnitTestCase {

	/**
	 * ID of the next entry.
	 *
	 * @var int
	 */
	private $next = 1;

	/**
	 * Make an entry as Gaffr passes it.
	 *
	 * @param string $kind   Kind without the prefix.
	 * @param string $driver Driver.
	 * @param string $value  Value.
	 * @return array
	 */
	private function entry( $kind, $driver = '', $value = '' ) {
		return array(
			'id'     => $this->next++,
			'kind'   => 'racing-' . $kind,
			'player' => $driver,
			'value'  => $value,
		);
	}

	/**
	 * Make rows from names, or from arrays that have more.
	 *
	 * @param array ...$rows Names or rows.
	 * @return array[]
	 */
	private function rows( ...$rows ) {
		return array_map( static fn( $row ) => is_array( $row ) ? $row : array( 'name' => $row ), $rows );
	}

	/**
	 * Apply entries.
	 *
	 * @param array[] $rows     Rows.
	 * @param array[] $entries  Entries.
	 * @param bool    $by_class Whether each class is ranked by itself.
	 * @return array Attributes and problems.
	 */
	private function follow( $rows, $entries, $by_class = false ) {
		return gaffr_racing_follow(
			array(
				'rows'         => $rows,
				'groupByClass' => $by_class,
			),
			$entries
		);
	}

	/**
	 * Get the table in short: position or state, name, and what else a row has.
	 *
	 * @param array[] $rows     Rows.
	 * @param array[] $entries  Entries.
	 * @param bool    $by_class Whether each class is ranked by itself.
	 * @param string  ...$keys  More to show.
	 * @return string
	 */
	private function table( $rows, $entries, $by_class = false, ...$keys ) {
		$rows      = $this->follow( $rows, $entries, $by_class )['attributes']['rows'];
		$positions = gaffr_racing_get_positions( $rows, $by_class );
		$lines     = array();
		foreach ( $rows as $index => $row ) {
			$line = ( '' === $positions[ $index ] ? $row['state'] ?? '' : $positions[ $index ] ) . ' ' . $row['name'];
			foreach ( $keys as $key ) {
				$line .= ' ' . ( $row[ $key ] ?? '-' );
			}
			$lines[] = $line;
		}
		return implode( ', ', $lines );
	}

	/**
	 * A car goes to its new place, up or down, and the others move over.
	 */
	public function test_change_of_place() {
		$rows = $this->rows( 'Ann', 'Bob', 'Cy', 'Dee' );
		$this->assertSame( '1 Cy, 2 Ann, 3 Bob, 4 Dee', $this->table( $rows, array( $this->entry( 'overtake', 'Cy', '1' ) ) ) );
		$this->assertSame( '1 Bob, 2 Cy, 3 Ann, 4 Dee', $this->table( $rows, array( $this->entry( 'penalty', 'Ann', 'P3' ) ) ) );
		$this->assertSame( '1 Bob, 2 Ann, 3 Cy, 4 Dee', $this->table( $rows, array( $this->entry( 'incident', 'Ann', '2nd' ), $this->entry( 'penalty', 'Bob' ), $this->entry( 'incident' ) ) ) );
		$this->assertSame( '1 Dee, 2 Cy, 3 Ann, 4 Bob', $this->table( $rows, array( $this->entry( 'overtake', 'Cy', '1' ), $this->entry( 'overtake', 'Dee', '1' ) ) ) );
	}

	/**
	 * Without a driver, or with a place that is not there, nothing changes. The editor
	 * reads why.
	 */
	public function test_nothing_is_guessed() {
		$rows    = $this->rows(
			'Ann',
			'Bob',
			array( 'name' => 'Bob' ),
			array(
				'name'  => 'Dee',
				'state' => 'dnf',
			)
		);
		$entries = array(
			$this->entry( 'overtake' ),
			$this->entry( 'safety-car' ),
			$this->entry( 'overtake', 'Zoe', '1' ),
			$this->entry( 'overtake', 'Bob', '1' ),
			$this->entry( 'overtake', 'Ann' ),
			$this->entry( 'overtake', 'Ann', '9' ),
			$this->entry( 'overtake', 'Dee', '1' ),
		);
		$result  = $this->follow( $rows, $entries );
		$this->assertSame( $rows, $result['attributes']['rows'] );
		$this->assertSame( array( 3, 4, 5, 6, 7 ), array_keys( $result['problems'] ) );
	}

	/**
	 * A driver is found by name, number, both, or as one of a crew.
	 */
	public function test_finds_the_car() {
		$rows = $this->rows(
			array(
				'number' => '8',
				'name'   => 'Quillgate',
				'crew'   => 'Varnholt / Solvane',
			),
			array(
				'number' => '7',
				'name'   => 'Quillgate',
				'crew'   => 'Immerling / Ashgrove',
			),
			array(
				'number' => '11',
				'name'   => 'Varrick &amp; Sons',
			)
		);
		foreach ( array(
			'7'                 => 1,
			'#7'                => 1,
			'No. 7'             => 1,
			'7 Quillgate'       => 1,
			'ashgrove'          => 1,
			'Varrick & Sons'    => 2,
			'11 varrick & sons' => 2,
			'Quillgate'         => 'several',
			'Nobody'            => 'nobody',
			'1'                 => 'nobody',
		) as $text => $found ) {
			$this->assertSame( $found, gaffr_racing_find_row( $rows, (string) $text ), $text );
		}
		$this->assertSame( array( '8 Quillgate', '7 Quillgate', 'Varrick & Sons' ), array_column( gaffr_racing_get_drivers( array( 'rows' => $rows ) ), 'value' ) );
	}

	/**
	 * Every suggestion finds its own row.
	 */
	public function test_suggestions_are_clear() {
		$rows = $this->rows(
			'Ann',
			array(
				'name'   => 'Bob',
				'number' => '4',
			),
			array(
				'name'   => 'Bob',
				'number' => '5',
			),
			array( 'number' => '6' ),
			array( 'name' => '4' )
		);
		foreach ( gaffr_racing_get_drivers( array( 'rows' => $rows ) ) as $subject ) {
			$this->assertIsInt( gaffr_racing_find_row( $rows, $subject['value'] ), $subject['value'] );
		}
	}

	/**
	 * A car that is out goes behind those that run, with its reason.
	 */
	public function test_out() {
		$rows    = $this->rows(
			'Ann',
			'Bob',
			'Cy',
			array(
				'name'  => 'Dee',
				'state' => 'dns',
			)
		);
		$entries = array( $this->entry( 'retirement', 'Bob', 'Gearbox' ), $this->entry( 'disqualification', 'Ann' ) );
		$this->assertSame( '1 Cy -, dnf Bob Gearbox, dns Dee -, dsq Ann -', $this->table( $rows, $entries, false, 'time' ) );
		array_shift( $entries );
		$this->assertSame( '1 Bob, 2 Cy, dns Dee, dsq Ann', $this->table( $rows, $entries ) );
	}

	/**
	 * The mark for the fastest lap goes to one car, and pit stops are counted.
	 */
	public function test_fastest_lap_and_pit_stops() {
		$rows    = $this->rows(
			array(
				'name' => 'Ann',
				'best' => '1:22.0',
				'pits' => '1',
			),
			'Bob'
		);
		$entries = array( $this->entry( 'fastest-lap', 'Bob', '1:21.5' ), $this->entry( 'pit-stop', 'Ann' ), $this->entry( 'pit-stop', 'Bob' ) );
		$rows    = $this->follow( $rows, $entries )['attributes']['rows'];
		$this->assertSame( array( '2', '1' ), array_column( $rows, 'pits' ) );
		$this->assertSame( '1:21.5', $rows[1]['best'] );
		$this->assertSame( array( 1 ), gaffr_racing_get_fastest( $rows ) );
		$rows = $this->follow( $rows, array( $this->entry( 'fastest-lap', 'Ann' ) ) )['attributes']['rows'];
		$this->assertSame( array( 0 ), gaffr_racing_get_fastest( $rows ) );
	}

	/**
	 * Gaps that are no longer true go: those of the cars that changed places, and all of
	 * them behind a new leader. Those of a rally do not come from a leader on the track.
	 */
	public function test_gaps() {
		$rows = array();
		foreach ( array(
			'Ann' => '40:00.0',
			'Bob' => '+1.0',
			'Cy'  => '+2.0',
			'Dee' => '+3.0',
		) as $name => $time ) {
			$rows[] = array(
				'name' => $name,
				'time' => $time,
				'gap'  => 'Ann' === $name ? '' : $time,
			);
		}
		$this->assertSame( '1 Ann 40:00.0 , 2 Cy - -, 3 Bob - -, 4 Dee +3.0 +3.0', $this->table( $rows, array( $this->entry( 'overtake', 'Cy', '2' ) ), false, 'time', 'gap' ) );
		$this->assertSame( '1 Bob - -, 2 Ann - -, 3 Cy - -, 4 Dee - -', $this->table( $rows, array( $this->entry( 'overtake', 'Bob', '1' ) ), false, 'time', 'gap' ) );
		$this->assertSame( '1 Ann 40:00.0 , 2 Bob +1.0 +1.0, 3 Dee +3.0 +3.0, dnf Cy - -', $this->table( $rows, array( $this->entry( 'retirement', 'Cy' ) ), false, 'time', 'gap' ) );
	}

	/**
	 * Each class has its own places, wherever its cars are in the table.
	 */
	public function test_classes() {
		$rows = array();
		foreach ( array(
			'Ann' => 'P',
			'Gus' => 'GT',
			'Bob' => 'P',
			'Hal' => 'GT',
			'Cy'  => 'P',
		) as $name => $class ) {
			$rows[] = compact( 'name', 'class' );
		}
		$this->assertSame( '1 Cy, 1 Gus, 2 Ann, 2 Hal, 3 Bob', $this->table( $rows, array( $this->entry( 'overtake', 'Cy', '1' ) ), true ) );
		$this->assertSame( '1 Ann, 1 Hal, 2 Bob, dnf Gus, 3 Cy', $this->table( $rows, array( $this->entry( 'retirement', 'Gus' ) ), true ) );
		$this->assertArrayHasKey( $this->next, $this->follow( $rows, array( $this->entry( 'overtake', 'Hal', '3' ) ), true )['problems'] );
	}

	/**
	 * A tie stays for the cars that stay together, typed places gained move along, and a
	 * list that starts at another place than 1 keeps its places.
	 */
	public function test_typed_positions() {
		$tie = $this->rows(
			'Ann',
			array(
				'name'     => 'Bob',
				'position' => '=2',
			),
			array(
				'name'     => 'Cy',
				'position' => '=2',
			),
			'Dee'
		);
		$this->assertSame( '1 Dee, 2 Ann, =3 Bob, =3 Cy', $this->table( $tie, array( $this->entry( 'overtake', 'Dee', '1' ) ) ) );
		$this->assertSame( '1 Cy, 2 Ann, 3 Bob, 4 Dee', $this->table( $tie, array( $this->entry( 'overtake', 'Cy', '1' ) ) ) );

		$moved = $this->rows(
			array(
				'name'   => 'Ann',
				'change' => '0',
			),
			array(
				'name'   => 'Bob',
				'change' => '+1',
			),
			array(
				'name'   => 'Cy',
				'change' => '-1',
			)
		);
		$this->assertSame( '1 Cy +1, 2 Ann -1, 3 Bob 0', $this->table( $moved, array( $this->entry( 'overtake', 'Cy', '1' ) ), false, 'change' ) );

		$part = $this->rows(
			array(
				'name'     => 'Ann',
				'position' => '11',
			),
			array(
				'name'     => 'Bob',
				'position' => '12',
			)
		);
		$this->assertSame( '11 Bob, 12 Ann', $this->table( $part, array( $this->entry( 'overtake', 'Bob', '11' ) ) ) );
	}

	/**
	 * The first place is never empty: the next car takes it, whether positions are counted
	 * or typed.
	 */
	public function test_somebody_is_first() {
		$typed = array();
		foreach ( array( 'Ann', 'Bob', 'Cy', 'Dee' ) as $index => $name ) {
			$typed[] = array(
				'name'          => $name,
				'class'         => 'GT',
				'position'      => (string) ( $index + 1 ),
				'classPosition' => (string) ( $index + 1 ),
			);
		}
		foreach ( array( false, true ) as $by_class ) {
			$this->assertSame( '1 Bob, 2 Cy, 3 Dee, dnf Ann', $this->table( $typed, array( $this->entry( 'retirement', 'Ann' ) ), $by_class ) );
			$this->assertSame( '1 Dee, 2 Bob, 3 Cy, dnf Ann', $this->table( $typed, array( $this->entry( 'retirement', 'Ann' ), $this->entry( 'overtake', 'Dee', '1' ) ), $by_class ) );
		}
		$tie = $this->rows(
			'Ann',
			array(
				'name'     => 'Bob',
				'position' => '=2',
			),
			array(
				'name'     => 'Cy',
				'position' => '=2',
			),
			'Dee'
		);
		$this->assertSame( '=1 Bob, =1 Cy, 3 Dee, dsq Ann', $this->table( $tie, array( $this->entry( 'disqualification', 'Ann' ) ) ) );
		$part = $this->rows(
			array(
				'name'     => 'Ann',
				'position' => '11',
			),
			array(
				'name'     => 'Bob',
				'position' => '12',
			)
		);
		$this->assertSame( '11 Bob, dnf Ann', $this->table( $part, array( $this->entry( 'retirement', 'Ann' ) ) ) );
	}

	/**
	 * A car that stopped and was classified keeps a place, right behind the others.
	 */
	public function test_classified_after_a_stop() {
		$rows = $this->rows(
			'Ann',
			'Bob',
			'Cy',
			array(
				'name'     => 'Dee',
				'state'    => 'dnf',
				'position' => '4',
			)
		);
		$this->assertSame( '1 Bob, 2 Ann, 3 Cy, 4 Dee', $this->table( $rows, array( $this->entry( 'overtake', 'Bob', '1' ) ) ) );
		$this->assertSame( '1 Bob, 2 Cy, 3 Dee, dsq Ann', $this->table( $rows, array( $this->entry( 'disqualification', 'Ann' ) ) ) );
		$this->assertSame( '1 Cy, 2 Dee, dnf Bob, dsq Ann', $this->table( $rows, array( $this->entry( 'retirement', 'Bob' ), $this->entry( 'disqualification', 'Ann' ) ) ) );
	}

	/**
	 * Laps, points and intervals go when they are no longer true, and stay otherwise.
	 */
	public function test_values_that_are_no_longer_true() {
		$rows = array();
		foreach ( array(
			array( 'Ann', '304', '25', '' ),
			array( 'Bob', '304', '18', '+1.2' ),
			array( 'Cy', '302', '15', '+2 laps' ),
			array( 'Dee', '302', '12', '+3.4' ),
			array( 'Eve', '301', '10', '+1 lap' ),
		) as $row ) {
			$rows[] = array_filter( array_combine( array( 'name', 'laps', 'points', 'interval' ), $row ) );
		}
		$this->assertSame( '1 Ann 304 -, 2 Cy - -, 3 Bob - -, 4 Dee 302 -, 5 Eve 301 +1 lap', $this->table( $rows, array( $this->entry( 'overtake', 'Cy', '2' ) ), false, 'laps', 'interval' ) );
		$this->assertSame( '1 Ann 304 -, 2 Bob 304 +1.2, 3 Dee 302 -, 4 Cy 302 -, 5 Eve 301 -', $this->table( $rows, array( $this->entry( 'overtake', 'Dee', '3' ) ), false, 'laps', 'interval' ) );
		$this->assertSame( '1 Ann 304 -, 2 Bob 304 +1.2, 3 Dee 302 -, 4 Eve 301 +1 lap, dsq Cy 302 -', $this->table( $rows, array( $this->entry( 'disqualification', 'Cy' ) ), false, 'laps', 'interval' ) );
	}

	/**
	 * Points of a part of the cars would be read as right, so all of them go at once. They
	 * stay when nobody with points has moved.
	 */
	public function test_points() {
		$rows = array();
		foreach ( array(
			'Ann' => '25',
			'Bob' => '18',
			'Cy'  => '15',
			'Dee' => '',
			'Eve' => '',
		) as $name => $points ) {
			$rows[] = array_filter( compact( 'name', 'points' ) );
		}
		$read = function ( ...$entries ) use ( $rows ) {
			$after = $this->follow( $rows, $entries )['attributes'];
			return array( implode( ' ', array_column( $after['rows'], 'points' ) ), $after['lostPoints'] ?? 0 );
		};
		$this->assertSame( array( '25 18 15', 0 ), $read( $this->entry( 'overtake', 'Eve', '4' ), $this->entry( 'pit-stop', 'Ann' ), $this->entry( 'retirement', 'Dee' ) ) );
		$this->assertSame( array( '', 3 ), $read( $this->entry( 'overtake', 'Dee', '3' ) ) );
		$this->assertSame( array( '', 3 ), $read( $this->entry( 'disqualification', 'Cy' ) ) );
		$html = gaffr_racing_render_results(
			array( 'columns' => array( 'points' ) ) + $this->follow( $rows, array( $this->entry( 'penalty', 'Ann', '2' ) ) )['attributes']
		);
		$this->assertStringNotContainsString( 'Pts', $html );
	}

	/**
	 * The column is back when as many cars have points as before, or all that run.
	 */
	public function test_points_are_back() {
		$has = static function ( $points, $lost, $state = '' ) {
			$rows = array();
			foreach ( $points as $index => $value ) {
				$rows[] = array_filter(
					array(
						'name'   => 'Car ' . $index,
						'points' => $value,
						'state'  => 0 === $index ? $state : '',
					)
				);
			}
			return str_contains(
				gaffr_racing_render_results(
					array(
						'columns'    => array( 'points' ),
						'rows'       => $rows,
						'lostPoints' => $lost,
					)
				),
				'Pts'
			);
		};
		$this->assertFalse( $has( array( '25', '', '', '' ), 3 ), 'One value' );
		$this->assertFalse( $has( array( '25', '18', '', '' ), 3 ) );
		$this->assertTrue( $has( array( '25', '18', '15', '' ), 3 ), 'As many as before' );
		$this->assertTrue( $has( array( '', '25', '18' ), 3, 'dsq' ), 'All that run' );
		$this->assertTrue( $has( array( '25', '', '' ), 0 ), 'Never lost' );
	}

	/**
	 * A disqualified car loses the fastest lap, whether it was entered or read from times.
	 */
	public function test_fastest_lap_of_a_disqualified_car() {
		$rows  = array();
		$laps  = array(
			'Ann' => '1:20.1',
			'Bob' => '1:20.5',
			'Cy'  => '1:21.0',
		);
		$marks = function ( $entries ) use ( &$rows ) {
			$rows_after = $this->follow( $rows, $entries )['attributes']['rows'];
			return implode( ' ', array_map( static fn( $index ) => $rows_after[ $index ]['name'], gaffr_racing_get_fastest( $rows_after ) ) );
		};
		foreach ( $laps as $name => $best ) {
			$rows[] = compact( 'name', 'best' );
		}
		$this->assertSame( 'Ann', $marks( array() ) );
		$this->assertSame( 'Bob', $marks( array( $this->entry( 'disqualification', 'Ann' ) ) ) );
		$this->assertSame( 'Bob', $marks( array( $this->entry( 'fastest-lap', 'Ann', '1:19.9' ), $this->entry( 'disqualification', 'Ann' ) ) ) );
		$this->assertSame( 'Ann', $marks( array( $this->entry( 'fastest-lap', 'Ann', '1:19.9' ), $this->entry( 'retirement', 'Ann' ) ) ) );
	}

	/**
	 * An overtake never costs places, and only a place is read as one.
	 */
	public function test_what_is_no_place() {
		$rows     = $this->rows( 'Ann', 'Bob', 'Cy', 'Dee', 'Eve' );
		$entries  = array( $this->entry( 'overtake', 'Ann', '3' ) );
		$problems = $this->follow( $rows, $entries )['problems'];
		$this->assertStringContainsString( 'would lose places', $problems[ $entries[0]['id'] ] );
		foreach ( array( '+1', '-1', '5 s', '1 lap', '0', '6' ) as $value ) {
			$entries = array( $this->entry( 'penalty', 'Ann', $value ) );
			$this->assertStringContainsString( 'from 1 to 5', $this->follow( $rows, $entries )['problems'][ $entries[0]['id'] ] ?? '', $value );
		}
		foreach ( array( '3', 'P3', 'p. 3', '3rd', '3.', '3e' ) as $value ) {
			$this->assertSame( '1 Bob, 2 Cy, 3 Ann, 4 Dee, 5 Eve', $this->table( $rows, array( $this->entry( 'penalty', 'Ann', $value ) ) ), $value );
		}
	}

	/**
	 * A crew with a name that an entry has no room for is chosen by its number.
	 */
	public function test_long_names() {
		$name    = str_repeat( 'Long Name / ', 8 ) . 'End';
		$drivers = gaffr_racing_get_drivers(
			array(
				'rows' => array(
					array(
						'name'   => $name,
						'number' => '7',
					),
				),
			)
		);
		$this->assertSame(
			array(
				array(
					'value' => '7',
					'label' => $name,
				),
			),
			$drivers
		);
	}

	/**
	 * An editor's table in the middle of a race, a correction and a deletion, on the page
	 * and for open pages. The second table of the post stays as typed.
	 */
	public function test_a_race() {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'editor' ) ) );
		$id      = 'aaaaaaaaaaaaaaaaaaaa';
		$make    = static fn( $attributes ) => get_comment_delimited_block_content( 'gaffr-racing/results', $attributes, '' );
		$content = $make(
			array(
				'columns' => array( 'change', 'grid' ),
				'rows'    => array(
					array(
						'name' => 'Ann',
						'grid' => '1',
					),
					array(
						'name' => 'Bob',
						'grid' => '2',
					),
				),
			)
		) . get_comment_delimited_block_content( 'gaffr/liveblog', array( 'liveblogId' => $id ) + gaffr_racing_attributes( 'gaffr/liveblog' ), '' ) . $make( array( 'rows' => $this->rows( 'Quali Ann', 'Quali Bob' ) ) );
		$post    = self::factory()->post->create( array( 'post_content' => $content ) );
		$send    = static function ( $method, $path, $body ) use ( $post, $id ) {
			$request = new WP_REST_Request( $method, '/gaffr/v1/liveblogs/' . $post . '/' . $id . $path );
			$request->set_body_params( $body );
			return rest_do_request( $request )->get_data();
		};
		$read    = function () use ( $post, $id, $content ) {
			$this->go_to( get_permalink( $post ) );
			the_post();
			$page = do_blocks( $content );
			$open = rest_do_request( new WP_REST_Request( 'GET', '/gaffr/v1/liveblogs/' . $post . '/' . $id . '/updates' ) )->get_data()['blocks']['gaffr-racing/results'];
			$rows = static function ( $html ) {
				preg_match_all( '#data-gaffr-key="([^"]+)"#', $html, $keys );
				return implode( ' ', $keys[1] );
			};
			$this->assertStringContainsString( 'Quali Ann', $page );
			$this->assertStringNotContainsString( 'Quali', $open );
			$this->assertStringStartsWith( $rows( $open ), $rows( $page ) );
			return array( $rows( $open ), $open );
		};

		$entry = array(
			'minute' => 'Lap 2',
			'kind'   => 'racing-overtake',
			'player' => 'Bob',
			'value'  => '1',
		);
		$first = $send( 'POST', '/entries', $entry );
		$this->assertSame( 'Bob · P1', $first['who'] );
		list( $order, $html ) = $read();
		$this->assertSame( 'bob ann', $order );
		$this->assertStringContainsString( 'Gained 1 place', $html );

		$send(
			'PUT',
			'',
			array(
				'follower' => array(
					'name'       => 'gaffr-racing/results',
					'attributes' => array( 'rows' => $this->rows( 'Cy', 'Ann', 'Bob' ) ),
				),
			)
		);
		$this->assertSame( 'cy ann bob', $read()[0] );
		$last = $send( 'POST', '/entries', $entry );
		$this->assertSame( 'bob cy ann', $read()[0] );
		$send( 'PUT', '/entries/' . $last['id'], array( 'value' => '2' ) );
		$this->assertSame( 'cy bob ann', $read()[0] );
		$send( 'DELETE', '/entries/' . $last['id'], array() );
		$send( 'DELETE', '/entries/' . $first['id'], array() );
		$this->assertSame( 'cy ann bob', $read()[0] );
	}
}

<?php
/**
 * Tests the block for results.
 *
 * @package gaffr-racing
 */

/**
 * Positions, states, classes and what a page prints.
 */
class Gaffr_Racing_Results_Test extends WP_UnitTestCase {

	/**
	 * Render the block and find its cells.
	 *
	 * @param array $attributes Block attributes.
	 * @return string[] Text of each row, with | between the cells and what is only heard in
	 *                  parentheses.
	 */
	private function get_rows( $attributes ) {
		$html = str_replace( array( '<span class="gaffr-racing-hidden">', '</td>', '</th>' ), array( '<span>~', '|</td>', '|</th>' ), $this->render( $attributes ) );
		preg_match_all( '#<tr.*?</tr>#s', $html, $rows );
		return array_map( static fn( $row ) => trim( html_entity_decode( wp_strip_all_tags( $row ), ENT_QUOTES ), '|' ), $rows[0] );
	}

	/**
	 * Render the block as in a post.
	 *
	 * @param array $attributes Block attributes.
	 * @return string
	 */
	private function render( $attributes ) {
		return do_blocks( get_comment_delimited_block_content( 'gaffr-racing/results', $attributes, '' ) );
	}

	/**
	 * The editor counts the same positions. See tests/table.test.js.
	 */
	public function test_positions() {
		$cases = wp_json_file_decode( __DIR__ . '/positions.json', array( 'associative' => true ) );
		$this->assertNotEmpty( $cases );
		foreach ( $cases as $case ) {
			$this->assertSame( $case['positions'], gaffr_racing_get_positions( $case['rows'], $case['byClass'] ), $case['name'] );
		}
	}

	/**
	 * Places gained follow from the grid, and are heard as words.
	 */
	public function test_places_gained() {
		$rows = $this->get_rows(
			array(
				'columns' => array( 'change', 'grid' ),
				'rows'    => array(
					array(
						'name' => 'Varnholt',
						'grid' => '3',
					),
					array(
						'name' => 'Achterra',
						'grid' => '1',
					),
					array(
						'name' => 'Caldesh',
						'grid' => '3',
					),
					array(
						'name' => 'Veik',
						'grid' => 'Pit lane',
					),
					array(
						'name'   => 'Ondaro',
						'grid'   => '9',
						'change' => '−2',
					),
					array(
						'name'  => 'Torvill',
						'grid'  => '2',
						'state' => 'dnf',
					),
				),
			)
		);
		$this->assertSame( '1|2~Gained 2 places|Varnholt|3', $rows[1] );
		$this->assertSame( '2|1~Lost 1 place|Achterra|1', $rows[2] );
		$this->assertSame( '3|~No places gained or lost|Caldesh|3', $rows[3] );
		$this->assertSame( '4||Veik|Pit lane', $rows[4] );
		$this->assertSame( '5|2~Lost 2 places|Ondaro|9', $rows[5] );
		$this->assertSame( 'DNF~Did not finish||Torvill|2', $rows[6] );
	}

	/**
	 * A car that stopped can still have a position, and then has both.
	 */
	public function test_classified_without_finishing() {
		$rows = $this->get_rows(
			array(
				'columns' => array( 'time' ),
				'rows'    => array(
					array(
						'name' => 'Varnholt',
						'time' => '1:31:07.482',
					),
					array(
						'name'     => 'Brandvane',
						'position' => '2',
						'state'    => 'dnf',
						'time'     => 'Clutch',
					),
					array(
						'name'  => 'Immerling',
						'state' => 'dsq',
					),
				),
			)
		);
		$this->assertSame( '2|Brandvane DNF~Did not finish|Clutch', $rows[2] );
		$this->assertSame( 'DSQ~Disqualified|Immerling', $rows[3] );
	}

	/**
	 * Each class has its own heading, positions and fastest lap.
	 */
	public function test_classes() {
		$attributes = array(
			'columns'      => array( 'class', 'laps', 'best' ),
			'groupByClass' => true,
			'rows'         => array(
				array(
					'class' => 'Prototype',
					'name'  => 'Quillgate',
					'best'  => '1:31.408',
				),
				array(
					'class' => 'Grand touring',
					'name'  => 'Pellworth',
					'best'  => '1:41.115',
				),
				array(
					'class' => 'Prototype',
					'name'  => 'Varrick',
					'best'  => '1:31.277',
				),
				array(
					'class' => 'Grand touring',
					'name'  => 'Brindlecott',
					'best'  => '1:41.302',
				),
			),
		);
		$this->assertSame(
			array(
				'~Position|Driver|Best lap',
				'Prototype',
				'1|Quillgate|1:31.408',
				'2|Varrick~, fastest lap|1:31.277',
				'Grand touring',
				'1|Pellworth~, fastest lap|1:41.115',
				'2|Brindlecott|1:41.302',
			),
			$this->get_rows( $attributes )
		);
		$this->assertStringContainsString( '<th scope="rowgroup" colspan="3"', $this->render( $attributes ) );

		$attributes['groupByClass'] = false;
		$this->assertSame( '2|Pellworth|Grand touring|1:41.115', $this->get_rows( $attributes )[2] );
	}

	/**
	 * The time of qualifying is that of the last part.
	 */
	public function test_parts_of_qualifying() {
		$rows = $this->get_rows(
			array(
				'columns' => array( 'part1', 'part2', 'time' ),
				'labels'  => array( 'part2' => 'Final' ),
				'rows'    => array(
					array(
						'name'  => 'Achterra',
						'part1' => '1:21.8',
						'part2' => '1:21.2',
					),
					array(
						'name'  => 'Rourke',
						'part1' => '1:22.9',
					),
				),
			)
		);
		$this->assertSame( array( '~Position|Driver|Q1|Final|Time', '1|Achterra|1:21.8|1:21.2|1:21.2', '2|Rourke|1:22.9||1:22.9' ), $rows );
	}

	/**
	 * Times in the ways that results have them.
	 */
	public function test_seconds() {
		foreach ( array(
			'58.2'        => 58.2,
			'1:23.456'    => 83.456,
			"1'23,456"    => 83.456,
			'1:31:07.482' => 5467.482,
			'+2.114'      => null,
			'Gearbox'     => null,
			''            => null,
		) as $text => $seconds ) {
			$this->assertSame( $seconds, gaffr_racing_get_seconds( (string) $text ), $text );
		}
	}

	/**
	 * On a phone the position, the name and one number stay. The others wait for room, and
	 * the leader without a gap has a time there.
	 */
	public function test_narrow_table() {
		$html = $this->render(
			array(
				'columns' => array( 'laps', 'time', 'gap' ),
				'rows'    => array(
					array(
						'name' => 'Solvane',
						'laps' => '14',
						'time' => '1:21:32.9',
					),
					array(
						'name' => 'Ondaro',
						'laps' => '14',
						'time' => '1:21:33.3',
						'gap'  => '+0.4',
					),
				),
			)
		);
		$this->assertStringContainsString( '<th scope="col" class="gaffr-racing-results__gap">', $html );
		$this->assertMatchesRegularExpression( '/<th scope="col" class="gaffr-racing-results__time gaffr-racing-results__from--(\d+)">/', $html );
		$this->assertMatchesRegularExpression( '/<bdi class="gaffr-racing-results__until--\d+">1:21:32\.9</', $html );
	}

	/**
	 * A time that only repeats the last part of qualifying is for narrow tables.
	 */
	public function test_time_makes_way_for_the_parts() {
		$attributes = array(
			'columns' => array( 'part1', 'time' ),
			'rows'    => array(
				array(
					'name'  => 'Achterra',
					'part1' => '1:21.8',
				),
			),
		);
		$pattern    = '/<th scope="col" class="gaffr-racing-results__part1 gaffr-racing-results__from--(\d+)">Q1<.*<th scope="col" class="gaffr-racing-results__time gaffr-racing-results__until--\1">/';
		$this->assertMatchesRegularExpression( $pattern, $this->render( $attributes ) );
		$attributes['rows'][0]['time'] = '1:20.9';
		$this->assertDoesNotMatchRegularExpression( $pattern, $this->render( $attributes ) );
	}

	/**
	 * Every width that a column can ask for is in the stylesheet, and the other way around.
	 */
	public function test_stylesheet_has_every_width() {
		$css = file_get_contents( dirname( __DIR__ ) . '/assets/style.css' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- a local file.
		foreach ( array(
			'from'  => '<',
			'until' => '>=',
		) as $name => $sign ) {
			preg_match_all( '/@container \(inline-size ' . $sign . ' (\d+)em\) \{\s+\.gaffr-racing-results__' . $name . '--\1 \{/', $css, $found );
			$this->assertSame( GAFFR_RACING_STEPS, array_map( 'intval', $found[1] ) );
		}
	}

	/**
	 * A lap that cannot be read could be the fastest, so none gets the mark.
	 */
	public function test_no_fastest_lap_when_one_is_unclear() {
		$laps = static fn( ...$texts ) => gaffr_racing_get_fastest( array_map( static fn( $text ) => array( 'best' => $text ), $texts ) );
		$this->assertSame( array( 1 ), $laps( '1:21.0', '1:20.1', '' ) );
		$this->assertSame( array(), $laps( '1:20.1 (44)', '1:21.0', '1:22.0' ) );
	}

	/**
	 * Only a long reason wraps, whatever is in it.
	 */
	public function test_long_reasons_wrap() {
		$html = $this->render(
			array(
				'columns' => array( 'time' ),
				'rows'    => array(
					array(
						'name' => 'Varnholt',
						'time' => '1:31:07.482',
					),
					array(
						'name'  => 'Torvill',
						'state' => 'dnf',
						'time'  => "Driver's back on stage 4",
					),
				),
			)
		);
		$this->assertSame( 1, substr_count( $html, 'is-long' ) );
		$this->assertStringContainsString( 'is-long"><bdi>Driver&#039;s back on stage 4<', $html );
	}

	/**
	 * In a table with gaps and no times, the reason of a car that is out has a place, also
	 * when no car has a gap.
	 */
	public function test_reason_without_a_time_column() {
		$rows = $this->get_rows(
			array(
				'columns' => array( 'gap' ),
				'rows'    => array(
					array( 'name' => 'Varnholt' ),
					array(
						'name'  => 'Torvill',
						'state' => 'dnf',
						'time'  => 'Gearbox',
					),
				),
			)
		);
		$this->assertSame( 'DNF~Did not finish|Torvill|Gearbox', $rows[2] );
	}

	/**
	 * What an author saves has HTML entities, and shows the same.
	 */
	public function test_text_of_an_author() {
		$rows = $this->get_rows( array( 'rows' => array( array( 'name' => 'Brown &amp; Sons' ) ) ) );
		$this->assertSame( '1|Brown & Sons', $rows[1] );
	}

	/**
	 * Headings that are saved are in the language of the site, and not of the user.
	 */
	public function test_saved_headings_are_in_the_language_of_the_site() {
		$translate = static fn( $text, $original, $domain ) => 'gaffr-racing' === $domain && 'Driver' === $original && 'de_DE' === determine_locale() ? 'Fahrer' : $text;
		add_filter( 'gettext', $translate, 10, 3 );
		add_filter( 'get_available_languages', static fn() => array( 'de_DE' ) );
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'editor' ) ) );
		update_user_meta( get_current_user_id(), 'locale', 'de_DE' );
		set_current_screen( 'post' );
		$this->assertSame( 'Fahrer', __( 'Driver', 'gaffr-racing' ) );

		gaffr_racing_editor_data();
		$type       = WP_Block_Type_Registry::get_instance()->get_registered( 'gaffr/standings' );
		$attributes = array_column( gaffr_racing_variations( array(), $type ), 'attributes' )[0];
		remove_filter( 'gettext', $translate );
		$script = implode( wp_scripts()->get_data( 'gaffr-racing-editor', 'before' ) );
		$this->assertStringContainsString( '"columns":{"name":"Fahrer"', $script );
		$this->assertStringContainsString( '"headings":{"name":"Driver"', $script );
		$this->assertSame( 'Driver', $attributes['labels']['team'] );
	}

	/**
	 * Text is printed as text.
	 */
	public function test_escapes() {
		$bad  = '"><script>alert(1)</script>';
		$row  = array_fill_keys( array_merge( array( 'position', 'classPosition', 'name', 'state' ), array_keys( gaffr_racing_get_columns() ) ), $bad );
		$html = '';
		foreach ( array( true, false ) as $by_class ) {
			$html .= $this->render(
				array(
					'caption'      => $bad,
					'note'         => $bad,
					'columns'      => array_merge( array_keys( gaffr_racing_get_columns() ), array( $bad ) ),
					'labels'       => array_fill_keys( array_keys( gaffr_racing_get_columns() ), $bad ),
					'groupByClass' => $by_class,
					'rows'         => array( $row ),
				)
			);
		}
		$this->assertStringContainsString( '&lt;script&gt;', $html );
		$this->assertStringNotContainsString( '<script', $html );
	}

	/**
	 * Data that is damaged, or from a version with other columns, does not break a page.
	 */
	public function test_odd_data() {
		$this->assertSame( '', $this->render( array() ) );
		$this->assertSame( '', $this->render( array( 'rows' => array( 'text', null, array(), array( 'laps' => '3' ) ) ) ) );
		$rows = $this->get_rows(
			array(
				'columns' => array( 'laps', 'later', 5, null ),
				'labels'  => array( 'laps' => array( 'x' ) ),
				'rows'    => array(
					'text',
					array(
						'name'  => 'Varnholt',
						'laps'  => 52,
						'team'  => array( 'x' ),
						'state' => 'later',
					),
				),
			)
		);
		$this->assertSame( array( '~Position|Driver|Laps', '1|Varnholt|52' ), $rows );
	}

	/**
	 * With the plugin, the table saved for the time without it is not printed.
	 */
	public function test_saved_table() {
		$saved = '<figure class="wp-block-gaffr-racing-results"><table><tbody><tr><td>1</td><td>Saved</td></tr></tbody></table></figure>';
		$block = get_comment_delimited_block_content( 'gaffr-racing/results', array( 'rows' => array( array( 'name' => 'Varnholt' ) ) ), $saved );
		$this->assertStringNotContainsString( 'Saved', do_blocks( $block ) );

		$type = WP_Block_Type_Registry::get_instance()->unregister( 'gaffr-racing/results' );
		$this->assertStringContainsString( 'Saved', do_blocks( $block ) );
		WP_Block_Type_Registry::get_instance()->register( $type );
	}
}

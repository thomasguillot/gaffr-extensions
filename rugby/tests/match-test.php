<?php
/**
 * Plays matches with the plugin on and off, through the blocks and routes of Gaffr.
 *
 * @package gaffr-rugby
 */

/**
 * Matches.
 */
class Gaffr_Rugby_Match_Test extends WP_UnitTestCase {

	/**
	 * Post with a match.
	 *
	 * @var int
	 */
	private $post_id;

	/**
	 * Write a post with a live blog and what follows it.
	 *
	 * @param string $sport Slug of the sport.
	 */
	private function write_post( $sport ) {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'author' ) ) );
		$lineup        = array(
			'sport'      => $sport,
			'side'       => 'home',
			'benchLabel' => 'Replacements',
			'players'    => array( array( 'name' => 'Tolliver' ), array( 'name' => 'Orrick' ), array( 'name' => 'Quillan' ) ),
			'bench'      => array( array( 'name' => 'Hobley' ) ),
		);
		$table         = array(
			'sport'       => $sport,
			'showForm'    => true,
			'showUpdated' => true,
			'updated'     => 1000,
			'labels'      => gaffr_rugby_attributes( 'gaffr/standings' )['labels'],
			'rows'        => array(
				array(
					'team'        => 'Brackenholt',
					'for'         => '241',
					'against'     => '168',
					'form'        => 'WWDLW',
					'rugby-bonus' => '5',
					'points'      => '33',
				),
			),
		);
		$this->post_id = self::factory()->post->create(
			array(
				'post_author'  => get_current_user_id(),
				'post_content' => '<!-- wp:gaffr/scoreboard {"homeName":"Brackenholt","awayName":"Saltmarrow"} /-->'
					. '<!-- wp:gaffr/liveblog ' . wp_json_encode(
						array(
							'sport'      => $sport,
							'liveblogId' => 'match-0001',
						)
					) . ' /--><!-- wp:gaffr/timeline /-->'
					. '<!-- wp:gaffr/lineup ' . wp_json_encode( $lineup ) . ' /-->'
					. '<!-- wp:gaffr/standings ' . wp_json_encode( $table ) . ' /-->',
			)
		);
		$this->go_to( get_permalink( $this->post_id ) );
		$this->send( 'PUT', '', array( 'status' => 'live' ) );
	}

	/**
	 * Send a request about the live blog.
	 *
	 * @param string $method Method.
	 * @param string $path   Path after the live blog's own.
	 * @param array  $params Parameters.
	 * @return array
	 */
	private function send( $method, $path = '', $params = array() ) {
		$request = new WP_REST_Request( $method, '/gaffr/v1/liveblogs/' . $this->post_id . '/match-0001' . $path );
		if ( 'GET' === $method ) {
			$request->set_query_params( $params );
		} else {
			$request->set_body_params( $params );
		}
		return rest_do_request( $request )->get_data();
	}

	/**
	 * Publish entries.
	 *
	 * @param array[] $entries Minute, kind, team, player and player who goes off of each.
	 * @return array The last entry.
	 */
	private function play( $entries ) {
		foreach ( $entries as $entry ) {
			$entry += array( '', '', '', '', '' );
			$saved  = $this->send(
				'POST',
				'/entries',
				array_combine( array( 'minute', 'kind', 'team', 'player', 'playerOff' ), $entry ) + array( 'pinned' => true )
			);
		}
		return $saved;
	}

	/**
	 * Get the text of a block on the page.
	 *
	 * @param string $block Block name without the namespace.
	 * @return string
	 */
	private function read( $block ) {
		setup_postdata( get_post( $this->post_id ) );
		foreach ( parse_blocks( get_post( $this->post_id )->post_content ) as $parsed ) {
			if ( 'gaffr/' . $block === $parsed['blockName'] ) {
				return trim( preg_replace( '/\s+/', ' ', html_entity_decode( wp_strip_all_tags( str_replace( '<', ' <', render_block( $parsed ) ) ) ) ) );
			}
		}
		return '';
	}

	/**
	 * Get the score, status and scorers that open pages receive.
	 *
	 * @return string[]
	 */
	private function read_score() {
		$updates = $this->send( 'GET', '/updates' );
		$list    = static fn( $html ) => html_entity_decode( wp_strip_all_tags( str_replace( '</li><li>', ' | ', $html ) ) );
		return array( $updates['score']['home'] . '-' . $updates['score']['away'], html_entity_decode( $updates['score']['status'] ), $updates['state'], $list( $updates['score']['homeScorers'] ), $list( $updates['score']['awayScorers'] ) );
	}

	/**
	 * Take the plugin away, as when it is turned off.
	 */
	private function turn_off() {
		remove_filter( 'gaffr_icons', 'gaffr_rugby_icons' );
		remove_filter( 'gaffr_kinds', 'gaffr_rugby_kinds' );
		remove_filter( 'gaffr_sports', 'gaffr_rugby_sport' );
	}

	/**
	 * A whole match: points, scorers, halves, cards and replacements.
	 */
	public function test_match() {
		$this->write_post( 'rugby' );
		$this->play(
			array(
				array( '1', 'kick-off' ),
				array( '6', 'rugby-penalty', 'home', 'Quillan' ),
				array( '17', 'rugby-try', 'home', 'Tolliver' ),
				array( '18', 'rugby-conversion', 'home', 'Quillan' ),
				array( '25', 'rugby-try', 'away', 'Yoxall' ),
				array( '26', 'rugby-missed-kick', 'away', 'Garrick' ),
				array( '34', 'rugby-penalty-try', 'home' ),
				array( '40+2', 'rugby-drop-goal', 'away', 'Garrick' ),
				array( '40', 'half-time' ),
			)
		);
		$this->assertSame( array( '17-8', 'Halftime', 'live' ), array_slice( $this->read_score(), 0, 3 ) );

		$this->play(
			array(
				array( '41', 'kick-off' ),
				array( '55', 'substitution', 'home', 'Hobley', 'Quillan' ),
				array( '58', 'yellow-card', 'home', 'Orrick' ),
				array( '60', 'rugby-review' ),
				array( '63', 'rugby-red-card-20', 'home', 'Orrick' ),
				array( '71', 'rugby-try', 'home', 'Tolliver' ),
				array( '76', 'rugby-penalty-try', 'away', 'Vell' ),
				array( '80+1', 'full-time' ),
			)
		);
		$this->assertSame(
			array(
				'22-15',
				'Full time',
				'ended',
				'Quillan 6′ (pen), 18′ (con) | Tolliver 17′ (try), 71′ (try) | Penalty try 34′',
				'Yoxall 25′ (try) | Garrick 40+2′ (drop) | Vell 76′ (pen try)',
			),
			$this->read_score()
		);
		$this->assertStringContainsString( '17′ Brackenholt: Try Tolliver', $this->read( 'timeline' ) );

		$lineup = $this->read( 'lineup' );
		$this->assertStringContainsString( 'Orrick yellow card', $lineup );
		$this->assertStringContainsString( 'Quillan went off 55′', $lineup );
		$table = preg_replace( '/ (Played|Won|Drawn|Lost|Points for|Points against|Points difference|Bonus points|Points)(?= )/', '', $this->read( 'standings' ) );
		$this->assertStringContainsString( 'P W D L PF PA PD BP Pts Form Form', $table );
		$this->assertStringContainsString( '241 168 +73 5 33 W W D L W Last five: won, won, drawn, lost, won', $table );
		$this->assertStringContainsString( 'Last updated', $table );
	}

	/**
	 * Sevens has halves of seven minutes.
	 */
	public function test_sevens() {
		$this->write_post( 'rugby' );
		$this->play( array( array( '3', 'rugby-try', 'home', 'Tolliver' ), array( '7+1', 'rugby-try', 'away', 'Yoxall' ), array( '7', 'half-time' ) ) );
		$this->assertSame( 'Halftime', $this->read_score()[1] );
		$this->play( array( array( '8', 'kick-off' ), array( '9', 'rugby-try', 'home', 'Orrick' ) ) );
		$this->assertSame( array( '10-5', '9′', 'live' ), array_slice( $this->read_score(), 0, 3 ) );
	}

	/**
	 * Halftime without a minute comes after the stoppage time, in both lengths of a match and in extra time.
	 */
	public function test_halftime_without_a_minute() {
		foreach ( array( array( '38', '40+2' ), array( '6', '7+1' ), array( '82', '90+1' ), array( '92', '100+1' ) ) as list( $last, $late ) ) {
			$this->write_post( 'rugby' );
			$this->play( array( array( $last, 'rugby-penalty', 'home', 'Quillan' ), array( '', 'half-time' ), array( $late, 'rugby-drop-goal', 'away', 'Garrick' ) ) );
			$this->assertSame( array( '3-3', 'Halftime', 'live' ), array_slice( $this->read_score(), 0, 3 ) );
		}
	}

	/**
	 * A 20-minute red card is a key event, as any red card.
	 */
	public function test_red_card_is_a_key_event() {
		$this->assertTrue( gaffr_rugby_kinds( array() )['rugby-red-card-20']['key_event'] );
	}

	/**
	 * The score, names and minutes stay without the plugin, also in an entry that is
	 * edited meanwhile, and the notes and labels come back with it.
	 */
	public function test_off_and_on_again() {
		$this->write_post( 'rugby' );
		$entry = $this->play(
			array(
				array( '18', 'rugby-conversion', 'home', 'Quillan' ),
				array( '80', 'full-time' ),
				array( '17', 'rugby-try', 'home', 'Tolliver' ),
			)
		);
		$score = $this->read_score();
		$table = $this->read( 'standings' );

		$this->turn_off();
		$this->assertSame( array( '7-0', 'Full time', 'ended', 'Tolliver 17′ | Quillan 18′', '' ), $this->read_score() );
		$this->send( 'PUT', '/entries/' . $entry['id'], array( 'content' => 'In at the corner.' ) );
		$this->assertStringContainsString( 'Tolliver', $this->read( 'lineup' ) );
		$this->assertStringContainsString( 'Replacements', $this->read( 'lineup' ) );
		$this->assertStringContainsString( 'PF Points for PA Points against PD Points difference Pts Points', $this->read( 'standings' ) );
		$this->assertStringContainsString( '241 168 +73 33', $this->read( 'standings' ) );

		add_filter( 'gaffr_kinds', 'gaffr_rugby_kinds' );
		add_filter( 'gaffr_sports', 'gaffr_rugby_sport' );
		add_filter( 'gaffr_icons', 'gaffr_rugby_icons' );
		$this->assertSame( $score, $this->read_score() );
		$this->assertSame( $table, $this->read( 'standings' ) );
		$this->assertStringContainsString( '17′ Brackenholt: Try Tolliver', $this->read( 'timeline' ) );
		$this->assertStringContainsString( 'In at the corner.', $this->read( 'liveblog' ) );
	}

	/**
	 * A narrow table drops the column with the lowest priority first. Gaffr gives won,
	 * drawn and lost 70, and the bonus points stay longer than those.
	 */
	public function test_bonus_points_in_a_narrow_table() {
		$this->assertSame( 75, gaffr_rugby_sport( array() )['rugby']['columns']['rugby-bonus']['priority'] );
	}

	/**
	 * A soccer post is the same with and without the plugin.
	 */
	public function test_soccer_on_the_same_site() {
		$this->write_post( 'soccer' );
		$this->play(
			array(
				array( '', 'kick-off' ),
				array( '13', 'goal', 'home', 'Tolliver' ),
				array( '20', 'goal', 'away' ),
				array( '31', 'yellow-card', 'home', 'Orrick' ),
				array( '45', 'half-time' ),
				array( '60', 'review' ),
				array( '61', 'substitution', 'home', 'Hobley', 'Quillan' ),
			)
		);
		$read = function () {
			setup_postdata( get_post( $this->post_id ) );
			$html = do_blocks( get_post( $this->post_id )->post_content );
			return array(
				// These count the blocks printed so far, and the seconds.
				preg_replace( '/gaffr-(standings|key-events)-\d+|"time":\d+/', '', html_entity_decode( $html ) ),
				preg_replace( '/"time":\d+/', '', wp_json_encode( $this->send( 'GET', '/updates', array( 'timeline' => 1 ) ) ) ),
			);
		};

		$with = $read();
		$this->assertStringContainsString( 'Tolliver 13′', $with[0] );
		$this->turn_off();
		$this->assertSame( $read(), $with );
	}

	/**
	 * Play a match of a league in a live blog.
	 *
	 * @param array $options Rules of the league that are turned off.
	 * @return string[] Rows of the table: the team, and P W D L PF PA PD BP Pts.
	 */
	private function read_league( $options = array() ) {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		$block = static fn( $name, $attributes ) => get_comment_delimited_block_content( 'gaffr/' . $name, $attributes, '' );
		$teams = array();
		foreach ( array( 'ash', 'elm' ) as $id ) {
			$teams[] = array(
				'id'   => $id,
				'name' => ucfirst( $id ),
			);
		}
		$league        = self::factory()->post->create(
			array(
				'post_type'    => 'gaffr_competition',
				'post_content' => $block( 'competition', array( 'sport' => 'rugby' ) + compact( 'teams', 'options' ) ),
			)
		);
		$link          = array(
			'competition' => $league,
			'homeTeam'    => 'ash',
			'awayTeam'    => 'elm',
		);
		$this->post_id = self::factory()->post->create( array( 'post_content' => $block( 'liveblog', $link + array( 'liveblogId' => 'match-0001' ) + gaffr_rugby_attributes( 'gaffr/liveblog' ) ) . $block( 'standings', array( 'source' => 'competition' ) ) ) );
		$this->go_to( get_permalink( $this->post_id ) );
		$this->play(
			array_merge(
				array( array( '1', 'kick-off' ) ),
				array_fill( 0, 3, array( '20', 'rugby-try', 'home' ) ),
				array( array( '30', 'rugby-penalty-try', 'home' ) ),
				array_fill( 0, 2, array( '50', 'rugby-try', 'away' ) ),
				array_fill( 0, 2, array( '51', 'rugby-conversion', 'away' ) ),
				array_fill( 0, 3, array( '60', 'rugby-penalty', 'away' ) ),
				array( array( '80', 'full-time' ) )
			)
		);
		preg_match_all( '/<tr class="gaffr-standings__row.*?<\/tr>/s', do_blocks( get_post( $this->post_id )->post_content ), $rows );
		return array_map(
			static function ( $row ) {
				preg_match_all( '/<td class="gaffr-standings__(?!position)[^>]*>([^<]*)/', $row, $cells );
				preg_match( '/__name">([^<]*)/', $row, $name );
				return $name[1] . ' ' . implode( ' ', $cells[1] );
			},
			$rows[0]
		);
	}

	/**
	 * 22 to 23: four points for the win. The other team has four tries, with the penalty try,
	 * and lost by one. That is a bonus point for each.
	 */
	public function test_league() {
		$this->assertSame( array( 'Elm 1 1 0 0 23 22 +1 0 4', 'Ash 1 0 0 1 22 23 −1 2 2' ), $this->read_league() );
	}

	/**
	 * A league can do without either bonus point.
	 */
	public function test_league_without_bonus_points() {
		$this->assertSame( 'Ash 1 0 0 1 22 23 −1 1 1', $this->read_league( array( 'tries' => false ) )[1] );
		$this->assertSame(
			'Ash 1 0 0 1 22 23 −1 0 0',
			$this->read_league(
				array(
					'tries' => false,
					'close' => false,
				)
			)[1]
		);
	}

	/**
	 * Where a bonus point begins and ends: four tries, and a defeat by one to seven.
	 */
	public function test_bonus_points() {
		$count = static fn( $own, $other, $tries = 0 ) => gaffr_rugby_bonus(
			array(
				'score' => $own,
				'tries' => $tries,
			),
			array( 'score' => $other ),
			array(
				'options' => array(
					'tries' => true,
					'close' => true,
				),
			)
		);
		$this->assertSame( array( 0, 1, 1, 0, 0 ), array( $count( 10, 10 ), $count( 10, 11 ), $count( 10, 17 ), $count( 10, 18 ), $count( 11, 10 ) ) );
		$this->assertSame( array( 0, 1, 1, 2 ), array( $count( 30, 10, 3 ), $count( 30, 10, 4 ), $count( 40, 10, 6 ), $count( 28, 30, 4 ) ) );
	}
}

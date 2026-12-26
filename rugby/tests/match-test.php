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
			'sport'  => $sport,
			'labels' => array( 'difference' => 'PD' ),
			'rows'   => array(
				array(
					'team'        => 'Brackenholt',
					'difference'  => '+73',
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
		$this->assertSame( array( '17-8', 'Half-time', 'live' ), array_slice( $this->read_score(), 0, 3 ) );

		$this->play(
			array(
				array( '41', 'kick-off' ),
				array( '55', 'substitution', 'home', 'Hobley', 'Quillan' ),
				array( '58', 'yellow-card', 'home', 'Orrick' ),
				array( '60', 'rugby-review' ),
				array( '63', 'rugby-red-card-20', 'home', 'Orrick' ),
				array( '71', 'rugby-try', 'home', 'Tolliver' ),
				array( '80+1', 'full-time' ),
			)
		);
		$this->assertSame(
			array(
				'22-8',
				'Full-time',
				'ended',
				'Quillan 6′ (pen), 18′ (con) | Tolliver 17′ (try), 71′ (try) | Penalty try 34′',
				'Yoxall 25′ (try) | Garrick 40+2′ (drop)',
			),
			$this->read_score()
		);
		$this->assertStringContainsString( '17′ Brackenholt: Try Tolliver', $this->read( 'timeline' ) );

		$lineup = $this->read( 'lineup' );
		$this->assertStringContainsString( 'Tolliver Try: 2 ×2', $lineup );
		$this->assertStringContainsString( 'Orrick yellow card, 20-minute red card', $lineup );
		$this->assertStringContainsString( 'Quillan went off 55′', $lineup );
		$this->assertStringContainsString( 'P W D L F:A PD BP Pts', preg_replace( '/ (Played|Won|Drawn|Lost|Points for and against|Points difference|Bonus points)/', '', $this->read( 'standings' ) ) );
	}

	/**
	 * Sevens has halves of seven minutes.
	 */
	public function test_sevens() {
		$this->write_post( 'rugby' );
		$this->play( array( array( '3', 'rugby-try', 'home', 'Tolliver' ), array( '7+1', 'rugby-try', 'away', 'Yoxall' ), array( '7', 'half-time' ) ) );
		$this->assertSame( 'Half-time', $this->read_score()[1] );
		$this->play( array( array( '8', 'kick-off' ), array( '9', 'rugby-try', 'home', 'Orrick' ) ) );
		$this->assertSame( array( '10-5', '9′', 'live' ), array_slice( $this->read_score(), 0, 3 ) );
	}

	/**
	 * A result, and all names and texts, stay without the plugin, also in an entry that
	 * is edited meanwhile, and the rest comes back with it.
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
		$this->assertSame( array( '7-0', 'Full-time', 'ended', 'Tolliver 17′ | Quillan 18′', '' ), $this->read_score() );
		$this->send( 'PUT', '/entries/' . $entry['id'], array( 'content' => 'In at the corner.' ) );
		$this->assertStringContainsString( 'Tolliver', $this->read( 'lineup' ) );
		$this->assertStringContainsString( 'Replacements', $this->read( 'lineup' ) );
		$this->assertStringContainsString( '+73 33', $this->read( 'standings' ) );
		$this->assertStringContainsString( 'PD', $this->read( 'standings' ) );

		add_filter( 'gaffr_kinds', 'gaffr_rugby_kinds' );
		add_filter( 'gaffr_sports', 'gaffr_rugby_sport' );
		add_filter( 'gaffr_icons', 'gaffr_rugby_icons' );
		$this->assertSame( $score, $this->read_score() );
		$this->assertSame( $table, $this->read( 'standings' ) );
		$this->assertStringContainsString( 'Try In at the corner.', $this->read( 'timeline' ) );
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
				// These count the blocks printed so far.
				preg_replace( '/gaffr-(standings|key-events)-\d+/', '', $html ),
				wp_json_encode( $this->send( 'GET', '/updates', array( 'timeline' => 1 ) ) ),
			);
		};

		$with = $read();
		$this->assertStringContainsString( 'Tolliver 13&#8242;', $with[0] );
		$this->turn_off();
		$this->assertSame( $read(), $with );
	}
}

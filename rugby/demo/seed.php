<?php
/**
 * Seeds a made-up rugby match, a sevens lineup and a table on a throwaway site.
 *
 * Run with "wp eval-file demo/seed.php" when Gaffr and this plugin are active. Running
 * it again replaces the posts.
 *
 * @package gaffr-rugby
 */

if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) {
	exit;
}

/**
 * Copy a crest to the uploads folder, since WordPress does not accept SVG uploads.
 *
 * @param string $team Slug of the team.
 * @return string[] Image attribute.
 */
function gaffr_rugby_demo_crest( $team ) {
	$uploads = wp_upload_dir();
	wp_mkdir_p( $uploads['basedir'] . '/gaffr-rugby-demo' );
	copy( __DIR__ . '/crests/' . $team . '.svg', $uploads['basedir'] . '/gaffr-rugby-demo/' . $team . '.svg' );
	return array( 'url' => $uploads['baseurl'] . '/gaffr-rugby-demo/' . $team . '.svg' );
}

/**
 * Number a list of players.
 *
 * @param string $names   Names, separated by commas.
 * @param int    $first   First number.
 * @param string $captain Name of the captain.
 * @return array[]
 */
function gaffr_rugby_demo_players( $names, $first, $captain = '' ) {
	$players = array();
	foreach ( explode( ', ', $names ) as $index => $name ) {
		$players[] = array(
			'number' => (string) ( $first + $index ),
			'name'   => $name,
		) + ( $name === $captain ? array( 'captain' => true ) : array() );
	}
	return $players;
}

/**
 * Publish a post in place of the one from the last time.
 *
 * @param string $slug    Slug.
 * @param string $title   Title.
 * @param string $content Content.
 * @return int Post ID.
 */
function gaffr_rugby_demo_post( $slug, $title, $content ) {
	$old = get_page_by_path( $slug, OBJECT, 'post' );
	if ( $old ) {
		wp_delete_post( $old->ID, true );
	}
	return wp_insert_post(
		wp_slash(
			array(
				'post_name'    => $slug,
				'post_title'   => $title,
				'post_content' => $content,
				'post_status'  => 'publish',
				'post_author'  => get_current_user_id(),
			)
		)
	);
}

/**
 * Send a request about a live blog, as the editor does.
 *
 * @param string $method Method.
 * @param string $path   Post ID, live blog ID, and the path after them.
 * @param array  $params Parameters.
 */
function gaffr_rugby_demo_send( $method, $path, $params ) {
	$request = new WP_REST_Request( $method, '/gaffr/v1/liveblogs/' . $path );
	$request->set_body_params( $params );
	$response = rest_do_request( $request );
	if ( $response->is_error() ) {
		WP_CLI::error( $response->as_error() );
	}
}

/**
 * Seed the live match.
 */
function gaffr_rugby_demo_match() {
	$lineup = gaffr_rugby_attributes( 'gaffr/lineup' );
	$stats  = array();
	foreach ( array(
		array( 'Possession', '54%', '46%' ),
		array( 'Territory', '58%', '42%' ),
		array( 'Carries', '118', '97' ),
		array( 'Meters made', '412', '366' ),
		array( 'Tackles made', '131', '152' ),
		array( 'Turnovers won', '7', '5' ),
		array( 'Lineouts won', '13/14', '10/13' ),
		array( 'Penalties conceded', '9', '12' ),
	) as list( $label, $home, $away ) ) {
		$stats[] = array(
			'gaffr/match-stat',
			array(
				'label' => $label,
				'home'  => $home,
				'away'  => $away,
			),
		);
	}

	$id      = 'gaffr-rugby-demo';
	$post_id = gaffr_rugby_demo_post(
		'brackenholt-saltmarrow',
		'Brackenholt v Saltmarrow, live',
		gaffr_rugby_block(
			'gaffr/scoreboard',
			array(
				'homeName'    => 'Brackenholt',
				'awayName'    => 'Saltmarrow',
				'homeCrest'   => gaffr_rugby_demo_crest( 'brackenholt' ),
				'awayCrest'   => gaffr_rugby_demo_crest( 'saltmarrow' ),
				'competition' => 'Seven Tides League, round 9',
				'venue'       => 'Tidemill Park',
			)
		)
		. gaffr_rugby_block( 'gaffr/timeline', gaffr_rugby_attributes( 'gaffr/timeline' ) )
		. gaffr_rugby_block( 'gaffr/liveblog', array( 'liveblogId' => $id ) + gaffr_rugby_attributes( 'gaffr/liveblog' ) )
		. gaffr_rugby_block( 'gaffr/match-stats', array(), $stats )
		. gaffr_rugby_block(
			'gaffr/lineup',
			array(
				'teamName' => 'Brackenholt',
				'side'     => 'home',
				'players'  => gaffr_rugby_demo_players( 'Fennimer, Wendle, Thackle, Marrable, Orrick, Sallow, Lathe, Umberley, Pellam, Quillan, Tolliver, Vane, Drayle, Winnock, Addicot', 1, 'Umberley' ),
				'bench'    => gaffr_rugby_demo_players( 'Hobley, Skeld, Nettleby, Aldous, Morrowby, Pewsey, Crake, Binns', 16 ),
				'coach'    => 'Ada Strand',
			) + $lineup
		)
		. gaffr_rugby_block(
			'gaffr/lineup',
			array(
				'teamName' => 'Saltmarrow',
				'side'     => 'away',
				'players'  => gaffr_rugby_demo_players( 'Gadsby, Ostrel, Hexter, Brindle, Cawdry, Lumsden, Tarrick, Yoxall, Fenn, Garrick, Ivatt, Rusk, Selwick, Dunmore, Prewett', 1, 'Fenn' ),
				'bench'    => gaffr_rugby_demo_players( 'Mabbot, Tilling, Oake, Corrin, Hessle, Wyke, Larch, Penrose', 16 ),
				'coach'    => 'Piers Holloway',
			) + $lineup
		)
	);

	gaffr_rugby_demo_send( 'PUT', $post_id . '/' . $id, array( 'status' => 'live' ) );
	foreach ( array(
		array( '1', 'kick-off', '', '', 'Garrick gets us under way into the breeze.' ),
		array( '6', 'rugby-penalty', 'home', 'Quillan', 'Offside in front of the posts, and an easy three.' ),
		array( '11', 'rugby-penalty', 'away', 'Garrick' ),
		array( '17', 'rugby-try', 'home', 'Tolliver', 'Vane draws two defenders and Tolliver goes in at the corner.' ),
		array( '18', 'rugby-conversion', 'home', 'Quillan', 'From the touchline.' ),
		array( '25', 'rugby-try', 'away', 'Yoxall', 'Off the back of a scrum, five meters out.' ),
		array( '26', 'rugby-missed-kick', 'away', 'Garrick', 'Wide on the left.' ),
		array( '34', 'rugby-penalty-try', 'home', '', 'The maul is pulled down on the line. Seven points, no kick.' ),
		array( '34', 'yellow-card', 'away', 'Cawdry', 'Ten minutes off for the lock.' ),
		array( '40+2', 'rugby-drop-goal', 'away', 'Garrick' ),
		array( '40', 'half-time' ),
		array( '41', 'kick-off', '', '', 'Second half.' ),
		array( '47', 'rugby-try', 'away', 'Dunmore' ),
		array( '48', 'rugby-conversion', 'away', 'Garrick' ),
		array( '52', 'rugby-penalty', 'home', 'Quillan' ),
		array( '55', 'substitution', 'home', 'Hobley', '', 'Fennimer' ),
		array( '58', 'yellow-card', 'home', 'Orrick', 'A high tackle, and it goes to review.' ),
		array( '63', 'rugby-red-card-20', 'home', 'Orrick', 'The review makes it a red. Brackenholt can replace him after 20 minutes.' ),
		array( '64', 'rugby-penalty', 'away', 'Garrick' ),
		array( '71', 'rugby-try', 'home', 'Umberley', 'The captain, from a yard. What a finish this is.' ),
		array( '72', 'rugby-conversion', 'home', 'Quillan' ),
		array( '80+1', 'full-time', '', '', 'Saltmarrow lose by six and take a bonus point home.' ),
	) as $entry ) {
		$entry += array( '', '', '', '', '', '' );
		gaffr_rugby_demo_send(
			'POST',
			$post_id . '/' . $id . '/entries',
			array(
				'minute'    => $entry[0],
				'kind'      => $entry[1],
				'team'      => $entry[2],
				'player'    => $entry[3],
				'content'   => $entry[4],
				'playerOff' => $entry[5],
				'pinned'    => ! in_array( $entry[1], array( 'rugby-missed-kick', 'substitution' ), true ),
			)
		);
	}
	gaffr_rugby_demo_send( 'PUT', $post_id . '/' . $id, array( 'status' => 'ended' ) );
}

/**
 * Seed the table, and a sevens team with a try entered by hand.
 */
function gaffr_rugby_demo_table() {
	$rows = array();
	foreach ( array(
		array( 'Brackenholt', 9, 7, 0, 2, '241:168', '+73', 5, 33 ),
		array( 'Port Vessel', 9, 6, 1, 2, '219:171', '+48', 6, 32 ),
		array( 'Saltmarrow', 9, 6, 0, 3, '228:187', '+41', 7, 31 ),
		array( 'Withy Cross', 9, 4, 1, 4, '190:196', '−6', 4, 22 ),
		array( 'Sandrell', 9, 3, 0, 6, '164:215', '−51', 4, 16 ),
		array( 'Osmery End', 9, 0, 0, 9, '121:226', '−105', 3, 3 ),
	) as $row ) {
		$rows[] = array_map( 'strval', array_combine( array( 'team', 'played', 'won', 'drawn', 'lost', 'goals', 'difference', 'rugby-bonus', 'points' ), $row ) );
	}
	gaffr_rugby_demo_post(
		'seven-tides-table',
		'Seven Tides League',
		gaffr_rugby_block(
			'gaffr/standings',
			array(
				'caption' => 'Seven Tides League',
				'rows'    => $rows,
			) + gaffr_rugby_attributes( 'gaffr/standings' )
		)
	);

	$players              = gaffr_rugby_demo_players( 'Rushby, Tamsin Oake, Vell, Corrow, Imber, Dunnet, Sarne', 1, 'Corrow' );
	$players[6]['others'] = array( 'rugby-try' => 2 );
	gaffr_rugby_demo_post(
		'saltmarrow-sevens',
		'Saltmarrow name their seven',
		gaffr_rugby_block(
			'gaffr/lineup',
			array(
				'teamName'  => 'Saltmarrow Sevens',
				'formation' => '3-4',
				'players'   => $players,
				'bench'     => gaffr_rugby_demo_players( 'Ferris, Holt, Quayle, Penn, Ashdown', 8 ),
			) + gaffr_rugby_attributes( 'gaffr/lineup' )
		)
	);
}

wp_set_current_user( get_users( array( 'role' => 'administrator' ) )[0]->ID );
gaffr_rugby_demo_match();
gaffr_rugby_demo_table();
WP_CLI::success( 'Open /brackenholt-saltmarrow/, /seven-tides-table/ and /saltmarrow-sevens/.' );

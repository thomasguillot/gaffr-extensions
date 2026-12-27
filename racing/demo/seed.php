<?php
/**
 * Makes the demo of Gaffr Racing: a circuit race, an endurance race, a rally and a
 * championship. Everything in it is made up.
 *
 * Running it again replaces the posts. Use it on a throwaway site.
 *
 * Usage: wp eval-file wp-content/plugins/gaffr-racing/demo/seed.php
 *
 * @package gaffr-racing
 */

if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) {
	exit;
}

foreach ( get_posts(
	array(
		'post_type'   => 'post',
		'post_status' => 'any',
		'numberposts' => -1,
		'meta_key'    => '_gaffr_racing_demo', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- a throwaway site.
	)
) as $gaffr_racing_old ) {
	wp_delete_post( $gaffr_racing_old->ID, true );
}

$gaffr_racing_admin = get_users( array( 'role' => 'administrator' ) )[0]->ID;
wp_set_current_user( $gaffr_racing_admin );

global $wp_rewrite;
$wp_rewrite->set_permalink_structure( '/%postname%/' );
flush_rewrite_rules();

/**
 * Turn lines into rows.
 *
 * @param string $keys  Columns, with spaces between them.
 * @param string $lines One row on each line, with | between the cells.
 * @return array[]
 */
function gaffr_racing_demo_rows( $keys, $lines ) {
	$keys = explode( ' ', $keys );
	$rows = array();
	foreach ( explode( "\n", trim( $lines ) ) as $line ) {
		$rows[] = array_filter( array_combine( $keys, array_map( 'trim', explode( '|', $line ) ) ), 'strlen' );
	}
	return $rows;
}

/**
 * Get the markup of a table of results.
 *
 * @param string $variation  Name of the variation.
 * @param array  $attributes Attributes that differ from it.
 * @return string
 */
function gaffr_racing_demo_results( $variation, $attributes ) {
	return gaffr_racing_block( 'gaffr-racing/results', $attributes + gaffr_racing_results_attributes()[ $variation ] );
}

/**
 * Publish a post, with a live blog when there are entries.
 *
 * @param string  $title   Title.
 * @param string  $slug    Slug.
 * @param string  $excerpt Excerpt.
 * @param string  $content Blocks before the live blog.
 * @param array[] $entries Minute, kind, text, whether it is a key event, driver and value,
 *                         oldest first. Or only rows, for a new running order.
 * @param string  $status  Status of the live blog.
 * @param string  $unit    What the live blog counts: "lap", "hour" or "stage".
 */
function gaffr_racing_demo_post( $title, $slug, $excerpt, $content, $entries = array(), $status = 'ended', $unit = 'lap' ) {
	$liveblog = substr( md5( $slug ), 0, 20 );
	if ( $entries ) {
		$attributes = array(
			'liveblogId'    => $liveblog,
			'showKeyEvents' => true,
			'unit'          => $unit,
		);
		$content   .= gaffr_racing_heading( 'As it happened' ) . gaffr_racing_block( 'gaffr/liveblog', $attributes + gaffr_racing_attributes( 'gaffr/liveblog' ) );
	}
	$post = wp_insert_post(
		wp_slash(
			array(
				'post_title'   => $title,
				'post_name'    => $slug,
				'post_content' => $content,
				'post_status'  => 'publish',
				'post_excerpt' => $excerpt,
				'meta_input'   => array( '_gaffr_racing_demo' => 1 ),
			)
		)
	);
	$send = static function ( $method, $path, $body ) use ( $post, $liveblog ) {
		$request = new WP_REST_Request( $method, '/gaffr/v1/liveblogs/' . $post . '/' . $liveblog . $path );
		$request->set_body_params( $body );
		$response = rest_do_request( $request );
		if ( $response->is_error() ) {
			WP_CLI::error( $response->as_error()->get_error_message() );
		}
	};
	// Entries before the last running order are from before it.
	$last = max( array_merge( array( -1 ), array_keys( array_filter( $entries, static fn( $entry ) => isset( $entry['rows'] ) ) ) ) );
	foreach ( $entries as $index => $entry ) {
		if ( isset( $entry['rows'] ) ) {
			$send(
				'PUT',
				'',
				array(
					'follower' => array(
						'name'       => 'gaffr-racing/results',
						'attributes' => $entry,
					),
				)
			);
			continue;
		}
		list( $minute, $kind, $text, $is_key ) = $entry;

		$send(
			'POST',
			'/entries',
			array(
				'minute'  => $minute,
				'kind'    => $kind ? 'racing-' . $kind : '',
				'content' => $text,
				'pinned'  => $is_key,
				'player'  => $entry[4] ?? '',
				'value'   => $entry[5] ?? '',
			) + ( $index < $last ? array( 'date' => time() - ( $last - $index ) * 2 * MINUTE_IN_SECONDS ) : array() )
		);
	}
	if ( $entries ) {
		$send( 'PUT', '', array( 'status' => $status ) );
	}
	WP_CLI::log( get_permalink( $post ) );
}

gaffr_racing_demo_post(
	'Varnholt wins at Thornmere from third on the grid',
	'racing-report',
	'A late move at turn 4 decides the sixth round of the Corvane Series.',
	gaffr_racing_demo_results(
		'race',
		array(
			'caption' => 'Thornmere 200',
			'note'    => 'Round 6 of the Corvane Series, 52 laps',
			'columns' => array( 'change', 'number', 'team', 'grid', 'laps', 'time', 'pits', 'best', 'points' ),
			'rows'    => gaffr_racing_demo_rows(
				'position state number name team grid laps time pits best points',
				'
|    |27|Ilse Varnholt  |Quillgate  |3 |52|1:31:07.482|2|1:22.904|25+1
|    |8 |Tobin Achterra |Brindlecott|1 |52|+2.114     |2|1:23.118|18
|    |14|Priya Caldesh  |Pellworth  |2 |52|+9.870     |2|1:23.342|15
|    |5 |Joren Veik     |Pellworth  |9 |52|+24.006    |1|1:23.977|12
|    |31|Lucia Marrable |Quillgate  |5 |52|+31.559    |2|1:23.401|10
|    |44|Rafe Ondaro    |Varrick    |4 |51|+1 lap     |3|1:23.226|8
|    |19|Mika Solvane   |Varrick    |8 |51|+1 lap     |2|1:24.510|6
|    |2 |Edda Rourke    |Brindlecott|7 |51|+1 lap     |2|1:24.638|4
9|dnf|63|Lio Brandvane  |Sunderly   |11|49|Clutch     |2|1:25.015|2
|dnf |77|Anneke Torvill |Sunderly   |6 |23|Collision with number 2 at the hairpin|1|1:24.733|
|dsq |10|Cato Immerling |Halvorne   |10|52|Fuel sample|2|1:24.120|
|dns |21|Wren Ashgrove  |Halvorne   |12|  |Gearbox    | |        |
'
			),
		)
	)
);

gaffr_racing_demo_post(
	'Live: Varnholt and Achterra fight for the lead at Thornmere',
	'racing-circuit',
	'The sixth round of the Corvane Series, 52 laps, as it happens.',
	gaffr_racing_demo_results(
		'race',
		array(
			'caption' => 'Thornmere 200',
			'note'    => 'Round 6 of the Corvane Series',
			'total'   => '52',
			'columns' => array( 'change', 'number', 'team', 'grid', 'gap', 'pits', 'best' ),
			'rows'    => gaffr_racing_demo_rows(
				'number name team grid',
				'
8 |Tobin Achterra |Brindlecott|1
14|Priya Caldesh  |Pellworth  |2
27|Ilse Varnholt  |Quillgate  |3
44|Rafe Ondaro    |Varrick    |4
31|Lucia Marrable |Quillgate  |5
77|Anneke Torvill |Sunderly   |6
2 |Edda Rourke    |Brindlecott|7
19|Mika Solvane   |Varrick    |8
5 |Joren Veik     |Pellworth  |9
10|Cato Immerling |Halvorne   |10
'
			),
		)
	)
	. gaffr_racing_demo_results(
		'qualifying',
		array(
			'caption' => 'Qualifying',
			'rows'    => gaffr_racing_demo_rows(
				'state name team part1 part2 part3',
				'
|Tobin Achterra|Brindlecott|1:21.877|1:21.204|1:20.689
|Priya Caldesh |Pellworth  |1:21.930|1:21.115|1:20.702
|Ilse Varnholt |Quillgate  |1:22.014|1:21.260|1:20.835
|Rafe Ondaro   |Varrick    |1:21.990|1:21.398|1:21.077
|Lucia Marrable|Quillgate  |1:22.305|1:21.640|
|Anneke Torvill|Sunderly   |1:22.411|1:21.702|
|Edda Rourke   |Brindlecott|1:22.968|        |
|Mika Solvane  |Varrick    |1:23.050|        |
dnq|Wren Ashgrove|Halvorne |1:29.774|        |
'
			),
		)
	),
	array(
		array( '', 'weather', 'Dry and 24 degrees at Thornmere, with rain expected after three o’clock.', false ),
		array( '1', 'start', 'Lights out. Achterra holds the lead into the first turn.', true ),
		array( '1', 'overtake', 'Varnholt passes Caldesh around the outside.', false, 'Ilse Varnholt', '2' ),
		array( '12', 'boost', 'Ondaro uses his first power boost and closes to within a second of Caldesh.', false ),
		array( '19', 'pit-stop', 'Varnholt stops first, for hard tires. 2.4 seconds.', false, 'Ilse Varnholt' ),
		array( '23', 'incident', 'Torvill and Rourke touch at the hairpin. Torvill is in the barrier and says that she is fine.', false, 'Anneke Torvill' ),
		array( '23', 'safety-car', 'The safety car is out while the barrier is repaired.', true ),
		array( '24', 'retirement', '', false, 'Anneke Torvill', 'Collision' ),
		array( '27', 'green-flag', 'Racing again, with Achterra ahead of Varnholt and Caldesh.', false ),
		array( '34', 'penalty', 'Five seconds, for speeding in the pit lane.', false, 'Rafe Ondaro' ),
		array( '41', 'overtake', 'Varnholt is through! She brakes later than Achterra into turn 4 and leads the race.', true, 'Ilse Varnholt', '1' ),
		array(
			'rows' => gaffr_racing_demo_rows(
				'state number name team grid gap pits best time',
				'
|27|Ilse Varnholt  |Quillgate  |3 |      |2|1:23.310|
|8 |Tobin Achterra |Brindlecott|1 |+0.8  |2|1:23.118|
|14|Priya Caldesh  |Pellworth  |2 |+7.4  |2|1:23.342|
|5 |Joren Veik     |Pellworth  |9 |+7.9  |1|1:23.977|
|31|Lucia Marrable |Quillgate  |5 |+22.6 |2|1:23.401|
|44|Rafe Ondaro    |Varrick    |4 |+30.2 |2|1:23.226|
|19|Mika Solvane   |Varrick    |8 |+41.7 |2|1:24.510|
|2 |Edda Rourke    |Brindlecott|7 |+55.0 |2|1:24.638|
|10|Cato Immerling |Halvorne   |10|+1 lap|2|1:24.920|
dnf|77|Anneke Torvill|Sunderly |6 |      |1|1:24.733|Collision
'
			),
		),
		array( '45', 'overtake', 'Veik has fresher tires and takes third from his teammate.', true, 'Joren Veik', '3' ),
		array( '48', 'fastest-lap', 'Varnholt pulls away.', false, 'Ilse Varnholt', '1:22.904' ),
	),
	'live'
);

gaffr_racing_demo_post(
	'Quillgate keeps the lead after six hours at Vastmoor',
	'racing-endurance',
	'Two cars finish on the same lap, and grand touring comes down to eight seconds.',
	gaffr_racing_demo_results(
		'endurance',
		array(
			'caption' => 'Vastmoor 6 Hours',
			'note'    => 'Final classification',
			'total'   => '6',
			'columns' => array( 'number', 'crew', 'class', 'car', 'laps', 'gap', 'pits', 'best' ),
			'rows'    => gaffr_racing_demo_rows(
				'state class number name crew car laps gap pits best',
				'
|Prototype|8|Quillgate Racing|Varnholt / Solvane / Ondaro|Quillgate Q9|214| |7|1:31.408
|Prototype|11|Varrick Motorsport|Caldesh / Veik / Rourke|Varrick V12R|214|+41.220|7|1:31.277
|Prototype|7|Quillgate Racing|Immerling / Ashgrove|Quillgate Q9|213|+1 lap|8|1:31.690
dnf|Prototype|50|Halvorne|Torvill / Brandvane|Halvorne LX|88|Hybrid system|3|1:32.004
|Grand touring|63|Pellworth GT|Marrable / Achterra / Fenwarren|Pellworth P4|196| |8|1:41.115
|Grand touring|92|Team Brindlecott|Osterby / Lindqvale|Brindle GT|196|+8.034|8|1:41.302
|Grand touring|21|Sunderly by Norrow|Castellane / Drummore / Ives|Sunderly S3|195|+1 lap|9|1:41.870
nc|Grand touring|34|Tarn Valley Racing|Quennell / Aldermoor|Pellworth P4|121|+75 laps|11|1:42.516
'
			),
		)
	),
	array(
		array( 'Start', 'start', 'Thirty-one cars leave for six hours at Vastmoor.', false ),
		array( '1 h 10', 'driver-change', 'Solvane takes over the number 8 from Varnholt.', false ),
		array( '2 h 31', 'retirement', 'The number 50 is pushed into the garage and does not come back.', true ),
		array( '3 h 45', 'virtual-safety-car', 'Debris in the last turn. All cars slow down.', false ),
		array( '5 h 58', 'pit-stop', 'A last splash of fuel for the number 11. That settles it.', true ),
		array( '6', 'finish', 'Quillgate wins overall, and Pellworth in grand touring by eight seconds.', true ),
	),
	'ended',
	'hour'
);

gaffr_racing_demo_post(
	'Solvane leads the Orrinvale Rally by four tenths',
	'racing-rally',
	'Five stages remain, and the first two cars are almost level.',
	gaffr_racing_demo_results(
		'rally',
		array(
			'caption' => 'Orrinvale Rally',
			'note'    => 'Overall after stage 9',
			'total'   => '14',
			'columns' => array( 'change', 'number', 'crew', 'car', 'time', 'gap', 'interval', 'penalty' ),
			'rows'    => gaffr_racing_demo_rows(
				'state change number name crew car time gap interval penalty',
				'
|+1|4 |Mika Solvane  |Edda Rourke   |Quillgate R|1:21:32.9|        |      |
|-1|9 |Rafe Ondaro   |Lio Brandvane |Varrick RX |1:21:33.3|+0.4    |+0.4  |
|0 |1 |Ilse Varnholt |Cato Immerling|Quillgate R|1:22:52.0|+1:19.1 |+1:18.7|0:10
|+2|17|Joren Veik    |Wren Ashgrove |Pellworth 4|1:23:40.6|+2:07.7 |+48.6 |
|-1|3 |Priya Caldesh |Anneke Torvill|Varrick RX |1:23:58.2|+2:25.3 |+17.6 |
|-1|22|Lucia Marrable|Tobin Achterra|Pellworth 4|1:26:01.9|+4:29.0 |+2:03.7|0:20
out| |6|Osk Fenwarren|Pell Drummore |Varrick RX |Suspension| | |
'
			),
		)
	)
	. gaffr_racing_demo_results(
		'rally',
		array(
			'caption' => 'Stage 9: Lake Orrin',
			'note'    => '18.4 kilometers, gravel',
			'columns' => array( 'crew', 'time', 'gap' ),
			'rows'    => gaffr_racing_demo_rows(
				'position name crew time gap',
				'
  |Mika Solvane  |Edda Rourke   |9:48.2|
=2|Rafe Ondaro   |Lio Brandvane |9:51.6|+3.4
=2|Joren Veik    |Wren Ashgrove |9:51.6|+3.4
  |Ilse Varnholt |Cato Immerling|9:55.0|+6.8
'
			),
		)
	),
	array(
		array( 'SS7', 'stage', 'Ondaro wins stage 7 and leads by 6.1 seconds.', false ),
		array( 'SS8', 'incident', 'Fenwarren hits a rock and stops with broken suspension. He can restart tomorrow.', true ),
		array( 'SS9', 'stage', 'Solvane is fastest at Lake Orrin and takes the lead, by four tenths.', true ),
	),
	'live',
	'stage'
);

$gaffr_racing_drivers                  = array(
	'caption'      => 'Corvane Series, drivers',
	'showMovement' => true,
	'rows'         => gaffr_racing_demo_rows(
		'team racing-team played racing-wins racing-podiums racing-dropped points movement',
		'
Ilse Varnholt |Quillgate  |6|3|5|4|118|+1
Tobin Achterra|Brindlecott|6|2|4|6|112|-1
Priya Caldesh |Pellworth  |6|1|3|0|87|0
Joren Veik    |Pellworth  |6|0|2|1|61|+2
Rafe Ondaro   |Varrick    |6|0|2|2|58|-1
Lucia Marrable|Quillgate  |6|0|1|0|49|-1
'
	),
) + gaffr_racing_attributes( 'gaffr/standings' );
$gaffr_racing_drivers['hiddenColumns'] = array_values( array_diff( $gaffr_racing_drivers['hiddenColumns'], array( 'racing-dropped' ) ) );
$gaffr_racing_teams                    = array(
	'caption' => 'Corvane Series, teams',
	'rows'    => gaffr_racing_demo_rows(
		'team played racing-wins racing-podiums points',
		'
Quillgate  |6|3|6|167
Pellworth  |6|1|5|148
Brindlecott|6|2|4|131
Varrick    |6|0|2|79
'
	),
) + gaffr_racing_attributes( 'gaffr/standings' );
$gaffr_racing_teams['hiddenColumns'][] = 'racing-team';

$gaffr_racing_teams['labels']['team'] = 'Team';

gaffr_racing_demo_post(
	'The Corvane Series after six rounds',
	'racing-championship',
	'Varnholt takes the lead from Achterra.',
	gaffr_racing_block( 'gaffr/standings', $gaffr_racing_drivers ) . gaffr_racing_block( 'gaffr/standings', $gaffr_racing_teams )
);

<?php
/**
 * The sport: columns of a championship table.
 *
 * @package gaffr-racing
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Add racing to the sports.
 *
 * @param array[] $sports Sports, keyed by slug.
 * @return array[]
 */
function gaffr_racing_sport( $sports ) {
	$sports['racing'] = array(
		// None of the kinds that all sports share: a race has no cards, substitutions or halves.
		'kinds'   => array(),
		// What a number alone is. A live blog uses the first one, unless its pattern or the
		// editor says something else.
		'units'   => array(
			'lap'   => array(
				'label' => __( 'Lap', 'gaffr-racing' ),
				/* translators: %s: number of a lap, such as 23. */
				'text'  => _x( 'Lap %s', 'number of a lap', 'gaffr-racing' ),
				'help'  => __( 'Such as 23, 3 h 45 or SS9. A number is a lap.', 'gaffr-racing' ),
				// Nobody reads a lap for longer than it can last.
				'lasts' => 2 * MINUTE_IN_SECONDS,
			),
			'hour'  => array(
				'label' => __( 'Hour', 'gaffr-racing' ),
				/* translators: %s: which hour of a race it is, such as 14. */
				'text'  => _x( 'Hour %s', 'number of an hour', 'gaffr-racing' ),
				'help'  => __( 'Such as 14 or 3 h 45. A number is an hour.', 'gaffr-racing' ),
				'lasts' => HOUR_IN_SECONDS,
			),
			'stage' => array(
				'label' => __( 'Stage', 'gaffr-racing' ),
				/* translators: %s: number of a rally stage, such as 9. */
				'text'  => _x( 'SS%s', 'number of a special stage', 'gaffr-racing' ),
				'help'  => __( 'Such as 9 or 14:30. A number is a stage.', 'gaffr-racing' ),
			),
		),
		'columns' => array(
			'racing-team'    => array(
				'short'    => __( 'Team', 'gaffr-racing' ),
				'label'    => __( 'Team', 'gaffr-racing' ),
				'priority' => 20,
				'text'     => true,
			),
			// A higher number starts a new round, which is how Gaffr knows who has moved.
			'played'         => array(
				'short'    => _x( 'R', 'rounds', 'gaffr-racing' ),
				'label'    => __( 'Rounds', 'gaffr-racing' ),
				'priority' => 40,
			),
			'racing-wins'    => array(
				'short'    => _x( 'Wins', 'races won', 'gaffr-racing' ),
				'label'    => __( 'Wins', 'gaffr-racing' ),
				'priority' => 80,
			),
			'racing-podiums' => array(
				'short'    => _x( 'Pod', 'podiums', 'gaffr-racing' ),
				'label'    => __( 'Podiums', 'gaffr-racing' ),
				'priority' => 50,
			),
			'racing-dropped' => array(
				'short'    => _x( 'Drop', 'dropped points', 'gaffr-racing' ),
				'label'    => __( 'Dropped points', 'gaffr-racing' ),
				'priority' => 30,
			),
			'points'         => array(
				'short' => _x( 'Pts', 'points', 'gaffr-racing' ),
				'label' => __( 'Points', 'gaffr-racing' ),
			),
		),
	);
	return $sports;
}
add_filter( 'gaffr_sports', 'gaffr_racing_sport' );

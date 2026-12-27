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

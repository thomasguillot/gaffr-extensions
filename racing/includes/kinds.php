<?php
/**
 * Kinds of entries: what can happen in a race or on a stage.
 *
 * @package gaffr-racing
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Add the kinds.
 *
 * Every slug starts with "racing-", because it is saved with the entries, and every kind
 * has the sport, so that posts about other sports do not offer it. None has a team or
 * points: a race has no two sides, and its result is typed.
 *
 * @param array[] $kinds Kinds, keyed by slug.
 * @return array[]
 */
function gaffr_racing_kinds( $kinds ) {
	$labels = array(
		'racing-start'              => array( __( 'Start', 'gaffr-racing' ), 'racing-lights' ),
		'racing-overtake'           => array( __( 'Overtake', 'gaffr-racing' ), 'racing-overtake' ),
		'racing-pit-stop'           => array( __( 'Pit stop', 'gaffr-racing' ), 'racing-wheel' ),
		'racing-driver-change'      => array( __( 'Driver change', 'gaffr-racing' ), 'substitution' ),
		'racing-fastest-lap'        => array( __( 'Fastest lap', 'gaffr-racing' ), 'racing-stopwatch' ),
		'racing-boost'              => array( __( 'Power boost', 'gaffr-racing' ), 'racing-boost' ),
		'racing-stage'              => array( __( 'Stage finish', 'gaffr-racing' ), 'racing-stage' ),
		'racing-incident'           => array( __( 'Incident', 'gaffr-racing' ), 'racing-incident' ),
		'racing-yellow-flag'        => array( __( 'Yellow flag', 'gaffr-racing' ), 'racing-yellow-flag' ),
		'racing-safety-car'         => array( __( 'Safety car', 'gaffr-racing' ), 'racing-safety-car' ),
		'racing-virtual-safety-car' => array( __( 'Virtual safety car', 'gaffr-racing' ), 'racing-safety-car' ),
		'racing-red-flag'           => array( __( 'Red flag', 'gaffr-racing' ), 'racing-red-flag' ),
		'racing-green-flag'         => array( __( 'Green flag', 'gaffr-racing' ), 'racing-green-flag' ),
		'racing-penalty'            => array( __( 'Penalty', 'gaffr-racing' ), 'racing-penalty' ),
		'racing-retirement'         => array( __( 'Retirement', 'gaffr-racing' ), 'racing-retirement' ),
		'racing-weather'            => array( __( 'Weather', 'gaffr-racing' ), 'racing-weather' ),
		'racing-finish'             => array( __( 'Finish', 'gaffr-racing' ), 'racing-finish' ),
	);
	$racing = array();
	foreach ( $labels as $slug => list( $label, $icon ) ) {
		$racing[ $slug ] = array(
			'label' => $label,
			'icon'  => $icon,
			'sport' => 'racing',
		);
	}

	// In the menu, a race comes before the cards and halves that every sport shares.
	return array_slice( $kinds, 0, 1 ) + $racing + $kinds;
}
add_filter( 'gaffr_kinds', 'gaffr_racing_kinds' );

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
 * points, because a race has no two sides. Those with a driver change the results that
 * follow the live blog. See includes/follow.php.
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
		'racing-disqualification'   => array( __( 'Disqualified', 'gaffr-racing' ), 'racing-black-flag' ),
		'racing-retirement'         => array( __( 'Retirement', 'gaffr-racing' ), 'racing-retirement' ),
		'racing-weather'            => array( __( 'Weather', 'gaffr-racing' ), 'racing-weather' ),
		'racing-finish'             => array( __( 'Finish', 'gaffr-racing' ), 'racing-finish' ),
	);
	$driver = _x( 'Driver or car', 'whom an entry is about', 'gaffr-racing' );
	$place  = array(
		'player'     => $driver,
		'value'      => __( 'New place', 'gaffr-racing' ),
		/* translators: %s: place, such as 1. */
		'value_text' => _x( 'P%s', 'place in a race', 'gaffr-racing' ),
	);
	$fields = array(
		'racing-overtake'         => $place,
		'racing-incident'         => $place,
		'racing-penalty'          => $place,
		'racing-pit-stop'         => array( 'player' => $driver ),
		'racing-fastest-lap'      => array(
			'player' => $driver,
			'value'  => __( 'Lap time', 'gaffr-racing' ),
		),
		'racing-retirement'       => array(
			'player' => $driver,
			'value'  => __( 'Reason', 'gaffr-racing' ),
		),
		'racing-disqualification' => array(
			'player' => $driver,
			'value'  => __( 'Reason', 'gaffr-racing' ),
		),
	);
	$racing = array();
	foreach ( $labels as $slug => list( $label, $icon ) ) {
		$racing[ $slug ] = array(
			'label' => $label,
			'icon'  => $icon,
			'sport' => 'racing',
		) + ( $fields[ $slug ] ?? array() );
	}

	// In the menu, a race comes before the cards and halves that every sport shares.
	return array_slice( $kinds, 0, 1 ) + $racing + $kinds;
}
add_filter( 'gaffr_kinds', 'gaffr_racing_kinds' );

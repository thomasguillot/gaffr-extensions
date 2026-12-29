<?php
/**
 * Kinds of entries: what can happen in a rugby match.
 *
 * @package gaffr-rugby
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Add the kinds.
 *
 * Cards, substitutions and the start and end of a half are in Gaffr already. Every slug
 * starts with "rugby-", because it is saved with the entries, and every kind has the
 * sport, so that soccer posts do not offer it.
 *
 * @param array[] $kinds Kinds, keyed by slug.
 * @return array[]
 */
function gaffr_rugby_kinds( $kinds ) {
	$rugby = array(
		'rugby-try'         => array(
			'label'  => __( 'Try', 'gaffr-rugby' ),
			'short'  => _x( 'try', 'way to score, after the minute', 'gaffr-rugby' ),
			'icon'   => 'rugby-ball',
			'points' => 5,
		),
		'rugby-conversion'  => array(
			'label'  => __( 'Conversion', 'gaffr-rugby' ),
			'short'  => _x( 'con', 'conversion, abbreviated', 'gaffr-rugby' ),
			'icon'   => 'rugby-kick',
			'points' => 2,
		),
		'rugby-penalty'     => array(
			'label'  => __( 'Penalty goal', 'gaffr-rugby' ),
			'short'  => _x( 'pen', 'penalty, abbreviated', 'gaffr-rugby' ),
			'icon'   => 'rugby-kick',
			'points' => 3,
		),
		'rugby-drop-goal'   => array(
			'label'  => __( 'Drop goal', 'gaffr-rugby' ),
			'short'  => _x( 'drop', 'drop goal, abbreviated', 'gaffr-rugby' ),
			'icon'   => 'rugby-kick',
			'points' => 3,
		),
		'rugby-penalty-try' => array(
			'label'  => __( 'Penalty try', 'gaffr-rugby' ),
			'short'  => _x( 'pen try', 'penalty try, abbreviated', 'gaffr-rugby' ),
			'icon'   => 'rugby-ball',
			'points' => 7,
		),
		'rugby-missed-kick' => array(
			'label' => __( 'Missed kick', 'gaffr-rugby' ),
			'icon'  => 'rugby-missed-kick',
			'team'  => true,
		),
		'rugby-red-card-20' => array(
			'label'     => __( '20-minute red card', 'gaffr-rugby' ),
			'icon'      => 'rugby-red-card-20',
			'team'      => true,
			// It goes into the timeline by itself, as any red card.
			'key_event' => true,
		),
		'rugby-review'      => array(
			'label' => __( 'TMO review', 'gaffr-rugby' ),
			'icon'  => 'review',
		),
	);
	foreach ( $rugby as $slug => $kind ) {
		$rugby[ $slug ]['sport'] = 'rugby';
	}

	// In the menu, the scores come before the cards.
	return array_slice( $kinds, 0, 1 ) + $rugby + $kinds;
}
add_filter( 'gaffr_kinds', 'gaffr_rugby_kinds' );

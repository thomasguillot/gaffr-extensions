<?php
/**
 * The sport: columns of a table, and the field and places of a lineup.
 *
 * @package gaffr-rugby
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Add rugby to the sports.
 *
 * A formation is saved as its numbers. Without this plugin, Gaffr places the players in
 * rows of that size, so the numbers have to add up to the team.
 *
 * @param array[] $sports Sports, keyed by slug.
 * @return array[]
 */
function gaffr_rugby_sport( $sports ) {
	$sports['rugby'] = array(
		'label'      => __( 'Rugby', 'gaffr-rugby' ),
		// The halves of sevens, and of fifteens with extra time.
		'ends'       => array( 7, 14, 40, 80, 90, 100 ),
		'columns'    => array(
			'played'      => array(
				'short' => _x( 'P', 'played', 'gaffr-rugby' ),
				'label' => __( 'Played', 'gaffr-rugby' ),
			),
			'won'         => array(
				'short' => _x( 'W', 'won', 'gaffr-rugby' ),
				'label' => __( 'Won', 'gaffr-rugby' ),
			),
			'drawn'       => array(
				'short' => _x( 'D', 'drawn', 'gaffr-rugby' ),
				'label' => __( 'Drawn', 'gaffr-rugby' ),
			),
			'lost'        => array(
				'short' => _x( 'L', 'lost', 'gaffr-rugby' ),
				'label' => __( 'Lost', 'gaffr-rugby' ),
			),
			'for'         => array(
				'short' => _x( 'PF', 'points for', 'gaffr-rugby' ),
				'label' => __( 'Points for', 'gaffr-rugby' ),
			),
			'against'     => array(
				'short' => _x( 'PA', 'points against', 'gaffr-rugby' ),
				'label' => __( 'Points against', 'gaffr-rugby' ),
			),
			'difference'  => array(
				'short' => _x( 'PD', 'points difference', 'gaffr-rugby' ),
				'label' => __( 'Points difference', 'gaffr-rugby' ),
			),
			'rugby-bonus' => array(
				'short'    => _x( 'BP', 'bonus points', 'gaffr-rugby' ),
				'label'    => __( 'Bonus points', 'gaffr-rugby' ),
				// In a narrow table they explain the points better than W, D and L, which have 70.
				'priority' => 75,
			),
			'points'      => array(
				'short' => _x( 'Pts', 'points', 'gaffr-rugby' ),
				'label' => __( 'Points', 'gaffr-rugby' ),
			),
		),
		'formations' => array(
			'3-2-3-2-4-1' => array(
				'label'  => __( 'Fifteens', 'gaffr-rugby' ),
				// Across and down, in percent. Shirt 1 is first and the full-back last.
				'places' => array(
					array( 26, 10 ),
					array( 50, 10 ),
					array( 74, 10 ),
					array( 37, 29 ),
					array( 63, 29 ),
					array( 18, 41 ),
					array( 82, 41 ),
					array( 50, 42.5 ),
					array( 35, 55.5 ),
					array( 60, 62 ),
					array( 11, 82 ),
					array( 35, 79.5 ),
					array( 65, 79.5 ),
					array( 89, 82 ),
					array( 50, 89 ),
				),
			),
			'3-4'         => array(
				'label'  => __( 'Sevens', 'gaffr-rugby' ),
				'places' => array(
					array( 28, 14 ),
					array( 50, 14 ),
					array( 72, 14 ),
					array( 40, 36 ),
					array( 60, 57 ),
					array( 30, 65 ),
					array( 72, 84 ),
				),
			),
		),
		'field'      => array(
			'label'  => __( 'Rugby markings', 'gaffr-rugby' ),
			'shapes' => '<path d="M0 22h300M0 95h300M0 190h300M0 285h300M0 358h300M138 8v14M162 8v14M138 16h24M138 358v14M162 358v14M138 366h24"/>',
		),
		'table'      => array(
			'win'          => 4,
			'draw'         => 2,
			'loss'         => 0,
			'numbers'      => array(
				'tries' => array(
					'label' => __( 'Tries', 'gaffr-rugby' ),
					'kinds' => array( 'rugby-try', 'rugby-penalty-try' ),
				),
			),
			'options'      => array(
				'tries' => __( 'Bonus point for four tries', 'gaffr-rugby' ),
				'close' => __( 'Bonus point for a defeat by seven or fewer', 'gaffr-rugby' ),
			),
			'bonus'        => 'gaffr_rugby_bonus',
			'bonus_column' => 'rugby-bonus',
			'order'        => array( 'points', 'difference', 'for' ),
			'words'        => array(
				'score' => __( 'Points', 'gaffr-rugby' ),
				'order' => __( 'Points difference, then points scored', 'gaffr-rugby' ),
				/* translators: %s: number of a round in a league. */
				'round' => __( 'Round %s', 'gaffr-rugby' ),
			),
		),
	);
	return $sports;
}
add_filter( 'gaffr_sports', 'gaffr_rugby_sport' );

/**
 * Work out the bonus points of a team in a match.
 *
 * @param int[] $own   Points in "score", and "tries", of the team.
 * @param int[] $other The same of the other team.
 * @param array $play  "options": the rules that are on.
 * @return int
 */
function gaffr_rugby_bonus( $own, $other, $play ) {
	$points = 0;
	if ( ! empty( $play['options']['tries'] ) && ( $own['tries'] ?? 0 ) >= 4 ) {
		++$points;
	}
	$behind = $other['score'] - $own['score'];
	if ( ! empty( $play['options']['close'] ) && $behind > 0 && $behind <= 7 ) {
		++$points;
	}
	return $points;
}

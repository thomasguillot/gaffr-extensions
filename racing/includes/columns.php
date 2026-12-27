<?php
/**
 * What a table of results can have: columns, and ways not to finish.
 *
 * @package gaffr-racing
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Get the columns, in the order in which they show.
 *
 * The keys are saved in posts and never change. "priority" says which columns stay in a
 * narrow table, the highest longest. The first of the gap, the time and the points that a
 * table has always stays. The position and the name are not columns that can be turned off.
 *
 * @return array[] Arrays with a heading, a priority and whether the column is text.
 */
function gaffr_racing_get_columns() {
	return array(
		'change'   => array( __( 'Places gained or lost', 'gaffr-racing' ), 90, false ),
		'number'   => array( _x( 'No.', 'car number', 'gaffr-racing' ), 88, false ),
		'crew'     => array( __( 'Drivers', 'gaffr-racing' ), 0, true ),
		'class'    => array( __( 'Class', 'gaffr-racing' ), 78, true ),
		'team'     => array( __( 'Team', 'gaffr-racing' ), 79, true ),
		'car'      => array( __( 'Car', 'gaffr-racing' ), 70, true ),
		'grid'     => array( __( 'Grid', 'gaffr-racing' ), 45, false ),
		'part1'    => array( _x( 'Q1', 'first part of qualifying', 'gaffr-racing' ), 72, false ),
		'part2'    => array( _x( 'Q2', 'second part of qualifying', 'gaffr-racing' ), 72, false ),
		'part3'    => array( _x( 'Q3', 'third part of qualifying', 'gaffr-racing' ), 72, false ),
		'part4'    => array( _x( 'Q4', 'fourth part of qualifying', 'gaffr-racing' ), 72, false ),
		'part5'    => array( _x( 'Q5', 'fifth part of qualifying', 'gaffr-racing' ), 72, false ),
		'laps'     => array( __( 'Laps', 'gaffr-racing' ), 75, false ),
		'time'     => array( __( 'Time', 'gaffr-racing' ), 80, false ),
		'gap'      => array( __( 'Gap', 'gaffr-racing' ), 85, false ),
		'interval' => array( __( 'Interval', 'gaffr-racing' ), 50, false ),
		'pits'     => array( _x( 'Pits', 'pit stops', 'gaffr-racing' ), 40, false ),
		'best'     => array( __( 'Best lap', 'gaffr-racing' ), 55, false ),
		'penalty'  => array( __( 'Penalty', 'gaffr-racing' ), 35, true ),
		'points'   => array( _x( 'Pts', 'points', 'gaffr-racing' ), 82, false ),
	);
}

/**
 * Get the ways not to finish.
 *
 * The keys are saved in posts and never change.
 *
 * @return array[] Abbreviation and full name.
 */
function gaffr_racing_get_states() {
	return array(
		'dnf' => array( _x( 'DNF', 'did not finish', 'gaffr-racing' ), __( 'Did not finish', 'gaffr-racing' ) ),
		'dns' => array( _x( 'DNS', 'did not start', 'gaffr-racing' ), __( 'Did not start', 'gaffr-racing' ) ),
		'dsq' => array( _x( 'DSQ', 'disqualified', 'gaffr-racing' ), __( 'Disqualified', 'gaffr-racing' ) ),
		'nc'  => array( _x( 'NC', 'not classified', 'gaffr-racing' ), __( 'Not classified', 'gaffr-racing' ) ),
		'dnq' => array( _x( 'DNQ', 'did not qualify', 'gaffr-racing' ), __( 'Did not qualify', 'gaffr-racing' ) ),
		'wd'  => array( _x( 'WD', 'withdrawn', 'gaffr-racing' ), __( 'Withdrawn', 'gaffr-racing' ) ),
		'out' => array( _x( 'OUT', 'out for the day', 'gaffr-racing' ), __( 'Out for the day, can restart', 'gaffr-racing' ) ),
	);
}

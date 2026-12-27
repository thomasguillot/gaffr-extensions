<?php
/**
 * Block variations, which are how an editor chooses racing.
 *
 * @package gaffr-racing
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Get the attributes that make a block of Gaffr one for racing.
 *
 * A table without this plugin has the columns of soccer again. Those are hidden and the
 * headings are saved, so that the drivers and their points stay readable.
 *
 * @param string $block Block name.
 * @return array
 */
function gaffr_racing_attributes( $block ) {
	$attributes = array(
		'gaffr/liveblog'  => array(),
		'gaffr/timeline'  => array(),
		'gaffr/standings' => array(
			'labels'        => array(
				'team'       => __( 'Driver', 'gaffr-racing' ),
				'played'     => _x( 'R', 'rounds', 'gaffr-racing' ),
				'playedName' => __( 'Rounds', 'gaffr-racing' ),
			),
			'hiddenColumns' => array( 'won', 'drawn', 'lost', 'for', 'against', 'difference', 'racing-dropped' ),
		),
	);
	return array( 'sport' => 'racing' ) + $attributes[ $block ];
}

/**
 * Get what a table of results starts with.
 *
 * @return array[] Attributes, keyed by the name of the variation.
 */
function gaffr_racing_results_attributes() {
	return array(
		'race'       => array(
			'columns' => array( 'change', 'team', 'grid', 'laps', 'time', 'points' ),
		),
		'qualifying' => array(
			'columns' => array( 'team', 'part1', 'part2', 'part3', 'time' ),
			// It is over when the race is live.
			'source'  => 'manual',
		),
		'endurance'  => array(
			'columns'      => array( 'number', 'crew', 'class', 'car', 'laps', 'gap', 'pits' ),
			'groupByClass' => true,
			'labels'       => array( 'name' => __( 'Team', 'gaffr-racing' ) ),
		),
		'rally'      => array(
			'columns' => array( 'number', 'crew', 'car', 'time', 'gap' ),
			'labels'  => array( 'crew' => __( 'Co-driver', 'gaffr-racing' ) ),
		),
	);
}

/**
 * Add the variations to the block inserter.
 *
 * @param array[]       $variations Variations of a block.
 * @param WP_Block_Type $block_type Block type.
 * @return array[]
 */
function gaffr_racing_variations( $variations, $block_type ) {
	$keywords = array( __( 'racing', 'gaffr-racing' ), __( 'motorsport', 'gaffr-racing' ) );
	$titles   = array(
		'gaffr/liveblog'  => __( 'Racing Live Blog', 'gaffr-racing' ),
		'gaffr/timeline'  => __( 'Racing Timeline', 'gaffr-racing' ),
		'gaffr/standings' => __( 'Racing Standings', 'gaffr-racing' ),
	);
	if ( isset( $titles[ $block_type->name ] ) ) {
		$variations[] = array(
			'name'       => 'gaffr-racing',
			'title'      => $titles[ $block_type->name ],
			'keywords'   => $keywords,
			'scope'      => array( 'inserter' ),
			'attributes' => gaffr_racing_in_site_language( static fn() => gaffr_racing_attributes( $block_type->name ) ),
			'isActive'   => array( 'sport' ),
		);
	}

	if ( 'gaffr-racing/results' === $block_type->name ) {
		$results = array(
			'race'       => array( __( 'Race Results', 'gaffr-racing' ), __( 'Display who finished where, with gaps and points.', 'gaffr-racing' ) ),
			'qualifying' => array( __( 'Qualifying Results', 'gaffr-racing' ), __( 'Display the times of a qualifying session and its parts.', 'gaffr-racing' ) ),
			'endurance'  => array( __( 'Endurance Results', 'gaffr-racing' ), __( 'Display a race with a ranking for each class.', 'gaffr-racing' ) ),
			'rally'      => array( __( 'Rally Results', 'gaffr-racing' ), __( 'Display the times of a stage or of the whole rally.', 'gaffr-racing' ) ),
		);
		foreach ( gaffr_racing_in_site_language( 'gaffr_racing_results_attributes' ) as $name => $attributes ) {
			$variations[] = array(
				'name'        => $name,
				'title'       => $results[ $name ][0],
				'description' => $results[ $name ][1],
				'keywords'    => $keywords,
				'scope'       => array( 'inserter' ),
				'isDefault'   => 'race' === $name,
				'attributes'  => $attributes,
			);
		}
	}
	return $variations;
}
add_filter( 'get_block_type_variations', 'gaffr_racing_variations', 10, 2 );

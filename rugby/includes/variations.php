<?php
/**
 * Block variations, which are how an editor chooses rugby.
 *
 * @package gaffr-rugby
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Get the attributes that make a block of Gaffr one for rugby.
 *
 * The sport does most of it. The other words are saved in the block as well, so that
 * they stay right when this plugin is turned off.
 *
 * @param string $block Block name.
 * @return array
 */
function gaffr_rugby_attributes( $block ) {
	$attributes = array(
		'gaffr/liveblog'  => array(),
		'gaffr/timeline'  => array(),
		'gaffr/lineup'    => array(
			'formation'     => '3-2-3-2-4-1',
			'showFormation' => false,
			'benchLabel'    => __( 'Replacements', 'gaffr-rugby' ),
			'coachLabel'    => __( 'Head coach', 'gaffr-rugby' ),
		),
		'gaffr/standings' => array(
			'labels' => array(
				'for'            => _x( 'PF', 'points for', 'gaffr-rugby' ),
				'forName'        => __( 'Points for', 'gaffr-rugby' ),
				'against'        => _x( 'PA', 'points against', 'gaffr-rugby' ),
				'againstName'    => __( 'Points against', 'gaffr-rugby' ),
				'difference'     => _x( 'PD', 'points difference', 'gaffr-rugby' ),
				'differenceName' => __( 'Points difference', 'gaffr-rugby' ),
			),
		),
	);
	return array( 'sport' => 'rugby' ) + $attributes[ $block ];
}

/**
 * Get the stats of a match that has none yet.
 *
 * @return array[] Child blocks: name and attributes.
 */
function gaffr_rugby_stats() {
	return array_map(
		static fn( $label ) => array( 'gaffr/match-stat', array( 'label' => $label ) ),
		array(
			__( 'Possession', 'gaffr-rugby' ),
			__( 'Territory', 'gaffr-rugby' ),
			__( 'Carries', 'gaffr-rugby' ),
			__( 'Meters made', 'gaffr-rugby' ),
			__( 'Tackles made', 'gaffr-rugby' ),
			__( 'Turnovers won', 'gaffr-rugby' ),
			__( 'Lineouts won', 'gaffr-rugby' ),
			__( 'Scrums won', 'gaffr-rugby' ),
			__( 'Penalties conceded', 'gaffr-rugby' ),
		)
	);
}

/**
 * Add the variations to the block inserter.
 *
 * @param array[]       $variations Variations of a block.
 * @param WP_Block_Type $block_type Block type.
 * @return array[]
 */
function gaffr_rugby_variations( $variations, $block_type ) {
	$titles = array(
		'gaffr/liveblog'    => __( 'Rugby Live Blog', 'gaffr-rugby' ),
		'gaffr/timeline'    => __( 'Rugby Timeline', 'gaffr-rugby' ),
		'gaffr/lineup'      => __( 'Rugby Lineup', 'gaffr-rugby' ),
		'gaffr/standings'   => __( 'Rugby Standings', 'gaffr-rugby' ),
		'gaffr/match-stats' => __( 'Rugby Match Stats', 'gaffr-rugby' ),
	);
	if ( ! isset( $titles[ $block_type->name ] ) ) {
		return $variations;
	}

	$variation = array(
		'name'     => 'gaffr-rugby',
		'title'    => $titles[ $block_type->name ],
		'keywords' => array( __( 'rugby', 'gaffr-rugby' ), __( 'sevens', 'gaffr-rugby' ) ),
		'scope'    => array( 'inserter' ),
	);
	if ( 'gaffr/match-stats' === $block_type->name ) {
		$variation['innerBlocks'] = gaffr_rugby_stats();
	} else {
		$variation['attributes'] = gaffr_rugby_attributes( $block_type->name );
		$variation['isActive']   = array( 'sport' );
	}
	$variations[] = $variation;
	return $variations;
}
add_filter( 'get_block_type_variations', 'gaffr_rugby_variations', 10, 2 );

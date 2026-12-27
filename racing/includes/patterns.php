<?php
/**
 * Patterns to start the coverage of a race, a rally or a championship from.
 *
 * @package gaffr-racing
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Get the markup of a block that prints itself.
 *
 * @param string $name       Block name.
 * @param array  $attributes Block attributes.
 * @return string
 */
function gaffr_racing_block( $name, $attributes ) {
	return get_comment_delimited_block_content( $name, $attributes, '' ) . "\n\n";
}

/**
 * Get the markup of a table of results that is still empty.
 *
 * @param string $variation Name of the variation.
 * @param string $caption   Title.
 * @param bool   $is_typed  Whether it never follows the live blog.
 * @return string
 */
function gaffr_racing_results_block( $variation, $caption, $is_typed = false ) {
	return gaffr_racing_block( 'gaffr-racing/results', array( 'caption' => $caption ) + ( $is_typed ? array( 'source' => 'manual' ) : array() ) + gaffr_racing_results_attributes()[ $variation ] );
}

/**
 * Get the markup of a heading.
 *
 * @param string $text Text.
 * @return string
 */
function gaffr_racing_heading( $text ) {
	return get_comment_delimited_block_content( 'heading', array(), '<h2 class="wp-block-heading">' . esc_html( $text ) . '</h2>' ) . "\n\n";
}

/**
 * Get the markup of a paragraph to write in.
 *
 * @param string $placeholder What to write.
 * @return string
 */
function gaffr_racing_paragraph( $placeholder ) {
	return get_comment_delimited_block_content( 'paragraph', array( 'placeholder' => $placeholder ), '<p></p>' ) . "\n\n";
}

/**
 * Get the markup of a table for a championship.
 *
 * @param string $caption  Title.
 * @param string $name     Heading of the first column.
 * @param bool   $is_teams Whether it is about teams, which need no column for the team.
 * @return string
 */
function gaffr_racing_standings( $caption, $name, $is_teams = false ) {
	$attributes                   = array( 'caption' => $caption ) + gaffr_racing_attributes( 'gaffr/standings' );
	$attributes['labels']['team'] = $name;
	if ( $is_teams ) {
		$attributes['hiddenColumns'][] = 'racing-team';
	}
	return gaffr_racing_block( 'gaffr/standings', $attributes );
}

/**
 * Get what the patterns put in a post.
 *
 * @return string[] Blocks, keyed by the slug of the pattern.
 */
function gaffr_racing_pattern_contents() {
	$liveblog = static fn( $unit ) => gaffr_racing_block( 'gaffr/liveblog', gaffr_racing_attributes( 'gaffr/liveblog' ) + array( 'unit' => $unit ) );
	return array(
		'race'         => gaffr_racing_paragraph( __( 'Who won, and where was the race decided?', 'gaffr-racing' ) )
			. gaffr_racing_results_block( 'race', __( 'Race results', 'gaffr-racing' ) )
			. gaffr_racing_heading( __( 'As it happened', 'gaffr-racing' ) )
			. $liveblog( 'lap' )
			. gaffr_racing_heading( __( 'Qualifying', 'gaffr-racing' ) )
			. gaffr_racing_results_block( 'qualifying', __( 'Qualifying results', 'gaffr-racing' ) ),
		'endurance'    => gaffr_racing_paragraph( __( 'Who leads each class, and what changed in the last hour?', 'gaffr-racing' ) )
			. gaffr_racing_results_block( 'endurance', __( 'Results by class', 'gaffr-racing' ) )
			. gaffr_racing_heading( __( 'Hour by hour', 'gaffr-racing' ) )
			. $liveblog( 'hour' ),
		'rally'        => gaffr_racing_paragraph( __( 'Who leads, and by how much?', 'gaffr-racing' ) )
			. gaffr_racing_results_block( 'rally', __( 'Overall classification', 'gaffr-racing' ) )
			. gaffr_racing_results_block( 'rally', __( 'Stage times', 'gaffr-racing' ), true )
			. gaffr_racing_heading( __( 'Stage by stage', 'gaffr-racing' ) )
			. $liveblog( 'stage' ),
		'championship' => gaffr_racing_standings( __( 'Drivers', 'gaffr-racing' ), __( 'Driver', 'gaffr-racing' ) )
			. gaffr_racing_standings( __( 'Teams', 'gaffr-racing' ), __( 'Team', 'gaffr-racing' ), true ),
	);
}

/**
 * Register the patterns, once the blocks are there.
 */
function gaffr_racing_patterns() {
	if ( ! gaffr_racing_has_gaffr() ) {
		return;
	}
	register_block_pattern_category( 'gaffr-racing', array( 'label' => __( 'Racing', 'gaffr-racing' ) ) );

	$contents = gaffr_racing_in_site_language( 'gaffr_racing_pattern_contents' );
	$patterns = array(
		'race'         => array( __( 'Race Coverage', 'gaffr-racing' ), __( 'The story of a circuit race, its results and qualifying, and a live blog.', 'gaffr-racing' ) ),
		'endurance'    => array( __( 'Endurance Race Coverage', 'gaffr-racing' ), __( 'A race with classes: the story, a ranking for each class and a live blog.', 'gaffr-racing' ) ),
		'rally'        => array( __( 'Rally Coverage', 'gaffr-racing' ), __( 'The overall classification, the last stage and a live blog.', 'gaffr-racing' ) ),
		'championship' => array( __( 'Racing Championship Tables', 'gaffr-racing' ), __( 'Points and wins of the drivers and of the teams.', 'gaffr-racing' ) ),
	);
	foreach ( $patterns as $slug => list( $title, $description ) ) {
		register_block_pattern(
			'gaffr-racing/' . $slug,
			array(
				'title'       => $title,
				'description' => $description,
				'categories'  => array( 'gaffr-racing' ),
				'postTypes'   => array( 'post', 'page' ),
				'content'     => $contents[ $slug ],
			)
		);
	}
}
// After Gaffr and this plugin have registered their blocks.
add_action( 'init', 'gaffr_racing_patterns', 21 );

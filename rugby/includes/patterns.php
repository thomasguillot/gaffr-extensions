<?php
/**
 * Patterns to start a match or a report from.
 *
 * @package gaffr-rugby
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Get the markup of a block of Gaffr.
 *
 * @param string  $name       Block name.
 * @param array   $attributes Block attributes.
 * @param array[] $children   Child blocks: name and attributes.
 * @return string
 */
function gaffr_rugby_block( $name, $attributes = array(), $children = array() ) {
	$content = '';
	foreach ( $children as list( $child, $child_attributes ) ) {
		$content .= "\n" . get_comment_delimited_block_content( $child, $child_attributes, '' ) . "\n";
	}
	return get_comment_delimited_block_content( $name, $attributes, $content ) . "\n\n";
}

/**
 * Get the lineups of both teams.
 *
 * @return string
 */
function gaffr_rugby_lineups() {
	$lineup = gaffr_rugby_attributes( 'gaffr/lineup' );
	return gaffr_rugby_block( 'gaffr/lineup', array( 'side' => 'home' ) + $lineup )
		. gaffr_rugby_block( 'gaffr/lineup', array( 'side' => 'away' ) + $lineup );
}

/**
 * Get the markup of a heading.
 *
 * @param string $text Text.
 * @return string
 */
function gaffr_rugby_heading( $text ) {
	return get_comment_delimited_block_content( 'heading', array(), '<h2 class="wp-block-heading">' . esc_html( $text ) . '</h2>' ) . "\n\n";
}

/**
 * Register the patterns, once the blocks are there.
 */
function gaffr_rugby_patterns() {
	if ( ! gaffr_rugby_has_gaffr() ) {
		return;
	}
	register_block_pattern_category( 'gaffr-rugby', array( 'label' => __( 'Rugby', 'gaffr-rugby' ) ) );

	register_block_pattern(
		'gaffr-rugby/live-match',
		array(
			'title'       => __( 'Rugby Live Match', 'gaffr-rugby' ),
			'description' => __( 'A live blog with a scoreboard, a timeline, stats and both lineups that follow it.', 'gaffr-rugby' ),
			'categories'  => array( 'gaffr-rugby' ),
			'postTypes'   => array( 'post', 'page' ),
			'content'     => gaffr_rugby_block( 'gaffr/scoreboard' )
				. gaffr_rugby_block( 'gaffr/liveblog', gaffr_rugby_attributes( 'gaffr/liveblog' ) )
				. gaffr_rugby_block( 'gaffr/timeline', gaffr_rugby_attributes( 'gaffr/timeline' ) )
				. gaffr_rugby_block( 'gaffr/match-stats', array(), gaffr_rugby_stats() )
				. gaffr_rugby_lineups(),
		)
	);

	register_block_pattern(
		'gaffr-rugby/match-report',
		array(
			'title'       => __( 'Rugby Match Report', 'gaffr-rugby' ),
			'description' => __( 'A final score, the story, the key moments, stats and both lineups.', 'gaffr-rugby' ),
			'categories'  => array( 'gaffr-rugby' ),
			'postTypes'   => array( 'post', 'page' ),
			'content'     => gaffr_rugby_block(
				'gaffr/scoreboard',
				array(
					'source' => 'manual',
					'state'  => 'ended',
					'status' => __( 'Full time', 'gaffr-rugby' ),
				)
			)
				. get_comment_delimited_block_content( 'paragraph', array( 'placeholder' => __( 'Where was the match won, and who won it?', 'gaffr-rugby' ) ), '<p></p>' ) . "\n\n"
				. gaffr_rugby_heading( __( 'Key moments', 'gaffr-rugby' ) )
				. gaffr_rugby_block( 'gaffr/timeline', array( 'source' => 'manual' ) + gaffr_rugby_attributes( 'gaffr/timeline' ) )
				. gaffr_rugby_heading( __( 'Stats', 'gaffr-rugby' ) )
				. gaffr_rugby_block( 'gaffr/match-stats', array(), gaffr_rugby_stats() )
				. gaffr_rugby_heading( __( 'Lineups', 'gaffr-rugby' ) )
				. gaffr_rugby_lineups(),
		)
	);
}
// After Gaffr has registered its blocks.
add_action( 'init', 'gaffr_rugby_patterns', 20 );

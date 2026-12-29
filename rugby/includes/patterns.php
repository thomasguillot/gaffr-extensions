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
 * Get the markup of a block of WordPress with inner HTML.
 *
 * @param string $name       Block name without "core/".
 * @param array  $attributes Block attributes.
 * @param string $html       HTML that the editor saves for it.
 * @return string
 */
function gaffr_rugby_core_block( $name, $attributes, $html ) {
	return get_comment_delimited_block_content( $name, $attributes, $html ) . "\n\n";
}

/**
 * Get the markup of columns next to each other.
 *
 * @param string[] $columns Content of each column.
 * @param bool     $is_wide Whether they are wider than the text.
 * @return string
 */
function gaffr_rugby_columns( $columns, $is_wide = true ) {
	$html = '';
	foreach ( $columns as $column ) {
		$html .= gaffr_rugby_core_block( 'column', array(), '<div class="wp-block-column">' . trim( $column ) . '</div>' );
	}
	return gaffr_rugby_core_block( 'columns', $is_wide ? array( 'align' => 'wide' ) : array(), '<div class="wp-block-columns' . ( $is_wide ? ' alignwide' : '' ) . '">' . trim( $html ) . '</div>' );
}

/**
 * Get the markup of tabs. The class "gaffr-tabs" has room for the number of new entries.
 *
 * The Tabs block has no HTML anchor. With one, WordPress handles each arrow key twice.
 *
 * @param array $panels Content of each tab, keyed by its anchor: a name and markup.
 * @return string
 */
function gaffr_rugby_tabs( $panels ) {
	$label   = __( 'Match', 'gaffr-rugby' );
	$buttons = '';
	$html    = '';
	foreach ( $panels as $anchor => list( $name, $content ) ) {
		$buttons .= '<button type="button" role="tab">' . esc_html( $name ) . '</button>';
		$html    .= gaffr_rugby_core_block(
			'tab-panel',
			array(
				'label'  => $name,
				'anchor' => $anchor,
			),
			'<section role="tabpanel" tabindex="0" id="' . esc_attr( $anchor ) . '" class="wp-block-tab-panel">' . trim( $content ) . '</section>'
		);
	}
	$list = gaffr_rugby_core_block( 'tab-list', array( 'ariaLabel' => $label ), '<div role="tablist" aria-label="' . esc_attr( $label ) . '" class="wp-block-tab-list">' . $buttons . '</div>' );
	return gaffr_rugby_core_block( 'tabs', array( 'className' => 'gaffr-tabs' ), '<div class="wp-block-tabs gaffr-tabs">' . $list . trim( gaffr_rugby_core_block( 'tab-panels', array(), '<div class="wp-block-tab-panels">' . trim( $html ) . '</div>' ) ) . '</div>' );
}

/**
 * Get the lineups of both teams.
 *
 * @return string[]
 */
function gaffr_rugby_lineups() {
	$lineup = gaffr_rugby_attributes( 'gaffr/lineup' );
	return array(
		gaffr_rugby_block( 'gaffr/lineup', array( 'side' => 'home' ) + $lineup ),
		gaffr_rugby_block( 'gaffr/lineup', array( 'side' => 'away' ) + $lineup ),
	);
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

	$board    = gaffr_rugby_block( 'gaffr/scoreboard', array( 'align' => 'wide' ) );
	$feed     = gaffr_rugby_block( 'gaffr/liveblog', gaffr_rugby_attributes( 'gaffr/liveblog' ) );
	$timeline = gaffr_rugby_block( 'gaffr/timeline', gaffr_rugby_attributes( 'gaffr/timeline' ) );
	$stats    = gaffr_rugby_block( 'gaffr/match-stats', array(), gaffr_rugby_stats() );
	// Both show the competition that is chosen in the live blog.
	$has_league = gaffr_rugby_has_competitions();
	$scores     = gaffr_rugby_block( 'gaffr/live-scores' );
	$table      = gaffr_rugby_block(
		'gaffr/standings',
		array(
			'source'       => 'competition',
			'showMovement' => true,
		) + gaffr_rugby_attributes( 'gaffr/standings' )
	);

	register_block_pattern(
		'gaffr-rugby/live-match',
		array(
			'title'       => __( 'Rugby Live Match', 'gaffr-rugby' ),
			'description' => $has_league
				? __( 'Scoreboard, live scores, table, live blog, timeline, stats and lineups under each other.', 'gaffr-rugby' )
				: __( 'Scoreboard, live blog, timeline, stats and lineups under each other.', 'gaffr-rugby' ),
			'categories'  => array( 'gaffr-rugby' ),
			'postTypes'   => array( 'post', 'page' ),
			'content'     => $board
				. ( $has_league ? gaffr_rugby_columns( array( $scores, $table ) ) : '' )
				. $feed
				. $timeline
				. gaffr_rugby_heading( __( 'By the numbers', 'gaffr-rugby' ) ) . $stats
				. gaffr_rugby_heading( __( 'Lineups', 'gaffr-rugby' ) ) . gaffr_rugby_columns( gaffr_rugby_lineups() ),
		)
	);

	register_block_pattern(
		'gaffr-rugby/live-match-tabs',
		array(
			'title'       => __( 'Rugby Live Match with Tabs', 'gaffr-rugby' ),
			'description' => $has_league
				? __( 'A scoreboard, and tabs with the live blog, stats, lineups, table and live scores.', 'gaffr-rugby' )
				: __( 'A scoreboard, and tabs with the live blog, stats and lineups.', 'gaffr-rugby' ),
			'categories'  => array( 'gaffr-rugby' ),
			'postTypes'   => array( 'post', 'page' ),
			'content'     => $board . gaffr_rugby_tabs(
				array(
					'live'    => array( _x( 'Live', 'tab', 'gaffr-rugby' ), $feed ),
					'stats'   => array( _x( 'Stats', 'tab', 'gaffr-rugby' ), $timeline . $stats ),
					'lineups' => array( _x( 'Lineups', 'tab', 'gaffr-rugby' ), gaffr_rugby_columns( gaffr_rugby_lineups(), false ) ),
				) + ( $has_league ? array(
					'table'  => array( _x( 'Table', 'tab', 'gaffr-rugby' ), $table ),
					'scores' => array( _x( 'Scores', 'tab', 'gaffr-rugby' ), $scores ),
				) : array() )
			),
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
				. implode( gaffr_rugby_lineups() ),
		)
	);
}
// After Gaffr has registered its blocks.
add_action( 'init', 'gaffr_rugby_patterns', 20 );

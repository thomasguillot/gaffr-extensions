<?php
/**
 * Icons: the ball, the posts, and a red card with a clock.
 *
 * @package gaffr-rugby
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Add the icons, drawn as those of WordPress: lines of 1.5 on a grid of 24, between 4
 * and 20.
 *
 * Gaffr leaves out what is not a plain shape, such as a transform.
 *
 * @param string[] $icons Shapes in SVG, keyed by name.
 * @return string[]
 */
function gaffr_rugby_icons( $icons ) {
	$icons['rugby-ball']        = '<path fill="none" stroke="currentColor" stroke-width="1.5" d="M5.92 18.08A8.6 5.6 -45 0 1 18.08 5.92A8.6 5.6 -45 0 1 5.92 18.08ZM5.35 12.14C8.46 13.13 10.87 15.54 11.86 18.65M12.14 5.35C13.13 8.46 15.54 10.87 18.65 11.86"/>';
	$icons['rugby-kick']        = '<path fill="none" stroke="currentColor" stroke-width="1.5" d="M6.75 4v16M17.25 4v16M6.75 14.25h10.5"/><circle cx="12" cy="9" r="1.75"/>';
	$icons['rugby-missed-kick'] = '<path fill="none" stroke="currentColor" stroke-width="1.5" d="M6.75 4v16M17.25 4v16M6.75 14.25h10.5M10 6.75l4 4m0-4-4 4"/>';
	$icons['rugby-red-card-20'] = '<rect class="gaffr-icon__red" x="6.75" y="4.75" width="10.5" height="14.5" rx="1.25" fill="#c8102e" stroke="currentColor" stroke-width="1.5"/><path fill="none" stroke="#fff" stroke-width="1.5" d="M12 8.5v4l2.75 1.75"/>';
	return $icons;
}
add_filter( 'gaffr_icons', 'gaffr_rugby_icons' );

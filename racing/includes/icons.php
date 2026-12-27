<?php
/**
 * Icons: flags, lights, a car, a wheel and other things of a race.
 *
 * @package gaffr-racing
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Add the icons, drawn as those of WordPress: lines of 1.5 on a grid of 24, between 4
 * and 20. The overtake, incident, retirement and weather icons are those of WordPress.
 *
 * Gaffr leaves out what is not a plain shape, such as a transform.
 *
 * @param string[] $icons Shapes in SVG, keyed by name.
 * @return string[]
 */
function gaffr_racing_icons( $icons ) {
	$line = '<path fill="none" stroke="currentColor" stroke-width="1.5" d="%s"/>';
	$flag = '<path%s stroke="currentColor" stroke-width="1.5" d="M6.75 5.25h11.5v8.5H6.75z"/><path fill="none" stroke="currentColor" stroke-width="1.5" d="M6.75 4.5V20"/>';

	$icons['racing-lights']      = sprintf( $line, 'M6 8.25h12a1.25 1.25 0 0 1 1.25 1.25v5a1.25 1.25 0 0 1-1.25 1.25H6a1.25 1.25 0 0 1-1.25-1.25v-5A1.25 1.25 0 0 1 6 8.25Z' ) . '<circle cx="8" cy="12" r="1.25"/><circle cx="12" cy="12" r="1.25"/><circle cx="16" cy="12" r="1.25"/>';
	$icons['racing-green-flag']  = sprintf( $flag, ' fill="#1f9d45"' );
	$icons['racing-yellow-flag'] = sprintf( $flag, ' class="gaffr-icon__fill" fill="#f5c400"' );
	$icons['racing-red-flag']    = sprintf( $flag, ' class="gaffr-icon__red" fill="#c8102e"' );
	$icons['racing-black-flag']  = sprintf( $flag, ' fill="currentColor"' );
	$icons['racing-finish']      = sprintf( $flag, ' fill="none"' ) . '<path d="M7.5 6h3.5v3.5H7.5zM14.5 6h3v3.5h-3zM11 9.5h3.5V13H11z"/>';
	$icons['racing-penalty']     = sprintf( $flag, ' fill="none"' ) . '<path d="M6.75 13.75V5.25h11.5z"/>';
	$icons['racing-safety-car']  = sprintf( $line, 'M4.75 16.25v-3.5l2.5-.75 1.5-3.25h6.5l1.5 3.25 2.5.75v3.5zM10 5.75h4' ) . '<circle cx="8.25" cy="16.5" r="1.75"/><circle cx="15.75" cy="16.5" r="1.75"/>';
	$icons['racing-wheel']       = '<circle fill="none" stroke="currentColor" stroke-width="1.5" cx="12" cy="12" r="7.25"/><circle fill="none" stroke="currentColor" stroke-width="1.5" cx="12" cy="12" r="3"/>';
	$icons['racing-stopwatch']   = '<circle fill="none" stroke="currentColor" stroke-width="1.5" cx="12" cy="13.25" r="6"/>' . sprintf( $line, 'M12 13.75V10M10 4.75h4' );
	$icons['racing-boost']       = '<path fill="none" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round" d="M13 4.75 6.75 13.5H12l-1 5.75 6.25-8.75H12z"/>';
	$icons['racing-stage']       = sprintf( $line, 'M9 4.75 5 19.25M15 4.75l4 14.5M12 5v3M12 10.5v3M12 16v3' );
	$icons['racing-overtake']    = sprintf( $line, 'M3.5 15.5L9 10L13 14L19 8M14 8H19V13' );
	$icons['racing-incident']    = sprintf( $line, 'M12 8L12 13M12 14.5L12 16M4.75 12C4.75 7.99593 7.99594 4.75 12 4.75C16.0041 4.75 19.25 7.99594 19.25 12C19.25 16.0041 16.0041 19.25 12 19.25C7.99594 19.25 4.75 16.0041 4.75 12Z' );
	$icons['racing-retirement']  = sprintf( $line, 'M6.87347 6.87348L17.1265 17.1265M4.75 12C4.75 7.99593 7.99594 4.75 12 4.75C16.0041 4.75 19.25 7.99594 19.25 12C19.25 16.0041 16.0041 19.25 12 19.25C7.99593 19.25 4.75 16.0041 4.75 12Z' );
	$icons['racing-weather']     = sprintf( $line, 'M16.5 10.25C16.5 8.04086 14.7091 6.25 12.5 6.25C10.4456 6.25 8.75298 7.79872 8.5259 9.79233C8.35472 9.76448 8.17905 9.75 8 9.75C6.20507 9.75 4.75 11.2051 4.75 13C4.75 14.7949 6.20507 16.25 8 16.25H16.5C18.0188 16.25 19.25 15.0188 19.25 13.5C19.25 11.9812 18.0188 10.75 16.5 10.75L16.469 10.7502C16.4895 10.5863 16.5 10.4194 16.5 10.25Z' );
	return $icons;
}
add_filter( 'gaffr_icons', 'gaffr_racing_icons' );

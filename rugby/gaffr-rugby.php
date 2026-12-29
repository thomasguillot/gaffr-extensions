<?php
/**
 * Plugin Name:       Gaffr Rugby
 * Plugin URI:        https://github.com/thomasguillot/gaffr-extensions/tree/main/rugby
 * Description:       Rugby union and sevens for the Gaffr blocks: tries and kicks in the live blog, the fifteen on their field, and tables with bonus points.
 * Version:           1.0.0
 * Requires at least: 7.2
 * Requires PHP:      8.3
 * Requires Plugins:  gaffr
 * Author:            Thomas Guillot
 * Author URI:        https://thomasguillot.com/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       gaffr-rugby
 * Domain Path:       /languages
 *
 * @package gaffr-rugby
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/includes/icons.php';
require_once __DIR__ . '/includes/kinds.php';
require_once __DIR__ . '/includes/sport.php';
require_once __DIR__ . '/includes/variations.php';
require_once __DIR__ . '/includes/patterns.php';

/**
 * Whether the blocks are there, from a version of Gaffr that knows other sports.
 *
 * Looks at the blocks, because the functions of Gaffr are private.
 *
 * @return bool
 */
function gaffr_rugby_has_gaffr() {
	$lineup = WP_Block_Type_Registry::get_instance()->get_registered( 'gaffr/lineup' );
	return $lineup && isset( $lineup->attributes['sport'] );
}

/**
 * Whether this version of Gaffr has competitions, with live scores and a table that follows.
 *
 * @return bool
 */
function gaffr_rugby_has_competitions() {
	return WP_Block_Type_Registry::get_instance()->is_registered( 'gaffr/live-scores' );
}

/**
 * Say what is missing without Gaffr, or with an old one.
 */
function gaffr_rugby_missing_notice() {
	if ( ( gaffr_rugby_has_gaffr() && gaffr_rugby_has_competitions() ) || ! current_user_can( 'activate_plugins' ) ) {
		return;
	}
	wp_admin_notice(
		gaffr_rugby_has_gaffr()
			? esc_html__( 'Gaffr Rugby has live scores and league tables, and this version of Gaffr does not know them. Update Gaffr to use them.', 'gaffr-rugby' )
			: esc_html__( 'Gaffr Rugby adds rugby to the blocks of Gaffr. To use it, install and activate Gaffr 1.0 or later.', 'gaffr-rugby' ),
		array( 'type' => 'info' )
	);
}
add_action( 'admin_notices', 'gaffr_rugby_missing_notice' );

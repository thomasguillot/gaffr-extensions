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
 * Say what is missing without Gaffr.
 */
function gaffr_rugby_missing_notice() {
	if ( gaffr_rugby_has_gaffr() || ! current_user_can( 'activate_plugins' ) ) {
		return;
	}
	wp_admin_notice(
		esc_html__( 'Gaffr Rugby adds rugby to the blocks of Gaffr. To use it, install and activate Gaffr 1.0 or later.', 'gaffr-rugby' ),
		array( 'type' => 'info' )
	);
}
add_action( 'admin_notices', 'gaffr_rugby_missing_notice' );

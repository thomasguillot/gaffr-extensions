<?php
/**
 * Plugin Name:       Gaffr Racing
 * Plugin URI:        https://github.com/thomasguillot/gaffr-extensions/tree/main/racing
 * Description:       Motor racing for the Gaffr blocks: flags, pit stops and stages in the live blog, results for circuit races, endurance classes and rallies, and championship tables.
 * Version:           1.0.0
 * Requires at least: 7.2
 * Requires PHP:      8.3
 * Requires Plugins:  gaffr
 * Author:            Thomas Guillot
 * Author URI:        https://thomasguillot.com/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       gaffr-racing
 * Domain Path:       /languages
 *
 * @package gaffr-racing
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/includes/icons.php';
require_once __DIR__ . '/includes/kinds.php';
require_once __DIR__ . '/includes/sport.php';
require_once __DIR__ . '/includes/columns.php';
require_once __DIR__ . '/includes/results.php';
require_once __DIR__ . '/includes/progress.php';
require_once __DIR__ . '/includes/follow.php';
require_once __DIR__ . '/includes/variations.php';
require_once __DIR__ . '/includes/patterns.php';

/**
 * Whether the blocks are there, from a version of Gaffr that knows other sports.
 *
 * Looks at the blocks, because the functions of Gaffr are private.
 *
 * @return bool
 */
function gaffr_racing_has_gaffr() {
	$liveblog = WP_Block_Type_Registry::get_instance()->get_registered( 'gaffr/liveblog' );
	return $liveblog && isset( $liveblog->attributes['sport'] );
}

/**
 * Say what is missing without Gaffr.
 */
function gaffr_racing_missing_notice() {
	if ( gaffr_racing_has_gaffr() || ! current_user_can( 'activate_plugins' ) ) {
		return;
	}
	wp_admin_notice(
		esc_html__( 'Gaffr Racing adds motor racing to the blocks of Gaffr. To use it, install and activate Gaffr 1.0 or later.', 'gaffr-racing' ),
		array( 'type' => 'info' )
	);
}
add_action( 'admin_notices', 'gaffr_racing_missing_notice' );

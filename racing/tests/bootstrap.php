<?php
/**
 * Loads the WordPress test library, Gaffr and this plugin.
 *
 * @package gaffr-racing
 */

$gaffr_racing_tests_dir = getenv( 'WP_TESTS_DIR' );
$gaffr_racing_gaffr_dir = getenv( 'GAFFR_DIR' );
if ( ! $gaffr_racing_tests_dir || ! file_exists( $gaffr_racing_tests_dir . '/includes/functions.php' ) ) {
	echo 'WordPress test library not found. Set WP_TESTS_DIR.' . PHP_EOL;
	exit( 1 );
}
if ( ! $gaffr_racing_gaffr_dir || ! file_exists( $gaffr_racing_gaffr_dir . '/build/standings/block.json' ) ) {
	echo 'Gaffr not found, or not built. Set GAFFR_DIR to its folder.' . PHP_EOL;
	exit( 1 );
}

require_once dirname( __DIR__, 2 ) . '/vendor/autoload.php';
require_once $gaffr_racing_tests_dir . '/includes/functions.php';

tests_add_filter(
	'muplugins_loaded',
	static function () use ( $gaffr_racing_gaffr_dir ) {
		require $gaffr_racing_gaffr_dir . '/gaffr.php';
		require dirname( __DIR__ ) . '/gaffr-racing.php';
	}
);

require $gaffr_racing_tests_dir . '/includes/bootstrap.php';

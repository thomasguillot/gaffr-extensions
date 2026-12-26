<?php
/**
 * Runs a tool from vendor/bin in the folder of every extension.
 *
 * An extension is a folder with a readme.txt.
 *
 * Usage: php bin/each.php <phpcs|phpcbf|phpunit> [arguments]
 *
 * @package gaffr-extensions
 */

$gaffr_extensions_tool = $argv[1] ?? '';
if ( ! in_array( $gaffr_extensions_tool, array( 'phpcs', 'phpcbf', 'phpunit' ), true ) ) {
	fwrite( STDERR, 'Usage: php bin/each.php <phpcs|phpcbf|phpunit> [arguments]' . PHP_EOL );
	exit( 1 );
}

$gaffr_extensions_root   = dirname( __DIR__ );
$gaffr_extensions_failed = 0;
foreach ( glob( $gaffr_extensions_root . '/*/readme.txt' ) as $gaffr_extensions_readme ) {
	$gaffr_extensions_folder = dirname( $gaffr_extensions_readme );
	echo '== ' . basename( $gaffr_extensions_folder ) . PHP_EOL;
	chdir( $gaffr_extensions_folder );
	passthru( implode( ' ', array_map( 'escapeshellarg', array_merge( array( PHP_BINARY, $gaffr_extensions_root . '/vendor/bin/' . $gaffr_extensions_tool ), array_slice( $argv, 2 ) ) ) ), $gaffr_extensions_code );
	$gaffr_extensions_failed = max( $gaffr_extensions_failed, $gaffr_extensions_code );
}
exit( $gaffr_extensions_failed );

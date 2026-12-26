<?php
/**
 * Tests what the plugin adds to WordPress, and what it uses of Gaffr.
 *
 * @package gaffr-rugby
 */

/**
 * The plugin itself.
 */
class Gaffr_Rugby_Plugin_Test extends WP_UnitTestCase {

	/**
	 * Only filters, block names and attributes of Gaffr are public. Its functions,
	 * constants and post meta can change in any version.
	 */
	public function test_uses_only_what_is_public() {
		$private = array();
		foreach ( array_merge( glob( dirname( __DIR__ ) . '/*.php' ), glob( dirname( __DIR__ ) . '/includes/*.php' ) ) as $file ) {
			foreach ( token_get_all( file_get_contents( $file ) ) as $token ) { // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- a local file.
				$is_name = is_array( $token ) && in_array( $token[0], array( T_STRING, T_CONSTANT_ENCAPSED_STRING ), true );
				$name    = $is_name ? trim( $token[1], '\'"' ) : '';
				if ( preg_match( '/^_?gaffr_(?!rugby_)/i', $name ) && ! in_array( $name, array( 'gaffr_icons', 'gaffr_kinds', 'gaffr_sports' ), true ) ) {
					$private[] = basename( $file ) . ': ' . $name;
				}
			}
		}
		$this->assertSame( array(), $private );
	}

	/**
	 * Patterns use blocks and attributes that Gaffr has, and leave the ID of a live
	 * blog to the editor.
	 */
	public function test_patterns() {
		$check = function ( $blocks ) use ( &$check ) {
			foreach ( $blocks as $block ) {
				if ( $block['blockName'] ) {
					$type = WP_Block_Type_Registry::get_instance()->get_registered( $block['blockName'] );
					$this->assertNotNull( $type, $block['blockName'] );
					$this->assertSame( array(), array_diff_key( $block['attrs'], $type->attributes ), $block['blockName'] );
					$this->assertArrayNotHasKey( 'liveblogId', $block['attrs'] );
				}
				$check( $block['innerBlocks'] );
			}
		};
		foreach ( array( 'live-match', 'match-report' ) as $pattern ) {
			$content = WP_Block_Patterns_Registry::get_instance()->get_registered( 'gaffr-rugby/' . $pattern )['content'];
			$this->assertSame( 2, substr_count( $content, 'wp:gaffr/lineup ' ) );
			$check( parse_blocks( $content ) );
		}
	}

	/**
	 * Without the plugin, the numbers of a formation have to place the same team.
	 */
	public function test_formations_add_up() {
		foreach ( gaffr_rugby_sport( array() )['rugby']['formations'] as $numbers => $formation ) {
			$this->assertSame( array_sum( explode( '-', $numbers ) ), count( $formation['places'] ) );
		}
	}

	/**
	 * Without Gaffr there are no patterns, and an administrator reads why.
	 */
	public function test_says_when_gaffr_is_missing() {
		$notice = static function () {
			ob_start();
			gaffr_rugby_missing_notice();
			return ob_get_clean();
		};
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		if ( is_multisite() ) {
			grant_super_admin( get_current_user_id() );
		}
		$this->assertSame( '', $notice() );

		$lineup = WP_Block_Type_Registry::get_instance()->unregister( 'gaffr/lineup' );
		unregister_block_pattern( 'gaffr-rugby/live-match' );
		gaffr_rugby_patterns();
		$text          = $notice();
		$is_registered = WP_Block_Patterns_Registry::get_instance()->is_registered( 'gaffr-rugby/live-match' );
		WP_Block_Type_Registry::get_instance()->register( $lineup );
		gaffr_rugby_patterns();

		$this->assertStringContainsString( 'install and activate Gaffr', $text );
		$this->assertFalse( $is_registered );
	}
}

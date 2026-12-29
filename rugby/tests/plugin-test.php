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
		$root    = dirname( __DIR__ ) . '/';
		$files   = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $root, FilesystemIterator::SKIP_DOTS ) );
		$checked = 0;
		foreach ( new RegexIterator( $files, '/\.php$/' ) as $file ) {
			if ( preg_match( '#^(demo|tests)/#', substr( $file, strlen( $root ) ) ) ) {
				continue;
			}
			++$checked;
			foreach ( token_get_all( file_get_contents( $file ) ) as $token ) { // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- a local file.
				$is_name = is_array( $token ) && in_array( $token[0], array( T_STRING, T_NAME_FULLY_QUALIFIED, T_CONSTANT_ENCAPSED_STRING ), true );
				$name    = $is_name ? trim( $token[1], '\\\'"' ) : '';
				if ( preg_match( '/^_?gaffr_(?!rugby_)/i', $name ) && ! in_array( $name, array( 'gaffr_icons', 'gaffr_kinds', 'gaffr_sports' ), true ) ) {
					$private[] = basename( $file ) . ': ' . $name;
				}
			}
		}
		$this->assertGreaterThan( 1, $checked );
		$this->assertSame( array(), $private );
	}

	/**
	 * An editor finds rugby in the inserter: that is the only way to choose it.
	 */
	public function test_variations() {
		foreach ( array( 'liveblog', 'timeline', 'lineup', 'standings', 'match-stats' ) as $name ) {
			$type      = WP_Block_Type_Registry::get_instance()->get_registered( 'gaffr/' . $name );
			$variation = array_column( $type->get_variations(), null, 'name' )['gaffr-rugby'];
			$this->assertSame( array( 'inserter' ), $variation['scope'] );
			if ( 'match-stats' === $name ) {
				$this->assertNotEmpty( $variation['innerBlocks'] );
				continue;
			}
			$this->assertSame( 'rugby', $variation['attributes']['sport'] );
			$this->assertSame( array(), array_diff_key( $variation['attributes'], $type->attributes ) );
		}
	}

	/**
	 * A lineup has the markings and the places of the sport.
	 */
	public function test_lineup_on_its_field() {
		$attributes    = gaffr_rugby_attributes( 'gaffr/lineup' ) + array( 'players' => array( array( 'name' => 'Rushby' ) ) );
		$lineup        = render_block( parse_blocks( get_comment_delimited_block_content( 'gaffr/lineup', $attributes, '' ) )[0] );
		$sport         = gaffr_rugby_sport( array() )['rugby'];
		list( $x, $y ) = $sport['formations'][ $attributes['formation'] ]['places'][0];
		$this->assertStringContainsString( 'has-pitch-rugby', $lineup );
		$this->assertStringContainsString( trim( $sport['field']['shapes'], '</>' ), $lineup );
		$this->assertStringContainsString( sprintf( '--gaffr-x:%.2F%%;--gaffr-y:%.2F%%', $x, $y ), $lineup );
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
					if ( 'core/tabs' === $block['blockName'] ) {
						$this->assertArrayNotHasKey( 'anchor', $block['attrs'], 'WordPress would handle each arrow key twice.' );
					}
				}
				$check( $block['innerBlocks'] );
			}
		};
		foreach ( array( 'live-match', 'live-match-tabs', 'match-report' ) as $pattern ) {
			$content = WP_Block_Patterns_Registry::get_instance()->get_registered( 'gaffr-rugby/' . $pattern )['content'];
			$this->assertSame( 2, substr_count( $content, 'wp:gaffr/lineup ' ) );
			$check( parse_blocks( $content ) );
		}
	}

	/**
	 * A Gaffr from before competitions has no live scores, and no table that follows them. The
	 * patterns leave both out, and an administrator reads why.
	 */
	public function test_gaffr_without_competitions() {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		if ( is_multisite() ) {
			grant_super_admin( get_current_user_id() );
		}
		$scores = WP_Block_Type_Registry::get_instance()->unregister( 'gaffr/live-scores' );
		gaffr_rugby_patterns();
		$get     = static fn( $name ) => WP_Block_Patterns_Registry::get_instance()->get_registered( 'gaffr-rugby/' . $name );
		$without = array( $get( 'live-match' ), $get( 'live-match-tabs' ) );
		ob_start();
		gaffr_rugby_missing_notice();
		$text = ob_get_clean();
		WP_Block_Type_Registry::get_instance()->register( $scores );
		gaffr_rugby_patterns();

		$this->assertStringContainsString( 'Update Gaffr', $text );
		foreach ( $without as $pattern ) {
			$this->assertDoesNotMatchRegularExpression( '/live-scores|gaffr\/standings|id="(table|scores)"/', $pattern['content'] );
			$this->assertStringNotContainsString( 'table', $pattern['description'] );
			$this->assertStringContainsString( 'wp:gaffr/timeline', $pattern['content'] );
		}
		$this->assertSame( 3, substr_count( $without[1]['content'], '<button' ) );
		$this->assertStringContainsString( 'wp:gaffr/live-scores', $get( 'live-match' )['content'] );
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

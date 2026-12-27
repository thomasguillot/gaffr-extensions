<?php
/**
 * Tests what the plugin adds to WordPress, and what it uses of Gaffr.
 *
 * @package gaffr-racing
 */

/**
 * The plugin itself.
 */
class Gaffr_Racing_Plugin_Test extends WP_UnitTestCase {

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
				if ( preg_match( '/^_?gaffr_(?!racing_)/i', $name ) && ! in_array( $name, array( 'gaffr_icons', 'gaffr_kinds', 'gaffr_sports', 'gaffr_followers' ), true ) ) {
					$private[] = basename( $file ) . ': ' . $name;
				}
			}
		}
		$this->assertGreaterThan( 1, $checked );
		$this->assertSame( array(), $private );
	}

	/**
	 * An editor finds racing in the inserter: that is the only way to choose it.
	 */
	public function test_variations() {
		foreach ( array( 'liveblog', 'timeline', 'standings' ) as $name ) {
			$type      = WP_Block_Type_Registry::get_instance()->get_registered( 'gaffr/' . $name );
			$variation = array_column( $type->get_variations(), null, 'name' )['gaffr-racing'];
			$this->assertSame( array( 'inserter' ), $variation['scope'] );
			$this->assertSame( 'racing', $variation['attributes']['sport'] );
			$this->assertSame( array(), array_diff_key( $variation['attributes'], $type->attributes ) );
		}
		$type       = WP_Block_Type_Registry::get_instance()->get_registered( 'gaffr-racing/results' );
		$variations = array_column( $type->get_variations(), null, 'name' );
		$this->assertSame( array( 'race', 'qualifying', 'endurance', 'rally' ), array_keys( $variations ) );
		foreach ( $variations as $variation ) {
			$this->assertSame( array(), array_diff_key( $variation['attributes'], $type->attributes ) );
			$this->assertSame( array(), array_diff( $variation['attributes']['columns'], array_keys( gaffr_racing_get_columns() ) ) );
		}
	}

	/**
	 * Patterns use blocks and attributes that exist, and leave the ID of a live blog to the
	 * editor.
	 */
	public function test_patterns() {
		foreach ( array( 'race', 'endurance', 'rally', 'championship' ) as $pattern ) {
			$content = WP_Block_Patterns_Registry::get_instance()->get_registered( 'gaffr-racing/' . $pattern )['content'];
			$ours    = 0;
			foreach ( parse_blocks( $content ) as $block ) {
				if ( ! $block['blockName'] ) {
					continue;
				}
				$ours += str_starts_with( $block['blockName'], 'gaffr' ) ? 1 : 0;
				$type  = WP_Block_Type_Registry::get_instance()->get_registered( $block['blockName'] );
				$this->assertNotNull( $type, $block['blockName'] );
				$this->assertSame( array(), array_diff_key( $block['attrs'], $type->attributes ), $block['blockName'] );
				$this->assertArrayNotHasKey( 'liveblogId', $block['attrs'] );
			}
			$this->assertGreaterThan( 1, $ours );
		}
	}

	/**
	 * Every kind is for racing only, has an icon that exists, and changes no score.
	 */
	public function test_kinds() {
		$before = array(
			'update' => array( 'label' => 'Update' ),
			'goal'   => array( 'label' => 'Goal' ),
		);
		$after  = gaffr_racing_kinds( $before );
		$this->assertSame( $before, array_intersect_key( $after, $before ) );
		$icons = apply_filters( 'gaffr_icons', array( 'substitution' => '' ) ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- a filter of Gaffr.
		foreach ( array_diff_key( $after, $before ) as $slug => $kind ) {
			$this->assertStringStartsWith( 'racing-', $slug );
			$this->assertSame( 'racing', $kind['sport'] );
			$this->assertArrayHasKey( $kind['icon'], $icons, $slug );
			$this->assertSame( array(), array_intersect_key( $kind, array_flip( array( 'team', 'points' ) ) ) );
		}
	}

	/**
	 * Gaffr keeps some names of columns for itself, and they are saved in posts.
	 */
	public function test_columns_of_standings() {
		$columns = array_keys( gaffr_racing_sport( array() )['racing']['columns'] );
		$this->assertArrayNotHasKey( 'table', gaffr_racing_sport( array() )['racing'], 'A race has no league of matches.' );
		foreach ( array_diff( $columns, array( 'played', 'points' ) ) as $key ) {
			$this->assertStringStartsWith( 'racing-', $key );
		}
	}

	/**
	 * An entry has its lap as typed, and keeps it without the plugin.
	 */
	public function test_entry_with_and_without_the_plugin() {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'editor' ) ) );
		$id      = 'aaaaaaaaaaaaaaaaaaaa';
		$content = get_comment_delimited_block_content( 'gaffr/liveblog', array( 'liveblogId' => $id ) + gaffr_racing_attributes( 'gaffr/liveblog' ), '' );
		$post    = self::factory()->post->create( array( 'post_content' => $content ) );
		$request = new WP_REST_Request( 'POST', '/gaffr/v1/liveblogs/' . $post . '/' . $id . '/entries' );
		$request->set_body_params(
			array(
				'minute'  => 'Lap 23',
				'kind'    => 'racing-safety-car',
				'content' => 'The safety car is out.',
			)
		);
		$this->assertFalse( rest_do_request( $request )->is_error() );
		$this->go_to( get_permalink( $post ) );

		$with = do_blocks( $content );
		$this->assertStringContainsString( 'Lap 23<', $with );
		$this->assertStringContainsString( 'gaffr-chip--racing-safety-car', $with );

		remove_filter( 'gaffr_kinds', 'gaffr_racing_kinds' );
		$without = do_blocks( $content );
		add_filter( 'gaffr_kinds', 'gaffr_racing_kinds' );
		$this->assertStringContainsString( 'Lap 23<', $without );
		$this->assertStringContainsString( 'The safety car is out.', $without );
	}

	/**
	 * A championship shows its own columns. Without the plugin the names and points stay,
	 * and the columns of soccer do not come back.
	 */
	public function test_championship_with_and_without_the_plugin() {
		$attributes = array(
			'rows' => array(
				array(
					'team'        => 'Ilse Varnholt',
					'played'      => '6',
					'racing-wins' => '3',
					'points'      => '118',
				),
			),
		) + gaffr_racing_attributes( 'gaffr/standings' );
		$content    = get_comment_delimited_block_content( 'gaffr/standings', $attributes, '' );
		$this->assertStringContainsString( '>Wins<', do_blocks( $content ) );

		remove_filter( 'gaffr_sports', 'gaffr_racing_sport' );
		$without = do_blocks( $content );
		add_filter( 'gaffr_sports', 'gaffr_racing_sport' );
		$this->assertStringContainsString( 'Ilse Varnholt', $without );
		$this->assertStringContainsString( '>118<', $without );
		$this->assertStringContainsString( 'Driver', $without );
		$this->assertStringNotContainsString( 'gaffr-standings__drawn', $without );
	}

	/**
	 * A post about soccer is the same with and without the plugin.
	 */
	public function test_soccer_does_not_change() {
		$content = '<!-- wp:gaffr/standings {"rows":[{"team":"Tarrow Bay","played":"3","won":"2","drawn":"0","lost":"1","points":"6"}]} /-->'
			. '<!-- wp:gaffr/timeline --><!-- wp:gaffr/timeline-event {"kind":"goal","minute":"12","player":"Okonjo"} /--><!-- /wp:gaffr/timeline -->';
		$render  = static fn() => preg_replace( '/gaffr-standings-\d+/', '', do_blocks( $content ) );
		$with    = $render();
		remove_filter( 'gaffr_sports', 'gaffr_racing_sport' );
		remove_filter( 'gaffr_kinds', 'gaffr_racing_kinds' );
		remove_filter( 'gaffr_icons', 'gaffr_racing_icons' );
		$without = $render();
		add_filter( 'gaffr_sports', 'gaffr_racing_sport' );
		add_filter( 'gaffr_kinds', 'gaffr_racing_kinds' );
		add_filter( 'gaffr_icons', 'gaffr_racing_icons' );
		$this->assertStringContainsString( 'Tarrow Bay', $with );
		$this->assertSame( $without, $with );
	}

	/**
	 * Without Gaffr an administrator reads why nothing is there.
	 */
	public function test_says_when_gaffr_is_missing() {
		$notice = static function () {
			ob_start();
			gaffr_racing_missing_notice();
			return ob_get_clean();
		};
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		if ( is_multisite() ) {
			grant_super_admin( get_current_user_id() );
		}
		$this->assertSame( '', $notice() );

		$liveblog = WP_Block_Type_Registry::get_instance()->unregister( 'gaffr/liveblog' );
		unregister_block_pattern( 'gaffr-racing/race' );
		gaffr_racing_patterns();
		$text          = $notice();
		$is_registered = WP_Block_Patterns_Registry::get_instance()->is_registered( 'gaffr-racing/race' );
		WP_Block_Type_Registry::get_instance()->register( $liveblog );
		gaffr_racing_patterns();

		$this->assertStringContainsString( 'install and activate Gaffr', $text );
		$this->assertFalse( $is_registered );
	}
}

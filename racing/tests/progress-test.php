<?php
/**
 * Tests the line above the results that says where the race is.
 *
 * @package gaffr-racing
 */

/**
 * The line, from the live blog of a post to the page.
 */
class Gaffr_Racing_Progress_Test extends WP_UnitTestCase {

	const LIVEBLOG = 'progress-live-1';

	/**
	 * Post with a live blog and results.
	 *
	 * @var int
	 */
	private $post_id;

	/**
	 * Make the post.
	 *
	 * @param string $unit   "lap", "hour" or "stage".
	 * @param string $total  Total.
	 * @param string $status Status of the live blog.
	 */
	private function make( $unit = 'lap', $total = '52', $status = 'live' ) {
		$results       = array(
			'total' => $total,
			'rows'  => array( array( 'name' => 'Ann' ) ),
		);
		$this->post_id = self::factory()->post->create(
			array(
				'post_content' => get_comment_delimited_block_content(
					'gaffr/liveblog',
					array(
						'liveblogId' => self::LIVEBLOG,
						'sport'      => 'racing',
						'unit'       => $unit,
					),
					''
				) . get_comment_delimited_block_content( 'gaffr-racing/results', $results, '' ),
			)
		);
		$this->set_status( $status );
	}

	/**
	 * Change the status of the live blog.
	 *
	 * @param string $status Status.
	 */
	private function set_status( $status ) {
		gaffr_update_state( $this->post_id, self::LIVEBLOG, array( 'status' => $status ) );
	}

	/**
	 * Publish an entry.
	 *
	 * @param string $minute  Lap.
	 * @param string $kind    Kind without the prefix.
	 * @param int    $seconds How long ago.
	 */
	private function enter( $minute, $kind = 'overtake', $seconds = 0 ) {
		gaffr_save_entry(
			$this->post_id,
			self::LIVEBLOG,
			array(
				'minute' => $minute,
				'kind'   => 'racing-' . $kind,
				'date'   => time() - $seconds,
			)
		);
	}

	/**
	 * Read the line on the page, and check that open pages get the same.
	 *
	 * @return string
	 */
	private function read() {
		$this->go_to( get_permalink( $this->post_id ) );
		the_post();
		$find = static fn( $html ) => preg_match( '#<p class="gaffr-racing-results__progress"[^>]*>(.*?)</p>#', $html, $line ) ? $line[1] : 'no line';
		$page = $find( do_blocks( get_post( $this->post_id )->post_content ) );
		$open = rest_do_request( new WP_REST_Request( 'GET', '/gaffr/v1/liveblogs/' . $this->post_id . '/' . self::LIVEBLOG . '/updates' ) )->get_data()['blocks']['gaffr-racing/results'];
		$this->assertSame( $page, $find( $open ) );
		return $page;
	}

	/**
	 * From before the start to the end.
	 */
	public function test_a_race() {
		$this->make( 'lap', '52', 'not-started' );
		$this->assertSame( '52 laps', $this->read() );
		$this->set_status( 'live' );
		$this->assertSame( 'Live', $this->read() );
		$this->enter( '41', 'overtake', 60 );
		$this->assertSame( 'Lap 41 of 52', $this->read() );
		$this->enter( '', 'weather', 50 );
		$this->assertSame( 'Lap 41 of 52', $this->read() );
		gaffr_update_count( $this->post_id, self::LIVEBLOG, 42, 41 );
		$this->assertSame( 'Lap 42 of 52', $this->read() );
		gaffr_update_count( $this->post_id, self::LIVEBLOG, 40 );
		$this->assertSame( 'Lap 40 of 52', $this->read(), 'It can go back' );
		$this->enter( '53' );
		$this->assertSame( 'Lap 53', $this->read(), 'A lap above the total is a mistake in one of the two' );
		$this->set_status( 'paused' );
		$this->assertSame( 'Paused', $this->read() );
		$this->set_status( 'ended' );
		$this->assertSame( 'Ended', $this->read() );
		$this->enter( '52', 'finish' );
		$this->assertSame( 'Ended after 52 laps', $this->read() );
	}

	/**
	 * It is never far behind. The open page finds out by itself.
	 */
	public function test_an_old_lap() {
		$this->make();
		$this->enter( '41', 'overtake', 60 );
		$this->go_to( get_permalink( $this->post_id ) );
		the_post();
		$this->assertMatchesRegularExpression( '#data-gaffr-until="' . ( time() + 60 ) . '|' . ( time() + 59 ) . '" data-gaffr-late="Live"#', do_blocks( get_post( $this->post_id )->post_content ) );
		$this->make();
		$this->enter( '41', 'overtake', 130 );
		$this->enter( '41', 'pit-stop' );
		$this->assertSame( 'Live', $this->read(), 'The same lap again is not a new one' );
	}

	/**
	 * Hours and stages change slowly.
	 */
	public function test_hours_and_stages() {
		$this->make( 'hour', '24' );
		$this->enter( '14', 'overtake', 3000 );
		$this->assertSame( 'Hour 14 of 24', $this->read() );
		$this->make( 'stage', '14' );
		$this->enter( 'SS9', 'stage', 9000 );
		$this->assertSame( 'Stage 9 of 14', $this->read() );
		$this->make( 'stage', '' );
		$this->enter( '9', 'stage', 9000 );
		$this->assertSame( 'Stage 9', $this->read() );
	}

	/**
	 * A red flag stands until the race goes on.
	 */
	public function test_red_flag() {
		$this->make();
		$this->enter( '23', 'red-flag', 60 );
		$this->assertSame( 'Red flag', $this->read() );
		$this->enter( '', 'weather', 50 );
		$this->assertSame( 'Red flag', $this->read() );
		$this->enter( '', 'green-flag', 40 );
		$this->assertSame( 'Lap 23 of 52', $this->read() );
		$this->enter( '24', 'red-flag', 30 );
		$this->enter( '25', 'overtake', 20 );
		$this->assertSame( 'Lap 25 of 52', $this->read() );
		$this->enter( '52', 'finish', 10 );
		$this->assertSame( 'Finished', $this->read() );
	}

	/**
	 * The laps are often counted back after a red flag. The race is still stopped.
	 */
	public function test_laps_counted_back_under_a_red_flag() {
		$this->make();
		$this->enter( '40', 'overtake', 60 );
		gaffr_update_count( $this->post_id, self::LIVEBLOG, 42 );
		sleep( 1 );
		$this->enter( '', 'red-flag' );
		sleep( 1 );
		foreach ( array( 41, 40, 41, 42 ) as $lap ) {
			gaffr_update_count( $this->post_id, self::LIVEBLOG, $lap );
			$this->assertSame( 'Red flag', $this->read(), 'Lap ' . $lap );
		}
		gaffr_update_count( $this->post_id, self::LIVEBLOG, 43 );
		$this->assertSame( 'Lap 43 of 52', $this->read(), 'A later lap means that it goes on' );
	}

	/**
	 * Without a live blog there is no line.
	 */
	public function test_no_line() {
		$this->assertStringNotContainsString( 'progress', do_blocks( get_comment_delimited_block_content( 'gaffr-racing/results', array( 'total' => '52', 'rows' => array( array( 'name' => 'Ann' ) ) ), '' ) ) ); // phpcs:ignore WordPress.Arrays.ArrayDeclarationSpacing.AssociativeArrayFound -- short.
	}
}

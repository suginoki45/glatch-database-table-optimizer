<?php
/**
 * Tests for Revisions_Cleaner class
 *
 * @package GlatchDatabaseTableOptimizer\Tests
 */

namespace GlatchDatabaseTableOptimizer\Tests\Unit\Cleaners;

use PHPUnit\Framework\TestCase;
use GlatchDatabaseTableOptimizer\Cleaners\Revisions_Cleaner;
use WpdbMock;

/**
 * Revisions_Cleaner Test Class
 */
class RevisionsCleanerTest extends TestCase {

	/**
	 * WpdbMock instance
	 *
	 * @var WpdbMock
	 */
	private $wpdb_mock;

	/**
	 * Revisions_Cleaner instance
	 *
	 * @var Revisions_Cleaner
	 */
	private $cleaner;

	/**
	 * Set up test fixtures
	 */
	protected function setUp(): void {
		parent::setUp();

		reset_wp_mocks();

		$this->wpdb_mock = new WpdbMock();
		$GLOBALS['wpdb'] = $this->wpdb_mock;

		$this->cleaner = new Revisions_Cleaner();
	}

	/**
	 * Tear down test fixtures
	 */
	protected function tearDown(): void {
		unset( $GLOBALS['wpdb'] );
		parent::tearDown();
	}

	// --- count_affected() tests ---

	/**
	 * Test count_affected returns zero when no excess revisions
	 */
	public function test_count_affected_returns_zero_when_no_excess_revisions(): void {
		$mock_results = array(
			array(
				'post_parent'    => 1,
				'revision_count' => 3,
			),
		);
		$this->wpdb_mock->set_query_result( '/SELECT post_parent, COUNT/s', $mock_results );

		$count = $this->cleaner->count_affected( array( 'keep_count' => 5 ) );

		$this->assertEquals( 0, $count );
	}

	/**
	 * Test count_affected counts excess revisions correctly
	 */
	public function test_count_affected_counts_excess_revisions(): void {
		$mock_results = array(
			array(
				'post_parent'    => 1,
				'revision_count' => 10,
			),
			array(
				'post_parent'    => 2,
				'revision_count' => 8,
			),
		);
		$this->wpdb_mock->set_query_result( '/SELECT post_parent, COUNT/s', $mock_results );

		// (10-5) + (8-5) = 8 excess revisions.
		$count = $this->cleaner->count_affected( array( 'keep_count' => 5 ) );

		$this->assertEquals( 8, $count );
	}

	/**
	 * Test count_affected uses default keep_count of 5
	 */
	public function test_count_affected_uses_default_keep_count(): void {
		$mock_results = array(
			array(
				'post_parent'    => 1,
				'revision_count' => 7,
			),
		);
		$this->wpdb_mock->set_query_result( '/SELECT post_parent, COUNT/s', $mock_results );

		// 7 - 5 = 2 excess revisions.
		$count = $this->cleaner->count_affected();

		$this->assertEquals( 2, $count );
	}

	/**
	 * Test count_affected with keep_count of zero
	 */
	public function test_count_affected_with_keep_count_zero(): void {
		$mock_results = array(
			array(
				'post_parent'    => 1,
				'revision_count' => 5,
			),
		);
		$this->wpdb_mock->set_query_result( '/SELECT post_parent, COUNT/s', $mock_results );

		// All 5 revisions should be counted.
		$count = $this->cleaner->count_affected( array( 'keep_count' => 0 ) );

		$this->assertEquals( 5, $count );
	}

	/**
	 * Test count_affected returns zero when no revisions
	 */
	public function test_count_affected_returns_zero_when_no_revisions(): void {
		$this->wpdb_mock->set_query_result( '/SELECT post_parent, COUNT/s', array() );

		$count = $this->cleaner->count_affected();

		$this->assertEquals( 0, $count );
	}

	// --- dry_run() tests ---

	/**
	 * Test dry_run returns empty when no posts with revisions
	 */
	public function test_dry_run_returns_empty_when_no_revisions(): void {
		$this->wpdb_mock->set_query_result( '/SELECT DISTINCT post_parent/s', array() );

		$result = $this->cleaner->dry_run();

		$this->assertEquals( 0, $result['count'] );
		$this->assertEmpty( $result['items'] );
		$this->assertEquals( 0, $result['posts_affected'] );
	}

	/**
	 * Test dry_run returns revision details
	 */
	public function test_dry_run_returns_revision_details(): void {
		// Mock posts with revisions.
		$this->wpdb_mock->set_query_result( '/SELECT DISTINCT post_parent/s', array( '1' ) );

		// Mock revision data for post 1 (8 revisions, keep 5, delete 3).
		$revisions = array();
		for ( $i = 1; $i <= 8; $i++ ) {
			$revisions[] = array(
				'ID'            => 100 + $i,
				'post_parent'   => 1,
				'size_bytes'    => 500,
				'post_modified' => "2024-01-0$i 10:00:00",
			);
		}
		$this->wpdb_mock->set_query_result( '/SELECT.*ID.*post_parent.*size_bytes/s', $revisions );

		$result = $this->cleaner->dry_run( array( 'keep_count' => 5 ) );

		$this->assertEquals( 3, $result['count'] );
		$this->assertArrayHasKey( 'posts_affected', $result );
		$this->assertEquals( 1, $result['posts_affected'] );
	}

	/**
	 * Test dry_run limits items to 50
	 */
	public function test_dry_run_limits_items_to_50(): void {
		$this->wpdb_mock->set_query_result( '/SELECT DISTINCT post_parent/s', array( '1' ) );

		// Create 60 revisions.
		$revisions = array();
		for ( $i = 1; $i <= 60; $i++ ) {
			$revisions[] = array(
				'ID'            => 100 + $i,
				'post_parent'   => 1,
				'size_bytes'    => 100,
				'post_modified' => sprintf( '2024-01-%02d 10:00:00', min( $i, 28 ) ),
			);
		}
		$this->wpdb_mock->set_query_result( '/SELECT.*ID.*post_parent.*size_bytes/s', $revisions );

		$result = $this->cleaner->dry_run( array( 'keep_count' => 0 ) );

		$this->assertEquals( 60, $result['count'] );
		$this->assertCount( 50, $result['items'] );
	}

	/**
	 * Test dry_run calculates total size correctly
	 */
	public function test_dry_run_calculates_total_size(): void {
		$this->wpdb_mock->set_query_result( '/SELECT DISTINCT post_parent/s', array( '1' ) );

		$revisions = array(
			array(
				'ID'            => 101,
				'post_parent'   => 1,
				'size_bytes'    => 1000,
				'post_modified' => '2024-01-01 10:00:00',
			),
			array(
				'ID'            => 102,
				'post_parent'   => 1,
				'size_bytes'    => 500,
				'post_modified' => '2024-01-02 10:00:00',
			),
		);
		$this->wpdb_mock->set_query_result( '/SELECT.*ID.*post_parent.*size_bytes/s', $revisions );

		$result = $this->cleaner->dry_run( array( 'keep_count' => 0 ) );

		$this->assertEquals( 1500, $result['total_size_bytes'] );
	}

	// --- clean() tests ---

	/**
	 * Test clean returns result structure
	 */
	public function test_clean_returns_result_structure(): void {
		$this->wpdb_mock->set_query_result( '/SELECT DISTINCT post_parent/s', array() );

		$result = $this->cleaner->clean( array( 'keep_count' => 5 ) );

		$this->assertArrayHasKey( 'deleted_count', $result );
		$this->assertArrayHasKey( 'keep_count', $result );
		$this->assertEquals( 5, $result['keep_count'] );
	}

	/**
	 * Test clean returns zero when no revisions
	 */
	public function test_clean_returns_zero_when_no_revisions(): void {
		$this->wpdb_mock->set_query_result( '/SELECT DISTINCT post_parent/s', array() );

		$result = $this->cleaner->clean();

		$this->assertEquals( 0, $result['deleted_count'] );
	}

	/**
	 * Test clean deletes old revisions
	 */
	public function test_clean_deletes_old_revisions(): void {
		$this->wpdb_mock->set_query_result( '/SELECT DISTINCT post_parent/s', array( '1' ) );

		// Mock 8 revisions for post 1.
		$revision_ids = array( '108', '107', '106', '105', '104', '103', '102', '101' );
		$this->wpdb_mock->set_query_result( '/SELECT ID FROM.*post_type.*revision/s', $revision_ids );

		$result = $this->cleaner->clean( array( 'keep_count' => 5 ) );

		// Should delete 3 oldest revisions.
		$this->assertEquals( 3, $result['deleted_count'] );
	}

	/**
	 * Test clean uses default keep_count
	 */
	public function test_clean_uses_default_keep_count(): void {
		$this->wpdb_mock->set_query_result( '/SELECT DISTINCT post_parent/s', array() );

		$result = $this->cleaner->clean();

		$this->assertEquals( 5, $result['keep_count'] );
	}

	/**
	 * Test clean updates last cleanup date
	 */
	public function test_clean_updates_last_cleanup_date(): void {
		$this->wpdb_mock->set_query_result( '/SELECT DISTINCT post_parent/s', array() );

		$this->cleaner->clean();

		$settings = get_option( 'gdto_settings' );
		$this->assertArrayHasKey( 'last_cleanup_date', $settings );
	}
}

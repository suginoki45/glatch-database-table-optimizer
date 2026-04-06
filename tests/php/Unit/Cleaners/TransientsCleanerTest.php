<?php
/**
 * Tests for Transients_Cleaner class
 *
 * @package GlatchDatabaseTableOptimizer\Tests
 */

namespace GlatchDatabaseTableOptimizer\Tests\Unit\Cleaners;

use PHPUnit\Framework\TestCase;
use GlatchDatabaseTableOptimizer\Cleaners\Transients_Cleaner;
use WpdbMock;

/**
 * Transients_Cleaner Test Class
 */
class TransientsCleanerTest extends TestCase {

	/**
	 * WpdbMock instance
	 *
	 * @var WpdbMock
	 */
	private $wpdb_mock;

	/**
	 * Transients_Cleaner instance
	 *
	 * @var Transients_Cleaner
	 */
	private $cleaner;

	/**
	 * Set up test fixtures
	 */
	protected function setUp(): void {
		parent::setUp();

		reset_wp_mocks();

		$this->wpdb_mock      = new WpdbMock();
		$GLOBALS['wpdb']      = $this->wpdb_mock;

		$this->cleaner = new Transients_Cleaner();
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
	 * Test count_affected returns zero when no expired transients
	 */
	public function test_count_affected_returns_zero_when_no_expired_transients(): void {
		$this->wpdb_mock->set_query_result( '/COUNT\(\*\).*_transient_timeout_/s', 0 );

		$count = $this->cleaner->count_affected( array( 'expired_only' => true ) );

		$this->assertEquals( 0, $count );
	}

	/**
	 * Test count_affected returns count of expired transients
	 */
	public function test_count_affected_returns_count_of_expired_transients(): void {
		$this->wpdb_mock->set_query_result( '/COUNT\(\*\).*_transient_timeout_/s', 5 );

		$count = $this->cleaner->count_affected( array( 'expired_only' => true ) );

		$this->assertEquals( 5, $count );
	}

	/**
	 * Test count_affected counts all transients when expired_only is false
	 */
	public function test_count_affected_counts_all_transients_when_expired_only_false(): void {
		$this->wpdb_mock->set_query_result( '/COUNT\(\*\).*_transient_%.*NOT LIKE.*_transient_timeout_/s', 10 );

		$count = $this->cleaner->count_affected( array( 'expired_only' => false ) );

		$this->assertEquals( 10, $count );
	}

	/**
	 * Test count_affected uses expired_only true by default
	 */
	public function test_count_affected_defaults_to_expired_only(): void {
		$this->wpdb_mock->set_query_result( '/COUNT\(\*\).*_transient_timeout_/s', 3 );

		$count = $this->cleaner->count_affected();

		$this->assertEquals( 3, $count );
	}

	// --- dry_run() tests ---

	/**
	 * Test dry_run returns empty when no transients
	 */
	public function test_dry_run_returns_empty_when_no_transients(): void {
		$this->wpdb_mock->set_query_result( '/SELECT.*SUBSTRING.*_transient_/s', array() );

		$result = $this->cleaner->dry_run( array( 'expired_only' => true ) );

		$this->assertEquals( 0, $result['count'] );
		$this->assertEmpty( $result['items'] );
		$this->assertEquals( '0 B', $result['total_size'] );
	}

	/**
	 * Test dry_run returns transient details
	 */
	public function test_dry_run_returns_transient_details(): void {
		$mock_results = array(
			array(
				'name'       => 'test_transient',
				'size_bytes' => 1024,
				'expiration' => time() - 3600,
			),
		);
		$this->wpdb_mock->set_query_result( '/SELECT.*SUBSTRING.*_transient_/s', $mock_results );

		$result = $this->cleaner->dry_run( array( 'expired_only' => true ) );

		$this->assertEquals( 1, $result['count'] );
		$this->assertNotEmpty( $result['items'] );
		$this->assertEquals( '1 KB', $result['total_size'] );
		$this->assertEquals( 1024, $result['total_size_bytes'] );
	}

	/**
	 * Test dry_run limits items to 50
	 */
	public function test_dry_run_limits_items_to_50(): void {
		$mock_results = array();
		for ( $i = 0; $i < 100; $i++ ) {
			$mock_results[] = array(
				'name'       => "test_transient_$i",
				'size_bytes' => 100,
				'expiration' => time() - 3600,
			);
		}
		$this->wpdb_mock->set_query_result( '/SELECT.*SUBSTRING.*_transient_/s', $mock_results );

		$result = $this->cleaner->dry_run();

		$this->assertEquals( 100, $result['count'] );
		$this->assertCount( 50, $result['items'] );
	}

	/**
	 * Test dry_run calculates total size correctly
	 */
	public function test_dry_run_calculates_total_size_correctly(): void {
		$mock_results = array(
			array(
				'name'       => 'transient_1',
				'size_bytes' => 500,
				'expiration' => time() - 3600,
			),
			array(
				'name'       => 'transient_2',
				'size_bytes' => 500,
				'expiration' => time() - 3600,
			),
		);
		$this->wpdb_mock->set_query_result( '/SELECT.*SUBSTRING.*_transient_/s', $mock_results );

		$result = $this->cleaner->dry_run();

		$this->assertEquals( 1000, $result['total_size_bytes'] );
	}

	// --- clean() tests ---

	/**
	 * Test clean returns result structure
	 */
	public function test_clean_returns_result_structure(): void {
		$this->wpdb_mock->set_query_result( '/SUBSTRING\(option_name, 20\)/s', array() );

		$result = $this->cleaner->clean( array( 'expired_only' => true ) );

		$this->assertArrayHasKey( 'deleted_count', $result );
		$this->assertArrayHasKey( 'expired_only', $result );
		$this->assertTrue( $result['expired_only'] );
	}

	/**
	 * Test clean returns zero when no transients
	 */
	public function test_clean_returns_zero_when_no_transients(): void {
		$this->wpdb_mock->set_query_result( '/SUBSTRING\(option_name, 20\)/s', array() );

		$result = $this->cleaner->clean( array( 'expired_only' => true ) );

		$this->assertEquals( 0, $result['deleted_count'] );
	}

	/**
	 * Test clean deletes expired transients
	 */
	public function test_clean_deletes_expired_transients(): void {
		$this->wpdb_mock->set_query_result(
			'/SUBSTRING\(option_name, 20\)/s',
			array( 'transient_1', 'transient_2' )
		);

		// Set up transients to be deleted.
		set_transient( 'transient_1', 'value1' );
		set_transient( 'transient_2', 'value2' );

		$result = $this->cleaner->clean( array( 'expired_only' => true ) );

		$this->assertEquals( 2, $result['deleted_count'] );
		$this->assertTrue( $result['expired_only'] );
	}

	/**
	 * Test clean deletes all transients when expired_only is false
	 */
	public function test_clean_deletes_all_transients_when_expired_only_false(): void {
		$this->wpdb_mock->set_query_result(
			'/SUBSTRING\(option_name, 12\)/s',
			array( 'all_transient_1', 'all_transient_2', 'all_transient_3' )
		);

		// Set up transients.
		set_transient( 'all_transient_1', 'value1' );
		set_transient( 'all_transient_2', 'value2' );
		set_transient( 'all_transient_3', 'value3' );

		$result = $this->cleaner->clean( array( 'expired_only' => false ) );

		$this->assertEquals( 3, $result['deleted_count'] );
		$this->assertFalse( $result['expired_only'] );
	}

	/**
	 * Test clean updates last cleanup date
	 */
	public function test_clean_updates_last_cleanup_date(): void {
		$this->wpdb_mock->set_query_result( '/SUBSTRING\(option_name/s', array() );

		$this->cleaner->clean();

		$settings = get_option( 'gdto_settings' );
		$this->assertArrayHasKey( 'last_cleanup_date', $settings );
	}

	/**
	 * Test clean defaults to expired_only true
	 */
	public function test_clean_defaults_to_expired_only(): void {
		$this->wpdb_mock->set_query_result( '/SUBSTRING\(option_name, 20\)/s', array() );

		$result = $this->cleaner->clean();

		$this->assertTrue( $result['expired_only'] );
	}
}

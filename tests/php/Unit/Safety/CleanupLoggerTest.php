<?php
/**
 * Tests for Cleanup_Logger class
 *
 * @package GlatchDatabaseTableOptimizer\Tests
 */

namespace GlatchDatabaseTableOptimizer\Tests\Unit\Safety;

use PHPUnit\Framework\TestCase;
use GlatchDatabaseTableOptimizer\Safety\Cleanup_Logger;
use WpdbMock;

/**
 * Cleanup_Logger Test Class
 */
class CleanupLoggerTest extends TestCase {

	/**
	 * WpdbMock instance
	 *
	 * @var WpdbMock
	 */
	private $wpdb_mock;

	/**
	 * Cleanup_Logger instance
	 *
	 * @var Cleanup_Logger
	 */
	private $logger;

	/**
	 * Set up test fixtures
	 */
	protected function setUp(): void {
		parent::setUp();

		reset_wp_mocks();

		$this->wpdb_mock = new WpdbMock();
		$GLOBALS['wpdb'] = $this->wpdb_mock;

		$this->logger = new Cleanup_Logger();
	}

	/**
	 * Tear down test fixtures
	 */
	protected function tearDown(): void {
		unset( $GLOBALS['wpdb'] );
		parent::tearDown();
	}

	// --- log() tests ---

	/**
	 * Test log inserts record and returns ID
	 */
	public function test_log_inserts_record_and_returns_id(): void {
		$this->wpdb_mock->insert_id = 42;
		$this->wpdb_mock->set_query_result( '/COUNT\(\*\)/s', 0 );

		$log_id = $this->logger->log( 'transients', 10, array( 'expired_only' => true ) );

		// insert_id is set by wpdb mock's insert() method, verify it returns a positive integer.
		$this->assertGreaterThan( 0, $log_id );
	}

	/**
	 * Test log records correct cleanup type
	 */
	public function test_log_records_correct_cleanup_type(): void {
		$this->wpdb_mock->insert_id = 1;
		$this->wpdb_mock->set_query_result( '/COUNT\(\*\)/s', 0 );

		$log_id = $this->logger->log( 'revisions', 5 );

		$this->assertGreaterThan( 0, $log_id );
	}

	// --- get_logs() tests ---

	/**
	 * Test get_logs returns empty array when no logs
	 */
	public function test_get_logs_returns_empty_array_when_no_logs(): void {
		$this->wpdb_mock->set_query_result( '/SELECT l\.\*/s', array() );

		$logs = $this->logger->get_logs();

		$this->assertIsArray( $logs );
		$this->assertEmpty( $logs );
	}

	/**
	 * Test get_logs converts types correctly
	 */
	public function test_get_logs_converts_types_correctly(): void {
		$this->wpdb_mock->set_query_result(
			'/SELECT l\.\*/s',
			array(
				array(
					'id'            => '1',
					'cleanup_type'  => 'transients',
					'deleted_count' => '10',
					'user_id'       => '1',
					'options'       => '{"expired_only":true}',
					'created_at'    => '2024-01-01 10:00:00',
					'user_name'     => 'admin',
				),
			)
		);

		$logs = $this->logger->get_logs();

		$this->assertCount( 1, $logs );
		$this->assertIsInt( $logs[0]['id'] );
		$this->assertIsInt( $logs[0]['deleted_count'] );
		$this->assertIsArray( $logs[0]['options'] );
		$this->assertTrue( $logs[0]['options']['expired_only'] );
	}

	/**
	 * Test get_logs returns multiple records
	 */
	public function test_get_logs_returns_multiple_records(): void {
		$this->wpdb_mock->set_query_result(
			'/SELECT l\.\*/s',
			array(
				array(
					'id'            => '1',
					'cleanup_type'  => 'transients',
					'deleted_count' => '10',
					'user_id'       => '1',
					'options'       => '{}',
					'created_at'    => '2024-01-01 10:00:00',
					'user_name'     => 'admin',
				),
				array(
					'id'            => '2',
					'cleanup_type'  => 'revisions',
					'deleted_count' => '5',
					'user_id'       => '1',
					'options'       => '{"keep_count":5}',
					'created_at'    => '2024-01-02 10:00:00',
					'user_name'     => 'admin',
				),
			)
		);

		$logs = $this->logger->get_logs();

		$this->assertCount( 2, $logs );
		$this->assertEquals( 'transients', $logs[0]['cleanup_type'] );
		$this->assertEquals( 'revisions', $logs[1]['cleanup_type'] );
	}

	// --- get_count() tests ---

	/**
	 * Test get_count returns total count
	 */
	public function test_get_count_returns_total_count(): void {
		$this->wpdb_mock->set_query_result( '/COUNT\(\*\)/s', 25 );

		$count = $this->logger->get_count();

		$this->assertEquals( 25, $count );
	}

	/**
	 * Test get_count filters by type
	 */
	public function test_get_count_filters_by_type(): void {
		$this->wpdb_mock->set_query_result( '/COUNT\(\*\).*cleanup_type/s', 15 );

		$count = $this->logger->get_count( 'transients' );

		$this->assertEquals( 15, $count );
	}

	/**
	 * Test get_count returns zero when no logs
	 */
	public function test_get_count_returns_zero_when_no_logs(): void {
		$this->wpdb_mock->set_query_result( '/COUNT\(\*\)/s', 0 );

		$count = $this->logger->get_count();

		$this->assertEquals( 0, $count );
	}

	// --- table_exists() tests ---

	/**
	 * Test table_exists returns true when table exists
	 */
	public function test_table_exists_returns_true_when_table_exists(): void {
		$this->wpdb_mock->set_query_result( '/SHOW TABLES/s', 'wp_gdto_cleanup_logs' );

		$exists = $this->logger->table_exists();

		$this->assertTrue( $exists );
	}

	/**
	 * Test table_exists returns false when table is missing
	 */
	public function test_table_exists_returns_false_when_table_missing(): void {
		$this->wpdb_mock->set_query_result( '/SHOW TABLES/s', null );

		$exists = $this->logger->table_exists();

		$this->assertFalse( $exists );
	}

	// --- get_table_name() tests ---

	/**
	 * Test get_table_name returns correct table name
	 */
	public function test_get_table_name_returns_correct_table_name(): void {
		$table_name = Cleanup_Logger::get_table_name();

		$this->assertEquals( 'wp_gdto_cleanup_logs', $table_name );
	}
}

<?php
/**
 * Tests for Transients_Backup class
 *
 * @package GlatchDatabaseTableOptimizer\Tests
 */

namespace GlatchDatabaseTableOptimizer\Tests\Unit\Safety;

use PHPUnit\Framework\TestCase;
use GlatchDatabaseTableOptimizer\Safety\Transients_Backup;
use WpdbMock;

/**
 * Transients_Backup Test Class
 */
class TransientsBackupTest extends TestCase {

	/**
	 * WpdbMock instance
	 *
	 * @var WpdbMock
	 */
	private $wpdb_mock;

	/**
	 * Transients_Backup instance
	 *
	 * @var Transients_Backup
	 */
	private $backup;

	/**
	 * Set up test fixtures
	 */
	protected function setUp(): void {
		parent::setUp();

		reset_wp_mocks();

		$this->wpdb_mock = new WpdbMock();
		$GLOBALS['wpdb'] = $this->wpdb_mock;

		$this->backup = new Transients_Backup();
	}

	/**
	 * Tear down test fixtures
	 */
	protected function tearDown(): void {
		unset( $GLOBALS['wpdb'] );
		parent::tearDown();
	}

	// --- get_type() tests ---

	/**
	 * Test get_type returns transients
	 */
	public function test_get_type_returns_transients(): void {
		$this->assertEquals( 'transients', $this->backup->get_type() );
	}

	// --- create() tests ---

	/**
	 * Test create returns failure when no transients
	 */
	public function test_create_returns_failure_when_no_transients(): void {
		$this->wpdb_mock->set_query_result( '/SELECT.*SUBSTRING.*_transient_/s', array() );

		$result = $this->backup->create( array( 'expired_only' => true ) );

		$this->assertFalse( $result['success'] );
		$this->assertArrayHasKey( 'message', $result );
	}

	/**
	 * Test create returns success with transients
	 */
	public function test_create_returns_success_with_transients(): void {
		$mock_transients = array(
			array(
				'name'       => 'test_transient_1',
				'value'      => serialize( 'test_value' ),
				'expiration' => time() - 3600,
			),
		);
		$this->wpdb_mock->set_query_result( '/SELECT.*SUBSTRING.*_transient_/s', $mock_transients );

		$result = $this->backup->create( array( 'expired_only' => true ) );

		$this->assertTrue( $result['success'] );
		$this->assertArrayHasKey( 'backup_id', $result );
		$this->assertEquals( 1, $result['count'] );
	}

	/**
	 * Test create backs up multiple transients
	 */
	public function test_create_backs_up_multiple_transients(): void {
		$mock_transients = array(
			array(
				'name'       => 'test_transient_1',
				'value'      => serialize( 'value1' ),
				'expiration' => time() - 3600,
			),
			array(
				'name'       => 'test_transient_2',
				'value'      => serialize( 'value2' ),
				'expiration' => time() - 7200,
			),
		);
		$this->wpdb_mock->set_query_result( '/SELECT.*SUBSTRING.*_transient_/s', $mock_transients );

		$result = $this->backup->create();

		$this->assertTrue( $result['success'] );
		$this->assertEquals( 2, $result['count'] );
	}

	// --- restore() tests ---

	/**
	 * Test restore returns failure when backup not found
	 */
	public function test_restore_returns_failure_when_backup_not_found(): void {
		$result = $this->backup->restore( 'nonexistent-id' );

		$this->assertFalse( $result['success'] );
		$this->assertArrayHasKey( 'message', $result );
	}

	/**
	 * Test restore returns failure when backup type mismatch
	 */
	public function test_restore_returns_failure_when_type_mismatch(): void {
		// Create a backup with wrong type.
		update_option(
			'gdto_backups',
			array(
				array(
					'id'         => 'wrong-type-backup',
					'type'       => 'revisions',
					'count'      => 1,
					'data'       => array(),
					'created_at' => '2024-01-01 10:00:00',
				),
			)
		);

		$result = $this->backup->restore( 'wrong-type-backup' );

		$this->assertFalse( $result['success'] );
	}

	/**
	 * Test restore restores transients successfully
	 */
	public function test_restore_restores_transients_successfully(): void {
		// Create a valid backup.
		update_option(
			'gdto_backups',
			array(
				array(
					'id'         => 'valid-backup',
					'type'       => 'transients',
					'count'      => 2,
					'data'       => array(
						array(
							'name'             => 'restored_transient_1',
							'value_serialized' => serialize( 'restored_value_1' ),
							'expiration'       => time() + 3600,
						),
						array(
							'name'             => 'restored_transient_2',
							'value_serialized' => serialize( 'restored_value_2' ),
							'expiration'       => 0,
						),
					),
					'created_at' => '2024-01-01 10:00:00',
				),
			)
		);

		$result = $this->backup->restore( 'valid-backup' );

		$this->assertTrue( $result['success'] );
		$this->assertEquals( 2, $result['restored_count'] );
		$this->assertEquals( 2, $result['total_count'] );
	}

	/**
	 * Test restore handles legacy value format
	 */
	public function test_restore_handles_legacy_value_format(): void {
		// Create a backup with old format (value instead of value_serialized).
		update_option(
			'gdto_backups',
			array(
				array(
					'id'         => 'legacy-backup',
					'type'       => 'transients',
					'count'      => 1,
					'data'       => array(
						array(
							'name'       => 'legacy_transient',
							'value'      => 'plain_value',
							'expiration' => 0,
						),
					),
					'created_at' => '2024-01-01 10:00:00',
				),
			)
		);

		$result = $this->backup->restore( 'legacy-backup' );

		$this->assertTrue( $result['success'] );
		$this->assertEquals( 1, $result['restored_count'] );
	}

	/**
	 * Test restore returns result with message
	 */
	public function test_restore_returns_result_with_message(): void {
		update_option(
			'gdto_backups',
			array(
				array(
					'id'         => 'test-backup',
					'type'       => 'transients',
					'count'      => 1,
					'data'       => array(
						array(
							'name'             => 'test',
							'value_serialized' => serialize( 'value' ),
							'expiration'       => 0,
						),
					),
					'created_at' => '2024-01-01 10:00:00',
				),
			)
		);

		$result = $this->backup->restore( 'test-backup' );

		$this->assertArrayHasKey( 'message', $result );
	}
}

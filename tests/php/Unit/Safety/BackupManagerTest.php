<?php
/**
 * Tests for Backup_Manager class
 *
 * @package GlatchDatabaseTableOptimizer\Tests
 */

namespace GlatchDatabaseTableOptimizer\Tests\Unit\Safety;

use PHPUnit\Framework\TestCase;
use GlatchDatabaseTableOptimizer\Safety\Backup_Manager;

/**
 * Backup_Manager Test Class
 */
class BackupManagerTest extends TestCase {

	/**
	 * Backup_Manager instance
	 *
	 * @var Backup_Manager
	 */
	private $manager;

	/**
	 * Set up test fixtures
	 */
	protected function setUp(): void {
		parent::setUp();
		reset_wp_mocks();
		$this->manager = new Backup_Manager();
	}

	/**
	 * Test get_all returns empty array when no backups exist
	 */
	public function test_get_all_returns_empty_array_when_no_backups(): void {
		$backups = $this->manager->get_all();

		$this->assertIsArray( $backups );
		$this->assertEmpty( $backups );
	}

	/**
	 * Test get_all returns backups sorted by date descending
	 */
	public function test_get_all_returns_backups_sorted_by_date_descending(): void {
		update_option(
			'gdto_backups',
			array(
				array(
					'id'         => '1',
					'type'       => 'transients',
					'created_at' => '2024-01-01 10:00:00',
				),
				array(
					'id'         => '2',
					'type'       => 'transients',
					'created_at' => '2024-01-03 10:00:00',
				),
				array(
					'id'         => '3',
					'type'       => 'transients',
					'created_at' => '2024-01-02 10:00:00',
				),
			)
		);

		$backups = $this->manager->get_all();

		$this->assertEquals( '2', $backups[0]['id'] );
		$this->assertEquals( '3', $backups[1]['id'] );
		$this->assertEquals( '1', $backups[2]['id'] );
	}

	/**
	 * Test get_by_type filters backups correctly
	 */
	public function test_get_by_type_filters_backups_correctly(): void {
		update_option(
			'gdto_backups',
			array(
				array(
					'id'         => '1',
					'type'       => 'transients',
					'created_at' => '2024-01-01 10:00:00',
				),
				array(
					'id'         => '2',
					'type'       => 'revisions',
					'created_at' => '2024-01-02 10:00:00',
				),
				array(
					'id'         => '3',
					'type'       => 'transients',
					'created_at' => '2024-01-03 10:00:00',
				),
			)
		);

		$transient_backups = $this->manager->get_by_type( 'transients' );
		$revision_backups  = $this->manager->get_by_type( 'revisions' );

		$this->assertCount( 2, $transient_backups );
		$this->assertCount( 1, $revision_backups );
	}

	/**
	 * Test get returns null when backup not found
	 */
	public function test_get_returns_null_when_backup_not_found(): void {
		$result = $this->manager->get( 'nonexistent-id' );

		$this->assertNull( $result );
	}

	/**
	 * Test get returns backup by ID
	 */
	public function test_get_returns_backup_by_id(): void {
		update_option(
			'gdto_backups',
			array(
				array(
					'id'         => 'test-123',
					'type'       => 'transients',
					'created_at' => '2024-01-01 10:00:00',
				),
			)
		);

		$backup = $this->manager->get( 'test-123' );

		$this->assertNotNull( $backup );
		$this->assertEquals( 'test-123', $backup['id'] );
	}

	/**
	 * Test save adds backup to storage
	 */
	public function test_save_adds_backup_to_storage(): void {
		$backup = array(
			'id'         => 'new-backup',
			'type'       => 'transients',
			'count'      => 5,
			'data'       => array(),
			'created_at' => '2024-01-01 10:00:00',
		);

		$result = $this->manager->save( $backup );

		$this->assertTrue( $result );
		$saved = $this->manager->get( 'new-backup' );
		$this->assertNotNull( $saved );
	}

	/**
	 * Test save enforces max backups per type
	 */
	public function test_save_enforces_max_backups_per_type(): void {
		// Create 6 backups (MAX_BACKUPS is 5).
		for ( $i = 1; $i <= 6; $i++ ) {
			$this->manager->save(
				array(
					'id'         => "backup-$i",
					'type'       => 'transients',
					'count'      => 1,
					'data'       => array(),
					'created_at' => "2024-01-0$i 10:00:00",
				)
			);
		}

		$backups = $this->manager->get_by_type( 'transients' );

		$this->assertCount( 5, $backups );
		// Oldest backup should be removed.
		$this->assertNull( $this->manager->get( 'backup-1' ) );
	}

	/**
	 * Test save keeps other type backups untouched
	 */
	public function test_save_keeps_other_type_backups_untouched(): void {
		// Add revision backup first.
		$this->manager->save(
			array(
				'id'         => 'revision-1',
				'type'       => 'revisions',
				'count'      => 1,
				'data'       => array(),
				'created_at' => '2024-01-01 10:00:00',
			)
		);

		// Add 6 transient backups.
		for ( $i = 1; $i <= 6; $i++ ) {
			$this->manager->save(
				array(
					'id'         => "transient-$i",
					'type'       => 'transients',
					'count'      => 1,
					'data'       => array(),
					'created_at' => "2024-01-0$i 10:00:00",
				)
			);
		}

		// Revision backup should still exist.
		$this->assertNotNull( $this->manager->get( 'revision-1' ) );
		$this->assertCount( 5, $this->manager->get_by_type( 'transients' ) );
	}

	/**
	 * Test delete removes backup
	 */
	public function test_delete_removes_backup(): void {
		$this->manager->save(
			array(
				'id'         => 'to-delete',
				'type'       => 'transients',
				'count'      => 1,
				'data'       => array(),
				'created_at' => '2024-01-01 10:00:00',
			)
		);

		$result = $this->manager->delete( 'to-delete' );

		$this->assertTrue( $result );
		$this->assertNull( $this->manager->get( 'to-delete' ) );
	}

	/**
	 * Test delete returns false when backup not found
	 */
	public function test_delete_returns_false_when_backup_not_found(): void {
		$result = $this->manager->delete( 'nonexistent' );

		$this->assertFalse( $result );
	}

	/**
	 * Test create_backup_data generates correct structure
	 */
	public function test_create_backup_data_generates_correct_structure(): void {
		$data = $this->manager->create_backup_data(
			'transients',
			10,
			array( 'item1', 'item2' ),
			array( 'expired_only' => true )
		);

		$this->assertArrayHasKey( 'id', $data );
		$this->assertEquals( 'transients', $data['type'] );
		$this->assertEquals( 10, $data['count'] );
		$this->assertCount( 2, $data['data'] );
		$this->assertTrue( $data['options']['expired_only'] );
		$this->assertArrayHasKey( 'user_id', $data );
		$this->assertArrayHasKey( 'created_at', $data );
	}

	/**
	 * Test generate_id returns UUID format
	 */
	public function test_generate_id_returns_uuid_format(): void {
		$id = $this->manager->generate_id();

		$this->assertMatchesRegularExpression(
			'/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i',
			$id
		);
	}

	/**
	 * Test get_all handles non-array option value
	 */
	public function test_get_all_handles_non_array_option_value(): void {
		update_option( 'gdto_backups', 'invalid' );

		$backups = $this->manager->get_all();

		$this->assertIsArray( $backups );
		$this->assertEmpty( $backups );
	}
}

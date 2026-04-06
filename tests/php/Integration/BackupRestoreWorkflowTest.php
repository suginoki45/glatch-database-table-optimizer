<?php
/**
 * Integration tests for backup/restore workflow
 *
 * @package GlatchDatabaseTableOptimizer\Tests
 */

namespace GlatchDatabaseTableOptimizer\Tests\Integration;

use PHPUnit\Framework\TestCase;
use GlatchDatabaseTableOptimizer\Safety\Backup_Manager;
use GlatchDatabaseTableOptimizer\Safety\Transients_Backup;
use GlatchDatabaseTableOptimizer\Safety\Revisions_Backup;
use WpdbMock;

/**
 * Backup Restore Workflow Test Class
 */
class BackupRestoreWorkflowTest extends TestCase {

	/**
	 * WpdbMock instance
	 *
	 * @var WpdbMock
	 */
	private $wpdb_mock;

	/**
	 * Set up test fixtures
	 */
	protected function setUp(): void {
		parent::setUp();
		reset_wp_mocks();

		$this->wpdb_mock = new WpdbMock();
		$GLOBALS['wpdb'] = $this->wpdb_mock;
	}

	/**
	 * Tear down test fixtures
	 */
	protected function tearDown(): void {
		unset( $GLOBALS['wpdb'] );
		parent::tearDown();
	}

	/**
	 * Test transients backup create and restore workflow
	 */
	public function test_transients_backup_create_and_restore_workflow(): void {
		// Setup: Mock expired transients in database.
		$this->wpdb_mock->set_query_result(
			'/SELECT.*SUBSTRING.*_transient_/s',
			array(
				array(
					'name'       => 'test_cache',
					'value'      => serialize( 'cached_value' ),
					'expiration' => time() - 3600,
				),
			)
		);

		$backup = new Transients_Backup();

		// Create backup.
		$create_result = $backup->create( array( 'expired_only' => true ) );

		$this->assertTrue( $create_result['success'] );
		$this->assertArrayHasKey( 'backup_id', $create_result );
		$this->assertEquals( 1, $create_result['count'] );

		// Restore backup.
		$restore_result = $backup->restore( $create_result['backup_id'] );

		$this->assertTrue( $restore_result['success'] );
		$this->assertEquals( 1, $restore_result['total_count'] );
	}

	/**
	 * Test revisions backup create and restore workflow
	 */
	public function test_revisions_backup_create_and_restore_workflow(): void {
		// Setup: Mock posts with revisions.
		$this->wpdb_mock->set_query_result( '/SELECT DISTINCT post_parent/s', array( '1' ) );

		// Mock 8 revisions for post 1 (keep 5, backup 3).
		$mock_revisions = array();
		for ( $i = 1; $i <= 8; $i++ ) {
			$mock_revisions[] = $this->create_mock_revision( 100 + $i, 1 );
		}
		$this->wpdb_mock->set_query_result( '/SELECT \*.*post_type.*revision/s', $mock_revisions );

		$backup = new Revisions_Backup();

		// Create backup.
		$create_result = $backup->create( array( 'keep_count' => 5 ) );

		$this->assertTrue( $create_result['success'] );
		$this->assertArrayHasKey( 'backup_id', $create_result );
		$this->assertEquals( 3, $create_result['count'] );

		// Mock that revisions don't exist for restore.
		$this->wpdb_mock->set_query_result( '/SELECT ID FROM.*WHERE ID/s', null );

		// Restore backup.
		$restore_result = $backup->restore( $create_result['backup_id'] );

		$this->assertTrue( $restore_result['success'] );
		$this->assertEquals( 3, $restore_result['total_count'] );
		$this->assertEquals( 3, $restore_result['restored_count'] );
	}

	/**
	 * Test backup manager handles multiple types correctly
	 */
	public function test_backup_manager_handles_multiple_types(): void {
		$manager = new Backup_Manager();

		// Save transients backup.
		$transients_backup = array(
			'id'         => 'transients-backup-1',
			'type'       => 'transients',
			'count'      => 5,
			'data'       => array(),
			'created_at' => '2024-01-01 10:00:00',
		);
		$manager->save( $transients_backup );

		// Save revisions backup.
		$revisions_backup = array(
			'id'         => 'revisions-backup-1',
			'type'       => 'revisions',
			'count'      => 10,
			'data'       => array(),
			'created_at' => '2024-01-01 11:00:00',
		);
		$manager->save( $revisions_backup );

		// Verify separate retrieval.
		$transient_backups = $manager->get_by_type( 'transients' );
		$revision_backups  = $manager->get_by_type( 'revisions' );

		$this->assertCount( 1, $transient_backups );
		$this->assertCount( 1, $revision_backups );

		// Verify get_all returns both.
		$all_backups = $manager->get_all();
		$this->assertCount( 2, $all_backups );
	}

	/**
	 * Test backup cleanup maintains max backups per type
	 */
	public function test_backup_cleanup_maintains_max_per_type(): void {
		$manager = new Backup_Manager();

		// Add 6 transients backups (max is 5).
		for ( $i = 1; $i <= 6; $i++ ) {
			$manager->save(
				array(
					'id'         => "transients-$i",
					'type'       => 'transients',
					'count'      => $i,
					'data'       => array(),
					'created_at' => "2024-01-0$i 10:00:00",
				)
			);
		}

		// Add 3 revisions backups.
		for ( $i = 1; $i <= 3; $i++ ) {
			$manager->save(
				array(
					'id'         => "revisions-$i",
					'type'       => 'revisions',
					'count'      => $i,
					'data'       => array(),
					'created_at' => "2024-01-0$i 11:00:00",
				)
			);
		}

		// Verify counts.
		$transient_backups = $manager->get_by_type( 'transients' );
		$revision_backups  = $manager->get_by_type( 'revisions' );

		$this->assertCount( 5, $transient_backups );
		$this->assertCount( 3, $revision_backups );

		// Oldest transients backup should be removed.
		$this->assertNull( $manager->get( 'transients-1' ) );

		// All revisions backups should still exist.
		$this->assertNotNull( $manager->get( 'revisions-1' ) );
	}

	/**
	 * Test delete backup removes correct backup
	 */
	public function test_delete_backup_removes_correct_backup(): void {
		$manager = new Backup_Manager();

		// Add multiple backups.
		$manager->save(
			array(
				'id'         => 'backup-1',
				'type'       => 'transients',
				'count'      => 1,
				'data'       => array(),
				'created_at' => '2024-01-01 10:00:00',
			)
		);
		$manager->save(
			array(
				'id'         => 'backup-2',
				'type'       => 'transients',
				'count'      => 2,
				'data'       => array(),
				'created_at' => '2024-01-02 10:00:00',
			)
		);

		// Delete one.
		$result = $manager->delete( 'backup-1' );

		$this->assertTrue( $result );
		$this->assertNull( $manager->get( 'backup-1' ) );
		$this->assertNotNull( $manager->get( 'backup-2' ) );
	}

	/**
	 * Test full workflow: create, verify, restore, verify
	 */
	public function test_full_transients_workflow(): void {
		// Step 1: Mock transients data.
		$mock_transients = array(
			array(
				'name'       => 'cache_key_1',
				'value'      => serialize( array( 'data' => 'value1' ) ),
				'expiration' => time() - 3600,
			),
			array(
				'name'       => 'cache_key_2',
				'value'      => serialize( 'simple_value' ),
				'expiration' => time() - 7200,
			),
		);
		$this->wpdb_mock->set_query_result( '/SELECT.*SUBSTRING.*_transient_/s', $mock_transients );

		$backup = new Transients_Backup();

		// Step 2: Create backup.
		$create_result = $backup->create( array( 'expired_only' => true ) );
		$this->assertTrue( $create_result['success'] );
		$backup_id = $create_result['backup_id'];

		// Step 3: Verify backup exists.
		$manager = new Backup_Manager();
		$saved   = $manager->get( $backup_id );
		$this->assertNotNull( $saved );
		$this->assertEquals( 'transients', $saved['type'] );
		$this->assertEquals( 2, $saved['count'] );

		// Step 4: Restore from backup.
		$restore_result = $backup->restore( $backup_id );
		$this->assertTrue( $restore_result['success'] );
		$this->assertEquals( 2, $restore_result['restored_count'] );

		// Step 5: Verify transients were restored.
		$this->assertEquals( array( 'data' => 'value1' ), get_transient( 'cache_key_1' ) );
		$this->assertEquals( 'simple_value', get_transient( 'cache_key_2' ) );
	}

	/**
	 * Create a mock revision array
	 *
	 * @param int $id          Revision ID.
	 * @param int $post_parent Parent post ID.
	 * @return array
	 */
	private function create_mock_revision( int $id, int $post_parent ): array {
		return array(
			'ID'                    => $id,
			'post_author'           => 1,
			'post_date'             => '2024-01-01 10:00:00',
			'post_date_gmt'         => '2024-01-01 10:00:00',
			'post_content'          => 'Test content for revision ' . $id,
			'post_title'            => 'Test revision ' . $id,
			'post_excerpt'          => '',
			'post_status'           => 'inherit',
			'comment_status'        => 'closed',
			'ping_status'           => 'closed',
			'post_password'         => '',
			'post_name'             => "$post_parent-revision-v$id",
			'to_ping'               => '',
			'pinged'                => '',
			'post_modified'         => '2024-01-01 10:00:00',
			'post_modified_gmt'     => '2024-01-01 10:00:00',
			'post_content_filtered' => '',
			'post_parent'           => $post_parent,
			'guid'                  => "http://example.com/?p=$id",
			'menu_order'            => 0,
			'post_type'             => 'revision',
			'post_mime_type'        => '',
			'comment_count'         => 0,
		);
	}
}

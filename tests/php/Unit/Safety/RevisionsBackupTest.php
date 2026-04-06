<?php
/**
 * Tests for Revisions_Backup class
 *
 * @package GlatchDatabaseTableOptimizer\Tests
 */

namespace GlatchDatabaseTableOptimizer\Tests\Unit\Safety;

use PHPUnit\Framework\TestCase;
use GlatchDatabaseTableOptimizer\Safety\Revisions_Backup;
use WpdbMock;

/**
 * Revisions_Backup Test Class
 */
class RevisionsBackupTest extends TestCase {

	/**
	 * WpdbMock instance
	 *
	 * @var WpdbMock
	 */
	private $wpdb_mock;

	/**
	 * Revisions_Backup instance
	 *
	 * @var Revisions_Backup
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

		$this->backup = new Revisions_Backup();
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
	 * Test get_type returns revisions
	 */
	public function test_get_type_returns_revisions(): void {
		$this->assertEquals( 'revisions', $this->backup->get_type() );
	}

	// --- create() tests ---

	/**
	 * Test create returns failure when no revisions
	 */
	public function test_create_returns_failure_when_no_revisions(): void {
		$this->wpdb_mock->set_query_result( '/SELECT DISTINCT post_parent/s', array() );

		$result = $this->backup->create( array( 'keep_count' => 5 ) );

		$this->assertFalse( $result['success'] );
		$this->assertArrayHasKey( 'message', $result );
	}

	/**
	 * Test create returns success with revisions
	 */
	public function test_create_returns_success_with_revisions(): void {
		$this->wpdb_mock->set_query_result( '/SELECT DISTINCT post_parent/s', array( '1' ) );

		// Mock revision data (8 revisions, keep 5).
		$mock_revisions = array();
		for ( $i = 1; $i <= 8; $i++ ) {
			$mock_revisions[] = $this->create_mock_revision( 100 + $i, 1 );
		}
		$this->wpdb_mock->set_query_result( '/SELECT \*.*post_type.*revision/s', $mock_revisions );

		$result = $this->backup->create( array( 'keep_count' => 5 ) );

		$this->assertTrue( $result['success'] );
		$this->assertArrayHasKey( 'backup_id', $result );
		$this->assertEquals( 3, $result['count'] );
	}

	/**
	 * Test create uses default keep_count
	 */
	public function test_create_uses_default_keep_count(): void {
		$this->wpdb_mock->set_query_result( '/SELECT DISTINCT post_parent/s', array( '1' ) );

		$mock_revisions = array();
		for ( $i = 1; $i <= 7; $i++ ) {
			$mock_revisions[] = $this->create_mock_revision( 100 + $i, 1 );
		}
		$this->wpdb_mock->set_query_result( '/SELECT \*.*post_type.*revision/s', $mock_revisions );

		// Default keep_count is 5, so should backup 2.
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
		update_option(
			'gdto_backups',
			array(
				array(
					'id'         => 'wrong-type-backup',
					'type'       => 'transients',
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
	 * Test restore restores revisions successfully
	 */
	public function test_restore_restores_revisions_successfully(): void {
		// Mock that revisions don't exist (so they can be restored).
		$this->wpdb_mock->set_query_result( '/SELECT ID FROM.*WHERE ID/s', null );

		update_option(
			'gdto_backups',
			array(
				array(
					'id'         => 'valid-backup',
					'type'       => 'revisions',
					'count'      => 2,
					'data'       => array(
						$this->create_mock_revision( 101, 1 ),
						$this->create_mock_revision( 102, 1 ),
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
	 * Test restore skips existing revisions
	 */
	public function test_restore_skips_existing_revisions(): void {
		// Mock that revision 101 exists.
		$this->wpdb_mock->set_query_result( '/SELECT ID FROM.*WHERE ID/s', '101' );

		update_option(
			'gdto_backups',
			array(
				array(
					'id'         => 'partial-backup',
					'type'       => 'revisions',
					'count'      => 1,
					'data'       => array(
						$this->create_mock_revision( 101, 1 ),
					),
					'created_at' => '2024-01-01 10:00:00',
				),
			)
		);

		$result = $this->backup->restore( 'partial-backup' );

		$this->assertTrue( $result['success'] );
		$this->assertEquals( 0, $result['restored_count'] );
		$this->assertEquals( 1, $result['total_count'] );
	}

	/**
	 * Test restore returns result with message
	 */
	public function test_restore_returns_result_with_message(): void {
		$this->wpdb_mock->set_query_result( '/SELECT ID FROM.*WHERE ID/s', null );

		update_option(
			'gdto_backups',
			array(
				array(
					'id'         => 'test-backup',
					'type'       => 'revisions',
					'count'      => 1,
					'data'       => array(
						$this->create_mock_revision( 101, 1 ),
					),
					'created_at' => '2024-01-01 10:00:00',
				),
			)
		);

		$result = $this->backup->restore( 'test-backup' );

		$this->assertArrayHasKey( 'message', $result );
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
			'post_content'          => 'Test content',
			'post_title'            => 'Test revision',
			'post_excerpt'          => '',
			'post_status'           => 'inherit',
			'comment_status'        => 'closed',
			'ping_status'           => 'closed',
			'post_password'         => '',
			'post_name'             => "$post_parent-revision-v1",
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

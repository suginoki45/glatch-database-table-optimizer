<?php
/**
 * リビジョンバックアップクラス
 *
 * @package GlatchDatabaseTableOptimizer
 */

namespace GlatchDatabaseTableOptimizer\Safety;

// 直接アクセス禁止
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Revisions_Backup クラス
 */
class Revisions_Backup implements Backup_Interface {

	/**
	 * wpdbインスタンス
	 *
	 * @var \wpdb
	 */
	private $wpdb;

	/**
	 * バックアップマネージャー
	 *
	 * @var Backup_Manager
	 */
	private $manager;

	/**
	 * コンストラクタ
	 */
	public function __construct() {
		global $wpdb;
		$this->wpdb    = $wpdb;
		$this->manager = new Backup_Manager();
	}

	/**
	 * バックアップタイプを取得
	 *
	 * @return string
	 */
	public function get_type(): string {
		return 'revisions';
	}

	/**
	 * バックアップを作成
	 *
	 * @param array $options オプション
	 * @return array バックアップ情報
	 */
	public function create( array $options = array() ): array {
		$keep_count = isset( $options['keep_count'] ) ? (int) $options['keep_count'] : 5;

		$revisions = $this->get_revisions_to_delete( $keep_count );

		if ( empty( $revisions ) ) {
			return array(
				'success' => false,
				'message' => __( 'バックアップ対象のリビジョンがありません。', 'glatch-database-table-optimizer' ),
			);
		}

		$backup_data = $this->manager->create_backup_data(
			$this->get_type(),
			count( $revisions ),
			$revisions,
			$options
		);

		$saved = $this->manager->save( $backup_data );

		if ( ! $saved ) {
			return array(
				'success' => false,
				'message' => __( 'バックアップの保存に失敗しました。', 'glatch-database-table-optimizer' ),
			);
		}

		return array(
			'success'   => true,
			'backup_id' => $backup_data['id'],
			'count'     => count( $revisions ),
			'message'   => sprintf(
				/* translators: %d: Number of revisions */
				__( '%d件のリビジョンをバックアップしました。', 'glatch-database-table-optimizer' ),
				count( $revisions )
			),
		);
	}

	/**
	 * バックアップから復元
	 *
	 * @param string $backup_id バックアップID
	 * @return array 復元結果
	 */
	public function restore( string $backup_id ): array {
		$backup = $this->manager->get( $backup_id );

		if ( ! $backup ) {
			return array(
				'success' => false,
				'message' => __( 'バックアップが見つかりません。', 'glatch-database-table-optimizer' ),
			);
		}

		if ( $backup['type'] !== $this->get_type() ) {
			return array(
				'success' => false,
				'message' => __( 'バックアップタイプが一致しません。', 'glatch-database-table-optimizer' ),
			);
		}

		$restored_count = 0;
		$revisions      = $backup['data'];

		foreach ( $revisions as $revision ) {
			$result = $this->restore_revision( $revision );
			if ( $result ) {
				++$restored_count;
			}
		}

		return array(
			'success'        => true,
			'restored_count' => $restored_count,
			'total_count'    => count( $revisions ),
			'message'        => sprintf(
				/* translators: 1: Number of restored revisions, 2: Total number of revisions */
				__( '%1$d件のリビジョンを復元しました（全%2$d件中）。', 'glatch-database-table-optimizer' ),
				$restored_count,
				count( $revisions )
			),
		);
	}

	/**
	 * 削除対象のリビジョンを取得
	 *
	 * @param int $keep_count 保持する件数
	 * @return array
	 */
	private function get_revisions_to_delete( int $keep_count ): array {
		$results  = array();
		$post_ids = $this->get_posts_with_revisions();

		$table_name = $this->wpdb->posts;

		foreach ( $post_ids as $post_id ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared
			$revisions = $this->wpdb->get_results(
				$this->wpdb->prepare(
					'SELECT *
					FROM %i
					WHERE post_type = %s
					AND post_parent = %d
					ORDER BY post_modified DESC',
					$table_name,
					'revision',
					$post_id
				),
				ARRAY_A
			);

			$to_delete = array_slice( $revisions, $keep_count );

			foreach ( $to_delete as $rev ) {
				$results[] = $rev;
			}
		}

		return $results;
	}

	/**
	 * リビジョンを持つ投稿IDを取得
	 *
	 * @return array
	 */
	private function get_posts_with_revisions(): array {
		$table_name = $this->wpdb->posts;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared
		return $this->wpdb->get_col(
			$this->wpdb->prepare(
				'SELECT DISTINCT post_parent FROM %i
				WHERE post_type = %s
				AND post_parent > 0',
				$table_name,
				'revision'
			)
		);
	}

	/**
	 * リビジョンを復元
	 *
	 * @param array $revision リビジョンデータ
	 * @return bool
	 */
	private function restore_revision( array $revision ): bool {
		$table_name = $this->wpdb->posts;

		// 既に同じIDが存在するか確認
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared
		$exists = $this->wpdb->get_var(
			$this->wpdb->prepare(
				'SELECT ID FROM %i WHERE ID = %d',
				$table_name,
				$revision['ID']
			)
		);

		if ( $exists ) {
			return false; // 既に存在する場合はスキップ
		}

		// リビジョンを挿入
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
		$result = $this->wpdb->insert(
			$this->wpdb->posts,
			array(
				'ID'                    => $revision['ID'],
				'post_author'           => $revision['post_author'],
				'post_date'             => $revision['post_date'],
				'post_date_gmt'         => $revision['post_date_gmt'],
				'post_content'          => $revision['post_content'],
				'post_title'            => $revision['post_title'],
				'post_excerpt'          => $revision['post_excerpt'],
				'post_status'           => $revision['post_status'],
				'comment_status'        => $revision['comment_status'],
				'ping_status'           => $revision['ping_status'],
				'post_password'         => $revision['post_password'],
				'post_name'             => $revision['post_name'],
				'to_ping'               => $revision['to_ping'],
				'pinged'                => $revision['pinged'],
				'post_modified'         => $revision['post_modified'],
				'post_modified_gmt'     => $revision['post_modified_gmt'],
				'post_content_filtered' => $revision['post_content_filtered'],
				'post_parent'           => $revision['post_parent'],
				'guid'                  => $revision['guid'],
				'menu_order'            => $revision['menu_order'],
				'post_type'             => 'revision',
				'post_mime_type'        => $revision['post_mime_type'],
				'comment_count'         => $revision['comment_count'],
			),
			array(
				'%d',
				'%d',
				'%s',
				'%s',
				'%s',
				'%s',
				'%s',
				'%s',
				'%s',
				'%s',
				'%s',
				'%s',
				'%s',
				'%s',
				'%s',
				'%s',
				'%s',
				'%d',
				'%s',
				'%d',
				'%s',
				'%s',
				'%d',
			)
		);

		return false !== $result;
	}
}

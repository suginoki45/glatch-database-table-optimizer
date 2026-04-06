<?php
/**
 * クリーンアップログ記録クラス
 *
 * @package GlatchDatabaseTableOptimizer
 */

namespace GlatchDatabaseTableOptimizer\Safety;

// 直接アクセス禁止
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Cleanup_Logger クラス
 *
 * 削除操作の履歴を記録・取得する
 */
class Cleanup_Logger {

	/**
	 * グローバル$wpdb
	 *
	 * @var \wpdb
	 */
	private $wpdb;

	/**
	 * テーブル名
	 *
	 * @var string
	 */
	private $table_name;

	/**
	 * 最大ログ保持件数
	 *
	 * @var int
	 */
	const MAX_LOGS = 1000;

	/**
	 * コンストラクタ
	 */
	public function __construct() {
		global $wpdb;
		$this->wpdb       = $wpdb;
		$this->table_name = $wpdb->prefix . 'gdto_cleanup_logs';
	}

	/**
	 * テーブル名を取得
	 *
	 * @return string
	 */
	public static function get_table_name(): string {
		global $wpdb;
		return $wpdb->prefix . 'gdto_cleanup_logs';
	}

	/**
	 * ログを記録
	 *
	 * @param string $type          クリーンアップタイプ（transients, revisions）
	 * @param int    $deleted_count 削除件数
	 * @param array  $options       実行オプション
	 * @return int 挿入されたログID
	 */
	public function log( string $type, int $deleted_count, array $options = array() ): int {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
		$this->wpdb->insert(
			$this->table_name,
			array(
				'cleanup_type'  => $type,
				'deleted_count' => $deleted_count,
				'options'       => wp_json_encode( $options ),
				'user_id'       => get_current_user_id(),
				'created_at'    => current_time( 'mysql' ),
			),
			array( '%s', '%d', '%s', '%d', '%s' )
		);

		// 古いログを削除
		$this->cleanup_old_logs();

		return $this->wpdb->insert_id;
	}

	/**
	 * ログを取得
	 *
	 * @param int    $limit  取得件数
	 * @param int    $offset オフセット
	 * @param string $type   フィルタ（transients, revisions, または空）
	 * @return array ログ一覧
	 */
	public function get_logs( int $limit = 50, int $offset = 0, string $type = '' ): array {
		$log_table   = $this->table_name;
		$users_table = $this->wpdb->users;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared
		if ( ! empty( $type ) ) {
			$results = $this->wpdb->get_results(
				$this->wpdb->prepare(
					'SELECT l.*, u.display_name as user_name
					FROM %i l
					LEFT JOIN %i u ON l.user_id = u.ID
					WHERE l.cleanup_type = %s
					ORDER BY l.created_at DESC
					LIMIT %d OFFSET %d',
					$log_table,
					$users_table,
					$type,
					$limit,
					$offset
				),
				ARRAY_A
			);
		} else {
			$results = $this->wpdb->get_results(
				$this->wpdb->prepare(
					'SELECT l.*, u.display_name as user_name
					FROM %i l
					LEFT JOIN %i u ON l.user_id = u.ID
					ORDER BY l.created_at DESC
					LIMIT %d OFFSET %d',
					$log_table,
					$users_table,
					$limit,
					$offset
				),
				ARRAY_A
			);
		}

		if ( empty( $results ) ) {
			return array();
		}

		return array_map(
			function ( $row ) {
				$row['id']            = (int) $row['id'];
				$row['deleted_count'] = (int) $row['deleted_count'];
				$row['user_id']       = (int) $row['user_id'];
				$row['options']       = json_decode( $row['options'], true );
				return $row;
			},
			$results
		);
	}

	/**
	 * ログ件数を取得
	 *
	 * @param string $type フィルタ（transients, revisions, または空）
	 * @return int 件数
	 */
	public function get_count( string $type = '' ): int {
		$log_table = $this->table_name;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared
		if ( ! empty( $type ) ) {
			$count = $this->wpdb->get_var(
				$this->wpdb->prepare(
					'SELECT COUNT(*) FROM %i WHERE cleanup_type = %s',
					$log_table,
					$type
				)
			);
		} else {
			$count = $this->wpdb->get_var(
				$this->wpdb->prepare(
					'SELECT COUNT(*) FROM %i',
					$log_table
				)
			);
		}

		return (int) $count;
	}

	/**
	 * 古いログを削除（MAX_LOGS件を超えた分）
	 *
	 * @return void
	 */
	private function cleanup_old_logs(): void {
		$count = $this->get_count();

		if ( $count > self::MAX_LOGS ) {
			$delete_count = $count - self::MAX_LOGS;
			$log_table    = $this->table_name;

			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared
			$this->wpdb->query(
				$this->wpdb->prepare(
					'DELETE FROM %i
					ORDER BY created_at ASC
					LIMIT %d',
					$log_table,
					$delete_count
				)
			);
		}
	}

	/**
	 * テーブルが存在するか確認
	 *
	 * @return bool
	 */
	public function table_exists(): bool {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared
		$result = $this->wpdb->get_var(
			$this->wpdb->prepare(
				'SHOW TABLES LIKE %s',
				$this->table_name
			)
		);

		return $result === $this->table_name;
	}
}

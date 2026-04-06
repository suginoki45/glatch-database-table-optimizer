<?php
/**
 * リビジョンクリーナー
 *
 * @package GlatchDatabaseTableOptimizer
 */

namespace GlatchDatabaseTableOptimizer\Cleaners;

// 直接アクセス禁止
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use GlatchDatabaseTableOptimizer\Safety\Cleanup_Logger;

/**
 * Revisions_Cleaner クラス
 */
class Revisions_Cleaner implements Cleaner_Interface {

	/**
	 * グローバル$wpdb
	 *
	 * @var \wpdb
	 */
	private $wpdb;

	/**
	 * コンストラクタ
	 */
	public function __construct() {
		global $wpdb;
		$this->wpdb = $wpdb;
	}

	/**
	 * クリーンアップを実行
	 *
	 * @param array $options オプション
	 * @return array 結果
	 */
	public function clean( array $options = array() ): array {
		$keep_count = isset( $options['keep_count'] ) ? (int) $options['keep_count'] : 5;
		$deleted    = 0;

		// リビジョンを持つ投稿を取得
		$posts_with_revisions = $this->get_posts_with_revisions();

		foreach ( $posts_with_revisions as $post_id ) {
			$deleted += $this->delete_old_revisions( $post_id, $keep_count );
		}

		// クリーンアップ日時を記録
		$this->update_last_cleanup_date();

		// 削除ログを記録
		$this->log_cleanup( $deleted, $options );

		return array(
			'deleted_count' => $deleted,
			'keep_count'    => $keep_count,
		);
	}

	/**
	 * 影響を受けるレコード数を取得
	 *
	 * @param array $options オプション
	 * @return int
	 */
	public function count_affected( array $options = array() ): int {
		$keep_count = isset( $options['keep_count'] ) ? (int) $options['keep_count'] : 5;
		$count      = 0;
		$table_name = $this->wpdb->posts;

		// 各投稿ごとにkeep_count件を超えるリビジョンをカウント
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared
		$results = $this->wpdb->get_results(
			$this->wpdb->prepare(
				'SELECT post_parent, COUNT(*) as revision_count
				FROM %i
				WHERE post_type = %s
				AND post_parent > 0
				GROUP BY post_parent',
				$table_name,
				'revision'
			),
			ARRAY_A
		);

		foreach ( $results as $row ) {
			$excess = (int) $row['revision_count'] - $keep_count;
			if ( $excess > 0 ) {
				$count += $excess;
			}
		}

		return $count;
	}

	/**
	 * ドライランを実行（実際には削除しない）
	 *
	 * @param array $options オプション
	 * @return array 削除対象の詳細情報
	 */
	public function dry_run( array $options = array() ): array {
		$keep_count = isset( $options['keep_count'] ) ? (int) $options['keep_count'] : 5;

		$targets        = $this->get_revisions_to_delete_details( $keep_count );
		$total_size     = array_sum( array_column( $targets, 'size_bytes' ) );
		$posts_affected = count( array_unique( array_column( $targets, 'post_parent' ) ) );

		return array(
			'count'            => count( $targets ),
			'items'            => array_slice( $targets, 0, 50 ),
			'total_size'       => $this->format_bytes( $total_size ),
			'total_size_bytes' => $total_size,
			'posts_affected'   => $posts_affected,
		);
	}

	/**
	 * 削除対象のリビジョン詳細を取得
	 *
	 * @param int $keep_count 保持する件数
	 * @return array
	 */
	private function get_revisions_to_delete_details( int $keep_count ): array {
		$results = array();
		$posts   = $this->get_posts_with_revisions();

		$table_name = $this->wpdb->posts;

		foreach ( $posts as $post_id ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared
			$revisions = $this->wpdb->get_results(
				$this->wpdb->prepare(
					'SELECT
						ID,
						post_parent,
						LENGTH(post_content) as size_bytes,
						post_modified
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

			$to_delete    = array_slice( $revisions, $keep_count );
			$parent_title = get_the_title( $post_id );

			foreach ( $to_delete as $rev ) {
				$results[] = array(
					'id'           => (int) $rev['ID'],
					'post_parent'  => (int) $rev['post_parent'],
					'parent_title' => $parent_title ? $parent_title : __( '（タイトルなし）', 'glatch-database-table-optimizer' ),
					'size'         => $this->format_bytes( (int) $rev['size_bytes'] ),
					'size_bytes'   => (int) $rev['size_bytes'],
					'modified'     => $rev['post_modified'],
				);
			}
		}

		// サイズ順でソート
		usort(
			$results,
			function ( $a, $b ) {
				return $b['size_bytes'] - $a['size_bytes'];
			}
		);

		return $results;
	}

	/**
	 * バイト数を人間が読める形式に変換
	 *
	 * @param int $bytes バイト数
	 * @return string
	 */
	private function format_bytes( int $bytes ): string {
		$units       = array( 'B', 'KB', 'MB', 'GB' );
		$units_count = count( $units );
		$index       = 0;

		while ( $bytes >= 1024 && $index < $units_count - 1 ) {
			$bytes /= 1024;
			++$index;
		}

		return round( $bytes, 2 ) . ' ' . $units[ $index ];
	}

	/**
	 * リビジョンを持つ投稿IDを取得
	 *
	 * @return array
	 */
	private function get_posts_with_revisions(): array {
		$table_name = $this->wpdb->posts;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared
		$post_ids = $this->wpdb->get_col(
			$this->wpdb->prepare(
				'SELECT DISTINCT post_parent FROM %i
				WHERE post_type = %s
				AND post_parent > 0',
				$table_name,
				'revision'
			)
		);

		return array_map( 'intval', $post_ids );
	}

	/**
	 * 古いリビジョンを削除
	 *
	 * @param int $post_id    投稿ID
	 * @param int $keep_count 保持する件数
	 * @return int 削除件数
	 */
	private function delete_old_revisions( int $post_id, int $keep_count ): int {
		$table_name = $this->wpdb->posts;

		// この投稿のリビジョンを取得（新しい順）
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared
		$revisions = $this->wpdb->get_col(
			$this->wpdb->prepare(
				'SELECT ID FROM %i
				WHERE post_type = %s
				AND post_parent = %d
				ORDER BY post_modified DESC',
				$table_name,
				'revision',
				$post_id
			)
		);

		// 保持する件数を超えるリビジョンを削除
		$to_delete = array_slice( $revisions, $keep_count );
		$deleted   = 0;

		foreach ( $to_delete as $revision_id ) {
			if ( wp_delete_post_revision( $revision_id ) ) {
				++$deleted;
			}
		}

		return $deleted;
	}

	/**
	 * 最終クリーンアップ日時を更新
	 */
	private function update_last_cleanup_date(): void {
		$settings                      = get_option( 'gdto_settings', array() );
		$settings['last_cleanup_date'] = current_time( 'mysql' );
		update_option( 'gdto_settings', $settings );
	}

	/**
	 * 削除ログを記録
	 *
	 * @param int   $deleted_count 削除件数
	 * @param array $options       オプション
	 */
	private function log_cleanup( int $deleted_count, array $options ): void {
		$logger = new Cleanup_Logger();
		if ( $logger->table_exists() ) {
			$logger->log( 'revisions', $deleted_count, $options );
		}
	}
}

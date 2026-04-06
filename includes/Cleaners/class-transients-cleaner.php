<?php
/**
 * Transientクリーナー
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
 * Transients_Cleaner クラス
 */
class Transients_Cleaner implements Cleaner_Interface {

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
		$expired_only = isset( $options['expired_only'] ) ? (bool) $options['expired_only'] : true;
		$deleted      = 0;

		if ( $expired_only ) {
			$deleted = $this->delete_expired_transients();
		} else {
			$deleted = $this->delete_all_transients();
		}

		// クリーンアップ日時を記録
		$this->update_last_cleanup_date();

		// 削除ログを記録
		$this->log_cleanup( $deleted, $options );

		return array(
			'deleted_count' => $deleted,
			'expired_only'  => $expired_only,
		);
	}

	/**
	 * 影響を受けるレコード数を取得
	 *
	 * @param array $options オプション
	 * @return int
	 */
	public function count_affected( array $options = array() ): int {
		$expired_only = isset( $options['expired_only'] ) ? (bool) $options['expired_only'] : true;

		if ( $expired_only ) {
			return $this->count_expired_transients();
		}

		return $this->count_all_transients();
	}

	/**
	 * ドライランを実行（実際には削除しない）
	 *
	 * @param array $options オプション
	 * @return array 削除対象の詳細情報
	 */
	public function dry_run( array $options = array() ): array {
		$expired_only = isset( $options['expired_only'] ) ? (bool) $options['expired_only'] : true;

		$targets = $expired_only
			? $this->get_expired_transients_details()
			: $this->get_all_transients_details();

		$total_size = array_sum( array_column( $targets, 'size_bytes' ) );

		return array(
			'count'            => count( $targets ),
			'items'            => array_slice( $targets, 0, 50 ),
			'total_size'       => $this->format_bytes( $total_size ),
			'total_size_bytes' => $total_size,
		);
	}

	/**
	 * 期限切れTransientの詳細を取得
	 *
	 * @return array
	 */
	private function get_expired_transients_details(): array {
		$time                   = time();
		$transient_like         = $this->wpdb->esc_like( '_transient_' ) . '%';
		$transient_timeout_like = $this->wpdb->esc_like( '_transient_timeout_' ) . '%';
		$table_name             = $this->wpdb->options;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared
		$results = $this->wpdb->get_results(
			$this->wpdb->prepare(
				"SELECT
					SUBSTRING(t.option_name, 12) as name,
					LENGTH(t.option_value) as size_bytes,
					e.option_value as expiration
				FROM %i AS t
				INNER JOIN %i AS e
				ON e.option_name = CONCAT('_transient_timeout_', SUBSTRING(t.option_name, 12))
				WHERE t.option_name LIKE %s
				AND t.option_name NOT LIKE %s
				AND e.option_value < %d
				ORDER BY size_bytes DESC",
				$table_name,
				$table_name,
				$transient_like,
				$transient_timeout_like,
				$time
			),
			ARRAY_A
		);

		if ( empty( $results ) ) {
			return array();
		}

		return array_map(
			function ( $row ) {
				return array(
					'name'       => $row['name'],
					'size'       => $this->format_bytes( (int) $row['size_bytes'] ),
					'size_bytes' => (int) $row['size_bytes'],
					'expired_at' => wp_date( 'Y-m-d H:i:s', (int) $row['expiration'] ),
				);
			},
			$results
		);
	}

	/**
	 * すべてのTransientの詳細を取得
	 *
	 * @return array
	 */
	private function get_all_transients_details(): array {
		$time                   = time();
		$transient_like         = $this->wpdb->esc_like( '_transient_' ) . '%';
		$transient_timeout_like = $this->wpdb->esc_like( '_transient_timeout_' ) . '%';
		$table_name             = $this->wpdb->options;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared
		$results = $this->wpdb->get_results(
			$this->wpdb->prepare(
				"SELECT
					SUBSTRING(t.option_name, 12) as name,
					LENGTH(t.option_value) as size_bytes,
					e.option_value as expiration
				FROM %i AS t
				LEFT JOIN %i AS e
				ON e.option_name = CONCAT('_transient_timeout_', SUBSTRING(t.option_name, 12))
				WHERE t.option_name LIKE %s
				AND t.option_name NOT LIKE %s
				ORDER BY size_bytes DESC",
				$table_name,
				$table_name,
				$transient_like,
				$transient_timeout_like
			),
			ARRAY_A
		);

		if ( empty( $results ) ) {
			return array();
		}

		return array_map(
			function ( $row ) use ( $time ) {
				$expiration = $row['expiration'] ? (int) $row['expiration'] : null;
				return array(
					'name'       => $row['name'],
					'size'       => $this->format_bytes( (int) $row['size_bytes'] ),
					'size_bytes' => (int) $row['size_bytes'],
					'expired_at' => $expiration ? wp_date( 'Y-m-d H:i:s', $expiration ) : null,
					'is_expired' => $expiration && $expiration < $time,
				);
			},
			$results
		);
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
	 * 期限切れTransientを削除
	 *
	 * @return int 削除件数
	 */
	private function delete_expired_transients(): int {
		$time                   = time();
		$transient_timeout_like = $this->wpdb->esc_like( '_transient_timeout_' ) . '%';
		$table_name             = $this->wpdb->options;

		// 期限切れTransientの名前を取得
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared
		$expired_transients = $this->wpdb->get_col(
			$this->wpdb->prepare(
				'SELECT SUBSTRING(option_name, 20) FROM %i
				WHERE option_name LIKE %s
				AND option_value < %d',
				$table_name,
				$transient_timeout_like,
				$time
			)
		);

		if ( empty( $expired_transients ) ) {
			return 0;
		}

		$deleted = 0;

		foreach ( $expired_transients as $transient_name ) {
			if ( delete_transient( $transient_name ) ) {
				++$deleted;
			}
		}

		return $deleted;
	}

	/**
	 * すべてのTransientを削除
	 *
	 * @return int 削除件数
	 */
	private function delete_all_transients(): int {
		$transient_like         = $this->wpdb->esc_like( '_transient_' ) . '%';
		$transient_timeout_like = $this->wpdb->esc_like( '_transient_timeout_' ) . '%';
		$table_name             = $this->wpdb->options;

		// すべてのTransient名を取得
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared
		$transients = $this->wpdb->get_col(
			$this->wpdb->prepare(
				'SELECT SUBSTRING(option_name, 12) FROM %i
				WHERE option_name LIKE %s
				AND option_name NOT LIKE %s',
				$table_name,
				$transient_like,
				$transient_timeout_like
			)
		);

		if ( empty( $transients ) ) {
			return 0;
		}

		$deleted = 0;

		foreach ( $transients as $transient_name ) {
			if ( delete_transient( $transient_name ) ) {
				++$deleted;
			}
		}

		return $deleted;
	}

	/**
	 * 期限切れTransientの数を取得
	 *
	 * @return int
	 */
	private function count_expired_transients(): int {
		$time                   = time();
		$transient_timeout_like = $this->wpdb->esc_like( '_transient_timeout_' ) . '%';
		$table_name             = $this->wpdb->options;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared
		$count = $this->wpdb->get_var(
			$this->wpdb->prepare(
				'SELECT COUNT(*) FROM %i
				WHERE option_name LIKE %s
				AND option_value < %d',
				$table_name,
				$transient_timeout_like,
				$time
			)
		);

		return (int) $count;
	}

	/**
	 * すべてのTransientの数を取得
	 *
	 * @return int
	 */
	private function count_all_transients(): int {
		$transient_like         = $this->wpdb->esc_like( '_transient_' ) . '%';
		$transient_timeout_like = $this->wpdb->esc_like( '_transient_timeout_' ) . '%';
		$table_name             = $this->wpdb->options;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared
		$count = $this->wpdb->get_var(
			$this->wpdb->prepare(
				'SELECT COUNT(*) FROM %i
				WHERE option_name LIKE %s
				AND option_name NOT LIKE %s',
				$table_name,
				$transient_like,
				$transient_timeout_like
			)
		);

		return (int) $count;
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
			$logger->log( 'transients', $deleted_count, $options );
		}
	}
}

<?php
/**
 * Transientアナライザー
 *
 * @package GlatchDatabaseTableOptimizer
 */

namespace GlatchDatabaseTableOptimizer\Analyzers;

// 直接アクセス禁止
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Transients_Analyzer クラス
 */
class Transients_Analyzer implements Analyzer_Interface {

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
	 * 分析を実行
	 *
	 * @return array 分析結果
	 */
	public function analyze(): array {
		$summary    = $this->get_summary();
		$transients = $this->get_transients( 20 );

		return array_merge(
			$summary,
			array( 'transients' => $transients )
		);
	}

	/**
	 * サマリーを取得
	 *
	 * @return array サマリー情報
	 */
	public function get_summary(): array {
		$total_count   = $this->get_total_count();
		$expired_count = $this->get_expired_count();
		$total_size    = $this->get_total_size();

		return array(
			'total_count'   => $total_count,
			'expired_count' => $expired_count,
			'total_size'    => $this->format_bytes( $total_size ),
		);
	}

	/**
	 * Transientの総数を取得
	 *
	 * @return int
	 */
	private function get_total_count(): int {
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
	 * 期限切れTransientの数を取得
	 *
	 * @return int
	 */
	private function get_expired_count(): int {
		$time                   = time();
		$transient_like         = $this->wpdb->esc_like( '_transient_' ) . '%';
		$transient_timeout_like = $this->wpdb->esc_like( '_transient_timeout_' ) . '%';
		$table_name             = $this->wpdb->options;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared
		$count = $this->wpdb->get_var(
			$this->wpdb->prepare(
				"SELECT COUNT(*) FROM %i AS t
				INNER JOIN %i AS e
				ON e.option_name = CONCAT('_transient_timeout_', SUBSTRING(t.option_name, 12))
				WHERE t.option_name LIKE %s
				AND t.option_name NOT LIKE %s
				AND e.option_value < %d",
				$table_name,
				$table_name,
				$transient_like,
				$transient_timeout_like,
				$time
			)
		);

		return (int) $count;
	}

	/**
	 * Transientの合計サイズを取得
	 *
	 * @return int バイト数
	 */
	private function get_total_size(): int {
		$transient_like = $this->wpdb->esc_like( '_transient_' ) . '%';
		$table_name     = $this->wpdb->options;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared
		$size = $this->wpdb->get_var(
			$this->wpdb->prepare(
				'SELECT SUM(LENGTH(option_value)) FROM %i
				WHERE option_name LIKE %s',
				$table_name,
				$transient_like
			)
		);

		return (int) $size;
	}

	/**
	 * Transient一覧を取得
	 *
	 * @param int $limit 取得件数
	 * @return array
	 */
	private function get_transients( int $limit = 20 ): array {
		$time                   = time();
		$transient_like         = $this->wpdb->esc_like( '_transient_' ) . '%';
		$transient_timeout_like = $this->wpdb->esc_like( '_transient_timeout_' ) . '%';
		$table_name             = $this->wpdb->options;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared
		$results = $this->wpdb->get_results(
			$this->wpdb->prepare(
				"SELECT
					t.option_name,
					t.option_value,
					e.option_value AS expiration
				FROM %i AS t
				LEFT JOIN %i AS e
				ON e.option_name = CONCAT('_transient_timeout_', SUBSTRING(t.option_name, 12))
				WHERE t.option_name LIKE %s
				AND t.option_name NOT LIKE %s
				ORDER BY LENGTH(t.option_value) DESC
				LIMIT %d",
				$table_name,
				$table_name,
				$transient_like,
				$transient_timeout_like,
				$limit
			),
			ARRAY_A
		);

		$transients = array();

		foreach ( $results as $row ) {
			$name       = str_replace( '_transient_', '', $row['option_name'] );
			$expiration = $row['expiration'] ? (int) $row['expiration'] : null;
			$expired    = $expiration && $expiration < $time;

			$transients[] = array(
				'name'       => $name,
				'size'       => $this->format_bytes( strlen( $row['option_value'] ) ),
				'expiration' => $expiration ? wp_date( 'Y-m-d H:i:s', $expiration ) : null,
				'expired'    => $expired,
			);
		}

		return $transients;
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
}

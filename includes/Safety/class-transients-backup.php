<?php
/**
 * Transientバックアップクラス
 *
 * @package GlatchDatabaseTableOptimizer
 */

namespace GlatchDatabaseTableOptimizer\Safety;

// 直接アクセス禁止
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Transients_Backup クラス
 */
class Transients_Backup implements Backup_Interface {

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
		return 'transients';
	}

	/**
	 * バックアップを作成
	 *
	 * @param array $options オプション
	 * @return array バックアップ情報
	 */
	public function create( array $options = array() ): array {
		$expired_only = isset( $options['expired_only'] ) ? (bool) $options['expired_only'] : true;

		$transients = $expired_only
			? $this->get_expired_transients()
			: $this->get_all_transients();

		if ( empty( $transients ) ) {
			return array(
				'success' => false,
				'message' => __( 'バックアップ対象のTransientがありません。', 'glatch-database-table-optimizer' ),
			);
		}

		$backup_data = $this->manager->create_backup_data(
			$this->get_type(),
			count( $transients ),
			$transients,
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
			'count'     => count( $transients ),
			'message'   => sprintf(
				/* translators: %d: Number of transients */
				__( '%d件のTransientをバックアップしました。', 'glatch-database-table-optimizer' ),
				count( $transients )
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
		$transients     = $backup['data'];

		foreach ( $transients as $transient ) {
			$name       = $transient['name'];
			$expiration = isset( $transient['expiration'] ) ? (int) $transient['expiration'] : 0;

			// シリアライズされた値を使用（新形式）またはvalue（旧形式の互換性のため）
			if ( isset( $transient['value_serialized'] ) ) {
				$value = maybe_unserialize( $transient['value_serialized'] );
			} else {
				$value = $transient['value'];
			}

			// 期限を計算（バックアップ時の残り時間を使用）
			$timeout = $expiration > 0 ? $expiration - time() : 0;
			$timeout = max( 0, $timeout );

			// Transientを設定
			if ( $expiration > 0 ) {
				$result = set_transient( $name, $value, $timeout > 0 ? $timeout : HOUR_IN_SECONDS );
			} else {
				$result = set_transient( $name, $value, 0 );
			}

			if ( $result ) {
				++$restored_count;
			}
		}

		return array(
			'success'        => true,
			'restored_count' => $restored_count,
			'total_count'    => count( $transients ),
			'message'        => sprintf(
				/* translators: 1: Number of restored transients, 2: Total number of transients */
				__( '%1$d件のTransientを復元しました（全%2$d件中）。', 'glatch-database-table-optimizer' ),
				$restored_count,
				count( $transients )
			),
		);
	}

	/**
	 * 期限切れTransientを取得
	 *
	 * @return array
	 */
	private function get_expired_transients(): array {
		$time                   = time();
		$transient_like         = $this->wpdb->esc_like( '_transient_' ) . '%';
		$transient_timeout_like = $this->wpdb->esc_like( '_transient_timeout_' ) . '%';
		$table_name             = $this->wpdb->options;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared
		$results = $this->wpdb->get_results(
			$this->wpdb->prepare(
				"SELECT
					SUBSTRING(t.option_name, 12) as name,
					t.option_value as value,
					e.option_value as expiration
				FROM %i AS t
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
			),
			ARRAY_A
		);

		if ( empty( $results ) ) {
			return array();
		}

		return array_map(
			function ( $row ) {
				// シリアライズされた文字列のまま保存（復元時にデシリアライズ）
				return array(
					'name'             => $row['name'],
					'value_serialized' => $row['value'],
					'expiration'       => (int) $row['expiration'],
				);
			},
			$results
		);
	}

	/**
	 * すべてのTransientを取得
	 *
	 * @return array
	 */
	private function get_all_transients(): array {
		$transient_like         = $this->wpdb->esc_like( '_transient_' ) . '%';
		$transient_timeout_like = $this->wpdb->esc_like( '_transient_timeout_' ) . '%';
		$table_name             = $this->wpdb->options;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared
		$results = $this->wpdb->get_results(
			$this->wpdb->prepare(
				"SELECT
					SUBSTRING(t.option_name, 12) as name,
					t.option_value as value,
					e.option_value as expiration
				FROM %i AS t
				LEFT JOIN %i AS e
				ON e.option_name = CONCAT('_transient_timeout_', SUBSTRING(t.option_name, 12))
				WHERE t.option_name LIKE %s
				AND t.option_name NOT LIKE %s",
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
			function ( $row ) {
				// シリアライズされた文字列のまま保存（復元時にデシリアライズ）
				return array(
					'name'             => $row['name'],
					'value_serialized' => $row['value'],
					'expiration'       => $row['expiration'] ? (int) $row['expiration'] : 0,
				);
			},
			$results
		);
	}
}

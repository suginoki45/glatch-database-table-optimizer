<?php
/**
 * プラグイン有効化時の処理
 *
 * @package GlatchDatabaseTableOptimizer
 */

namespace GlatchDatabaseTableOptimizer;

use GlatchDatabaseTableOptimizer\Safety\Cleanup_Logger;

/**
 * Activator クラス
 */
class Activator {

	/**
	 * 有効化時の処理
	 */
	public static function activate(): void {
		// バージョン情報を保存
		update_option( 'gdto_version', GDTO_VERSION );

		// 初期設定を保存
		$default_settings = array(
			'revisions_keep_count' => 5,
			'last_cleanup_date'    => '',
		);

		if ( ! get_option( 'gdto_settings' ) ) {
			add_option( 'gdto_settings', $default_settings );
		}

		// ログテーブルを作成
		self::create_logs_table();

		// Capabilitiesの追加（将来の拡張用）
		self::add_capabilities();

		// リライトルールをフラッシュ
		flush_rewrite_rules();
	}

	/**
	 * ログテーブルを作成
	 */
	private static function create_logs_table(): void {
		global $wpdb;

		$table_name      = Cleanup_Logger::get_table_name();
		$charset_collate = $wpdb->get_charset_collate();

		$sql = "CREATE TABLE {$table_name} (
			id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
			cleanup_type VARCHAR(50) NOT NULL,
			deleted_count INT(11) NOT NULL,
			options LONGTEXT,
			user_id BIGINT(20) UNSIGNED NOT NULL,
			created_at DATETIME NOT NULL,
			PRIMARY KEY (id),
			KEY cleanup_type (cleanup_type),
			KEY created_at (created_at)
		) {$charset_collate};";

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		dbDelta( $sql );
	}

	/**
	 * Capabilitiesを追加
	 */
	private static function add_capabilities(): void {
		$role = get_role( 'administrator' );
		if ( $role ) {
			$role->add_cap( 'manage_gdto_settings' );
		}
	}
}

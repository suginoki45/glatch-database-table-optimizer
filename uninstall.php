<?php
/**
 * プラグインアンインストール時の処理
 *
 * @package GlatchDatabaseTableOptimizer
 */

// アンインストール以外からのアクセスを禁止
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

// オプションを削除
delete_option( 'gdto_version' );
delete_option( 'gdto_settings' );
delete_option( 'gdto_backups' );

// Capabilitiesを削除
$database_table_optimizer_admin_role = get_role( 'administrator' );
if ( $database_table_optimizer_admin_role ) {
	$database_table_optimizer_admin_role->remove_cap( 'manage_gdto_settings' );
}

// カスタムテーブルを削除
global $wpdb;
// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}gdto_cleanup_logs" );

<?php
/**
 * 管理画面クラス
 *
 * @package GlatchDatabaseTableOptimizer
 */

namespace GlatchDatabaseTableOptimizer\Admin;

// 直接アクセス禁止
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Admin クラス
 */
class Admin {

	/**
	 * 初期化
	 */
	public function init(): void {
		add_action( 'admin_menu', array( $this, 'add_menu' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_scripts' ) );
	}

	/**
	 * 管理メニューを追加
	 */
	public function add_menu(): void {
		add_menu_page(
			__( 'DB Optimizer', 'glatch-database-table-optimizer' ),
			__( 'DB Optimizer', 'glatch-database-table-optimizer' ),
			'manage_options',
			'gdto-optimizer',
			array( $this, 'render_admin_page' ),
			'dashicons-database',
			80
		);
	}

	/**
	 * 管理画面をレンダリング
	 */
	public function render_admin_page(): void {
		include GDTO_PLUGIN_DIR . 'admin/views/admin-page.php';
	}

	/**
	 * スクリプトとスタイルを読み込み
	 *
	 * @param string $hook 現在のページフック
	 */
	public function enqueue_scripts( string $hook ): void {
		// プラグインページ以外では読み込まない
		if ( 'toplevel_page_gdto-optimizer' !== $hook ) {
			return;
		}

		$asset_file = GDTO_PLUGIN_DIR . 'build/index.asset.php';

		// ビルドファイルが存在しない場合は処理しない
		if ( ! file_exists( $asset_file ) ) {
			return;
		}

		$asset = include $asset_file;

		// メインスクリプト
		wp_enqueue_script(
			'gdto-admin',
			GDTO_PLUGIN_URL . 'build/index.js',
			$asset['dependencies'],
			$asset['version'],
			true
		);

		// メインスタイル
		wp_enqueue_style(
			'gdto-admin',
			GDTO_PLUGIN_URL . 'build/index.css',
			array( 'wp-components' ),
			$asset['version']
		);

		// WordPress コンポーネントスタイル
		wp_enqueue_style( 'wp-components' );

		// JavaScript用のローカライズデータ
		wp_localize_script(
			'gdto-admin',
			'gdtoSettings',
			array(
				'apiUrl'  => rest_url( 'gdto/v1/' ),
				'nonce'   => wp_create_nonce( 'wp_rest' ),
				'version' => GDTO_VERSION,
			)
		);

		// 翻訳のセットアップ
		wp_set_script_translations(
			'gdto-admin',
			'glatch-database-table-optimizer',
			GDTO_PLUGIN_DIR . 'languages'
		);
	}
}

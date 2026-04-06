<?php
/**
 * プラグイン無効化時の処理
 *
 * @package GlatchDatabaseTableOptimizer
 */

namespace GlatchDatabaseTableOptimizer;

/**
 * Deactivator クラス
 */
class Deactivator {

	/**
	 * 無効化時の処理
	 */
	public static function deactivate(): void {
		// スケジュールされたイベントをクリア（将来の拡張用）
		wp_clear_scheduled_hook( 'gdto_scheduled_cleanup' );

		// リライトルールをフラッシュ
		flush_rewrite_rules();
	}
}

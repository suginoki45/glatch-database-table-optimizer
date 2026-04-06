<?php
/**
 * クリーナーインターフェース
 *
 * @package GlatchDatabaseTableOptimizer
 */

namespace GlatchDatabaseTableOptimizer\Cleaners;

/**
 * Cleaner_Interface インターフェース
 */
interface Cleaner_Interface {

	/**
	 * クリーンアップを実行
	 *
	 * @param array $options オプション
	 * @return array 結果
	 */
	public function clean( array $options = array() ): array;

	/**
	 * 影響を受けるレコード数を取得
	 *
	 * @param array $options オプション
	 * @return int
	 */
	public function count_affected( array $options = array() ): int;

	/**
	 * ドライランを実行（実際には削除しない）
	 *
	 * @param array $options オプション
	 * @return array 削除対象の詳細情報
	 */
	public function dry_run( array $options = array() ): array;
}

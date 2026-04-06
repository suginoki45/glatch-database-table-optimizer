<?php
/**
 * バックアップインターフェース
 *
 * @package GlatchDatabaseTableOptimizer
 */

namespace GlatchDatabaseTableOptimizer\Safety;

/**
 * Backup_Interface インターフェース
 */
interface Backup_Interface {

	/**
	 * バックアップを作成
	 *
	 * @param array $options オプション
	 * @return array バックアップ情報
	 */
	public function create( array $options = array() ): array;

	/**
	 * バックアップから復元
	 *
	 * @param string $backup_id バックアップID
	 * @return array 復元結果
	 */
	public function restore( string $backup_id ): array;

	/**
	 * バックアップタイプを取得
	 *
	 * @return string
	 */
	public function get_type(): string;
}

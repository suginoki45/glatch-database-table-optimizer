<?php
/**
 * アナライザーインターフェース
 *
 * @package GlatchDatabaseTableOptimizer
 */

namespace GlatchDatabaseTableOptimizer\Analyzers;

/**
 * Analyzer_Interface インターフェース
 */
interface Analyzer_Interface {

	/**
	 * 分析を実行
	 *
	 * @return array 分析結果
	 */
	public function analyze(): array;

	/**
	 * サマリーを取得
	 *
	 * @return array サマリー情報
	 */
	public function get_summary(): array;
}

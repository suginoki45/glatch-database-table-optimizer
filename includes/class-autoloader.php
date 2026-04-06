<?php
/**
 * PSR-4 オートローダー
 *
 * @package GlatchDatabaseTableOptimizer
 */

namespace GlatchDatabaseTableOptimizer;

/**
 * Autoloader クラス
 */
class Autoloader {

	/**
	 * 名前空間のプレフィックス
	 *
	 * @var string
	 */
	private static $namespace_prefix = 'GlatchDatabaseTableOptimizer\\';

	/**
	 * ベースディレクトリ
	 *
	 * @var string
	 */
	private static $base_dir;

	/**
	 * オートローダーを登録
	 */
	public static function register(): void {
		self::$base_dir = GDTO_PLUGIN_DIR . 'includes/';
		spl_autoload_register( array( __CLASS__, 'autoload' ) );
	}

	/**
	 * クラスをオートロード
	 *
	 * @param string $class 完全修飾クラス名
	 */
	public static function autoload( string $class ): void {
		// 名前空間プレフィックスをチェック
		$len = strlen( self::$namespace_prefix );
		if ( strncmp( self::$namespace_prefix, $class, $len ) !== 0 ) {
			return;
		}

		// 相対クラス名を取得
		$relative_class = substr( $class, $len );

		// ファイルパスを構築
		$file = self::$base_dir . self::get_file_path( $relative_class );

		// ファイルが存在すれば読み込む
		if ( file_exists( $file ) ) {
			require_once $file;
		}
	}

	/**
	 * クラス名からファイルパスを取得
	 *
	 * @param string $relative_class 相対クラス名
	 * @return string ファイルパス
	 */
	private static function get_file_path( string $relative_class ): string {
		// 名前空間の区切りをディレクトリ区切りに変換
		$path = str_replace( '\\', '/', $relative_class );

		// パスの各部分を取得
		$parts      = explode( '/', $path );
		$class_name = array_pop( $parts );

		// クラス名をファイル名に変換（CamelCase -> kebab-case、アンダースコアもハイフンに）
		$kebab_name = strtolower( preg_replace( '/([a-z])([A-Z])/', '$1-$2', $class_name ) );
		$kebab_name = str_replace( '_', '-', $kebab_name );
		$file_name  = 'class-' . $kebab_name . '.php';

		// インターフェースの場合
		if ( strpos( $class_name, 'Interface' ) !== false || strpos( $class_name, '_Interface' ) !== false ) {
			$interface_name  = str_replace( array( '_Interface', 'Interface' ), '', $class_name );
			$kebab_interface = strtolower( preg_replace( '/([a-z])([A-Z])/', '$1-$2', $interface_name ) );
			$kebab_interface = str_replace( '_', '-', $kebab_interface );
			$kebab_interface = trim( $kebab_interface, '-' ); // 末尾のハイフンを削除
			$file_name       = 'interface-' . $kebab_interface . '.php';
		}

		// ディレクトリパスを結合
		if ( ! empty( $parts ) ) {
			return implode( '/', $parts ) . '/' . $file_name;
		}

		return $file_name;
	}
}

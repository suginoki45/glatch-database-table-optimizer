<?php
/**
 * メインプラグインクラス
 *
 * @package GlatchDatabaseTableOptimizer
 */

namespace GlatchDatabaseTableOptimizer;

// 直接アクセス禁止
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use GlatchDatabaseTableOptimizer\Admin\Admin;
use GlatchDatabaseTableOptimizer\API\TransientsEndpoint;
use GlatchDatabaseTableOptimizer\API\RevisionsEndpoint;
use GlatchDatabaseTableOptimizer\API\Logs_Endpoint;
use GlatchDatabaseTableOptimizer\API\BackupEndpoint;

/**
 * Plugin クラス
 */
class Plugin {

	/**
	 * シングルトンインスタンス
	 *
	 * @var Plugin|null
	 */
	private static $instance = null;

	/**
	 * インスタンスを取得
	 *
	 * @return Plugin
	 */
	public static function get_instance(): Plugin {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * コンストラクタ（privateでシングルトンを強制）
	 */
	private function __construct() {}

	/**
	 * プラグインを初期化
	 */
	public function init(): void {
		$this->init_admin();
		$this->init_rest_api();
	}

	/**
	 * 管理画面を初期化
	 */
	private function init_admin(): void {
		if ( is_admin() ) {
			$admin = new Admin();
			$admin->init();
		}
	}

	/**
	 * REST APIを初期化
	 */
	private function init_rest_api(): void {
		add_action( 'rest_api_init', array( $this, 'register_rest_routes' ) );
	}

	/**
	 * RESTルートを登録
	 */
	public function register_rest_routes(): void {
		$transients_endpoint = new TransientsEndpoint();
		$transients_endpoint->register_routes();

		$revisions_endpoint = new RevisionsEndpoint();
		$revisions_endpoint->register_routes();

		$logs_endpoint = new Logs_Endpoint();
		$logs_endpoint->register_routes();

		$backup_endpoint = new BackupEndpoint();
		$backup_endpoint->register_routes();
	}
}

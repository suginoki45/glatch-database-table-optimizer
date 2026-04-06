<?php
/**
 * Transient REST APIエンドポイント
 *
 * @package GlatchDatabaseTableOptimizer
 */

namespace GlatchDatabaseTableOptimizer\API;

use GlatchDatabaseTableOptimizer\Analyzers\Transients_Analyzer;
use GlatchDatabaseTableOptimizer\Cleaners\Transients_Cleaner;
use WP_REST_Request;
use WP_REST_Response;
use WP_Error;

/**
 * TransientsEndpoint クラス
 */
class TransientsEndpoint extends REST_Controller {

	/**
	 * リソース名
	 *
	 * @var string
	 */
	protected $rest_base = 'transients';

	/**
	 * ルートを登録
	 */
	public function register_routes(): void {
		// 分析エンドポイント
		register_rest_route(
			$this->namespace,
			'/' . $this->rest_base . '/analyze',
			array(
				array(
					'methods'             => 'GET',
					'callback'            => array( $this, 'analyze' ),
					'permission_callback' => array( $this, 'permission_callback' ),
				),
			)
		);

		// クリーンアップエンドポイント
		register_rest_route(
			$this->namespace,
			'/' . $this->rest_base . '/clean',
			array(
				array(
					'methods'             => 'POST',
					'callback'            => array( $this, 'clean' ),
					'permission_callback' => array( $this, 'permission_callback' ),
					'args'                => array(
						'expired_only' => array(
							'type'    => 'boolean',
							'default' => true,
						),
					),
				),
			)
		);

		// ドライランエンドポイント
		register_rest_route(
			$this->namespace,
			'/' . $this->rest_base . '/dry-run',
			array(
				array(
					'methods'             => 'POST',
					'callback'            => array( $this, 'dry_run' ),
					'permission_callback' => array( $this, 'permission_callback' ),
					'args'                => array(
						'expired_only' => array(
							'type'    => 'boolean',
							'default' => true,
						),
					),
				),
			)
		);
	}

	/**
	 * Transientを分析
	 *
	 * @param WP_REST_Request $request リクエスト
	 * @return WP_REST_Response|WP_Error
	 */
	public function analyze( WP_REST_Request $request ) {
		try {
			$analyzer = new Transients_Analyzer();
			$data     = $analyzer->analyze();

			return $this->success_response( $data );
		} catch ( \Exception $e ) {
			return $this->error_response(
				'analyze_failed',
				$e->getMessage(),
				500
			);
		}
	}

	/**
	 * Transientをクリーンアップ
	 *
	 * @param WP_REST_Request $request リクエスト
	 * @return WP_REST_Response|WP_Error
	 */
	public function clean( WP_REST_Request $request ) {
		try {
			$expired_only = $request->get_param( 'expired_only' );

			$cleaner = new Transients_Cleaner();
			$result  = $cleaner->clean(
				array(
					'expired_only' => $expired_only,
				)
			);

			$message = sprintf(
				/* translators: %d: Number of deleted transients */
				__( '%d件のTransientを削除しました。', 'glatch-database-table-optimizer' ),
				$result['deleted_count']
			);

			return $this->success_response( $result, $message );
		} catch ( \Exception $e ) {
			return $this->error_response(
				'clean_failed',
				$e->getMessage(),
				500
			);
		}
	}

	/**
	 * ドライランを実行
	 *
	 * @param WP_REST_Request $request リクエスト
	 * @return WP_REST_Response|WP_Error
	 */
	public function dry_run( WP_REST_Request $request ) {
		try {
			$expired_only = $request->get_param( 'expired_only' );

			$cleaner = new Transients_Cleaner();
			$result  = $cleaner->dry_run(
				array(
					'expired_only' => $expired_only,
				)
			);

			$message = sprintf(
				/* translators: %1$d: Number of transients, %2$s: Total size */
				__( '%1$d件のTransientが削除対象です（推定%2$s解放）', 'glatch-database-table-optimizer' ),
				$result['count'],
				$result['total_size']
			);

			return $this->success_response( $result, $message );
		} catch ( \Exception $e ) {
			return $this->error_response(
				'dry_run_failed',
				$e->getMessage(),
				500
			);
		}
	}
}

<?php
/**
 * リビジョン REST APIエンドポイント
 *
 * @package GlatchDatabaseTableOptimizer
 */

namespace GlatchDatabaseTableOptimizer\API;

use GlatchDatabaseTableOptimizer\Analyzers\Revisions_Analyzer;
use GlatchDatabaseTableOptimizer\Cleaners\Revisions_Cleaner;
use WP_REST_Request;
use WP_REST_Response;
use WP_Error;

/**
 * RevisionsEndpoint クラス
 */
class RevisionsEndpoint extends REST_Controller {

	/**
	 * リソース名
	 *
	 * @var string
	 */
	protected $rest_base = 'revisions';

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
						'keep_count' => array(
							'type'              => 'integer',
							'default'           => 5,
							'minimum'           => 0,
							'maximum'           => 100,
							'sanitize_callback' => 'absint',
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
						'keep_count' => array(
							'type'              => 'integer',
							'default'           => 5,
							'minimum'           => 0,
							'maximum'           => 100,
							'sanitize_callback' => 'absint',
						),
					),
				),
			)
		);
	}

	/**
	 * リビジョンを分析
	 *
	 * @param WP_REST_Request $request リクエスト
	 * @return WP_REST_Response|WP_Error
	 */
	public function analyze( WP_REST_Request $request ) {
		try {
			$analyzer = new Revisions_Analyzer();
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
	 * リビジョンをクリーンアップ
	 *
	 * @param WP_REST_Request $request リクエスト
	 * @return WP_REST_Response|WP_Error
	 */
	public function clean( WP_REST_Request $request ) {
		try {
			$keep_count = $request->get_param( 'keep_count' );

			$cleaner = new Revisions_Cleaner();
			$result  = $cleaner->clean(
				array(
					'keep_count' => $keep_count,
				)
			);

			if ( 0 === $keep_count ) {
				$message = sprintf(
					/* translators: %d: Number of deleted revisions */
					__( '%d件のリビジョンをすべて削除しました。', 'glatch-database-table-optimizer' ),
					$result['deleted_count']
				);
			} else {
				$message = sprintf(
					/* translators: 1: Number of deleted revisions, 2: Number of kept revisions */
					__( '%1$d件のリビジョンを削除しました（各投稿で直近%2$d件は保持）。', 'glatch-database-table-optimizer' ),
					$result['deleted_count'],
					$keep_count
				);
			}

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
			$keep_count = $request->get_param( 'keep_count' );

			$cleaner = new Revisions_Cleaner();
			$result  = $cleaner->dry_run(
				array(
					'keep_count' => $keep_count,
				)
			);

			$message = sprintf(
				/* translators: 1: Number of revisions, 2: Number of posts, 3: Total size */
				__( '%1$d件のリビジョンが削除対象です（%2$d投稿、推定%3$s解放）', 'glatch-database-table-optimizer' ),
				$result['count'],
				$result['posts_affected'],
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

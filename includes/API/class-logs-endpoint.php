<?php
/**
 * ログREST APIエンドポイント
 *
 * @package GlatchDatabaseTableOptimizer
 */

namespace GlatchDatabaseTableOptimizer\API;

use WP_REST_Request;
use GlatchDatabaseTableOptimizer\Safety\Cleanup_Logger;

/**
 * Logs_Endpoint クラス
 */
class Logs_Endpoint extends REST_Controller {

	/**
	 * エンドポイントを登録
	 */
	public function register_routes(): void {
		register_rest_route(
			$this->namespace,
			'/logs',
			array(
				array(
					'methods'             => 'GET',
					'callback'            => array( $this, 'get_logs' ),
					'permission_callback' => array( $this, 'permission_callback' ),
					'args'                => array(
						'type'   => array(
							'type'              => 'string',
							'enum'              => array( '', 'transients', 'revisions' ),
							'default'           => '',
							'sanitize_callback' => 'sanitize_text_field',
						),
						'limit'  => array(
							'type'              => 'integer',
							'default'           => 50,
							'minimum'           => 1,
							'maximum'           => 100,
							'sanitize_callback' => 'absint',
						),
						'offset' => array(
							'type'              => 'integer',
							'default'           => 0,
							'minimum'           => 0,
							'sanitize_callback' => 'absint',
						),
					),
				),
			)
		);
	}

	/**
	 * ログを取得
	 *
	 * @param WP_REST_Request $request リクエスト
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function get_logs( WP_REST_Request $request ) {
		try {
			$type   = $request->get_param( 'type' );
			$limit  = $request->get_param( 'limit' );
			$offset = $request->get_param( 'offset' );

			$logger = new Cleanup_Logger();

			// テーブルが存在しない場合は空を返す
			if ( ! $logger->table_exists() ) {
				return $this->success_response(
					array(
						'logs'   => array(),
						'total'  => 0,
						'limit'  => $limit,
						'offset' => $offset,
					)
				);
			}

			$logs  = $logger->get_logs( $limit, $offset, $type );
			$total = $logger->get_count( $type );

			return $this->success_response(
				array(
					'logs'   => $logs,
					'total'  => $total,
					'limit'  => $limit,
					'offset' => $offset,
				)
			);
		} catch ( \Exception $e ) {
			return $this->error_response(
				'get_logs_failed',
				$e->getMessage(),
				500
			);
		}
	}
}

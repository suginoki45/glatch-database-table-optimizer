<?php
/**
 * REST APIベースコントローラー
 *
 * @package GlatchDatabaseTableOptimizer
 */

namespace GlatchDatabaseTableOptimizer\API;

use WP_REST_Controller;
use WP_REST_Response;
use WP_Error;

/**
 * REST_Controller クラス
 */
abstract class REST_Controller extends WP_REST_Controller {

	/**
	 * 名前空間
	 *
	 * @var string
	 */
	protected $namespace = 'gdto/v1';

	/**
	 * 権限チェック
	 *
	 * @return bool|WP_Error
	 */
	public function permission_callback() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return new WP_Error(
				'rest_forbidden',
				__( 'この操作を実行する権限がありません。', 'glatch-database-table-optimizer' ),
				array( 'status' => 403 )
			);
		}
		return true;
	}

	/**
	 * 成功レスポンスを作成
	 *
	 * @param mixed  $data    レスポンスデータ
	 * @param string $message メッセージ
	 * @param int    $status  HTTPステータスコード
	 * @return WP_REST_Response
	 */
	protected function success_response( $data, string $message = '', int $status = 200 ): WP_REST_Response {
		return new WP_REST_Response(
			array(
				'success' => true,
				'data'    => $data,
				'message' => $message,
			),
			$status
		);
	}

	/**
	 * エラーレスポンスを作成
	 *
	 * @param string $code    エラーコード
	 * @param string $message エラーメッセージ
	 * @param int    $status  HTTPステータスコード
	 * @return WP_Error
	 */
	protected function error_response( string $code, string $message, int $status = 400 ): WP_Error {
		return new WP_Error( $code, $message, array( 'status' => $status ) );
	}

	/**
	 * バイト数を人間が読める形式に変換
	 *
	 * @param int $bytes バイト数
	 * @return string
	 */
	protected function format_bytes( int $bytes ): string {
		$units       = array( 'B', 'KB', 'MB', 'GB' );
		$units_count = count( $units );
		$index       = 0;

		while ( $bytes >= 1024 && $index < $units_count - 1 ) {
			$bytes /= 1024;
			++$index;
		}

		return round( $bytes, 2 ) . ' ' . $units[ $index ];
	}
}

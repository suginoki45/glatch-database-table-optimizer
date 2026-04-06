<?php
/**
 * バックアップ REST APIエンドポイント
 *
 * @package GlatchDatabaseTableOptimizer
 */

namespace GlatchDatabaseTableOptimizer\API;

use GlatchDatabaseTableOptimizer\Safety\Backup_Manager;
use GlatchDatabaseTableOptimizer\Safety\Transients_Backup;
use GlatchDatabaseTableOptimizer\Safety\Revisions_Backup;
use WP_REST_Request;
use WP_REST_Response;
use WP_Error;

/**
 * BackupEndpoint クラス
 */
class BackupEndpoint extends REST_Controller {

	/**
	 * リソース名
	 *
	 * @var string
	 */
	protected $rest_base = 'backups';

	/**
	 * ルートを登録
	 */
	public function register_routes(): void {
		// バックアップ一覧取得
		register_rest_route(
			$this->namespace,
			'/' . $this->rest_base,
			array(
				array(
					'methods'             => 'GET',
					'callback'            => array( $this, 'get_backups' ),
					'permission_callback' => array( $this, 'permission_callback' ),
					'args'                => array(
						'type' => array(
							'type'              => 'string',
							'enum'              => array( 'transients', 'revisions' ),
							'sanitize_callback' => 'sanitize_text_field',
						),
					),
				),
			)
		);

		// バックアップ削除
		register_rest_route(
			$this->namespace,
			'/' . $this->rest_base . '/(?P<id>[a-zA-Z0-9-]+)',
			array(
				array(
					'methods'             => 'DELETE',
					'callback'            => array( $this, 'delete_backup' ),
					'permission_callback' => array( $this, 'permission_callback' ),
					'args'                => array(
						'id' => array(
							'required'          => true,
							'type'              => 'string',
							'sanitize_callback' => 'sanitize_text_field',
						),
					),
				),
			)
		);

		// Transientバックアップ作成
		register_rest_route(
			$this->namespace,
			'/transients/backup',
			array(
				array(
					'methods'             => 'POST',
					'callback'            => array( $this, 'create_transients_backup' ),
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

		// Transient復元
		register_rest_route(
			$this->namespace,
			'/transients/restore/(?P<id>[a-zA-Z0-9-]+)',
			array(
				array(
					'methods'             => 'POST',
					'callback'            => array( $this, 'restore_transients' ),
					'permission_callback' => array( $this, 'permission_callback' ),
					'args'                => array(
						'id' => array(
							'required'          => true,
							'type'              => 'string',
							'sanitize_callback' => 'sanitize_text_field',
						),
					),
				),
			)
		);

		// リビジョンバックアップ作成
		register_rest_route(
			$this->namespace,
			'/revisions/backup',
			array(
				array(
					'methods'             => 'POST',
					'callback'            => array( $this, 'create_revisions_backup' ),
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

		// リビジョン復元
		register_rest_route(
			$this->namespace,
			'/revisions/restore/(?P<id>[a-zA-Z0-9-]+)',
			array(
				array(
					'methods'             => 'POST',
					'callback'            => array( $this, 'restore_revisions' ),
					'permission_callback' => array( $this, 'permission_callback' ),
					'args'                => array(
						'id' => array(
							'required'          => true,
							'type'              => 'string',
							'sanitize_callback' => 'sanitize_text_field',
						),
					),
				),
			)
		);
	}

	/**
	 * バックアップ一覧を取得
	 *
	 * @param WP_REST_Request $request リクエスト
	 * @return WP_REST_Response|WP_Error
	 */
	public function get_backups( WP_REST_Request $request ) {
		try {
			$manager = new Backup_Manager();
			$type    = $request->get_param( 'type' );

			if ( $type ) {
				$backups = $manager->get_by_type( $type );
			} else {
				$backups = $manager->get_all();
			}

			// データ部分を除外して一覧を返す（データが大きいため）
			$backups = array_map(
				function ( $backup ) {
					unset( $backup['data'] );
					return $backup;
				},
				$backups
			);

			return $this->success_response( array( 'backups' => array_values( $backups ) ) );
		} catch ( \Exception $e ) {
			return $this->error_response(
				'get_backups_failed',
				$e->getMessage(),
				500
			);
		}
	}

	/**
	 * バックアップを削除
	 *
	 * @param WP_REST_Request $request リクエスト
	 * @return WP_REST_Response|WP_Error
	 */
	public function delete_backup( WP_REST_Request $request ) {
		try {
			$backup_id = $request->get_param( 'id' );
			$manager   = new Backup_Manager();

			$deleted = $manager->delete( $backup_id );

			if ( ! $deleted ) {
				return $this->error_response(
					'backup_not_found',
					__( 'バックアップが見つかりません。', 'glatch-database-table-optimizer' ),
					404
				);
			}

			return $this->success_response(
				array( 'deleted' => true ),
				__( 'バックアップを削除しました。', 'glatch-database-table-optimizer' )
			);
		} catch ( \Exception $e ) {
			return $this->error_response(
				'delete_backup_failed',
				$e->getMessage(),
				500
			);
		}
	}

	/**
	 * Transientバックアップを作成
	 *
	 * @param WP_REST_Request $request リクエスト
	 * @return WP_REST_Response|WP_Error
	 */
	public function create_transients_backup( WP_REST_Request $request ) {
		try {
			$expired_only = $request->get_param( 'expired_only' );

			$backup = new Transients_Backup();
			$result = $backup->create(
				array(
					'expired_only' => $expired_only,
				)
			);

			if ( ! $result['success'] ) {
				return $this->error_response(
					'backup_failed',
					$result['message'],
					400
				);
			}

			return $this->success_response( $result, $result['message'] );
		} catch ( \Exception $e ) {
			return $this->error_response(
				'backup_failed',
				$e->getMessage(),
				500
			);
		}
	}

	/**
	 * Transientを復元
	 *
	 * @param WP_REST_Request $request リクエスト
	 * @return WP_REST_Response|WP_Error
	 */
	public function restore_transients( WP_REST_Request $request ) {
		try {
			$backup_id = $request->get_param( 'id' );

			$backup = new Transients_Backup();
			$result = $backup->restore( $backup_id );

			if ( ! $result['success'] ) {
				return $this->error_response(
					'restore_failed',
					$result['message'],
					400
				);
			}

			return $this->success_response( $result, $result['message'] );
		} catch ( \Exception $e ) {
			return $this->error_response(
				'restore_failed',
				$e->getMessage(),
				500
			);
		}
	}

	/**
	 * リビジョンバックアップを作成
	 *
	 * @param WP_REST_Request $request リクエスト
	 * @return WP_REST_Response|WP_Error
	 */
	public function create_revisions_backup( WP_REST_Request $request ) {
		try {
			$keep_count = $request->get_param( 'keep_count' );

			$backup = new Revisions_Backup();
			$result = $backup->create(
				array(
					'keep_count' => $keep_count,
				)
			);

			if ( ! $result['success'] ) {
				return $this->error_response(
					'backup_failed',
					$result['message'],
					400
				);
			}

			return $this->success_response( $result, $result['message'] );
		} catch ( \Exception $e ) {
			return $this->error_response(
				'backup_failed',
				$e->getMessage(),
				500
			);
		}
	}

	/**
	 * リビジョンを復元
	 *
	 * @param WP_REST_Request $request リクエスト
	 * @return WP_REST_Response|WP_Error
	 */
	public function restore_revisions( WP_REST_Request $request ) {
		try {
			$backup_id = $request->get_param( 'id' );

			$backup = new Revisions_Backup();
			$result = $backup->restore( $backup_id );

			if ( ! $result['success'] ) {
				return $this->error_response(
					'restore_failed',
					$result['message'],
					400
				);
			}

			return $this->success_response( $result, $result['message'] );
		} catch ( \Exception $e ) {
			return $this->error_response(
				'restore_failed',
				$e->getMessage(),
				500
			);
		}
	}
}

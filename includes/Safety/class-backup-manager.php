<?php
/**
 * バックアップ管理クラス
 *
 * @package GlatchDatabaseTableOptimizer
 */

namespace GlatchDatabaseTableOptimizer\Safety;

/**
 * Backup_Manager クラス
 */
class Backup_Manager {

	/**
	 * バックアップを保存するオプション名
	 */
	const OPTION_NAME = 'gdto_backups';

	/**
	 * 最大バックアップ保持数
	 */
	const MAX_BACKUPS = 5;

	/**
	 * すべてのバックアップを取得
	 *
	 * @return array
	 */
	public function get_all(): array {
		$backups = get_option( self::OPTION_NAME, array() );

		if ( ! is_array( $backups ) ) {
			return array();
		}

		// 作成日時の降順でソート
		usort(
			$backups,
			function ( $a, $b ) {
				return strtotime( $b['created_at'] ) - strtotime( $a['created_at'] );
			}
		);

		return $backups;
	}

	/**
	 * タイプ別にバックアップを取得
	 *
	 * @param string $type バックアップタイプ
	 * @return array
	 */
	public function get_by_type( string $type ): array {
		$backups = $this->get_all();

		return array_filter(
			$backups,
			function ( $backup ) use ( $type ) {
				return $backup['type'] === $type;
			}
		);
	}

	/**
	 * IDでバックアップを取得
	 *
	 * @param string $backup_id バックアップID
	 * @return array|null
	 */
	public function get( string $backup_id ): ?array {
		$backups = $this->get_all();

		foreach ( $backups as $backup ) {
			if ( $backup['id'] === $backup_id ) {
				return $backup;
			}
		}

		return null;
	}

	/**
	 * バックアップを保存
	 *
	 * @param array $backup バックアップデータ
	 * @return bool
	 */
	public function save( array $backup ): bool {
		$backups = $this->get_all();

		// 新しいバックアップを追加
		$backups[] = $backup;

		// タイプ別に最大件数を超えた古いバックアップを削除
		$backups = $this->cleanup_old_backups( $backups, $backup['type'] );

		return update_option( self::OPTION_NAME, $backups );
	}

	/**
	 * バックアップを削除
	 *
	 * @param string $backup_id バックアップID
	 * @return bool
	 */
	public function delete( string $backup_id ): bool {
		$backups = $this->get_all();

		$filtered = array_filter(
			$backups,
			function ( $backup ) use ( $backup_id ) {
				return $backup['id'] !== $backup_id;
			}
		);

		if ( count( $filtered ) === count( $backups ) ) {
			return false; // 見つからなかった
		}

		return update_option( self::OPTION_NAME, array_values( $filtered ) );
	}

	/**
	 * 古いバックアップを削除
	 *
	 * @param array  $backups バックアップ配列
	 * @param string $type    バックアップタイプ
	 * @return array
	 */
	private function cleanup_old_backups( array $backups, string $type ): array {
		// タイプ別に分類
		$type_backups  = array();
		$other_backups = array();

		foreach ( $backups as $backup ) {
			if ( $backup['type'] === $type ) {
				$type_backups[] = $backup;
			} else {
				$other_backups[] = $backup;
			}
		}

		// 日時順でソート（新しい順）
		usort(
			$type_backups,
			function ( $a, $b ) {
				return strtotime( $b['created_at'] ) - strtotime( $a['created_at'] );
			}
		);

		// 最大件数を超えた分を削除
		$type_backups = array_slice( $type_backups, 0, self::MAX_BACKUPS );

		return array_merge( $other_backups, $type_backups );
	}

	/**
	 * 一意のバックアップIDを生成
	 *
	 * @return string
	 */
	public function generate_id(): string {
		return wp_generate_uuid4();
	}

	/**
	 * バックアップデータを作成
	 *
	 * @param string $type        バックアップタイプ
	 * @param int    $count       アイテム数
	 * @param array  $data        バックアップデータ
	 * @param array  $options     オプション
	 * @return array
	 */
	public function create_backup_data( string $type, int $count, array $data, array $options = array() ): array {
		return array(
			'id'         => $this->generate_id(),
			'type'       => $type,
			'count'      => $count,
			'data'       => $data,
			'options'    => $options,
			'user_id'    => get_current_user_id(),
			'created_at' => current_time( 'mysql' ),
		);
	}
}

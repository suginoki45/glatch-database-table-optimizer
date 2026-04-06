<?php
/**
 * リビジョンアナライザー
 *
 * @package GlatchDatabaseTableOptimizer
 */

namespace GlatchDatabaseTableOptimizer\Analyzers;

// 直接アクセス禁止
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Revisions_Analyzer クラス
 */
class Revisions_Analyzer implements Analyzer_Interface {

	/**
	 * グローバル$wpdb
	 *
	 * @var \wpdb
	 */
	private $wpdb;

	/**
	 * コンストラクタ
	 */
	public function __construct() {
		global $wpdb;
		$this->wpdb = $wpdb;
	}

	/**
	 * 分析を実行
	 *
	 * @return array 分析結果
	 */
	public function analyze(): array {
		$summary   = $this->get_summary();
		$top_posts = $this->get_top_posts_with_revisions( 10 );

		return array_merge(
			$summary,
			array( 'top_posts' => $top_posts )
		);
	}

	/**
	 * サマリーを取得
	 *
	 * @return array サマリー情報
	 */
	public function get_summary(): array {
		return array(
			'total_count'               => $this->get_total_count(),
			'posts_with_revisions'      => $this->get_posts_with_revisions_count(),
			'posts_with_many_revisions' => $this->get_posts_with_many_revisions_count(),
		);
	}

	/**
	 * リビジョンの総数を取得
	 *
	 * @return int
	 */
	private function get_total_count(): int {
		$table_name = $this->wpdb->posts;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared
		$count = $this->wpdb->get_var(
			$this->wpdb->prepare(
				'SELECT COUNT(*) FROM %i
				WHERE post_type = %s',
				$table_name,
				'revision'
			)
		);

		return (int) $count;
	}

	/**
	 * リビジョンを持つ投稿の数を取得
	 *
	 * @return int
	 */
	private function get_posts_with_revisions_count(): int {
		$table_name = $this->wpdb->posts;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared
		$count = $this->wpdb->get_var(
			$this->wpdb->prepare(
				'SELECT COUNT(DISTINCT post_parent) FROM %i
				WHERE post_type = %s
				AND post_parent > 0',
				$table_name,
				'revision'
			)
		);

		return (int) $count;
	}

	/**
	 * 10件以上のリビジョンを持つ投稿の数を取得
	 *
	 * @return int
	 */
	private function get_posts_with_many_revisions_count(): int {
		$table_name = $this->wpdb->posts;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared
		$count = $this->wpdb->get_var(
			$this->wpdb->prepare(
				'SELECT COUNT(*) FROM (
					SELECT post_parent, COUNT(*) as revision_count
					FROM %i
					WHERE post_type = %s
					AND post_parent > 0
					GROUP BY post_parent
					HAVING revision_count >= 10
				) AS subquery',
				$table_name,
				'revision'
			)
		);

		return (int) $count;
	}

	/**
	 * リビジョンが多い投稿の一覧を取得
	 *
	 * @param int $limit 取得件数
	 * @return array
	 */
	private function get_top_posts_with_revisions( int $limit = 10 ): array {
		$table_name = $this->wpdb->posts;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared
		$results = $this->wpdb->get_results(
			$this->wpdb->prepare(
				'SELECT
					p.ID,
					p.post_title,
					p.post_type,
					p.post_modified,
					COUNT(r.ID) as revision_count
				FROM %i AS r
				INNER JOIN %i AS p ON r.post_parent = p.ID
				WHERE r.post_type = %s
				AND r.post_parent > 0
				GROUP BY r.post_parent
				ORDER BY revision_count DESC
				LIMIT %d',
				$table_name,
				$table_name,
				'revision',
				$limit
			),
			ARRAY_A
		);

		$posts = array();

		foreach ( $results as $row ) {
			$posts[] = array(
				'id'             => (int) $row['ID'],
				'title'          => $row['post_title'],
				'post_type'      => $row['post_type'],
				'revision_count' => (int) $row['revision_count'],
				'last_modified'  => wp_date( 'Y-m-d H:i', strtotime( $row['post_modified'] ) ),
				'edit_link'      => get_edit_post_link( $row['ID'], 'raw' ),
			);
		}

		return $posts;
	}
}

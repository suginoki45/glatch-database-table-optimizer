/**
 * ダッシュボードコンポーネント
 *
 * @package
 */

import { useState, useEffect } from '@wordpress/element';
import { Spinner, Button } from '@wordpress/components';
import { __ } from '@wordpress/i18n';
import apiFetch from '@wordpress/api-fetch';

/**
 * Dashboard コンポーネント
 */
const Dashboard = () => {
	const [ stats, setStats ] = useState( null );
	const [ loading, setLoading ] = useState( true );
	const [ error, setError ] = useState( null );

	useEffect( () => {
		fetchStats();
	}, [] );

	/**
	 * 統計情報を取得
	 */
	const fetchStats = async () => {
		setLoading( true );
		setError( null );

		try {
			const [ transientsData, revisionsData ] = await Promise.all( [
				apiFetch( { path: '/gdto/v1/transients/analyze' } ),
				apiFetch( { path: '/gdto/v1/revisions/analyze' } ),
			] );

			setStats( {
				transients: transientsData.data,
				revisions: revisionsData.data,
			} );
		} catch ( err ) {
			setError(
				err.message ||
					__(
						'データの取得に失敗しました',
						'glatch-database-table-optimizer'
					)
			);
		} finally {
			setLoading( false );
		}
	};

	if ( loading ) {
		return (
			<div className="gdto-loading">
				<Spinner />
				<span>{ __( '分析中…', 'glatch-database-table-optimizer' ) }</span>
			</div>
		);
	}

	if ( error ) {
		return (
			<div className="gdto-notice is-error">
				<p>{ error }</p>
				<Button variant="secondary" onClick={ fetchStats }>
					{ __( '再試行', 'glatch-database-table-optimizer' ) }
				</Button>
			</div>
		);
	}

	return (
		<div className="gdto-dashboard">
			<div className="gdto-panel__header">
				<h2>{ __( '概要', 'glatch-database-table-optimizer' ) }</h2>
				<Button variant="secondary" onClick={ fetchStats }>
					{ __( '更新', 'glatch-database-table-optimizer' ) }
				</Button>
			</div>

			<div className="gdto-dashboard__overview">
				<div className="gdto-dashboard__card">
					<h3>
						{ __( '一時キャッシュ', 'glatch-database-table-optimizer' ) }
					</h3>
					<div className="value">
						{ stats?.transients?.total_count || 0 }
					</div>
					<div className="description">
						{ __(
							'件の一時キャッシュデータ',
							'glatch-database-table-optimizer'
						) }
					</div>
					{ stats?.transients?.expired_count > 0 && (
						<p style={ { color: '#dba617', marginTop: '10px' } }>
							{ stats.transients.expired_count }
							{ __( '件が期限切れ', 'glatch-database-table-optimizer' ) }
						</p>
					) }
				</div>

				<div className="gdto-dashboard__card">
					<h3>{ __( 'リビジョン', 'glatch-database-table-optimizer' ) }</h3>
					<div className="value">
						{ stats?.revisions?.total_count || 0 }
					</div>
					<div className="description">
						{ __(
							'件のリビジョンデータ',
							'glatch-database-table-optimizer'
						) }
					</div>
					{ stats?.revisions?.posts_with_many_revisions > 0 && (
						<p style={ { color: '#dba617', marginTop: '10px' } }>
							{ stats.revisions.posts_with_many_revisions }
							{ __(
								'件の投稿に多数のリビジョン',
								'glatch-database-table-optimizer'
							) }
						</p>
					) }
				</div>

				<div className="gdto-dashboard__card">
					<h3>
						{ __(
							'最終クリーンアップ',
							'glatch-database-table-optimizer'
						) }
					</h3>
					<div className="value" style={ { fontSize: '18px' } }>
						{ stats?.lastCleanup ||
							__( '未実行', 'glatch-database-table-optimizer' ) }
					</div>
					<div className="description">
						{ __(
							'最後にクリーンアップを実行した日時',
							'glatch-database-table-optimizer'
						) }
					</div>
				</div>
			</div>

			<div className="gdto-notice is-warning">
				<p>
					<strong>
						{ __( 'ヒント:', 'glatch-database-table-optimizer' ) }
					</strong>{ ' ' }
					{ __(
						'各タブから詳細な分析と削除操作を行えます。削除前にバックアップを取ることをお勧めします。',
						'glatch-database-table-optimizer'
					) }
				</p>
			</div>
		</div>
	);
};

export default Dashboard;

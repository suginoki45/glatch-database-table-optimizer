/**
 * リビジョンパネルコンポーネント
 *
 * @package
 */

import { useState, useEffect } from '@wordpress/element';
import {
	Button,
	Spinner,
	RangeControl,
	CheckboxControl,
} from '@wordpress/components';
import { __ } from '@wordpress/i18n';
import apiFetch from '@wordpress/api-fetch';

import DryRunModal from '../common/DryRunModal';
import BackupPanel from '../common/BackupPanel';

/**
 * RevisionsPanel コンポーネント
 */
const RevisionsPanel = () => {
	const [ data, setData ] = useState( null );
	const [ loading, setLoading ] = useState( true );
	const [ cleaning, setCleaning ] = useState( false );
	const [ error, setError ] = useState( null );
	const [ success, setSuccess ] = useState( null );
	const [ keepCount, setKeepCount ] = useState( 5 );
	const [ createBackup, setCreateBackup ] = useState( true );
	const [ backupKey, setBackupKey ] = useState( 0 );

	// ドライラン関連の状態
	const [ dryRunModalOpen, setDryRunModalOpen ] = useState( false );
	const [ dryRunData, setDryRunData ] = useState( null );
	const [ dryRunLoading, setDryRunLoading ] = useState( false );

	useEffect( () => {
		fetchData();
	}, [] );

	/**
	 * データを取得
	 */
	const fetchData = async () => {
		setLoading( true );
		setError( null );

		try {
			const response = await apiFetch( {
				path: '/gdto/v1/revisions/analyze',
			} );
			setData( response.data );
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

	/**
	 * ドライランを実行
	 */
	const handleDryRun = async () => {
		setDryRunModalOpen( true );
		setDryRunLoading( true );
		setDryRunData( null );

		try {
			const response = await apiFetch( {
				path: '/gdto/v1/revisions/dry-run',
				method: 'POST',
				data: {
					keep_count: keepCount,
				},
			} );
			setDryRunData( response.data );
		} catch ( err ) {
			setError(
				err.message ||
					__( 'ドライランに失敗しました', 'glatch-database-table-optimizer' )
			);
			setDryRunModalOpen( false );
		} finally {
			setDryRunLoading( false );
		}
	};

	/**
	 * バックアップを作成
	 */
	const createBackupBeforeClean = async () => {
		try {
			await apiFetch( {
				path: '/gdto/v1/revisions/backup',
				method: 'POST',
				data: {
					keep_count: keepCount,
				},
			} );
			return true;
		} catch ( err ) {
			setError(
				err.message ||
					__(
						'バックアップの作成に失敗しました',
						'glatch-database-table-optimizer'
					)
			);
			return false;
		}
	};

	/**
	 * ドライランモーダルから削除を実行
	 */
	const handleConfirmFromDryRun = async () => {
		setCleaning( true );
		setError( null );
		setSuccess( null );

		// バックアップを作成
		if ( createBackup ) {
			const backupSuccess = await createBackupBeforeClean();
			if ( ! backupSuccess ) {
				setCleaning( false );
				return;
			}
		}

		try {
			const response = await apiFetch( {
				path: '/gdto/v1/revisions/clean',
				method: 'POST',
				data: {
					keep_count: keepCount,
				},
			} );

			setSuccess(
				response.message ||
					__(
						'クリーンアップが完了しました',
						'glatch-database-table-optimizer'
					)
			);
			setDryRunModalOpen( false );
			setBackupKey( ( prev ) => prev + 1 );
			fetchData();
		} catch ( err ) {
			setError(
				err.message ||
					__(
						'クリーンアップに失敗しました',
						'glatch-database-table-optimizer'
					)
			);
		} finally {
			setCleaning( false );
		}
	};

	/**
	 * クリーンアップを実行
	 */
	const handleClean = async () => {
		const message =
			keepCount === 0
				? __(
						'すべてのリビジョンを削除しますか？この操作は取り消せません。',
						'glatch-database-table-optimizer'
				  )
				: __(
						'古いリビジョンを削除しますか？各投稿で直近',
						'glatch-database-table-optimizer'
				  ) +
				  keepCount +
				  __( '件は保持されます。', 'glatch-database-table-optimizer' );

		// eslint-disable-next-line no-alert
		if ( ! window.confirm( message ) ) {
			return;
		}

		setCleaning( true );
		setError( null );
		setSuccess( null );

		// バックアップを作成
		if ( createBackup ) {
			const backupSuccess = await createBackupBeforeClean();
			if ( ! backupSuccess ) {
				setCleaning( false );
				return;
			}
		}

		try {
			const response = await apiFetch( {
				path: '/gdto/v1/revisions/clean',
				method: 'POST',
				data: {
					keep_count: keepCount,
				},
			} );

			setSuccess(
				response.message ||
					__(
						'クリーンアップが完了しました',
						'glatch-database-table-optimizer'
					)
			);
			setBackupKey( ( prev ) => prev + 1 );
			fetchData(); // データを再取得
		} catch ( err ) {
			setError(
				err.message ||
					__(
						'クリーンアップに失敗しました',
						'glatch-database-table-optimizer'
					)
			);
		} finally {
			setCleaning( false );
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

	return (
		<div className="gdto-panel">
			<div className="gdto-panel__header">
				<h2>{ __( 'リビジョン管理', 'glatch-database-table-optimizer' ) }</h2>
				<Button
					variant="secondary"
					onClick={ fetchData }
					disabled={ cleaning }
				>
					{ __( '再分析', 'glatch-database-table-optimizer' ) }
				</Button>
			</div>

			{ error && (
				<div className="gdto-notice is-error">
					<p>{ error }</p>
				</div>
			) }

			{ success && (
				<div className="gdto-notice is-success">
					<p>{ success }</p>
				</div>
			) }

			<div className="gdto-panel__stats">
				<div className="gdto-panel__stat-card">
					<div className="stat-label">
						{ __( '総リビジョン数', 'glatch-database-table-optimizer' ) }
					</div>
					<div className="stat-value">{ data?.total_count || 0 }</div>
				</div>

				<div className="gdto-panel__stat-card">
					<div className="stat-label">
						{ __(
							'リビジョンのある投稿',
							'glatch-database-table-optimizer'
						) }
					</div>
					<div className="stat-value">
						{ data?.posts_with_revisions || 0 }
					</div>
				</div>

				<div
					className={ `gdto-panel__stat-card ${
						data?.posts_with_many_revisions > 0
							? 'warning'
							: 'success'
					}` }
				>
					<div className="stat-label">
						{ __(
							'10件以上のリビジョンを持つ投稿',
							'glatch-database-table-optimizer'
						) }
					</div>
					<div className="stat-value">
						{ data?.posts_with_many_revisions || 0 }
					</div>
				</div>
			</div>

			{ data?.top_posts && data.top_posts.length > 0 && (
				<>
					<h3>
						{ __(
							'リビジョンが多い投稿（上位10件）',
							'glatch-database-table-optimizer'
						) }
					</h3>
					<table className="gdto-panel__table">
						<thead>
							<tr>
								<th>
									{ __(
										'投稿タイトル',
										'glatch-database-table-optimizer'
									) }
								</th>
								<th>
									{ __(
										'投稿タイプ',
										'glatch-database-table-optimizer'
									) }
								</th>
								<th>
									{ __(
										'リビジョン数',
										'glatch-database-table-optimizer'
									) }
								</th>
								<th>
									{ __(
										'最終更新',
										'glatch-database-table-optimizer'
									) }
								</th>
							</tr>
						</thead>
						<tbody>
							{ data.top_posts.map( ( post, index ) => (
								<tr key={ index }>
									<td>
										<a
											href={ post.edit_link }
											target="_blank"
											rel="noopener noreferrer"
										>
											{ post.title ||
												__(
													'（タイトルなし）',
													'glatch-database-table-optimizer'
												) }
										</a>
									</td>
									<td>{ post.post_type }</td>
									<td>
										<strong
											style={ {
												color:
													post.revision_count > 10
														? '#dba617'
														: 'inherit',
											} }
										>
											{ post.revision_count }
										</strong>
									</td>
									<td>{ post.last_modified }</td>
								</tr>
							) ) }
						</tbody>
					</table>
				</>
			) }

			<div style={ { marginTop: '20px', maxWidth: '400px' } }>
				<RangeControl
					label={ __(
						'各投稿で保持するリビジョン数',
						'glatch-database-table-optimizer'
					) }
					value={ keepCount }
					onChange={ setKeepCount }
					min={ 0 }
					max={ 20 }
					help={
						keepCount === 0
							? __(
									'すべてのリビジョンを削除します',
									'glatch-database-table-optimizer'
							  )
							: __( '各投稿で直近', 'glatch-database-table-optimizer' ) +
							  keepCount +
							  __(
									'件のリビジョンを保持します',
									'glatch-database-table-optimizer'
							  )
					}
				/>
			</div>

			<div className="gdto-panel__actions">
				<CheckboxControl
					label={ __(
						'削除前にバックアップを作成',
						'glatch-database-table-optimizer'
					) }
					checked={ createBackup }
					onChange={ setCreateBackup }
				/>
			</div>

			<div className="gdto-panel__actions">
				<Button
					variant="secondary"
					onClick={ handleDryRun }
					disabled={ cleaning || data?.total_count === 0 }
				>
					{ __( '削除プレビュー', 'glatch-database-table-optimizer' ) }
				</Button>
				<Button
					variant="primary"
					onClick={ handleClean }
					disabled={ cleaning || data?.total_count === 0 }
					isBusy={ cleaning }
					isDestructive={ keepCount === 0 }
				>
					{ cleaning && __( '削除中…', 'glatch-database-table-optimizer' ) }
					{ ! cleaning &&
						keepCount === 0 &&
						__(
							'すべてのリビジョンを削除',
							'glatch-database-table-optimizer'
						) }
					{ ! cleaning &&
						keepCount !== 0 &&
						__(
							'古いリビジョンを削除',
							'glatch-database-table-optimizer'
						) }
				</Button>

				{ keepCount === 0 && (
					<span style={ { color: '#d63638', marginLeft: '10px' } }>
						{ __(
							'注意: すべてのリビジョンを削除すると、過去の変更履歴を復元できなくなります。',
							'glatch-database-table-optimizer'
						) }
					</span>
				) }
			</div>

			<DryRunModal
				isOpen={ dryRunModalOpen }
				onClose={ () => setDryRunModalOpen( false ) }
				onConfirm={ handleConfirmFromDryRun }
				data={ dryRunData }
				loading={ dryRunLoading }
				type="revisions"
				confirming={ cleaning }
			/>

			<BackupPanel
				key={ backupKey }
				type="revisions"
				onRestore={ fetchData }
			/>
		</div>
	);
};

export default RevisionsPanel;

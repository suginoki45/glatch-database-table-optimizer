/**
 * Transientパネルコンポーネント
 *
 * @package
 */

import { useState, useEffect } from '@wordpress/element';
import { Button, Spinner, CheckboxControl } from '@wordpress/components';
import { __ } from '@wordpress/i18n';
import apiFetch from '@wordpress/api-fetch';

import DryRunModal from '../common/DryRunModal';
import BackupPanel from '../common/BackupPanel';

/**
 * TransientsPanel コンポーネント
 */
const TransientsPanel = () => {
	const [ data, setData ] = useState( null );
	const [ loading, setLoading ] = useState( true );
	const [ cleaning, setCleaning ] = useState( false );
	const [ error, setError ] = useState( null );
	const [ success, setSuccess ] = useState( null );
	const [ cleanExpiredOnly, setCleanExpiredOnly ] = useState( true );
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
				path: '/gdto/v1/transients/analyze',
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
				path: '/gdto/v1/transients/dry-run',
				method: 'POST',
				data: {
					expired_only: cleanExpiredOnly,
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
				path: '/gdto/v1/transients/backup',
				method: 'POST',
				data: {
					expired_only: cleanExpiredOnly,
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
				path: '/gdto/v1/transients/clean',
				method: 'POST',
				data: {
					expired_only: cleanExpiredOnly,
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
		if (
			// eslint-disable-next-line no-alert
			! window.confirm(
				__(
					'一時キャッシュを削除しますか？この操作は取り消せません。',
					'glatch-database-table-optimizer'
				)
			)
		) {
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
				path: '/gdto/v1/transients/clean',
				method: 'POST',
				data: {
					expired_only: cleanExpiredOnly,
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
				<h2>
					{ __( '一時キャッシュ管理', 'glatch-database-table-optimizer' ) }
				</h2>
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
						{ __( '総キャッシュ数', 'glatch-database-table-optimizer' ) }
					</div>
					<div className="stat-value">{ data?.total_count || 0 }</div>
				</div>

				<div
					className={ `gdto-panel__stat-card ${
						data?.expired_count > 0 ? 'warning' : 'success'
					}` }
				>
					<div className="stat-label">
						{ __( '期限切れ', 'glatch-database-table-optimizer' ) }
					</div>
					<div className="stat-value">
						{ data?.expired_count || 0 }
					</div>
				</div>

				<div className="gdto-panel__stat-card">
					<div className="stat-label">
						{ __( '推定サイズ', 'glatch-database-table-optimizer' ) }
					</div>
					<div className="stat-value">
						{ data?.total_size || '0 KB' }
					</div>
				</div>
			</div>

			{ data?.transients && data.transients.length > 0 && (
				<>
					<h3>
						{ __(
							'一時キャッシュ一覧（上位20件）',
							'glatch-database-table-optimizer'
						) }
					</h3>
					<table className="gdto-panel__table">
						<thead>
							<tr>
								<th>
									{ __( '名前', 'glatch-database-table-optimizer' ) }
								</th>
								<th>
									{ __(
										'サイズ',
										'glatch-database-table-optimizer'
									) }
								</th>
								<th>
									{ __(
										'有効期限',
										'glatch-database-table-optimizer'
									) }
								</th>
								<th>
									{ __( '状態', 'glatch-database-table-optimizer' ) }
								</th>
							</tr>
						</thead>
						<tbody>
							{ data.transients.map( ( transient, index ) => (
								<tr key={ index }>
									<td>
										<code>{ transient.name }</code>
									</td>
									<td>{ transient.size }</td>
									<td>
										{ transient.expiration ||
											__(
												'無期限',
												'glatch-database-table-optimizer'
											) }
									</td>
									<td>
										{ transient.expired ? (
											<span
												style={ { color: '#dba617' } }
											>
												{ __(
													'期限切れ',
													'glatch-database-table-optimizer'
												) }
											</span>
										) : (
											<span
												style={ { color: '#00a32a' } }
											>
												{ __(
													'有効',
													'glatch-database-table-optimizer'
												) }
											</span>
										) }
									</td>
								</tr>
							) ) }
						</tbody>
					</table>
				</>
			) }

			<div className="gdto-panel__actions">
				<CheckboxControl
					label={ __(
						'期限切れの一時キャッシュのみ削除',
						'glatch-database-table-optimizer'
					) }
					checked={ cleanExpiredOnly }
					onChange={ setCleanExpiredOnly }
				/>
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
					disabled={
						cleaning ||
						( cleanExpiredOnly && data?.expired_count === 0 )
					}
				>
					{ __( '削除プレビュー', 'glatch-database-table-optimizer' ) }
				</Button>
				<Button
					variant="primary"
					onClick={ handleClean }
					disabled={
						cleaning ||
						( cleanExpiredOnly && data?.expired_count === 0 )
					}
					isBusy={ cleaning }
				>
					{ cleaning && __( '削除中…', 'glatch-database-table-optimizer' ) }
					{ ! cleaning &&
						cleanExpiredOnly &&
						__(
							'期限切れの一時キャッシュを削除',
							'glatch-database-table-optimizer'
						) }
					{ ! cleaning &&
						! cleanExpiredOnly &&
						__(
							'すべての一時キャッシュを削除',
							'glatch-database-table-optimizer'
						) }
				</Button>

				{ ! cleanExpiredOnly && (
					<span style={ { color: '#d63638', marginLeft: '10px' } }>
						{ __(
							'注意: すべての一時キャッシュを削除すると、一部の機能が一時的に遅くなる可能性があります。',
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
				type="transients"
				confirming={ cleaning }
			/>

			<BackupPanel
				key={ backupKey }
				type="transients"
				onRestore={ fetchData }
			/>
		</div>
	);
};

export default TransientsPanel;

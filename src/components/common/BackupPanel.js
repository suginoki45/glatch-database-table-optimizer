/**
 * バックアップパネルコンポーネント
 *
 * @package
 */

import { useState, useEffect } from '@wordpress/element';
import { Button, Spinner } from '@wordpress/components';
import { __ } from '@wordpress/i18n';
import apiFetch from '@wordpress/api-fetch';

/**
 * BackupPanel コンポーネント
 *
 * @param {Object}   props           プロパティ
 * @param {string}   props.type      バックアップタイプ（'transients' | 'revisions'）
 * @param {Function} props.onRestore 復元後のコールバック
 */
const BackupPanel = ( { type, onRestore } ) => {
	const [ backups, setBackups ] = useState( [] );
	const [ loading, setLoading ] = useState( true );
	const [ restoring, setRestoring ] = useState( null );
	const [ deleting, setDeleting ] = useState( null );
	const [ error, setError ] = useState( null );
	const [ success, setSuccess ] = useState( null );

	useEffect( () => {
		fetchBackups();
		// eslint-disable-next-line react-hooks/exhaustive-deps
	}, [ type ] );

	/**
	 * バックアップ一覧を取得
	 */
	const fetchBackups = async () => {
		setLoading( true );
		setError( null );

		try {
			const response = await apiFetch( {
				path: `/gdto/v1/backups?type=${ type }`,
			} );
			setBackups( response.data?.backups || [] );
		} catch ( err ) {
			setError(
				err.message ||
					__(
						'バックアップの取得に失敗しました',
						'glatch-database-table-optimizer'
					)
			);
		} finally {
			setLoading( false );
		}
	};

	/**
	 * バックアップを復元
	 *
	 * @param {string} backupId バックアップID
	 */
	const handleRestore = async ( backupId ) => {
		if (
			// eslint-disable-next-line no-alert
			! window.confirm(
				__(
					'このバックアップを復元しますか？',
					'glatch-database-table-optimizer'
				)
			)
		) {
			return;
		}

		setRestoring( backupId );
		setError( null );
		setSuccess( null );

		try {
			const response = await apiFetch( {
				path: `/gdto/v1/${ type }/restore/${ backupId }`,
				method: 'POST',
			} );

			setSuccess(
				response.message ||
					__( '復元が完了しました', 'glatch-database-table-optimizer' )
			);

			if ( onRestore ) {
				onRestore();
			}
		} catch ( err ) {
			setError(
				err.message ||
					__( '復元に失敗しました', 'glatch-database-table-optimizer' )
			);
		} finally {
			setRestoring( null );
		}
	};

	/**
	 * バックアップを削除
	 *
	 * @param {string} backupId バックアップID
	 */
	const handleDelete = async ( backupId ) => {
		if (
			// eslint-disable-next-line no-alert
			! window.confirm(
				__(
					'このバックアップを削除しますか？',
					'glatch-database-table-optimizer'
				)
			)
		) {
			return;
		}

		setDeleting( backupId );
		setError( null );
		setSuccess( null );

		try {
			await apiFetch( {
				path: `/gdto/v1/backups/${ backupId }`,
				method: 'DELETE',
			} );

			setSuccess(
				__( 'バックアップを削除しました', 'glatch-database-table-optimizer' )
			);
			fetchBackups();
		} catch ( err ) {
			setError(
				err.message ||
					__( '削除に失敗しました', 'glatch-database-table-optimizer' )
			);
		} finally {
			setDeleting( null );
		}
	};

	/**
	 * 日時をフォーマット
	 *
	 * @param {string} dateString 日時文字列
	 * @return {string} フォーマットされた日時
	 */
	const formatDate = ( dateString ) => {
		const date = new Date( dateString );
		return date.toLocaleString( 'ja-JP', {
			year: 'numeric',
			month: '2-digit',
			day: '2-digit',
			hour: '2-digit',
			minute: '2-digit',
		} );
	};

	if ( loading ) {
		return (
			<div className="gdto-backup-panel__loading">
				<Spinner />
			</div>
		);
	}

	return (
		<div className="gdto-backup-panel">
			<h4>{ __( 'バックアップ履歴', 'glatch-database-table-optimizer' ) }</h4>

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

			{ backups.length === 0 ? (
				<p className="gdto-backup-panel__empty">
					{ __(
						'バックアップはありません。',
						'glatch-database-table-optimizer'
					) }
				</p>
			) : (
				<table className="gdto-backup-panel__table">
					<thead>
						<tr>
							<th>
								{ __( '日時', 'glatch-database-table-optimizer' ) }
							</th>
							<th>
								{ __( '件数', 'glatch-database-table-optimizer' ) }
							</th>
							<th>
								{ __( '操作', 'glatch-database-table-optimizer' ) }
							</th>
						</tr>
					</thead>
					<tbody>
						{ backups.map( ( backup ) => (
							<tr key={ backup.id }>
								<td>{ formatDate( backup.created_at ) }</td>
								<td>{ backup.count }</td>
								<td className="gdto-backup-panel__actions">
									<Button
										variant="secondary"
										size="small"
										onClick={ () =>
											handleRestore( backup.id )
										}
										disabled={
											restoring === backup.id ||
											deleting === backup.id
										}
										isBusy={ restoring === backup.id }
									>
										{ restoring === backup.id
											? __(
													'復元中…',
													'glatch-database-table-optimizer'
											  )
											: __(
													'復元',
													'glatch-database-table-optimizer'
											  ) }
									</Button>
									<Button
										variant="tertiary"
										size="small"
										onClick={ () =>
											handleDelete( backup.id )
										}
										disabled={
											restoring === backup.id ||
											deleting === backup.id
										}
										isBusy={ deleting === backup.id }
										isDestructive
									>
										{ deleting === backup.id
											? __(
													'削除中…',
													'glatch-database-table-optimizer'
											  )
											: __(
													'削除',
													'glatch-database-table-optimizer'
											  ) }
									</Button>
								</td>
							</tr>
						) ) }
					</tbody>
				</table>
			) }
		</div>
	);
};

export default BackupPanel;

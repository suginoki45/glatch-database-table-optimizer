/**
 * ログパネルコンポーネント
 *
 * @package
 */

import { useState, useEffect } from '@wordpress/element';
import { Button, Spinner, SelectControl } from '@wordpress/components';
import { __ } from '@wordpress/i18n';
import apiFetch from '@wordpress/api-fetch';

/**
 * LogsPanel コンポーネント
 */
const LogsPanel = () => {
	const [ logs, setLogs ] = useState( [] );
	const [ loading, setLoading ] = useState( true );
	const [ error, setError ] = useState( null );
	const [ filter, setFilter ] = useState( '' );
	const [ pagination, setPagination ] = useState( {
		total: 0,
		limit: 50,
		offset: 0,
	} );

	useEffect( () => {
		fetchLogs();
		// eslint-disable-next-line react-hooks/exhaustive-deps
	}, [ filter, pagination.offset ] );

	/**
	 * ログを取得
	 */
	const fetchLogs = async () => {
		setLoading( true );
		setError( null );

		try {
			const params = new URLSearchParams( {
				limit: pagination.limit,
				offset: pagination.offset,
			} );

			if ( filter ) {
				params.append( 'type', filter );
			}

			const response = await apiFetch( {
				path: `/gdto/v1/logs?${ params.toString() }`,
			} );

			setLogs( response.data.logs );
			setPagination( ( prev ) => ( {
				...prev,
				total: response.data.total,
			} ) );
		} catch ( err ) {
			setError(
				err.message ||
					__( 'ログの取得に失敗しました', 'glatch-database-table-optimizer' )
			);
		} finally {
			setLoading( false );
		}
	};

	/**
	 * 次のページへ
	 */
	const handleNextPage = () => {
		setPagination( ( prev ) => ( {
			...prev,
			offset: prev.offset + prev.limit,
		} ) );
	};

	/**
	 * 前のページへ
	 */
	const handlePrevPage = () => {
		setPagination( ( prev ) => ( {
			...prev,
			offset: Math.max( 0, prev.offset - prev.limit ),
		} ) );
	};

	/**
	 * フィルタ変更
	 *
	 * @param {string} value フィルタ値
	 */
	const handleFilterChange = ( value ) => {
		setFilter( value );
		setPagination( ( prev ) => ( {
			...prev,
			offset: 0,
		} ) );
	};

	/**
	 * クリーンアップタイプを表示用に変換
	 *
	 * @param {string} type クリーンアップタイプ
	 * @return {string} 表示用ラベル
	 */
	const getTypeLabel = ( type ) => {
		switch ( type ) {
			case 'transients':
				return __( '一時キャッシュ', 'glatch-database-table-optimizer' );
			case 'revisions':
				return __( 'リビジョン', 'glatch-database-table-optimizer' );
			default:
				return type;
		}
	};

	/**
	 * オプションを表示用に変換
	 *
	 * @param {Object} options オプションオブジェクト
	 * @return {string} フォーマットされたオプション文字列
	 */
	const formatOptions = ( options ) => {
		if ( ! options || Object.keys( options ).length === 0 ) {
			return '-';
		}

		const parts = [];

		if ( options.expired_only !== undefined ) {
			parts.push(
				options.expired_only
					? __( '期限切れのみ', 'glatch-database-table-optimizer' )
					: __( 'すべて', 'glatch-database-table-optimizer' )
			);
		}

		if ( options.keep_count !== undefined ) {
			parts.push(
				__( '保持: ', 'glatch-database-table-optimizer' ) +
					options.keep_count +
					__( '件', 'glatch-database-table-optimizer' )
			);
		}

		return parts.length > 0 ? parts.join( ', ' ) : '-';
	};

	const currentPage = Math.floor( pagination.offset / pagination.limit ) + 1;
	const totalPages = Math.ceil( pagination.total / pagination.limit );

	if ( loading && logs.length === 0 ) {
		return (
			<div className="gdto-loading">
				<Spinner />
				<span>{ __( '読み込み中…', 'glatch-database-table-optimizer' ) }</span>
			</div>
		);
	}

	return (
		<div className="gdto-panel">
			<div className="gdto-panel__header">
				<h2>{ __( '削除履歴', 'glatch-database-table-optimizer' ) }</h2>
				<div
					style={ {
						display: 'flex',
						gap: '10px',
						alignItems: 'center',
					} }
				>
					<SelectControl
						value={ filter }
						options={ [
							{
								label: __(
									'すべて',
									'glatch-database-table-optimizer'
								),
								value: '',
							},
							{
								label: __(
									'一時キャッシュ',
									'glatch-database-table-optimizer'
								),
								value: 'transients',
							},
							{
								label: __(
									'リビジョン',
									'glatch-database-table-optimizer'
								),
								value: 'revisions',
							},
						] }
						onChange={ handleFilterChange }
						__nextHasNoMarginBottom
					/>
					<Button
						variant="secondary"
						onClick={ fetchLogs }
						disabled={ loading }
					>
						{ __( '更新', 'glatch-database-table-optimizer' ) }
					</Button>
				</div>
			</div>

			{ error && (
				<div className="gdto-notice is-error">
					<p>{ error }</p>
				</div>
			) }

			{ logs.length === 0 ? (
				<div className="gdto-panel__empty">
					<p>
						{ __(
							'削除履歴はありません。',
							'glatch-database-table-optimizer'
						) }
					</p>
				</div>
			) : (
				<>
					<table className="gdto-panel__table">
						<thead>
							<tr>
								<th>
									{ __( '日時', 'glatch-database-table-optimizer' ) }
								</th>
								<th>
									{ __( '種類', 'glatch-database-table-optimizer' ) }
								</th>
								<th>
									{ __(
										'削除件数',
										'glatch-database-table-optimizer'
									) }
								</th>
								<th>
									{ __(
										'実行者',
										'glatch-database-table-optimizer'
									) }
								</th>
								<th>
									{ __(
										'オプション',
										'glatch-database-table-optimizer'
									) }
								</th>
							</tr>
						</thead>
						<tbody>
							{ logs.map( ( log ) => (
								<tr key={ log.id }>
									<td>{ log.created_at }</td>
									<td>
										{ getTypeLabel( log.cleanup_type ) }
									</td>
									<td>
										<strong>{ log.deleted_count }</strong>
										{ __(
											'件',
											'glatch-database-table-optimizer'
										) }
									</td>
									<td>
										{ log.user_name ||
											__(
												'不明',
												'glatch-database-table-optimizer'
											) }
									</td>
									<td>
										<code>
											{ formatOptions( log.options ) }
										</code>
									</td>
								</tr>
							) ) }
						</tbody>
					</table>

					{ totalPages > 1 && (
						<div className="gdto-panel__pagination">
							<Button
								variant="secondary"
								onClick={ handlePrevPage }
								disabled={ pagination.offset === 0 || loading }
							>
								{ __( '前へ', 'glatch-database-table-optimizer' ) }
							</Button>
							<span className="gdto-panel__pagination-info">
								{ currentPage } / { totalPages }{ ' ' }
								{ __( 'ページ', 'glatch-database-table-optimizer' ) }
								{ ' (' }
								{ __( '全', 'glatch-database-table-optimizer' ) }
								{ pagination.total }
								{ __( '件', 'glatch-database-table-optimizer' ) }
								{ ')' }
							</span>
							<Button
								variant="secondary"
								onClick={ handleNextPage }
								disabled={
									pagination.offset + pagination.limit >=
										pagination.total || loading
								}
							>
								{ __( '次へ', 'glatch-database-table-optimizer' ) }
							</Button>
						</div>
					) }
				</>
			) }
		</div>
	);
};

export default LogsPanel;

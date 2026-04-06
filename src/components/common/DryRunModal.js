/**
 * ドライラン結果表示モーダルコンポーネント
 *
 * @package
 */

import { Modal, Button, Spinner } from '@wordpress/components';
import { __ } from '@wordpress/i18n';

/**
 * DryRunModal コンポーネント
 *
 * @param {Object}   props            プロパティ
 * @param {boolean}  props.isOpen     モーダルが開いているか
 * @param {Function} props.onClose    閉じるコールバック
 * @param {Function} props.onConfirm  削除実行コールバック
 * @param {Object}   props.data       ドライラン結果データ
 * @param {boolean}  props.loading    読み込み中フラグ
 * @param {string}   props.type       タイプ（'transients' | 'revisions'）
 * @param {boolean}  props.confirming 削除実行中フラグ
 */
const DryRunModal = ( {
	isOpen,
	onClose,
	onConfirm,
	data,
	loading,
	type,
	confirming,
} ) => {
	if ( ! isOpen ) {
		return null;
	}

	const title =
		type === 'transients'
			? __( '一時キャッシュ削除プレビュー', 'glatch-database-table-optimizer' )
			: __( 'リビジョン削除プレビュー', 'glatch-database-table-optimizer' );

	return (
		<Modal
			title={ title }
			onRequestClose={ onClose }
			className="gdto-dry-run-modal"
			isDismissible={ ! confirming }
		>
			{ loading ? (
				<div className="gdto-dry-run-modal__loading">
					<Spinner />
					<span>
						{ __(
							'削除対象を分析中…',
							'glatch-database-table-optimizer'
						) }
					</span>
				</div>
			) : (
				<>
					<div className="gdto-dry-run-modal__summary">
						<div className="gdto-dry-run-modal__stat">
							<span className="label">
								{ __(
									'削除対象件数',
									'glatch-database-table-optimizer'
								) }
							</span>
							<span className="value">{ data?.count || 0 }</span>
						</div>
						<div className="gdto-dry-run-modal__stat">
							<span className="label">
								{ __(
									'推定解放サイズ',
									'glatch-database-table-optimizer'
								) }
							</span>
							<span className="value">
								{ data?.total_size || '0 B' }
							</span>
						</div>
						{ type === 'revisions' && (
							<div className="gdto-dry-run-modal__stat">
								<span className="label">
									{ __(
										'影響する投稿数',
										'glatch-database-table-optimizer'
									) }
								</span>
								<span className="value">
									{ data?.posts_affected || 0 }
								</span>
							</div>
						) }
					</div>

					{ data?.items && data.items.length > 0 && (
						<div className="gdto-dry-run-modal__items">
							<h4>
								{ __(
									'削除対象一覧',
									'glatch-database-table-optimizer'
								) }
								{ data.count > 50 && (
									<span className="gdto-dry-run-modal__items-note">
										{ __(
											'（上位50件を表示）',
											'glatch-database-table-optimizer'
										) }
									</span>
								) }
							</h4>
							<div className="gdto-dry-run-modal__table-wrapper">
								<table className="gdto-dry-run-modal__table">
									<thead>
										<tr>
											{ type === 'transients' ? (
												<>
													<th>
														{ __(
															'名前',
															'glatch-database-table-optimizer'
														) }
													</th>
													<th>
														{ __(
															'サイズ',
															'glatch-database-table-optimizer'
														) }
													</th>
													<th>
														{ __(
															'期限切れ日時',
															'glatch-database-table-optimizer'
														) }
													</th>
												</>
											) : (
												<>
													<th>
														{ __(
															'投稿タイトル',
															'glatch-database-table-optimizer'
														) }
													</th>
													<th>
														{ __(
															'サイズ',
															'glatch-database-table-optimizer'
														) }
													</th>
													<th>
														{ __(
															'更新日時',
															'glatch-database-table-optimizer'
														) }
													</th>
												</>
											) }
										</tr>
									</thead>
									<tbody>
										{ data.items.map( ( item, index ) => (
											<tr key={ index }>
												{ type === 'transients' ? (
													<>
														<td>
															<code>
																{ item.name }
															</code>
														</td>
														<td>{ item.size }</td>
														<td>
															{ item.expired_at ||
																'-' }
														</td>
													</>
												) : (
													<>
														<td>
															{
																item.parent_title
															}
														</td>
														<td>{ item.size }</td>
														<td>
															{ item.modified }
														</td>
													</>
												) }
											</tr>
										) ) }
									</tbody>
								</table>
							</div>
						</div>
					) }

					{ ( ! data?.items || data.items.length === 0 ) && (
						<div className="gdto-dry-run-modal__empty">
							<p>
								{ __(
									'削除対象がありません。',
									'glatch-database-table-optimizer'
								) }
							</p>
						</div>
					) }

					<div className="gdto-dry-run-modal__actions">
						<Button
							variant="secondary"
							onClick={ onClose }
							disabled={ confirming }
						>
							{ __( 'キャンセル', 'glatch-database-table-optimizer' ) }
						</Button>
						<Button
							variant="primary"
							onClick={ onConfirm }
							disabled={ confirming || ! data?.count }
							isBusy={ confirming }
							isDestructive
						>
							{ confirming
								? __( '削除中…', 'glatch-database-table-optimizer' )
								: __(
										'削除を実行',
										'glatch-database-table-optimizer'
								  ) }
						</Button>
					</div>
				</>
			) }
		</Modal>
	);
};

export default DryRunModal;

/**
 * メインアプリケーションコンポーネント
 *
 * @package
 */

import { TabPanel, Card, CardBody } from '@wordpress/components';
import { __ } from '@wordpress/i18n';

import Dashboard from './components/dashboard/Dashboard';
import TransientsPanel from './components/transients/TransientsPanel';
import RevisionsPanel from './components/revisions/RevisionsPanel';
import LogsPanel from './components/logs/LogsPanel';

/**
 * App コンポーネント
 */
const App = () => {
	const tabs = [
		{
			name: 'dashboard',
			title: __( 'ダッシュボード', 'glatch-database-table-optimizer' ),
			className: 'gdto-tab-dashboard',
		},
		{
			name: 'transients',
			title: __( '一時キャッシュ', 'glatch-database-table-optimizer' ),
			className: 'gdto-tab-transients',
		},
		{
			name: 'revisions',
			title: __( 'リビジョン', 'glatch-database-table-optimizer' ),
			className: 'gdto-tab-revisions',
		},
		{
			name: 'logs',
			title: __( '履歴', 'glatch-database-table-optimizer' ),
			className: 'gdto-tab-logs',
		},
	];

	/**
	 * タブコンテンツをレンダリング
	 *
	 * @param {Object} tab タブオブジェクト
	 * @return {JSX.Element} タブコンテンツ
	 */
	const renderTabContent = ( tab ) => {
		switch ( tab.name ) {
			case 'dashboard':
				return <Dashboard />;
			case 'transients':
				return <TransientsPanel />;
			case 'revisions':
				return <RevisionsPanel />;
			case 'logs':
				return <LogsPanel />;
			default:
				return null;
		}
	};

	return (
		<div className="gdto-app">
			<div className="gdto-header">
				<h1>
					{ __(
						'Glatch Database Table Optimizer',
						'glatch-database-table-optimizer'
					) }
				</h1>
				<p className="gdto-description">
					{ __(
						'WordPressデータベースの不要データを安全に削除し、パフォーマンスを改善します。',
						'glatch-database-table-optimizer'
					) }
				</p>
			</div>

			<Card>
				<CardBody>
					<TabPanel
						className="gdto-tab-panel"
						activeClass="is-active"
						tabs={ tabs }
					>
						{ ( tab ) => (
							<div className="gdto-tab-content">
								{ renderTabContent( tab ) }
							</div>
						) }
					</TabPanel>
				</CardBody>
			</Card>
		</div>
	);
};

export default App;

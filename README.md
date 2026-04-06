# Glatch Database Table Optimizer

WordPress Glatch Database Table Optimizer - 不要データを安全に削除しパフォーマンスを改善するプラグイン

## 概要

このプラグインは、WordPressデータベースに蓄積された不要なデータ（期限切れTransient、古いリビジョン）を安全に削除し、データベースのパフォーマンスを改善します。

### 主な機能

- **Transient管理**: 期限切れまたは全てのTransientを分析・削除
- **リビジョン管理**: 古いリビジョンを保持数を指定して削除
- **ドライラン**: 削除前にプレビューで影響範囲を確認
- **自動バックアップ**: 削除前にデータをバックアップし、復元可能
- **監査ログ**: 全ての削除操作を記録

## 動作要件

- PHP 7.4以上
- WordPress 5.8以上
- Node.js 16以上（開発時）
- Composer（開発時）

## インストール

### プラグインとして使用

1. プラグインフォルダに配置
2. WordPress管理画面でプラグインを有効化
3. 「ツール」→「データベース最適化」から使用

### 開発環境のセットアップ

```bash
# リポジトリをクローン
git clone <repository-url>
cd wordpress-glatch-database-table-optimizer

# PHP依存関係をインストール
composer install

# JavaScript依存関係をインストール
npm install

# アセットをビルド
npm run build
```

### 開発サーバー

```bash
# WordPress開発環境を起動
npm run env:start

# 開発モードでビルド（ファイル監視）
npm run start
```

## プロジェクト構造

### PHP（バックエンド）

```
includes/
├── Admin/              # 管理画面関連クラス
├── Analyzers/          # データベース分析クラス
├── API/                # REST APIエンドポイント
├── Cleaners/           # 削除ロジック
│   ├── Transients_Cleaner
│   └── Revisions_Cleaner
├── Safety/             # バックアップ・ログ機能
│   ├── Backup_Manager
│   ├── Transients_Backup
│   ├── Revisions_Backup
│   └── Cleanup_Logger
└── class-plugin.php    # メインプラグインクラス
```

### JavaScript（フロントエンド）

```
src/
├── components/
│   ├── common/         # 共通コンポーネント
│   ├── dashboard/      # ダッシュボードビュー
│   ├── transients/     # Transient管理
│   ├── revisions/      # リビジョン管理
│   └── logs/           # 操作ログ
├── hooks/              # カスタムReactフック
└── index.js            # エントリーポイント
```

## テスト

### PHPテスト（PHPUnit）

```bash
# 全テストを実行
composer test

# ユニットテストのみ
./vendor/bin/phpunit --testsuite Unit

# 統合テストのみ
./vendor/bin/phpunit --testsuite Integration

# カバレッジレポート付き
./vendor/bin/phpunit --coverage-html tests/coverage/html
```

### コード品質チェック

```bash
# PHPコーディング規約チェック
composer phpcs

# 自動修正
composer phpcbf

# JavaScriptリント
npm run lint:js

# CSSリント
npm run lint:css
```

## REST API

### 認証

全てのエンドポイントは `manage_options` 権限（管理者）が必要です。

### 名前空間

`dto/v1`

### Transients（一時データ）エンドポイント

| メソッド | パス | 説明 |
|----------|------|------|
| GET | `/wp-json/dto/v1/transients/analyze` | Transientを分析 |
| POST | `/wp-json/dto/v1/transients/clean` | Transientを削除 |
| POST | `/wp-json/dto/v1/transients/dry-run` | 削除シミュレーション |
| POST | `/wp-json/dto/v1/transients/backup` | バックアップ作成 |
| POST | `/wp-json/dto/v1/transients/restore/{id}` | バックアップから復元 |

**パラメータ**:
- `expired_only` (boolean, デフォルト: true): 期限切れのみ対象とするか

### Revisions（リビジョン）エンドポイント

| メソッド | パス | 説明 |
|----------|------|------|
| GET | `/wp-json/dto/v1/revisions/analyze` | リビジョンを分析 |
| POST | `/wp-json/dto/v1/revisions/clean` | リビジョンを削除 |
| POST | `/wp-json/dto/v1/revisions/dry-run` | 削除シミュレーション |
| POST | `/wp-json/dto/v1/revisions/backup` | バックアップ作成 |
| POST | `/wp-json/dto/v1/revisions/restore/{id}` | バックアップから復元 |

**パラメータ**:
- `keep_count` (integer, デフォルト: 5, 範囲: 0-100): 各投稿で保持するリビジョン数

### Backups（バックアップ）エンドポイント

| メソッド | パス | 説明 |
|----------|------|------|
| GET | `/wp-json/dto/v1/backups` | バックアップ一覧取得 |
| DELETE | `/wp-json/dto/v1/backups/{id}` | バックアップ削除 |

**パラメータ**:
- `type` (string, オプション): 'transients' または 'revisions' でフィルター

### Logs（ログ）エンドポイント

| メソッド | パス | 説明 |
|----------|------|------|
| GET | `/wp-json/dto/v1/logs` | クリーンアップログ取得 |

**パラメータ**:
- `type` (string): '' | 'transients' | 'revisions'
- `limit` (integer, デフォルト: 50, 範囲: 1-100)
- `offset` (integer, デフォルト: 0)

### レスポンス形式

**成功時**:
```json
{
  "success": true,
  "data": { ... },
  "message": "操作完了メッセージ"
}
```

**エラー時**:
```json
{
  "code": "error_code",
  "message": "エラーメッセージ",
  "data": { "status": 400 }
}
```

### 使用例（cURL）

```bash
# Transient分析
curl -X GET "https://example.com/wp-json/dto/v1/transients/analyze" \
  -H "X-WP-Nonce: YOUR_NONCE"

# Transient削除（ドライラン）
curl -X POST "https://example.com/wp-json/dto/v1/transients/dry-run" \
  -H "Content-Type: application/json" \
  -H "X-WP-Nonce: YOUR_NONCE" \
  -d '{"expired_only": true}'

# リビジョン削除
curl -X POST "https://example.com/wp-json/dto/v1/revisions/clean" \
  -H "Content-Type: application/json" \
  -H "X-WP-Nonce: YOUR_NONCE" \
  -d '{"keep_count": 5}'
```

## 主要クラスの使用例

### Transients_Cleaner

```php
use GlatchDatabaseTableOptimizer\Cleaners\Transients_Cleaner;

$cleaner = new Transients_Cleaner();

// 影響を受けるレコード数を取得
$count = $cleaner->count_affected(['expired_only' => true]);

// ドライラン（プレビュー）
$preview = $cleaner->dry_run(['expired_only' => true]);

// 実際に削除
$result = $cleaner->clean(['expired_only' => true]);
```

### Backup_Manager

```php
use GlatchDatabaseTableOptimizer\Safety\Backup_Manager;

$manager = new Backup_Manager();

// バックアップを保存
$backup_data = $manager->create_backup_data('transients', 10, $data, $options);
$manager->save($backup_data);

// バックアップを取得
$backup = $manager->get($backup_id);

// タイプ別に取得
$transient_backups = $manager->get_by_type('transients');

// バックアップを削除
$manager->delete($backup_id);
```

### Transients_Backup / Revisions_Backup

```php
use GlatchDatabaseTableOptimizer\Safety\Transients_Backup;
use GlatchDatabaseTableOptimizer\Safety\Revisions_Backup;

// Transientバックアップ
$backup = new Transients_Backup();
$result = $backup->create(['expired_only' => true]);
// $result['success'], $result['backup_id'], $result['count']

$restore_result = $backup->restore($result['backup_id']);
// $restore_result['success'], $restore_result['restored_count']

// Revisionバックアップ
$backup = new Revisions_Backup();
$result = $backup->create(['keep_count' => 5]);
$restore_result = $backup->restore($result['backup_id']);
```

### Revisions_Cleaner

```php
use GlatchDatabaseTableOptimizer\Cleaners\Revisions_Cleaner;

$cleaner = new Revisions_Cleaner();

// 削除対象をカウント（各投稿で5件保持）
$count = $cleaner->count_affected(['keep_count' => 5]);

// ドライラン
$preview = $cleaner->dry_run(['keep_count' => 5]);
// $preview['count'], $preview['items'], $preview['total_size'], $preview['posts_affected']

// 実行
$result = $cleaner->clean(['keep_count' => 5]);
// $result['deleted_count'], $result['keep_count']
```

### Cleanup_Logger

```php
use GlatchDatabaseTableOptimizer\Safety\Cleanup_Logger;

$logger = new Cleanup_Logger();

// ログ記録
$log_id = $logger->log('transients', 10, ['expired_only' => true]);

// ログ取得
$logs = $logger->get_logs(50, 0, 'transients');
$count = $logger->get_count('transients');
```

## 開発

ソースコードはGitHubで公開・管理しています。

https://github.com/suginoki45/glatch-database-table-optimizer

## ライセンス

GPL v2 or later

## 作者

Glatch

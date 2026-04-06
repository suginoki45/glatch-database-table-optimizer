# WordPress プラグイン公式リリースプラン

## プロジェクト概要
- **プラグイン名**: Glatch Database Table Optimizer
- **バージョン**: 1.0.0
- **現在の完成度**: 約85-90%

---

## Phase 1: 必須項目の対応（WordPress.org 提出要件）

### 1.1 LICENSE ファイルの作成
- [x] プロジェクトルートに `LICENSE` ファイルを作成
- [x] GPL v2 のフルテキストを記載
- **ファイル**: `/LICENSE`

### 1.2 翻訳ファイルの生成
- [x] `.pot` ファイル（翻訳テンプレート）の生成
  ```bash
  wp i18n make-pot . languages/glatch-database-table-optimizer.pot --domain=glatch-database-table-optimizer
  ```
- [x] 日本語翻訳ファイル `.po` の作成
  - Poedit または手動で `languages/glatch-database-table-optimizer-ja.po` を作成
- [x] `.mo` ファイル（コンパイル済み翻訳）の生成
  ```bash
  wp i18n make-mo languages/
  ```
- **ディレクトリ**: `/languages/`

### 1.3 スクリーンショットの作成
- [x] WordPress.org 用のスクリーンショットを作成します。

#### 作成手順:
1. WordPress 開発環境を起動
   ```bash
   npm run wp-env start
   ```
2. ブラウザで `http://localhost:8888/wp-admin` にアクセス
3. プラグインを有効化
4. 以下の画面をキャプチャ:

| ファイル名 | 内容 | サイズ |
|-----------|------|--------|
| `assets/screenshot-1.png` | ダッシュボード全体画面 | 1200x900px 推奨 |
| `assets/screenshot-2.png` | Transients パネル（分析結果表示） | 1200x900px 推奨 |
| `assets/screenshot-3.png` | Revisions パネル（クリーンアップ画面） | 1200x900px 推奨 |
| `assets/screenshot-4.png` | バックアップ・リストア機能 | 1200x900px 推奨 |
| `assets/screenshot-5.png` | ログ画面 | 1200x900px 推奨 |

#### 画像最適化:
```bash
# ImageOptim や TinyPNG で圧縮
# 各ファイルは 500KB 以下を推奨
```

---

## Phase 2: コード品質の確認

### 2.1 WordPress Coding Standards チェック
```bash
# コーディング規約チェック
composer phpcs

# 自動修正
composer phpcbf
```
- [x] 違反がある場合は修正

### 2.2 JavaScript/CSS リント
```bash
npm run lint:js
npm run lint:css
npm run format  # 自動フォーマット
```
- [x] エラーがあれば修正

### 2.3 セキュリティ確認チェックリスト
- [x] CSRF 対策: すべての POST リクエストで nonce チェック
- [x] 権限チェック: `current_user_can('manage_options')` の確認
- [x] SQL インジェクション: `$wpdb->prepare()` の使用確認
- [x] XSS 対策: `esc_html()`, `esc_attr()`, `wp_kses()` の使用確認

---

## Phase 3: テストの実行

### 3.1 PHPUnit テスト基盤

#### テスト環境ファイル
| ファイル | 説明 |
|---------|------|
| `phpunit.xml` | PHPUnit設定 |
| `tests/php/bootstrap.php` | ブートストラップ |
| `tests/php/Mocks/wp-functions.php` | WordPress関数モック |
| `tests/php/Mocks/class-wpdb-mock.php` | wpdbモッククラス |

#### テスト実行コマンド
```bash
# 全テスト実行
composer test

# ユニットテストのみ
composer test:unit

# 統合テストのみ
composer test:integration

# カバレッジレポート
./vendor/bin/phpunit --coverage-html tests/coverage/html
```
- [x] 全テストが通過することを確認（76 tests, 156 assertions - OK）

### 3.2 ユニットテスト対象クラス

| クラス | ファイル | テストファイル |
|--------|----------|----------------|
| Backup_Manager | `includes/Safety/class-backup-manager.php` | `tests/php/Unit/Safety/BackupManagerTest.php` |
| Transients_Cleaner | `includes/Cleaners/class-transients-cleaner.php` | `tests/php/Unit/Cleaners/TransientsCleanerTest.php` |
| Revisions_Cleaner | `includes/Cleaners/class-revisions-cleaner.php` | `tests/php/Unit/Cleaners/RevisionsCleanerTest.php` |
| Cleanup_Logger | `includes/Safety/class-cleanup-logger.php` | `tests/php/Unit/Safety/CleanupLoggerTest.php` |
| Transients_Backup | `includes/Safety/class-transients-backup.php` | `tests/php/Unit/Safety/TransientsBackupTest.php` |
| Revisions_Backup | `includes/Safety/class-revisions-backup.php` | `tests/php/Unit/Safety/RevisionsBackupTest.php` |

#### 各クラスでテストするメソッド
- `Backup_Manager`: save(), get(), delete(), get_all(), create_backup_data()
- `Transients_Cleaner`: clean(), count_affected(), dry_run()
- `Revisions_Cleaner`: clean(), count_affected(), dry_run()
- `Cleanup_Logger`: log(), get_logs(), get_count()
- `*_Backup`: create(), restore()

### 3.3 統合テスト

**ファイル**: `tests/php/Integration/BackupRestoreWorkflowTest.php`

**テストシナリオ**:
- Transientバックアップ作成→復元
- Revisionバックアップ作成→復元
- 複数タイプのバックアップ管理

### 3.4 手動テスト環境
```bash
# WordPress 環境を起動
npm run wp-env start

# 停止
npm run wp-env stop
```

### 3.5 互換性テスト
| 環境 | テスト内容 |
|------|-----------|
| WordPress 5.8 + PHP 7.4 | 最小要件での動作確認 |
| WordPress 6.4 + PHP 8.0 | 最新環境での動作確認 |
| WordPress 6.4 + PHP 8.2 | 最新PHP での動作確認 |

### 3.6 機能テストチェックリスト
- [ ] Transients 分析が正しく動作
- [ ] Transients クリーンアップが正しく動作
- [ ] Revisions 分析が正しく動作
- [ ] Revisions クリーンアップが正しく動作
- [ ] バックアップ作成が正しく動作
- [ ] リストア機能が正しく動作
- [ ] ログ記録・表示が正しく動作
- [ ] ドライラン機能が正しく動作

---

## Phase 4: ビルドとパッケージング

### 4.1 プロダクションビルド
```bash
# フロントエンドのビルド
npm run build

# ビルド成果物の確認
ls -la build/
```

### 4.2 .distignore ファイルの作成
配布時に除外するファイルを定義:

**ファイル**: `/.distignore`
```
# Development files
node_modules/
src/
tests/
.git/
.github/

# Config files
.wp-env.json
phpunit.xml
composer.json
composer.lock
package.json
package-lock.json
.eslintrc*
.stylelintrc*

# Other
*.log
*.cache
.DS_Store
```

### 4.3 ZIP パッケージ作成
```bash
# リリース用ディレクトリを作成
mkdir -p dist/glatch-database-table-optimizer

# 必要なファイルのみコピー
rsync -av --exclude-from='.distignore' . dist/glatch-database-table-optimizer/

# ZIP 作成
cd dist && zip -r glatch-database-table-optimizer-1.0.0.zip glatch-database-table-optimizer
```

---

## Phase 5: WordPress.org 提出準備

### 5.1 readme.txt の最終確認
- [x] プラグイン説明が適切
- [x] FAQ セクションが充実
- [x] Changelog が最新
- [x] 「Tested up to」が最新 WordPress バージョン（6.9に更新済み）

### 5.2 バージョン番号の整合性確認
以下のファイルでバージョンが一致していることを確認:
- `glatch-database-table-optimizer.php` の `Version:` ヘッダー
- `readme.txt` の `Stable tag:`
- `package.json` の `version`

### 5.3 WordPress.org アカウント準備

#### アカウント作成（未登録の場合）
1. https://login.wordpress.org/register にアクセス
2. ユーザー名、メールアドレスを入力
3. 確認メールのリンクをクリック
4. パスワードを設定

#### プラグイン開発者ガイドラインの確認
- https://developer.wordpress.org/plugins/wordpress-org/detailed-plugin-guidelines/
- 特に以下を確認:
  - 不正なリンクやトラッキングの禁止
  - GPL 互換ライセンスの使用
  - ユーザーデータの適切な取り扱い

---

## Phase 6: 提出と審査

### 6.1 プラグイン提出手順

1. **WordPress.org にログイン**
   - https://login.wordpress.org

2. **プラグイン提出ページにアクセス**
   - https://wordpress.org/plugins/developers/add/

3. **フォーム入力**
   - **Plugin Name**: Glatch Database Table Optimizer
   - **Plugin URL** (任意): GitHub リポジトリ URL
   - **Plugin Description**: 簡潔な説明（readme.txt の Description をベース）

4. **ZIP ファイルのアップロード**
   - 作成した `glatch-database-table-optimizer-1.0.0.zip` をアップロード

5. **利用規約に同意**
   - チェックボックスにチェック

6. **送信**
   - 「Submit Plugin」ボタンをクリック

### 6.2 審査プロセス

#### 審査期間
- 通常: 1-7 営業日
- 混雑時: 2-3 週間

#### 審査状況の確認
- 登録メールアドレスに通知が届く
- https://wordpress.org/plugins/developers/ で状況確認

#### よくある審査指摘事項と対応
| 指摘事項 | 対応方法 |
|---------|---------|
| Sanitization/Escaping の不足 | 入力値のサニタイズ、出力のエスケープを追加 |
| 外部リソースの読み込み | ローカルファイルから読み込むよう変更 |
| 過度な管理者権限要求 | 必要最小限の権限に修正 |
| GPL 非互換コード | ライセンス互換のコードに置き換え |

### 6.3 審査通過後の SVN セットアップ

#### SVN リポジトリの取得
審査通過後、以下のような SVN URL がメールで届きます:
```
https://plugins.svn.wordpress.org/glatch-database-table-optimizer/
```

#### SVN クライアントのインストール（macOS）
```bash
# Homebrew でインストール
brew install subversion
```

#### リポジトリのチェックアウト
```bash
# 作業ディレクトリに移動
cd ~/wordpress-plugins/

# SVN リポジトリをチェックアウト
svn checkout https://plugins.svn.wordpress.org/glatch-database-table-optimizer/
cd glatch-database-table-optimizer/
```

#### ディレクトリ構造
```
glatch-database-table-optimizer/
├── trunk/          # 開発版（メインコード）
├── tags/           # リリースバージョン
│   └── 1.0.0/
└── assets/         # WordPress.org 表示用アセット
    ├── banner-772x250.png    # プラグインバナー
    ├── banner-1544x500.png   # Retina バナー（任意）
    ├── icon-128x128.png      # プラグインアイコン
    ├── icon-256x256.png      # Retina アイコン
    └── screenshot-1.png      # スクリーンショット
```

#### 初回コミット手順
```bash
# 1. trunk にプラグインファイルをコピー
cp -r /path/to/glatch-database-table-optimizer/* trunk/

# 2. assets にスクリーンショット・バナーをコピー
cp /path/to/assets/* assets/

# 3. 新規ファイルを追加
svn add trunk/* --force
svn add assets/* --force

# 4. 不要なファイルを除外（.svn は自動除外）
svn delete trunk/node_modules --keep-local 2>/dev/null || true
svn delete trunk/vendor --keep-local 2>/dev/null || true

# 5. 変更を確認
svn status

# 6. コミット
svn commit -m "Initial release version 1.0.0"
```

#### タグの作成（リリース）
```bash
# trunk から tags/1.0.0 にコピー
svn cp trunk tags/1.0.0

# コミット
svn commit -m "Tagging version 1.0.0"
```

---

## Phase 7: リリース後の作業

### 7.1 プラグインページの確認
- https://wordpress.org/plugins/glatch-database-table-optimizer/
- 以下を確認:
  - 説明が正しく表示されている
  - スクリーンショットが表示されている
  - インストール数が増加している

### 7.2 サポート対応
- サポートフォーラム: https://wordpress.org/support/plugin/glatch-database-table-optimizer/
- 定期的にチェックし、質問に回答

### 7.3 更新リリース手順
```bash
# 1. ローカルで変更を加える
# 2. バージョン番号を更新（plugin file, readme.txt, package.json）
# 3. trunk を更新
svn update
cp -r /path/to/updated-files/* trunk/
svn commit -m "Update to version X.X.X"

# 4. 新しいタグを作成
svn cp trunk tags/X.X.X
svn commit -m "Tagging version X.X.X"
```

---

## 現在の状況サマリー

### ✅ 完了済み
- メインプラグインファイル（正しいヘッダー付き）
- readme.txt（WordPress.org フォーマット）
- uninstall.php（適切なクリーンアップ処理）
- テストスイート（70+ テストケース）
- REST API 実装
- React ベースの管理画面
- PSR-4 オートローディング

### ✅ 追加完了
1. **LICENSE ファイル** - ルートディレクトリに作成済み
2. **翻訳ファイル** - .pot/.po/.mo ファイル生成済み
3. **スクリーンショット** - 5枚のスクリーンショット作成済み

### ⚠️ 推奨
- `.distignore` ファイル
- プラグインバナー画像（772x250px）
- プラグインアイコン（128x128px）

---

## 対象ファイル一覧

### 新規作成
| ファイル | 説明 |
|---------|------|
| `/LICENSE` | GPL v2 ライセンス全文 |
| `/languages/glatch-database-table-optimizer.pot` | 翻訳テンプレート |
| `/languages/glatch-database-table-optimizer-ja.po` | 日本語翻訳 |
| `/languages/glatch-database-table-optimizer-ja.mo` | コンパイル済み翻訳 |
| `/assets/screenshot-1.png` | ダッシュボード画面 |
| `/assets/screenshot-2.png` | Transients パネル |
| `/assets/screenshot-3.png` | Revisions パネル |
| `/assets/screenshot-4.png` | バックアップ機能 |
| `/assets/screenshot-5.png` | ログ画面 |
| `/.distignore` | 配布除外ファイル定義 |

### 確認・更新
| ファイル | 確認内容 |
|---------|---------|
| `/readme.txt` | Tested up to バージョン、Changelog |
| `/glatch-database-table-optimizer.php` | バージョン番号 |

---

## 検証方法

### 1. ローカル環境でのテスト
```bash
# ビルド
npm run build

# PHP テスト
composer test

# コード品質チェック
npm run lint:js
npm run lint:css
composer phpcs
```

### 2. WordPress 環境でのテスト
```bash
# 環境起動
npm run wp-env start

# ブラウザで http://localhost:8888 にアクセス
# プラグインを有効化して各機能をテスト
```

### 3. Plugin Check プラグインでの検証
1. https://wordpress.org/plugins/plugin-check/ をインストール
2. ツール → Plugin Check でプラグインを選択
3. 「Run Checks」を実行
4. 警告・エラーがあれば修正

---

## 参考リンク

- [Plugin Developer Handbook](https://developer.wordpress.org/plugins/)
- [Plugin Guidelines](https://developer.wordpress.org/plugins/wordpress-org/detailed-plugin-guidelines/)
- [Plugin Assets](https://developer.wordpress.org/plugins/wordpress-org/plugin-assets/)
- [Using Subversion](https://developer.wordpress.org/plugins/wordpress-org/how-to-use-subversion/)
- [Plugin Check](https://wordpress.org/plugins/plugin-check/)

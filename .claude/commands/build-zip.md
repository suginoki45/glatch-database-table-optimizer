# WordPress プラグイン ZIP ビルド

プラグインの配布用ZIPファイルを `dist/` ディレクトリに作成します。

## 手順

1. `glatch-database-table-optimizer.php` からバージョン番号を取得
2. `dist/` ディレクトリに `glatch-database-table-optimizer-{version}.zip` を作成
3. 以下のファイル/フォルダのみを含める:
   - `glatch-database-table-optimizer.php`
   - `uninstall.php`
   - `readme.txt`
   - `LICENSE`
   - `includes/`
   - `admin/`
   - `build/`
   - `languages/`

## 実行コマンド

```bash
# バージョン取得
VERSION=$(grep "Version:" glatch-database-table-optimizer.php | head -1 | sed "s/.*Version: *//;s/ *$//")

# 一時ディレクトリで作成
TEMP_DIR=$(mktemp -d)
PLUGIN_DIR="$TEMP_DIR/glatch-database-table-optimizer"
mkdir -p "$PLUGIN_DIR"

# ファイルコピー
cp glatch-database-table-optimizer.php "$PLUGIN_DIR/"
cp uninstall.php "$PLUGIN_DIR/"
cp readme.txt "$PLUGIN_DIR/"
cp LICENSE "$PLUGIN_DIR/"
cp -r includes "$PLUGIN_DIR/"
cp -r admin "$PLUGIN_DIR/"
cp -r build "$PLUGIN_DIR/"
cp -r languages "$PLUGIN_DIR/"

# ZIP作成
cd "$TEMP_DIR"
zip -r "glatch-database-table-optimizer-${VERSION}.zip" glatch-database-table-optimizer

# distへ移動
mkdir -p dist
mv "glatch-database-table-optimizer-${VERSION}.zip" dist/

# クリーンアップ
rm -rf "$TEMP_DIR"
```

ZIPファイルを作成し、完了後にファイルパスとサイズを報告してください。

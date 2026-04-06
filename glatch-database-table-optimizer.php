<?php
/**
 * Plugin Name: Glatch Database Table Optimizer
 * Plugin URI: https://wordpress.org/plugins/glatch-database-table-optimizer/
 * Description: Safely delete unnecessary data from your WordPress database to improve performance.
 * Version: 1.0.0
 * Requires at least: 6.2
 * Requires PHP: 7.4
 * Author: Glatch
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: glatch-database-table-optimizer
 * Domain Path: /languages
 *
 * @package GlatchDatabaseTableOptimizer
 */

namespace GlatchDatabaseTableOptimizer;

// 直接アクセス禁止
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// プラグイン定数
define( 'GLATCH_DATABASE_TABLE_OPTIMIZER_VERSION', '1.0.0' );
define( 'GLATCH_DATABASE_TABLE_OPTIMIZER_PLUGIN_FILE', __FILE__ );
define( 'GLATCH_DATABASE_TABLE_OPTIMIZER_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'GLATCH_DATABASE_TABLE_OPTIMIZER_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'GLATCH_DATABASE_TABLE_OPTIMIZER_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );

// 後方互換性のための短い定数名（非推奨）
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound
if ( ! defined( 'GDTO_VERSION' ) ) {
	define( 'GDTO_VERSION', GLATCH_DATABASE_TABLE_OPTIMIZER_VERSION );
}
if ( ! defined( 'GDTO_PLUGIN_FILE' ) ) {
	define( 'GDTO_PLUGIN_FILE', GLATCH_DATABASE_TABLE_OPTIMIZER_PLUGIN_FILE );
}
if ( ! defined( 'GDTO_PLUGIN_DIR' ) ) {
	define( 'GDTO_PLUGIN_DIR', GLATCH_DATABASE_TABLE_OPTIMIZER_PLUGIN_DIR );
}
if ( ! defined( 'GDTO_PLUGIN_URL' ) ) {
	define( 'GDTO_PLUGIN_URL', GLATCH_DATABASE_TABLE_OPTIMIZER_PLUGIN_URL );
}
if ( ! defined( 'GDTO_PLUGIN_BASENAME' ) ) {
	define( 'GDTO_PLUGIN_BASENAME', GLATCH_DATABASE_TABLE_OPTIMIZER_PLUGIN_BASENAME );
}
// phpcs:enable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound

// オートローダーの読み込み
require_once GLATCH_DATABASE_TABLE_OPTIMIZER_PLUGIN_DIR . 'includes/class-autoloader.php';

// オートローダー登録
Autoloader::register();

/**
 * プラグイン有効化時の処理
 */
function activate() {
	Activator::activate();
}

/**
 * プラグイン無効化時の処理
 */
function deactivate() {
	Deactivator::deactivate();
}

register_activation_hook( __FILE__, __NAMESPACE__ . '\activate' );
register_deactivation_hook( __FILE__, __NAMESPACE__ . '\deactivate' );

/**
 * プラグインの初期化
 */
function init() {
	$plugin = Plugin::get_instance();
	$plugin->init();
}

add_action( 'plugins_loaded', __NAMESPACE__ . '\init' );

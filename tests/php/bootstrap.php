<?php
/**
 * PHPUnit Bootstrap File
 *
 * @package GlatchDatabaseTableOptimizer\Tests
 */

// Define constants needed by the plugin.
define( 'ABSPATH', '/tmp/wordpress/' );
define( 'GDTO_PLUGIN_DIR', dirname( dirname( __DIR__ ) ) . '/' );
define( 'GDTO_PLUGIN_FILE', GDTO_PLUGIN_DIR . 'glatch-database-table-optimizer.php' );
define( 'GDTO_VERSION', '1.0.0' );
define( 'HOUR_IN_SECONDS', 3600 );
define( 'DAY_IN_SECONDS', 86400 );

// Load WordPress function mocks.
require_once __DIR__ . '/Mocks/wp-functions.php';

// Load wpdb mock class.
require_once __DIR__ . '/Mocks/class-wpdb-mock.php';

// Load Composer autoloader.
require_once GDTO_PLUGIN_DIR . 'vendor/autoload.php';

// Register plugin autoloader manually for tests.
spl_autoload_register(
	function ( $class ) {
		$prefix = 'GlatchDatabaseTableOptimizer\\';
		$len    = strlen( $prefix );

		if ( strncmp( $prefix, $class, $len ) !== 0 ) {
			return;
		}

		$relative_class = substr( $class, $len );
		$path           = str_replace( '\\', '/', $relative_class );
		$parts          = explode( '/', $path );
		$class_name     = array_pop( $parts );

		// Convert class name to file name.
		$kebab_name = strtolower( preg_replace( '/([a-z])([A-Z])/', '$1-$2', $class_name ) );
		$kebab_name = str_replace( '_', '-', $kebab_name );

		// Handle interfaces.
		if ( strpos( $class_name, 'Interface' ) !== false ) {
			$interface_name   = str_replace( array( '_Interface', 'Interface' ), '', $class_name );
			$kebab_interface  = strtolower( preg_replace( '/([a-z])([A-Z])/', '$1-$2', $interface_name ) );
			$kebab_interface  = str_replace( '_', '-', $kebab_interface );
			$kebab_interface  = trim( $kebab_interface, '-' );
			$file_name        = 'interface-' . $kebab_interface . '.php';
		} else {
			$file_name = 'class-' . $kebab_name . '.php';
		}

		$file = GDTO_PLUGIN_DIR . 'includes/';
		if ( ! empty( $parts ) ) {
			$file .= implode( '/', $parts ) . '/';
		}
		$file .= $file_name;

		if ( file_exists( $file ) ) {
			require_once $file;
		}
	}
);

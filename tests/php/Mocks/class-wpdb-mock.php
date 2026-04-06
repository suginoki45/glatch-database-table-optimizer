<?php
/**
 * Mock wpdb class for unit testing
 *
 * @package GlatchDatabaseTableOptimizer\Tests
 */

/**
 * WpdbMock class
 */
class WpdbMock {

	/**
	 * Table prefix
	 *
	 * @var string
	 */
	public $prefix = 'wp_';

	/**
	 * Options table name
	 *
	 * @var string
	 */
	public $options = 'wp_options';

	/**
	 * Posts table name
	 *
	 * @var string
	 */
	public $posts = 'wp_posts';

	/**
	 * Users table name
	 *
	 * @var string
	 */
	public $users = 'wp_users';

	/**
	 * Last insert ID
	 *
	 * @var int
	 */
	public $insert_id = 0;

	/**
	 * Last error message
	 *
	 * @var string
	 */
	public $last_error = '';

	/**
	 * Query results storage
	 *
	 * @var array
	 */
	private $query_results = array();

	/**
	 * Prepared queries storage
	 *
	 * @var array
	 */
	private $prepared_queries = array();

	/**
	 * Set expected results for queries
	 *
	 * @param string $pattern Query pattern (regex).
	 * @param mixed  $result  Result to return.
	 */
	public function set_query_result( $pattern, $result ) {
		$this->query_results[ $pattern ] = $result;
	}

	/**
	 * Clear all query results
	 */
	public function reset() {
		$this->query_results    = array();
		$this->prepared_queries = array();
		$this->insert_id        = 0;
		$this->last_error       = '';
	}

	/**
	 * Mock prepare()
	 *
	 * @param string $query Query string.
	 * @param mixed  ...$args Query arguments.
	 * @return string
	 */
	public function prepare( $query, ...$args ) {
		$prepared = $query;
		foreach ( $args as $arg ) {
			$replacement = is_numeric( $arg ) ? $arg : "'" . $arg . "'";
			$prepared    = preg_replace( '/%[sd]/', $replacement, $prepared, 1 );
		}
		$this->prepared_queries[] = $prepared;
		return $prepared;
	}

	/**
	 * Mock get_results()
	 *
	 * @param string $query  Query string.
	 * @param string $output Output type.
	 * @return array
	 */
	public function get_results( $query, $output = OBJECT ) {
		foreach ( $this->query_results as $pattern => $result ) {
			if ( preg_match( $pattern, $query ) ) {
				return $result;
			}
		}
		return array();
	}

	/**
	 * Mock get_var()
	 *
	 * @param string|null $query Query string.
	 * @param int         $x     Column offset.
	 * @param int         $y     Row offset.
	 * @return mixed
	 */
	public function get_var( $query = null, $x = 0, $y = 0 ) {
		foreach ( $this->query_results as $pattern => $result ) {
			if ( preg_match( $pattern, $query ) ) {
				return $result;
			}
		}
		return null;
	}

	/**
	 * Mock get_col()
	 *
	 * @param string|null $query Query string.
	 * @param int         $x     Column offset.
	 * @return array
	 */
	public function get_col( $query = null, $x = 0 ) {
		foreach ( $this->query_results as $pattern => $result ) {
			if ( preg_match( $pattern, $query ) ) {
				return $result;
			}
		}
		return array();
	}

	/**
	 * Mock insert()
	 *
	 * @param string     $table  Table name.
	 * @param array      $data   Data to insert.
	 * @param array|null $format Data format.
	 * @return int|false
	 */
	public function insert( $table, $data, $format = null ) {
		$this->insert_id = mt_rand( 1, 10000 );
		return 1;
	}

	/**
	 * Mock query()
	 *
	 * @param string $query Query string.
	 * @return bool
	 */
	public function query( $query ) {
		return true;
	}
}

// Define OBJECT constant if not defined.
if ( ! defined( 'OBJECT' ) ) {
	define( 'OBJECT', 'OBJECT' );
}

if ( ! defined( 'ARRAY_A' ) ) {
	define( 'ARRAY_A', 'ARRAY_A' );
}

if ( ! defined( 'ARRAY_N' ) ) {
	define( 'ARRAY_N', 'ARRAY_N' );
}

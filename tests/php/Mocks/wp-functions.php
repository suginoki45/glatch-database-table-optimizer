<?php
/**
 * WordPress Function Mocks
 *
 * @package GlatchDatabaseTableOptimizer\Tests
 */

// Storage for mocked options and transients.
global $mock_options, $mock_transients, $mock_users;
$mock_options    = array();
$mock_transients = array();
$mock_users      = array();

/**
 * Mock get_option()
 *
 * @param string $option  Option name.
 * @param mixed  $default Default value.
 * @return mixed
 */
function get_option( $option, $default = false ) {
	global $mock_options;
	return isset( $mock_options[ $option ] ) ? $mock_options[ $option ] : $default;
}

/**
 * Mock update_option()
 *
 * @param string $option   Option name.
 * @param mixed  $value    Option value.
 * @param mixed  $autoload Autoload option.
 * @return bool
 */
function update_option( $option, $value, $autoload = null ) {
	global $mock_options;
	$mock_options[ $option ] = $value;
	return true;
}

/**
 * Mock delete_option()
 *
 * @param string $option Option name.
 * @return bool
 */
function delete_option( $option ) {
	global $mock_options;
	if ( isset( $mock_options[ $option ] ) ) {
		unset( $mock_options[ $option ] );
		return true;
	}
	return false;
}

/**
 * Mock set_transient()
 *
 * @param string $transient  Transient name.
 * @param mixed  $value      Transient value.
 * @param int    $expiration Expiration time.
 * @return bool
 */
function set_transient( $transient, $value, $expiration = 0 ) {
	global $mock_transients;
	$mock_transients[ $transient ] = array(
		'value'      => $value,
		'expiration' => $expiration > 0 ? time() + $expiration : 0,
	);
	return true;
}

/**
 * Mock get_transient()
 *
 * @param string $transient Transient name.
 * @return mixed
 */
function get_transient( $transient ) {
	global $mock_transients;
	if ( ! isset( $mock_transients[ $transient ] ) ) {
		return false;
	}
	$data = $mock_transients[ $transient ];
	if ( $data['expiration'] > 0 && $data['expiration'] < time() ) {
		return false;
	}
	return $data['value'];
}

/**
 * Mock delete_transient()
 *
 * @param string $transient Transient name.
 * @return bool
 */
function delete_transient( $transient ) {
	global $mock_transients;
	if ( isset( $mock_transients[ $transient ] ) ) {
		unset( $mock_transients[ $transient ] );
		return true;
	}
	return false;
}

/**
 * Mock wp_delete_post_revision()
 *
 * @param int $revision_id Revision ID.
 * @return object
 */
function wp_delete_post_revision( $revision_id ) {
	return (object) array( 'ID' => $revision_id );
}

/**
 * Mock get_the_title()
 *
 * @param int $post_id Post ID.
 * @return string
 */
function get_the_title( $post_id ) {
	return 'Test Post ' . $post_id;
}

/**
 * Mock wp_date()
 *
 * @param string   $format    Date format.
 * @param int|null $timestamp Timestamp.
 * @return string
 */
function wp_date( $format, $timestamp = null ) {
	return date( $format, $timestamp ?? time() );
}

/**
 * Mock current_time()
 *
 * @param string $type Time type.
 * @param int    $gmt  GMT offset.
 * @return mixed
 */
function current_time( $type, $gmt = 0 ) {
	if ( 'mysql' === $type ) {
		return date( 'Y-m-d H:i:s' );
	}
	return time();
}

/**
 * Mock get_current_user_id()
 *
 * @return int
 */
function get_current_user_id() {
	return 1;
}

/**
 * Mock wp_generate_uuid4()
 *
 * @return string
 */
function wp_generate_uuid4() {
	return sprintf(
		'%04x%04x-%04x-%04x-%04x-%04x%04x%04x',
		mt_rand( 0, 0xffff ),
		mt_rand( 0, 0xffff ),
		mt_rand( 0, 0xffff ),
		mt_rand( 0, 0x0fff ) | 0x4000,
		mt_rand( 0, 0x3fff ) | 0x8000,
		mt_rand( 0, 0xffff ),
		mt_rand( 0, 0xffff ),
		mt_rand( 0, 0xffff )
	);
}

/**
 * Mock wp_json_encode()
 *
 * @param mixed $data    Data to encode.
 * @param int   $options JSON options.
 * @param int   $depth   Max depth.
 * @return string|false
 */
function wp_json_encode( $data, $options = 0, $depth = 512 ) {
	return json_encode( $data, $options, $depth );
}

/**
 * Mock maybe_unserialize()
 *
 * @param mixed $data Data to unserialize.
 * @return mixed
 */
function maybe_unserialize( $data ) {
	if ( is_serialized( $data ) ) {
		return @unserialize( $data );
	}
	return $data;
}

/**
 * Mock is_serialized()
 *
 * @param mixed $data   Data to check.
 * @param bool  $strict Strict mode.
 * @return bool
 */
function is_serialized( $data, $strict = true ) {
	if ( ! is_string( $data ) ) {
		return false;
	}
	$data = trim( $data );
	if ( 'N;' === $data ) {
		return true;
	}
	if ( strlen( $data ) < 4 ) {
		return false;
	}
	if ( ':' !== $data[1] ) {
		return false;
	}
	return in_array( $data[0], array( 's', 'a', 'O', 'i', 'd', 'b' ), true );
}

/**
 * Mock __() translation function
 *
 * @param string $text   Text to translate.
 * @param string $domain Text domain.
 * @return string
 */
function __( $text, $domain = 'default' ) {
	return $text;
}

/**
 * Mock esc_html__() translation function
 *
 * @param string $text   Text to translate.
 * @param string $domain Text domain.
 * @return string
 */
function esc_html__( $text, $domain = 'default' ) {
	return $text;
}

/**
 * Mock size_format()
 *
 * @param int|string $bytes    Number of bytes.
 * @param int        $decimals Precision of number of decimal places.
 * @return string
 */
function size_format( $bytes, $decimals = 0 ) {
	$units = array( 'B', 'KB', 'MB', 'GB', 'TB' );
	$bytes = max( $bytes, 0 );
	$pow   = floor( ( $bytes ? log( $bytes ) : 0 ) / log( 1024 ) );
	$pow   = min( $pow, count( $units ) - 1 );
	$bytes /= pow( 1024, $pow );

	return round( $bytes, $decimals ) . ' ' . $units[ $pow ];
}

/**
 * Reset all mock data (call in setUp)
 */
function reset_wp_mocks() {
	global $mock_options, $mock_transients, $mock_users;
	$mock_options    = array();
	$mock_transients = array();
	$mock_users      = array();
}

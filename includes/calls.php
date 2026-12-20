<?php
/**
 * Behind the scenes: note the addresses the site calls on its own,
 * through the HTTP API of WordPress.
 *
 * Only the host name is kept, with who called it, how many times and when.
 * Never the full address, never what was sent or received.
 *
 * @package A_Tao_Deep
 */

defined( 'ABSPATH' ) || exit;

/**
 * Most addresses kept. The oldest are let go first.
 */
const A_TAO_DEEP_MAX_CALLS = 200;

/**
 * Holds the calls of this request until the end, then saves them once.
 *
 * @param string|null $host   Host called, or null to read and empty the buffer.
 * @param string      $caller Who called: plugin:slug, theme:slug, mu:slug or core.
 * @return array The buffer, when read.
 */
function a_tao_deep_buffer( $host = null, $caller = '' ) {
	static $buffer = array();

	if ( null === $host ) {
		$calls  = $buffer;
		$buffer = array();
		return $calls;
	}

	if ( empty( $buffer ) ) {
		add_action( 'shutdown', 'a_tao_deep_save_calls' );
	}
	if ( ! isset( $buffer[ $host ] ) ) {
		$buffer[ $host ] = array(
			'count'   => 0,
			'callers' => array(),
		);
	}
	++$buffer[ $host ]['count'];
	$buffer[ $host ]['callers'][ $caller ] = true;

	return $buffer;
}

/**
 * Finds who knocked: the first plugin or theme in the call stack.
 *
 * @return string plugin:slug, theme:slug, mu:slug or core.
 */
function a_tao_deep_caller() {
	$places = array(
		'plugin' => trailingslashit( wp_normalize_path( WP_PLUGIN_DIR ) ),
		'mu'     => trailingslashit( wp_normalize_path( WPMU_PLUGIN_DIR ) ),
		'theme'  => trailingslashit( wp_normalize_path( get_theme_root() ) ),
	);
	$self   = trailingslashit( wp_normalize_path( dirname( __DIR__ ) ) );

	// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_debug_backtrace -- Only file paths, to name the plugin or theme that called; nothing is shown or logged as is.
	foreach ( debug_backtrace( DEBUG_BACKTRACE_IGNORE_ARGS ) as $frame ) {
		if ( empty( $frame['file'] ) ) {
			continue;
		}
		$file = wp_normalize_path( $frame['file'] );
		if ( 0 === strpos( $file, $self ) ) {
			continue;
		}
		foreach ( $places as $type => $dir ) {
			if ( 0 === strpos( $file, $dir ) ) {
				$rest = substr( $file, strlen( $dir ) );
				$slug = strtok( $rest, '/' );
				return $type . ':' . sanitize_key( preg_replace( '/\.php$/', '', $slug ) );
			}
		}
	}
	return 'core';
}

/**
 * Notes a call made through the HTTP API.
 *
 * @param array|WP_Error $response    Response or error.
 * @param string         $context     Context ('response').
 * @param string         $transport   Transport class.
 * @param array          $parsed_args Request arguments.
 * @param string         $url         Address called.
 */
function a_tao_deep_note_call( $response, $context, $transport, $parsed_args, $url ) {
	if ( 'response' !== $context ) {
		return;
	}
	// A request blocked before it left (WP_HTTP_BLOCK_EXTERNAL) never opened the door.
	if ( is_wp_error( $response ) && 'http_request_not_executed' === $response->get_error_code() ) {
		return;
	}
	$host = strtolower( (string) wp_parse_url( (string) $url, PHP_URL_HOST ) );
	if ( '' === $host || in_array( $host, a_tao_deep_own_hosts(), true ) ) {
		return;
	}
	a_tao_deep_buffer( $host, a_tao_deep_caller() );
}
add_action( 'http_api_debug', 'a_tao_deep_note_call', 10, 5 );

/**
 * Saves the calls of this request, once, at the end.
 */
function a_tao_deep_save_calls() {
	$fresh = a_tao_deep_buffer();
	if ( empty( $fresh ) ) {
		return;
	}

	$calls = get_option( 'a_tao_deep_calls', array() );
	$calls = is_array( $calls ) ? $calls : array();
	$now   = time();

	foreach ( $fresh as $host => $call ) {
		if ( ! isset( $calls[ $host ] ) ) {
			$calls[ $host ] = array(
				'count'   => 0,
				'first'   => $now,
				'last'    => $now,
				'callers' => array(),
			);
		}
		$calls[ $host ]['count']  += $call['count'];
		$calls[ $host ]['last']    = $now;
		$calls[ $host ]['callers'] = array_slice( array_values( array_unique( array_merge( $calls[ $host ]['callers'], array_keys( $call['callers'] ) ) ) ), 0, 6 );
	}

	if ( count( $calls ) > A_TAO_DEEP_MAX_CALLS ) {
		uasort(
			$calls,
			static function ( $a, $b ) {
				return $b['last'] - $a['last'];
			}
		);
		$calls = array_slice( $calls, 0, A_TAO_DEEP_MAX_CALLS, true );
	}

	update_option( 'a_tao_deep_calls', $calls, false );
}

/**
 * Human name of who called.
 *
 * @param string $caller plugin:slug, theme:slug, mu:slug or core.
 * @return string
 */
function a_tao_deep_caller_name( $caller ) {
	static $plugins = null;

	if ( 'core' === $caller ) {
		return 'WordPress';
	}
	list( $type, $slug ) = array_pad( explode( ':', $caller, 2 ), 2, '' );

	if ( 'plugin' === $type ) {
		if ( null === $plugins ) {
			if ( ! function_exists( 'get_plugins' ) ) {
				require_once ABSPATH . 'wp-admin/includes/plugin.php';
			}
			$plugins = array();
			foreach ( get_plugins() as $file => $data ) {
				$key             = sanitize_key( preg_replace( '/\.php$/', '', strtok( $file, '/' ) ) );
				$plugins[ $key ] = $data['Name'];
			}
		}
		return isset( $plugins[ $slug ] ) ? $plugins[ $slug ] : $slug;
	}

	if ( 'theme' === $type ) {
		$theme = wp_get_theme( $slug );
		return $theme->exists() ? $theme->get( 'Name' ) : $slug;
	}

	return $slug;
}

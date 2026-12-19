<?php
/**
 * Reads a site's signal: checks everything that came and keeps only what is
 * known, in the form the rest of the plugin uses. Fields it does not know
 * are left out without an error, so newer beacons may send more.
 *
 * @package Plugin_Monitor
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Plugin_Monitor_Signal {

	const PROTOCOL     = 1;
	const ENVIRONMENTS = array( 'production', 'staging', 'development', 'local' );

	/**
	 * @param mixed  $body  The decoded JSON.
	 * @param string $token The site's token.
	 * @return array|WP_Error site_id, token, sent_at, previous_url, site,
	 *                        plugins (by slug), events.
	 */
	public static function parse( $body, $token ) {
		$fault = self::fault( $body, $token );
		if ( '' !== $fault ) {
			return self::error( $fault );
		}
		$body   += array( 'site' => null, 'plugins' => null, 'events' => null, 'sent_at' => 1 );
		$site    = self::site( $body['site'] );
		$plugins = Plugin_Monitor_Signal_Items::plugins( $body['plugins'] );
		if ( ! $site || ! $plugins ) {
			return self::error( $site ? 'plugins' : 'site' );
		}
		return array(
			'site_id'      => self::text( $body, 'site_id', 36 ),
			'token'        => $token,
			'sent_at'      => is_int( $body['sent_at'] ) ? max( 1, $body['sent_at'] ) : 1,
			'previous_url' => self::url( self::text( $body, 'previous_url', 255 ) ),
			'site'         => $site,
			'plugins'      => $plugins,
			'events'       => Plugin_Monitor_Signal_Items::events( $body['events'], $plugins ),
		);
	}

	/**
	 * What is wrong with the frame of a signal.
	 *
	 * @param mixed  $body  The decoded JSON.
	 * @param string $token The site's token.
	 * @return string The field at fault; '' when none.
	 */
	private static function fault( $body, $token ) {
		if ( ! is_array( $body ) || ! isset( $body['protocol'] ) || self::PROTOCOL !== $body['protocol'] ) {
			return 'protocol';
		}
		if ( ! preg_match( '/\A[a-f0-9]{64}\z/', $token ) ) {
			return 'token';
		}
		return wp_is_uuid( self::text( $body, 'site_id', 36 ) ) ? '' : 'site_id';
	}

	/**
	 * A text field: '' when missing, not a string or too long.
	 *
	 * @param array  $data   Data.
	 * @param string $key    Field.
	 * @param int    $length Longest allowed, in characters.
	 * @return string
	 */
	public static function text( $data, $key, $length ) {
		$value = isset( $data[ $key ] ) && is_string( $data[ $key ] ) ? $data[ $key ] : '';
		$value = sanitize_text_field( $value );
		return mb_strlen( $value, 'UTF-8' ) > $length ? '' : $value;
	}

	/**
	 * A version number: letters, digits and . + _ - only.
	 *
	 * @param array  $data Data.
	 * @param string $key  Field.
	 * @return string '' when it is none.
	 */
	public static function version( $data, $key ) {
		$value = self::text( $data, $key, 50 );
		return preg_match( '/\A[0-9A-Za-z.+_-]+\z/', $value ) ? $value : '';
	}

	/**
	 * @param mixed $data The "site" part.
	 * @return array|null url, wp_version, php_version, environment.
	 */
	private static function site( $data ) {
		$url = is_array( $data ) ? self::url( self::text( $data, 'url', 255 ) ) : '';
		if ( '' === $url ) {
			return null;
		}
		$environment = self::text( $data, 'environment', 20 );
		return array(
			'url'         => $url,
			'wp_version'  => self::version( $data, 'wp_version' ),
			'php_version' => self::version( $data, 'php_version' ),
			'environment' => in_array( $environment, self::ENVIRONMENTS, true ) ? $environment : '',
		);
	}

	/**
	 * @param string $url URL.
	 * @return string The address without a query or fragment; '' when it is
	 *                no plain http(s) address.
	 */
	private static function url( $url ) {
		$parts = wp_parse_url( $url );
		if ( ! is_array( $parts ) || ! isset( $parts['scheme'], $parts['host'] ) || isset( $parts['user'] ) ) {
			return '';
		}
		// Letters of any language (æøå), digits, dots, hyphens; or an IPv6 address.
		$host = preg_match( '/\A([\p{L}\p{M}\p{N}._-]+|\[[0-9a-f:]+\])\z/iu', $parts['host'] );
		if ( ! $host || ! in_array( $parts['scheme'], array( 'http', 'https' ), true ) ) {
			return '';
		}
		$port = isset( $parts['port'] ) ? ':' . $parts['port'] : '';
		$path = isset( $parts['path'] ) ? untrailingslashit( $parts['path'] ) : '';
		return esc_url_raw( $parts['scheme'] . '://' . strtolower( $parts['host'] ) . $port . $path );
	}

	/**
	 * @param string $field What is wrong.
	 * @return WP_Error
	 */
	private static function error( $field ) {
		return new WP_Error( 'plugin_monitor_invalid', 'Missing or invalid: ' . $field . '.', array( 'status' => 400 ) );
	}
}

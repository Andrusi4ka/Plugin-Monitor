<?php
/**
 * Counts requests per sender in a window of time. The sender's IP address is
 * never stored, only a keyed hash of it, and only until the window ends.
 *
 * @package Plugin_Monitor
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Plugin_Monitor_Rate_Limit {

	const PREFIX = 'plugin_monitor_rate_';

	/**
	 * Count one more, and say whether that is too many.
	 *
	 * @param string $what   What is counted.
	 * @param string $who    Who does it.
	 * @param int    $limit  Allowed per window.
	 * @param int    $window Seconds.
	 * @return bool True when over the limit.
	 */
	public static function hit( $what, $who, $limit, $window = HOUR_IN_SECONDS ) {
		$count = self::read( $what, $who );
		if ( $count['number'] >= $limit ) {
			return true;
		}
		if ( ! $count['number'] ) {
			$count['until'] = time() + $window;
		}
		++$count['number'];
		set_transient( self::key( $what, $who ), $count, max( 1, $count['until'] - time() ) );
		return false;
	}

	/**
	 * @param string $what  What is counted.
	 * @param string $who   Who does it.
	 * @param int    $limit Allowed per window.
	 * @return bool Whether the limit is reached, without counting.
	 */
	public static function is_reached( $what, $who, $limit ) {
		$count = self::read( $what, $who );
		return $count['number'] >= $limit;
	}

	/**
	 * The sender's address as the server sees it. Headers such as
	 * X-Forwarded-For are not used: anyone can write anything in them.
	 *
	 * @return string Hexadecimal; an IPv6 address only its network (/64).
	 */
	public static function sender() {
		$ip     = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
		$binary = filter_var( $ip, FILTER_VALIDATE_IP ) ? (string) inet_pton( $ip ) : '';
		return bin2hex( 16 === strlen( $binary ) ? substr( $binary, 0, 8 ) : $binary );
	}

	/**
	 * @param string $what What.
	 * @param string $who  Who.
	 * @return array number, until.
	 */
	private static function read( $what, $who ) {
		$count = get_transient( self::key( $what, $who ) );
		$valid = is_array( $count ) && isset( $count['number'], $count['until'] ) && $count['until'] > time();
		return $valid ? $count : array( 'number' => 0, 'until' => 0 );
	}

	/**
	 * @param string $what What.
	 * @param string $who  Who.
	 * @return string
	 */
	private static function key( $what, $who ) {
		return self::PREFIX . $what . '_' . substr( wp_hash( $who ), 0, 20 );
	}
}

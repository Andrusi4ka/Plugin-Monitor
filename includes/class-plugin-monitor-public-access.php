<?php
/**
 * The password of the page without logging in, and who may see it: a user
 * who may see the centre in the admin, or anyone who gave the password in
 * the last 12 hours (a signed cookie). A new password, or the page turned
 * off, ends every such visit. Five wrong passwords from one address, and it
 * may try again in 15 minutes.
 *
 * Only a hash of the password is stored.
 *
 * @package Plugin_Monitor
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Plugin_Monitor_Public_Access {

	/** The option: the password's hash; '' when there is none. */
	const PASSWORD = 'plugin_monitor_public_password';
	const COOKIE   = 'plugin_monitor_public';
	const FIELD    = 'plugin_monitor_password';
	const NONCE    = 'plugin_monitor_public';
	const HOURS    = 12;
	const MIN      = 8;
	const TRIES    = 5;
	const WAIT     = 15 * MINUTE_IN_SECONDS;

	/** @var string The hash made in this request: WordPress may save it twice. */
	private static $made = '';

	/**
	 * @return bool Whether there is a password.
	 */
	public static function is_set() {
		return '' !== self::hash();
	}

	/**
	 * What Settings sends: a new password (empty keeps the old one), or the
	 * page turned off.
	 *
	 * @param mixed $value Posted: new, off. A hash when saved the second time.
	 * @return string The hash to store.
	 */
	public static function sanitize( $value ) {
		if ( is_string( $value ) && '' !== self::$made && $value === self::$made ) {
			return $value;
		}
		$value = is_array( $value ) ? $value : array();
		if ( ! empty( $value['off'] ) ) {
			return '';
		}
		$new = isset( $value['new'] ) && is_string( $value['new'] ) ? $value['new'] : '';
		if ( '' === $new ) {
			return self::hash();
		}
		if ( mb_strlen( $new ) < self::MIN ) {
			/* translators: %d: the least number of characters. */
			add_settings_error( self::PASSWORD, 'short', sprintf( __( 'The password needs at least %d characters. It was not changed.', 'plugin-monitor' ), self::MIN ) );
			return self::hash();
		}
		self::$made = wp_hash_password( $new );
		return self::$made;
	}

	/**
	 * Who may see the page; signs in with a right password or out.
	 *
	 * @return true|string True when they may; else what the form says ('' for nothing).
	 */
	public static function check() {
		if ( current_user_can( Plugin_Monitor_Roles::ACCESS ) ) {
			return true;
		}
		if ( '' !== plugin_monitor_query_value( 'logout' ) ) {
			self::cookie( '', time() - YEAR_IN_SECONDS );
			wp_safe_redirect( Plugin_Monitor_Public::url() );
			exit;
		}
		if ( self::signed_in() ) {
			return true;
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- checked in sign_in().
		return isset( $_POST[ self::FIELD ] ) ? self::sign_in() : '';
	}

	/**
	 * @return bool Whether the visitor gave the password (not a user's own access).
	 */
	public static function signed_in() {
		$value = isset( $_COOKIE[ self::COOKIE ] ) && is_string( $_COOKIE[ self::COOKIE ] ) ? sanitize_text_field( wp_unslash( $_COOKIE[ self::COOKIE ] ) ) : '';
		$parts = explode( '.', $value, 2 ) + array( '', '' );
		return self::is_set() && ctype_digit( $parts[0] ) && (int) $parts[0] > time() && hash_equals( self::sign( $parts[0] ), $parts[1] );
	}

	/**
	 * @return string What the form says when the password is not right.
	 */
	private static function sign_in() {
		if ( ! wp_verify_nonce( isset( $_POST['_wpnonce'] ) ? sanitize_key( $_POST['_wpnonce'] ) : '', self::NONCE ) ) {
			return __( 'The page was open too long. Try again.', 'plugin-monitor' );
		}
		$who = Plugin_Monitor_Rate_Limit::sender();
		if ( Plugin_Monitor_Rate_Limit::is_reached( 'public', $who, self::TRIES ) ) {
			return __( 'Too many tries. Try again in 15 minutes.', 'plugin-monitor' );
		}
		$password = is_string( $_POST[ self::FIELD ] ) ? wp_unslash( $_POST[ self::FIELD ] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- a password, compared as typed.
		if ( ! wp_check_password( $password, self::hash() ) ) {
			Plugin_Monitor_Rate_Limit::hit( 'public', $who, self::TRIES, self::WAIT );
			return __( 'Wrong password.', 'plugin-monitor' );
		}
		$until = time() + self::HOURS * HOUR_IN_SECONDS;
		self::cookie( $until . '.' . self::sign( (string) $until ), $until );
		wp_safe_redirect( Plugin_Monitor_Public::url() );
		exit;
	}

	/**
	 * @param string $value   The cookie; '' to forget it.
	 * @param int    $expires When it ends.
	 */
	private static function cookie( $value, $expires ) {
		$path = (string) wp_parse_url( Plugin_Monitor_Public::url(), PHP_URL_PATH );
		if ( ! headers_sent() ) {
			setcookie(
				self::COOKIE,
				$value,
				array(
					'expires'  => $expires,
					'path'     => '' === $path ? '/' : $path,
					'secure'   => is_ssl(),
					'httponly' => true,
					'samesite' => 'Lax',
				)
			);
		}
		$_COOKIE[ self::COOKIE ] = $value;
	}

	/**
	 * @param string $until When the visit ends.
	 * @return string Its signature, bound to the password: a new one ends it.
	 */
	private static function sign( $until ) {
		return hash_hmac( 'sha256', $until . '|' . self::hash(), wp_salt( 'auth' ) );
	}

	/**
	 * @return string The password's hash; '' when there is none.
	 */
	private static function hash() {
		$hash = get_option( self::PASSWORD, '' );
		return is_string( $hash ) ? $hash : '';
	}
}

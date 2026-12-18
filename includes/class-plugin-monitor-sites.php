<?php
/**
 * The sites that report (table "sites").
 *
 * @package Plugin_Monitor
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// phpcs:disable WordPress.DB -- the plugin's own table, its name from Plugin_Monitor_Schema::table(); values are prepared.

class Plugin_Monitor_Sites {

	const STATUS_FOLLOWED = 'followed';
	const STATUS_IGNORED  = 'ignored';

	/**
	 * @param string $uid The site's own id.
	 * @return object|null Row.
	 */
	public static function find( $uid ) {
		global $wpdb;
		$table = Plugin_Monitor_Schema::table( 'sites' );
		return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE uid = %s", $uid ) );
	}

	/**
	 * Add a site on its first signal. If two first signals come at once the
	 * second INSERT is ignored, and the caller checks the token of the row
	 * that is there.
	 *
	 * @param array $signal Plugin_Monitor_Signal::parse().
	 * @return object|null Row.
	 */
	public static function register( $signal ) {
		global $wpdb;
		$table  = Plugin_Monitor_Schema::table( 'sites' );
		$now    = plugin_monitor_datetime();
		$values = array( $signal['site_id'], self::hash( $signal['token'] ), $signal['site']['url'], $now, $now );
		$wpdb->query( $wpdb->prepare( "INSERT IGNORE INTO {$table} (uid, token_hash, url, first_seen, last_seen) VALUES (%s, %s, %s, %s, %s)", $values ) );
		return self::find( $signal['site_id'] );
	}

	/**
	 * The token is 256 random bits, so a plain SHA-256 is enough: there is
	 * nothing to guess.
	 *
	 * @param string $token Token.
	 * @return string
	 */
	public static function hash( $token ) {
		return hash( 'sha256', $token );
	}

	/**
	 * @param object $site  Row.
	 * @param string $token Token sent.
	 * @return bool
	 */
	public static function has_token( $site, $token ) {
		return hash_equals( $site->token_hash, self::hash( $token ) );
	}

	/**
	 * Whether two addresses are the same site: http or https, "www." and a
	 * slash at the end make no difference.
	 *
	 * @param string $one   URL.
	 * @param string $other URL.
	 * @return bool
	 */
	public static function same_address( $one, $other ) {
		return self::address_key( $one ) === self::address_key( $other );
	}

	/**
	 * Let one signal, and only one, change the site's state: the newest. Of
	 * two that arrive at once, or late, the older one gets false.
	 *
	 * @param int $id      Site.
	 * @param int $sent_at When it was sent, in milliseconds.
	 * @return bool
	 */
	public static function claim( $id, $sent_at ) {
		global $wpdb;
		$table = Plugin_Monitor_Schema::table( 'sites' );
		// A site whose clock is ahead must not lock out its own later signals.
		$sent_at = min( $sent_at, (int) round( microtime( true ) * 1000 ) );
		return 1 === $wpdb->query( $wpdb->prepare( "UPDATE {$table} SET signal_at = %d WHERE id = %d AND signal_at < %d", $sent_at, $id, $sent_at ) );
	}

	/**
	 * @param int   $id   Site.
	 * @param array $data Columns to change.
	 */
	public static function update( $id, $data ) {
		global $wpdb;
		$wpdb->update( Plugin_Monitor_Schema::table( 'sites' ), $data, array( 'id' => $id ) );
	}

	/**
	 * Stop following a site and erase what is known of it. The row stays,
	 * with the address only, so its next signals are recognised and dropped.
	 *
	 * @param int $id Site.
	 */
	public static function ignore( $id ) {
		global $wpdb;
		$empty = array( 'wp_version' => '', 'php_version' => '', 'environment' => '' );
		self::update( $id, array( 'status' => self::STATUS_IGNORED ) + $empty );
		$wpdb->delete( Plugin_Monitor_Schema::table( 'events' ), array( 'site_id' => $id ) );
		$wpdb->delete( Plugin_Monitor_Schema::table( 'installations' ), array( 'site_id' => $id ) );
	}

	/**
	 * @param string $url URL.
	 * @return string
	 */
	private static function address_key( $url ) {
		$parts = wp_parse_url( $url );
		$host  = preg_replace( '/^www\./', '', strtolower( isset( $parts['host'] ) ? $parts['host'] : '' ) );
		$port  = isset( $parts['port'] ) ? ':' . $parts['port'] : '';
		$path  = isset( $parts['path'] ) ? untrailingslashit( $parts['path'] ) : '';
		return $host . $port . $path;
	}
}

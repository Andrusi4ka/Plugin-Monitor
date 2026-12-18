<?php
/**
 * Takes in a signal: who sent it, and whether it is accepted.
 *
 * @package Plugin_Monitor
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Plugin_Monitor_Receiver {

	// Per hour. Sites on one host may share an address, hence not lower.
	const NEW_PER_SENDER  = 60;
	const NEW_IN_ALL      = 300;
	const WRONG_TOKENS    = 30;
	const SIGNALS_OF_SITE = 120;

	/**
	 * @param array $signal Plugin_Monitor_Signal::parse().
	 * @return array|WP_Error The answer.
	 */
	public static function receive( $signal ) {
		$known = Plugin_Monitor_Sites::find( $signal['site_id'] );
		$site  = $known ? $known : self::register( $signal );
		if ( is_wp_error( $site ) ) {
			return $site;
		}
		$refused = self::refuse( $site, $signal );
		if ( $refused ) {
			return $refused;
		}
		if ( Plugin_Monitor_Sites::STATUS_IGNORED === $site->status ) {
			return array( 'ok' => true, 'ignored' => true );
		}
		if ( ! $known ) {
			Plugin_Monitor_Events::add( (int) $site->id, array( 'uid' => $signal['site_id'], 'type' => 'site_added', 'old' => $signal['previous_url'], 'new' => $signal['site']['url'] ) );
		}
		Plugin_Monitor_Snapshot::apply( $site, $signal );
		return array( 'ok' => true );
	}

	/**
	 * @param array $signal Signal.
	 * @return object|WP_Error The site's row.
	 */
	private static function register( $signal ) {
		$sender = Plugin_Monitor_Rate_Limit::sender();
		if ( Plugin_Monitor_Rate_Limit::hit( 'new', $sender, self::NEW_PER_SENDER ) || Plugin_Monitor_Rate_Limit::hit( 'new', 'all', self::NEW_IN_ALL ) ) {
			return self::too_many();
		}
		$site = Plugin_Monitor_Sites::register( $signal );
		return $site ? $site : new WP_Error( 'plugin_monitor_storage', 'The signal could not be stored.', array( 'status' => 500 ) );
	}

	/**
	 * @param object $site   Row.
	 * @param array  $signal Signal.
	 * @return WP_Error|null Why the signal is not taken, if so.
	 */
	private static function refuse( $site, $signal ) {
		$sender = Plugin_Monitor_Rate_Limit::sender() . '|' . $site->id;
		if ( Plugin_Monitor_Rate_Limit::is_reached( 'token', $sender, self::WRONG_TOKENS ) ) {
			return self::too_many();
		}
		if ( ! Plugin_Monitor_Sites::has_token( $site, $signal['token'] ) ) {
			Plugin_Monitor_Rate_Limit::hit( 'token', $sender, self::WRONG_TOKENS );
			return new WP_Error( 'plugin_monitor_token', 'Wrong token.', array( 'status' => 403 ) );
		}
		if ( Plugin_Monitor_Rate_Limit::hit( 'site', (string) $site->id, self::SIGNALS_OF_SITE ) ) {
			return self::too_many();
		}
		// A copy of the site (staging) or a move: the beacon then makes a new
		// id and token and reports as a site of its own, so a copy never
		// writes over the original.
		if ( ! Plugin_Monitor_Sites::same_address( $site->url, $signal['site']['url'] ) ) {
			return new WP_Error( 'plugin_monitor_address_changed', 'This id belongs to another address.', array( 'status' => 409 ) );
		}
		return null;
	}

	/**
	 * @return WP_Error
	 */
	private static function too_many() {
		return new WP_Error( 'plugin_monitor_too_many', 'Too many requests, try again later.', array( 'status' => 429 ) );
	}
}

<?php
/**
 * The buttons "Ask now" and "Update" on a site's page.
 *
 * @package Plugin_Monitor
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Plugin_Monitor_Remote_Actions {

	const ASK    = 'plugin_monitor_ask';
	const UPDATE = 'plugin_monitor_update';

	public static function init() {
		add_action( 'admin_post_' . self::ASK, array( __CLASS__, 'ask' ) );
		add_action( 'admin_post_' . self::UPDATE, array( __CLASS__, 'update' ) );
	}

	public static function ask() {
		Plugin_Monitor_Form::authorize( self::ASK );
		$site   = self::site();
		$reason = Plugin_Monitor_Remote::ask( $site, 'report', '', self::login() );
		self::back( $site, '' === $reason ? 'asked' : $reason );
	}

	public static function update() {
		Plugin_Monitor_Form::authorize( self::UPDATE );
		$site         = self::site();
		$installation = self::installation( $site, (int) Plugin_Monitor_Form::posted( 'plugin' ) );
		$can_update   = $installation && self::can_update( $installation );
		self::back( $site, $can_update ? self::run_update( $site, $installation ) : 'up_to_date' );
	}

	/**
	 * Have the site update the plugin.
	 *
	 * @param object $site         Row.
	 * @param object $installation The installation as it is.
	 * @return string Key of the notice.
	 */
	private static function run_update( $site, $installation ) {
		if ( function_exists( 'set_time_limit' ) ) {
			set_time_limit( 180 );
		}
		$reason = Plugin_Monitor_Remote::ask( $site, 'update', $installation->slug, self::login() );
		if ( in_array( $reason, array( '', 'not_reported' ), true ) ) {
			return self::confirm( $site, $installation );
		}
		self::record_failure( $site, $installation, $reason );
		return $reason;
	}

	/**
	 * @param object $site         Row.
	 * @param object $installation The installation, not updated.
	 * @param string $reason       Why not.
	 */
	private static function record_failure( $site, $installation, $reason ) {
		Plugin_Monitor_Events::add(
			(int) $site->id,
			array(
				'type'      => 'update_failed',
				'plugin_id' => (int) $installation->plugin_id,
				'old'       => $installation->version,
				'new'       => $reason,
				'user'      => self::login(),
				'source'    => 'center',
			)
		);
	}

	/**
	 * @param object $installation Row with latest_version.
	 * @return bool Whether there is something newer and a beacon to ask.
	 */
	public static function can_update( $installation ) {
		return 'active' === $installation->status
			&& Plugin_Monitor_Versions::OUTDATED === Plugin_Monitor_Versions::state( $installation->version, $installation->latest_version );
	}

	/**
	 * The site says it is done. Ask once more: now the new version answers,
	 * and what it reports is what is really there.
	 *
	 * @param object $site   Row.
	 * @param object $before The installation as it was.
	 * @return string Key of the notice.
	 */
	private static function confirm( $site, $before ) {
		$reason = Plugin_Monitor_Remote::ask( $site, 'report', '', self::login() );
		$now    = self::installation( Plugin_Monitor_Site_Query::one( (int) $site->id ), (int) $before->plugin_id );
		return '' === $reason && $now && version_compare( $now->version, $before->version, '>' ) ? 'updated' : 'unconfirmed';
	}

	/**
	 * @return object The site posted, with its installations.
	 */
	private static function site() {
		$site = Plugin_Monitor_Site_Query::one( (int) Plugin_Monitor_Form::posted( 'site' ) );
		if ( ! $site || Plugin_Monitor_Sites::STATUS_IGNORED === $site->status ) {
			Plugin_Monitor_Form::back( Plugin_Monitor_Sites_Page::SLUG, 'no_site' );
		}
		return $site;
	}

	/**
	 * @param object $site   Row with installations.
	 * @param int    $plugin Plugin.
	 * @return object|null
	 */
	private static function installation( $site, $plugin ) {
		$found = wp_list_filter( $site->installations, array( 'plugin_id' => $plugin ) );
		return $found ? reset( $found ) : null;
	}

	/**
	 * @return string
	 */
	private static function login() {
		return wp_get_current_user()->user_login;
	}

	/**
	 * @param object $site Row.
	 * @param string $done Key of the notice.
	 */
	private static function back( $site, $done ) {
		Plugin_Monitor_Form::back( Plugin_Monitor_Sites_Page::SLUG, $done, array( 'site' => (int) $site->id ) );
	}
}

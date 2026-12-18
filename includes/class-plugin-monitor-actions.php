<?php
/**
 * What the buttons on the pages do. Site managers only, each with a nonce.
 *
 * @package Plugin_Monitor
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Plugin_Monitor_Actions {

	const SITE       = 'plugin_monitor_site';
	const REPOSITORY = 'plugin_monitor_repository';
	const CHECK      = 'plugin_monitor_check';

	public static function init() {
		add_action( 'admin_post_' . self::SITE, array( __CLASS__, 'site' ) );
		add_action( 'admin_post_' . self::REPOSITORY, array( __CLASS__, 'repository' ) );
		add_action( 'admin_post_' . self::CHECK, array( __CLASS__, 'check' ) );
	}

	/**
	 * Ignore a site, or follow it again.
	 */
	public static function site() {
		Plugin_Monitor_Form::authorize( self::SITE );
		$id     = (int) Plugin_Monitor_Form::posted( 'site' );
		$ignore = 'ignore' === Plugin_Monitor_Form::posted( 'do' );
		if ( ! Plugin_Monitor_Site_Query::one( $id ) ) {
			Plugin_Monitor_Form::back( Plugin_Monitor_Sites_Page::SLUG, 'no_site' );
		}
		if ( $ignore ) {
			Plugin_Monitor_Sites::ignore( $id );
			Plugin_Monitor_Form::back( Plugin_Monitor_Sites_Page::SLUG, 'ignored' );
		}
		Plugin_Monitor_Sites::update( $id, array( 'status' => Plugin_Monitor_Sites::STATUS_FOLLOWED ) );
		Plugin_Monitor_Form::back( Plugin_Monitor_Sites_Page::SLUG, 'followed', array( 'site' => $id ) );
	}

	/**
	 * Set where a plugin's releases are; the version known belonged to the
	 * former repository.
	 */
	public static function repository() {
		Plugin_Monitor_Form::authorize( self::REPOSITORY );
		$id     = (int) Plugin_Monitor_Form::posted( 'plugin' );
		$typed  = Plugin_Monitor_Form::posted( 'repository' );
		$clean  = Plugin_Monitor_Github::sanitize( $typed );
		$plugin = Plugin_Monitor_Plugins::get( $id );
		if ( ! $plugin || ( '' !== $typed && '' === $clean ) ) {
			Plugin_Monitor_Form::back( Plugin_Monitor_Plugins_Page::SLUG, 'repository' );
		}
		if ( $clean !== $plugin->repository ) {
			Plugin_Monitor_Plugins::update( $id, array( 'repository' => $clean, 'latest_version' => '', 'latest_checked' => null ) );
		}
		$found = '' === $clean || Plugin_Monitor_Github::check( Plugin_Monitor_Plugins::get( $id ) );
		Plugin_Monitor_Form::back( Plugin_Monitor_Plugins_Page::SLUG, $found ? 'saved' : 'release' );
	}

	public static function check() {
		Plugin_Monitor_Form::authorize( self::CHECK );
		Plugin_Monitor_Form::back( Plugin_Monitor_Plugins_Page::SLUG, Plugin_Monitor_Github::check_all() ? 'checked' : 'release' );
	}
}

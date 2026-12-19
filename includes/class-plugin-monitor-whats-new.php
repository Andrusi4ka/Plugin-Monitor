<?php
/**
 * "What's new" window after an update: the changelog of the versions since
 * the one a user last saw. It opens by itself on the plugin's screens; the
 * Dashboard gets a notice that opens it. Once per user, never after a first
 * install.
 *
 * @package Plugin_Monitor
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Plugin_Monitor_Whats_New {

	const OPTION_VERSION = 'plugin_monitor_version';
	const OPTION_FROM    = 'plugin_monitor_updated_from';
	const META_SEEN      = 'plugin_monitor_seen_version';
	const AJAX           = 'plugin_monitor_whats_new_seen';

	/** @var array|null Versions to show the current user. */
	private static $entries = null;

	public static function init() {
		add_action( 'admin_init', array( __CLASS__, 'track_version' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue' ) );
		add_action( 'admin_notices', array( __CLASS__, 'notice' ) );
		add_action( 'admin_footer', array( __CLASS__, 'modal' ) );
		add_action( 'wp_ajax_' . self::AJAX, array( __CLASS__, 'ajax_seen' ) );
	}

	/**
	 * Remember a new version and the one before it. A first install has
	 * nothing new to show.
	 */
	public static function track_version() {
		$stored = get_option( self::OPTION_VERSION );
		if ( PLUGIN_MONITOR_VERSION === $stored ) {
			return;
		}
		$from = false === $stored ? PLUGIN_MONITOR_VERSION : (string) $stored;
		update_option( self::OPTION_VERSION, PLUGIN_MONITOR_VERSION );
		update_option( self::OPTION_FROM, $from );
		self::$entries = null;
	}

	/**
	 * @return array version => items, for the current user.
	 */
	public static function entries() {
		if ( null === self::$entries ) {
			self::$entries = self::work_out();
		}
		return self::$entries;
	}

	/**
	 * @return array See entries().
	 */
	private static function work_out() {
		if ( ! current_user_can( Plugin_Monitor_Roles::ACCESS ) ) {
			return array();
		}
		$seen = (string) get_user_meta( get_current_user_id(), self::META_SEEN, true );
		$from = '' !== $seen ? $seen : (string) get_option( self::OPTION_FROM, PLUGIN_MONITOR_VERSION );
		if ( version_compare( $from, PLUGIN_MONITOR_VERSION, '>=' ) ) {
			return array();
		}
		return Plugin_Monitor_Changelog::between( Plugin_Monitor_Changelog::read(), $from, PLUGIN_MONITOR_VERSION );
	}

	/**
	 * @return string 'plugin' (opens by itself), 'dashboard' (notice) or ''.
	 */
	private static function place() {
		$screen = get_current_screen();
		if ( ! $screen ) {
			return '';
		}
		// Every page of the plugin has its slug in the id.
		if ( false !== strpos( $screen->id, Plugin_Monitor_Overview_Page::SLUG ) ) {
			return 'plugin';
		}
		return 'dashboard' === $screen->id ? 'dashboard' : '';
	}

	public static function enqueue() {
		if ( ! self::place() || ! self::entries() ) {
			return;
		}
		plugin_monitor_enqueue_style( 'whats-new', array( 'modal' ) );
		$handle = plugin_monitor_enqueue_script( 'whats-new', array( 'modal' ) );
		wp_localize_script(
			$handle,
			'pluginMonitorWhatsNew',
			array(
				'ajaxUrl'  => admin_url( 'admin-ajax.php' ),
				'action'   => self::AJAX,
				'nonce'    => wp_create_nonce( self::AJAX ),
				'autoOpen' => 'plugin' === self::place(),
			)
		);
	}

	public static function notice() {
		if ( 'dashboard' === self::place() && self::entries() ) {
			plugin_monitor_view( 'whats-new-notice' );
		}
	}

	public static function modal() {
		if ( self::place() && self::entries() ) {
			plugin_monitor_view( 'whats-new-modal', array( 'entries' => self::entries() ) );
		}
	}

	public static function ajax_seen() {
		check_ajax_referer( self::AJAX );
		if ( ! is_user_logged_in() ) {
			wp_send_json_error( null, 403 );
		}
		update_user_meta( get_current_user_id(), self::META_SEEN, PLUGIN_MONITOR_VERSION );
		wp_send_json_success();
	}
}

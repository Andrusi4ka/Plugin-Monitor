<?php
/**
 * Plugin Monitor → Settings, one tab each: the user's language, roles, the
 * history's length, the alerts, the page without logging in, the centre's address for
 * GitHub, and the help. Site managers only.
 *
 * Each tab with a form saves only its own options (a group of its own):
 * WordPress empties the options of a group that a form does not send.
 *
 * @package Plugin_Monitor
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Plugin_Monitor_Settings_Page {

	const PAGE = 'plugin-monitor-settings';

	/** Tab => the view of its form; the others show without one. */
	const FORMS = array(
		'language' => 'settings-language',
		'access'   => 'settings-roles',
		'history'  => 'settings-history',
		'alerts'   => 'settings-alerts',
		'public'   => 'settings-public',
	);

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_init', array( __CLASS__, 'register' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue' ) );
	}

	public static function register() {
		$roles = array(
			'type'              => 'array',
			'sanitize_callback' => array( 'Plugin_Monitor_Roles', 'sanitize' ),
			'default'           => array(),
		);
		$retention = array(
			'type'              => 'integer',
			'sanitize_callback' => array( 'Plugin_Monitor_Settings', 'sanitize_retention' ),
			'default'           => Plugin_Monitor_Settings::RETENTION_DEFAULT,
		);
		$language = array(
			'type'              => 'string',
			'sanitize_callback' => array( 'Plugin_Monitor_Language', 'sanitize' ),
			'default'           => '',
		);
		register_setting( self::group( 'language' ), Plugin_Monitor_Language::KEY, $language );
		register_setting( self::group( 'access' ), Plugin_Monitor_Roles::OPTION, $roles );
		register_setting( self::group( 'history' ), Plugin_Monitor_Settings::RETENTION, $retention );
		register_setting( self::group( 'alerts' ), Plugin_Monitor_Alerts::OPTION, array( 'type' => 'integer', 'sanitize_callback' => array( 'Plugin_Monitor_Alerts', 'sanitize_on' ), 'default' => 1 ) );
		register_setting( self::group( 'public' ), Plugin_Monitor_Public::PATH, array( 'type' => 'string', 'sanitize_callback' => array( 'Plugin_Monitor_Public', 'sanitize_path' ), 'default' => '' ) );
		register_setting( self::group( 'public' ), Plugin_Monitor_Public_Access::PASSWORD, array( 'sanitize_callback' => array( 'Plugin_Monitor_Public_Access', 'sanitize' ), 'default' => '' ) );
	}

	public static function menu() {
		add_submenu_page(
			Plugin_Monitor_Overview_Page::SLUG,
			__( 'Plugin Monitor settings', 'plugin-monitor' ),
			__( 'Settings', 'plugin-monitor' ),
			Plugin_Monitor_Roles::MANAGE,
			self::PAGE,
			array( __CLASS__, 'render' )
		);
	}

	/**
	 * @param string $hook The admin page.
	 */
	public static function enqueue( $hook ) {
		if ( false !== strpos( (string) $hook, self::PAGE ) ) {
			plugin_monitor_enqueue_script( 'unsaved' );
			plugin_monitor_enqueue_script( 'copy' );
			plugin_monitor_enqueue_style( 'help' );
		}
	}

	public static function render() {
		if ( ! current_user_can( Plugin_Monitor_Roles::MANAGE ) ) {
			return;
		}
		plugin_monitor_view(
			'settings-page',
			array(
				'tab'     => self::tab(),
				'tabs'    => self::tabs(),
				'roles'   => wp_roles()->roles,
				'allowed' => Plugin_Monitor_Roles::allowed(),
			) + self::connection()
		);
	}

	/**
	 * @param string $tab A tab with a form.
	 * @return string Its group of options.
	 */
	public static function group( $tab ) {
		return 'plugin_monitor_' . $tab;
	}

	/**
	 * @return string[] Tab => its name, in order.
	 */
	private static function tabs() {
		return array(
			'language'   => __( 'Language', 'plugin-monitor' ),
			'access'     => __( 'Access', 'plugin-monitor' ),
			'history'    => __( 'History', 'plugin-monitor' ),
			'alerts'     => __( 'Alerts', 'plugin-monitor' ),
			'public'     => __( 'Page without logging in', 'plugin-monitor' ),
			'connection' => __( 'Connection', 'plugin-monitor' ),
			'help'       => __( 'Help', 'plugin-monitor' ),
		);
	}

	/**
	 * @return string The tab asked for; the first for any other.
	 */
	private static function tab() {
		$tab = plugin_monitor_query_value( 'tab' );
		return isset( self::tabs()[ $tab ] ) ? $tab : 'language';
	}

	/**
	 * @return array public_key, address_file ('' when the keys are damaged).
	 */
	private static function connection() {
		try {
			return array(
				'public_key'   => Plugin_Monitor_Keys::public_key(),
				'address_file' => Plugin_Monitor_Address::file(),
			);
		} catch ( RuntimeException $error ) {
			return array( 'public_key' => '', 'address_file' => '' );
		}
	}
}

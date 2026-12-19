<?php
/**
 * Plugin Monitor → Settings: the user's language, roles, the history's
 * length and the centre's address for GitHub; and the help. Site managers only.
 *
 * @package Plugin_Monitor
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Plugin_Monitor_Settings_Page {

	const PAGE  = 'plugin-monitor-settings';
	const GROUP = 'plugin_monitor_settings';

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
		register_setting( self::GROUP, Plugin_Monitor_Language::KEY, $language );
		register_setting( self::GROUP, Plugin_Monitor_Roles::OPTION, $roles );
		register_setting( self::GROUP, Plugin_Monitor_Settings::RETENTION, $retention );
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
				'tab'     => 'help' === plugin_monitor_query_value( 'tab' ) ? 'help' : 'settings',
				'roles'   => wp_roles()->roles,
				'allowed' => Plugin_Monitor_Roles::allowed(),
			) + self::connection()
		);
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

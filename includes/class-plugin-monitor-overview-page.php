<?php
/**
 * Plugin Monitor in the left menu: the totals, what needs attention and
 * what happened last.
 *
 * @package Plugin_Monitor
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Plugin_Monitor_Overview_Page {

	const SLUG   = 'plugin-monitor';
	const SITES  = 5;
	const EVENTS = 10;

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ), 9 );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue' ) );
	}

	public static function menu() {
		$render = array( __CLASS__, 'render' );
		add_menu_page( __( 'Plugin Monitor', 'plugin-monitor' ), __( 'Plugin Monitor', 'plugin-monitor' ), Plugin_Monitor_Roles::ACCESS, self::SLUG, $render, 'dashicons-networking', 81 );
		add_submenu_page( self::SLUG, __( 'Plugin Monitor', 'plugin-monitor' ), __( 'Overview', 'plugin-monitor' ), Plugin_Monitor_Roles::ACCESS, self::SLUG, $render );
	}

	/**
	 * All of the plugin's pages have its slug in their hook.
	 *
	 * @param string $hook The admin page.
	 */
	public static function enqueue( $hook ) {
		if ( false !== strpos( (string) $hook, self::SLUG ) ) {
			plugin_monitor_enqueue_style( 'admin' );
			plugin_monitor_enqueue_style( 'lists' );
			plugin_monitor_enqueue_script( 'confirm' );
		}
	}

	public static function render() {
		if ( ! current_user_can( Plugin_Monitor_Roles::ACCESS ) ) {
			return;
		}
		plugin_monitor_view(
			'overview-page',
			array(
				'totals'    => self::totals(),
				'attention' => array(
					'outdated' => self::sites( 'outdated' ),
					'silent'   => self::sites( 'silent' ),
				),
				'events'    => Plugin_Monitor_Event_Query::items( array( 'number' => self::EVENTS ) ),
			)
		);
	}

	/**
	 * @param string $state State.
	 * @return object[]
	 */
	private static function sites( $state ) {
		return Plugin_Monitor_Site_Query::items( array( 'state' => $state, 'number' => self::SITES ) );
	}

	/**
	 * @return array[] state, label, number.
	 */
	private static function totals() {
		$labels = array( '' => __( 'Sites', 'plugin-monitor' ) ) + Plugin_Monitor_Labels::site_states();
		unset( $labels['new'], $labels['ignored'] );
		$out = array();
		foreach ( $labels as $state => $label ) {
			$out[] = array(
				'state'  => $state,
				'label'  => $label,
				'number' => Plugin_Monitor_Site_Query::count( array( 'state' => $state ) ),
			);
		}
		return $out;
	}
}

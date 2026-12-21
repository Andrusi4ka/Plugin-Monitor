<?php
/**
 * Plugin Monitor in the left menu: our plugins as cards, 20 a page, with a search. A
 * card leads to the plugin's own page: the sites it is on, the version each
 * runs and whether it needs an update, sorted as one chooses, 50 a page.
 *
 * @package Plugin_Monitor
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Plugin_Monitor_Overview_Page {

	const SLUG = 'plugin-monitor';

	/** Cards on a page of the overview: whole rows of 4 or 5. */
	const CARDS_PER_PAGE = 20;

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
			plugin_monitor_enqueue_style( 'cards' );
			plugin_monitor_enqueue_style( 'details', array( 'modal' ) );
			plugin_monitor_enqueue_script( 'details', array( 'modal' ) );
			plugin_monitor_enqueue_script( 'icons' );
		}
	}

	public static function render() {
		if ( ! current_user_can( Plugin_Monitor_Roles::ACCESS ) ) {
			return;
		}
		$id = (int) plugin_monitor_query_value( 'plugin' );
		$id ? self::plugin( $id ) : self::plugins();
	}

	private static function plugins() {
		$search  = plugin_monitor_query_value( 's' );
		$plugins = Plugin_Monitor_Plugins::cards( $search );
		require_once PLUGIN_MONITOR_DIR . 'includes/class-plugin-monitor-site-pages.php';
		$pages   = new Plugin_Monitor_Site_Pages( count( $plugins ), self::CARDS_PER_PAGE );
		plugin_monitor_view( 'overview-page', array( 'plugins' => $pages->slice( $plugins ), 'search' => $search, 'pages' => $pages ) );
	}

	/**
	 * @param int $id Plugin.
	 */
	private static function plugin( $id ) {
		$plugin = Plugin_Monitor_Plugins::get( $id );
		if ( ! $plugin ) {
			wp_die( esc_html__( 'There is no such plugin.', 'plugin-monitor' ), '', array( 'response' => 404, 'back_link' => true ) );
		}
		$installations = Plugin_Monitor_Site_Query::installations( $id, true );
		Plugin_Monitor_Plugins::release( $plugin, wp_list_filter( $installations, array( 'status' => 'deleted' ), 'NOT' ) );
		$chosen        = Plugin_Monitor_Site_Order::chosen();
		$installations = Plugin_Monitor_Site_Order::sort( $installations, $plugin->latest, $chosen );
		require_once PLUGIN_MONITOR_DIR . 'includes/class-plugin-monitor-site-pages.php';
		$pages         = new Plugin_Monitor_Site_Pages( count( $installations ) );
		$installations = $pages->slice( $installations );
		plugin_monitor_view( 'plugin-page', compact( 'plugin', 'installations', 'chosen', 'pages' ) );
	}
}

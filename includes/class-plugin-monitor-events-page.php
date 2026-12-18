<?php
/**
 * Plugin Monitor → Events: the whole history.
 *
 * @package Plugin_Monitor
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Plugin_Monitor_Events_Page {

	const SLUG = 'plugin-monitor-events';

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
	}

	public static function menu() {
		add_submenu_page( Plugin_Monitor_Overview_Page::SLUG, __( 'Events', 'plugin-monitor' ), __( 'Events', 'plugin-monitor' ), Plugin_Monitor_Roles::ACCESS, self::SLUG, array( __CLASS__, 'render' ) );
	}

	public static function render() {
		if ( ! current_user_can( Plugin_Monitor_Roles::ACCESS ) ) {
			return;
		}
		require_once PLUGIN_MONITOR_DIR . 'includes/class-plugin-monitor-table.php';
		require_once PLUGIN_MONITOR_DIR . 'includes/class-plugin-monitor-events-table.php';
		$table = new Plugin_Monitor_Events_Table();
		$table->prepare_items();
		plugin_monitor_view(
			'list-page',
			array(
				'title'  => __( 'Events', 'plugin-monitor' ),
				'page'   => self::SLUG,
				'search' => __( 'Search sites and users', 'plugin-monitor' ),
				'table'  => $table,
			)
		);
	}
}

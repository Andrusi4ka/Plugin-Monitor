<?php
/**
 * Plugin Monitor → Sites: the list, and one site's own page.
 *
 * @package Plugin_Monitor
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Plugin_Monitor_Sites_Page {

	const SLUG   = 'plugin-monitor-sites';
	const EVENTS = 15;

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
	}

	public static function menu() {
		add_submenu_page( Plugin_Monitor_Overview_Page::SLUG, __( 'Sites', 'plugin-monitor' ), __( 'Sites', 'plugin-monitor' ), Plugin_Monitor_Roles::ACCESS, self::SLUG, array( __CLASS__, 'render' ) );
	}

	public static function render() {
		if ( ! current_user_can( Plugin_Monitor_Roles::ACCESS ) ) {
			return;
		}
		$id = (int) plugin_monitor_query_value( 'site' );
		$id ? self::one( $id ) : self::all();
	}

	private static function all() {
		require_once PLUGIN_MONITOR_DIR . 'includes/class-plugin-monitor-table.php';
		require_once PLUGIN_MONITOR_DIR . 'includes/class-plugin-monitor-sites-table.php';
		$table = new Plugin_Monitor_Sites_Table();
		$table->prepare_items();
		plugin_monitor_view(
			'list-page',
			array(
				'title'  => __( 'Sites', 'plugin-monitor' ),
				'page'   => self::SLUG,
				'search' => __( 'Search addresses', 'plugin-monitor' ),
				'table'  => $table,
			)
		);
	}

	/**
	 * @param int $id Site.
	 */
	private static function one( $id ) {
		$site = Plugin_Monitor_Site_Query::one( $id );
		if ( ! $site ) {
			wp_die( esc_html__( 'There is no such site.', 'plugin-monitor' ), '', array( 'response' => 404, 'back_link' => true ) );
		}
		plugin_monitor_view(
			'site-page',
			array(
				'site'   => $site,
				'events' => Plugin_Monitor_Event_Query::items( array( 'site' => $id, 'number' => self::EVENTS ) ),
			)
		);
	}
}

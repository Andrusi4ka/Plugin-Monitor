<?php
/**
 * Plugin Monitor → Plugins: the latest version of each and where the others
 * are still in use. Only site managers set a plugin's repository.
 *
 * @package Plugin_Monitor
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Plugin_Monitor_Plugins_Page {

	const SLUG = 'plugin-monitor-plugins';

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue' ) );
	}

	public static function menu() {
		add_submenu_page( Plugin_Monitor_Overview_Page::SLUG, __( 'Plugins', 'plugin-monitor' ), __( 'Plugins', 'plugin-monitor' ), Plugin_Monitor_Roles::ACCESS, self::SLUG, array( __CLASS__, 'render' ) );
	}

	/**
	 * @param string $hook The admin page.
	 */
	public static function enqueue( $hook ) {
		if ( false !== strpos( (string) $hook, self::SLUG ) ) {
			plugin_monitor_enqueue_script( 'unsaved' );
		}
	}

	public static function render() {
		if ( ! current_user_can( Plugin_Monitor_Roles::ACCESS ) ) {
			return;
		}
		$plugins = Plugin_Monitor_Plugins::all();
		foreach ( $plugins as $plugin ) {
			$plugin->versions = Plugin_Monitor_Plugins::versions( (int) $plugin->id );
		}
		plugin_monitor_view(
			'plugins-page',
			array(
				'plugins'    => $plugins,
				'can_manage' => current_user_can( Plugin_Monitor_Roles::MANAGE ),
			)
		);
	}
}

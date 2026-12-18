<?php
/**
 * The centre's own updates, from GitHub releases (Plugin Update Checker): a
 * release tagged "vX.Y.Z" with a plugin-monitor.zip asset shows up under
 * Plugins like any other update. It also adds "View details" and "Check for
 * updates" to the plugin's row.
 *
 * Not for a git working copy (a ".git" folder in the plugin folder): an
 * update replaces the whole folder and would wipe the work in progress.
 *
 * @package Plugin_Monitor
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Plugin_Monitor_Updates {

	const SLUG       = 'plugin-monitor';
	const REPOSITORY = 'https://github.com/Andrusi4ka/Plugin-Monitor/';

	public static function init() {
		add_action( 'plugins_loaded', array( __CLASS__, 'start' ) );
	}

	public static function start() {
		// Only where WordPress looks for updates: the admin and its cron.
		if ( ( ! is_admin() && ! wp_doing_cron() ) || self::is_working_copy() ) {
			return;
		}
		require_once PLUGIN_MONITOR_DIR . 'vendor/plugin-update-checker/plugin-update-checker.php';

		$checker = YahnisElsts\PluginUpdateChecker\v5\PucFactory::buildUpdateChecker( self::REPOSITORY, PLUGIN_MONITOR_FILE, self::SLUG );
		// The release's zip holds just the plugin, not the repository's dev files.
		$checker->getVcsApi()->enableReleaseAssets( '/plugin-monitor\.zip($|[?&#])/i' );
	}

	/**
	 * @return bool Whether the plugin folder is a git working copy.
	 */
	public static function is_working_copy() {
		/**
		 * Filters whether the plugin folder counts as a git working copy.
		 *
		 * @param bool $working_copy True when the folder holds ".git".
		 */
		return (bool) apply_filters( 'plugin_monitor_is_working_copy', file_exists( PLUGIN_MONITOR_DIR . '.git' ) );
	}
}

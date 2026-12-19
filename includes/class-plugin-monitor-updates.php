<?php
/**
 * The centre's own updates, from GitHub releases (Plugin Update Checker): a
 * release tagged "vX.Y.Z" with plugin-monitor.zip and update.json (both made
 * by .github/workflows/release.yml) shows up under Plugins like any other
 * update. It also adds "View details" and "Check for updates" to the plugin's
 * row.
 *
 * The centre reads the release's update.json, a plain file: GitHub's API allows
 * 60 requests an hour from one server, too few where many sites and plugins
 * share it ("HTTP status code: 403").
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

		$checker = YahnisElsts\PluginUpdateChecker\v5\PucFactory::buildUpdateChecker( self::REPOSITORY . 'releases/latest/download/update.json', PLUGIN_MONITOR_FILE, self::SLUG );
		// A file takes no questions: nothing about the site (its versions, its language) goes with the request.
		$checker->addQueryArgFilter( '__return_empty_array' );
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

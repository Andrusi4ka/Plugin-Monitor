<?php
/**
 * Runs when the plugin is deleted under Plugins (not on deactivation or an
 * update): removes its tables, options and scheduled tasks. The key pair goes
 * too: a centre set up again later has a new one.
 *
 * @package Plugin_Monitor
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

( function () {
	$uninstall_site = function () {
		global $wpdb;
		foreach ( array( 'events', 'installations', 'plugins', 'sites' ) as $name ) {
			$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}plugin_monitor_{$name}" ); // phpcs:ignore WordPress.DB -- the plugin's own tables.
		}
		foreach ( array( 'plugin_monitor_', '_transient_plugin_monitor_', '_transient_timeout_plugin_monitor_' ) as $prefix ) {
			$names = $wpdb->get_col( $wpdb->prepare( "SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s", $wpdb->esc_like( $prefix ) . '%' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- one-off cleanup.
			array_map( 'delete_option', $names );
		}
		wp_clear_scheduled_hook( 'plugin_monitor_cleanup' );
		wp_clear_scheduled_hook( 'plugin_monitor_releases' );
		wp_clear_scheduled_hook( 'plugin_monitor_github' );
	};

	// Plugin Update Checker's notes.
	delete_site_option( 'external_updates-plugin-monitor' );

	// Per user: the version whose "What's new" they have seen, the language, and
	// which alerts they closed.
	delete_metadata( 'user', 0, 'plugin_monitor_seen_version', '', true );
	delete_metadata( 'user', 0, 'plugin_monitor_alerts_from', '', true );
	delete_metadata( 'user', 0, 'plugin_monitor_alerts_closed', '', true );
	delete_metadata( 'user', 0, 'plugin_monitor_language', '', true );

	if ( ! is_multisite() ) {
		$uninstall_site();
		return;
	}
	foreach ( get_sites( array( 'fields' => 'ids', 'number' => 0 ) ) as $site_id ) {
		switch_to_blog( $site_id );
		$uninstall_site();
		restore_current_blog();
	}
} )();

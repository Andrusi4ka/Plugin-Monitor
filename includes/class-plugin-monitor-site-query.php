<?php
/**
 * Finds the sites a plugin is on, and tells when a site is out of contact.
 *
 * @package Plugin_Monitor
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// phpcs:disable WordPress.DB -- the plugin's own tables, their names from Plugin_Monitor_Schema::table(); values are prepared.

class Plugin_Monitor_Site_Query {

	/** Days without a signal until a site counts as out of contact. */
	const SILENT_DAYS = 7;

	/**
	 * The plugins on the sites followed (not on an ignored site), by the
	 * site's address: those still there, or also the deleted ones.
	 *
	 * @param int  $plugin  Only this plugin; 0 for all.
	 * @param bool $deleted Also those deleted.
	 * @return object[] id, plugin_id, version, available_version, status, access,
	 *                  other_access, first_seen, version_changed,
	 *                  status_changed, and of the site site_id, url, last_seen.
	 */
	public static function installations( $plugin = 0, $deleted = false ) {
		global $wpdb;
		$installations = Plugin_Monitor_Schema::table( 'installations' );
		$sites         = Plugin_Monitor_Schema::table( 'sites' );
		$where         = $wpdb->prepare( 's.status <> %s', Plugin_Monitor_Sites::STATUS_IGNORED ) . ( $deleted ? '' : " AND i.status <> 'deleted'" );
		if ( $plugin ) {
			$where .= $wpdb->prepare( ' AND i.plugin_id = %d', $plugin );
		}
		return $wpdb->get_results(
			"SELECT i.id, i.plugin_id, i.version, i.available_version, i.status, i.access, i.other_access, i.first_seen, i.version_changed, i.status_changed, s.id AS site_id, s.url, s.last_seen
			FROM {$installations} i JOIN {$sites} s ON s.id = i.site_id WHERE {$where} ORDER BY s.url"
		);
	}

	/**
	 * @param object $site Row with last_seen.
	 * @return bool
	 */
	public static function is_silent( $site ) {
		return $site->last_seen < plugin_monitor_datetime( time() - self::SILENT_DAYS * DAY_IN_SECONDS );
	}
}

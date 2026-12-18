<?php
/**
 * The history (table "events").
 *
 * @package Plugin_Monitor
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// phpcs:disable WordPress.DB -- the plugin's own table, its name from Plugin_Monitor_Schema::table(); values are prepared.

class Plugin_Monitor_Events {

	/** The types a site may report. */
	const REPORTED = array( 'installed', 'activated', 'deactivated', 'updated', 'deleted' );

	/** Who did it: a user, WordPress by itself, the centre, or not known. */
	const SOURCES = array( 'user', 'auto', 'center', 'unknown' );

	/** Deleted in pieces, so a long history never locks the table for long. */
	const BATCH = 5000;

	/**
	 * Add an event. One with the same uid from the same site is there
	 * already (a signal sent again) and stays as it is: the unique key
	 * refuses the second.
	 *
	 * @param int   $site_id Site.
	 * @param array $event   type, and optionally uid, plugin_id, old, new,
	 *                       user, source, at (Unix time).
	 */
	public static function add( $site_id, $event ) {
		global $wpdb;
		$row   = self::row( $site_id, $event );
		$quiet = $wpdb->suppress_errors( true );
		$wpdb->insert( Plugin_Monitor_Schema::table( 'events' ), $row );
		$wpdb->suppress_errors( $quiet );
	}

	/**
	 * Delete the events older than the history is kept.
	 *
	 * @param int $months Months to keep.
	 * @return int Events deleted (at most BATCH).
	 */
	public static function delete_older_than( $months ) {
		global $wpdb;
		$table  = Plugin_Monitor_Schema::table( 'events' );
		$before = plugin_monitor_datetime( strtotime( '-' . (int) $months . ' months' ) );
		return (int) $wpdb->query( $wpdb->prepare( "DELETE FROM {$table} WHERE happened_at < %s LIMIT %d", $before, self::BATCH ) );
	}

	/**
	 * @param int   $site_id Site.
	 * @param array $event   See add().
	 * @return array Columns.
	 */
	private static function row( $site_id, $event ) {
		$get = function ( $key, $default ) use ( $event ) {
			return isset( $event[ $key ] ) ? $event[ $key ] : $default;
		};
		return array(
			'uid'         => $get( 'uid', wp_generate_uuid4() ),
			'site_id'     => $site_id,
			'plugin_id'   => $get( 'plugin_id', null ),
			'type'        => $event['type'],
			'old_value'   => $get( 'old', '' ),
			'new_value'   => $get( 'new', '' ),
			'user_login'  => $get( 'user', '' ),
			'source'      => $get( 'source', 'unknown' ),
			'happened_at' => plugin_monitor_datetime( $get( 'at', null ) ),
			'received_at' => plugin_monitor_datetime(),
		);
	}
}

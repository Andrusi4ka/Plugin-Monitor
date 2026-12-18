<?php
/**
 * Which installations are behind the plugin's latest release.
 *
 * @package Plugin_Monitor
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// phpcs:disable WordPress.DB -- the plugin's own tables, their names from Plugin_Monitor_Schema::table(); values are prepared.

class Plugin_Monitor_Versions {

	const CURRENT  = 'current';
	const OUTDATED = 'outdated';
	const UNKNOWN  = 'unknown';

	/**
	 * @param string $version Version installed.
	 * @param string $latest  The latest release, '' when not known.
	 * @return string CURRENT, OUTDATED or UNKNOWN.
	 */
	public static function state( $version, $latest ) {
		if ( '' === $version || '' === $latest ) {
			return self::UNKNOWN;
		}
		return version_compare( $version, $latest, '<' ) ? self::OUTDATED : self::CURRENT;
	}

	/**
	 * A condition for the outdated installations. MySQL cannot compare
	 * versions ("1.10" comes after "1.9"), so PHP does it here for the few
	 * versions there are, and the query asks for exactly those.
	 *
	 * @param string $alias The installations table in the query.
	 * @return string SQL, ready to use.
	 */
	public static function outdated_sql( $alias ) {
		global $wpdb;
		$installations = Plugin_Monitor_Schema::table( 'installations' );
		$plugins       = Plugin_Monitor_Schema::table( 'plugins' );
		$rows          = $wpdb->get_results( "SELECT DISTINCT i.plugin_id, i.version, p.latest_version FROM {$installations} i JOIN {$plugins} p ON p.id = i.plugin_id WHERE p.latest_version <> ''" );
		$conditions    = array();
		foreach ( $rows as $row ) {
			if ( self::OUTDATED === self::state( $row->version, $row->latest_version ) ) {
				$conditions[] = $wpdb->prepare( "({$alias}.plugin_id = %d AND {$alias}.version = %s)", $row->plugin_id, $row->version );
			}
		}
		return $conditions ? '(' . implode( ' OR ', $conditions ) . ')' : '1 = 0';
	}
}

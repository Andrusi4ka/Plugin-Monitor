<?php
/**
 * The plugins followed (table "plugins"): added when a site first reports one.
 *
 * @package Plugin_Monitor
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// phpcs:disable WordPress.DB -- the plugin's own table, its name from Plugin_Monitor_Schema::table(); values are prepared.

class Plugin_Monitor_Plugins {

	/**
	 * The id of a plugin, added if it is not known yet.
	 *
	 * @param string $slug Slug.
	 * @param string $name Name as the site gives it; the first one is kept.
	 * @return int 0 when the database refused it.
	 */
	public static function id( $slug, $name ) {
		$id = self::find( $slug );
		if ( $id ) {
			return $id;
		}
		global $wpdb;
		$table = Plugin_Monitor_Schema::table( 'plugins' );
		$wpdb->query( $wpdb->prepare( "INSERT IGNORE INTO {$table} (slug, name, first_seen) VALUES (%s, %s, %s)", $slug, $name, plugin_monitor_datetime() ) );
		return self::find( $slug );
	}

	/**
	 * @return object[] Rows, by name.
	 */
	public static function all() {
		global $wpdb;
		return $wpdb->get_results( 'SELECT * FROM ' . Plugin_Monitor_Schema::table( 'plugins' ) . ' ORDER BY name' );
	}

	/**
	 * @param int $id Plugin.
	 * @return object|null Row.
	 */
	public static function get( $id ) {
		global $wpdb;
		$table = Plugin_Monitor_Schema::table( 'plugins' );
		return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", $id ) );
	}

	/**
	 * @param int   $id   Plugin.
	 * @param array $data Columns to change.
	 */
	public static function update( $id, $data ) {
		global $wpdb;
		$wpdb->update( Plugin_Monitor_Schema::table( 'plugins' ), $data, array( 'id' => $id ) );
	}

	/**
	 * How many sites run each version of a plugin, newest first.
	 *
	 * @param int $id Plugin.
	 * @return array version => sites.
	 */
	public static function versions( $id ) {
		global $wpdb;
		$table = Plugin_Monitor_Schema::table( 'installations' );
		$rows  = $wpdb->get_results( $wpdb->prepare( "SELECT version, COUNT(*) AS sites FROM {$table} WHERE plugin_id = %d AND status <> 'deleted' GROUP BY version", $id ) );
		$out   = array_map( 'intval', wp_list_pluck( $rows, 'sites', 'version' ) );
		uksort(
			$out,
			function ( $a, $b ) {
				return version_compare( (string) $b, (string) $a );
			}
		);
		return $out;
	}

	/**
	 * @param string $slug Slug.
	 * @return int 0 when unknown.
	 */
	private static function find( $slug ) {
		global $wpdb;
		$table = Plugin_Monitor_Schema::table( 'plugins' );
		return (int) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$table} WHERE slug = %s", $slug ) );
	}
}

<?php
/**
 * Finds events for the history: by site, plugin, type and text.
 *
 * @package Plugin_Monitor
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// phpcs:disable WordPress.DB -- the plugin's own tables, their names from Plugin_Monitor_Schema::table(); values are prepared.

class Plugin_Monitor_Event_Query {

	/**
	 * @param array $args site, plugin (ids), type, search (address or user),
	 *                    order, number, offset. All optional.
	 * @return object[] Rows of "events" with url and plugin_name.
	 */
	public static function items( $args = array() ) {
		global $wpdb;
		$args += array( 'order' => 'desc', 'number' => 20, 'offset' => 0 );
		$order = 'asc' === strtolower( (string) $args['order'] ) ? 'ASC' : 'DESC';
		return $wpdb->get_results( 'SELECT e.*, s.url, p.name AS plugin_name' . self::from( $args ) . " ORDER BY e.happened_at {$order}, e.id {$order}" . $wpdb->prepare( ' LIMIT %d OFFSET %d', $args['number'], $args['offset'] ) );
	}

	/**
	 * @param array $args See items().
	 * @return int
	 */
	public static function count( $args = array() ) {
		global $wpdb;
		return (int) $wpdb->get_var( 'SELECT COUNT(*)' . self::from( $args ) );
	}

	/**
	 * @param array $args See items().
	 * @return string SQL: FROM and WHERE.
	 */
	private static function from( $args ) {
		global $wpdb;
		$args += array( 'site' => 0, 'plugin' => 0, 'type' => '', 'search' => '' );
		$where = array( '1 = 1' );
		foreach ( array( 'site' => 'e.site_id = %d', 'plugin' => 'e.plugin_id = %d', 'type' => 'e.type = %s' ) as $key => $condition ) {
			if ( $args[ $key ] ) {
				$where[] = $wpdb->prepare( $condition, $args[ $key ] );
			}
		}
		if ( '' !== $args['search'] ) {
			$like    = '%' . $wpdb->esc_like( $args['search'] ) . '%';
			$where[] = $wpdb->prepare( '( s.url LIKE %s OR e.user_login LIKE %s )', $like, $like );
		}
		return ' FROM ' . Plugin_Monitor_Schema::table( 'events' ) . ' e JOIN ' . Plugin_Monitor_Schema::table( 'sites' ) . ' s ON s.id = e.site_id LEFT JOIN '
			. Plugin_Monitor_Schema::table( 'plugins' ) . ' p ON p.id = e.plugin_id WHERE ' . implode( ' AND ', $where );
	}
}

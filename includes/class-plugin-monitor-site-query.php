<?php
/**
 * Finds sites for the lists: by state, plugin and address.
 *
 * @package Plugin_Monitor
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// phpcs:disable WordPress.DB -- the plugin's own tables, their names from Plugin_Monitor_Schema::table(); values are prepared, columns from fixed lists.

class Plugin_Monitor_Site_Query {

	/** Days without a signal until a site counts as out of contact. */
	const SILENT_DAYS = 7;

	/** Days a site is marked as new. */
	const NEW_DAYS = 7;

	const STATES  = array( 'outdated', 'silent', 'access', 'new', 'ignored' );
	const ORDERBY = array( 'url', 'first_seen', 'last_seen' );

	/**
	 * @param array $args state (one of STATES), plugin (id), search, orderby,
	 *                    order, number, offset. All optional.
	 * @return object[] Rows of "sites", each with "installations".
	 */
	public static function items( $args = array() ) {
		global $wpdb;
		$args   += array( 'orderby' => 'last_seen', 'order' => 'desc', 'number' => 20, 'offset' => 0 );
		$table   = Plugin_Monitor_Schema::table( 'sites' );
		$orderby = in_array( $args['orderby'], self::ORDERBY, true ) ? $args['orderby'] : 'last_seen';
		$order   = 'asc' === strtolower( (string) $args['order'] ) ? 'ASC' : 'DESC';
		$where   = self::where( $args );
		$sites   = $wpdb->get_results( "SELECT s.* FROM {$table} s WHERE {$where} ORDER BY s.{$orderby} {$order}, s.id DESC" . $wpdb->prepare( ' LIMIT %d OFFSET %d', $args['number'], $args['offset'] ) );
		return self::with_installations( $sites );
	}

	/**
	 * @param array $args See items().
	 * @return int
	 */
	public static function count( $args = array() ) {
		global $wpdb;
		return (int) $wpdb->get_var( 'SELECT COUNT(*) FROM ' . Plugin_Monitor_Schema::table( 'sites' ) . ' s WHERE ' . self::where( $args ) );
	}

	/**
	 * @param int $id Site.
	 * @return object|null Row with "installations".
	 */
	public static function one( $id ) {
		global $wpdb;
		$table = Plugin_Monitor_Schema::table( 'sites' );
		$sites = self::with_installations( $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", $id ) ) );
		return $sites ? $sites[0] : null;
	}

	/**
	 * @param object $site Row.
	 * @return bool
	 */
	public static function is_silent( $site ) {
		return $site->last_seen < self::days_ago( self::SILENT_DAYS );
	}

	/**
	 * @param object $site Row.
	 * @return bool
	 */
	public static function is_new( $site ) {
		return $site->first_seen >= self::days_ago( self::NEW_DAYS );
	}

	/**
	 * @param array $args See items().
	 * @return string SQL.
	 */
	private static function where( $args ) {
		global $wpdb;
		$args  += array( 'state' => '', 'plugin' => 0, 'search' => '' );
		$where  = array( $wpdb->prepare( 'ignored' === $args['state'] ? 's.status = %s' : 's.status <> %s', Plugin_Monitor_Sites::STATUS_IGNORED ) );
		$having = self::installation_conditions( $args );
		if ( 'silent' === $args['state'] ) {
			$where[] = $wpdb->prepare( 's.last_seen < %s', self::days_ago( self::SILENT_DAYS ) );
		} elseif ( 'new' === $args['state'] ) {
			$where[] = $wpdb->prepare( 's.first_seen >= %s', self::days_ago( self::NEW_DAYS ) );
		}
		if ( '' !== $args['search'] ) {
			$where[] = $wpdb->prepare( 's.url LIKE %s', '%' . $wpdb->esc_like( $args['search'] ) . '%' );
		}
		if ( $having ) {
			$table   = Plugin_Monitor_Schema::table( 'installations' );
			$where[] = "EXISTS ( SELECT 1 FROM {$table} i WHERE i.site_id = s.id AND i.status <> 'deleted' AND " . implode( ' AND ', $having ) . ' )';
		}
		return implode( ' AND ', $where );
	}

	/**
	 * What one and the same installation of the site has to meet.
	 *
	 * @param array $args See items().
	 * @return string[] SQL.
	 */
	private static function installation_conditions( $args ) {
		global $wpdb;
		$out = array();
		if ( $args['plugin'] ) {
			$out[] = $wpdb->prepare( 'i.plugin_id = %d', $args['plugin'] );
		}
		if ( 'outdated' === $args['state'] ) {
			$out[] = Plugin_Monitor_Versions::outdated_sql( 'i' );
		} elseif ( 'access' === $args['state'] ) {
			$out[] = 'i.other_access > 0';
		}
		return $out;
	}

	/**
	 * @param object[] $sites Rows.
	 * @return object[] The same, each with "installations" (one query for all).
	 */
	private static function with_installations( $sites ) {
		global $wpdb;
		if ( ! $sites ) {
			return array();
		}
		$ids     = implode( ',', array_map( 'intval', wp_list_pluck( $sites, 'id' ) ) );
		$table   = Plugin_Monitor_Schema::table( 'installations' );
		$plugins = Plugin_Monitor_Schema::table( 'plugins' );
		$rows    = $wpdb->get_results( "SELECT i.*, p.name, p.slug, p.latest_version FROM {$table} i JOIN {$plugins} p ON p.id = i.plugin_id WHERE i.site_id IN ({$ids}) ORDER BY p.name" );
		foreach ( $sites as $site ) {
			$site->installations = array_values( wp_list_filter( $rows, array( 'site_id' => $site->id ) ) );
		}
		return $sites;
	}

	/**
	 * @param int $days Days.
	 * @return string As the tables store it.
	 */
	private static function days_ago( $days ) {
		return plugin_monitor_datetime( time() - $days * DAY_IN_SECONDS );
	}
}

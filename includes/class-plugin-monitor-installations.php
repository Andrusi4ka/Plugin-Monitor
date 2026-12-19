<?php
/**
 * A plugin on a site (table "installations").
 *
 * @package Plugin_Monitor
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// phpcs:disable WordPress.DB -- the plugin's own table, its name from Plugin_Monitor_Schema::table(); values are prepared.

class Plugin_Monitor_Installations {

	/**
	 * @param int $site_id   Site.
	 * @param int $plugin_id Plugin.
	 * @return object|null Row.
	 */
	public static function find( $site_id, $plugin_id ) {
		global $wpdb;
		$table = Plugin_Monitor_Schema::table( 'installations' );
		return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE site_id = %d AND plugin_id = %d", $site_id, $plugin_id ) );
	}

	/**
	 * Store a plugin's state as the site reports it.
	 *
	 * @param int         $site_id   Site.
	 * @param int         $plugin_id Plugin.
	 * @param array       $plugin    From the signal.
	 * @param object|null $before    The row so far, from find().
	 */
	public static function save( $site_id, $plugin_id, $plugin, $before ) {
		if ( $before ) {
			self::update( $before, $plugin );
		} else {
			self::add( $site_id, $plugin_id, $plugin );
		}
	}

	/**
	 * @param int   $site_id   Site.
	 * @param int   $plugin_id Plugin.
	 * @param array $plugin    From the signal.
	 */
	private static function add( $site_id, $plugin_id, $plugin ) {
		global $wpdb;
		$new = array(
			'site_id'    => $site_id,
			'plugin_id'  => $plugin_id,
			'first_seen' => plugin_monitor_datetime(),
		);
		$wpdb->insert( Plugin_Monitor_Schema::table( 'installations' ), $new + self::reported( $plugin ) );
	}

	/**
	 * @param object $before The row so far.
	 * @param array  $plugin From the signal.
	 */
	private static function update( $before, $plugin ) {
		global $wpdb;
		$data = self::reported( $plugin );
		if ( $before->version !== $plugin['version'] ) {
			$data['previous_version'] = $before->version;
			$data['version_changed']  = $data['last_seen'];
		}
		if ( $before->status !== $plugin['status'] ) {
			$data['status_changed'] = $data['last_seen'];
		}
		$wpdb->update( Plugin_Monitor_Schema::table( 'installations' ), $data, array( 'id' => $before->id ) );
	}

	/**
	 * @param array $plugin From the signal.
	 * @return array The columns every report fills.
	 */
	private static function reported( $plugin ) {
		return array(
			'version'           => $plugin['version'],
			'available_version' => isset( $plugin['available'] ) ? $plugin['available'] : '',
			'status'            => $plugin['status'],
			'access'            => wp_json_encode( (object) $plugin['access'] ),
			'other_access'      => self::other_access( $plugin['access'] ),
			'last_seen'         => plugin_monitor_datetime(),
		);
	}

	/**
	 * Users with access who are not administrators.
	 *
	 * @param array $access role => users.
	 * @return int
	 */
	private static function other_access( $access ) {
		unset( $access['administrator'] );
		return (int) array_sum( $access );
	}
}

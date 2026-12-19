<?php
/**
 * Writes a signal down: the events it reports, the state it describes, and
 * the changes the site itself did not notice (files replaced over FTP, say).
 *
 * @package Plugin_Monitor
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Plugin_Monitor_Snapshot {

	/** The event that goes with a new status. */
	const STATUS_EVENTS = array(
		'active'   => 'activated',
		'inactive' => 'deactivated',
		'deleted'  => 'deleted',
	);

	/**
	 * @param object $site   Row.
	 * @param array  $signal Signal.
	 */
	public static function apply( $site, $signal ) {
		$ids = array();
		foreach ( $signal['plugins'] as $slug => $plugin ) {
			$ids[ $slug ] = Plugin_Monitor_Plugins::id( (string) $slug, $plugin['name'] );
		}
		$ids = array_filter( $ids );
		self::events( (int) $site->id, $signal['events'], $ids );
		// An older signal that arrives late still adds its events, but the
		// state it describes is out of date.
		if ( ! Plugin_Monitor_Sites::claim( (int) $site->id, $signal['sent_at'] ) ) {
			return;
		}
		self::site( $site, $signal['site'] );
		foreach ( $ids as $slug => $id ) {
			self::plugin( (int) $site->id, $id, $signal['plugins'][ $slug ], self::types( $signal['events'], $slug ) );
			Plugin_Monitor_Plugins::describe( $id, $signal['plugins'][ $slug ] );
		}
	}

	/**
	 * @param int   $site_id Site.
	 * @param array $events  Reported.
	 * @param array $ids     slug => plugin id.
	 */
	private static function events( $site_id, $events, $ids ) {
		foreach ( $events as $event ) {
			if ( isset( $ids[ $event['slug'] ] ) ) {
				Plugin_Monitor_Events::add( $site_id, array( 'plugin_id' => $ids[ $event['slug'] ] ) + $event );
			}
		}
	}

	/**
	 * @param object $site Row so far.
	 * @param array  $now  The site as reported.
	 */
	private static function site( $site, $now ) {
		$types = array( 'wp_version' => 'wp_changed', 'php_version' => 'php_changed' );
		foreach ( $types as $field => $type ) {
			if ( '' !== $site->$field && '' !== $now[ $field ] && $site->$field !== $now[ $field ] ) {
				Plugin_Monitor_Events::add( (int) $site->id, array( 'type' => $type, 'old' => $site->$field, 'new' => $now[ $field ] ) );
			}
		}
		Plugin_Monitor_Sites::update( (int) $site->id, $now + array( 'last_seen' => plugin_monitor_datetime() ) );
	}

	/**
	 * @param int      $site_id   Site.
	 * @param int      $plugin_id Plugin.
	 * @param array    $plugin    The plugin as reported.
	 * @param string[] $reported  Types of the events the site sent about it.
	 */
	private static function plugin( $site_id, $plugin_id, $plugin, $reported ) {
		$before = Plugin_Monitor_Installations::find( $site_id, $plugin_id );
		foreach ( self::unreported( $before, $plugin, $reported ) as $event ) {
			Plugin_Monitor_Events::add( $site_id, array( 'plugin_id' => $plugin_id ) + $event );
		}
		Plugin_Monitor_Installations::save( $site_id, $plugin_id, $plugin, $before );
	}

	/**
	 * What changed since the last signal without an event that says so.
	 *
	 * @param object|null $before   Row so far.
	 * @param array       $plugin   The plugin as reported.
	 * @param string[]    $reported Types of the events sent about it.
	 * @return array[] Events.
	 */
	private static function unreported( $before, $plugin, $reported ) {
		if ( ! $before ) {
			return $reported ? array() : array( array( 'type' => 'found', 'new' => $plugin['version'] ) );
		}
		$events = array();
		if ( $before->version !== $plugin['version'] && ! in_array( 'updated', $reported, true ) ) {
			$events[] = array( 'type' => 'updated', 'old' => $before->version, 'new' => $plugin['version'] );
		}
		$type = self::STATUS_EVENTS[ $plugin['status'] ];
		if ( $before->status !== $plugin['status'] && ! in_array( $type, $reported, true ) ) {
			$events[] = array( 'type' => $type, 'new' => $plugin['version'] );
		}
		return $events;
	}

	/**
	 * @param array[] $events Reported.
	 * @param string  $slug   Plugin.
	 * @return string[]
	 */
	private static function types( $events, $slug ) {
		return wp_list_pluck( wp_list_filter( $events, array( 'slug' => $slug ) ), 'type' );
	}
}

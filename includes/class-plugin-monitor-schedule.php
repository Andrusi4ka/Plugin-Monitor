<?php
/**
 * Tasks that run once a day: scheduled while the plugin is active, taken
 * away when it is deactivated.
 *
 * @package Plugin_Monitor
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Plugin_Monitor_Schedule {

	/** @var array hook => seconds until its first run. */
	private static $delays = array();

	public static function init() {
		add_action( 'admin_init', array( __CLASS__, 'schedule' ) );
		register_deactivation_hook( PLUGIN_MONITOR_FILE, array( __CLASS__, 'unschedule' ) );
	}

	/**
	 * @param string   $hook  The task's hook.
	 * @param callable $task  What it does.
	 * @param int      $delay Seconds until the first run.
	 */
	public static function daily( $hook, $task, $delay ) {
		self::$delays[ $hook ] = $delay;
		add_action( $hook, $task );
	}

	public static function schedule() {
		foreach ( self::$delays as $hook => $delay ) {
			if ( ! wp_next_scheduled( $hook ) ) {
				wp_schedule_event( time() + $delay, 'daily', $hook );
			}
		}
	}

	public static function unschedule() {
		array_map( 'wp_clear_scheduled_hook', array_keys( self::$delays ) );
	}
}

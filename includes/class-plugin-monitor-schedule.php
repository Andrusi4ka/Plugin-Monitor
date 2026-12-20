<?php
/**
 * Tasks that run by themselves, again and again: scheduled while the plugin is active, taken
 * away when it is deactivated.
 *
 * @package Plugin_Monitor
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Plugin_Monitor_Schedule {

	/** @var array[] hook => seconds until its first run, how often (as wp_schedule_event() names it). */
	private static $tasks = array();

	public static function init() {
		add_action( 'admin_init', array( __CLASS__, 'schedule' ) );
		register_deactivation_hook( PLUGIN_MONITOR_FILE, array( __CLASS__, 'unschedule' ) );
	}

	/**
	 * @param string   $hook       The task's hook.
	 * @param callable $task       What it does.
	 * @param int      $delay      Seconds until the first run.
	 * @param string   $recurrence How often.
	 */
	public static function add( $hook, $task, $delay, $recurrence ) {
		self::$tasks[ $hook ] = array( $delay, $recurrence );
		add_action( $hook, $task );
	}

	public static function schedule() {
		foreach ( self::$tasks as $hook => list( $delay, $recurrence ) ) {
			if ( ! wp_next_scheduled( $hook ) ) {
				wp_schedule_event( time() + $delay, $recurrence, $hook );
			}
		}
	}

	public static function unschedule() {
		array_map( 'wp_clear_scheduled_hook', array_keys( self::$tasks ) );
	}
}

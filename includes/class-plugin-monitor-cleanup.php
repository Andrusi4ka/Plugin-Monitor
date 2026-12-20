<?php
/**
 * Once a day: deletes the events older than the history is kept.
 *
 * @package Plugin_Monitor
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Plugin_Monitor_Cleanup {

	const HOOK = 'plugin_monitor_cleanup';

	/** At most this many pieces a day, so one run never takes long. */
	const ROUNDS = 20;

	public static function init() {
		Plugin_Monitor_Schedule::add( self::HOOK, array( __CLASS__, 'run' ), HOUR_IN_SECONDS, 'daily' );
	}

	public static function run() {
		$months = Plugin_Monitor_Settings::retention();
		for ( $round = 0; $round < self::ROUNDS; $round++ ) {
			if ( Plugin_Monitor_Events::delete_older_than( $months ) < Plugin_Monitor_Events::BATCH ) {
				return;
			}
		}
	}
}

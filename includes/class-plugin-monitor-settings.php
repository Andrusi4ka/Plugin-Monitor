<?php
/**
 * Small settings that are not roles: how long the history is kept.
 *
 * @package Plugin_Monitor
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Plugin_Monitor_Settings {

	const RETENTION         = 'plugin_monitor_retention';
	const RETENTION_DEFAULT = 12;
	const RETENTION_MAX     = 120;

	/**
	 * @return int Months the events are kept.
	 */
	public static function retention() {
		return self::sanitize_retention( get_option( self::RETENTION, self::RETENTION_DEFAULT ) );
	}

	/**
	 * @param mixed $value Posted or saved.
	 * @return int 1 to RETENTION_MAX; the default for anything else.
	 */
	public static function sanitize_retention( $value ) {
		$months = is_numeric( $value ) ? (int) $value : 0;
		return $months < 1 ? self::RETENTION_DEFAULT : min( $months, self::RETENTION_MAX );
	}
}

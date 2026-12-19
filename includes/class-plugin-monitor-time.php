<?php
/**
 * Moments as the pages show them.
 *
 * @package Plugin_Monitor
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Plugin_Monitor_Time {

	/**
	 * A time as HTML: how long ago, the exact moment in the tooltip.
	 *
	 * @param string|null $datetime From a table (UTC).
	 * @return string Safe HTML.
	 */
	public static function ago( $datetime ) {
		if ( ! $datetime ) {
			return '—';
		}
		$time = strtotime( $datetime . ' UTC' );
		return '<time datetime="' . esc_attr( gmdate( 'c', $time ) ) . '" title="' . esc_attr( self::moment( $datetime ) ) . '">' . esc_html( self::since( time() - $time ) ) . '</time>';
	}

	/**
	 * A day as HTML: the date, the exact moment in the tooltip.
	 *
	 * @param string|null $datetime From a table (UTC).
	 * @return string Safe HTML.
	 */
	public static function day( $datetime ) {
		if ( ! $datetime ) {
			return '—';
		}
		$time   = strtotime( $datetime . ' UTC' );
		$format = '' === Plugin_Monitor_Language::chosen()
			? get_option( 'date_format' )
			/* translators: a date in numbers, see php.net/datetime.format. */
			: __( 'Y-m-d', 'plugin-monitor' );
		return '<time datetime="' . esc_attr( gmdate( 'c', $time ) ) . '" title="' . esc_attr( self::moment( $datetime ) ) . '">' . esc_html( wp_date( $format, $time ) ) . '</time>';
	}

	/**
	 * In this site's time zone. WordPress's own format has the names of months
	 * in WordPress's language, so a language chosen here brings its own.
	 *
	 * @param string $datetime From a table (UTC).
	 * @return string
	 */
	public static function moment( $datetime ) {
		$format = '' === Plugin_Monitor_Language::chosen()
			? get_option( 'date_format' ) . ' ' . get_option( 'time_format' )
			/* translators: date and time in numbers, see php.net/datetime.format. */
			: __( 'Y-m-d H:i', 'plugin-monitor' );
		return wp_date( $format, strtotime( $datetime . ' UTC' ) );
	}

	/**
	 * @param int $seconds Passed since.
	 * @return string E.g. "2 hours ago".
	 */
	private static function since( $seconds ) {
		$seconds = max( 1, $seconds );
		foreach ( self::units() as $length => $words ) {
			if ( $seconds >= $length ) {
				break;
			}
		}
		$number = (int) floor( $seconds / $length );
		return sprintf( translate_nooped_plural( $words, $number, 'plugin-monitor' ), number_format_i18n( $number ) );
	}

	/**
	 * @return array Seconds => words, the longest first.
	 */
	private static function units() {
		return array(
			YEAR_IN_SECONDS   => _n_noop( '%s year ago', '%s years ago', 'plugin-monitor' ),
			MONTH_IN_SECONDS  => _n_noop( '%s month ago', '%s months ago', 'plugin-monitor' ),
			WEEK_IN_SECONDS   => _n_noop( '%s week ago', '%s weeks ago', 'plugin-monitor' ),
			DAY_IN_SECONDS    => _n_noop( '%s day ago', '%s days ago', 'plugin-monitor' ),
			HOUR_IN_SECONDS   => _n_noop( '%s hour ago', '%s hours ago', 'plugin-monitor' ),
			MINUTE_IN_SECONDS => _n_noop( '%s minute ago', '%s minutes ago', 'plugin-monitor' ),
			1                 => _n_noop( '%s second ago', '%s seconds ago', 'plugin-monitor' ),
		);
	}
}

<?php
/**
 * The few words WordPress itself writes next to a list ("4 items", "1 of 3"),
 * in the language chosen for the plugin.
 *
 * @package Plugin_Monitor
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Plugin_Monitor_Paging_Texts {

	/**
	 * @param callable $show Writes the numbers.
	 */
	public static function around( $show ) {
		if ( '' === Plugin_Monitor_Language::chosen() ) {
			$show();
			return;
		}
		add_filter( 'gettext_default', array( __CLASS__, 'none' ), 10, 2 );
		add_filter( 'ngettext_default', array( __CLASS__, 'items' ), 10, 4 );
		add_filter( 'gettext_with_context_default', array( __CLASS__, 'page' ), 10, 2 );
		$show();
		remove_filter( 'gettext_default', array( __CLASS__, 'none' ) );
		remove_filter( 'ngettext_default', array( __CLASS__, 'items' ) );
		remove_filter( 'gettext_with_context_default', array( __CLASS__, 'page' ) );
	}

	/**
	 * @param string $translation WordPress's.
	 * @param string $text        English.
	 * @return string
	 */
	public static function none( $translation, $text ) {
		return '0 items' === $text ? str_replace( '%s', '0', self::words( 0 ) ) : $translation;
	}

	/**
	 * @param string $translation WordPress's.
	 * @param string $single      English, for one.
	 * @param string $plural      English, for more.
	 * @param int    $number      How many.
	 * @return string
	 */
	public static function items( $translation, $single, $plural, $number ) {
		return '%s item' === $single ? self::words( $number ) : $translation;
	}

	/**
	 * @param string $translation WordPress's.
	 * @param string $text        English.
	 * @return string
	 */
	public static function page( $translation, $text ) {
		/* translators: 1: page, 2: number of pages. */
		return '%1$s of %2$s' === $text ? __( '%1$s of %2$s', 'plugin-monitor' ) : $translation;
	}

	/**
	 * @param int $number How many.
	 * @return string
	 */
	private static function words( $number ) {
		/* translators: %s: number. */
		return _n( '%s item', '%s items', $number, 'plugin-monitor' );
	}
}

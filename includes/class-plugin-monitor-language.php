<?php
/**
 * The plugin's own language. Each user chooses theirs under Settings; without
 * a choice it is the one WordPress has for them.
 *
 * Another language: languages/plugin-monitor-{locale}.l10n.php and a line in
 * names().
 *
 * @package Plugin_Monitor
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Plugin_Monitor_Language {

	/** The field's name and the user meta that holds the choice. */
	const KEY = 'plugin_monitor_language';

	public static function init() {
		add_action( 'init', array( __CLASS__, 'load' ) );
		add_filter( 'pre_update_option_' . self::KEY, array( __CLASS__, 'remember' ), 10, 2 );
	}

	/**
	 * @return array Locale => its own name for itself.
	 */
	public static function names() {
		return array(
			'en' => 'English',
			'uk' => 'Українська',
		);
	}

	/**
	 * @return string Locale the current user chose, '' for WordPress's.
	 */
	public static function chosen() {
		return self::sanitize( get_user_meta( get_current_user_id(), self::KEY, true ) );
	}

	/**
	 * @param mixed $value Posted or saved.
	 * @return string One of names(), '' for anything else.
	 */
	public static function sanitize( $value ) {
		return is_string( $value ) && isset( self::names()[ $value ] ) ? $value : '';
	}

	/**
	 * @return string The language the plugin speaks to the current user: the
	 *                one chosen, else WordPress's if known, else 'en'.
	 */
	public static function current() {
		$chosen = self::chosen();
		$wanted = '' === $chosen ? self::sanitize( determine_locale() ) : $chosen;
		return '' === $wanted ? 'en' : $wanted;
	}

	/**
	 * Load the translation, for the admin only. English is in the code.
	 */
	public static function load() {
		$file = PLUGIN_MONITOR_DIR . 'languages/plugin-monitor-' . self::current();
		if ( is_admin() && file_exists( $file . '.l10n.php' ) ) {
			// Given under the name of a .mo file, WordPress takes the .l10n.php.
			load_textdomain( 'plugin-monitor', $file . '.mo', determine_locale() );
		}
	}

	/**
	 * Settings are saved for the whole site, a language belongs to a user: keep
	 * it there. Returning the old value leaves the site's options untouched.
	 *
	 * @param string $value Chosen, sanitized.
	 * @param mixed  $old   The option's value.
	 * @return mixed
	 */
	public static function remember( $value, $old ) {
		update_user_meta( get_current_user_id(), self::KEY, $value );
		return $old;
	}
}

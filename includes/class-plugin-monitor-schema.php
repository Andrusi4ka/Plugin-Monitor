<?php
/**
 * The plugin's four tables. Created and changed by dbDelta() whenever the
 * stored schema version is not the current one, so an update through
 * WordPress (which runs no activation hook) is covered too.
 *
 * @package Plugin_Monitor
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Plugin_Monitor_Schema {

	const VERSION = '9';

	/**
	 * Until version 4 the centre looked up each plugin's latest release on
	 * GitHub. Its column "repository" stays: beacon 1.2.0 fills it now.
	 */
	const GITHUB_COLUMNS = array( 'latest_version', 'latest_checked' );
	const GITHUB_HOOK    = 'plugin_monitor_github';
	const OPTION  = 'plugin_monitor_db_version';
	const TABLES  = array( 'sites', 'plugins', 'installations', 'events' );

	public static function init() {
		add_action( 'plugins_loaded', array( __CLASS__, 'maybe_upgrade' ) );
	}

	/**
	 * @param string $name One of TABLES.
	 * @return string The table's full name.
	 */
	public static function table( $name ) {
		global $wpdb;
		return $wpdb->prefix . 'plugin_monitor_' . $name;
	}

	public static function maybe_upgrade() {
		if ( self::VERSION === get_option( self::OPTION ) ) {
			return;
		}
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		dbDelta( array( self::sites(), self::plugins(), self::installations(), self::events() ) );
		self::drop_names();
		self::drop_github();
		// Remembered only once the tables are there: otherwise tried again.
		if ( self::is_installed() ) {
			update_option( self::OPTION, self::VERSION );
		}
	}

	/**
	 * Until version 2 the events held user names: erase them.
	 */
	private static function drop_names() {
		global $wpdb;
		$table = self::table( 'events' );
		if ( in_array( 'user_login', $wpdb->get_col( "DESCRIBE {$table}" ), true ) ) { // phpcs:ignore WordPress.DB -- own table name.
			$wpdb->query( "ALTER TABLE {$table} DROP COLUMN user_login" ); // phpcs:ignore WordPress.DB -- own table name.
		}
	}

	/**
	 * Until version 4 the centre asked GitHub's API for each plugin's latest
	 * release. Its columns are gone; "released" (Plugin_Monitor_Releases)
	 * comes from a plain file.
	 */
	private static function drop_github() {
		global $wpdb;
		$table   = self::table( 'plugins' );
		$columns = array_intersect( self::GITHUB_COLUMNS, $wpdb->get_col( "DESCRIBE {$table}" ) ); // phpcs:ignore WordPress.DB -- own table name.
		foreach ( $columns as $column ) {
			$wpdb->query( "ALTER TABLE {$table} DROP COLUMN {$column}" ); // phpcs:ignore WordPress.DB -- own table name, a column from a fixed list.
		}
		wp_clear_scheduled_hook( self::GITHUB_HOOK );
	}

	/**
	 * @return bool Whether every table exists.
	 */
	public static function is_installed() {
		global $wpdb;
		foreach ( self::TABLES as $name ) {
			// Not SHOW TABLES: it does not list temporary tables (the tests').
			$wpdb->suppress_errors( true );
			$columns = $wpdb->get_results( 'DESCRIBE ' . self::table( $name ) ); // phpcs:ignore WordPress.DB -- own table name.
			$wpdb->suppress_errors( false );
			if ( ! $columns ) {
				return false;
			}
		}
		return true;
	}

	/**
	 * A site that reports. token_hash: SHA-256 of the token the site made
	 * for itself; signal_at: when the newest signal taken in was sent (ms).
	 */
	private static function sites() {
		global $wpdb;
		return 'CREATE TABLE ' . self::table( 'sites' ) . " (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			uid char(36) NOT NULL,
			token_hash char(64) NOT NULL,
			url varchar(255) NOT NULL,
			wp_version varchar(50) NOT NULL DEFAULT '',
			php_version varchar(50) NOT NULL DEFAULT '',
			environment varchar(20) NOT NULL DEFAULT '',
			status varchar(20) NOT NULL DEFAULT 'followed',
			signal_at bigint(20) unsigned NOT NULL DEFAULT 0,
			first_seen datetime NOT NULL,
			last_seen datetime NOT NULL,
			PRIMARY KEY  (id),
			UNIQUE KEY uid (uid),
			KEY url (url(191)),
			KEY status_seen (status,last_seen)
		) {$wpdb->get_charset_collate()};";
	}

	/**
	 * A plugin of one's own, as the sites report it. From beacon 1.2.0 on also
	 * what it says of itself: description, author (its main file), repository,
	 * requires, requires_php, tested and changelog (JSON; its readme.txt) and
	 * screenshots (JSON; the pictures of its README.md), as the site with the
	 * newest version (info_version) gave them. released: the version of its
	 * latest release on GitHub (Plugin_Monitor_Releases).
	 */
	private static function plugins() {
		global $wpdb;
		return 'CREATE TABLE ' . self::table( 'plugins' ) . " (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			slug varchar(100) NOT NULL,
			name varchar(191) NOT NULL DEFAULT '',
			description varchar(1000) NOT NULL DEFAULT '',
			author varchar(191) NOT NULL DEFAULT '',
			repository varchar(191) NOT NULL DEFAULT '',
			requires varchar(50) NOT NULL DEFAULT '',
			requires_php varchar(50) NOT NULL DEFAULT '',
			tested varchar(50) NOT NULL DEFAULT '',
			changelog text,
			screenshots text,
			info_version varchar(50) NOT NULL DEFAULT '',
			released varchar(50) NOT NULL DEFAULT '',
			first_seen datetime NOT NULL,
			PRIMARY KEY  (id),
			UNIQUE KEY slug (slug)
		) {$wpdb->get_charset_collate()};";
	}

	/**
	 * A plugin on a site. access: users who may use it per role (JSON);
	 * other_access: how many of them are not administrators; available_version:
	 * the newer version WordPress on the site offers to update to (beacon 1.2.0).
	 */
	private static function installations() {
		global $wpdb;
		return 'CREATE TABLE ' . self::table( 'installations' ) . " (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			site_id bigint(20) unsigned NOT NULL,
			plugin_id bigint(20) unsigned NOT NULL,
			version varchar(50) NOT NULL DEFAULT '',
			previous_version varchar(50) NOT NULL DEFAULT '',
			available_version varchar(50) NOT NULL DEFAULT '',
			status varchar(20) NOT NULL DEFAULT '',
			access text NOT NULL,
			other_access int(10) unsigned NOT NULL DEFAULT 0,
			first_seen datetime NOT NULL,
			last_seen datetime NOT NULL,
			status_changed datetime DEFAULT NULL,
			version_changed datetime DEFAULT NULL,
			PRIMARY KEY  (id),
			UNIQUE KEY site_plugin (site_id,plugin_id),
			KEY plugin_version (plugin_id,version)
		) {$wpdb->get_charset_collate()};";
	}

	/**
	 * What happened. uid comes from the site, so a signal sent twice adds
	 * nothing; source says what did it: user, auto, center or
	 * unknown; of a user only the role is kept.
	 */
	private static function events() {
		global $wpdb;
		return 'CREATE TABLE ' . self::table( 'events' ) . " (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			uid char(36) NOT NULL,
			site_id bigint(20) unsigned NOT NULL,
			plugin_id bigint(20) unsigned DEFAULT NULL,
			type varchar(30) NOT NULL,
			old_value varchar(255) NOT NULL DEFAULT '',
			new_value varchar(255) NOT NULL DEFAULT '',
			user_role varchar(60) NOT NULL DEFAULT '',
			source varchar(20) NOT NULL DEFAULT 'unknown',
			happened_at datetime NOT NULL,
			received_at datetime NOT NULL,
			PRIMARY KEY  (id),
			UNIQUE KEY site_uid (site_id,uid),
			KEY happened_at (happened_at),
			KEY plugin_id (plugin_id),
			KEY type (type)
		) {$wpdb->get_charset_collate()};";
	}
}

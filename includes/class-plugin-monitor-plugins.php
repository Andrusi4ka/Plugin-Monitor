<?php
/**
 * The plugins followed (table "plugins"): added when a site first reports one.
 *
 * @package Plugin_Monitor
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// phpcs:disable WordPress.DB -- the plugin's own table, its name from Plugin_Monitor_Schema::table(); values are prepared.

class Plugin_Monitor_Plugins {

	/**
	 * The id of a plugin, added if it is not known yet.
	 *
	 * @param string $slug Slug.
	 * @param string $name Name as the site gives it; a newer version may change it (describe()).
	 * @return int 0 when the database refused it.
	 */
	public static function id( $slug, $name ) {
		$id = self::find( $slug );
		if ( $id ) {
			return $id;
		}
		global $wpdb;
		$table = Plugin_Monitor_Schema::table( 'plugins' );
		$wpdb->query( $wpdb->prepare( "INSERT IGNORE INTO {$table} (slug, name, first_seen) VALUES (%s, %s, %s)", $slug, $name, plugin_monitor_datetime() ) );
		return self::find( $slug );
	}

	/**
	 * @return object[] Rows, by name.
	 */
	public static function all() {
		global $wpdb;
		return $wpdb->get_results( 'SELECT * FROM ' . Plugin_Monitor_Schema::table( 'plugins' ) . ' ORDER BY name' );
	}

	/**
	 * The plugins as the Overview shows them, by name.
	 *
	 * @param string $search Part of the name; '' for all.
	 * @return object[] Rows, each with what release() adds.
	 */
	public static function cards( $search = '' ) {
		global $wpdb;
		$table         = Plugin_Monitor_Schema::table( 'plugins' );
		$plugins       = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$table} WHERE name LIKE %s ORDER BY name", '%' . $wpdb->esc_like( $search ) . '%' ) );
		$installations = Plugin_Monitor_Site_Query::installations();
		foreach ( $plugins as $plugin ) {
			self::release( $plugin, wp_list_filter( $installations, array( 'plugin_id' => $plugin->id ) ) );
		}
		return $plugins;
	}

	/**
	 * Add to a plugin on how many sites it is (sites), its newest version
	 * (latest) and on how many sites an older one runs (outdated).
	 *
	 * The newest version is the highest one of its latest release on GitHub
	 * (Plugin_Monitor_Releases), of those the sites run and of those WordPress
	 * offers there (beacon 1.2.0 or later).
	 *
	 * @param object   $plugin        Row.
	 * @param object[] $installations Its own, from Plugin_Monitor_Site_Query::installations().
	 */
	public static function release( $plugin, $installations ) {
		$latest = $plugin->released;
		foreach ( $installations as $installation ) {
			foreach ( array( $installation->version, $installation->available_version ) as $version ) {
				$latest = version_compare( $version, $latest, '>' ) ? $version : $latest;
			}
		}
		$outdated = 0;
		foreach ( $installations as $installation ) {
			$outdated += (int) self::is_outdated( $installation, $latest );
		}
		$plugin->sites    = count( $installations );
		$plugin->latest   = $latest;
		$plugin->outdated = $outdated;
	}

	/**
	 * @param object $installation Row with version.
	 * @param string $latest       release()'s.
	 * @return bool
	 */
	public static function is_outdated( $installation, $latest ) {
		return version_compare( $installation->version, $latest, '<' );
	}

	/**
	 * @param int $id Plugin.
	 * @return object|null Row.
	 */
	public static function get( $id ) {
		global $wpdb;
		$table = Plugin_Monitor_Schema::table( 'plugins' );
		return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", $id ) );
	}

	/** What a plugin says of itself, as Plugin_Monitor_Signal_Items::about() gives it. */
	const ABOUT = array( 'description', 'author', 'repository', 'requires', 'requires_php', 'tested', 'changelog', 'screenshots' );

	/** A plugin's icon in its repository. */
	const ICON = 'docs/icon.svg';

	/**
	 * Keep what a plugin says of itself as the site with its newest version
	 * tells it: a release may change it.
	 *
	 * @param int   $id     Plugin.
	 * @param array $plugin From the signal.
	 */
	public static function describe( $id, $plugin ) {
		$now = array_intersect_key( $plugin, array_flip( self::ABOUT ) );
		if ( 'deleted' === $plugin['status'] || ! array_filter( $now ) ) {
			return; // Beacon before 1.2.0, or nothing left to read.
		}
		$row = self::get( $id );
		if ( ! $row || version_compare( $plugin['version'], $row->info_version, '<' ) ) {
			return;
		}
		// Renamed by a release; its slug stays. Without a name the signal has the slug there.
		if ( $plugin['name'] !== $row->slug ) {
			$now['name'] = $plugin['name'];
		}
		$now['changelog']    = wp_json_encode( $now['changelog'] );
		$now['screenshots']  = wp_json_encode( $now['screenshots'] );
		$now['info_version'] = $plugin['version'];
		$before              = array_intersect_key( (array) $row, $now );
		ksort( $now );
		ksort( $before );
		if ( $before !== $now ) {
			self::update( $id, $now );
		}
	}

	/**
	 * @param object $plugin Row.
	 * @return array[] Its changelog: version, notes; newest first.
	 */
	public static function changelog( $plugin ) {
		$changelog = json_decode( (string) $plugin->changelog, true );
		return is_array( $changelog ) ? $changelog : array();
	}

	/**
	 * Its README's pictures where GitHub serves them, as they were in the
	 * release that told them. Only a public repository shows them.
	 *
	 * @param object $plugin Row.
	 * @return array[] url, caption.
	 */
	public static function screenshots( $plugin ) {
		$list = json_decode( (string) $plugin->screenshots, true );
		$out  = array();
		if ( ! is_array( $list ) || '' === self::file_url( $plugin, '' ) ) {
			return $out;
		}
		foreach ( $list as $shot ) {
			$out[] = array(
				'url'     => self::file_url( $plugin, $shot['path'] ),
				'caption' => $shot['caption'],
			);
		}
		return $out;
	}

	/**
	 * Where its icon is, if it has one: no site tells that, the browser
	 * finds out (assets/js/icons.js).
	 *
	 * @param object $plugin Row.
	 * @return string '' when its repository is not known.
	 */
	public static function icon( $plugin ) {
		return self::file_url( $plugin, self::ICON );
	}

	/**
	 * @param object $plugin Row.
	 * @param string $path   File in its repository.
	 * @return string Where GitHub serves it, as it was in the release that told of the plugin; '' when not known.
	 */
	private static function file_url( $plugin, $path ) {
		if ( '' === (string) $plugin->repository || '' === (string) $plugin->info_version ) {
			return '';
		}
		$path = implode( '/', array_map( 'rawurlencode', explode( '/', $path ) ) );
		return 'https://raw.githubusercontent.com/' . $plugin->repository . '/v' . rawurlencode( $plugin->info_version ) . '/' . $path;
	}

	/**
	 * @param int   $id   Plugin.
	 * @param array $data Columns to change.
	 */
	public static function update( $id, $data ) {
		global $wpdb;
		$wpdb->update( Plugin_Monitor_Schema::table( 'plugins' ), $data, array( 'id' => $id ) );
	}

	/**
	 * @param string $slug Slug.
	 * @return int 0 when unknown.
	 */
	private static function find( $slug ) {
		global $wpdb;
		$table = Plugin_Monitor_Schema::table( 'plugins' );
		return (int) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$table} WHERE slug = %s", $slug ) );
	}
}

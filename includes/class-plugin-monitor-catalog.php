<?php
/**
 * Finds our plugins on GitHub, so one is here from its first release on,
 * before any site has it. One request to GitHub's API lists the account's
 * public repositories; one whose latest release has an update.json is a
 * plugin. A site that reports the plugin later finds it here by its slug.
 *
 * @package Plugin_Monitor
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Plugin_Monitor_Catalog {

	/** Repositories that are no known plugin: name => when last pushed to, when last looked at. */
	const OPTION = 'plugin_monitor_catalog';

	/** Up to 100 repositories, about 7 KB each. */
	const MAX_SIZE = 2 * MB_IN_BYTES;

	/** Seconds one run may take; another goes on from there a minute later. */
	const MAX_TIME = 20;

	/**
	 * Add the plugins that are new on GitHub.
	 */
	public static function run() {
		$repositories = self::repositories();
		$seen         = get_option( self::OPTION );
		$seen         = array_intersect_key( is_array( $seen ) ? $seen : array(), $repositories );
		$end          = time() + self::MAX_TIME;
		foreach ( array_diff_key( $repositories, self::known() ) as $repository => $pushed ) {
			if ( isset( $seen[ $repository ] ) && self::is_settled( $seen[ $repository ], $pushed ) ) {
				continue;
			}
			if ( time() >= $end ) {
				wp_schedule_single_event( time() + MINUTE_IN_SECONDS, Plugin_Monitor_Releases::HOOK );
				break;
			}
			if ( ! self::look( $repository ) ) {
				break; // GitHub cannot be reached: the next run tries again.
			}
			$seen[ $repository ] = array( $pushed, time() );
		}
		if ( $repositories ) {
			update_option( self::OPTION, $seen, false );
		}
	}

	/**
	 * Whether a repository looked at before can be left out this time: nothing
	 * was pushed since, its release (made a little after the push) had an hour
	 * to appear, and it was looked at within a day.
	 *
	 * @param array $seen   When it was last pushed to then, when it was looked at.
	 * @param int   $pushed When it was last pushed to.
	 * @return bool
	 */
	private static function is_settled( $seen, $pushed ) {
		list( $pushed_then, $looked ) = $seen;
		return $pushed_then === $pushed && $looked >= $pushed + HOUR_IN_SECONDS && $looked > time() - DAY_IN_SECONDS;
	}

	/**
	 * The account's public repositories, the last pushed to first.
	 *
	 * @return int[] owner/name => when last pushed to; none when GitHub does not tell.
	 */
	private static function repositories() {
		$response = Plugin_Monitor_Releases::get( 'https://api.github.com/users/' . self::owner() . '/repos?per_page=100&sort=pushed', self::MAX_SIZE );
		$list     = 200 === (int) wp_remote_retrieve_response_code( $response ) ? json_decode( wp_remote_retrieve_body( $response ), true ) : null;
		$out      = array();
		foreach ( is_array( $list ) ? array_filter( $list, 'is_array' ) : array() as $row ) {
			$name = isset( $row['full_name'] ) && is_string( $row['full_name'] ) ? $row['full_name'] : '';
			if ( empty( $row['fork'] ) && preg_match( '#\A[A-Za-z0-9_.-]+/[A-Za-z0-9_.-]+\z#', $name ) ) {
				$out[ $name ] = isset( $row['pushed_at'] ) ? (int) strtotime( (string) $row['pushed_at'] ) : 0;
			}
		}
		return $out;
	}

	/**
	 * @return string The centre's own GitHub account.
	 */
	private static function owner() {
		return basename( dirname( Plugin_Monitor_Updates::REPOSITORY ) );
	}

	/**
	 * Repositories not to look at: those of the plugins here, and the centre's own.
	 *
	 * @return array owner/name => anything.
	 */
	private static function known() {
		$known   = wp_list_pluck( Plugin_Monitor_Plugins::all(), 'repository' );
		$known[] = self::owner() . '/' . basename( Plugin_Monitor_Updates::REPOSITORY );
		return array_flip( array_filter( $known ) );
	}

	/**
	 * Add the plugin of a repository, if it has one.
	 *
	 * @param string $repository owner/name.
	 * @return bool False when GitHub could not be reached.
	 */
	private static function look( $repository ) {
		$response = Plugin_Monitor_Releases::get( Plugin_Monitor_Releases::file_url( (object) compact( 'repository' ), 'update.json' ) );
		if ( is_wp_error( $response ) ) {
			return false;
		}
		$release = Plugin_Monitor_Releases::parse( $response );
		$slug    = $release ? self::slug( $release ) : '';
		if ( '' === $slug ) {
			return true;
		}
		$plugin = Plugin_Monitor_Plugins::get( Plugin_Monitor_Plugins::id( $slug, Plugin_Monitor_Signal::text( $release, 'name', 191 ) ) );
		// A plugin a site reported has its repository from there, if it is ours.
		if ( $plugin && '' === Plugin_Monitor_Releases::file_url( $plugin, '' ) ) {
			Plugin_Monitor_Plugins::update( $plugin->id, array( 'repository' => $repository ) );
			$plugin->repository = $repository;
		}
		if ( $plugin && $repository === $plugin->repository ) {
			Plugin_Monitor_Releases::take( $plugin, $release );
		}
		return true;
	}

	/**
	 * The plugin's slug: told by update.json, else the name of its zip. A zip
	 * with the version in its name tells none: a wrong slug would show the
	 * plugin twice once a site reports it.
	 *
	 * @param array $release The release's update.json.
	 * @return string '' when it tells none.
	 */
	private static function slug( $release ) {
		$slug = isset( $release['slug'] ) ? $release['slug'] : '';
		if ( '' === $slug && isset( $release['download_url'] ) && is_string( $release['download_url'] ) ) {
			$slug = basename( (string) wp_parse_url( $release['download_url'], PHP_URL_PATH ), '.zip' );
		}
		return is_string( $slug ) && preg_match( '/\A[a-z0-9][a-z0-9-]{0,99}\z/', $slug ) ? $slug : '';
	}
}

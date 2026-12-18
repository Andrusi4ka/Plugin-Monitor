<?php
/**
 * The latest release of each plugin, asked of GitHub once a day and when its
 * repository is set. Public repositories only: no access key is needed.
 *
 * @package Plugin_Monitor
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Plugin_Monitor_Github {

	const HOOK = 'plugin_monitor_github';

	public static function init() {
		Plugin_Monitor_Schedule::daily( self::HOOK, array( __CLASS__, 'check_all' ), 10 * MINUTE_IN_SECONDS );
	}

	/**
	 * @return bool Whether every plugin with a repository was checked.
	 */
	public static function check_all() {
		$done = true;
		foreach ( Plugin_Monitor_Plugins::all() as $plugin ) {
			if ( '' !== $plugin->repository ) {
				$done = self::check( $plugin ) && $done;
			}
		}
		return $done;
	}

	/**
	 * @param object $plugin Row.
	 * @return bool Whether GitHub gave a version. If not, the one known stays.
	 */
	public static function check( $plugin ) {
		$version = self::latest( $plugin->repository );
		if ( '' === $version ) {
			return false;
		}
		Plugin_Monitor_Plugins::update( (int) $plugin->id, array( 'latest_version' => $version, 'latest_checked' => plugin_monitor_datetime() ) );
		return true;
	}

	/**
	 * A repository as "owner/name", also from its full address.
	 *
	 * @param mixed $value Typed.
	 * @return string '' when it is none.
	 */
	public static function sanitize( $value ) {
		$value = is_string( $value ) ? trim( $value ) : '';
		$value = preg_replace( '#^(https?://)?(www\.)?github\.com/|(\.git)?/?$#i', '', $value );
		$valid = preg_match( '#\A[A-Za-z0-9][A-Za-z0-9-]{0,38}/[A-Za-z0-9._-]{1,100}\z#', $value ) && ! preg_match( '#/\.{1,2}\z#', $value );
		return $valid ? $value : '';
	}

	/**
	 * @param string $repository "owner/name".
	 * @return string Version, '' when there is none to be had.
	 */
	private static function latest( $repository ) {
		$repository = self::sanitize( $repository );
		if ( '' === $repository ) {
			return '';
		}
		$response = wp_safe_remote_get(
			'https://api.github.com/repos/' . $repository . '/releases/latest',
			array(
				'timeout'    => 10,
				// WordPress's own would tell GitHub this site's address.
				'user-agent' => 'Plugin-Monitor',
				'headers'    => array( 'Accept' => 'application/vnd.github+json' ),
			)
		);
		$data = 200 === wp_remote_retrieve_response_code( $response ) ? json_decode( wp_remote_retrieve_body( $response ), true ) : null;
		$tag  = is_array( $data ) && isset( $data['tag_name'] ) && is_string( $data['tag_name'] ) ? $data['tag_name'] : '';
		return preg_match( '/\Av?(\d[0-9A-Za-z.+_-]{0,48})\z/', $tag, $match ) ? $match[1] : '';
	}
}

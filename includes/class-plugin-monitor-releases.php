<?php
/**
 * Each plugin's newest release on GitHub: once an hour the centre reads the
 * update.json of its latest release, the file the sites read for their
 * updates. A plain file, not GitHub's API, which allows few requests.
 * Nothing about the centre or the sites goes with the request.
 *
 * @package Plugin_Monitor
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Plugin_Monitor_Releases {

	const HOOK     = 'plugin_monitor_releases';
	const TIMEOUT  = 5;
	const MAX_SIZE = MB_IN_BYTES;

	public static function init() {
		Plugin_Monitor_Schedule::add( self::HOOK, array( __CLASS__, 'run' ), MINUTE_IN_SECONDS, 'hourly' );
	}

	public static function run() {
		foreach ( Plugin_Monitor_Plugins::all() as $plugin ) {
			$url = self::file_url( $plugin, 'update.json' );
			if ( '' === $url ) {
				continue;
			}
			$response = self::get( $url );
			if ( is_wp_error( $response ) ) {
				return; // GitHub cannot be reached: the next run tries again.
			}
			$version = self::version( $response );
			if ( null !== $version && $version !== $plugin->released ) {
				Plugin_Monitor_Plugins::update( $plugin->id, array( 'released' => $version ) );
			}
		}
	}

	/**
	 * A file of the plugin's latest release. Anyone can send the centre a
	 * signal, so the repository in it counts only when its owner is the
	 * centre's own: nobody can slip a file of theirs in here.
	 *
	 * @param object $plugin Row.
	 * @param string $file   File name.
	 * @return string '' when its repository is not known or not ours.
	 */
	public static function file_url( $plugin, $file ) {
		$ours = strtolower( Plugin_Monitor_Updates::REPOSITORY );
		$its  = 'https://github.com/' . $plugin->repository;
		if ( '' === (string) $plugin->repository || dirname( strtolower( $its ) ) !== dirname( $ours ) ) {
			return '';
		}
		return $its . '/releases/latest/download/' . $file;
	}

	/**
	 * @param string $url Address.
	 * @return array|WP_Error
	 */
	private static function get( $url ) {
		return wp_safe_remote_get(
			$url,
			array(
				'timeout'             => self::TIMEOUT,
				'limit_response_size' => self::MAX_SIZE,
				'user-agent'          => 'Plugin-Monitor', // WordPress's own names the centre's address.
			)
		);
	}

	/**
	 * @param array $response Answer.
	 * @return string|null '' when there is no such release, null when the answer tells nothing.
	 */
	private static function version( $response ) {
		$status = (int) wp_remote_retrieve_response_code( $response );
		if ( 404 === $status ) {
			return '';
		}
		$data    = 200 === $status ? json_decode( wp_remote_retrieve_body( $response ), true ) : null;
		$version = isset( $data['version'] ) && is_string( $data['version'] ) ? $data['version'] : '';
		return preg_match( '/\A\d[0-9A-Za-z.+-]{0,49}\z/', $version ) ? $version : null;
	}
}

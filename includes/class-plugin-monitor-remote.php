<?php
/**
 * Asks a site to report now, or to update one of our plugins. The request is
 * signed; it names the plugin, never a file or an address to take it from.
 *
 * @package Plugin_Monitor
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Plugin_Monitor_Remote {

	const ROUTE    = '/relevant-beacon/v1/ask';
	const PROTOCOL = 1;

	/** Seconds to wait: an update downloads, unpacks and checks the site. */
	const TIMEOUTS = array(
		'report' => 20,
		'update' => 90,
	);

	/** What a beacon may answer when it does not do it. */
	const REASONS = array( 'refused', 'unknown_plugin', 'working_copy', 'not_allowed', 'filesystem', 'busy', 'package', 'up_to_date', 'incompatible', 'download', 'failed', 'restored', 'broken' );

	/**
	 * @param object $site    Row.
	 * @param string $purpose "report" or "update".
	 * @param string $plugin  Slug, for "update".
	 * @param string $by      User name of who asks.
	 * @return string '' when done, or why not: one of REASONS, "unreachable",
	 *                "no_beacon" or "not_reported".
	 */
	public static function ask( $site, $purpose, $plugin, $by ) {
		$response = wp_safe_remote_post(
			$site->url . '/?rest_route=' . self::ROUTE,
			array(
				'timeout'             => self::TIMEOUTS[ $purpose ],
				'redirection'         => 0,
				'limit_response_size' => 8192,
				'user-agent'          => 'Plugin-Monitor',
				'headers'             => array( 'Content-Type' => 'application/json' ),
				'body'                => wp_json_encode( self::request( $site->uid, $purpose, $plugin, $by ) ),
			)
		);
		return self::result( (int) wp_remote_retrieve_response_code( $response ), json_decode( wp_remote_retrieve_body( $response ), true ) );
	}

	/**
	 * @param string $site_id The site's own id: good for that site only.
	 * @param string $purpose Purpose.
	 * @param string $plugin  Slug.
	 * @param string $by      User name.
	 * @return array
	 */
	private static function request( $site_id, $purpose, $plugin, $by ) {
		$data    = array(
			'site_id' => $site_id,
			'plugin'  => $plugin,
			'by'      => $by,
			'time'    => (int) round( microtime( true ) * 1000 ),
		);
		$message = implode( "\n", array_merge( array( self::PROTOCOL ), array_values( $data ) ) );
		return $data + array(
			'purpose'   => $purpose,
			'signature' => Plugin_Monitor_Keys::sign( $purpose, $message ),
		);
	}

	/**
	 * @param int   $status HTTP status, 0 for no answer.
	 * @param mixed $answer The answer, decoded. Never shown as it is.
	 * @return string See ask().
	 */
	private static function result( $status, $answer ) {
		if ( 200 === $status && isset( $answer['ok'] ) ) {
			return true === $answer['ok'] ? '' : 'not_reported';
		}
		$code   = isset( $answer['code'] ) && is_string( $answer['code'] ) ? $answer['code'] : '';
		$reason = str_replace( 'relevant_beacon_', '', $code );
		if ( in_array( $reason, self::REASONS, true ) ) {
			return $reason;
		}
		return 'rest_no_route' === $code ? 'no_beacon' : 'unreachable';
	}
}

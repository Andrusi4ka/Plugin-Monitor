<?php
/**
 * POST /wp-json/plugin-monitor/v1/signal: where the beacons report.
 *
 * @package Plugin_Monitor
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Plugin_Monitor_Rest {

	const ROUTE_NAMESPACE = 'plugin-monitor/v1';
	const TOKEN_HEADER    = 'X-Plugin-Monitor-Token';
	const MAX_BYTES       = 65536;
	const PER_SENDER      = 600;

	public static function init() {
		add_action( 'rest_api_init', array( __CLASS__, 'register' ) );
	}

	public static function register() {
		register_rest_route(
			self::ROUTE_NAMESPACE,
			'/signal',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'signal' ),
				// No WordPress user behind it: the site's own token is checked
				// in Plugin_Monitor_Receiver.
				'permission_callback' => array( __CLASS__, 'may_send' ),
			)
		);
	}

	/**
	 * @return true|WP_Error
	 */
	public static function may_send() {
		/**
		 * Filters whether signals are taken without HTTPS (the token could
		 * be read on the way). Only for a centre on one's own computer.
		 *
		 * @param bool $allow True on a "local" site.
		 */
		$allow_http = (bool) apply_filters( 'plugin_monitor_allow_http', 'local' === wp_get_environment_type() );
		if ( ! is_ssl() && ! $allow_http ) {
			return new WP_Error( 'plugin_monitor_https', 'HTTPS only.', array( 'status' => 403 ) );
		}
		if ( Plugin_Monitor_Rate_Limit::hit( 'sender', Plugin_Monitor_Rate_Limit::sender(), self::PER_SENDER ) ) {
			return new WP_Error( 'plugin_monitor_too_many', 'Too many requests, try again later.', array( 'status' => 429 ) );
		}
		return true;
	}

	/**
	 * @param WP_REST_Request $request Request.
	 * @return array|WP_Error
	 */
	public static function signal( $request ) {
		if ( strlen( (string) $request->get_body() ) > self::MAX_BYTES ) {
			return new WP_Error( 'plugin_monitor_too_large', 'The signal is too large.', array( 'status' => 413 ) );
		}
		$signal = Plugin_Monitor_Signal::parse( $request->get_json_params(), (string) $request->get_header( self::TOKEN_HEADER ) );
		return is_wp_error( $signal ) ? $signal : Plugin_Monitor_Receiver::receive( $signal );
	}
}

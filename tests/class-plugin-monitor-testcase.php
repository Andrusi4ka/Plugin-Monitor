<?php
/**
 * Shared by the tests: a valid signal and the way to send one.
 */

abstract class Plugin_Monitor_TestCase extends WP_UnitTestCase {

	const SITE  = '0b0f6a52-6f0e-4a52-9d0f-1c2d3e4f5a6b';
	const TOKEN = 'aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa';

	/** @var int Moment of the last signal made: each one later than the last. */
	private static $sent = 0;

	public function set_up() {
		parent::set_up();
		$_SERVER['HTTPS']       = 'on';
		$_SERVER['REMOTE_ADDR'] = '192.0.2.10';
	}

	public function tear_down() {
		unset( $_SERVER['HTTPS'] );
		parent::tear_down();
	}

	protected function signal( $change = array() ) {
		self::$sent = max( self::$sent + 1, (int) ( microtime( true ) * 1000 ) - 60000 );
		return array_replace_recursive(
			array(
				'protocol' => 1,
				'site_id'  => self::SITE,
				'sent_at'  => self::$sent,
				'site'     => array( 'url' => 'https://klient.no', 'wp_version' => '7.1', 'php_version' => '8.3.1', 'environment' => 'production' ),
				'plugins'  => array(
					array( 'slug' => 'success-screens', 'name' => 'Success Screens', 'version' => '1.2.0', 'status' => 'active', 'access' => array( 'administrator' => 2, 'editor' => 3 ) ),
				),
			),
			$change
		);
	}

	protected function event( $type, $change = array() ) {
		return $change + array( 'id' => wp_generate_uuid4(), 'type' => $type, 'plugin' => 'success-screens', 'role' => 'administrator', 'source' => 'user', 'at' => time() );
	}

	protected function send( $signal, $token = self::TOKEN ) {
		$request = new WP_REST_Request( 'POST', '/plugin-monitor/v1/signal' );
		$request->set_header( 'Content-Type', 'application/json' );
		$request->set_header( 'X-Plugin-Monitor-Token', $token );
		$request->set_body( is_string( $signal ) ? $signal : wp_json_encode( $signal ) );
		return rest_get_server()->dispatch( $request );
	}

	protected function rows( $table ) {
		global $wpdb;
		return $wpdb->get_results( 'SELECT * FROM ' . Plugin_Monitor_Schema::table( $table ) . ' ORDER BY id' );
	}

	/** The types of the events stored, oldest first. */
	protected function types() {
		return wp_list_pluck( $this->rows( 'events' ), 'type' );
	}
}

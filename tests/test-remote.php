<?php
/** "Ask now" and "Update": what is sent to a site and what is made of its answer. */

class Test_Plugin_Monitor_Remote extends Plugin_Monitor_TestCase {

	/** @var array Requests to sites: url, body. */
	private $asked = array();

	/** @var callable What the site does: gets the body, gives status and body. */
	private $site;

	/** @var int */
	private $id;

	public function set_up() {
		parent::set_up();
		Plugin_Monitor_Roles::forget();
		$this->send( $this->signal() );
		$this->id = (int) $this->rows( 'sites' )[0]->id;
		Plugin_Monitor_Plugins::update( (int) $this->rows( 'plugins' )[0]->id, array( 'latest_version' => '1.3.0' ) );
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator', 'user_login' => 'ole' ) ) );
		$this->site = function () {
			return array( 200, array( 'ok' => true ) );
		};
		add_filter( 'pre_http_request', array( $this, 'http' ), 10, 3 );
		add_filter( 'wp_redirect', array( $this, 'redirected' ) );
	}

	public function tear_down() {
		$_POST = $_REQUEST = array();
		parent::tear_down();
	}

	public function http( $response, $args, $url ) {
		$body          = json_decode( $args['body'], true );
		$this->asked[] = array( $url, $body );
		$answer        = call_user_func( $this->site, $body );
		return $answer ? array( 'response' => array( 'code' => $answer[0], 'message' => '' ), 'body' => is_string( $answer[1] ) ? $answer[1] : wp_json_encode( $answer[1] ), 'headers' => array(), 'cookies' => array(), 'filename' => null ) : new WP_Error( 'http', 'down' );
	}

	public function redirected( $url ) {
		throw new Exception( $url );
	}

	private function press( $action, $fields = array(), $nonce = null ) {
		$_POST    = array_map( 'strval', $fields + array( 'site' => $this->id, 'plugin' => $this->rows( 'plugins' )[0]->id ) );
		$_REQUEST = array( '_wpnonce' => null === $nonce ? wp_create_nonce( $action ) : $nonce );
		try {
			do_action( 'admin_post_' . $action );
		} catch ( WPDieException $e ) {
			return 'refused by the centre';
		} catch ( Exception $e ) {
			parse_str( (string) wp_parse_url( $e->getMessage(), PHP_URL_QUERY ), $query );
			return $query['done'];
		}
	}

	private function updated_signal() {
		$event = $this->event( 'updated', array( 'from' => '1.2.0', 'to' => '1.3.0', 'user' => 'ole', 'role' => '', 'source' => 'center' ) );
		return $this->signal( array( 'plugins' => array( array( 'version' => '1.3.0' ) ), 'events' => array( $event ) ) );
	}

	public function test_the_request_is_signed_for_this_site_and_purpose() {
		$this->assertSame( 'asked', $this->press( Plugin_Monitor_Remote_Actions::ASK ) );
		list( $url, $body ) = $this->asked[0];
		$this->assertSame( 'https://klient.no/?rest_route=/relevant-beacon/v1/ask', $url );
		$this->assertSame( array( self::SITE, '', '', 'report' ), array( $body['site_id'], $body['plugin'], $body['by'], $body['purpose'] ) );
		$signed = function ( $purpose ) use ( $body ) {
			$message = "plugin-monitor\n{$purpose}\n1\n{$body['site_id']}\n{$body['plugin']}\n{$body['by']}\n{$body['time']}";
			return sodium_crypto_sign_verify_detached( base64_decode( $body['signature'] ), $message, base64_decode( Plugin_Monitor_Keys::public_key() ) );
		};
		$this->assertTrue( $signed( 'report' ) );
		$this->assertFalse( $signed( 'update' ) );
	}

	public function test_an_update_is_believed_only_once_the_new_version_reports() {
		$this->site = function ( $body ) {
			if ( 'update' === $body['purpose'] ) {
				$this->send( $this->updated_signal() );
			}
			return array( 200, array( 'ok' => true ) );
		};
		$this->assertSame( 'updated', $this->press( Plugin_Monitor_Remote_Actions::UPDATE ) );
		$this->assertSame( array( 'update', 'report' ), array( $this->asked[0][1]['purpose'], $this->asked[1][1]['purpose'] ) );
		$this->assertSame( 'success-screens', $this->asked[0][1]['plugin'] );
		$this->assertArrayNotHasKey( 'package', $this->asked[0][1] );
		$event = Plugin_Monitor_Event_Query::items( array( 'type' => 'updated' ) )[0];
		$this->assertSame( 'from here', Plugin_Monitor_Labels::event_by( $event ) );
	}

	public function test_a_site_that_only_says_so_is_not_believed() {
		$this->assertSame( 'unconfirmed', $this->press( Plugin_Monitor_Remote_Actions::UPDATE ) );
	}

	/** @dataProvider answers */
	public function test_failures_are_named_and_kept( $status, $body, $expected ) {
		$this->site = function () use ( $status, $body ) {
			return $status ? array( $status, $body ) : null;
		};
		$this->assertSame( $expected, $this->press( Plugin_Monitor_Remote_Actions::UPDATE ) );
		$event = Plugin_Monitor_Event_Query::items( array( 'type' => 'update_failed' ) )[0];
		$this->assertSame( array( '1.2.0', $expected, 'center' ), array( $event->old_value, $event->new_value, $event->source ) );
		$this->assertArrayHasKey( $expected, Plugin_Monitor_Notices::remote() );
	}

	public function answers() {
		return array(
			'down'     => array( 0, '', 'unreachable' ),
			'html'     => array( 200, '<html>login</html>', 'unreachable' ),
			'fatal'    => array( 500, '', 'unreachable' ),
			'no route' => array( 404, array( 'code' => 'rest_no_route' ), 'no_beacon' ),
			'refused'  => array( 403, array( 'code' => 'relevant_beacon_refused' ), 'refused' ),
			'restored' => array( 409, array( 'code' => 'relevant_beacon_restored' ), 'restored' ),
			'strange'  => array( 409, array( 'code' => '<script>' ), 'unreachable' ),
		);
	}

	public function test_every_reason_has_words() {
		$this->assertSame( array(), array_diff( Plugin_Monitor_Remote::REASONS, array_keys( Plugin_Monitor_Notices::remote() ) ) );
	}

	public function test_nothing_is_asked_without_need_or_right() {
		Plugin_Monitor_Plugins::update( (int) $this->rows( 'plugins' )[0]->id, array( 'latest_version' => '1.2.0' ) );
		$this->assertSame( 'up_to_date', $this->press( Plugin_Monitor_Remote_Actions::UPDATE ) );
		$this->assertSame( 'up_to_date', $this->press( Plugin_Monitor_Remote_Actions::UPDATE, array( 'plugin' => 999 ) ) );
		$this->assertSame( 'no_site', $this->press( Plugin_Monitor_Remote_Actions::ASK, array( 'site' => 999 ) ) );
		$this->assertSame( 'refused by the centre', $this->press( Plugin_Monitor_Remote_Actions::UPDATE, array(), 'wrong' ) );
		Plugin_Monitor_Sites::ignore( $this->id );
		$this->assertSame( 'no_site', $this->press( Plugin_Monitor_Remote_Actions::ASK ) );
		update_option( Plugin_Monitor_Roles::OPTION, array( 'editor' ) );
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'editor' ) ) );
		$this->assertSame( 'refused by the centre', $this->press( Plugin_Monitor_Remote_Actions::UPDATE ) );
		$this->assertSame( array(), $this->asked );
	}

	public function test_private_addresses_are_not_asked() {
		Plugin_Monitor_Sites::update( $this->id, array( 'url' => 'http://127.0.0.1:3306' ) );
		remove_filter( 'pre_http_request', array( $this, 'http' ) );
		$this->assertSame( 'unreachable', $this->press( Plugin_Monitor_Remote_Actions::ASK ) );
	}
}

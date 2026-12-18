<?php
/** What the centre refuses. */

class Test_Plugin_Monitor_Security extends Plugin_Monitor_TestCase {

	public function test_another_token_cannot_change_a_site() {
		$this->send( $this->signal() );
		$answer = $this->send( $this->signal( array( 'plugins' => array( array( 'version' => '9.9.9' ) ) ) ), str_repeat( 'b', 64 ) );
		$this->assertSame( 403, $answer->get_status() );
		$this->assertSame( '1.2.0', $this->rows( 'installations' )[0]->version );
	}

	public function test_guessing_tokens_is_stopped_and_others_go_on() {
		$this->send( $this->signal() );
		for ( $i = 0; $i < 30; $i++ ) {
			$this->assertSame( 403, $this->send( $this->signal(), str_repeat( 'b', 64 ) )->get_status() );
		}
		$this->assertSame( 429, $this->send( $this->signal(), str_repeat( 'b', 64 ) )->get_status() );
		$_SERVER['REMOTE_ADDR'] = '192.0.2.11';
		$this->assertSame( 200, $this->send( $this->signal() )->get_status() );
	}

	public function test_a_copy_of_a_site_does_not_write_over_it() {
		$this->send( $this->signal() );
		$this->assertSame( 409, $this->send( $this->signal( array( 'site' => array( 'url' => 'https://staging.klient.no' ) ) ) )->get_status() );
		$this->assertSame( 'https://klient.no', $this->rows( 'sites' )[0]->url );
		$this->assertSame( 200, $this->send( $this->signal( array( 'site' => array( 'url' => 'http://www.klient.no/' ) ) ) )->get_status() );
	}

	public function test_new_sites_from_one_sender_are_limited() {
		for ( $i = 0; $i < 60; $i++ ) {
			$this->assertSame( 200, $this->send( $this->signal( array( 'site_id' => wp_generate_uuid4() ) ) )->get_status() );
		}
		$this->assertSame( 429, $this->send( $this->signal( array( 'site_id' => wp_generate_uuid4() ) ) )->get_status() );
		$this->assertCount( 60, $this->rows( 'sites' ) );
	}

	public function test_https_only() {
		unset( $_SERVER['HTTPS'] );
		$this->assertSame( 403, $this->send( $this->signal() )->get_status() );
		add_filter( 'plugin_monitor_allow_http', '__return_true' );
		$this->assertSame( 200, $this->send( $this->signal() )->get_status() );
	}

	public function test_too_large() {
		$this->assertSame( 413, $this->send( $this->signal( array( 'more' => str_repeat( 'x', 70000 ) ) ) )->get_status() );
	}

	/** @dataProvider invalid */
	public function test_invalid_signals_store_nothing( $change ) {
		$this->assertSame( 400, $this->send( $this->signal( $change ) )->get_status() );
		$this->assertSame( array(), $this->rows( 'sites' ) );
	}

	public function invalid() {
		return array(
			'protocol'   => array( array( 'protocol' => 2 ) ),
			'id'         => array( array( 'site_id' => "x' OR 1=1" ) ),
			'id list'    => array( array( 'site_id' => array( 'a' ) ) ),
			'script url' => array( array( 'site' => array( 'url' => 'javascript:alert(1)' ) ) ),
			'user url'   => array( array( 'site' => array( 'url' => 'https://a:b@klient.no' ) ) ),
			'no url'     => array( array( 'site' => 5 ) ),
			'slug'       => array( array( 'plugins' => array( array( 'slug' => '../x' ) ) ) ),
			'version'    => array( array( 'plugins' => array( array( 'version' => '1 x' ) ) ) ),
			'status'     => array( array( 'plugins' => array( array( 'status' => 'x' ) ) ) ),
			'plugins'    => array( array( 'plugins' => 'x' ) ),
		);
	}

	public function test_broken_json_and_short_tokens() {
		$this->assertSame( 400, $this->send( '{"protocol":' )->get_status() );
		$this->assertSame( 400, $this->send( '"text"' )->get_status() );
		$this->assertSame( 400, $this->send( $this->signal(), 'short' )->get_status() );
	}

	public function test_a_bad_event_is_left_out_and_the_rest_stays() {
		$good   = $this->event( 'activated', array( 'role' => '<script>x</script>Ola', 'at' => time() + YEAR_IN_SECONDS ) );
		$events = array( 'x', $this->event( 'site_added' ), $this->event( 'updated', array( 'plugin' => 'other' ) ), $this->event( 'updated', array( 'id' => '1' ) ), $good );
		$this->assertSame( 200, $this->send( $this->signal( array( 'events' => $events ) ) )->get_status() );
		$this->assertSame( array( 'site_added', 'activated' ), $this->types() );
		$stored = $this->rows( 'events' )[1];
		$this->assertMatchesRegularExpression( '/\A[a-z0-9_-]*\z/', $stored->user_role );
		$this->assertLessThanOrEqual( gmdate( 'Y-m-d H:i:s' ), $stored->happened_at );
	}

	public function test_no_ip_address_is_stored() {
		global $wpdb;
		$this->send( $this->signal() );
		$names  = $wpdb->get_results( "SELECT option_name, option_value FROM {$wpdb->options} WHERE option_name LIKE '%plugin_monitor_rate%'" );
		$this->assertNotEmpty( $names );
		$text = wp_json_encode( array( $names, $this->rows( 'sites' ), $this->rows( 'events' ) ) );
		$this->assertStringNotContainsString( '192.0.2.10', $text );
		$this->assertStringNotContainsString( bin2hex( inet_pton( '192.0.2.10' ) ), $text );
	}
}

<?php
/** What the centre does with a signal. */

class Test_Plugin_Monitor_Signal extends Plugin_Monitor_TestCase {

	public function test_a_site_appears_by_itself() {
		$this->assertSame( array( 'ok' => true ), $this->send( $this->signal() )->get_data() );
		$site = $this->rows( 'sites' )[0];
		$this->assertSame( array( 'https://klient.no', 'followed', '7.1', '8.3.1', 'production' ), array( $site->url, $site->status, $site->wp_version, $site->php_version, $site->environment ) );
		$this->assertSame( 'success-screens', $this->rows( 'plugins' )[0]->slug );
		$installation = $this->rows( 'installations' )[0];
		$this->assertSame( array( '1.2.0', 'active', '3' ), array( $installation->version, $installation->status, $installation->other_access ) );
		$this->assertSame( array( 'administrator' => 2, 'editor' => 3 ), json_decode( $installation->access, true ) );
		$this->assertSame( array( 'site_added', 'found' ), $this->types() );
	}

	public function test_the_token_is_stored_only_as_a_hash() {
		$this->send( $this->signal() );
		$this->assertSame( hash( 'sha256', self::TOKEN ), $this->rows( 'sites' )[0]->token_hash );
	}

	public function test_a_daily_signal_adds_no_events() {
		$this->send( $this->signal() );
		$this->send( $this->signal() );
		$this->assertCount( 2, $this->rows( 'events' ) );
		$this->assertCount( 1, $this->rows( 'installations' ) );
	}

	public function test_an_update_names_the_role_and_both_versions() {
		$this->send( $this->signal() );
		$event = $this->event( 'updated', array( 'from' => '1.2.0', 'to' => '1.3.0' ) );
		$this->send( $this->signal( array( 'plugins' => array( array( 'version' => '1.3.0' ) ), 'events' => array( $event ) ) ) );
		$this->assertSame( array( 'site_added', 'found', 'updated' ), $this->types() );
		$stored = $this->rows( 'events' )[2];
		$this->assertSame( array( 'administrator', 'user', '1.2.0', '1.3.0' ), array( $stored->user_role, $stored->source, $stored->old_value, $stored->new_value ) );
		$this->assertSame( '1.2.0', $this->rows( 'installations' )[0]->previous_version );
	}

	public function test_a_name_an_older_beacon_sends_is_not_kept() {
		$event = $this->event( 'activated', array( 'user' => 'ola-nordmann' ) );
		unset( $event['role'] );
		$this->send( $this->signal( array( 'events' => array( $event ) ) ) );
		$this->assertStringNotContainsString( 'ola-nordmann', wp_json_encode( $this->rows( 'events' ) ) );
		$this->assertSame( 'unknown', Plugin_Monitor_Labels::event_by( $this->rows( 'events' )[1] ) );
	}

	public function test_a_signal_sent_again_adds_its_event_once() {
		$event = $this->event( 'activated' );
		$this->send( $this->signal( array( 'events' => array( $event ) ) ) );
		$this->send( $this->signal( array( 'events' => array( $event ) ) ) );
		$this->assertSame( array( 'site_added', 'activated' ), $this->types() );
	}

	public function test_changes_nobody_reported_are_noticed() {
		$this->send( $this->signal() );
		$this->send( $this->signal( array( 'site' => array( 'wp_version' => '7.2', 'php_version' => '8.4' ), 'plugins' => array( array( 'version' => '1.3.0', 'status' => 'inactive' ) ) ) ) );
		$this->assertSame( array( 'site_added', 'found', 'wp_changed', 'php_changed', 'updated', 'deactivated' ), $this->types() );
		$this->assertSame( array( '', 'unknown' ), array( $this->rows( 'events' )[4]->user_role, $this->rows( 'events' )[4]->source ) );
	}

	public function test_a_late_older_signal_does_not_turn_the_state_back() {
		$old = $this->signal( array( 'events' => array( $this->event( 'activated' ) ) ) );
		$this->send( $this->signal( array( 'plugins' => array( array( 'version' => '1.3.0' ) ) ) ) );
		$this->send( $old );
		$this->assertSame( '1.3.0', $this->rows( 'installations' )[0]->version );
		$this->assertContains( 'activated', $this->types() );
	}

	public function test_a_clock_that_is_ahead_does_not_lock_the_site_out() {
		$this->send( $this->signal( array( 'sent_at' => 4102444800000 ) ) );
		usleep( 2000 );
		$this->send( $this->signal( array( 'sent_at' => 4102444800000, 'plugins' => array( array( 'version' => '1.3.0' ) ) ) ) );
		$this->assertSame( '1.3.0', $this->rows( 'installations' )[0]->version );
	}

	public function test_two_plugins_of_one_site() {
		$second = array( 'slug' => 'wp-swiper', 'name' => 'WP Swiper', 'version' => '3.10.2', 'status' => 'active' );
		$this->send( $this->signal( array( 'plugins' => array( 1 => $second ) ) ) );
		$this->assertCount( 1, $this->rows( 'sites' ) );
		$this->assertCount( 2, $this->rows( 'installations' ) );
	}

	public function test_an_ignored_site_is_erased_and_stays_so() {
		$this->send( $this->signal() );
		Plugin_Monitor_Sites::ignore( (int) $this->rows( 'sites' )[0]->id );
		$answer = $this->send( $this->signal( array( 'events' => array( $this->event( 'updated' ) ) ) ) );
		$this->assertTrue( $answer->get_data()['ignored'] );
		$this->assertSame( array( array(), array() ), array( $this->rows( 'events' ), $this->rows( 'installations' ) ) );
		$this->assertSame( array( 'ignored', '' ), array( $this->rows( 'sites' )[0]->status, $this->rows( 'sites' )[0]->wp_version ) );
	}
}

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
		$this->assertSame( array( 'found' ), $this->types() );
	}

	public function test_the_token_is_stored_only_as_a_hash() {
		$this->send( $this->signal() );
		$this->assertSame( hash( 'sha256', self::TOKEN ), $this->rows( 'sites' )[0]->token_hash );
	}

	public function test_a_daily_signal_adds_no_events() {
		$this->send( $this->signal() );
		$this->send( $this->signal() );
		$this->assertCount( 1, $this->rows( 'events' ) );
		$this->assertCount( 1, $this->rows( 'installations' ) );
	}

	public function test_an_update_names_the_role_and_both_versions() {
		$this->send( $this->signal() );
		$event = $this->event( 'updated', array( 'from' => '1.2.0', 'to' => '1.3.0' ) );
		$this->send( $this->signal( array( 'plugins' => array( array( 'version' => '1.3.0' ) ), 'events' => array( $event ) ) ) );
		$this->assertSame( array( 'found', 'updated' ), $this->types() );
		$stored = $this->rows( 'events' )[1];
		$this->assertSame( array( 'administrator', 'user', '1.2.0', '1.3.0' ), array( $stored->user_role, $stored->source, $stored->old_value, $stored->new_value ) );
		$this->assertSame( '1.2.0', $this->rows( 'installations' )[0]->previous_version );
	}

	public function test_a_name_an_older_beacon_sends_is_not_kept() {
		$event = $this->event( 'activated', array( 'user' => 'ola-nordmann' ) );
		unset( $event['role'] );
		$this->send( $this->signal( array( 'events' => array( $event ) ) ) );
		$this->assertStringNotContainsString( 'ola-nordmann', wp_json_encode( $this->rows( 'events' ) ) );
		$this->assertSame( 'unknown', Plugin_Monitor_Labels::event_by( $this->rows( 'events' )[0] ) );
	}

	public function test_a_signal_sent_again_adds_its_event_once() {
		$event = $this->event( 'activated' );
		$this->send( $this->signal( array( 'events' => array( $event ) ) ) );
		$this->send( $this->signal( array( 'events' => array( $event ) ) ) );
		$this->assertSame( array( 'activated' ), $this->types() );
	}

	public function test_changes_nobody_reported_are_noticed() {
		$this->send( $this->signal() );
		$this->send( $this->signal( array( 'site' => array( 'wp_version' => '7.2', 'php_version' => '8.4' ), 'plugins' => array( array( 'version' => '1.3.0', 'status' => 'inactive' ) ) ) ) );
		$this->assertSame( array( 'found', 'wp_changed', 'php_changed', 'updated', 'deactivated' ), $this->types() );
		$this->assertSame( array( '', 'unknown' ), array( $this->rows( 'events' )[3]->user_role, $this->rows( 'events' )[3]->source ) );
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

	public function test_the_update_a_site_is_offered_is_kept_until_it_is_gone() {
		$this->send( $this->signal( array( 'plugins' => array( array( 'available' => '1.3.0' ) ) ) ) );
		$this->assertSame( '1.3.0', $this->rows( 'installations' )[0]->available_version );
		$this->send( $this->signal( array( 'plugins' => array( array( 'available' => '1.3.0<script>' ) ) ) ) );
		$this->assertSame( '', $this->rows( 'installations' )[0]->available_version, 'not a version' );
		$this->send( $this->signal( array( 'plugins' => array( array( 'version' => '1.3.0', 'available' => '1.3.0' ) ) ) ) );
		$this->assertSame( '', $this->rows( 'installations' )[0]->available_version, 'the version it runs is no update' );
		$this->send( $this->signal() );
		$this->assertSame( '', $this->rows( 'installations' )[0]->available_version, 'a beacon before 1.2.0 sends none' );
	}

	public function test_the_newest_version_tells_what_the_plugin_is() {
		$about = function ( $version, $description ) {
			return array( 'site_id' => wp_generate_uuid4(), 'plugins' => array( array( 'version' => $version, 'description' => $description, 'author' => 'Relevant <b>AS</b>' ) ) );
		};
		$this->send( $this->signal( $about( '1.2.0', 'Old words.' ) ) );
		$this->send( $this->signal( $about( '1.3.0', 'New words.' ) ) );
		$this->send( $this->signal( $about( '1.1.0', 'Older words.' ) ) );
		$this->send( $this->signal( array( 'site_id' => wp_generate_uuid4(), 'plugins' => array( array( 'version' => '1.4.0' ) ) ) ) );
		$plugin = $this->rows( 'plugins' )[0];
		$this->assertSame( array( 'New words.', 'Relevant AS', '1.3.0' ), array( $plugin->description, $plugin->author, $plugin->info_version ), 'not from an older version, nor from a beacon that sends none; no tags' );
	}

	public function test_a_newer_version_may_have_a_new_name() {
		$named = function ( $version, $name ) {
			return array( 'site_id' => wp_generate_uuid4(), 'plugins' => array( array( 'version' => $version, 'name' => $name, 'author' => 'Relevant AS' ) ) );
		};
		$this->send( $this->signal( $named( '1.2.0', 'WP Swiper' ) ) );
		$this->send( $this->signal( $named( '1.3.0', 'Relevant Slider' ) ) );
		$this->send( $this->signal( $named( '1.2.0', 'WP Swiper' ) ) );
		$this->send( $this->signal( $named( '1.3.0', '' ) ) );
		$this->assertSame( array( 'Relevant Slider' ), wp_list_pluck( $this->rows( 'plugins' ), 'name' ), 'not back to the one of an older version, nor to none' );
	}

	public function test_the_readme_comes_checked() {
		$changes = array(
			array( 'version' => '1.3.0', 'notes' => array_merge( array( 'Faster <script>x</script>', array( 'no' ), str_repeat( 'a', 400 ) ), array_fill( 0, 10, 'More.' ) ) ),
			array( 'version' => 'not a version', 'notes' => array( 'Dropped.' ) ),
			array( 'version' => '1.2.0', 'notes' => array() ),
			array( 'version' => '1.1.0', 'notes' => array( 'Kept.' ) ),
			array( 'version' => '1.0.0', 'notes' => array( 'One too many.' ) ),
		);
		$plugin  = array( 'repository' => 'Andrusi4ka/success-screens', 'requires' => '6.5', 'requires_php' => '7.4', 'tested' => '7.2', 'changelog' => $changes );
		$this->send( $this->signal( array( 'plugins' => array( $plugin ) ) ) );
		$row       = $this->rows( 'plugins' )[0];
		$changelog = Plugin_Monitor_Plugins::changelog( $row );
		$this->assertSame( array( 'Andrusi4ka/success-screens', '6.5', '7.4', '7.2' ), array( $row->repository, $row->requires, $row->requires_php, $row->tested ) );
		$this->assertSame( array( '1.3.0', '1.1.0' ), wp_list_pluck( $changelog, 'version' ), 'three at most; a bad or empty one left out' );
		$this->assertCount( Plugin_Monitor_Signal_Items::MAX_NOTES, $changelog[0]['notes'] );
		$this->assertSame( array( 'Faster', 300 ), array( $changelog[0]['notes'][0], mb_strlen( $changelog[0]['notes'][1] ) ) );
		$this->send( $this->signal( array( 'plugins' => array( array( 'repository' => 'https://evil.example/x', 'requires' => '6.6' ) ) ) ) );
		$this->assertSame( '', $this->rows( 'plugins' )[0]->repository, 'owner/name only' );
	}

	public function test_the_icon_is_looked_for_in_the_release_that_told_of_the_plugin() {
		$this->send( $this->signal() );
		$this->assertSame( '', Plugin_Monitor_Plugins::icon( $this->rows( 'plugins' )[0] ), 'no repository known' );
		$this->send( $this->signal( array( 'plugins' => array( array( 'repository' => 'Andrusi4ka/success-screens' ) ) ) ) );
		$this->assertSame( 'https://raw.githubusercontent.com/Andrusi4ka/success-screens/v1.2.0/docs/icon.svg', Plugin_Monitor_Plugins::icon( $this->rows( 'plugins' )[0] ) );
	}

	public function test_only_pictures_in_the_repository_are_kept() {
		$shots = array(
			array( 'path' => 'docs/editor shot.png', 'caption' => 'The <b>editor</b>' ),
			array( 'path' => 'https://evil.example/x.png', 'caption' => 'Elsewhere' ),
			array( 'path' => '../secret.png', 'caption' => 'Up' ),
			array( 'path' => '/root.png', 'caption' => 'Root' ),
			array( 'path' => 'docs/script.js', 'caption' => 'No picture' ),
		);
		$this->send( $this->signal( array( 'plugins' => array( array( 'repository' => 'Andrusi4ka/success-screens', 'screenshots' => $shots ) ) ) ) );
		$shots = Plugin_Monitor_Plugins::screenshots( $this->rows( 'plugins' )[0] );
		$this->assertSame( array( array( 'url' => 'https://raw.githubusercontent.com/Andrusi4ka/success-screens/v1.2.0/docs/editor%20shot.png', 'caption' => 'The editor' ) ), $shots, 'from the release that told them' );
	}

	public function test_a_site_ignored_by_an_earlier_version_stays_so() {
		global $wpdb;
		$this->send( $this->signal() );
		// What the button "Ignore this site" did before version 0.4.0.
		$id = (int) $this->rows( 'sites' )[0]->id;
		Plugin_Monitor_Sites::update( $id, array( 'status' => Plugin_Monitor_Sites::STATUS_IGNORED, 'wp_version' => '', 'php_version' => '', 'environment' => '' ) );
		$wpdb->delete( Plugin_Monitor_Schema::table( 'events' ), array( 'site_id' => $id ) );
		$wpdb->delete( Plugin_Monitor_Schema::table( 'installations' ), array( 'site_id' => $id ) );
		$answer = $this->send( $this->signal( array( 'events' => array( $this->event( 'updated' ) ) ) ) );
		$this->assertTrue( $answer->get_data()['ignored'] );
		$this->assertSame( array( array(), array() ), array( $this->rows( 'events' ), $this->rows( 'installations' ) ) );
		$this->assertSame( array( 'ignored', '' ), array( $this->rows( 'sites' )[0]->status, $this->rows( 'sites' )[0]->wp_version ) );
	}
}

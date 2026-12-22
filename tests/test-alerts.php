<?php
/** Alerts in the corner: new events, each user's own, closed once. */

class Test_Plugin_Monitor_Alerts extends Plugin_Monitor_TestCase {

	/** @var int Site. */
	private $site_id;

	/** @var int User. */
	private $user;

	public function set_up() {
		parent::set_up();
		Plugin_Monitor_Roles::forget();
		$this->send( $this->signal() );
		$this->site_id = (int) Plugin_Monitor_Sites::find( self::SITE )->id;
		$this->user    = self::factory()->user->create( array( 'role' => 'administrator' ) );
		wp_set_current_user( $this->user );
	}

	/**
	 * @param string $type What happened.
	 * @param int    $days How long ago.
	 * @return int The event.
	 */
	private function happen( $type, $days = 0 ) {
		global $wpdb;
		Plugin_Monitor_Events::add( $this->site_id, array( 'type' => $type, 'plugin_id' => (int) Plugin_Monitor_Plugins::all()[0]->id, 'old' => '1.2.0', 'new' => '1.3.0', 'role' => 'administrator', 'source' => 'user', 'uid' => wp_generate_uuid4(), 'at' => time() - $days * DAY_IN_SECONDS ) );
		return (int) $wpdb->insert_id;
	}

	/** @return int[] Ids of the alerts the user would see. */
	private function ids() {
		return array_map( 'intval', wp_list_pluck( Plugin_Monitor_Alerts::unseen( $this->user ), 'id' ) );
	}

	public function test_the_first_time_it_shows_the_last_7_days_of_what_counts() {
		global $wpdb;
		$wpdb->query( 'DELETE FROM ' . Plugin_Monitor_Schema::table( 'events' ) ); // The signal's own "found".
		$this->happen( 'updated', 9 );
		$installed = $this->happen( 'installed', 3 );
		$this->happen( 'activated', 1 );
		$updated = $this->happen( 'updated', 1 );
		$deleted = $this->happen( 'deleted' );
		$this->happen( 'found' );
		$this->assertSame( array( $deleted, $updated, $installed ), $this->ids(), 'the newest first; not older than 7 days, not activated, not found' );
		$later = $this->happen( 'updated' );
		$this->assertSame( $later, $this->ids()[0], 'a new one comes on top' );
	}

	public function test_closed_ones_do_not_come_again() {
		$a    = $this->happen( 'installed' );
		$b    = $this->happen( 'updated' );
		$upto = $this->ids()[0];
		Plugin_Monitor_Alerts::close( $this->user, $b, $upto );
		$this->assertNotContains( $b, $this->ids(), 'one closed alone' );
		$this->assertContains( $a, $this->ids(), 'the others stay' );
		Plugin_Monitor_Alerts::close( $this->user, null, $upto );
		$this->assertSame( array(), $this->ids(), 'all closed' );
		$this->assertSame( array(), get_user_meta( $this->user, Plugin_Monitor_Alerts::META_CLOSED, true ), 'nothing kept to remember' );
		$c = $this->happen( 'deleted' );
		$this->assertSame( array( $c ), $this->ids(), 'only what came after' );
	}

	public function test_closing_all_leaves_what_came_after_the_page() {
		$this->happen( 'installed' );
		$upto  = $this->ids()[0];
		$after = $this->happen( 'updated' );
		Plugin_Monitor_Alerts::close( $this->user, null, $upto );
		$this->assertSame( array( $after, ), $this->ids(), 'one the page did not show stays new' );
	}

	public function test_the_last_card_closed_alone_moves_the_mark() {
		global $wpdb;
		$wpdb->query( 'DELETE FROM ' . Plugin_Monitor_Schema::table( 'events' ) );
		$a = $this->happen( 'installed' );
		$b = $this->happen( 'updated' );
		Plugin_Monitor_Alerts::close( $this->user, $a, $b );
		Plugin_Monitor_Alerts::close( $this->user, $b, $b );
		$this->assertSame( array(), $this->ids() );
		$this->assertSame( $b, (int) get_user_meta( $this->user, Plugin_Monitor_Alerts::META_FROM, true ) );
		$this->assertSame( array(), get_user_meta( $this->user, Plugin_Monitor_Alerts::META_CLOSED, true ) );
	}

	public function test_each_user_has_their_own() {
		$this->happen( 'installed' );
		$upto  = $this->ids()[0];
		$other = self::factory()->user->create( array( 'role' => 'administrator' ) );
		Plugin_Monitor_Alerts::unseen( $other ); // Their first time.
		Plugin_Monitor_Alerts::close( $this->user, null, $upto );
		$this->assertSame( array(), $this->ids() );
		$this->assertNotEmpty( Plugin_Monitor_Alerts::unseen( $other ), 'the other still has them' );
	}

	public function test_the_card_shows_what_where_and_no_link() {
		$this->happen( 'updated' );
		set_current_screen( 'toplevel_page_plugin-monitor' );
		$html = get_echo( array( 'Plugin_Monitor_Alerts', 'render' ) );
		$this->assertStringContainsString( 'plugin-monitor-alert--updated', $html );
		$this->assertStringContainsString( 'Updated: Success Screens 1.2.0 → 1.3.0', $html );
		$this->assertStringContainsString( 'klient.no', $html );
		$this->assertStringNotContainsString( '<a ', $html );
		$this->assertStringContainsString( 'class="plugin-monitor-icon"', $html, 'the plugin\'s icon, its letter at first' );
		set_current_screen( 'dashboard' );
		$this->assertSame( '', get_echo( array( 'Plugin_Monitor_Alerts', 'render' ) ), 'only on the plugin\'s pages' );
	}

	public function test_five_cards_and_how_many_more() {
		for ( $n = 0; $n < 7; $n++ ) {
			$this->happen( 'updated' );
		}
		set_current_screen( 'toplevel_page_plugin-monitor' );
		$html = get_echo( array( 'Plugin_Monitor_Alerts', 'render' ) );
		$this->assertSame( Plugin_Monitor_Alerts::SHOWN, substr_count( $html, 'class="plugin-monitor-alert plugin-monitor-alert--' ) );
		$this->assertStringContainsString( 'And 2 more', $html, '7 updated: the signal\'s found is no alert' );
		$this->assertStringContainsString( 'Close all', $html );
	}

	public function test_only_who_sees_the_centre_gets_them() {
		$this->happen( 'updated' );
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'subscriber' ) ) );
		set_current_screen( 'toplevel_page_plugin-monitor' );
		$this->assertSame( '', get_echo( array( 'Plugin_Monitor_Alerts', 'render' ) ) );
	}

	public function test_turned_off_in_settings_they_show_to_no_one() {
		$this->happen( 'updated' );
		set_current_screen( 'toplevel_page_plugin-monitor' );
		update_option( Plugin_Monitor_Alerts::OPTION, 0 );
		$this->assertFalse( Plugin_Monitor_Alerts::is_on() );
		$this->assertSame( '', get_echo( array( 'Plugin_Monitor_Alerts', 'render' ) ) );
		update_option( Plugin_Monitor_Alerts::OPTION, 1 );
		$this->assertStringContainsString( 'plugin-monitor-alert--updated', get_echo( array( 'Plugin_Monitor_Alerts', 'render' ) ) );
	}

	public function test_on_at_first_and_an_unchecked_box_turns_it_off() {
		$this->assertTrue( Plugin_Monitor_Alerts::is_on() );
		$this->assertSame( 0, Plugin_Monitor_Alerts::sanitize_on( null ) );
		$this->assertSame( 0, Plugin_Monitor_Alerts::sanitize_on( '0' ) );
		$this->assertSame( 1, Plugin_Monitor_Alerts::sanitize_on( '1' ) );
		$_GET = array( 'tab' => 'alerts' );
		$page = get_echo( array( 'Plugin_Monitor_Settings_Page', 'render' ) );
		$_GET = array();
		$this->assertMatchesRegularExpression( '/name="plugin_monitor_alerts" value="1"\s+checked=/', $page );
		$this->assertStringContainsString( "value='plugin_monitor_alerts'", $page, 'the tab\'s own group' );
	}
}

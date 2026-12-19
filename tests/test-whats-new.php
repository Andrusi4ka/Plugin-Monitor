<?php
/** "What's new" after an update, and the changelog it reads. */

class Test_Plugin_Monitor_Whats_New extends Plugin_Monitor_TestCase {

	public function set_up() {
		parent::set_up();
		Plugin_Monitor_Roles::forget();
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		$this->forget();
	}

	/** What the class worked out for the user before. */
	private function forget() {
		$entries = new ReflectionProperty( 'Plugin_Monitor_Whats_New', 'entries' );
		$entries->setAccessible( true );
		$entries->setValue( null, null );
	}

	/**
	 * The version stored before this one.
	 *
	 * @param string|false $version false: a first install.
	 */
	private function was( $version ) {
		false === $version ? delete_option( Plugin_Monitor_Whats_New::OPTION_VERSION ) : update_option( Plugin_Monitor_Whats_New::OPTION_VERSION, $version );
		Plugin_Monitor_Whats_New::track_version();
		$this->forget();
	}

	public function test_a_first_install_has_nothing_new() {
		$this->was( false );
		$this->assertSame( array(), Plugin_Monitor_Whats_New::entries() );
		$this->assertSame( PLUGIN_MONITOR_VERSION, get_option( Plugin_Monitor_Whats_New::OPTION_VERSION ) );
	}

	public function test_an_update_shows_what_is_new_once() {
		$this->was( '0.0.1' );
		$this->assertArrayHasKey( PLUGIN_MONITOR_VERSION, Plugin_Monitor_Whats_New::entries() );
		update_user_meta( get_current_user_id(), Plugin_Monitor_Whats_New::META_SEEN, PLUGIN_MONITOR_VERSION );
		$this->forget();
		$this->assertSame( array(), Plugin_Monitor_Whats_New::entries(), 'seen' );
	}

	public function test_only_who_may_see_the_plugin_gets_it() {
		$this->was( '0.0.1' );
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'subscriber' ) ) );
		$this->forget();
		$this->assertSame( array(), Plugin_Monitor_Whats_New::entries() );
	}

	public function test_the_window_opens_on_the_plugin_screens_and_the_dashboard_tells() {
		$this->was( '0.0.1' );
		set_current_screen( 'toplevel_page_' . Plugin_Monitor_Overview_Page::SLUG );
		$window = get_echo( array( 'Plugin_Monitor_Whats_New', 'modal' ) );
		$this->assertStringContainsString( 'plugin-monitor-modal plugin-monitor-news', $window );
		$this->assertStringContainsString( 'data-plugin-monitor-close', $window );
		Plugin_Monitor_Whats_New::enqueue();
		$this->assertTrue( wp_script_is( 'plugin-monitor-modal' ), 'the shared window comes with it' );
		$this->assertContains( 'plugin-monitor-modal', wp_scripts()->registered['plugin-monitor-whats-new']->deps );
		$this->assertSame( '', get_echo( array( 'Plugin_Monitor_Whats_New', 'notice' ) ), 'no notice there' );
		set_current_screen( 'dashboard' );
		$this->assertStringContainsString( 'plugin-monitor-news-open', get_echo( array( 'Plugin_Monitor_Whats_New', 'notice' ) ) );
		set_current_screen( 'edit-post' );
		$this->assertSame( '', get_echo( array( 'Plugin_Monitor_Whats_New', 'modal' ) ), 'not elsewhere' );
	}

	public function test_the_changelog_between_two_versions() {
		$log = array(
			'1.3.0' => array( 'c' ),
			'1.2.0' => array( 'b' ),
			'1.1.0' => array( 'a' ),
			'1.0.0' => array( 'first' ),
		);
		$this->assertSame( array( '1.2.0', '1.1.0' ), array_keys( Plugin_Monitor_Changelog::between( $log, '1.0.0', '1.2.0' ) ), 'newer than seen, up to this one, newest first' );
		$this->assertSame( array( '1.2.0' ), array_keys( Plugin_Monitor_Changelog::between( $log, '', '1.2.0' ) ), 'nothing seen: this one' );
		$this->assertSame( array(), Plugin_Monitor_Changelog::between( $log, '1.3.0', '1.3.0' ) );
	}

	public function test_the_readme_changelog_is_read() {
		$log = Plugin_Monitor_Changelog::parse( "== Changelog ==\n\n= 1.1.0 =\n* Two\n* Three\n\n= 1.0.0 =\n* One\n\n== Other ==\n* Not this" );
		$this->assertSame( array( '1.1.0' => array( 'Two', 'Three' ), '1.0.0' => array( 'One' ) ), $log );
	}
}

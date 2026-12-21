<?php
/** The page without logging in: its address, password, who sees it, what it shows. */

class Test_Plugin_Monitor_Public extends Plugin_Monitor_TestCase {

	const PASSWORD = 'right-password';

	public function set_up() {
		parent::set_up();
		Plugin_Monitor_Roles::forget();
		update_option( Plugin_Monitor_Public::PATH, 'monitor' );
		update_option( Plugin_Monitor_Public_Access::PASSWORD, wp_hash_password( self::PASSWORD ) );
	}

	public function tear_down() {
		$_GET    = array();
		$_POST   = array();
		$_COOKIE = array();
		$this->activate( false );
		remove_filter( 'user_has_cap', array( 'Plugin_Monitor_Public', 'grant' ) );
		parent::tear_down();
	}

	/**
	 * @param bool $on Whether the page without logging in is being shown.
	 */
	private function activate( $on ) {
		$active = new ReflectionProperty( 'Plugin_Monitor_Public', 'active' );
		$active->setAccessible( true );
		$active->setValue( null, $on );
	}

	/**
	 * @param string $password Typed.
	 * @return true|string What check() gives.
	 */
	private function try_password( $password ) {
		$_POST = array(
			Plugin_Monitor_Public_Access::FIELD => $password,
			'_wpnonce'                          => wp_create_nonce( Plugin_Monitor_Public_Access::NONCE ),
		);
		return Plugin_Monitor_Public_Access::check();
	}

	/**
	 * A visit signed as the page signs it, ending at $until.
	 *
	 * @param int $until When it ends.
	 */
	private function cookie( $until ) {
		$sign = new ReflectionMethod( 'Plugin_Monitor_Public_Access', 'sign' );
		$sign->setAccessible( true );
		$_COOKIE[ Plugin_Monitor_Public_Access::COOKIE ] = $until . '.' . $sign->invoke( null, (string) $until );
	}

	public function test_the_address_is_made_safe() {
		$this->assertSame( 'monitor', Plugin_Monitor_Public::sanitize_path( '/Monitor/' ) );
		$this->assertSame( 'our/plugins', Plugin_Monitor_Public::sanitize_path( 'our//plugins/' ) );
		$this->assertSame( 'a-b', Plugin_Monitor_Public::sanitize_path( 'a b<script>' ) );
		$this->assertSame( '', Plugin_Monitor_Public::sanitize_path( 'wp-admin' ), 'not WordPress\'s own' );
		$this->assertSame( '', Plugin_Monitor_Public::sanitize_path( array( 'monitor' ) ) );
		$this->assertSame( home_url( '/monitor/' ), Plugin_Monitor_Public::url() );
	}

	public function test_it_is_on_only_with_an_address_and_a_password() {
		$this->assertTrue( Plugin_Monitor_Public::is_on() );
		update_option( Plugin_Monitor_Public::PATH, '' );
		$this->assertFalse( Plugin_Monitor_Public::is_on() );
		update_option( Plugin_Monitor_Public::PATH, 'monitor' );
		update_option( Plugin_Monitor_Public_Access::PASSWORD, '' );
		$this->assertFalse( Plugin_Monitor_Public::is_on() );
	}

	public function test_settings_keep_change_or_forget_the_password() {
		$old = get_option( Plugin_Monitor_Public_Access::PASSWORD );
		$this->assertSame( $old, Plugin_Monitor_Public_Access::sanitize( array( 'new' => '' ) ), 'empty keeps it' );
		$this->assertSame( $old, Plugin_Monitor_Public_Access::sanitize( null ), 'not sent keeps it' );
		$this->assertSame( $old, Plugin_Monitor_Public_Access::sanitize( array( 'new' => 'short' ) ), 'too short keeps it' );
		$this->assertNotEmpty( get_settings_errors( Plugin_Monitor_Public_Access::PASSWORD ) );
		$this->assertSame( $old, Plugin_Monitor_Public_Access::sanitize( 'a-hash-from-the-post' ), 'a hash is not taken from the form' );
		$new = Plugin_Monitor_Public_Access::sanitize( array( 'new' => 'another-password' ) );
		$this->assertTrue( wp_check_password( 'another-password', $new ) );
		$this->assertStringNotContainsString( 'another-password', $new, 'only a hash' );
		$this->assertSame( $new, Plugin_Monitor_Public_Access::sanitize( $new ), 'WordPress may save it twice' );
		$this->assertSame( '', Plugin_Monitor_Public_Access::sanitize( array( 'new' => 'another-password', 'off' => '1' ) ), 'off forgets it' );
	}

	public function test_without_the_password_it_shows_nothing() {
		$this->assertSame( '', Plugin_Monitor_Public_Access::check() );
		$this->assertSame( 'Wrong password.', $this->try_password( 'wrong-password' ) );
		$_POST = array( Plugin_Monitor_Public_Access::FIELD => self::PASSWORD, '_wpnonce' => 'bad' );
		$this->assertSame( 'The page was open too long. Try again.', Plugin_Monitor_Public_Access::check(), 'the right password without the form\'s nonce' );
		$this->assertFalse( current_user_can( Plugin_Monitor_Roles::ACCESS ) );
	}

	public function test_five_wrong_passwords_and_it_waits() {
		for ( $n = 1; $n <= Plugin_Monitor_Public_Access::TRIES; $n++ ) {
			$this->assertSame( 'Wrong password.', $this->try_password( "wrong-$n" ) );
		}
		$this->assertSame( 'Too many tries. Try again in 15 minutes.', $this->try_password( self::PASSWORD ), 'not even the right one' );
	}

	public function test_a_signed_visit_lasts_until_the_password_changes() {
		$this->cookie( time() + HOUR_IN_SECONDS );
		$this->assertTrue( Plugin_Monitor_Public_Access::check() );
		update_option( Plugin_Monitor_Public_Access::PASSWORD, wp_hash_password( 'a-new-password' ) );
		$this->assertSame( '', Plugin_Monitor_Public_Access::check(), 'a new password ends it' );
		$this->cookie( time() - 1 );
		$this->assertSame( '', Plugin_Monitor_Public_Access::check(), 'an old one has ended' );
		$_COOKIE[ Plugin_Monitor_Public_Access::COOKIE ] = ( time() + HOUR_IN_SECONDS ) . '.forged';
		$this->assertSame( '', Plugin_Monitor_Public_Access::check(), 'a made-up one' );
	}

	public function test_a_user_who_sees_the_centre_needs_no_password() {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		$this->assertTrue( Plugin_Monitor_Public_Access::check() );
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'subscriber' ) ) );
		$this->assertSame( '', Plugin_Monitor_Public_Access::check() );
	}

	public function test_links_and_forms_stay_on_the_page() {
		$this->assertStringStartsWith( admin_url( 'admin.php' ), plugin_monitor_admin_url( Plugin_Monitor_Events_Page::SLUG ) );
		$this->activate( true );
		$this->assertSame( home_url( '/monitor/?page=plugin-monitor-events&s=a.no' ), plugin_monitor_admin_url( Plugin_Monitor_Events_Page::SLUG, array( 's' => 'a.no' ) ) );
		$this->assertSame( home_url( '/monitor/' ), plugin_monitor_form_action() );
	}

	public function test_the_page_shows_the_centre_only_to_look_at() {
		$this->send( $this->signal() );
		$this->cookie( time() + HOUR_IN_SECONDS );
		$show = new ReflectionMethod( 'Plugin_Monitor_Public', 'serve' );
		$show->setAccessible( true );
		$pages = array();
		$plugin = (string) Plugin_Monitor_Plugins::all()[0]->id;
		foreach ( array( array(), array( 'plugin' => $plugin, 's' => 'nothing-like-it' ), array( 'page' => Plugin_Monitor_Events_Page::SLUG ), array( 'download' => 'report' ) ) as $get ) {
			$_GET     = $get;
			$_REQUEST = $get;
			$pages[]  = get_echo( array( $show, 'invoke' ), array( null ) );
			$this->activate( false );
		}
		$this->assertStringContainsString( 'Success Screens', $pages[0] );
		$this->assertStringContainsString( 'klient.no', $pages[1], 'a plugin\'s sites: a search in the address is not one' );
		$this->assertStringNotContainsString( 'Search sites', $pages[1], 'no search of the sites' );
		$this->assertStringNotContainsString( '>klient.no</a>', $pages[1], 'a site is text, not a link to its events' );
		$this->assertStringContainsString( 'Success Screens', $pages[3], 'no report to download: the overview' );
		$this->assertStringContainsString( 'Success Screens', $pages[2], 'no events: the overview' );
		$this->assertStringNotContainsString( 'plugin-monitor-events', $pages[2] );
		foreach ( $pages as $page ) {
			$this->assertStringContainsString( '<meta name="robots" content="noindex, nofollow">', $page );
			$this->assertStringNotContainsString( 'admin.php', $page, 'nothing leads to the admin' );
			$this->assertStringNotContainsString( 'admin-post.php', $page );
			$this->assertStringNotContainsString( 'Download report', $page, 'no report' );
			$this->assertStringNotContainsString( 'download=report', $page );
			$this->assertStringNotContainsString( 'plugin-monitor-public__bar', $page, 'no bar' );
			$this->assertStringNotContainsString( 'logout=1', $page );
			$this->assertStringNotContainsString( 'page=plugin-monitor-events', $page, 'nothing leads to the events' );
		}
	}

	public function test_the_password_form_shows_nothing_of_the_centre() {
		$this->send( $this->signal() );
		$show = new ReflectionMethod( 'Plugin_Monitor_Public', 'serve' );
		$show->setAccessible( true );
		$page = get_echo( array( $show, 'invoke' ), array( null ) );
		$this->assertStringContainsString( 'name="' . Plugin_Monitor_Public_Access::FIELD . '"', $page );
		$this->assertStringNotContainsString( 'Success Screens', $page );
		$this->assertStringNotContainsString( 'klient.no', $page );
		$this->assertFalse( Plugin_Monitor_Public::active() );
	}
}

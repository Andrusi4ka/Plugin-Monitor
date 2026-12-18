<?php
/** The lists, the pages, the buttons and GitHub's versions. */

class Test_Plugin_Monitor_Pages extends Plugin_Monitor_TestCase {

	/** @var array What GitHub answers: status, body. */
	private $github = array( 200, '{"tag_name":"v1.3.0"}' );

	/** @var array The requests to GitHub. */
	private $asked = array();

	public function set_up() {
		parent::set_up();
		add_filter( 'pre_http_request', array( $this, 'http' ), 10, 3 );
		add_filter( 'wp_redirect', array( $this, 'redirected' ) );
		// Kept from the test before: the database went back without a hook.
		Plugin_Monitor_Roles::forget();
	}

	public function tear_down() {
		$_GET = $_POST = $_REQUEST = array();
		parent::tear_down();
	}

	public function http( $response, $args, $url ) {
		$this->asked[] = array( $url, $args['user-agent'] );
		return array( 'response' => array( 'code' => $this->github[0], 'message' => '' ), 'body' => $this->github[1], 'headers' => array(), 'cookies' => array(), 'filename' => null );
	}

	public function redirected( $url ) {
		throw new Exception( $url );
	}

	private function site( $host, $version = '1.2.0', $access = array( 'administrator' => 1 ), $seen = 0 ) {
		$signal = $this->signal( array( 'site_id' => wp_generate_uuid4(), 'site' => array( 'url' => 'https://' . $host ), 'plugins' => array( array( 'version' => $version ) ) ) );
		$signal['plugins'][0]['access'] = $access;
		$this->send( $signal );
		$id = (int) Plugin_Monitor_Sites::find( $signal['site_id'] )->id;
		if ( $seen ) {
			$long_ago = plugin_monitor_datetime( time() - $seen * DAY_IN_SECONDS );
			Plugin_Monitor_Sites::update( $id, array( 'last_seen' => $long_ago, 'first_seen' => $long_ago ) );
		}
		return $id;
	}

	private function log_in( $role = 'administrator' ) {
		wp_set_current_user( self::factory()->user->create( array( 'role' => $role, 'user_login' => 'user-' . $role ) ) );
	}

	private function hosts( $args ) {
		$hosts = array_map( array( 'Plugin_Monitor_Labels', 'host' ), wp_list_pluck( Plugin_Monitor_Site_Query::items( $args + array( 'orderby' => 'url', 'order' => 'asc' ) ), 'url' ) );
		$this->assertSame( count( $hosts ), Plugin_Monitor_Site_Query::count( $args ) );
		return $hosts;
	}

	private function post( $action, $fields, $nonce = null ) {
		$_POST    = array_map( 'strval', $fields );
		$_REQUEST = array( '_wpnonce' => null === $nonce ? wp_create_nonce( $action ) : $nonce );
		try {
			do_action( 'admin_post_' . $action );
		} catch ( WPDieException $e ) {
			return 'refused';
		} catch ( Exception $e ) {
			parse_str( (string) wp_parse_url( $e->getMessage(), PHP_URL_QUERY ), $query );
			return $query['done'];
		}
	}

	private function page( $class, $get = array() ) {
		$_GET = $get;
		set_current_screen( 'plugin-monitor' );
		return get_echo( array( $class, 'render' ) );
	}

	public function test_sites_by_state() {
		$this->site( 'a.no', '1.9.0' );
		$this->site( 'b.no', '1.10.0', array( 'administrator' => 1, 'editor' => 2 ) );
		$this->site( 'c.no', '1.10.0', array(), 8 );
		Plugin_Monitor_Sites::ignore( $this->site( 'd.no' ) );
		$plugin = Plugin_Monitor_Plugins::all()[0];
		$this->assertSame( array(), $this->hosts( array( 'state' => 'outdated' ) ), 'latest not known' );
		Plugin_Monitor_Plugins::update( (int) $plugin->id, array( 'latest_version' => '1.10.0' ) );
		$this->assertSame( array( 'a.no', 'b.no', 'c.no' ), $this->hosts( array() ) );
		$this->assertSame( array( 'a.no' ), $this->hosts( array( 'state' => 'outdated' ) ) );
		$this->assertSame( array( 'b.no' ), $this->hosts( array( 'state' => 'access' ) ) );
		$this->assertSame( array( 'c.no' ), $this->hosts( array( 'state' => 'silent' ) ) );
		$this->assertSame( array( 'a.no', 'b.no' ), $this->hosts( array( 'state' => 'new' ) ) );
		$this->assertSame( array( 'd.no' ), $this->hosts( array( 'state' => 'ignored' ) ) );
		$this->assertSame( array( 'b.no' ), $this->hosts( array( 'search' => 'b.n' ) ) );
		$this->assertSame( array(), $this->hosts( array( 'search' => '%' ) ) );
		$this->assertCount( 3, $this->hosts( array( 'plugin' => (int) $plugin->id ) ) );
		$this->assertCount( 0, $this->hosts( array( 'plugin' => 999 ) ) );
		$this->assertSame( array( '1.10.0' => 2, '1.9.0' => 1 ), Plugin_Monitor_Plugins::versions( (int) $plugin->id ) );
	}

	public function test_sorting_takes_only_known_columns() {
		$this->site( 'a.no' );
		$this->assertCount( 1, Plugin_Monitor_Site_Query::items( array( 'orderby' => 'url; DROP TABLE x', 'order' => 'x' ) ) );
	}

	public function test_events_are_found() {
		$a = $this->site( 'a.no' );
		$this->send( $this->signal( array( 'events' => array( $this->event( 'activated', array( 'user' => 'ola' ) ) ) ) ) );
		$this->assertSame( 2, Plugin_Monitor_Event_Query::count( array( 'site' => $a ) ) );
		$this->assertSame( 1, Plugin_Monitor_Event_Query::count( array( 'search' => 'klient', 'type' => 'activated' ) ) );
		$this->assertSame( 0, Plugin_Monitor_Event_Query::count( array( 'search' => 'ola' ) ) );
		$this->assertSame( 1, Plugin_Monitor_Event_Query::count( array( 'type' => 'activated' ) ) );
		$this->assertSame( 'Success Screens', Plugin_Monitor_Event_Query::items( array( 'type' => 'activated' ) )[0]->plugin_name );
	}

	public function test_the_latest_version_comes_from_github() {
		$this->site( 'a.no' );
		$plugin = Plugin_Monitor_Plugins::all()[0];
		$this->log_in();
		$this->assertSame( 'saved', $this->post( Plugin_Monitor_Actions::REPOSITORY, array( 'plugin' => $plugin->id, 'repository' => 'https://github.com/Andrusi4ka/success-screens/' ) ) );
		$this->assertSame( array( array( 'https://api.github.com/repos/Andrusi4ka/success-screens/releases/latest', 'Plugin-Monitor' ) ), $this->asked );
		$plugin = Plugin_Monitor_Plugins::get( (int) $plugin->id );
		$this->assertSame( array( 'Andrusi4ka/success-screens', '1.3.0' ), array( $plugin->repository, $plugin->latest_version ) );
		// GitHub down, or a strange answer: the version known stays.
		foreach ( array( array( 500, '' ), array( 200, '{"tag_name":"<b>9</b>"}' ), array( 200, '[]' ) ) as $this->github ) {
			$this->assertSame( 'release', $this->post( Plugin_Monitor_Actions::CHECK, array() ) );
			$this->assertSame( '1.3.0', Plugin_Monitor_Plugins::get( (int) $plugin->id )->latest_version );
		}
		// Another repository: another version.
		$this->post( Plugin_Monitor_Actions::REPOSITORY, array( 'plugin' => $plugin->id, 'repository' => 'a/b' ) );
		$this->assertSame( '', Plugin_Monitor_Plugins::get( (int) $plugin->id )->latest_version );
	}

	/** @dataProvider repositories */
	public function test_repositories( $typed, $expected ) {
		$this->assertSame( $expected, Plugin_Monitor_Github::sanitize( $typed ) );
	}

	public function repositories() {
		return array(
			array( ' a/b ', 'a/b' ),
			array( 'github.com/a/b.git', 'a/b' ),
			array( 'https://evil.example/a/b', '' ),
			array( 'a/../b', '' ),
			array( 'a/..', '' ),
			array( 'a/b?x=1', '' ),
			array( 'a', '' ),
			array( array( 'a/b' ), '' ),
		);
	}

	public function test_ignoring_and_following_again() {
		$id = $this->site( 'a.no' );
		$this->log_in();
		$this->assertSame( 'ignored', $this->post( Plugin_Monitor_Actions::SITE, array( 'site' => $id, 'do' => 'ignore' ) ) );
		$this->assertSame( array(), $this->rows( 'events' ) );
		$this->assertSame( 'followed', $this->post( Plugin_Monitor_Actions::SITE, array( 'site' => $id, 'do' => 'follow' ) ) );
		$this->assertSame( array( 'a.no' ), $this->hosts( array() ) );
		$this->assertSame( 'no_site', $this->post( Plugin_Monitor_Actions::SITE, array( 'site' => 999, 'do' => 'ignore' ) ) );
	}

	public function test_buttons_need_a_manager_and_a_nonce() {
		$id = $this->site( 'a.no' );
		update_option( Plugin_Monitor_Roles::OPTION, array( 'editor' ) );
		$this->log_in( 'editor' );
		foreach ( array( Plugin_Monitor_Actions::SITE, Plugin_Monitor_Actions::REPOSITORY, Plugin_Monitor_Actions::CHECK ) as $action ) {
			$this->assertSame( 'refused', $this->post( $action, array( 'site' => $id, 'do' => 'ignore' ) ) );
		}
		$this->log_in();
		$this->assertSame( 'refused', $this->post( Plugin_Monitor_Actions::SITE, array( 'site' => $id, 'do' => 'ignore' ), 'wrong' ) );
		$this->assertSame( 'followed', $this->rows( 'sites' )[0]->status );
	}

	public function test_every_page_shows_the_site_and_nothing_unescaped() {
		$evil = '"><script>alert(1)</script>';
		$id   = $this->site( 'a.no' );
		Plugin_Monitor_Plugins::update( (int) Plugin_Monitor_Plugins::all()[0]->id, array( 'name' => $evil, 'latest_version' => '9' . $evil ) );
		Plugin_Monitor_Events::add( $id, array( 'type' => 'updated', 'plugin_id' => Plugin_Monitor_Plugins::all()[0]->id, 'role' => $evil, 'source' => 'user', 'old' => $evil ) );
		$this->log_in();
		$pages = array(
			$this->page( 'Plugin_Monitor_Overview_Page' ),
			$this->page( 'Plugin_Monitor_Sites_Page', array( 's' => $evil ) ),
			$this->page( 'Plugin_Monitor_Sites_Page' ),
			$this->page( 'Plugin_Monitor_Sites_Page', array( 'site' => (string) $id ) ),
			$this->page( 'Plugin_Monitor_Events_Page', array( 'site' => (string) $id ) ),
			$this->page( 'Plugin_Monitor_Plugins_Page' ),
		);
		foreach ( $pages as $i => $page ) {
			$this->assertStringNotContainsString( '<script>alert', $page );
			if ( ! in_array( $i, array( 1, 5 ), true ) ) {
				$this->assertStringContainsString( 'a.no', $page );
			}
		}
	}

	public function test_a_chosen_role_sees_but_gets_no_buttons() {
		$id = $this->site( 'a.no' );
		$this->log_in( 'editor' );
		$this->assertSame( '', $this->page( 'Plugin_Monitor_Sites_Page' ) );
		update_option( Plugin_Monitor_Roles::OPTION, array( 'editor' ) );
		$this->assertStringContainsString( 'a.no', $this->page( 'Plugin_Monitor_Sites_Page' ) );
		$this->assertStringNotContainsString( 'method="post"', $this->page( 'Plugin_Monitor_Sites_Page', array( 'site' => (string) $id ) ) . $this->page( 'Plugin_Monitor_Plugins_Page' ) );
	}

	public function test_the_readme_names_this_version() {
		$this->assertArrayHasKey( PLUGIN_MONITOR_VERSION, Plugin_Monitor_Changelog::read() );
		$this->assertStringContainsString( 'Stable tag: ' . PLUGIN_MONITOR_VERSION, file_get_contents( PLUGIN_MONITOR_DIR . 'readme.txt' ) );
	}
}

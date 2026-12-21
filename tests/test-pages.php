<?php
/** The pages: they only show what the sites report. */

class Test_Plugin_Monitor_Pages extends Plugin_Monitor_TestCase {

	/** @var string[] Addresses the centre asked: it must ask none. */
	private $asked = array();

	public function set_up() {
		parent::set_up();
		add_filter( 'pre_http_request', array( $this, 'http' ), 10, 3 );
		// Kept from the test before: the database went back without a hook.
		Plugin_Monitor_Roles::forget();
	}

	public function tear_down() {
		$_GET = array();
		parent::tear_down();
	}

	public function http( $response, $args, $url ) {
		$this->asked[] = $url;
		return new WP_Error( 'test', 'No requests in the tests.' );
	}

	/**
	 * A site that reports Success Screens.
	 *
	 * @param string $host   Address.
	 * @param array  $plugin What to change in the plugin's report: version, available, status, access.
	 * @param int    $seen   Days since its last signal.
	 * @return int Site.
	 */
	private function site( $host, $plugin = array(), $seen = 0 ) {
		$signal = $this->signal( array( 'site_id' => wp_generate_uuid4(), 'site' => array( 'url' => 'https://' . $host ) ) );
		$signal['plugins'][0] = $plugin + array( 'access' => array( 'administrator' => 1 ) ) + $signal['plugins'][0];
		$this->send( $signal );
		$id = (int) Plugin_Monitor_Sites::find( $signal['site_id'] )->id;
		if ( $seen ) {
			$long_ago = plugin_monitor_datetime( time() - $seen * DAY_IN_SECONDS );
			Plugin_Monitor_Sites::update( $id, array( 'last_seen' => $long_ago, 'first_seen' => $long_ago ) );
		}
		return $id;
	}

	private function plugin() {
		return (int) Plugin_Monitor_Plugins::all()[0]->id;
	}

	private function log_in( $role = 'administrator' ) {
		wp_set_current_user( self::factory()->user->create( array( 'role' => $role, 'user_login' => 'user-' . $role ) ) );
	}

	/**
	 * A site ignored before version 0.4.0: its data was erased then.
	 *
	 * @param int $id Site.
	 */
	private function ignored( $id ) {
		global $wpdb;
		Plugin_Monitor_Sites::update( $id, array( 'status' => Plugin_Monitor_Sites::STATUS_IGNORED ) );
		$wpdb->delete( Plugin_Monitor_Schema::table( 'installations' ), array( 'site_id' => $id ) );
		$wpdb->delete( Plugin_Monitor_Schema::table( 'events' ), array( 'site_id' => $id ) );
	}

	private function page( $class, $get = array() ) {
		$_GET     = $get;
		$_REQUEST = $get; // WordPress reads the page number there.
		set_current_screen( 'plugin-monitor' );
		return get_echo( array( $class, 'render' ) );
	}

	private function card() {
		return Plugin_Monitor_Plugins::cards()[0];
	}

	public function test_the_newest_version_is_the_highest_run_or_offered() {
		global $wpdb;
		$this->site( 'a.no', array( 'version' => '1.2.0' ) );
		$b = $this->site( 'b.no', array( 'version' => '1.10.0' ) );
		$this->site( 'c.no', array( 'version' => '1.9.0', 'available' => '1.0.0' ) );
		$this->ignored( $this->site( 'd.no', array( 'version' => '2.0.0' ) ) );
		$card = $this->card();
		$this->assertSame( array( 3, '1.10.0', 2 ), array( $card->sites, $card->latest, $card->outdated ), 'ignored sites left out; 1.10 is above 1.9' );
		$this->assertSame( '', $wpdb->get_var( 'SELECT available_version FROM ' . Plugin_Monitor_Schema::table( 'installations' ) . " WHERE version = '1.9.0'" ), 'an older version offered is not kept' );
		$this->site( 'e.no', array( 'version' => '1.2.0', 'available' => '1.11.0' ) );
		$card = $this->card();
		$this->assertSame( array( 4, '1.11.0', 4 ), array( $card->sites, $card->latest, $card->outdated ), 'a release no site runs yet, offered by WordPress on one' );
		$wpdb->update( Plugin_Monitor_Schema::table( 'installations' ), array( 'status' => 'deleted' ), array( 'site_id' => $b ) );
		$this->assertSame( 3, $this->card()->sites, 'deleted ones not counted' );
	}

	public function test_the_plugin_page_puts_the_sites_to_update_first() {
		$this->site( 'a.no', array( 'version' => '1.3.0' ) );
		$this->site( 'b.no', array( 'version' => '1.2.0', 'status' => 'inactive' ) );
		$this->site( 'c.no', array( 'version' => '1.3.0', 'access' => array( 'administrator' => 1, 'editor' => 2 ) ), 8 );
		$this->log_in();
		$page = $this->page( 'Plugin_Monitor_Overview_Page', array( 'plugin' => (string) $this->plugin() ) );
		$this->assertLessThan( strpos( $page, 'a.no' ), strpos( $page, 'b.no' ), 'the one to update first' );
		$this->assertLessThan( strpos( $page, 'c.no' ), strpos( $page, 'a.no' ) );
		foreach ( array( 'Needs an update', 'Not active', 'No contact since', 'Editor: 2' ) as $text ) {
			$this->assertSame( 1, substr_count( $page, $text ), $text );
		}
		$this->assertSame( 2, substr_count( $page, 'Up to date' ), 'the others say they are up to date' );
		$this->assertSame( 2, substr_count( $page, '>Active</span>' ), 'and that they are active' );
		$this->assertStringContainsString( 'Not active since <time', $page );
		$this->assertStringContainsString( 'plugin=' . $this->plugin(), $page, 'the name of a site leads to its events' );
	}

	public function test_a_deleted_one_shows_at_the_end_and_counts_nowhere() {
		$this->site( 'a.no', array( 'version' => '1.3.0' ) );
		$this->site( 'b.no', array( 'version' => '1.9.0', 'status' => 'deleted' ) );
		$this->site( 'c.no', array( 'version' => '1.2.0' ) );
		$this->log_in();
		$page = $this->page( 'Plugin_Monitor_Overview_Page', array( 'plugin' => (string) $this->plugin() ) );
		$this->assertStringContainsString( 'Deleted on <time', $page );
		$this->assertGreaterThan( strpos( $page, '>a.no</a>' ), strpos( $page, '>b.no</a>' ), 'after those still there' );
		$this->assertSame( 1, substr_count( $page, 'Needs an update' ), '1.3.0 is the newest: a deleted 1.9.0 does not count' );
		$this->assertSame( 2, $this->card()->sites );
	}

	public function test_the_sites_come_50_a_page() {
		$key = new ReflectionMethod( 'Plugin_Monitor_Rate_Limit', 'key' );
		$key->setAccessible( true );
		for ( $n = 10; $n <= 60; $n++ ) {
			$this->site( "s$n.no" );
			foreach ( array( Plugin_Monitor_Rate_Limit::sender(), 'all' ) as $who ) {
				delete_transient( $key->invoke( null, 'new', $who ) ); // 51 new sites at once are no attack here.
			}
		}
		$this->log_in();
		$args = array( 'plugin' => (string) $this->plugin(), 'orderby' => 'site' );
		$this->assertSame( 50, substr_count( $this->page( 'Plugin_Monitor_Overview_Page', $args ), '.no</a>' ) );
		$page = $this->page( 'Plugin_Monitor_Overview_Page', $args + array( 'paged' => '2' ) );
		$this->assertSame( 1, substr_count( $page, '.no</a>' ) );
		$this->assertStringContainsString( '>s60.no</a>', $page, 'the last in that order' );
		$this->assertStringContainsString( 'tablenav-pages', $page );
	}

	public function test_the_cards_come_20_a_page_and_the_search_stays() {
		for ( $n = 10; $n <= 34; $n++ ) {
			Plugin_Monitor_Plugins::id( "plugin-$n", "Plugin $n" );
		}
		$this->log_in();
		$first = $this->page( 'Plugin_Monitor_Overview_Page' );
		$this->assertSame( Plugin_Monitor_Overview_Page::CARDS_PER_PAGE, substr_count( $first, 'class="plugin-monitor-pcard"' ) );
		$this->assertStringContainsString( 'Plugin 10', $first, 'by name' );
		$this->assertStringContainsString( 'tablenav-pages', $first );
		$second = $this->page( 'Plugin_Monitor_Overview_Page', array( 'paged' => '2' ) );
		$this->assertSame( 5, substr_count( $second, 'class="plugin-monitor-pcard"' ) );
		$this->assertStringContainsString( 'Plugin 34', $second, 'the last' );
		$found = $this->page( 'Plugin_Monitor_Overview_Page', array( 's' => 'Plugin 2' ) );
		$this->assertSame( 10, substr_count( $found, 'class="plugin-monitor-pcard"' ), 'a search of 10 fits on one page' );
		$this->assertSame( 0, Plugin_Monitor_Overview_Page::CARDS_PER_PAGE % 20, 'whole rows of 4 and of 5' );
	}

	public function test_a_heading_sorts_the_sites() {
		$this->site( 'a.no', array( 'version' => '1.3.0' ) );
		$this->site( 'b.no', array( 'version' => '1.10.0' ) );
		$this->site( 'c.no', array( 'version' => '1.2.0' ) );
		$this->log_in();
		$order = function ( $args ) {
			$page = $this->page( 'Plugin_Monitor_Overview_Page', array( 'plugin' => (string) $this->plugin() ) + $args );
			$at   = array_map( function ( $host ) use ( $page ) { return strpos( $page, '>' . $host . '</a>' ); }, array( 'a.no', 'b.no', 'c.no' ) );
			asort( $at );
			return implode( ',', array_keys( $at ) );
		};
		$this->assertSame( '2,0,1', $order( array( 'orderby' => 'version', 'order' => 'asc' ) ), 'as versions, not as text' );
		$this->assertSame( '2,1,0', $order( array( 'orderby' => 'site', 'order' => 'desc' ) ) );
		$this->assertSame( '0,2,1', $order( array( 'orderby' => 'nonsense' ) ), 'unknown: those to update first' );
		$page = $this->page( 'Plugin_Monitor_Overview_Page', array( 'plugin' => (string) $this->plugin(), 'orderby' => 'version', 'order' => 'asc' ) );
		$this->assertStringContainsString( 'class="manage-column sorted asc" aria-sort="ascending"', $page );
		$this->assertStringContainsString( 'orderby=version&#038;order=desc', $page, 'a second click turns it round' );
	}

	public function test_the_sites_are_searched_by_address() {
		$this->site( 'kafe.no' );
		$this->site( 'hotell.no' );
		$this->log_in();
		$args = array( 'plugin' => (string) $this->plugin(), 'orderby' => 'contact', 'order' => 'desc', 's' => 'KAFE' );
		$page = $this->page( 'Plugin_Monitor_Overview_Page', $args );
		$this->assertStringContainsString( '>kafe.no</a>', $page );
		$this->assertStringNotContainsString( '>hotell.no</a>', $page );
		$this->assertStringContainsString( 'name="orderby" value="contact"', $page, 'the order stays' );
		$this->assertStringContainsString( 's=KAFE&#038;orderby=version', $page, 'and so does the search' );
		$this->assertStringContainsString( 'Nothing found.', $this->page( 'Plugin_Monitor_Overview_Page', array( 's' => 'x' ) + $args ) );
	}

	public function test_the_plugin_page_tells_when_a_site_updated_it() {
		$site = array( 'site_id' => wp_generate_uuid4(), 'site' => array( 'url' => 'https://a.no' ) );
		$this->send( $this->signal( $site ) );
		$this->send( $this->signal( $site + array( 'plugins' => array( array( 'version' => '1.3.0' ) ) ) ) );
		$this->log_in();
		$page = $this->page( 'Plugin_Monitor_Overview_Page', array( 'plugin' => (string) $this->plugin() ) );
		$this->assertStringNotContainsString( 'from 1.2.0', $page, 'the version before is in the events' );
		$this->assertStringContainsString( '>' . esc_html( wp_date( get_option( 'date_format' ) ) ) . '</time>', $page, 'the date, not how long ago' );
	}

	public function test_the_overview_shows_the_plugins_as_cards() {
		$this->site( 'a.no', array( 'version' => '1.2.0' ) );
		$this->site( 'b.no', array( 'version' => '1.3.0', 'description' => 'Ready-made success screens.', 'author' => 'Relevant AS', 'repository' => 'Andrusi4ka/success-screens', 'changelog' => array( array( 'version' => '1.3.0', 'notes' => array( 'Faster.' ) ) ), 'screenshots' => array( array( 'path' => 'docs/screenshot.png', 'caption' => 'The editor' ) ) ) );
		$this->log_in();
		$page = $this->page( 'Plugin_Monitor_Overview_Page' );
		$this->assertSame( 1, substr_count( $page, 'class="plugin-monitor-pcard"' ) );
		foreach ( array( 'Success Screens', 'On 2 sites', '1 site needs an update', 'plugin=' . $this->plugin(), 'data-plugin-monitor-icon="https://raw.githubusercontent.com/Andrusi4ka/success-screens/v1.3.0/docs/icon.svg"', 'Ready-made success screens.', 'By Relevant AS', 'aria-controls="plugin-monitor-details-', 'href="https://github.com/Andrusi4ka/success-screens"', 'https://github.com/Andrusi4ka/success-screens/releases/latest/download/success-screens.zip', '<li>Faster.</li>', 'src="https://raw.githubusercontent.com/Andrusi4ka/success-screens/v1.3.0/docs/screenshot.png"', '<figcaption>The editor</figcaption>', 'role="tab"', '>Screenshots</button>' ) as $text ) {
			$this->assertStringContainsString( $text, $page );
		}
		$this->assertStringNotContainsString( 'a.no', $page );
	}

	public function test_the_overview_search_looks_in_the_names() {
		$this->site( 'a.no' );
		$this->assertCount( 1, Plugin_Monitor_Plugins::cards( 'success' ) );
		$this->assertCount( 0, Plugin_Monitor_Plugins::cards( '%' ), 'a % is looked for as it is' );
		$this->log_in();
		$page = $this->page( 'Plugin_Monitor_Overview_Page', array( 's' => 'nothing like it' ) );
		$this->assertStringContainsString( 'Nothing found.', $page );
		$this->assertStringContainsString( 'value="nothing like it"', $page );
	}

	public function test_events_are_found() {
		$a = $this->site( 'a.no' );
		$this->send( $this->signal( array( 'events' => array( $this->event( 'activated', array( 'user' => 'ola' ) ) ) ) ) );
		$this->assertSame( 1, Plugin_Monitor_Event_Query::count( array( 'site' => $a ) ), 'found' );
		$this->assertSame( 1, Plugin_Monitor_Event_Query::count( array( 'search' => 'klient', 'type' => 'activated' ) ) );
		$this->assertSame( 0, Plugin_Monitor_Event_Query::count( array( 'search' => 'ola' ) ) );
		$this->assertSame( 1, Plugin_Monitor_Event_Query::count( array( 'type' => 'activated' ) ) );
		$this->assertSame( 'Success Screens', Plugin_Monitor_Event_Query::items( array( 'type' => 'activated' ) )[0]->plugin_name );
		Plugin_Monitor_Events::add( $a, array( 'type' => 'site_added' ) );
		$this->assertSame( 1, Plugin_Monitor_Event_Query::count( array( 'site' => $a ) ), 'one kept from before 0.4.0 is not shown' );
	}

	public function test_events_look_like_the_sites_of_a_plugin() {
		$this->site( 'b.no' );
		$this->site( 'a.no', array( 'version' => '1.3.0' ) );
		$this->send( $this->signal( array( 'events' => array( $this->event( 'deactivated' ) ) ) ) );
		$this->log_in();
		$page = $this->page( 'Plugin_Monitor_Overview_Page', array( 'plugin' => (string) $this->plugin() ) );
		$this->assertStringContainsString( 's=a.no&#038;plugin=' . $this->plugin() . '">a.no</a>', $page, 'a site leads to its events by the search' );
		$events = $this->page( 'Plugin_Monitor_Events_Page', array( 's' => 'klient' ) );
		$this->assertStringContainsString( 'value="klient"', $events );
		$this->assertStringContainsString( '>Deactivated</td>', $events, 'plain text, no tag' );
		$this->assertStringNotContainsString( 'plugin-monitor-tag', $events );
		$this->assertStringNotContainsString( '>a.no</a>', $events, 'only the sites searched for' );
		$this->assertStringContainsString( 'plugin-monitor-table', $events );
		$this->assertStringNotContainsString( 'All sites', $events );
		$sorted = Plugin_Monitor_Event_Query::items( array( 'orderby' => 'site', 'order' => 'asc' ) );
		$this->assertSame( 'https://a.no', $sorted[0]->url );
		$this->assertSame( 'https://klient.no', end( $sorted )->url );
		$order = array_flip( array_keys( Plugin_Monitor_Labels::event_types() ) );
		$types = array_map(
			function ( $event ) use ( $order ) {
				return $order[ $event->type ];
			},
			Plugin_Monitor_Event_Query::items( array( 'orderby' => 'type', 'order' => 'asc' ) )
		);
		$sorted = $types;
		sort( $sorted );
		$this->assertSame( $sorted, $types, 'by what happened, in the order of the filter' );
	}

	public function test_every_page_shows_nothing_unescaped() {
		$evil = '"><script>alert(1)</script>';
		$id   = $this->site( 'a.no' );
		Plugin_Monitor_Plugins::update( $this->plugin(), array( 'name' => $evil ) );
		Plugin_Monitor_Events::add( $id, array( 'type' => 'updated', 'plugin_id' => $this->plugin(), 'role' => $evil, 'source' => 'user', 'old' => $evil ) );
		$this->log_in();
		$pages = array(
			$this->page( 'Plugin_Monitor_Overview_Page' ),
			$this->page( 'Plugin_Monitor_Overview_Page', array( 's' => $evil ) ),
			$this->page( 'Plugin_Monitor_Overview_Page', array( 'plugin' => (string) $this->plugin() ) ),
			$this->page( 'Plugin_Monitor_Events_Page', array( 's' => 'a.no' ) ),
		);
		foreach ( $pages as $i => $page ) {
			$this->assertStringNotContainsString( '<script>alert', $page );
			if ( $i > 1 ) {
				$this->assertStringContainsString( 'a.no', $page );
			}
		}
	}

	public function test_a_chosen_role_sees_the_plugins() {
		$this->site( 'a.no' );
		$this->log_in( 'editor' );
		$this->assertSame( '', $this->page( 'Plugin_Monitor_Overview_Page' ) );
		update_option( Plugin_Monitor_Roles::OPTION, array( 'editor' ) );
		$this->assertStringContainsString( 'Success Screens', $this->page( 'Plugin_Monitor_Overview_Page' ) );
	}

	public function test_the_pages_only_show_even_to_administrators() {
		$this->site( 'a.no' );
		$this->ignored( $this->site( 'b.no' ) );
		$this->log_in();
		$pages = $this->page( 'Plugin_Monitor_Overview_Page' )
			. $this->page( 'Plugin_Monitor_Overview_Page', array( 'plugin' => (string) $this->plugin() ) )
			. $this->page( 'Plugin_Monitor_Events_Page' );
		$this->assertStringContainsString( 'a.no', $pages );
		$this->assertStringNotContainsString( 'b.no', $pages );
		$this->assertStringNotContainsString( 'method="post"', $pages );
		$this->assertStringNotContainsString( 'admin-post.php', $pages );
		foreach ( array( 'site', 'repository', 'check', 'ask', 'update' ) as $action ) {
			$this->assertFalse( has_action( 'admin_post_plugin_monitor_' . $action ), $action );
		}
		$this->assertFalse( class_exists( 'Plugin_Monitor_Sites_Page' ), 'no list of sites any more' );
		$this->assertSame( array(), $this->asked, 'the centre asks no site and not GitHub' );
	}

	public function test_the_readme_names_this_version() {
		$this->assertArrayHasKey( PLUGIN_MONITOR_VERSION, Plugin_Monitor_Changelog::read() );
		$this->assertStringContainsString( 'Stable tag: ' . PLUGIN_MONITOR_VERSION, file_get_contents( PLUGIN_MONITOR_DIR . 'readme.txt' ) );
	}
}

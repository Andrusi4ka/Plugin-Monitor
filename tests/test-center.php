<?php
/** The centre itself: tables, keys, address, history, roles, pages, uninstall. */

class Test_Plugin_Monitor_Center extends Plugin_Monitor_TestCase {

	public function test_the_tables_are_there() {
		$this->assertTrue( Plugin_Monitor_Schema::is_installed() );
		$this->assertSame( Plugin_Monitor_Schema::VERSION, get_option( Plugin_Monitor_Schema::OPTION ) );
	}

	public function test_names_stored_by_an_earlier_version_are_erased() {
		global $wpdb;
		$table = Plugin_Monitor_Schema::table( 'events' );
		Plugin_Monitor_Events::add( 1, array( 'type' => 'updated', 'role' => 'editor' ) );
		$wpdb->query( "ALTER TABLE {$table} ADD user_login varchar(60) NOT NULL DEFAULT 'ola'" );
		update_option( Plugin_Monitor_Schema::OPTION, '2' );
		Plugin_Monitor_Schema::maybe_upgrade();
		$row = $this->rows( 'events' )[0];
		$this->assertObjectNotHasProperty( 'user_login', $row );
		$this->assertSame( array( 'updated', 'editor', Plugin_Monitor_Schema::VERSION ), array( $row->type, $row->user_role, get_option( Plugin_Monitor_Schema::OPTION ) ) );
		// Changing a table ends the test's transaction: clean up by hand.
		$wpdb->query( "DELETE FROM {$table}" );
		self::commit_transaction();
	}

	public function test_what_an_earlier_version_knew_from_github_is_dropped() {
		global $wpdb;
		$table = Plugin_Monitor_Schema::table( 'plugins' );
		$this->send( $this->signal() );
		$wpdb->query( "UPDATE {$table} SET repository = 'a/b'" );
		$wpdb->query( "ALTER TABLE {$table} ADD latest_version varchar(50) NOT NULL DEFAULT '9', ADD latest_checked datetime DEFAULT NULL" );
		wp_schedule_event( time(), 'daily', Plugin_Monitor_Schema::GITHUB_HOOK );
		update_option( Plugin_Monitor_Schema::OPTION, '3' );
		Plugin_Monitor_Schema::maybe_upgrade();
		$row = $this->rows( 'plugins' )[0];
		$this->assertArrayNotHasKey( 'latest_version', (array) $row );
		$this->assertArrayNotHasKey( 'latest_checked', (array) $row );
		$this->assertSame( 'a/b', $row->repository, 'the repository typed in before is kept, until a beacon tells it' );
		$this->assertSame( 'success-screens', $row->slug );
		$this->assertFalse( wp_next_scheduled( Plugin_Monitor_Schema::GITHUB_HOOK ) );
		$this->assertSame( Plugin_Monitor_Schema::VERSION, get_option( Plugin_Monitor_Schema::OPTION ) );
		// Changing a table ends the test's transaction: clean up by hand.
		foreach ( Plugin_Monitor_Schema::TABLES as $name ) {
			$wpdb->query( 'DELETE FROM ' . Plugin_Monitor_Schema::table( $name ) );
		}
		self::commit_transaction();
	}

	public function test_the_address_file_is_signed() {
		$file   = json_decode( Plugin_Monitor_Address::file(), true );
		$verify = function ( $address, $purpose = 'address' ) use ( $file ) {
			$message = "plugin-monitor\n" . $purpose . "\n1\n" . $address . "\n" . $file['issued'];
			return sodium_crypto_sign_verify_detached( base64_decode( $file['signature'] ), $message, base64_decode( Plugin_Monitor_Keys::public_key() ) );
		};
		$this->assertTrue( $verify( $file['address'] ) );
		$this->assertFalse( $verify( 'https://evil.example/' ) );
		$this->assertFalse( $verify( $file['address'], 'request' ) );
	}

	public function test_the_address_file_changes_only_with_the_address() {
		$first = Plugin_Monitor_Address::file();
		$this->assertSame( $first, Plugin_Monitor_Address::file() );
		update_option( 'home', 'https://monitor.example' );
		$moved = json_decode( Plugin_Monitor_Address::file(), true );
		$this->assertStringStartsWith( 'https://monitor.example/', $moved['address'] );
		$this->assertGreaterThan( json_decode( $first, true )['issued'], $moved['issued'] );
	}

	public function test_a_damaged_key_is_never_replaced() {
		update_option( Plugin_Monitor_Keys::OPTION, 'damaged' );
		$this->expectException( RuntimeException::class );
		Plugin_Monitor_Keys::public_key();
	}

	public function test_old_events_are_deleted() {
		Plugin_Monitor_Events::add( 1, array( 'type' => 'updated', 'at' => strtotime( '-13 months' ) ) );
		Plugin_Monitor_Events::add( 1, array( 'type' => 'activated', 'at' => strtotime( '-11 months' ) ) );
		Plugin_Monitor_Cleanup::run();
		$this->assertSame( array( 'activated' ), $this->types() );
	}

	public function test_retention_stays_in_its_range() {
		$this->assertSame( array( 12, 12, 1, 120 ), array_map( array( 'Plugin_Monitor_Settings', 'sanitize_retention' ), array( 'x', '0', '1', '999' ) ) );
	}

	public function test_only_chosen_roles_have_access() {
		$editor = self::factory()->user->create_and_get( array( 'role' => 'editor' ) );
		$this->assertFalse( $editor->has_cap( Plugin_Monitor_Roles::ACCESS ) );
		update_option( Plugin_Monitor_Roles::OPTION, array( 'editor', 'nobody' ) );
		$this->assertSame( array( 'editor' ), Plugin_Monitor_Roles::allowed() );
		$this->assertTrue( $editor->has_cap( Plugin_Monitor_Roles::ACCESS ) );
	}

	public function test_the_settings_page_never_shows_the_secret_key() {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		$_GET = array( 'tab' => 'connection' );
		$page = get_echo( array( 'Plugin_Monitor_Settings_Page', 'render' ) );
		$_GET = array();
		$this->assertStringContainsString( esc_attr( Plugin_Monitor_Keys::public_key() ), $page );
		$pair = base64_decode( get_option( Plugin_Monitor_Keys::OPTION ) );
		$this->assertStringNotContainsString( get_option( Plugin_Monitor_Keys::OPTION ), $page );
		$this->assertStringNotContainsString( base64_encode( sodium_crypto_sign_secretkey( $pair ) ), $page );
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'editor' ) ) );
		$this->assertSame( '', get_echo( array( 'Plugin_Monitor_Settings_Page', 'render' ) ) );
	}

	public function test_uninstall_leaves_nothing() {
		global $wpdb;
		$this->send( $this->signal() );
		Plugin_Monitor_Address::file();
		$user = self::factory()->user->create();
		update_user_meta( $user, Plugin_Monitor_Language::KEY, 'uk' );
		define( 'WP_UNINSTALL_PLUGIN', 'plugin-monitor/plugin-monitor.php' );
		// The real tables, not the test suite's temporary ones.
		remove_filter( 'query', array( $this, '_drop_temporary_tables' ) );
		remove_filter( 'query', array( $this, '_create_temporary_tables' ) );
		require PLUGIN_MONITOR_DIR . 'uninstall.php';
		$this->assertSame( array(), $wpdb->get_col( "SHOW TABLES LIKE '%plugin\\_monitor\\_%'" ) );
		$this->assertSame( array(), $wpdb->get_col( "SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE '%plugin\\_monitor%'" ) );
		$this->assertSame( '', get_user_meta( $user, Plugin_Monitor_Language::KEY, true ) );
		Plugin_Monitor_Schema::maybe_upgrade();
		$this->assertTrue( Plugin_Monitor_Schema::is_installed() );
	}
}

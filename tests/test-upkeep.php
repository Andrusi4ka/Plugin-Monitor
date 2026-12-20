<?php
/** The daily tasks and the centre's own updates. */

class Test_Plugin_Monitor_Upkeep extends Plugin_Monitor_TestCase {

	const HOOKS = array( Plugin_Monitor_Cleanup::HOOK, Plugin_Monitor_Releases::HOOK );

	/**
	 * @return bool[] Which daily tasks are scheduled.
	 */
	private function scheduled() {
		return array_map( 'boolval', array_map( 'wp_next_scheduled', self::HOOKS ) );
	}

	public function test_the_daily_tasks_come_and_go_with_the_plugin() {
		Plugin_Monitor_Schedule::unschedule();
		$this->assertSame( array( false, false ), $this->scheduled() );
		Plugin_Monitor_Schedule::schedule();
		$this->assertSame( array( true, true ), $this->scheduled() );
		$this->assertSame( 'hourly', wp_get_schedule( Plugin_Monitor_Releases::HOOK ) );
		$this->assertSame( 'daily', wp_get_schedule( Plugin_Monitor_Cleanup::HOOK ) );
		$first = wp_next_scheduled( Plugin_Monitor_Cleanup::HOOK );
		Plugin_Monitor_Schedule::schedule();
		$this->assertSame( $first, wp_next_scheduled( Plugin_Monitor_Cleanup::HOOK ) );
		do_action( 'deactivate_' . plugin_basename( PLUGIN_MONITOR_FILE ) );
		$this->assertSame( array( false, false ), $this->scheduled() );
	}

	public function test_each_daily_task_does_its_work() {
		foreach ( self::HOOKS as $hook ) {
			$this->assertTrue( has_action( $hook ), $hook );
		}
		Plugin_Monitor_Events::add( 1, array( 'type' => 'updated', 'at' => strtotime( '-13 months' ) ) );
		do_action( Plugin_Monitor_Cleanup::HOOK );
		$this->assertSame( array(), $this->types() );
	}

	public function test_a_working_copy_gets_no_updates() {
		add_filter( 'plugin_monitor_is_working_copy', '__return_true' );
		set_current_screen( 'plugins' );
		Plugin_Monitor_Updates::start();
		$this->assertFalse( has_filter( 'puc_request_info_result-plugin-monitor' ) );
		$this->assertFalse( wp_next_scheduled( 'puc_cron_check_updates-plugin-monitor' ) );
	}

	public function test_the_plugin_row_has_its_links() {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		add_filter( 'plugin_monitor_is_working_copy', '__return_false' );
		add_filter( 'pre_http_request', function () {
			return array( 'headers' => array(), 'body' => '', 'response' => array( 'code' => 404, 'message' => '' ), 'cookies' => array() );
		} );
		set_current_screen( 'plugins' );
		// Without WordPress's own listeners: they send headers.
		remove_all_actions( 'admin_init' );
		Plugin_Monitor_Updates::start();
		do_action( 'admin_init' );
		$file = plugin_basename( PLUGIN_MONITOR_FILE );
		$meta = implode( ' | ', apply_filters( 'plugin_row_meta', array(), $file, get_plugin_data( PLUGIN_MONITOR_FILE ), 'all' ) );
		$this->assertStringContainsString( 'View details', $meta );
		$this->assertStringContainsString( 'Check for updates', $meta );
	}
}

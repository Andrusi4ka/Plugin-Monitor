<?php
/** The version of each plugin's latest release, read on GitHub. */

class Test_Plugin_Monitor_Releases extends Plugin_Monitor_TestCase {

	/** @var string[] Addresses asked. */
	private $asked = array();

	/**
	 * A plugin reported with a repository, then one run with GitHub's answer.
	 */
	private function run_with( $status, $body, $repository = 'Andrusi4ka/success-screens' ) {
		$this->send( $this->signal( array( 'plugins' => array( array( 'repository' => $repository ) ) ) ) );
		$this->asked = array();
		remove_all_filters( 'pre_http_request' );
		add_filter(
			'pre_http_request',
			function ( $answer, $args, $url ) use ( $status, $body ) {
				$this->asked[] = $url;
				$this->assertSame( 'Plugin-Monitor', $args['user-agent'], 'the centre\'s address stays here' );
				return $status ? array( 'headers' => array(), 'body' => $body, 'response' => array( 'code' => $status, 'message' => '' ), 'cookies' => array() ) : new WP_Error( 'down' );
			},
			10,
			3
		);
		Plugin_Monitor_Releases::run();
		return Plugin_Monitor_Plugins::cards()[0];
	}

	public function test_a_release_counts_before_any_site_knows_it() {
		$card = $this->run_with( 200, '{"version":"1.10.0"}' );
		$this->assertSame( 'https://github.com/Andrusi4ka/success-screens/releases/latest/download/update.json', $this->asked[0] );
		$this->assertSame( array( '1.10.0', 1 ), array( $card->latest, $card->outdated ) );
	}

	public function test_a_site_with_a_newer_version_wins() {
		$this->assertSame( '1.2.0', $this->run_with( 200, '{"version":"1.1.0"}' )->latest );
	}

	public function test_a_plugin_on_no_site_has_its_version() {
		$plugin = $this->run_with( 200, '{"version":"2.0.0"}' );
		Plugin_Monitor_Plugins::release( $plugin, array() );
		$this->assertSame( array( 0, '2.0.0', 0 ), array( $plugin->sites, $plugin->latest, $plugin->outdated ) );
	}

	public function test_no_useful_answer_changes_nothing() {
		$this->run_with( 200, '{"version":"2.0.0"}' );
		foreach ( array( array( 0, '' ), array( 500, '' ), array( 200, '<html>' ), array( 200, '{"version":"<b>9</b>"}' ), array( 200, '{"version":["9"]}' ) ) as $answer ) {
			$this->assertSame( '2.0.0', $this->run_with( $answer[0], $answer[1] )->latest, wp_json_encode( $answer ) );
		}
		$this->assertSame( '1.2.0', $this->run_with( 404, '' )->latest, 'the release is gone' );
	}

	public function test_only_our_own_repositories_are_read_and_offered() {
		foreach ( array( 'evil/success-screens', 'Andrusi4ka-evil/x', '../x', '' ) as $repository ) {
			$card = $this->run_with( 200, '{"version":"9.0.0"}', $repository );
			$this->assertSame( array( 'https://api.github.com/users/Andrusi4ka/repos?per_page=100&sort=pushed' ), $this->asked, $repository );
			$this->assertSame( '1.2.0', $card->latest );
			ob_start();
			plugin_monitor_view( 'plugin-details', array( 'plugin' => $card, 'id' => 'x' ) );
			$this->assertStringNotContainsString( '.zip', ob_get_clean(), $repository );
		}
	}
}

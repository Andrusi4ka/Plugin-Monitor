<?php
/** Our plugins found on GitHub, before any site has them. */

class Test_Plugin_Monitor_Catalog extends Plugin_Monitor_TestCase {

	const API = 'https://api.github.com/users/Andrusi4ka/repos?per_page=100&sort=pushed';

	/** @var array What GitHub has: address => text; null when it cannot be reached. Anything else: 404. */
	private $github = array();

	/** @var string[] Addresses asked. */
	private $asked = array();

	public function set_up() {
		parent::set_up();
		add_filter( 'pre_http_request', array( $this, 'http' ), 10, 3 );
		$this->repositories( array( 'WP-Steps' => '-2 days', 'React-Hook-Form' => '-1 year', 'Plugin-Monitor' => '-1 day' ) );
		$this->release( 'WP-Steps', '1.2.0', 'wp-steps.zip' );
	}

	public function http( $answer, $args, $url ) {
		$this->asked[] = $url;
		$this->assertSame( 'Plugin-Monitor', $args['user-agent'], 'the centre\'s address stays here' );
		if ( array_key_exists( $url, $this->github ) && null === $this->github[ $url ] ) {
			return new WP_Error( 'down' );
		}
		$there = isset( $this->github[ $url ] );
		return array( 'headers' => array(), 'body' => $there ? $this->github[ $url ] : 'Not Found', 'response' => array( 'code' => $there ? 200 : 404, 'message' => '' ), 'cookies' => array() );
	}

	private function repositories( $pushed ) {
		$list = array();
		foreach ( $pushed as $name => $when ) {
			$list[] = array( 'full_name' => 'Andrusi4ka/' . $name, 'fork' => false, 'pushed_at' => gmdate( 'Y-m-d\TH:i:s\Z', strtotime( $when ) ) );
		}
		$this->github[ self::API ] = wp_json_encode( $list );
	}

	private function json( $repository ) {
		return "https://github.com/Andrusi4ka/$repository/releases/latest/download/update.json";
	}

	private function release( $repository, $version, $zip, $more = array() ) {
		$raw = "https://raw.githubusercontent.com/Andrusi4ka/$repository/v$version/";

		$this->github[ $this->json( $repository ) ] = wp_json_encode( $more + array( 'name' => 'WP Steps', 'version' => $version, 'author' => 'Relevant AS', 'download_url' => "https://github.com/Andrusi4ka/$repository/releases/download/v$version/$zip" ) );
		$this->github[ $raw . 'readme.txt' ]        = "=== WP Steps ===\r\nTags: steps\r\nRequires at least: 6.5\r\nTested up to: 7.2\r\nRequires PHP: 7.4\r\n\r\nSteps, in short.\r\n\r\n== Description ==\r\nLong.\r\n\r\n== Changelog ==\r\n\r\n= $version =\r\n* Faster.\r\n";
		$this->github[ $raw . 'README.md' ]         = "# WP Steps\n![Badge](https://example.org/a.png)\n![The editor](./docs/screenshot.png)\n";
	}

	private function run_hourly() {
		$this->asked = array();
		Plugin_Monitor_Releases::run();
		return Plugin_Monitor_Plugins::cards();
	}

	public function test_a_released_plugin_is_here_before_any_site_has_it() {
		$cards = $this->run_hourly();
		$this->assertCount( 1, $cards, 'neither the other repository nor the centre itself' );
		$card = $cards[0];
		$this->assertSame( array( 'wp-steps', 'WP Steps', 'Relevant AS', 'Andrusi4ka/WP-Steps', '1.2.0', 0, 0 ), array( $card->slug, $card->name, $card->author, $card->repository, $card->latest, $card->sites, $card->outdated ) );
		$this->assertSame( array( 'Steps, in short.', '6.5', '7.4', '7.2' ), array( $card->description, $card->requires, $card->requires_php, $card->tested ) );
		$this->assertSame( array( array( 'version' => '1.2.0', 'notes' => array( 'Faster.' ) ) ), Plugin_Monitor_Plugins::changelog( $card ) );
		$this->assertSame( array( array( 'url' => 'https://raw.githubusercontent.com/Andrusi4ka/WP-Steps/v1.2.0/docs/screenshot.png', 'caption' => 'The editor' ) ), Plugin_Monitor_Plugins::screenshots( $card ) );
		$this->assertNotContains( $this->json( 'Plugin-Monitor' ), $this->asked );
		$this->assertSame( array(), $this->rows( 'events' ) );
	}

	public function test_the_main_file_describes_it_as_its_beacon_would() {
		$this->github['https://raw.githubusercontent.com/Andrusi4ka/WP-Steps/v1.2.0/wp-steps.php'] = "<?php\n/**\n * Plugin Name: WP Steps\n * Description:       Steps and timelines.\n */";
		$this->assertSame( 'Steps and timelines.', $this->run_hourly()[0]->description );
	}

	public function test_a_site_that_reports_it_adds_no_second_one() {
		$this->run_hourly();
		$this->send( $this->signal( array( 'plugins' => array( array( 'slug' => 'wp-steps', 'name' => 'WP Steps', 'version' => '1.1.0', 'repository' => 'Andrusi4ka/WP-Steps' ) ) ) ) );
		$cards = $this->run_hourly();
		$this->assertCount( 1, $cards );
		$this->assertSame( array( 1, 1, '1.2.0' ), array( $cards[0]->sites, $cards[0]->outdated, $cards[0]->latest ) );
	}

	public function test_one_a_site_reported_without_a_repository_gets_it() {
		$this->send( $this->signal( array( 'plugins' => array( array( 'slug' => 'wp-steps', 'name' => 'Old name', 'version' => '1.1.0' ) ) ) ) );
		$cards = $this->run_hourly();
		$this->assertSame( array( 1, 'WP Steps', 'Andrusi4ka/WP-Steps', '1.2.0' ), array( count( $cards ), $cards[0]->name, $cards[0]->repository, $cards[0]->latest ) );
	}

	public function test_a_new_release_tells_of_itself() {
		$this->run_hourly();
		$this->run_hourly();
		$this->assertCount( 2, $this->asked, 'nothing new: one file and the list' );
		$this->release( 'WP-Steps', '1.3.0', 'wp-steps.zip', array( 'name' => 'Steps' ) );
		$card = $this->run_hourly()[0];
		$this->assertSame( array( 'Steps', '1.3.0', '1.3.0' ), array( $card->name, $card->latest, $card->info_version ) );
	}

	public function test_other_repositories_are_looked_at_once_a_day_or_when_pushed_to() {
		$other = $this->json( 'React-Hook-Form' );
		$this->run_hourly();
		$this->assertContains( $other, $this->asked );
		$this->run_hourly();
		$this->assertNotContains( $other, $this->asked );
		$this->repositories( array( 'React-Hook-Form' => '-1 minute' ) );
		$this->run_hourly();
		$this->assertContains( $other, $this->asked );
		$this->run_hourly();
		$this->assertContains( $other, $this->asked, 'its release may come a little after the push' );
		$this->repositories( array( 'React-Hook-Form' => '-1 year' ) );
		update_option( Plugin_Monitor_Catalog::OPTION, array( 'Andrusi4ka/React-Hook-Form' => array( strtotime( '-1 year' ), time() - DAY_IN_SECONDS - 1 ) ) );
		$this->run_hourly();
		$this->assertContains( $other, $this->asked, 'a day later' );
	}

	public function test_a_zip_with_the_version_in_its_name_tells_no_slug() {
		$this->release( 'WP-Steps', '1.2.0', 'wp-steps-1.2.0.zip' );
		$this->assertSame( array(), $this->run_hourly() );
		delete_option( Plugin_Monitor_Catalog::OPTION );
		$this->release( 'WP-Steps', '1.2.0', 'wp-steps-1.2.0.zip', array( 'slug' => 'wp-stps' ) );
		$this->assertSame( 'wp-stps', $this->run_hourly()[0]->slug );
	}

	public function test_nothing_is_lost_when_github_does_not_answer() {
		$this->run_hourly();
		foreach ( array( null, '<html>', '{"message":"API rate limit exceeded"}', '[7,{"full_name":["x"]},{"full_name":"../x/y"}]' ) as $answer ) {
			$this->github[ self::API ] = $answer;
			$this->assertCount( 1, $this->run_hourly(), (string) $answer );
		}
	}

	public function test_what_could_not_be_read_is_read_the_next_time() {
		$readme = 'https://raw.githubusercontent.com/Andrusi4ka/WP-Steps/v1.2.0/readme.txt';
		$text   = $this->github[ $readme ];

		$this->github[ $readme ] = null;
		$card                    = $this->run_hourly()[0];
		$this->assertSame( array( 'WP Steps', '1.2.0', '' ), array( $card->name, $card->latest, $card->description ) );
		$this->github[ $readme ] = $text;
		$this->assertSame( 'Steps, in short.', $this->run_hourly()[0]->description );
	}
}

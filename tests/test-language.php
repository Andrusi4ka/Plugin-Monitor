<?php
/** The plugin's language: whose it is, where it is kept, and that nothing lacks a translation. */

class Test_Plugin_Monitor_Language extends Plugin_Monitor_TestCase {

	const CALLS = array( '__', '_e', '_n', '_n_noop', 'esc_html__', 'esc_html_e', 'esc_attr__', 'esc_attr_e' );

	public function set_up() {
		parent::set_up();
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		set_current_screen( 'plugin-monitor' );
	}

	public function tear_down() {
		unload_textdomain( 'plugin-monitor', true );
		// WordPress remembers where it found a translation until the request ends.
		$GLOBALS['wp_textdomain_registry'] = new WP_Textdomain_Registry();
		parent::tear_down();
	}

	private function choose( $language ) {
		update_option( Plugin_Monitor_Language::KEY, $language );
		Plugin_Monitor_Language::load();
	}

	/**
	 * @return array The translation file's texts.
	 */
	private function ukrainian() {
		return ( require PLUGIN_MONITOR_DIR . 'languages/plugin-monitor-uk.l10n.php' )['messages'];
	}

	/**
	 * The texts in a file's calls; a plural's two forms joined by "\0".
	 *
	 * @param string $path File.
	 * @return string[]
	 */
	private function texts( $path ) {
		$tokens = array_values( array_filter( token_get_all( file_get_contents( $path ) ), function ( $token ) {
			return ! is_array( $token ) || ! in_array( $token[0], array( T_WHITESPACE, T_COMMENT ), true );
		} ) );
		$texts = array();
		foreach ( $tokens as $i => $token ) {
			if ( ! is_array( $token ) || ! in_array( $token[1], self::CALLS, true ) || '(' !== $tokens[ $i + 1 ] ) {
				continue;
			}
			$this->assertSame( T_CONSTANT_ENCAPSED_STRING, $tokens[ $i + 2 ][0], $path . ': a text must be written out' );
			$text = $tokens[ $i + 2 ][1];
			$text = str_replace( "\\'", "'", substr( $text, 1, -1 ) );
			if ( 0 === strpos( $token[1], '_n' ) ) {
				$text .= "\0" . substr( $tokens[ $i + 4 ][1], 1, -1 );
			}
			$texts[] = $text;
		}
		return $texts;
	}

	public function test_every_text_is_translated_and_no_other() {
		$texts = array( get_plugin_data( PLUGIN_MONITOR_FILE, false, false )['Description'] );
		foreach ( array_merge( glob( PLUGIN_MONITOR_DIR . 'includes/*.php' ), glob( PLUGIN_MONITOR_DIR . 'views/*.php' ) ) as $path ) {
			$texts = array_merge( $texts, $this->texts( $path ) );
		}
		$this->assertGreaterThan( 80, count( array_unique( $texts ) ) );
		$this->assertSame( array(), array_values( array_diff( $texts, array_keys( $this->ukrainian() ) ) ), 'missing' );
		$this->assertSame( array(), array_values( array_diff( array_keys( $this->ukrainian() ), $texts ) ), 'no longer used' );
	}

	public function test_translations_keep_the_placeholders() {
		foreach ( $this->ukrainian() as $text => $translation ) {
			$forms = explode( "\0", $translation );
			$this->assertCount( false === strpos( $text, "\0" ) ? 1 : 3, $forms, $text );
			foreach ( $forms as $form ) {
				$this->assertSame( $this->placeholders( explode( "\0", $text )[0] ), $this->placeholders( $form ), $text );
			}
		}
	}

	private function placeholders( $text ) {
		preg_match_all( '/%(?:\d\$)?s/', $text, $found );
		sort( $found[0] );
		return $found[0];
	}

	public function test_the_choice_belongs_to_the_user() {
		$this->choose( 'uk' );
		$this->assertSame( 'uk', Plugin_Monitor_Language::chosen() );
		$this->assertFalse( get_option( Plugin_Monitor_Language::KEY, false ), 'nothing kept for the whole site' );
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		$this->assertSame( '', Plugin_Monitor_Language::chosen() );
	}

	public function test_only_known_languages_are_taken() {
		foreach ( array( 'xx', '../../wp-config', array( 'uk' ), null ) as $value ) {
			$this->assertSame( '', Plugin_Monitor_Language::sanitize( $value ) );
		}
	}

	public function test_the_pages_speak_it() {
		$this->send( $this->signal() );
		$this->choose( 'uk' );
		$overview = get_echo( array( 'Plugin_Monitor_Overview_Page', 'render' ) );
		foreach ( array( 'Шукати плагіни', 'Актуальна версія', 'На 1 сайті', 'тому</time>' ) as $text ) {
			$this->assertStringContainsString( $text, $overview );
		}
		$settings = get_echo( array( 'Plugin_Monitor_Settings_Page', 'render' ) );
		$this->assertStringContainsString( 'Зберегти зміни', $settings );
		$this->assertMatchesRegularExpression( "/value=\"uk\" lang=\"uk\"\s+selected='selected'/", $settings );
		// WordPress's own texts elsewhere stay as they are.
		$this->assertSame( '1 item', sprintf( _n( '%s item', '%s items', 1 ), 1 ) );
	}

	public function test_the_help_speaks_it_and_has_no_secret() {
		$_GET = array( 'tab' => 'help' );
		$this->choose( 'uk' );
		$help = get_echo( array( 'Plugin_Monitor_Settings_Page', 'render' ) );
		$this->assertStringContainsString( 'Як змінити центр', $help );
		$this->assertStringContainsString( 'nav-tab-active" aria-current="page">Довідка', $help );
		$this->assertStringNotContainsString( 'Зберегти зміни', $help, 'the settings stay on their tab' );
		$this->assertStringNotContainsString( Plugin_Monitor_Keys::public_key(), $help );
		$this->choose( 'en' );
		$this->assertStringContainsString( 'Changing the centre', get_echo( array( 'Plugin_Monitor_Settings_Page', 'render' ) ) );
		$_GET = array();
		foreach ( array_keys( Plugin_Monitor_Language::names() ) as $language ) {
			$this->assertFileExists( PLUGIN_MONITOR_DIR . "views/help/$language.php", 'a help for every language' );
		}
	}

	public function test_without_a_choice_it_is_wordpress_s() {
		Plugin_Monitor_Language::load();
		$this->assertSame( 'Sites', __( 'Sites', 'plugin-monitor' ) );
		add_filter( 'determine_locale', function () {
			return 'uk';
		} );
		Plugin_Monitor_Language::load();
		$this->assertSame( 'Сайти', __( 'Sites', 'plugin-monitor' ) );
	}

	public function test_english_also_where_wordpress_is_ukrainian() {
		add_filter( 'determine_locale', function () {
			return 'uk';
		} );
		$this->choose( 'en' );
		$this->assertSame( 'Sites', __( 'Sites', 'plugin-monitor' ) );
	}

	/** @dataProvider times */
	public function test_times( $seconds, $english, $ukrainian ) {
		$ago = function () use ( $seconds ) {
			return wp_strip_all_tags( Plugin_Monitor_Time::ago( plugin_monitor_datetime( time() - $seconds ) ) );
		};
		$this->assertSame( $english, $ago() );
		$this->choose( 'uk' );
		$this->assertSame( $ukrainian, $ago() );
	}

	public function times() {
		return array(
			array( -30, '1 second ago', '1 секунду тому' ),
			array( 125, '2 minutes ago', '2 хвилини тому' ),
			array( 11 * HOUR_IN_SECONDS + 5, '11 hours ago', '11 годин тому' ),
			array( 21 * HOUR_IN_SECONDS + 5, '21 hours ago', '21 годину тому' ),
			array( 5 * DAY_IN_SECONDS + 5, '5 days ago', '5 днів тому' ),
			array( 8 * DAY_IN_SECONDS, '1 week ago', '1 тиждень тому' ),
			array( 800 * DAY_IN_SECONDS, '2 years ago', '2 роки тому' ),
		);
	}

	public function test_the_exact_moment_is_in_numbers() {
		$this->choose( 'uk' );
		$this->assertSame( '05.03.2026 14:07', Plugin_Monitor_Time::moment( '2026-03-05 14:07:00' ) );
	}
}

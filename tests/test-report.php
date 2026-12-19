<?php
/** The report to download: all sites with the plugins on them, as an Excel file. */

class Test_Plugin_Monitor_Report extends Plugin_Monitor_TestCase {

	private function site( $host, $plugins ) {
		$signal = $this->signal( array( 'site_id' => wp_generate_uuid4(), 'site' => array( 'url' => 'https://' . $host ) ) );
		foreach ( $plugins as $i => $plugin ) {
			$signal['plugins'][ $i ] = $plugin + $signal['plugins'][0];
		}
		$this->send( $signal );
	}

	public function test_it_has_a_row_for_every_plugin_on_every_site() {
		$this->site( 'b.no', array( array( 'version' => '1.3.0' ), array( 'slug' => 'another', 'name' => 'Another', 'status' => 'inactive' ) ) );
		$this->site( 'a.no', array( array( 'version' => '1.2.0' ) ) );
		$this->site( 'gone.no', array( array( 'status' => 'deleted' ) ) );
		$expected = array(
			array( 'Site', 'Plugin', 'Version', 'Activity' ),
			array( 'https://a.no', 'Success Screens', '1.2.0', 'Active' ),
			array( 'https://b.no', 'Another', '1.3.0', 'Not active' ),
			array( 'https://b.no', 'Success Screens', '1.3.0', 'Active' ),
		);
		$this->assertSame( $expected, Plugin_Monitor_Report::rows(), 'by address, without the deleted' );
	}

	public function test_the_file_keeps_every_cell_as_text() {
		require_once PLUGIN_MONITOR_DIR . 'includes/class-plugin-monitor-xlsx.php';
		$path = wp_tempnam( 'report' );
		file_put_contents( $path, Plugin_Monitor_Xlsx::make( array( array( 'Site', 'Version' ), array( '=1+1 <b>&"', "1.1.3\x07" ) ) ) );
		$zip   = new PclZip( $path );
		$sheet = $zip->extract( PCLZIP_OPT_BY_NAME, 'xl/worksheets/sheet1.xml', PCLZIP_OPT_EXTRACT_AS_STRING )[0]['content'];
		unlink( $path );
		$xml = simplexml_load_string( $sheet );
		$this->assertNotFalse( $xml );
		$cells = $xml->sheetData->row[1]->c;
		$this->assertSame( array( 'inlineStr', '=1+1 <b>&"' ), array( (string) $cells[0]['t'], (string) $cells[0]->is->t ) );
		$this->assertStringStartsWith( '1.1.3', (string) $cells[1]->is->t );
		$this->assertStringNotContainsString( '<f>', $sheet );
	}

	public function test_only_who_may_see_the_pages_downloads_it() {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'subscriber' ) ) );
		$_REQUEST['_wpnonce'] = wp_create_nonce( Plugin_Monitor_Report::ACTION );
		$this->expectException( 'WPDieException' );
		Plugin_Monitor_Report::download();
	}
}

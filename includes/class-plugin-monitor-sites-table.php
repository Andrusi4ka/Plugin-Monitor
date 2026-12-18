<?php
/**
 * The list of sites.
 *
 * @package Plugin_Monitor
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Plugin_Monitor_Sites_Table extends Plugin_Monitor_Table {

	public function __construct() {
		parent::__construct( array( 'singular' => 'site', 'plural' => 'plugin-monitor-sites', 'ajax' => false ) );
	}

	public function get_columns() {
		return array(
			'url'        => __( 'Site', 'plugin-monitor' ),
			'plugins'    => __( 'Plugins', 'plugin-monitor' ),
			'versions'   => __( 'WordPress / PHP', 'plugin-monitor' ),
			'first_seen' => __( 'Added', 'plugin-monitor' ),
			'last_seen'  => __( 'Last contact', 'plugin-monitor' ),
		);
	}

	protected function get_sortable_columns() {
		return array(
			'url'        => array( 'url', false ),
			'first_seen' => array( 'first_seen', true ),
			'last_seen'  => array( 'last_seen', true ),
		);
	}

	protected function chosen() {
		return array(
			'state'  => plugin_monitor_query_value( 'state' ),
			'plugin' => (int) plugin_monitor_query_value( 'plugin' ),
		);
	}

	protected function find( $args ) {
		return Plugin_Monitor_Site_Query::items( $args );
	}

	protected function total( $args ) {
		return Plugin_Monitor_Site_Query::count( $args );
	}

	protected function filters() {
		$this->choice( 'state', __( 'All sites', 'plugin-monitor' ), Plugin_Monitor_Labels::site_states() );
		$this->plugin_choice();
	}

	public function no_items() {
		esc_html_e( 'No sites here. A site appears by itself once a plugin that reports to this centre is active on it.', 'plugin-monitor' );
	}

	protected function column_url( $site ) {
		plugin_monitor_view( 'site-cell', array( 'site' => $site ) );
	}

	protected function column_plugins( $site ) {
		foreach ( $site->installations as $installation ) {
			plugin_monitor_view( 'installation-tag', array( 'installation' => $installation ) );
		}
	}

	protected function column_versions( $site ) {
		return '' === $site->wp_version ? '—' : esc_html( $site->wp_version . ' / ' . $site->php_version );
	}

	protected function column_first_seen( $site ) {
		return Plugin_Monitor_Labels::ago( $site->first_seen );
	}

	protected function column_last_seen( $site ) {
		return Plugin_Monitor_Labels::ago( $site->last_seen );
	}
}

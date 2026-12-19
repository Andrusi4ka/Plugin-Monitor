<?php
/**
 * The history as a list. A site is found by its address in the search: a
 * click on one, here or on a plugin's page, puts it there.
 *
 * @package Plugin_Monitor
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Plugin_Monitor_Events_Table extends Plugin_Monitor_Table {

	public function __construct() {
		parent::__construct( array( 'singular' => 'event', 'plural' => 'plugin-monitor-events', 'ajax' => false ) );
	}

	public function get_columns() {
		return array(
			'happened_at' => __( 'When', 'plugin-monitor' ),
			'site'        => __( 'Site', 'plugin-monitor' ),
			'plugin'      => __( 'Plugin', 'plugin-monitor' ),
			'what'        => __( 'What', 'plugin-monitor' ),
			'who'         => __( 'Who', 'plugin-monitor' ),
		);
	}

	protected function get_sortable_columns() {
		return array(
			'happened_at' => array( 'happened_at', true ),
			'site'        => array( 'site', false ),
			'plugin'      => array( 'plugin', false ),
			'what'        => array( 'type', false ),
		);
	}

	protected function search_label() {
		return __( 'Search sites', 'plugin-monitor' );
	}

	protected function chosen() {
		return array(
			'plugin' => (int) plugin_monitor_query_value( 'plugin' ),
			'type'   => plugin_monitor_query_value( 'type' ),
		);
	}

	protected function find( $args ) {
		return Plugin_Monitor_Event_Query::items( $args );
	}

	protected function total( $args ) {
		return Plugin_Monitor_Event_Query::count( $args );
	}

	protected function filters() {
		$this->choice( 'type', __( 'All events', 'plugin-monitor' ), Plugin_Monitor_Labels::event_types() );
		$this->plugin_choice();
	}

	public function no_items() {
		esc_html_e( 'Nothing has happened yet.', 'plugin-monitor' );
	}

	protected function column_happened_at( $event ) {
		return esc_html( Plugin_Monitor_Time::moment( $event->happened_at ) );
	}

	protected function column_site( $event ) {
		return plugin_monitor_site_link( $event->url );
	}

	protected function column_plugin( $event ) {
		return null === $event->plugin_name ? '—' : esc_html( $event->plugin_name );
	}

	protected function column_what( $event ) {
		return esc_html( trim( Plugin_Monitor_Labels::event_type( $event->type ) . ' ' . Plugin_Monitor_Labels::event_change( $event ) ) ); // Plain text: the tags belong to a plugin's sites.
	}

	protected function column_who( $event ) {
		return esc_html( Plugin_Monitor_Labels::event_by( $event ) );
	}
}

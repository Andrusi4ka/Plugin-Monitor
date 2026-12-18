<?php
/**
 * The history as a list.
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
			'who'         => __( 'User', 'plugin-monitor' ),
		);
	}

	protected function get_sortable_columns() {
		return array( 'happened_at' => array( 'happened_at', true ) );
	}

	protected function chosen() {
		return array(
			'site'   => (int) plugin_monitor_query_value( 'site' ),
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
		// Come from one site's page: shown as a filter, to keep or take off.
		$site = Plugin_Monitor_Site_Query::one( (int) plugin_monitor_query_value( 'site' ) );
		if ( $site ) {
			$this->choice( 'site', __( 'All sites', 'plugin-monitor' ), array( $site->id => Plugin_Monitor_Labels::host( $site->url ) ) );
		}
		$this->choice( 'type', __( 'All events', 'plugin-monitor' ), Plugin_Monitor_Labels::event_types() );
		$this->plugin_choice();
	}

	public function no_items() {
		esc_html_e( 'Nothing has happened yet.', 'plugin-monitor' );
	}

	protected function column_happened_at( $event ) {
		return esc_html( Plugin_Monitor_Labels::moment( $event->happened_at ) );
	}

	protected function column_site( $event ) {
		$url = plugin_monitor_admin_url( Plugin_Monitor_Sites_Page::SLUG, array( 'site' => (int) $event->site_id ) );
		return '<a href="' . esc_url( $url ) . '">' . esc_html( Plugin_Monitor_Labels::host( $event->url ) ) . '</a>';
	}

	protected function column_plugin( $event ) {
		return null === $event->plugin_name ? '—' : esc_html( $event->plugin_name );
	}

	protected function column_what( $event ) {
		return '<strong>' . esc_html( Plugin_Monitor_Labels::event_type( $event->type ) ) . '</strong> ' . esc_html( Plugin_Monitor_Labels::event_change( $event ) );
	}

	protected function column_who( $event ) {
		return esc_html( Plugin_Monitor_Labels::event_user( $event ) );
	}
}

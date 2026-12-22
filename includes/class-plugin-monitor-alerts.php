<?php
/**
 * Alerts in a corner of the plugin's admin pages: a site installed, updated
 * or deleted one of our plugins. One card each, its colour by what happened, the newest first, five at most.
 *
 * Each user has their own: what they closed does not come again. Closing
 * every card moves their mark to the newest event shown (META_FROM); one
 * closed alone waits in META_CLOSED until then. The first time, the events of
 * the last 7 days. Settings → Alerts turns them off for everyone.
 *
 * @package Plugin_Monitor
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Plugin_Monitor_Alerts {

	/** The option: whether the alerts show (1, at first) or not (0). */
	const OPTION      = 'plugin_monitor_alerts';
	const TYPES       = array( 'installed', 'updated', 'deleted' );
	const META_FROM   = 'plugin_monitor_alerts_from';
	const META_CLOSED = 'plugin_monitor_alerts_closed';
	const AJAX        = 'plugin_monitor_alerts_close';
	const SHOWN       = 5;
	const FIRST_DAYS  = 7;

	public static function init() {
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue' ) );
		add_action( 'admin_footer', array( __CLASS__, 'render' ) );
		add_action( 'wp_ajax_' . self::AJAX, array( __CLASS__, 'ajax_close' ) );
	}

	/**
	 * @return bool Whether the alerts are on.
	 */
	public static function is_on() {
		return 1 === self::sanitize_on( get_option( self::OPTION, 1 ) );
	}

	/**
	 * @param mixed $value Posted ("1" when checked, nothing when not) or saved.
	 * @return int 1 or 0.
	 */
	public static function sanitize_on( $value ) {
		return empty( $value ) ? 0 : 1;
	}

	/**
	 * @return bool Whether they show here: on, one of the plugin's pages, for one who may see it.
	 */
	private static function here() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		return self::is_on() && $screen && false !== strpos( $screen->id, Plugin_Monitor_Overview_Page::SLUG ) && current_user_can( Plugin_Monitor_Roles::ACCESS );
	}

	/**
	 * @return object[] unseen() for the current user, worked out once a request.
	 */
	private static function current() {
		static $events = array();
		$user = get_current_user_id();
		if ( ! isset( $events[ $user ] ) ) {
			$events[ $user ] = self::unseen( $user );
		}
		return $events[ $user ];
	}

	public static function enqueue() {
		if ( ! self::here() || ! self::current() ) {
			return;
		}
		plugin_monitor_enqueue_style( 'alerts' );
		plugin_monitor_enqueue_script( 'icons' );
		$handle = plugin_monitor_enqueue_script( 'alerts' );
		wp_localize_script(
			$handle,
			'pluginMonitorAlerts',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'action'  => self::AJAX,
				'nonce'   => wp_create_nonce( self::AJAX ),
			)
		);
	}

	public static function render() {
		if ( self::here() && self::current() ) {
			$events = self::current();
			plugin_monitor_view( 'alerts', array( 'events' => array_slice( $events, 0, self::SHOWN ), 'more' => max( 0, count( $events ) - self::SHOWN ), 'upto' => (int) $events[0]->id ) );
		}
	}

	/**
	 * @param int $user User; the current one when left out.
	 * @return object[] Events not seen yet, the newest first, with url and plugin_name.
	 */
	public static function unseen( $user = 0 ) {
		global $wpdb;
		$user   = $user ? (int) $user : get_current_user_id();
		$from   = self::from( $user );
		$closed = array_map( 'intval', (array) get_user_meta( $user, self::META_CLOSED, true ) );
		$types  = implode( ', ', array_fill( 0, count( self::TYPES ), '%s' ) );
		$events = $wpdb->get_results(
			$wpdb->prepare(
				'SELECT e.*, s.url, p.name AS plugin_name, p.slug AS plugin_slug, p.repository, p.info_version FROM ' . Plugin_Monitor_Schema::table( 'events' ) . ' e JOIN ' . Plugin_Monitor_Schema::table( 'sites' ) . ' s ON s.id = e.site_id LEFT JOIN ' . Plugin_Monitor_Schema::table( 'plugins' ) . " p ON p.id = e.plugin_id WHERE e.id > %d AND e.type IN ({$types}) ORDER BY e.id DESC LIMIT 200", // phpcs:ignore WordPress.DB.PreparedSQLPlaceholders -- the placeholders are made above.
				array_merge( array( $from ), self::TYPES )
			)
		);
		return array_values(
			array_filter(
				$events,
				function ( $event ) use ( $closed ) {
					return ! in_array( (int) $event->id, $closed, true );
				}
			)
		);
	}

	/**
	 * The user's mark: events after it are new. The first time, the last
	 * event before the last FIRST_DAYS days, remembered from then on.
	 *
	 * @param int $user User.
	 * @return int Event id.
	 */
	private static function from( $user ) {
		$from = get_user_meta( $user, self::META_FROM, true );
		if ( '' !== $from ) {
			return (int) $from;
		}
		global $wpdb;
		$from = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT MAX(id) FROM ' . Plugin_Monitor_Schema::table( 'events' ) . ' WHERE happened_at < %s', plugin_monitor_datetime( time() - self::FIRST_DAYS * DAY_IN_SECONDS ) ) );
		update_user_meta( $user, self::META_FROM, $from );
		return $from;
	}

	/**
	 * Close one alert, or all up to the newest the page showed (one that came
	 * after it stays new).
	 *
	 * @param int      $user User.
	 * @param int|null $id   The event; null for all.
	 * @param int      $upto The newest event shown.
	 */
	public static function close( $user, $id, $upto ) {
		$closed = array_map( 'intval', (array) get_user_meta( $user, self::META_CLOSED, true ) );
		if ( null !== $id ) {
			$closed[] = (int) $id;
			$open     = array_filter(
				self::unseen( $user ),
				function ( $event ) use ( $closed, $upto ) {
					return (int) $event->id <= $upto && ! in_array( (int) $event->id, $closed, true );
				}
			);
			if ( $open ) { // Others the page showed are still open: only this one waits.
				update_user_meta( $user, self::META_CLOSED, array_values( array_unique( $closed ) ) );
				return;
			}
		}
		// Nothing up to $upto is open: the mark moves there.
		update_user_meta( $user, self::META_FROM, max( (int) $upto, self::from( $user ) ) );
		$later = array_filter(
			$closed,
			function ( $closed_id ) use ( $upto ) {
				return $closed_id > $upto;
			}
		);
		update_user_meta( $user, self::META_CLOSED, array_values( $later ) );
	}

	public static function ajax_close() {
		check_ajax_referer( self::AJAX );
		if ( ! current_user_can( Plugin_Monitor_Roles::ACCESS ) ) {
			wp_send_json_error( null, 403 );
		}
		$id   = isset( $_POST['id'] ) && 'all' !== $_POST['id'] ? absint( $_POST['id'] ) : null;
		$upto = isset( $_POST['upto'] ) ? absint( $_POST['upto'] ) : 0;
		self::close( get_current_user_id(), $id, $upto );
		wp_send_json_success();
	}

	/**
	 * @param object $event Row with url and plugin_name.
	 * @return string What the card says: "Updated: Success Screens 1.2.0 → 1.3.0".
	 */
	public static function text( $event ) {
		$plugin = null === $event->plugin_name ? '—' : $event->plugin_name;
		return trim( Plugin_Monitor_Labels::event_type( $event->type ) . ': ' . $plugin . ' ' . Plugin_Monitor_Labels::event_change( $event ) );
	}
}

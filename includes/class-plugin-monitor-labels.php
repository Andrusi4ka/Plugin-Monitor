<?php
/**
 * The words for what the tables hold.
 *
 * @package Plugin_Monitor
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Plugin_Monitor_Labels {

	/**
	 * @return array Event type => label.
	 */
	public static function event_types() {
		return array(
			'updated'       => __( 'Updated', 'plugin-monitor' ),
			'installed'     => __( 'Installed', 'plugin-monitor' ),
			'activated'     => __( 'Activated', 'plugin-monitor' ),
			'deactivated'   => __( 'Deactivated', 'plugin-monitor' ),
			'deleted'       => __( 'Deleted', 'plugin-monitor' ),
			'update_failed' => __( 'Update failed', 'plugin-monitor' ),
			'found'         => __( 'First report', 'plugin-monitor' ),
			'site_added'    => __( 'New site', 'plugin-monitor' ),
			'wp_changed'    => __( 'WordPress version', 'plugin-monitor' ),
			'php_changed'   => __( 'PHP version', 'plugin-monitor' ),
		);
	}

	/**
	 * @param string $type Event type.
	 * @return string
	 */
	public static function event_type( $type ) {
		$types = self::event_types();
		return isset( $types[ $type ] ) ? $types[ $type ] : $type;
	}

	/**
	 * @param object $event Row.
	 * @return string E.g. "1.2.0 → 1.3.0"; '' when there is nothing to add.
	 */
	public static function event_change( $event ) {
		if ( 'site_added' === $event->type ) {
			/* translators: %s: address. */
			return '' === $event->old_value ? '' : sprintf( __( 'formerly %s', 'plugin-monitor' ), $event->old_value );
		}
		if ( 'update_failed' === $event->type ) {
			$reasons = Plugin_Monitor_Notices::remote();
			return $event->old_value . ( isset( $reasons[ $event->new_value ] ) ? ' – ' . $reasons[ $event->new_value ] : '' );
		}
		return implode( ' → ', array_filter( array( $event->old_value, $event->new_value ), 'strlen' ) );
	}

	/**
	 * @param object $event Row.
	 * @return string Who did it.
	 */
	public static function event_user( $event ) {
		// What a site reports or the centre notices has nobody behind it.
		if ( in_array( $event->type, array( 'site_added', 'found', 'wp_changed', 'php_changed' ), true ) ) {
			return '—';
		}
		if ( 'auto' === $event->source ) {
			return __( 'automatically', 'plugin-monitor' );
		}
		if ( '' === $event->user_login ) {
			return __( 'unknown', 'plugin-monitor' );
		}
		/* translators: %s: user name. */
		return 'center' === $event->source ? sprintf( __( '%s (from here)', 'plugin-monitor' ), $event->user_login ) : $event->user_login;
	}

	/**
	 * @return array Site state => label, for the filter.
	 */
	public static function site_states() {
		return array(
			'outdated' => __( 'Needs an update', 'plugin-monitor' ),
			'silent'   => __( 'No contact', 'plugin-monitor' ),
			'access'   => __( 'Not only administrators', 'plugin-monitor' ),
			'new'      => __( 'New', 'plugin-monitor' ),
			'ignored'  => __( 'Ignored', 'plugin-monitor' ),
		);
	}

	/**
	 * @param string $json The "access" column.
	 * @return string "Administrator: 2, Editor: 3".
	 */
	public static function access( $json ) {
		$out = array();
		foreach ( (array) json_decode( $json, true ) as $role => $users ) {
			$out[] = ucfirst( str_replace( array( '_', '-' ), ' ', $role ) ) . ': ' . number_format_i18n( $users );
		}
		return implode( ', ', $out );
	}

	/**
	 * A time as HTML: how long ago, the exact moment in the tooltip.
	 *
	 * @param string|null $datetime From a table (UTC).
	 * @return string Safe HTML.
	 */
	public static function ago( $datetime ) {
		if ( ! $datetime ) {
			return '—';
		}
		$time = strtotime( $datetime . ' UTC' );
		/* translators: %s: e.g. "2 hours". */
		$text = sprintf( __( '%s ago', 'plugin-monitor' ), human_time_diff( $time ) );
		return '<time datetime="' . esc_attr( gmdate( 'c', $time ) ) . '" title="' . esc_attr( self::moment( $datetime ) ) . '">' . esc_html( $text ) . '</time>';
	}

	/**
	 * @param string $datetime From a table (UTC).
	 * @return string In this site's time zone and format.
	 */
	public static function moment( $datetime ) {
		return wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), strtotime( $datetime . ' UTC' ) );
	}

	/**
	 * @param string $url Site.
	 * @return string Without "https://".
	 */
	public static function host( $url ) {
		return (string) preg_replace( '#^https?://#', '', $url );
	}
}

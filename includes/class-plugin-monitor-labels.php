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
			'found'         => __( 'Found on the site', 'plugin-monitor' ),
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
		// Kept from before version 0.4.0, when the centre could start updates:
		// the version that stayed. new_value holds a reason code, not a version.
		if ( 'update_failed' === $event->type ) {
			return $event->old_value;
		}
		return implode( ' → ', array_filter( array( $event->old_value, $event->new_value ), 'strlen' ) );
	}

	/**
	 * @param object $event Row.
	 * @return string What did it: a role, never a name.
	 */
	public static function event_by( $event ) {
		// What a site reports or the centre notices has nobody behind it.
		if ( in_array( $event->type, array( 'found', 'wp_changed', 'php_changed' ), true ) ) {
			return '—';
		}
		if ( 'center' === $event->source ) {
			return __( 'from here', 'plugin-monitor' );
		}
		if ( 'auto' === $event->source ) {
			return __( 'automatically', 'plugin-monitor' );
		}
		return '' === $event->user_role ? __( 'unknown', 'plugin-monitor' ) : self::role( $event->user_role );
	}

	/**
	 * @param string $role Role name.
	 * @param string $name Its label, if known, for one that is not among the usual.
	 * @return string
	 */
	public static function role( $role, $name = '' ) {
		$usual = array(
			'administrator' => __( 'Administrator', 'plugin-monitor' ),
			'editor'        => __( 'Editor', 'plugin-monitor' ),
			'author'        => __( 'Author', 'plugin-monitor' ),
			'contributor'   => __( 'Contributor', 'plugin-monitor' ),
			'subscriber'    => __( 'Subscriber', 'plugin-monitor' ),
			'customer'      => __( 'Customer', 'plugin-monitor' ),
			'shop_manager'  => __( 'Shop manager', 'plugin-monitor' ),
		);
		if ( isset( $usual[ $role ] ) ) {
			return $usual[ $role ];
		}
		return '' === $name ? ucfirst( str_replace( array( '_', '-' ), ' ', $role ) ) : $name;
	}

	/**
	 * @param string $url Site.
	 * @return string Without "https://".
	 */
	public static function host( $url ) {
		return (string) preg_replace( '#^https?://#', '', $url );
	}
}

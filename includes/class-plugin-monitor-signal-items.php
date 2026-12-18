<?php
/**
 * The lists in a signal: plugins and events. One that makes no sense is left
 * out and the others stay: a single bad event must not keep a site from
 * reporting for ever.
 *
 * @package Plugin_Monitor
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Plugin_Monitor_Signal_Items {

	const MAX_PLUGINS = 30;
	const MAX_EVENTS  = 100;
	const MAX_ROLES   = 50;
	const MAX_WAIT    = 90 * DAY_IN_SECONDS;
	const STATUSES    = array( 'active', 'inactive', 'deleted' );

	/**
	 * @param mixed $list The "plugins" part.
	 * @return array slug => name, version, status, access.
	 */
	public static function plugins( $list ) {
		$out = array();
		foreach ( self::rows( $list, self::MAX_PLUGINS ) as $row ) {
			$slug    = Plugin_Monitor_Signal::text( $row, 'slug', 100 );
			$version = Plugin_Monitor_Signal::version( $row, 'version' );
			$status  = Plugin_Monitor_Signal::text( $row, 'status', 20 );
			if ( ! preg_match( '/\A[a-z0-9][a-z0-9-]*\z/', $slug ) || '' === $version || ! in_array( $status, self::STATUSES, true ) ) {
				continue;
			}
			$name         = Plugin_Monitor_Signal::text( $row, 'name', 191 );
			$out[ $slug ] = array(
				'name'    => '' === $name ? $slug : $name,
				'version' => $version,
				'status'  => $status,
				'access'  => self::access( isset( $row['access'] ) ? $row['access'] : null ),
			);
		}
		return $out;
	}

	/**
	 * User names, which beacon 1.0.0 still sends, are not taken in.
	 *
	 * @param mixed $list    The "events" part.
	 * @param array $plugins plugins(): an event is about one of them.
	 * @return array[] uid, type, slug, old, new, role, source, at.
	 */
	public static function events( $list, $plugins ) {
		$out = array();
		foreach ( self::rows( $list, self::MAX_EVENTS ) as $row ) {
			$uid  = Plugin_Monitor_Signal::text( $row, 'id', 36 );
			$type = Plugin_Monitor_Signal::text( $row, 'type', 30 );
			$slug = Plugin_Monitor_Signal::text( $row, 'plugin', 100 );
			if ( ! wp_is_uuid( $uid ) || ! in_array( $type, Plugin_Monitor_Events::REPORTED, true ) || ! isset( $plugins[ $slug ] ) ) {
				continue;
			}
			$source = Plugin_Monitor_Signal::text( $row, 'source', 20 );
			$out[]  = array(
				'uid'    => $uid,
				'type'   => $type,
				'slug'   => $slug,
				'old'    => Plugin_Monitor_Signal::version( $row, 'from' ),
				'new'    => Plugin_Monitor_Signal::version( $row, 'to' ),
				'role'   => sanitize_key( Plugin_Monitor_Signal::text( $row, 'role', 60 ) ),
				'source' => in_array( $source, Plugin_Monitor_Events::SOURCES, true ) ? $source : 'unknown',
				'at'     => self::moment( isset( $row['at'] ) ? $row['at'] : null ),
			);
		}
		return $out;
	}

	/**
	 * How many users of each role may use the plugin: numbers, no names.
	 *
	 * @param mixed $data role => users.
	 * @return array
	 */
	private static function access( $data ) {
		$out = array();
		foreach ( is_array( $data ) ? array_slice( $data, 0, self::MAX_ROLES, true ) : array() as $role => $users ) {
			$role = substr( sanitize_key( (string) $role ), 0, 60 );
			if ( '' !== $role && is_int( $users ) && $users > 0 ) {
				$out[ $role ] = min( $users, 1000000 );
			}
		}
		return $out;
	}

	/**
	 * When an event happened: never in the future, and not further back than
	 * a site could have kept it waiting.
	 *
	 * @param mixed $time Unix time.
	 * @return int
	 */
	private static function moment( $time ) {
		$now = time();
		return is_int( $time ) ? min( $now, max( $time, $now - self::MAX_WAIT ) ) : $now;
	}

	/**
	 * @param mixed $list List.
	 * @param int   $max  Most items taken.
	 * @return array[]
	 */
	private static function rows( $list, $max ) {
		return is_array( $list ) ? array_filter( array_slice( $list, 0, $max ), 'is_array' ) : array();
	}
}

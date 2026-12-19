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
	const MAX_CHANGES = 3;
	const MAX_NOTES   = 8;
	const MAX_SHOTS   = 6;
	const MAX_WAIT    = 90 * DAY_IN_SECONDS;
	const STATUSES    = array( 'active', 'inactive', 'deleted' );

	/**
	 * @param mixed $list The "plugins" part.
	 * @return array slug => name, version, status, access, available, and about()'s.
	 */
	public static function plugins( $list ) {
		$out = array();
		foreach ( self::rows( $list, self::MAX_PLUGINS ) as $row ) {
			$plugin = self::plugin( $row );
			if ( $plugin ) {
				$out[ $plugin['slug'] ] = array_diff_key( $plugin, array( 'slug' => 1 ) );
			}
		}
		return $out;
	}

	/**
	 * One plugin of the list.
	 *
	 * @param array $row One entry.
	 * @return array|null slug and plugins()' fields; null when it makes no sense.
	 */
	private static function plugin( $row ) {
		$slug    = Plugin_Monitor_Signal::text( $row, 'slug', 100 );
		$version = Plugin_Monitor_Signal::version( $row, 'version' );
		$status  = Plugin_Monitor_Signal::text( $row, 'status', 20 );
		if ( ! preg_match( '/\A[a-z0-9][a-z0-9-]*\z/', $slug ) || '' === $version || ! in_array( $status, self::STATUSES, true ) ) {
			return null;
		}
		$name      = Plugin_Monitor_Signal::text( $row, 'name', 191 );
		$available = Plugin_Monitor_Signal::version( $row, 'available' );
		return array(
			'slug'      => $slug,
			'name'      => '' === $name ? $slug : $name,
			'version'   => $version,
			'status'    => $status,
			'access'    => self::access( isset( $row['access'] ) ? $row['access'] : null ),
			// Beacon 1.2.0 on: what WordPress there offers to update to.
			'available' => version_compare( $available, $version, '>' ) ? $available : '',
		) + self::about( $row );
	}

	/**
	 * What a plugin says of itself (beacon 1.2.0 on): its main file and its
	 * readme.txt. Text only; a field that makes no sense is left empty.
	 *
	 * @param array $row A plugin of the signal.
	 * @return array description, author, repository, requires, requires_php, tested, changelog.
	 */
	private static function about( $row ) {
		$repository = Plugin_Monitor_Signal::text( $row, 'repository', 100 );
		return array(
			'description'  => Plugin_Monitor_Signal::text( $row, 'description', 1000 ),
			'author'       => Plugin_Monitor_Signal::text( $row, 'author', 191 ),
			'repository'   => preg_match( '#\A[A-Za-z0-9_.-]+/[A-Za-z0-9_.-]+\z#', $repository ) ? $repository : '',
			'requires'     => Plugin_Monitor_Signal::version( $row, 'requires' ),
			'requires_php' => Plugin_Monitor_Signal::version( $row, 'requires_php' ),
			'tested'       => Plugin_Monitor_Signal::version( $row, 'tested' ),
			'changelog'    => self::changelog( isset( $row['changelog'] ) ? $row['changelog'] : null ),
			'screenshots'  => self::screenshots( isset( $row['screenshots'] ) ? $row['screenshots'] : null ),
		);
	}

	/**
	 * @param mixed $list version, notes; newest first.
	 * @return array[] The same, checked: at most MAX_CHANGES versions of MAX_NOTES notes.
	 */
	private static function changelog( $list ) {
		$out = array();
		foreach ( self::rows( $list, self::MAX_CHANGES ) as $row ) {
			$version = Plugin_Monitor_Signal::version( $row, 'version' );
			$notes   = isset( $row['notes'] ) && is_array( $row['notes'] ) ? array_filter( array_map( array( __CLASS__, 'note' ), $row['notes'] ) ) : array();
			$notes   = array_slice( array_values( $notes ), 0, self::MAX_NOTES );
			if ( '' !== $version && $notes ) {
				$out[] = array( 'version' => $version, 'notes' => $notes );
			}
		}
		return $out;
	}

	/**
	 * Pictures in the plugin's repository: a relative path to an image file,
	 * never one that leaves it.
	 *
	 * @param mixed $list path, caption.
	 * @return array[] The same, checked: at most MAX_SHOTS.
	 */
	private static function screenshots( $list ) {
		$out = array();
		foreach ( self::rows( $list, self::MAX_SHOTS ) as $row ) {
			$path = Plugin_Monitor_Signal::text( $row, 'path', 200 );
			if ( preg_match( '#\A[A-Za-z0-9_-][A-Za-z0-9_./ -]*\.(png|jpe?g|gif|webp)\z#i', $path ) && false === strpos( $path, '..' ) ) {
				$out[] = array( 'path' => $path, 'caption' => Plugin_Monitor_Signal::text( $row, 'caption', 200 ) );
			}
		}
		return $out;
	}

	/**
	 * @param mixed $note One line of a changelog.
	 * @return string Text, at most 300 characters.
	 */
	private static function note( $note ) {
		return is_string( $note ) ? mb_substr( sanitize_text_field( $note ), 0, 300 ) : '';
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
			$event = self::event( $row );
			if ( $event && isset( $plugins[ $event['slug'] ] ) ) {
				$out[] = $event;
			}
		}
		return $out;
	}

	/**
	 * One event of the list.
	 *
	 * @param array $row One entry.
	 * @return array|null events()' fields; null when it makes no sense.
	 */
	private static function event( $row ) {
		$uid  = Plugin_Monitor_Signal::text( $row, 'id', 36 );
		$type = Plugin_Monitor_Signal::text( $row, 'type', 30 );
		if ( ! wp_is_uuid( $uid ) || ! in_array( $type, Plugin_Monitor_Events::REPORTED, true ) ) {
			return null;
		}
		$source = Plugin_Monitor_Signal::text( $row, 'source', 20 );
		return array(
			'uid'    => $uid,
			'type'   => $type,
			'slug'   => Plugin_Monitor_Signal::text( $row, 'plugin', 100 ),
			'old'    => Plugin_Monitor_Signal::version( $row, 'from' ),
			'new'    => Plugin_Monitor_Signal::version( $row, 'to' ),
			'role'   => sanitize_key( Plugin_Monitor_Signal::text( $row, 'role', 60 ) ),
			'source' => in_array( $source, Plugin_Monitor_Events::SOURCES, true ) ? $source : 'unknown',
			'at'     => self::moment( isset( $row['at'] ) ? $row['at'] : null ),
		);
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

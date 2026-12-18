<?php
/**
 * The text for the address file on GitHub: where the centre is, signed. The
 * beacons read that file to learn where to report; an address without the
 * centre's signature, or older than the one they know, they ignore.
 *
 * @package Plugin_Monitor
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Plugin_Monitor_Address {

	const OPTION   = 'plugin_monitor_address';
	const PROTOCOL = 1;

	/**
	 * @return string The centre's API address (its routes are added to it).
	 */
	public static function current() {
		return rest_url( Plugin_Monitor_Rest::ROUTE_NAMESPACE . '/' );
	}

	/**
	 * @return bool Whether the address may be handed out: HTTPS only.
	 */
	public static function is_secure() {
		return 'https' === wp_parse_url( self::current(), PHP_URL_SCHEME );
	}

	/**
	 * @return string The file's content (JSON).
	 */
	public static function file() {
		$address = self::current();
		$issued  = self::issued( $address );
		$data    = array(
			'protocol'  => self::PROTOCOL,
			'address'   => $address,
			'issued'    => $issued,
			'signature' => Plugin_Monitor_Keys::sign( 'address', self::message( $address, $issued ) ),
		);
		return wp_json_encode( $data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES ) . "\n";
	}

	/**
	 * @param string $address Address.
	 * @param int    $issued  When it became the address.
	 * @return string What is signed.
	 */
	public static function message( $address, $issued ) {
		return self::PROTOCOL . "\n" . $address . "\n" . $issued;
	}

	/**
	 * Since when this is the address: the same text as long as it does not
	 * change, a later time once the centre has moved.
	 *
	 * @param string $address Address.
	 * @return int Unix time.
	 */
	private static function issued( $address ) {
		$stored = get_option( self::OPTION );
		if ( is_array( $stored ) && isset( $stored['address'], $stored['issued'] ) && $address === $stored['address'] ) {
			return (int) $stored['issued'];
		}
		$before = is_array( $stored ) && isset( $stored['issued'] ) ? (int) $stored['issued'] : 0;
		$issued = max( time(), $before + 1 );
		update_option( self::OPTION, array( 'address' => $address, 'issued' => $issued ), false );
		return $issued;
	}
}

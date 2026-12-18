<?php
/**
 * The centre's pair of keys (Ed25519). The public one goes into the beacon
 * of every plugin and only checks signatures; the secret one stays here and
 * signs what the sites have to believe: the centre's address, and later the
 * requests to a site.
 *
 * The secret key is kept in the database as it is, so it moves to another
 * host together with the database. Nothing prints it.
 *
 * @package Plugin_Monitor
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Plugin_Monitor_Keys {

	const OPTION = 'plugin_monitor_keypair';

	/**
	 * @return string The public key, base64.
	 */
	public static function public_key() {
		return base64_encode( sodium_crypto_sign_publickey( self::keypair() ) ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- a binary key as text.
	}

	/**
	 * Sign a message for one purpose. The purpose is part of what is signed:
	 * a signature made for one thing is worth nothing for another.
	 *
	 * @param string $purpose E.g. "address".
	 * @param string $message The message.
	 * @return string The signature, base64.
	 */
	public static function sign( $purpose, $message ) {
		$signature = sodium_crypto_sign_detached( self::envelope( $purpose, $message ), sodium_crypto_sign_secretkey( self::keypair() ) );
		return base64_encode( $signature ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- a binary signature as text.
	}

	/**
	 * What is really signed (the beacon builds the same).
	 *
	 * @param string $purpose Purpose.
	 * @param string $message Message.
	 * @return string
	 */
	public static function envelope( $purpose, $message ) {
		return "plugin-monitor\n" . $purpose . "\n" . $message;
	}

	/**
	 * The stored pair, made on first use.
	 *
	 * @return string Binary.
	 */
	private static function keypair() {
		$stored = self::decode( get_option( self::OPTION ) );
		if ( '' !== $stored ) {
			return $stored;
		}
		// add_option() keeps the first one if two requests get here at once.
		$made = base64_encode( sodium_crypto_sign_keypair() ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- a binary key as text.
		add_option( self::OPTION, $made, '', false );
		wp_cache_delete( self::OPTION, 'options' );
		$stored = self::decode( get_option( self::OPTION ) );
		if ( '' === $stored ) {
			// Never replaced silently: every beacon trusts only the old key.
			throw new RuntimeException( 'Plugin Monitor: the stored key pair is damaged.' );
		}
		return $stored;
	}

	/**
	 * @param mixed $value The option.
	 * @return string Binary pair, or '' when it is none.
	 */
	private static function decode( $value ) {
		$binary = is_string( $value ) ? base64_decode( $value, true ) : false; // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode -- the key above.
		return is_string( $binary ) && SODIUM_CRYPTO_SIGN_KEYPAIRBYTES === strlen( $binary ) ? $binary : '';
	}
}

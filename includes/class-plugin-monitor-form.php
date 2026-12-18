<?php
/**
 * What every button's form needs: may the user do this, what was posted, and
 * the way back to the page with a notice.
 *
 * @package Plugin_Monitor
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Plugin_Monitor_Form {

	/**
	 * @param string $action The action, also the nonce's.
	 */
	public static function authorize( $action ) {
		if ( ! current_user_can( Plugin_Monitor_Roles::MANAGE ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'plugin-monitor' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( $action );
	}

	/**
	 * @param string $key Field.
	 * @return string
	 */
	public static function posted( $key ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- after authorize().
		return isset( $_POST[ $key ] ) && is_string( $_POST[ $key ] ) ? sanitize_text_field( wp_unslash( $_POST[ $key ] ) ) : '';
	}

	/**
	 * @param string $page Page slug.
	 * @param string $done Key of the notice.
	 * @param array  $args More query arguments.
	 */
	public static function back( $page, $done, $args = array() ) {
		wp_safe_redirect( plugin_monitor_admin_url( $page, $args + array( 'done' => $done ) ) );
		exit;
	}
}

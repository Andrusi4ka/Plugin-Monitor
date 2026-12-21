<?php
/**
 * What the settings page says once it is saved. The other pages only show
 * what the sites report: they have nothing to press and nothing to say.
 *
 * @package Plugin_Monitor
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Plugin_Monitor_Notices {

	/**
	 * After saving the settings: WordPress's own notice is in its language.
	 */
	public static function settings() {
		if ( get_settings_errors( 'general' ) ) {
			wp_admin_notice( __( 'Saved.', 'plugin-monitor' ), array( 'type' => 'success', 'dismissible' => true ) );
		}
		// What the page without logging in refused (a short password).
		foreach ( get_settings_errors( Plugin_Monitor_Public_Access::PASSWORD ) as $error ) {
			wp_admin_notice( $error['message'], array( 'type' => 'error', 'dismissible' => true ) );
		}
	}
}

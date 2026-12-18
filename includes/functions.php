<?php
/**
 * Small helpers shared by the plugin's classes.
 *
 * @package Plugin_Monitor
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Version string for an asset: the plugin version plus the file's
 * modification time, so browsers fetch it again whenever it changes.
 *
 * @param string $path Path relative to the plugin folder.
 * @return string
 */
function plugin_monitor_asset_version( $path ) {
	$time = is_readable( PLUGIN_MONITOR_DIR . $path ) ? filemtime( PLUGIN_MONITOR_DIR . $path ) : 0;
	return $time ? PLUGIN_MONITOR_VERSION . '.' . $time : PLUGIN_MONITOR_VERSION;
}

/**
 * Enqueue one of the plugin's stylesheets.
 *
 * @param string $name File name in assets/css, without ".css".
 */
function plugin_monitor_enqueue_style( $name ) {
	$path = 'assets/css/' . $name . '.css';
	wp_enqueue_style( 'plugin-monitor-' . $name, PLUGIN_MONITOR_URL . $path, array(), plugin_monitor_asset_version( $path ) );
}

/**
 * Enqueue one of the plugin's scripts (in the footer).
 *
 * @param string $name File name in assets/js, without ".js".
 * @return string The script handle.
 */
function plugin_monitor_enqueue_script( $name ) {
	$path = 'assets/js/' . $name . '.js';
	wp_enqueue_script( 'plugin-monitor-' . $name, PLUGIN_MONITOR_URL . $path, array(), plugin_monitor_asset_version( $path ), true );
	return 'plugin-monitor-' . $name;
}

/**
 * Include a template from the views folder.
 *
 * @param string $name File name in views, without ".php".
 * @param array  $vars Variables made available to the template.
 */
function plugin_monitor_view( $name, $vars = array() ) {
	extract( $vars, EXTR_SKIP ); // phpcs:ignore WordPress.PHP.DontExtract.extract_extract -- template variables.
	include PLUGIN_MONITOR_DIR . 'views/' . $name . '.php';
}

/**
 * A moment as the tables store it: UTC, "Y-m-d H:i:s".
 *
 * @param int|null $time Unix time; now when left out.
 * @return string
 */
function plugin_monitor_datetime( $time = null ) {
	return gmdate( 'Y-m-d H:i:s', null === $time ? time() : (int) $time );
}

/**
 * The address of one of the plugin's admin pages.
 *
 * @param string $page Page slug.
 * @param array  $args More query arguments.
 * @return string
 */
function plugin_monitor_admin_url( $page, $args = array() ) {
	return add_query_arg( array( 'page' => $page ) + $args, admin_url( 'admin.php' ) );
}

/**
 * A filter's value from the address. Only read, to choose what is shown:
 * nothing is changed by it, so there is no nonce.
 *
 * @param string $key Query argument.
 * @return string
 */
function plugin_monitor_query_value( $key ) {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- see above.
	return isset( $_GET[ $key ] ) && is_string( $_GET[ $key ] ) ? sanitize_text_field( wp_unslash( $_GET[ $key ] ) ) : '';
}

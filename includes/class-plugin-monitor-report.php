<?php
/**
 * The report: which of our plugins are on which sites, the version and
 * whether it is active, as an Excel file. Who may see the pages may download it.
 *
 * @package Plugin_Monitor
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Plugin_Monitor_Report {

	/** The action's name, also its nonce's. */
	const ACTION = 'plugin_monitor_report';

	public static function init() {
		add_action( 'admin_post_' . self::ACTION, array( __CLASS__, 'download' ) );
	}

	/**
	 * @return string Where the button leads.
	 */
	public static function url() {
		return wp_nonce_url( admin_url( 'admin-post.php?action=' . self::ACTION ), self::ACTION );
	}

	public static function download() {
		if ( ! current_user_can( Plugin_Monitor_Roles::ACCESS ) ) {
			wp_die( '', '', array( 'response' => 403 ) );
		}
		check_admin_referer( self::ACTION );
		self::send();
	}

	/**
	 * The file itself, to one who may see it (checked by the caller).
	 */
	private static function send() {
		require_once PLUGIN_MONITOR_DIR . 'includes/class-plugin-monitor-xlsx.php';
		$file = Plugin_Monitor_Xlsx::make( self::rows() );
		nocache_headers();
		header( 'Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' );
		header( 'Content-Disposition: attachment; filename="plugin-monitor-' . wp_date( 'Y-m-d' ) . '.xlsx"' );
		header( 'Content-Length: ' . strlen( $file ) );
		echo $file; // phpcs:ignore WordPress.Security.EscapeOutput -- a file, not HTML.
		exit;
	}

	/**
	 * A row for every plugin on every site, by the site's address, then by the
	 * plugin's name; without the deleted ones.
	 *
	 * @return array[] The headings, then the rows: texts.
	 */
	public static function rows() {
		$names         = array_column( Plugin_Monitor_Plugins::all(), 'name', 'id' );
		$installations = Plugin_Monitor_Site_Query::installations();
		usort(
			$installations,
			function ( $a, $b ) use ( $names ) {
				return strcmp( $a->url, $b->url ) ?: $a->site_id - $b->site_id ?: strcasecmp( $names[ $a->plugin_id ], $names[ $b->plugin_id ] );
			}
		);
		$rows = array( array( __( 'Site', 'plugin-monitor' ), __( 'Plugin', 'plugin-monitor' ), __( 'Version', 'plugin-monitor' ), __( 'Activity', 'plugin-monitor' ) ) );
		foreach ( $installations as $installation ) {
			$rows[] = array(
				$installation->url,
				$names[ $installation->plugin_id ],
				$installation->version,
				'inactive' === $installation->status ? __( 'Not active', 'plugin-monitor' ) : __( 'Active', 'plugin-monitor' ),
			);
		}
		return $rows;
	}
}

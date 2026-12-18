<?php
/**
 * Dashboard notice that opens the "What's new" window.
 *
 * @package Plugin_Monitor
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="notice notice-info is-dismissible plugin-monitor-news-notice">
	<p>
		<?php
		/* translators: %s: plugin version. */
		echo esc_html( sprintf( __( 'Plugin Monitor has been updated to %s.', 'plugin-monitor' ), PLUGIN_MONITOR_VERSION ) );
		?>
		<button type="button" class="button-link plugin-monitor-news-open"><?php esc_html_e( 'See what\'s new', 'plugin-monitor' ); ?></button>
	</p>
</div>

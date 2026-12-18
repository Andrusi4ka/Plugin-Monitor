<?php
/**
 * Settings: how long the history is kept.
 *
 * @package Plugin_Monitor
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="plugin-monitor-card">
	<h2><?php esc_html_e( 'History', 'plugin-monitor' ); ?></h2>
	<label for="plugin-monitor-retention"><?php esc_html_e( 'Keep events for', 'plugin-monitor' ); ?></label>
	<input type="number" id="plugin-monitor-retention" class="small-text" name="<?php echo esc_attr( Plugin_Monitor_Settings::RETENTION ); ?>" value="<?php echo esc_attr( Plugin_Monitor_Settings::retention() ); ?>" min="1" max="<?php echo esc_attr( Plugin_Monitor_Settings::RETENTION_MAX ); ?>" step="1">
	<?php esc_html_e( 'months', 'plugin-monitor' ); ?>
	<p class="description"><?php esc_html_e( 'Events hold the user names of those who updated a plugin. Older ones are deleted once a day.', 'plugin-monitor' ); ?></p>
</div>

<?php
/**
 * Settings: whether the alerts about new events show in the corner.
 *
 * @package Plugin_Monitor
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="plugin-monitor-card">
	<h2><?php esc_html_e( 'Alerts', 'plugin-monitor' ); ?></h2>
	<label>
		<input type="checkbox" name="<?php echo esc_attr( Plugin_Monitor_Alerts::OPTION ); ?>" value="1" <?php checked( Plugin_Monitor_Alerts::is_on() ); ?>>
		<?php esc_html_e( 'Show alerts', 'plugin-monitor' ); ?>
	</label>
	<p class="description"><?php esc_html_e( 'On the plugin\'s pages, cards in the corner tell what sites installed, updated or deleted since the last visit. Off, they show to no one.', 'plugin-monitor' ); ?></p>
</div>

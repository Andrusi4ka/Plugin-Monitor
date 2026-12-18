<?php
/**
 * One site: its versions and plugins.
 *
 * @package Plugin_Monitor
 *
 * @var object $site Plugin_Monitor_Site_Query::one().
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="plugin-monitor-card">
	<dl class="plugin-monitor-facts">
		<dt><?php esc_html_e( 'Last contact', 'plugin-monitor' ); ?></dt>
		<dd><?php echo Plugin_Monitor_Labels::ago( $site->last_seen ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped there. ?></dd>
		<dt><?php esc_html_e( 'Added', 'plugin-monitor' ); ?></dt>
		<dd><?php echo Plugin_Monitor_Labels::ago( $site->first_seen ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped there. ?></dd>
		<dt><?php esc_html_e( 'WordPress', 'plugin-monitor' ); ?></dt>
		<dd><?php echo esc_html( $site->wp_version ); ?></dd>
		<dt><?php esc_html_e( 'PHP', 'plugin-monitor' ); ?></dt>
		<dd><?php echo esc_html( $site->php_version ); ?></dd>
	</dl>
</div>
<table class="widefat striped plugin-monitor-table">
	<thead>
		<tr>
			<th scope="col"><?php esc_html_e( 'Plugin', 'plugin-monitor' ); ?></th>
			<th scope="col"><?php esc_html_e( 'Version', 'plugin-monitor' ); ?></th>
			<th scope="col"><?php esc_html_e( 'Version changed', 'plugin-monitor' ); ?></th>
			<th scope="col"><?php esc_html_e( 'Users with access', 'plugin-monitor' ); ?></th>
		</tr>
	</thead>
	<tbody>
		<?php foreach ( $site->installations as $installation ) : ?>
			<tr>
				<th scope="row"><?php echo esc_html( $installation->name ); ?></th>
				<td>
					<?php echo esc_html( $installation->version ); ?>
					<?php plugin_monitor_view( 'installation-state', array( 'installation' => $installation ) ); ?>
					<?php
					if ( current_user_can( Plugin_Monitor_Roles::MANAGE ) && Plugin_Monitor_Remote_Actions::can_update( $installation ) ) {
						plugin_monitor_view( 'site-update', compact( 'site', 'installation' ) );
					}
					?>
				</td>
				<td>
					<?php echo Plugin_Monitor_Labels::ago( $installation->version_changed ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped there. ?>
					<?php if ( '' !== $installation->previous_version ) : ?>
						<span class="plugin-monitor-muted">
							<?php
							/* translators: %s: version. */
							echo esc_html( sprintf( __( 'from %s', 'plugin-monitor' ), $installation->previous_version ) );
							?>
						</span>
					<?php endif; ?>
				</td>
				<td><?php echo esc_html( Plugin_Monitor_Labels::access( $installation->access ) ); ?></td>
			</tr>
		<?php endforeach; ?>
	</tbody>
</table>

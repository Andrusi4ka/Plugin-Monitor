<?php
/**
 * Whether an installation runs, and whether it is behind.
 *
 * @package Plugin_Monitor
 *
 * @var object $installation Row with latest_version.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<?php if ( 'deleted' === $installation->status ) : ?>
	<span class="plugin-monitor-tag plugin-monitor-tag--off"><?php esc_html_e( 'Deleted', 'plugin-monitor' ); ?></span>
<?php else : ?>
	<?php if ( 'inactive' === $installation->status ) : ?>
		<span class="plugin-monitor-tag plugin-monitor-tag--off"><?php esc_html_e( 'Not active', 'plugin-monitor' ); ?></span>
	<?php endif; ?>
	<?php if ( Plugin_Monitor_Versions::OUTDATED === Plugin_Monitor_Versions::state( $installation->version, $installation->latest_version ) ) : ?>
		<span class="plugin-monitor-tag plugin-monitor-tag--note">
			<?php
			/* translators: %s: version. */
			echo esc_html( sprintf( __( '%s available', 'plugin-monitor' ), $installation->latest_version ) );
			?>
		</span>
	<?php endif; ?>
<?php endif; ?>

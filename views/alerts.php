<?php
/**
 * Alerts in the corner: one card per event not seen yet, the newest first.
 *
 * @package Plugin_Monitor
 *
 * @var object[] $events Plugin_Monitor_Alerts::unseen(), those shown.
 * @var int      $more   How many more there are.
 * @var int      $upto   The newest event shown: closing all closes up to it.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="plugin-monitor-alerts" data-upto="<?php echo esc_attr( $upto ); ?>" role="region" aria-label="<?php esc_attr_e( 'New events', 'plugin-monitor' ); ?>">
	<?php foreach ( $events as $event ) : ?>
		<div class="plugin-monitor-alert plugin-monitor-alert--<?php echo esc_attr( $event->type ); ?>" data-id="<?php echo esc_attr( $event->id ); ?>">
			<?php if ( null !== $event->plugin_slug ) : ?>
				<?php plugin_monitor_view( 'plugin-icon', array( 'plugin' => (object) array( 'name' => $event->plugin_name, 'slug' => $event->plugin_slug, 'repository' => $event->repository, 'info_version' => $event->info_version ) ) ); ?>
			<?php endif; ?>
			<div class="plugin-monitor-alert__text">
				<p class="plugin-monitor-alert__what"><?php echo esc_html( Plugin_Monitor_Alerts::text( $event ) ); ?></p>
				<p class="plugin-monitor-alert__where">
					<?php echo esc_html( Plugin_Monitor_Labels::host( $event->url ) ); ?> ·
					<?php echo Plugin_Monitor_Time::ago( $event->happened_at ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped there. ?>
				</p>
			</div>
			<button type="button" class="plugin-monitor-alert__close" aria-label="<?php esc_attr_e( 'Close', 'plugin-monitor' ); ?>">×</button>
		</div>
	<?php endforeach; ?>
	<?php if ( $more || count( $events ) > 1 ) : ?>
		<div class="plugin-monitor-alerts__footer">
			<?php if ( $more ) : ?>
				<?php /* translators: %d: how many more events. */ ?>
				<span><?php echo esc_html( sprintf( _n( 'And %d more', 'And %d more', $more, 'plugin-monitor' ), $more ) ); ?></span>
			<?php endif; ?>
			<button type="button" class="button button-small plugin-monitor-alerts__all"><?php esc_html_e( 'Close all', 'plugin-monitor' ); ?></button>
		</div>
	<?php endif; ?>
</div>

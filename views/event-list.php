<?php
/**
 * A short list of events.
 *
 * @package Plugin_Monitor
 *
 * @var object[] $events    Plugin_Monitor_Event_Query::items().
 * @var bool     $show_site Whether to name the site.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<?php if ( ! $events ) : ?>
	<p class="plugin-monitor-muted"><?php esc_html_e( 'Nothing has happened yet.', 'plugin-monitor' ); ?></p>
<?php endif; ?>
<ul class="plugin-monitor-list">
	<?php foreach ( $events as $event ) : ?>
		<li>
			<span>
				<?php if ( $show_site ) : ?>
					<a href="<?php echo esc_url( plugin_monitor_admin_url( Plugin_Monitor_Sites_Page::SLUG, array( 'site' => (int) $event->site_id ) ) ); ?>"><?php echo esc_html( Plugin_Monitor_Labels::host( $event->url ) ); ?></a> ·
				<?php endif; ?>
				<strong><?php echo esc_html( Plugin_Monitor_Labels::event_type( $event->type ) ); ?></strong>
				<?php echo esc_html( trim( $event->plugin_name . ' ' . Plugin_Monitor_Labels::event_change( $event ) ) ); ?>
			</span>
			<span class="plugin-monitor-muted">
				<?php
				$user = Plugin_Monitor_Labels::event_user( $event );
				echo '—' === $user ? '' : esc_html( $user . ' · ' );
				echo Plugin_Monitor_Labels::ago( $event->happened_at ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped there.
				?>
			</span>
		</li>
	<?php endforeach; ?>
</ul>

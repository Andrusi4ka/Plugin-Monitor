<?php
/**
 * Overview page template.
 *
 * @package Plugin_Monitor
 *
 * @var array[]  $totals    state, label, number.
 * @var array    $attention State => sites.
 * @var object[] $events    The latest events.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="wrap plugin-monitor">
	<h1><?php esc_html_e( 'Plugin Monitor', 'plugin-monitor' ); ?></h1>
	<div class="plugin-monitor-totals">
		<?php foreach ( $totals as $total ) : ?>
			<a class="plugin-monitor-total" href="<?php echo esc_url( plugin_monitor_admin_url( Plugin_Monitor_Sites_Page::SLUG, array_filter( array( 'state' => $total['state'] ) ) ) ); ?>">
				<span class="plugin-monitor-total__number"><?php echo esc_html( number_format_i18n( $total['number'] ) ); ?></span>
				<span class="plugin-monitor-total__label"><?php echo esc_html( $total['label'] ); ?></span>
			</a>
		<?php endforeach; ?>
	</div>
	<div class="plugin-monitor-columns">
		<?php foreach ( $attention as $state => $sites ) : ?>
			<div class="plugin-monitor-card">
				<h2><?php echo esc_html( Plugin_Monitor_Labels::site_states()[ $state ] ); ?></h2>
				<?php if ( ! $sites ) : ?>
					<p class="plugin-monitor-muted"><?php esc_html_e( 'None.', 'plugin-monitor' ); ?></p>
				<?php endif; ?>
				<ul class="plugin-monitor-list">
					<?php foreach ( $sites as $site ) : ?>
						<li>
							<a href="<?php echo esc_url( plugin_monitor_admin_url( Plugin_Monitor_Sites_Page::SLUG, array( 'site' => (int) $site->id ) ) ); ?>"><?php echo esc_html( Plugin_Monitor_Labels::host( $site->url ) ); ?></a>
							<span class="plugin-monitor-muted"><?php echo Plugin_Monitor_Labels::ago( $site->last_seen ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped there. ?></span>
						</li>
					<?php endforeach; ?>
				</ul>
			</div>
		<?php endforeach; ?>
	</div>
	<div class="plugin-monitor-card">
		<h2><?php esc_html_e( 'Latest events', 'plugin-monitor' ); ?></h2>
		<?php plugin_monitor_view( 'event-list', array( 'events' => $events, 'show_site' => true ) ); ?>
		<p><a href="<?php echo esc_url( plugin_monitor_admin_url( Plugin_Monitor_Events_Page::SLUG ) ); ?>"><?php esc_html_e( 'All events', 'plugin-monitor' ); ?></a></p>
	</div>
</div>

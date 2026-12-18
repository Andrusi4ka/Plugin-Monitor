<?php
/**
 * One site.
 *
 * @package Plugin_Monitor
 *
 * @var object   $site   Plugin_Monitor_Site_Query::one().
 * @var object[] $events Its latest events.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<?php $is_ignored = Plugin_Monitor_Sites::STATUS_IGNORED === $site->status; ?>
<div class="wrap plugin-monitor">
	<p><a href="<?php echo esc_url( plugin_monitor_admin_url( Plugin_Monitor_Sites_Page::SLUG ) ); ?>">← <?php esc_html_e( 'All sites', 'plugin-monitor' ); ?></a></p>
	<h1><?php echo esc_html( Plugin_Monitor_Labels::host( $site->url ) ); ?></h1>
	<?php Plugin_Monitor_Notices::show(); ?>
	<p>
		<?php plugin_monitor_view( 'site-tags', array( 'site' => $site ) ); ?>
		<a href="<?php echo esc_url( $site->url ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Open the site', 'plugin-monitor' ); ?></a>
	</p>
	<?php if ( ! $is_ignored ) : ?>
		<?php if ( current_user_can( Plugin_Monitor_Roles::MANAGE ) ) : ?>
			<?php plugin_monitor_view( 'site-ask', array( 'site' => $site ) ); ?>
		<?php endif; ?>
		<?php plugin_monitor_view( 'site-details', array( 'site' => $site ) ); ?>
		<div class="plugin-monitor-card">
			<h2><?php esc_html_e( 'Latest events', 'plugin-monitor' ); ?></h2>
			<?php plugin_monitor_view( 'event-list', array( 'events' => $events, 'show_site' => false ) ); ?>
			<p><a href="<?php echo esc_url( plugin_monitor_admin_url( Plugin_Monitor_Events_Page::SLUG, array( 'site' => (int) $site->id ) ) ); ?>"><?php esc_html_e( 'All events of this site', 'plugin-monitor' ); ?></a></p>
		</div>
	<?php endif; ?>
	<?php if ( current_user_can( Plugin_Monitor_Roles::MANAGE ) ) : ?>
		<?php plugin_monitor_view( 'site-ignore', compact( 'site', 'is_ignored' ) ); ?>
	<?php endif; ?>
</div>

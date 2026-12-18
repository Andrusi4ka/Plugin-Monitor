<?php
/**
 * What is special about a site.
 *
 * @package Plugin_Monitor
 *
 * @var object $site Plugin_Monitor_Site_Query::items().
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<?php if ( Plugin_Monitor_Sites::STATUS_IGNORED === $site->status ) : ?>
	<span class="plugin-monitor-tag plugin-monitor-tag--off"><?php esc_html_e( 'Ignored', 'plugin-monitor' ); ?></span>
<?php else : ?>
	<?php if ( Plugin_Monitor_Site_Query::is_new( $site ) ) : ?>
		<span class="plugin-monitor-tag"><?php esc_html_e( 'New', 'plugin-monitor' ); ?></span>
	<?php endif; ?>
	<?php if ( Plugin_Monitor_Site_Query::is_silent( $site ) ) : ?>
		<span class="plugin-monitor-tag plugin-monitor-tag--bad"><?php esc_html_e( 'No contact', 'plugin-monitor' ); ?></span>
	<?php endif; ?>
	<?php if ( array_sum( wp_list_pluck( $site->installations, 'other_access' ) ) > 0 ) : ?>
		<span class="plugin-monitor-tag plugin-monitor-tag--note"><?php esc_html_e( 'Not only administrators', 'plugin-monitor' ); ?></span>
	<?php endif; ?>
	<?php if ( ! in_array( $site->environment, array( '', 'production' ), true ) ) : ?>
		<span class="plugin-monitor-tag plugin-monitor-tag--off"><?php echo esc_html( $site->environment ); ?></span>
	<?php endif; ?>
<?php endif; ?>

<?php
/**
 * One site: ignore it, or follow it again.
 *
 * @package Plugin_Monitor
 *
 * @var object $site       Row.
 * @var bool   $is_ignored Whether it is ignored now.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<form class="plugin-monitor-card" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>"
	<?php if ( ! $is_ignored ) : ?>
		data-plugin-monitor-confirm="<?php esc_attr_e( 'Ignore this site? Its history and plugins are erased here. Nothing changes on the site itself.', 'plugin-monitor' ); ?>"
	<?php endif; ?>
>
	<input type="hidden" name="action" value="<?php echo esc_attr( Plugin_Monitor_Actions::SITE ); ?>">
	<input type="hidden" name="site" value="<?php echo esc_attr( $site->id ); ?>">
	<input type="hidden" name="do" value="<?php echo $is_ignored ? 'follow' : 'ignore'; ?>">
	<?php wp_nonce_field( Plugin_Monitor_Actions::SITE ); ?>
	<?php if ( $is_ignored ) : ?>
		<p><?php esc_html_e( 'This site is ignored: whatever it reports is dropped.', 'plugin-monitor' ); ?></p>
		<button type="submit" class="button"><?php esc_html_e( 'Follow again', 'plugin-monitor' ); ?></button>
	<?php else : ?>
		<p><?php esc_html_e( 'Not one of yours, or no longer? Ignored, it leaves the lists, its data is erased here and its reports are dropped. Nothing changes on the site itself.', 'plugin-monitor' ); ?></p>
		<button type="submit" class="button"><?php esc_html_e( 'Ignore this site', 'plugin-monitor' ); ?></button>
	<?php endif; ?>
</form>

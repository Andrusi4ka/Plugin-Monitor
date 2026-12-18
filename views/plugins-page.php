<?php
/**
 * The plugins.
 *
 * @package Plugin_Monitor
 *
 * @var object[] $plugins    Rows, each with "versions" (version => sites).
 * @var bool     $can_manage Whether the user may set repositories.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="wrap plugin-monitor">
	<h1><?php esc_html_e( 'Plugins', 'plugin-monitor' ); ?></h1>
	<?php Plugin_Monitor_Notices::show(); ?>
	<?php if ( ! $plugins ) : ?>
		<p><?php esc_html_e( 'No plugins yet. One appears here once a site reports it.', 'plugin-monitor' ); ?></p>
	<?php elseif ( $can_manage ) : ?>
		<form class="plugin-monitor-inline" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="<?php echo esc_attr( Plugin_Monitor_Actions::CHECK ); ?>">
			<?php wp_nonce_field( Plugin_Monitor_Actions::CHECK ); ?>
			<button type="submit" class="button"><?php esc_html_e( 'Check GitHub now', 'plugin-monitor' ); ?></button>
			<span class="plugin-monitor-muted"><?php esc_html_e( 'Checked once a day by itself.', 'plugin-monitor' ); ?></span>
		</form>
	<?php endif; ?>
	<?php foreach ( $plugins as $plugin ) : ?>
		<div class="plugin-monitor-card">
			<?php plugin_monitor_view( 'plugin-card', compact( 'plugin', 'can_manage' ) ); ?>
		</div>
	<?php endforeach; ?>
</div>

<?php
/**
 * One site: have it report now.
 *
 * @package Plugin_Monitor
 *
 * @var object $site Row.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<form class="plugin-monitor-inline" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" data-plugin-monitor-wait="<?php esc_attr_e( 'Asking…', 'plugin-monitor' ); ?>">
	<input type="hidden" name="action" value="<?php echo esc_attr( Plugin_Monitor_Remote_Actions::ASK ); ?>">
	<input type="hidden" name="site" value="<?php echo esc_attr( $site->id ); ?>">
	<?php wp_nonce_field( Plugin_Monitor_Remote_Actions::ASK ); ?>
	<button type="submit" class="button"><?php esc_html_e( 'Ask now', 'plugin-monitor' ); ?></button>
	<span class="plugin-monitor-muted"><?php esc_html_e( 'Has the site report at once. It also does so by itself once a day.', 'plugin-monitor' ); ?></span>
</form>

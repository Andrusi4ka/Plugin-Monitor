<?php
/**
 * One site: update a plugin of it.
 *
 * @package Plugin_Monitor
 *
 * @var object $site         Row.
 * @var object $installation Row with name and latest_version.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<?php
/* translators: 1: plugin, 2: version, 3: site. */
$question = sprintf( __( 'Update %1$s to %2$s on %3$s? It takes up to a minute.', 'plugin-monitor' ), $installation->name, $installation->latest_version, Plugin_Monitor_Labels::host( $site->url ) );
?>
<form class="plugin-monitor-update" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" data-plugin-monitor-confirm="<?php echo esc_attr( $question ); ?>" data-plugin-monitor-wait="<?php esc_attr_e( 'Updating…', 'plugin-monitor' ); ?>">
	<input type="hidden" name="action" value="<?php echo esc_attr( Plugin_Monitor_Remote_Actions::UPDATE ); ?>">
	<input type="hidden" name="site" value="<?php echo esc_attr( $site->id ); ?>">
	<input type="hidden" name="plugin" value="<?php echo esc_attr( $installation->plugin_id ); ?>">
	<?php wp_nonce_field( Plugin_Monitor_Remote_Actions::UPDATE ); ?>
	<button type="submit" class="button button-primary"><?php esc_html_e( 'Update', 'plugin-monitor' ); ?></button>
</form>

<?php
/**
 * One plugin.
 *
 * @package Plugin_Monitor
 *
 * @var object $plugin     Row with "versions" (version => sites).
 * @var bool   $can_manage Whether the user may set its repository.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<h2><?php echo esc_html( $plugin->name ); ?></h2>
<p>
	<?php if ( '' === $plugin->latest_version ) : ?>
		<?php esc_html_e( 'Latest version: not known.', 'plugin-monitor' ); ?>
	<?php else : ?>
		<?php
		/* translators: %s: version. */
		echo esc_html( sprintf( __( 'Latest version: %s', 'plugin-monitor' ), $plugin->latest_version ) );
		?>
		<span class="plugin-monitor-muted"><?php echo Plugin_Monitor_Labels::ago( $plugin->latest_checked ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped there. ?></span>
	<?php endif; ?>
</p>
<ul class="plugin-monitor-list">
	<?php foreach ( $plugin->versions as $version => $sites ) : ?>
		<li>
			<span>
				<?php echo esc_html( $version ); ?>
				<?php if ( Plugin_Monitor_Versions::OUTDATED === Plugin_Monitor_Versions::state( (string) $version, $plugin->latest_version ) ) : ?>
					<span class="plugin-monitor-tag plugin-monitor-tag--note"><?php esc_html_e( 'Needs an update', 'plugin-monitor' ); ?></span>
				<?php endif; ?>
			</span>
			<span>
				<?php
				/* translators: %s: number. */
				echo esc_html( sprintf( _n( '%s site', '%s sites', $sites, 'plugin-monitor' ), number_format_i18n( $sites ) ) );
				?>
			</span>
		</li>
	<?php endforeach; ?>
</ul>
<p><a href="<?php echo esc_url( plugin_monitor_admin_url( Plugin_Monitor_Sites_Page::SLUG, array( 'plugin' => (int) $plugin->id ) ) ); ?>"><?php esc_html_e( 'Show its sites', 'plugin-monitor' ); ?></a></p>
<?php if ( $can_manage ) : ?>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" data-plugin-monitor-unsaved>
		<input type="hidden" name="action" value="<?php echo esc_attr( Plugin_Monitor_Actions::REPOSITORY ); ?>">
		<input type="hidden" name="plugin" value="<?php echo esc_attr( $plugin->id ); ?>">
		<?php wp_nonce_field( Plugin_Monitor_Actions::REPOSITORY, '_wpnonce', true ); ?>
		<label for="plugin-monitor-repository-<?php echo esc_attr( $plugin->id ); ?>"><?php esc_html_e( 'GitHub repository', 'plugin-monitor' ); ?></label>
		<input type="text" class="regular-text" id="plugin-monitor-repository-<?php echo esc_attr( $plugin->id ); ?>" name="repository" value="<?php echo esc_attr( $plugin->repository ); ?>" placeholder="owner/name">
		<button type="submit" class="button"><?php esc_html_e( 'Save', 'plugin-monitor' ); ?></button>
	</form>
<?php endif; ?>

<?php
/**
 * The page without logging in, before the password.
 *
 * @package Plugin_Monitor
 *
 * @var string $error What went wrong; '' for nothing.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<main class="plugin-monitor plugin-monitor-public__login">
	<h1><?php esc_html_e( 'Plugin Monitor', 'plugin-monitor' ); ?></h1>
	<form method="post" action="<?php echo esc_url( Plugin_Monitor_Public::url() ); ?>" class="plugin-monitor-card">
		<?php if ( '' !== $error ) : ?>
			<div class="notice notice-error inline" role="alert"><p><?php echo esc_html( $error ); ?></p></div>
		<?php endif; ?>
		<label for="plugin-monitor-password"><?php esc_html_e( 'Password', 'plugin-monitor' ); ?></label>
		<input type="password" id="plugin-monitor-password" name="<?php echo esc_attr( Plugin_Monitor_Public_Access::FIELD ); ?>" class="large-text" autocomplete="current-password" required autofocus>
		<?php wp_nonce_field( Plugin_Monitor_Public_Access::NONCE, '_wpnonce', false ); ?>
		<p><button type="submit" class="button button-primary"><?php esc_html_e( 'Open', 'plugin-monitor' ); ?></button></p>
	</form>
</main>

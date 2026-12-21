<?php
/**
 * Settings: the page without logging in, its address and password.
 *
 * @package Plugin_Monitor
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$is_set = Plugin_Monitor_Public_Access::is_set();
?>
<div class="plugin-monitor-card">
	<h2><?php esc_html_e( 'Page without logging in', 'plugin-monitor' ); ?></h2>
	<p class="description"><?php esc_html_e( 'The overview and the plugins\' sites on a page of this site, for those without an account here: only to look at, behind a password. Search engines do not see it.', 'plugin-monitor' ); ?></p>
	<p>
		<label for="plugin-monitor-public-path"><?php esc_html_e( 'Address', 'plugin-monitor' ); ?></label><br>
		<code><?php echo esc_html( home_url( '/' ) ); ?></code>
		<input type="text" id="plugin-monitor-public-path" class="regular-text" name="<?php echo esc_attr( Plugin_Monitor_Public::PATH ); ?>" value="<?php echo esc_attr( Plugin_Monitor_Public::path() ); ?>" placeholder="monitor" spellcheck="false">
	</p>
	<p class="description"><?php esc_html_e( 'Not one that other pages of the site have: this page takes its place.', 'plugin-monitor' ); ?></p>
	<p>
		<label for="plugin-monitor-public-password"><?php echo esc_html( $is_set ? __( 'New password', 'plugin-monitor' ) : __( 'Password', 'plugin-monitor' ) ); ?></label><br>
		<input type="password" id="plugin-monitor-public-password" class="regular-text" name="<?php echo esc_attr( Plugin_Monitor_Public_Access::PASSWORD ); ?>[new]" autocomplete="new-password" minlength="<?php echo esc_attr( Plugin_Monitor_Public_Access::MIN ); ?>">
	</p>
	<p class="description">
		<?php
		/* translators: %d: the least number of characters. */
		echo esc_html( sprintf( $is_set ? __( 'A password is set. Leave it empty to keep it. A new one (at least %d characters) logs out everyone who gave the old one.', 'plugin-monitor' ) : __( 'At least %d characters.', 'plugin-monitor' ), Plugin_Monitor_Public_Access::MIN ) );
		?>
	</p>
	<?php if ( $is_set ) : ?>
		<p><label><input type="checkbox" name="<?php echo esc_attr( Plugin_Monitor_Public_Access::PASSWORD ); ?>[off]" value="1"> <?php esc_html_e( 'Turn the page off and forget the password', 'plugin-monitor' ); ?></label></p>
	<?php endif; ?>
	<?php if ( Plugin_Monitor_Public::is_on() ) : ?>
		<p><?php esc_html_e( 'The page is on:', 'plugin-monitor' ); ?> <a href="<?php echo esc_url( Plugin_Monitor_Public::url() ); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html( Plugin_Monitor_Public::url() ); ?></a></p>
	<?php else : ?>
		<p><?php esc_html_e( 'The page is off: it needs an address and a password.', 'plugin-monitor' ); ?></p>
	<?php endif; ?>
	<?php if ( ! is_ssl() ) : ?>
		<p class="description"><?php esc_html_e( 'This site is not on HTTPS: the password would go over the network as plain text.', 'plugin-monitor' ); ?></p>
	<?php endif; ?>
</div>

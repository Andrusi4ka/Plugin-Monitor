<?php
/**
 * Settings: what the plugins' beacons need to find and trust this centre.
 * Nothing here is secret.
 *
 * @package Plugin_Monitor
 *
 * @var string $public_key   The centre's public key.
 * @var string $address_file Text for the address file.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="plugin-monitor-card">
	<h2><?php esc_html_e( 'Connection', 'plugin-monitor' ); ?></h2>
	<?php if ( '' === $public_key ) : ?>
		<p class="plugin-monitor-warning"><?php esc_html_e( 'The stored key pair is damaged. Restore the option "plugin_monitor_keypair" from a database backup: the plugins on your sites trust only that key.', 'plugin-monitor' ); ?></p>
	<?php else : ?>
		<?php if ( ! Plugin_Monitor_Address::is_secure() ) : ?>
			<p class="plugin-monitor-warning"><?php esc_html_e( 'This site has no HTTPS address. Sites will not report here until it has one.', 'plugin-monitor' ); ?></p>
		<?php endif; ?>
		<h3><label for="plugin-monitor-address"><?php esc_html_e( 'Address file for GitHub', 'plugin-monitor' ); ?></label></h3>
		<p class="description"><?php esc_html_e( 'Tells your plugins where to report. Put this text in the address file again whenever this site moves to another address.', 'plugin-monitor' ); ?></p>
		<textarea id="plugin-monitor-address" class="plugin-monitor-code" rows="7" readonly><?php echo esc_textarea( $address_file ); ?></textarea>
		<button type="button" class="button" data-plugin-monitor-copy="plugin-monitor-address" data-done="<?php esc_attr_e( 'Copied', 'plugin-monitor' ); ?>"><?php esc_html_e( 'Copy', 'plugin-monitor' ); ?></button>
		<h3><label for="plugin-monitor-key"><?php esc_html_e( 'Public key', 'plugin-monitor' ); ?></label></h3>
		<p class="description"><?php esc_html_e( 'Goes into your plugins: with it they recognise this centre. The secret key that belongs to it stays in this site\'s database, so keep a backup of the database. Deleting this plugin deletes the key.', 'plugin-monitor' ); ?></p>
		<input type="text" id="plugin-monitor-key" class="plugin-monitor-code" value="<?php echo esc_attr( $public_key ); ?>" readonly>
		<button type="button" class="button" data-plugin-monitor-copy="plugin-monitor-key" data-done="<?php esc_attr_e( 'Copied', 'plugin-monitor' ); ?>"><?php esc_html_e( 'Copy', 'plugin-monitor' ); ?></button>
	<?php endif; ?>
</div>

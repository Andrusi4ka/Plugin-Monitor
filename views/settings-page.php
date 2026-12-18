<?php
/**
 * Settings page template.
 *
 * @package Plugin_Monitor
 *
 * @var array    $roles        wp_roles()->roles.
 * @var string[] $allowed      Roles with access.
 * @var string   $public_key   The centre's public key.
 * @var string   $address_file Text for the address file.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="wrap plugin-monitor">
	<h1><?php esc_html_e( 'Plugin Monitor settings', 'plugin-monitor' ); ?></h1>
	<?php Plugin_Monitor_Notices::settings(); ?>
	<form method="post" action="options.php" data-plugin-monitor-unsaved>
		<?php
		settings_fields( Plugin_Monitor_Settings_Page::GROUP );
		plugin_monitor_view( 'settings-language' );
		plugin_monitor_view( 'settings-roles', compact( 'roles', 'allowed' ) );
		plugin_monitor_view( 'settings-history' );
		submit_button( __( 'Save changes', 'plugin-monitor' ) );
		?>
	</form>
	<?php plugin_monitor_view( 'settings-connection', compact( 'public_key', 'address_file' ) ); ?>
</div>

<?php
/**
 * Settings page template: two tabs, the settings and the help.
 *
 * @package Plugin_Monitor
 *
 * @var string   $tab          'settings' or 'help'.
 * @var array    $roles        wp_roles()->roles.
 * @var string[] $allowed      Roles with access.
 * @var string   $public_key   The centre's public key.
 * @var string   $address_file Text for the address file.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$tabs = array(
	'settings' => __( 'Settings', 'plugin-monitor' ),
	'help'     => __( 'Help', 'plugin-monitor' ),
);
?>
<div class="wrap plugin-monitor">
	<h1><?php esc_html_e( 'Plugin Monitor settings', 'plugin-monitor' ); ?></h1>
	<nav class="nav-tab-wrapper plugin-monitor-tabs">
		<?php foreach ( $tabs as $name => $label ) : ?>
			<a href="<?php echo esc_url( plugin_monitor_admin_url( Plugin_Monitor_Settings_Page::PAGE, 'help' === $name ? array( 'tab' => 'help' ) : array() ) ); ?>" class="nav-tab<?php echo $tab === $name ? ' nav-tab-active' : ''; ?>"<?php echo $tab === $name ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $label ); ?></a>
		<?php endforeach; ?>
	</nav>
	<?php if ( 'help' === $tab ) : ?>
		<?php plugin_monitor_view( 'help/' . Plugin_Monitor_Language::current() ); ?>
	<?php else : ?>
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
	<?php endif; ?>
</div>

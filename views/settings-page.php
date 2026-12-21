<?php
/**
 * Settings page template: a tab for each part. A tab with settings has a
 * form of its own that saves only them.
 *
 * @package Plugin_Monitor
 *
 * @var string   $tab          The tab shown.
 * @var string[] $tabs         Tab => its name.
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
	<nav class="nav-tab-wrapper plugin-monitor-tabs">
		<?php foreach ( $tabs as $name => $label ) : ?>
			<a href="<?php echo esc_url( plugin_monitor_admin_url( Plugin_Monitor_Settings_Page::PAGE, array( 'tab' => $name ) ) ); ?>" class="nav-tab<?php echo $tab === $name ? ' nav-tab-active' : ''; ?>"<?php echo $tab === $name ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $label ); ?></a>
		<?php endforeach; ?>
	</nav>
	<?php if ( 'help' === $tab ) : ?>
		<?php plugin_monitor_view( 'help/' . Plugin_Monitor_Language::current() ); ?>
	<?php elseif ( 'connection' === $tab ) : ?>
		<?php plugin_monitor_view( 'settings-connection', compact( 'public_key', 'address_file' ) ); ?>
	<?php else : ?>
		<?php Plugin_Monitor_Notices::settings(); ?>
		<form method="post" action="options.php" data-plugin-monitor-unsaved>
			<?php
			settings_fields( Plugin_Monitor_Settings_Page::group( $tab ) );
			plugin_monitor_view( Plugin_Monitor_Settings_Page::FORMS[ $tab ], compact( 'roles', 'allowed' ) );
			submit_button( __( 'Save changes', 'plugin-monitor' ) );
			?>
		</form>
	<?php endif; ?>
</div>

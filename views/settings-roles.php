<?php
/**
 * Settings: the roles with access.
 *
 * @package Plugin_Monitor
 *
 * @var array    $roles   wp_roles()->roles.
 * @var string[] $allowed Roles with access.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="plugin-monitor-card">
	<h2><?php esc_html_e( 'Access', 'plugin-monitor' ); ?></h2>
	<p class="description"><?php esc_html_e( 'Roles that may see the sites, plugins and history. Administrators always have access, and only they open this page.', 'plugin-monitor' ); ?></p>
	<ul class="plugin-monitor-roles">
		<?php foreach ( $roles as $role => $data ) : ?>
			<?php $full = Plugin_Monitor_Roles::is_full( $role ); ?>
			<li>
				<label>
					<input type="checkbox" name="<?php echo esc_attr( Plugin_Monitor_Roles::OPTION ); ?>[]" value="<?php echo esc_attr( $role ); ?>" <?php checked( $full || in_array( $role, $allowed, true ) ); ?> <?php disabled( $full ); ?>>
					<?php echo esc_html( Plugin_Monitor_Labels::role( $role, translate_user_role( $data['name'] ) ) ); ?>
				</label>
				<?php if ( $full ) : ?>
					<span class="plugin-monitor-tag"><?php esc_html_e( 'always', 'plugin-monitor' ); ?></span>
				<?php endif; ?>
			</li>
		<?php endforeach; ?>
	</ul>
</div>

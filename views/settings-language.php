<?php
/**
 * Settings: the plugin's language for the current user.
 *
 * @package Plugin_Monitor
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="plugin-monitor-card">
	<h2><label for="plugin-monitor-language"><?php esc_html_e( 'Language', 'plugin-monitor' ); ?></label></h2>
	<select id="plugin-monitor-language" name="<?php echo esc_attr( Plugin_Monitor_Language::KEY ); ?>">
		<option value=""><?php esc_html_e( 'Same as WordPress', 'plugin-monitor' ); ?></option>
		<?php foreach ( Plugin_Monitor_Language::names() as $locale => $name ) : ?>
			<option value="<?php echo esc_attr( $locale ); ?>" lang="<?php echo esc_attr( $locale ); ?>" <?php selected( Plugin_Monitor_Language::chosen(), $locale ); ?>><?php echo esc_html( $name ); ?></option>
		<?php endforeach; ?>
	</select>
	<p class="description"><?php esc_html_e( 'For Plugin Monitor only, and only for you: every user chooses their own.', 'plugin-monitor' ); ?></p>
</div>

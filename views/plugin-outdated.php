<?php
/**
 * On how many sites a plugin needs an update; nothing when on none.
 *
 * @package Plugin_Monitor
 *
 * @var object $plugin Row with what Plugin_Monitor_Plugins::release() adds.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<?php if ( $plugin->outdated ) : ?>
	<span class="plugin-monitor-tag plugin-monitor-tag--warn">
		<?php
		/* translators: %s: number. */
		echo esc_html( sprintf( _n( '%s site needs an update', '%s sites need an update', $plugin->outdated, 'plugin-monitor' ), number_format_i18n( $plugin->outdated ) ) );
		?>
	</span>
<?php endif; ?>

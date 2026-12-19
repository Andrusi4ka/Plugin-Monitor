<?php
/**
 * One plugin as a card, laid out like WordPress's own when one adds a
 * plugin: name, description and author; below, on how many sites it is
 * (and on how many an older version runs), since when it is known and its
 * newest version. The name opens the details (plugin-details).
 *
 * @package Plugin_Monitor
 *
 * @var object $plugin Row with what Plugin_Monitor_Plugins::release() adds.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$details = 'plugin-monitor-details-' . (int) $plugin->id;
/* translators: %s: number. */
$reach = sprintf( _n( 'On %s site', 'On %s sites', $plugin->sites, 'plugin-monitor' ), number_format_i18n( $plugin->sites ) );
?>
<div class="plugin-monitor-pcard<?php echo $plugin->sites ? '' : ' plugin-monitor-pcard--off'; ?>">
	<div class="plugin-monitor-pcard__top">
		<?php plugin_monitor_view( 'plugin-icon', compact( 'plugin' ) ); ?>
		<div class="plugin-monitor-pcard__body">
			<h3><button type="button" class="plugin-monitor-pcard__name" aria-haspopup="dialog" aria-controls="<?php echo esc_attr( $details ); ?>"><?php echo esc_html( $plugin->name ); ?></button></h3>
			<?php if ( '' !== $plugin->description ) : ?>
				<p class="plugin-monitor-pcard__description"><?php echo esc_html( $plugin->description ); ?></p>
			<?php endif; ?>
			<?php if ( '' !== $plugin->author ) : ?>
				<p class="plugin-monitor-pcard__author">
					<?php
					/* translators: %s: who made the plugin. */
					echo esc_html( sprintf( __( 'By %s', 'plugin-monitor' ), $plugin->author ) );
					?>
				</p>
			<?php endif; ?>
		</div>
	</div>
	<div class="plugin-monitor-pcard__bottom">
		<div class="plugin-monitor-pcard__column">
			<a href="<?php echo esc_url( plugin_monitor_admin_url( Plugin_Monitor_Overview_Page::SLUG, array( 'plugin' => (int) $plugin->id ) ) ); ?>"><?php echo esc_html( $reach ); ?></a>
			<?php plugin_monitor_view( 'plugin-outdated', compact( 'plugin' ) ); ?>
		</div>
		<div class="plugin-monitor-pcard__column plugin-monitor-pcard__column--end">
			<span><strong><?php esc_html_e( 'Added', 'plugin-monitor' ); ?>:</strong> <?php echo Plugin_Monitor_Time::ago( $plugin->first_seen ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped there. ?></span>
			<?php if ( '' !== $plugin->latest ) : ?>
				<span><strong><?php esc_html_e( 'Latest version', 'plugin-monitor' ); ?>:</strong> <?php echo esc_html( $plugin->latest ); ?></span>
			<?php endif; ?>
		</div>
	</div>
</div>
<?php plugin_monitor_view( 'plugin-details', array( 'plugin' => $plugin, 'id' => $details ) ); ?>

<?php
/**
 * "What's new" window (assets/js/whats-new.js).
 *
 * @package Plugin_Monitor
 *
 * @var array $entries version => items.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="plugin-monitor-modal plugin-monitor-news" role="dialog" aria-modal="true" aria-labelledby="plugin-monitor-news-title" hidden>
	<div class="plugin-monitor-modal__backdrop" data-plugin-monitor-close></div>
	<div class="plugin-monitor-modal__box">
		<div class="plugin-monitor-modal__head">
			<h2 class="plugin-monitor-modal__title" id="plugin-monitor-news-title">
				<?php
				/* translators: %s: plugin version. */
				echo esc_html( sprintf( __( 'What\'s new in Plugin Monitor %s', 'plugin-monitor' ), PLUGIN_MONITOR_VERSION ) );
				?>
			</h2>
			<?php plugin_monitor_view( 'modal-close' ); ?>
		</div>
		<div class="plugin-monitor-modal__body">
			<?php foreach ( $entries as $version => $items ) : ?>
				<?php if ( count( $entries ) > 1 ) : ?>
					<h3 class="plugin-monitor-news__version"><?php echo esc_html( $version ); ?></h3>
				<?php endif; ?>
				<ul>
					<?php foreach ( $items as $item ) : ?>
						<li><?php echo esc_html( $item ); ?></li>
					<?php endforeach; ?>
				</ul>
			<?php endforeach; ?>
		</div>
		<div class="plugin-monitor-modal__foot">
			<button type="button" class="button button-primary plugin-monitor-news__done" data-plugin-monitor-close><?php esc_html_e( 'Got it', 'plugin-monitor' ); ?></button>
		</div>
	</div>
</div>

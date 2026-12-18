<?php
/**
 * "What's new" window.
 *
 * @package Plugin_Monitor
 *
 * @var array $entries version => items.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="plugin-monitor-news" role="dialog" aria-modal="true" aria-labelledby="plugin-monitor-news-title" hidden>
	<div class="plugin-monitor-news__backdrop"></div>
	<div class="plugin-monitor-news__box">
		<div class="plugin-monitor-news__head">
			<h2 class="plugin-monitor-news__title" id="plugin-monitor-news-title">
				<?php
				/* translators: %s: plugin version. */
				echo esc_html( sprintf( __( 'What\'s new in Plugin Monitor %s', 'plugin-monitor' ), PLUGIN_MONITOR_VERSION ) );
				?>
			</h2>
			<button type="button" class="plugin-monitor-news__close" aria-label="<?php esc_attr_e( 'Close', 'plugin-monitor' ); ?>">
				<span class="dashicons dashicons-no-alt" aria-hidden="true"></span>
			</button>
		</div>
		<div class="plugin-monitor-news__body">
			<?php foreach ( $entries as $version => $items ) : ?>
				<?php if ( count( $entries ) > 1 ) : ?>
					<h3 class="plugin-monitor-news__version"><?php echo esc_html( $version ); ?></h3>
				<?php endif; ?>
				<ul class="plugin-monitor-news__list">
					<?php foreach ( $items as $item ) : ?>
						<li><?php echo esc_html( $item ); ?></li>
					<?php endforeach; ?>
				</ul>
			<?php endforeach; ?>
		</div>
		<div class="plugin-monitor-news__foot">
			<button type="button" class="button button-primary plugin-monitor-news__done"><?php esc_html_e( 'Got it', 'plugin-monitor' ); ?></button>
		</div>
	</div>
</div>

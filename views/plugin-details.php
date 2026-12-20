<?php
/**
 * A plugin's details, in a window its name opens (assets/js/details.js),
 * in tabs: what it says of itself and what it needs; the pictures of its
 * README (the browser loads them from GitHub); its latest changes. Its
 * latest release tells it, or a site with beacon 1.2.0 or later.
 *
 * @package Plugin_Monitor
 *
 * @var object $plugin Row with what Plugin_Monitor_Plugins::release() adds.
 * @var string $id     The window's id.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$facts     = array_filter(
	array(
		__( 'Latest version', 'plugin-monitor' )     => $plugin->latest,
		__( 'Requires WordPress', 'plugin-monitor' ) => $plugin->requires,
		__( 'Requires PHP', 'plugin-monitor' )       => $plugin->requires_php,
		__( 'Tested up to', 'plugin-monitor' )       => $plugin->tested,
	)
);
$changelog = Plugin_Monitor_Plugins::changelog( $plugin );
$shots     = Plugin_Monitor_Plugins::screenshots( $plugin );
$tabs      = array_filter(
	array(
		'about'   => __( 'Description', 'plugin-monitor' ),
		'shots'   => $shots ? __( 'Screenshots', 'plugin-monitor' ) : '',
		'changes' => __( 'Changelog', 'plugin-monitor' ),
	)
);
$zip       = Plugin_Monitor_Releases::file_url( $plugin, $plugin->slug . '.zip' ); // What the sites update from (docs/protocol.md).
$sites     = plugin_monitor_admin_url( Plugin_Monitor_Overview_Page::SLUG, array( 'plugin' => (int) $plugin->id ) );
$panel     = function ( $tab ) use ( $id ) {
	printf( 'role="tabpanel" id="%1$s" aria-labelledby="%1$s-tab"%2$s', esc_attr( "$id-$tab" ), 'about' === $tab ? '' : ' hidden' );
};
?>
<div class="plugin-monitor-modal plugin-monitor-details" id="<?php echo esc_attr( $id ); ?>" role="dialog" aria-modal="true" aria-labelledby="<?php echo esc_attr( $id ); ?>-title" hidden>
	<div class="plugin-monitor-modal__backdrop" data-plugin-monitor-close></div>
	<div class="plugin-monitor-modal__box">
		<div class="plugin-monitor-modal__head">
			<?php plugin_monitor_view( 'plugin-icon', compact( 'plugin' ) ); ?>
			<div>
				<h2 class="plugin-monitor-modal__title" id="<?php echo esc_attr( $id ); ?>-title"><?php echo esc_html( $plugin->name ); ?></h2>
				<?php if ( '' !== $plugin->author ) : ?>
					<p class="plugin-monitor-pcard__author">
						<?php
						/* translators: %s: who made the plugin. */
						echo esc_html( sprintf( __( 'By %s', 'plugin-monitor' ), $plugin->author ) );
						?>
					</p>
				<?php endif; ?>
			</div>
			<?php plugin_monitor_view( 'modal-close' ); ?>
		</div>
		<div class="plugin-monitor-details__tabs" role="tablist">
			<?php foreach ( $tabs as $tab => $label ) : ?>
				<button type="button" role="tab" id="<?php echo esc_attr( "$id-$tab-tab" ); ?>" aria-controls="<?php echo esc_attr( "$id-$tab" ); ?>" aria-selected="<?php echo 'about' === $tab ? 'true' : 'false'; ?>" tabindex="<?php echo 'about' === $tab ? '0' : '-1'; ?>"><?php echo esc_html( $label ); ?></button>
			<?php endforeach; ?>
		</div>
		<div class="plugin-monitor-modal__body">
			<div <?php $panel( 'about' ); ?>>
				<?php if ( '' !== $plugin->description ) : ?>
					<p><?php echo esc_html( $plugin->description ); ?></p>
				<?php endif; ?>
				<dl class="plugin-monitor-details__facts">
					<?php foreach ( $facts as $label => $value ) : ?>
						<div><dt><?php echo esc_html( $label ); ?></dt><dd><?php echo esc_html( $value ); ?></dd></div>
					<?php endforeach; ?>
					<div><dt><?php esc_html_e( 'Added', 'plugin-monitor' ); ?></dt><dd><?php echo Plugin_Monitor_Time::ago( $plugin->first_seen ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped there. ?></dd></div>
				</dl>
				<?php plugin_monitor_view( 'plugin-outdated', compact( 'plugin' ) ); ?>
			</div>
			<?php if ( $shots ) : ?>
				<div class="plugin-monitor-details__shots" <?php $panel( 'shots' ); ?>>
					<?php foreach ( $shots as $shot ) : ?>
						<figure>
							<a href="<?php echo esc_url( $shot['url'] ); ?>" target="_blank" rel="noopener noreferrer">
								<img src="<?php echo esc_url( $shot['url'] ); ?>" alt="<?php echo esc_attr( $shot['caption'] ); ?>" loading="lazy" referrerpolicy="no-referrer">
							</a>
							<?php if ( '' !== $shot['caption'] ) : ?>
								<figcaption><?php echo esc_html( $shot['caption'] ); ?></figcaption>
							<?php endif; ?>
						</figure>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
			<div <?php $panel( 'changes' ); ?>>
				<?php if ( ! $changelog ) : ?>
					<p class="plugin-monitor-muted"><?php esc_html_e( 'Not known: neither its latest release nor a site has told it.', 'plugin-monitor' ); ?></p>
				<?php endif; ?>
				<?php foreach ( $changelog as $change ) : ?>
					<h4><?php echo esc_html( $change['version'] ); ?></h4>
					<ul>
						<?php foreach ( $change['notes'] as $note ) : ?>
							<li><?php echo esc_html( $note ); ?></li>
						<?php endforeach; ?>
					</ul>
				<?php endforeach; ?>
			</div>
		</div>
		<div class="plugin-monitor-modal__foot">
			<?php if ( '' !== $plugin->repository ) : ?>
				<a class="button" href="<?php echo esc_url( 'https://github.com/' . $plugin->repository ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Repository on GitHub', 'plugin-monitor' ); ?></a>
			<?php endif; ?>
			<?php if ( '' !== $zip ) : ?>
				<a class="button" href="<?php echo esc_url( $zip ); ?>" rel="noopener noreferrer"><?php esc_html_e( 'Download from GitHub', 'plugin-monitor' ); ?></a>
			<?php endif; ?>
			<a class="button button-primary" href="<?php echo esc_url( $sites ); ?>"><?php esc_html_e( 'Show its sites', 'plugin-monitor' ); ?></a>
		</div>
	</div>
</div>

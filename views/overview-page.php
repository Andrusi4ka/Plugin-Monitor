<?php
/**
 * Overview: the report to download (in the admin only), a search, and our
 * plugins as cards.
 *
 * @package Plugin_Monitor
 *
 * @var object[]                  $plugins Plugin_Monitor_Plugins::cards(), those of this page.
 * @var string                    $search  What was searched for; '' for nothing.
 * @var Plugin_Monitor_Site_Pages $pages   The numbers of the pages.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="wrap plugin-monitor plugin-monitor--wide">
	<h1 class="wp-heading-inline"><?php esc_html_e( 'Plugin Monitor', 'plugin-monitor' ); ?></h1>
	<?php if ( ! Plugin_Monitor_Public::active() ) : // The page without logging in has no report. ?>
		<a href="<?php echo esc_url( Plugin_Monitor_Report::url() ); ?>" class="page-title-action"><?php esc_html_e( 'Download report', 'plugin-monitor' ); ?></a>
	<?php endif; ?>
	<hr class="wp-header-end">
	<div class="plugin-monitor-toolbar">
		<?php
		plugin_monitor_view(
			'search-box',
			array(
				'label' => __( 'Search plugins', 'plugin-monitor' ),
				'value' => $search,
				'keep'  => array( 'page' => Plugin_Monitor_Overview_Page::SLUG ),
				'form'  => true,
			)
		);
		$pages->nav( 'top' );
		?>
	</div>
	<?php if ( ! $plugins ) : ?>
		<p><?php '' === $search ? esc_html_e( 'No plugins yet. They come from GitHub within about an hour, and from the reports of the sites.', 'plugin-monitor' ) : esc_html_e( 'Nothing found.', 'plugin-monitor' ); ?></p>
	<?php endif; ?>
	<div class="plugin-monitor-cards">
		<?php foreach ( $plugins as $plugin ) : ?>
			<?php plugin_monitor_view( 'plugin-card', compact( 'plugin' ) ); ?>
		<?php endforeach; ?>
	</div>
	<?php $pages->nav( 'bottom' ); ?>
</div>

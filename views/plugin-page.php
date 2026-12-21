<?php
/**
 * One plugin: its name, a search by address, then the sites it is on with
 * the version each runs, since when, when it was last updated (from which
 * version: its events), whether it is up to date, active, in contact, who
 * may use it. A click on a heading sorts by it; at first those to update
 * come first; 50 on a page.
 *
 * @package Plugin_Monitor
 *
 * @var object                    $plugin        Row with what Plugin_Monitor_Plugins::release() adds.
 * @var object[]                  $installations Plugin_Monitor_Site_Query::installations(), in order.
 * @var string[]                  $chosen        Plugin_Monitor_Site_Order::chosen().
 * @var Plugin_Monitor_Site_Pages $pages         The numbers of the pages.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$sortable = array(
	'site'      => __( 'Site', 'plugin-monitor' ),
	'version'   => __( 'Version', 'plugin-monitor' ),
	'installed' => __( 'Installed', 'plugin-monitor' ),
	'updated'   => __( 'Updated', 'plugin-monitor' ),
	'freshness' => __( 'Freshness', 'plugin-monitor' ),
	'activity'  => __( 'Activity', 'plugin-monitor' ),
	'contact'   => __( 'Contact', 'plugin-monitor' ),
);
?>
<div class="wrap plugin-monitor plugin-monitor--wide">
	<p><a href="<?php echo esc_url( plugin_monitor_admin_url( Plugin_Monitor_Overview_Page::SLUG ) ); ?>">← <?php esc_html_e( 'All plugins', 'plugin-monitor' ); ?></a></p>
	<h1><?php echo esc_html( $plugin->name ); ?></h1>
	<div class="plugin-monitor-toolbar">
		<?php
		if ( ! Plugin_Monitor_Public::active() ) { // The page without logging in has no search of the sites.
			plugin_monitor_view(
				'search-box',
				array(
					'label' => __( 'Search sites', 'plugin-monitor' ),
					'value' => $chosen['s'],
					'keep'  => array(
						'page'    => Plugin_Monitor_Overview_Page::SLUG,
						'plugin'  => (int) $plugin->id,
						'orderby' => $chosen['orderby'],
						'order'   => $chosen['orderby'] ? $chosen['order'] : '',
					),
					'form'  => true,
				)
			);
		}
		?>
		<?php $pages->nav( 'top' ); ?>
	</div>
	<table class="widefat striped plugin-monitor-table">
		<thead>
			<tr>
				<?php
				foreach ( $sortable as $column => $label ) {
					Plugin_Monitor_Site_Order::heading( $column, $label, (int) $plugin->id, $chosen );
				}
				?>
				<th scope="col"><?php esc_html_e( 'Access', 'plugin-monitor' ); ?></th>
			</tr>
		</thead>
		<tbody>
			<?php if ( ! $installations ) : ?>
				<tr><td colspan="8"><?php '' === $chosen['s'] ? esc_html_e( 'No site has it now.', 'plugin-monitor' ) : esc_html_e( 'Nothing found.', 'plugin-monitor' ); ?></td></tr>
			<?php endif; ?>
			<?php foreach ( $installations as $installation ) : ?>
				<tr>
					<td>
						<?php echo plugin_monitor_site_link( $installation->url, (int) $plugin->id ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped there. ?>
					</td>
					<td><?php echo esc_html( $installation->version ); ?></td>
					<td><?php echo Plugin_Monitor_Time::day( $installation->first_seen ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped there. ?></td>
					<td><?php echo Plugin_Monitor_Time::day( $installation->version_changed ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped there. ?></td>
					<?php plugin_monitor_view( 'installation-cells', array( 'installation' => $installation, 'latest' => $plugin->latest ) ); ?>
				</tr>
			<?php endforeach; ?>
		</tbody>
	</table>
	<?php $pages->nav( 'bottom' ); ?>
</div>

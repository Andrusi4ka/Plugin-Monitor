<?php
/**
 * A plugin of a site, in the list of sites.
 *
 * @package Plugin_Monitor
 *
 * @var object $installation Row with name and latest_version.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="plugin-monitor-installation">
	<?php echo esc_html( $installation->name . ' ' . $installation->version ); ?>
	<?php plugin_monitor_view( 'installation-state', array( 'installation' => $installation ) ); ?>
</div>

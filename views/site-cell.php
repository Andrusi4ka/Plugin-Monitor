<?php
/**
 * A site in the list.
 *
 * @package Plugin_Monitor
 *
 * @var object $site Plugin_Monitor_Site_Query::items().
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<a class="row-title" href="<?php echo esc_url( plugin_monitor_admin_url( Plugin_Monitor_Sites_Page::SLUG, array( 'site' => (int) $site->id ) ) ); ?>"><?php echo esc_html( Plugin_Monitor_Labels::host( $site->url ) ); ?></a>
<?php plugin_monitor_view( 'site-tags', array( 'site' => $site ) ); ?>

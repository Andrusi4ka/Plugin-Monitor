<?php
/**
 * A page with one list: events. The list writes its own search, page
 * numbers and filters.
 *
 * @package Plugin_Monitor
 *
 * @var string               $title Heading.
 * @var string               $page  Page slug.
 * @var Plugin_Monitor_Table $table The list, its items prepared.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="wrap plugin-monitor plugin-monitor--wide">
	<h1><?php echo esc_html( $title ); ?></h1>
	<form method="get" action="<?php echo esc_url( plugin_monitor_form_action() ); ?>">
		<input type="hidden" name="page" value="<?php echo esc_attr( $page ); ?>">
		<?php $table->display(); ?>
	</form>
</div>

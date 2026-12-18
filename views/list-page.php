<?php
/**
 * A page with one list: sites or events.
 *
 * @package Plugin_Monitor
 *
 * @var string               $title  Heading.
 * @var string               $page   Page slug.
 * @var string               $search Label of the search box.
 * @var Plugin_Monitor_Table $table  The list, its items prepared.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="wrap plugin-monitor plugin-monitor--wide">
	<h1><?php echo esc_html( $title ); ?></h1>
	<?php Plugin_Monitor_Notices::show(); ?>
	<form method="get" action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>">
		<input type="hidden" name="page" value="<?php echo esc_attr( $page ); ?>">
		<?php
		$table->search_box( $search, 'plugin-monitor' );
		$table->display();
		?>
	</form>
</div>

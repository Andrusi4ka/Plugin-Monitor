<?php
/**
 * A search box: on the overview, a plugin's page and the events (inside the
 * list's own form there).
 *
 * @package Plugin_Monitor
 *
 * @var string $label What the button says.
 * @var string $value What was searched for.
 * @var array  $keep  name => value: what else the search keeps.
 * @var bool   $form  Whether it is its own form.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$tag = empty( $form ) ? 'div' : 'form';
?>
<<?php echo esc_html( $tag ); ?> class="plugin-monitor-search" role="search"<?php echo empty( $form ) ? '' : ' method="get" action="' . esc_url( plugin_monitor_form_action() ) . '"'; ?>>
	<?php foreach ( array_filter( (array) $keep, 'strlen' ) as $name => $kept ) : ?>
		<input type="hidden" name="<?php echo esc_attr( $name ); ?>" value="<?php echo esc_attr( $kept ); ?>">
	<?php endforeach; ?>
	<label class="screen-reader-text" for="plugin-monitor-search"><?php echo esc_html( $label ); ?></label>
	<input type="search" id="plugin-monitor-search" name="s" value="<?php echo esc_attr( $value ); ?>">
	<input type="submit" class="button" value="<?php echo esc_attr( $label ); ?>">
</<?php echo esc_html( $tag ); ?>>

<?php
/**
 * The page without logging in, after the password: the page asked for,
 * as the admin shows it, without a bar or a menu.
 *
 * @package Plugin_Monitor
 *
 * @var string $content The page, as the admin shows it.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div id="wpbody-content" class="plugin-monitor-public__body">
	<?php echo $content; // phpcs:ignore WordPress.Security.EscapeOutput -- the admin page's own HTML, escaped there. ?>
</div>

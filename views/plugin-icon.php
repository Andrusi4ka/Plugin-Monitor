<?php
/**
 * A plugin's icon: the first letter of its name on a colour that comes from
 * its slug, so a plugin has the same one on every page. Sites send no icons.
 *
 * @package Plugin_Monitor
 *
 * @var object $plugin Row with slug and name.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$name = '' !== (string) $plugin->name ? $plugin->name : $plugin->slug;
?>
<span class="plugin-monitor-icon" style="--plugin-monitor-hue: <?php echo (int) ( crc32( (string) $plugin->slug ) % 360 ); ?>" aria-hidden="true"><?php echo esc_html( mb_strtoupper( mb_substr( (string) $name, 0, 1 ) ) ); ?></span>

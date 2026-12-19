<?php
/**
 * A plugin's icon: the first letter of its name on a colour that comes from
 * its slug, so a plugin has the same one on every page. The browser puts
 * the icon of its repository there instead, when it has one (icons.js).
 *
 * @package Plugin_Monitor
 *
 * @var object $plugin Row of the plugin.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$name = '' !== (string) $plugin->name ? $plugin->name : $plugin->slug;
$icon = Plugin_Monitor_Plugins::icon( $plugin );
?>
<span class="plugin-monitor-icon" style="--plugin-monitor-hue: <?php echo (int) ( crc32( (string) $plugin->slug ) % 360 ); ?>"<?php echo '' !== $icon ? ' data-plugin-monitor-icon="' . esc_url( $icon ) . '"' : ''; ?> aria-hidden="true"><?php echo esc_html( mb_strtoupper( mb_substr( (string) $name, 0, 1 ) ) ); ?></span>

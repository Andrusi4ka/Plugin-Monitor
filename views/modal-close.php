<?php
/**
 * The close button of a window (assets/js/modal.js).
 *
 * @package Plugin_Monitor
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<button type="button" class="plugin-monitor-modal__close" data-plugin-monitor-close aria-label="<?php esc_attr_e( 'Close', 'plugin-monitor' ); ?>">
	<span class="dashicons dashicons-no-alt" aria-hidden="true"></span>
</button>

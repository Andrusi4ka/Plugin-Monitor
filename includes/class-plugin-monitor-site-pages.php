<?php
/**
 * The pages of a plugin's sites: 50 on each, with WordPress's own numbers
 * and arrows, as on Events. The search and the order stay from page to page.
 * Loaded only on the page that shows them.
 *
 * @package Plugin_Monitor
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';

class Plugin_Monitor_Site_Pages extends WP_List_Table {

	const PER_PAGE = 50;

	/**
	 * @param int $total Sites found.
	 */
	public function __construct( $total ) {
		parent::__construct( array( 'plural' => 'plugin-monitor-sites', 'screen' => Plugin_Monitor_Overview_Page::SLUG ) );
		$this->set_pagination_args( array( 'total_items' => $total, 'per_page' => self::PER_PAGE ) );
	}

	/**
	 * @param object[] $installations All found, in order.
	 * @return object[] Those of the page asked for.
	 */
	public function slice( $installations ) {
		return array_slice( $installations, ( $this->get_pagenum() - 1 ) * self::PER_PAGE, self::PER_PAGE );
	}

	/**
	 * The top one has a box for the page's number: a form of its own sends
	 * it with the search and the order.
	 *
	 * @param string $which "top" or "bottom".
	 */
	public function nav( $which ) {
		$form = 'top' === $which;
		if ( $form ) {
			echo '<form method="get" action="' . esc_url( admin_url( 'admin.php' ) ) . '">';
			foreach ( array( 'page', 'plugin', 's', 'orderby', 'order' ) as $name ) {
				$value = plugin_monitor_query_value( $name );
				if ( '' !== $value ) {
					echo '<input type="hidden" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '">';
				}
			}
		}
		echo '<div class="tablenav ' . esc_attr( $which ) . '">';
		Plugin_Monitor_Paging_Texts::around(
			function () use ( $which ) {
				$this->pagination( $which );
			}
		);
		echo '<br class="clear"></div>';
		echo $form ? '</form>' : '';
	}
}

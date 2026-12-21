<?php
/**
 * The pages of a list: a plugin's sites (50 on each) or the plugins' cards
 * on the overview (20), with WordPress's own numbers and arrows, as on
 * Events. The search and the order stay from page to page.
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

	/** @var int How many on a page. */
	private $per_page;

	/**
	 * @param int $total    Found.
	 * @param int $per_page How many on a page.
	 */
	public function __construct( $total, $per_page = self::PER_PAGE ) {
		parent::__construct( array( 'plural' => 'plugin-monitor-sites', 'screen' => Plugin_Monitor_Overview_Page::SLUG ) );
		$this->per_page = max( 1, (int) $per_page );
		$this->set_pagination_args( array( 'total_items' => $total, 'per_page' => $this->per_page ) );
	}

	/**
	 * @param object[] $items All found, in order.
	 * @return object[] Those of the page asked for.
	 */
	public function slice( $items ) {
		return array_slice( $items, ( $this->get_pagenum() - 1 ) * $this->per_page, $this->per_page );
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
			echo '<form method="get" action="' . esc_url( plugin_monitor_form_action() ) . '">';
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

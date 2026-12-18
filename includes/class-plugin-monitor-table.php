<?php
/**
 * What the plugin's lists have in common: pages, search, filters. Loaded
 * only on the pages that show one.
 *
 * @package Plugin_Monitor
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';

abstract class Plugin_Monitor_Table extends WP_List_Table {

	const PER_PAGE = 20;

	/**
	 * @param array $args What to find.
	 * @return object[]
	 */
	abstract protected function find( $args );

	/**
	 * @param array $args What to find.
	 * @return int
	 */
	abstract protected function total( $args );

	/**
	 * @return array The filters chosen in the address.
	 */
	abstract protected function chosen();

	public function prepare_items() {
		$args  = $this->chosen() + array( 'search' => plugin_monitor_query_value( 's' ) );
		$total = $this->total( $args );
		$this->set_pagination_args( array( 'total_items' => $total, 'per_page' => self::PER_PAGE ) );
		$page  = array( 'number' => self::PER_PAGE, 'offset' => ( $this->get_pagenum() - 1 ) * self::PER_PAGE );
		$order = array_filter( array( 'orderby' => plugin_monitor_query_value( 'orderby' ), 'order' => plugin_monitor_query_value( 'order' ) ) );

		$this->_column_headers = array( $this->get_columns(), array(), $this->get_sortable_columns(), $this->get_primary_column_name() );
		$this->items           = $this->find( $args + $page + $order );
	}

	/**
	 * A filter above the list.
	 *
	 * @param string $name    Query argument.
	 * @param string $all     Label of the choice "all".
	 * @param array  $choices value => label.
	 */
	protected function choice( $name, $all, $choices ) {
		$chosen = plugin_monitor_query_value( $name );
		echo '<select name="' . esc_attr( $name ) . '" aria-label="' . esc_attr( $all ) . '"><option value="">' . esc_html( $all ) . '</option>';
		foreach ( $choices as $value => $label ) {
			echo '<option value="' . esc_attr( $value ) . '"' . selected( $chosen, (string) $value, false ) . '>' . esc_html( $label ) . '</option>';
		}
		echo '</select> ';
	}

	protected function plugin_choice() {
		$this->choice( 'plugin', __( 'All plugins', 'plugin-monitor' ), wp_list_pluck( Plugin_Monitor_Plugins::all(), 'name', 'id' ) );
	}

	/**
	 * Only the numbers below: there are no bulk actions, so no nonce field
	 * goes into the address either.
	 *
	 * @param string $which "top" or "bottom".
	 */
	protected function display_tablenav( $which ) {
		echo '<div class="tablenav ' . esc_attr( $which ) . '">';
		$this->extra_tablenav( $which );
		Plugin_Monitor_Paging_Texts::around(
			function () use ( $which ) {
				$this->pagination( $which );
			}
		);
		echo '<br class="clear"></div>';
	}

	/**
	 * @param string $which "top" or "bottom".
	 */
	protected function extra_tablenav( $which ) {
		if ( 'top' !== $which ) {
			return;
		}
		echo '<div class="alignleft actions">';
		$this->filters();
		submit_button( __( 'Filter', 'plugin-monitor' ), '', '', false );
		echo '</div>';
	}

	protected function filters() {}
}

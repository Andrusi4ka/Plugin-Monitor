<?php
/**
 * Which of a plugin's sites, in which order. Those whose address has what
 * is searched for; by a column the user clicks, as in WordPress's own
 * lists, otherwise those that need an update first, each part by address.
 *
 * @package Plugin_Monitor
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Plugin_Monitor_Site_Order {

	/** Columns that sort. */
	const COLUMNS = array( 'site', 'version', 'installed', 'updated', 'freshness', 'activity', 'contact' );

	/** Those whose first click shows the newest first. */
	const NEWEST_FIRST = array( 'installed', 'updated', 'contact' );

	/**
	 * @return string[] orderby (a column, or '' for the usual order), order (asc or desc), s (searched for).
	 */
	public static function chosen() {
		$orderby = plugin_monitor_query_value( 'orderby' );
		$order   = plugin_monitor_query_value( 'order' );
		return array(
			'orderby' => in_array( $orderby, self::COLUMNS, true ) ? $orderby : '',
			'order'   => 'desc' === $order ? 'desc' : 'asc',
			's'       => Plugin_Monitor_Public::active() ? '' : plugin_monitor_query_value( 's' ),
		);
	}

	/**
	 * @param object[] $installations Plugin_Monitor_Site_Query::installations(), by address.
	 * @param string   $latest        The plugin's newest version.
	 * @param string[] $chosen        chosen().
	 * @return object[] Those found, in order.
	 */
	public static function sort( $installations, $latest, $chosen ) {
		if ( '' !== $chosen['s'] ) {
			$installations = array_filter(
				$installations,
				function ( $installation ) use ( $chosen ) {
					return false !== mb_stripos( Plugin_Monitor_Labels::host( $installation->url ), $chosen['s'] );
				}
			);
		}
		$column = '' === $chosen['orderby'] ? 'freshness' : $chosen['orderby'];
		$sign   = 'desc' === $chosen['order'] ? -1 : 1;
		usort(
			$installations,
			function ( $a, $b ) use ( $column, $latest, $sign ) {
				$diff = self::compare( $column, $a, $b, $latest );
				return $diff ? $sign * $diff : self::compare( 'site', $a, $b, $latest ); // Ties by address.
			}
		);
		return $installations;
	}

	/**
	 * The heading of a column: a link that sorts by it, the other way round
	 * once it does; what is searched for stays. Its classes and arrows are
	 * WordPress's.
	 *
	 * @param string   $column One of COLUMNS.
	 * @param string   $label  Its title.
	 * @param int      $plugin Plugin.
	 * @param string[] $chosen chosen().
	 */
	public static function heading( $column, $label, $plugin, $chosen ) {
		$sorted = $column === $chosen['orderby'];
		$first  = in_array( $column, self::NEWEST_FIRST, true ) ? 'desc' : 'asc';
		$next   = $sorted ? ( 'asc' === $chosen['order'] ? 'desc' : 'asc' ) : $first;
		$class  = $sorted ? 'sorted ' . $chosen['order'] : 'sortable ' . ( 'asc' === $first ? 'desc' : 'asc' );
		$url    = plugin_monitor_admin_url( Plugin_Monitor_Overview_Page::SLUG, array_filter( array( 'plugin' => $plugin, 's' => $chosen['s'], 'orderby' => $column, 'order' => $next ) ) );
		printf(
			'<th scope="col" class="manage-column %1$s"%2$s><a href="%3$s"><span>%4$s</span><span class="sorting-indicators"><span class="sorting-indicator asc" aria-hidden="true"></span><span class="sorting-indicator desc" aria-hidden="true"></span></span></a></th>',
			esc_attr( $class ),
			$sorted ? ' aria-sort="' . ( 'asc' === $chosen['order'] ? 'ascending' : 'descending' ) . '"' : '',
			esc_url( $url ),
			esc_html( $label )
		);
	}

	/**
	 * @param string $column One of COLUMNS.
	 * @param object $a      Installation.
	 * @param object $b      Installation.
	 * @param string $latest The plugin's newest version.
	 * @return int Below 0 when $a comes first.
	 */
	private static function compare( $column, $a, $b, $latest ) {
		switch ( $column ) {
			case 'version':
				return version_compare( $a->version, $b->version );
			case 'installed':
				return strcmp( $a->first_seen, $b->first_seen );
			case 'updated':
				return strcmp( (string) $a->version_changed, (string) $b->version_changed );
			case 'freshness': // Those that need an update first, the deleted last.
				return self::freshness( $a, $latest ) - self::freshness( $b, $latest );
			case 'activity': // Active, not active, deleted.
				return array_search( $a->status, Plugin_Monitor_Signal_Items::STATUSES, true ) - array_search( $b->status, Plugin_Monitor_Signal_Items::STATUSES, true );
			case 'contact':
				return strcmp( $a->last_seen, $b->last_seen );
		}
		return strcmp( Plugin_Monitor_Labels::host( $a->url ), Plugin_Monitor_Labels::host( $b->url ) );
	}

	/**
	 * @param object $installation Installation.
	 * @param string $latest       The plugin's newest version.
	 * @return int 0 to update, 1 up to date, 2 deleted.
	 */
	private static function freshness( $installation, $latest ) {
		if ( 'deleted' === $installation->status ) {
			return 2;
		}
		return Plugin_Monitor_Plugins::is_outdated( $installation, $latest ) ? 0 : 1;
	}
}

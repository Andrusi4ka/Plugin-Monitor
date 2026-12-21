<?php
/**
 * The page without logging in: the overview and the plugins' sites (not the
 * events, not the report) at an address of the site's own (Settings → Page without
 * logging in), behind a password. It is a page of its own, with the admin's
 * look and not the theme's: the theme would change the tables, and WordPress
 * would read "s" in the address as a search of the site. So the request is
 * answered before WordPress looks for posts.
 *
 * Only to look at, like the admin pages: the visitor gets the right to see
 * the centre for this one request and nothing else.
 *
 * @package Plugin_Monitor
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Plugin_Monitor_Public {

	/** The option: the page's address under the site's, as "monitor" or "a/b". */
	const PATH = 'plugin_monitor_public_path';

	/** @var bool Whether the page without logging in is being shown. */
	private static $active = false;

	public static function init() {
		add_action( 'parse_request', array( __CLASS__, 'route' ), 0 );
	}

	/**
	 * @param mixed $value Posted or saved.
	 * @return string Parts of the address as slugs, "/" between them; '' for
	 *                nothing, or for one that starts with "wp-" (WordPress's own).
	 */
	public static function sanitize_path( $value ) {
		$parts = array_filter( array_map( 'sanitize_title', explode( '/', is_string( $value ) ? strtolower( $value ) : '' ) ), 'strlen' );
		$path  = implode( '/', $parts );
		return 0 === strpos( $path, 'wp-' ) ? '' : $path;
	}

	/**
	 * @return string The page's address under the site's; '' when there is none.
	 */
	public static function path() {
		return self::sanitize_path( get_option( self::PATH, '' ) );
	}

	/**
	 * @return bool Whether the page is on: it has an address and a password.
	 */
	public static function is_on() {
		return '' !== self::path() && Plugin_Monitor_Public_Access::is_set();
	}

	/**
	 * @param array $args Query arguments.
	 * @return string The page's address.
	 */
	public static function url( $args = array() ) {
		return add_query_arg( $args, trailingslashit( home_url( self::path() ) ) );
	}

	/**
	 * @return bool Whether the page without logging in is being shown: links
	 *              and forms then lead to it and not to the admin.
	 */
	public static function active() {
		return self::$active;
	}

	/**
	 * @param WP $wp The request.
	 */
	public static function route( $wp ) {
		if ( self::is_on() && trim( (string) $wp->request, '/' ) === self::path() ) {
			self::serve();
			exit;
		}
	}

	private static function serve() {
		nocache_headers();
		if ( ! defined( 'DONOTCACHEPAGE' ) ) {
			define( 'DONOTCACHEPAGE', true ); // Page caches: never keep what is behind the password.
		}
		if ( ! headers_sent() ) {
			header( 'X-Robots-Tag: noindex, nofollow' );
			header( 'X-Frame-Options: DENY' );
			header( 'Referrer-Policy: no-referrer' );
		}
		$access = Plugin_Monitor_Public_Access::check();
		if ( true !== $access ) {
			self::document( 'public-login', array( 'error' => $access ) );
			return;
		}
		self::$active = true;
		add_filter( 'user_has_cap', array( __CLASS__, 'grant' ) );
		self::show();
	}

	/**
	 * The right to see the centre, for this request only.
	 *
	 * @param array $allcaps The user's capabilities.
	 * @return array
	 */
	public static function grant( $allcaps ) {
		$allcaps[ Plugin_Monitor_Roles::ACCESS ] = true;
		return $allcaps;
	}

	/**
	 * The overview or a plugin's sites (whatever else the address asks for),
	 * with what the admin's lists need outside the admin.
	 */
	private static function show() {
		require_once ABSPATH . 'wp-admin/includes/template.php';
		require_once ABSPATH . 'wp-admin/includes/class-wp-screen.php';
		require_once ABSPATH . 'wp-admin/includes/screen.php';
		Plugin_Monitor_Overview_Page::enqueue( Plugin_Monitor_Overview_Page::SLUG );
		// The forms keep "page" from the address: only the overview's is right here.
		$_GET['page']     = Plugin_Monitor_Overview_Page::SLUG;
		$_REQUEST['page'] = Plugin_Monitor_Overview_Page::SLUG;
		ob_start();
		Plugin_Monitor_Overview_Page::render();
		$content = ob_get_clean();
		self::document( 'public-content', compact( 'content' ) );
	}

	/**
	 * A whole HTML page with the admin's styles around a view.
	 *
	 * @param string $view The view inside.
	 * @param array  $vars Its variables.
	 */
	private static function document( $view, $vars ) {
		foreach ( array( 'common', 'forms', 'buttons', 'list-tables', 'dashicons' ) as $handle ) {
			wp_enqueue_style( $handle );
		}
		plugin_monitor_enqueue_style( 'public', array( 'admin' ) );
		plugin_monitor_view( 'public-page', array( 'inside' => $view, 'inside_vars' => $vars ) );
	}
}

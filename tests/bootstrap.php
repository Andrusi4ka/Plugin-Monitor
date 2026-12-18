<?php
/**
 * PHPUnit bootstrap: the WordPress test suite (wp-phpunit, installed by
 * Composer) with this plugin loaded as a must-use plugin.
 */

$plugin_monitor_root = dirname( __DIR__ );
$plugin_monitor_deps = $plugin_monitor_root . '/tests/vendor';

if ( ! file_exists( $plugin_monitor_deps . '/autoload.php' ) ) {
	fwrite( STDERR, "Run `composer install` first.\n" );
	exit( 1 );
}

define( 'WP_TESTS_PHPUNIT_POLYFILLS_PATH', $plugin_monitor_deps . '/yoast/phpunit-polyfills' );
putenv( 'WP_PHPUNIT__TESTS_CONFIG=' . __DIR__ . '/wp-tests-config.php' );

$plugin_monitor_tests_dir = $plugin_monitor_deps . '/wp-phpunit/wp-phpunit';
require_once $plugin_monitor_tests_dir . '/includes/functions.php';

tests_add_filter(
	'muplugins_loaded',
	function () use ( $plugin_monitor_root ) {
		require $plugin_monitor_root . '/plugin-monitor.php';
	}
);

require $plugin_monitor_tests_dir . '/includes/bootstrap.php';
require __DIR__ . '/class-plugin-monitor-testcase.php';

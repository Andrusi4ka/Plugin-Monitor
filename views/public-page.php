<?php
/**
 * The page without logging in: a whole HTML page with the admin's look
 * around a view (the password form, or the centre's pages).
 *
 * @package Plugin_Monitor
 *
 * @var string $inside      The view inside.
 * @var array  $inside_vars Its variables.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<meta name="robots" content="noindex, nofollow">
	<meta name="referrer" content="no-referrer">
	<title><?php esc_html_e( 'Plugin Monitor', 'plugin-monitor' ); ?></title>
	<?php wp_styles()->do_items(); // Not wp_print_styles(): its hook prints the site's emoji styles. ?>
</head>
<body class="wp-admin wp-core-ui plugin-monitor-public">
	<?php plugin_monitor_view( $inside, $inside_vars ); ?>
	<?php wp_scripts()->do_items(); ?>
</body>
</html>

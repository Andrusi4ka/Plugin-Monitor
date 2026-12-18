<?php
/**
 * Plugin Name:       Plugin Monitor
 * Description:       Shows on which sites your own plugins are installed, their versions, and who updated what and when. The sites report by themselves.
 * Version:           0.2.0
 * Requires at least: 6.5
 * Requires PHP:      7.4
 * Author:            Relevant AS
 * Author URI:        https://relevant.no/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       plugin-monitor
 * Update URI:        https://github.com/Andrusi4ka/Plugin-Monitor
 *
 * @package Plugin_Monitor
 */

// No "Plugin URI" on purpose: the Plugins list then shows
// "Version | By Relevant AS | View details | Check for updates".

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'PLUGIN_MONITOR_VERSION', '0.2.0' );
define( 'PLUGIN_MONITOR_FILE', __FILE__ );
define( 'PLUGIN_MONITOR_DIR', plugin_dir_path( __FILE__ ) );
define( 'PLUGIN_MONITOR_URL', plugin_dir_url( __FILE__ ) );

require_once PLUGIN_MONITOR_DIR . 'includes/functions.php';
require_once PLUGIN_MONITOR_DIR . 'includes/class-plugin-monitor-schema.php';
require_once PLUGIN_MONITOR_DIR . 'includes/class-plugin-monitor-language.php';
require_once PLUGIN_MONITOR_DIR . 'includes/class-plugin-monitor-settings.php';
require_once PLUGIN_MONITOR_DIR . 'includes/class-plugin-monitor-roles.php';
require_once PLUGIN_MONITOR_DIR . 'includes/class-plugin-monitor-keys.php';
require_once PLUGIN_MONITOR_DIR . 'includes/class-plugin-monitor-address.php';
require_once PLUGIN_MONITOR_DIR . 'includes/class-plugin-monitor-sites.php';
require_once PLUGIN_MONITOR_DIR . 'includes/class-plugin-monitor-plugins.php';
require_once PLUGIN_MONITOR_DIR . 'includes/class-plugin-monitor-installations.php';
require_once PLUGIN_MONITOR_DIR . 'includes/class-plugin-monitor-events.php';
require_once PLUGIN_MONITOR_DIR . 'includes/class-plugin-monitor-rate-limit.php';
require_once PLUGIN_MONITOR_DIR . 'includes/class-plugin-monitor-signal.php';
require_once PLUGIN_MONITOR_DIR . 'includes/class-plugin-monitor-signal-items.php';
require_once PLUGIN_MONITOR_DIR . 'includes/class-plugin-monitor-receiver.php';
require_once PLUGIN_MONITOR_DIR . 'includes/class-plugin-monitor-snapshot.php';
require_once PLUGIN_MONITOR_DIR . 'includes/class-plugin-monitor-rest.php';
require_once PLUGIN_MONITOR_DIR . 'includes/class-plugin-monitor-schedule.php';
require_once PLUGIN_MONITOR_DIR . 'includes/class-plugin-monitor-cleanup.php';
require_once PLUGIN_MONITOR_DIR . 'includes/class-plugin-monitor-overview-page.php';
require_once PLUGIN_MONITOR_DIR . 'includes/class-plugin-monitor-versions.php';
require_once PLUGIN_MONITOR_DIR . 'includes/class-plugin-monitor-github.php';
require_once PLUGIN_MONITOR_DIR . 'includes/class-plugin-monitor-site-query.php';
require_once PLUGIN_MONITOR_DIR . 'includes/class-plugin-monitor-event-query.php';
require_once PLUGIN_MONITOR_DIR . 'includes/class-plugin-monitor-labels.php';
require_once PLUGIN_MONITOR_DIR . 'includes/class-plugin-monitor-time.php';
require_once PLUGIN_MONITOR_DIR . 'includes/class-plugin-monitor-paging-texts.php';
require_once PLUGIN_MONITOR_DIR . 'includes/class-plugin-monitor-form.php';
require_once PLUGIN_MONITOR_DIR . 'includes/class-plugin-monitor-actions.php';
require_once PLUGIN_MONITOR_DIR . 'includes/class-plugin-monitor-remote.php';
require_once PLUGIN_MONITOR_DIR . 'includes/class-plugin-monitor-remote-actions.php';
require_once PLUGIN_MONITOR_DIR . 'includes/class-plugin-monitor-notices.php';
require_once PLUGIN_MONITOR_DIR . 'includes/class-plugin-monitor-sites-page.php';
require_once PLUGIN_MONITOR_DIR . 'includes/class-plugin-monitor-plugins-page.php';
require_once PLUGIN_MONITOR_DIR . 'includes/class-plugin-monitor-events-page.php';
require_once PLUGIN_MONITOR_DIR . 'includes/class-plugin-monitor-changelog.php';
require_once PLUGIN_MONITOR_DIR . 'includes/class-plugin-monitor-whats-new.php';
require_once PLUGIN_MONITOR_DIR . 'includes/class-plugin-monitor-settings-page.php';
require_once PLUGIN_MONITOR_DIR . 'includes/class-plugin-monitor-updates.php';

Plugin_Monitor_Schema::init();
Plugin_Monitor_Language::init();
Plugin_Monitor_Roles::init();
Plugin_Monitor_Rest::init();
Plugin_Monitor_Schedule::init();
Plugin_Monitor_Cleanup::init();
Plugin_Monitor_Github::init();
Plugin_Monitor_Overview_Page::init();
Plugin_Monitor_Sites_Page::init();
Plugin_Monitor_Plugins_Page::init();
Plugin_Monitor_Events_Page::init();
Plugin_Monitor_Actions::init();
Plugin_Monitor_Remote_Actions::init();
Plugin_Monitor_Whats_New::init();
Plugin_Monitor_Settings_Page::init();
Plugin_Monitor_Updates::init();

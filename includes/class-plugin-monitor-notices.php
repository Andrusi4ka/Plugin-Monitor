<?php
/**
 * What the page says after a button was pressed.
 *
 * @package Plugin_Monitor
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Plugin_Monitor_Notices {

	public static function show() {
		$key = plugin_monitor_query_value( 'done' );
		foreach ( array( 'success' => self::good(), 'warning' => self::bad() + self::remote() ) as $type => $messages ) {
			if ( isset( $messages[ $key ] ) ) {
				wp_admin_notice( $messages[ $key ], array( 'type' => $type, 'dismissible' => true ) );
			}
		}
	}

	/**
	 * After saving the settings: WordPress's own notice is in its language.
	 */
	public static function settings() {
		if ( get_settings_errors( 'general' ) ) {
			wp_admin_notice( __( 'Saved.', 'plugin-monitor' ), array( 'type' => 'success', 'dismissible' => true ) );
		}
	}

	/**
	 * @return array
	 */
	private static function good() {
		return array(
			'ignored'  => __( 'The site is ignored and its data erased. You find it under the filter "Ignored".', 'plugin-monitor' ),
			'followed' => __( 'The site is followed again. Its data comes with its next report, within a day.', 'plugin-monitor' ),
			'saved'    => __( 'Saved.', 'plugin-monitor' ),
			'checked'  => __( 'The latest versions are up to date.', 'plugin-monitor' ),
			'asked'    => __( 'The site has reported.', 'plugin-monitor' ),
			'updated'  => __( 'Updated. The site runs and reports the new version.', 'plugin-monitor' ),
		);
	}

	/**
	 * @return array
	 */
	private static function bad() {
		return array(
			'release'     => __( 'GitHub gave no release for at least one repository. Is it public, and does it have a release?', 'plugin-monitor' ),
			'repository'  => __( 'That is no GitHub repository. Write it as owner/name.', 'plugin-monitor' ),
			'no_site'     => __( 'There is no such site.', 'plugin-monitor' ),
			'unconfirmed' => __( 'The site said the update is done, but did not confirm the new version. Open the site and have a look.', 'plugin-monitor' ),
		);
	}

	/**
	 * Why a site did not do what it was asked (Plugin_Monitor_Remote::ask()).
	 *
	 * @return array
	 */
	public static function remote() {
		return array(
			'unreachable'    => __( 'No answer from the site. It may be down, behind a password, or block such requests. If you started an update, ask the site again in a minute.', 'plugin-monitor' ),
			'no_beacon'      => __( 'The site answers, but none of your plugins does: deactivated, deleted or too old.', 'plugin-monitor' ),
			'not_reported'   => __( 'The site answered, but its report did not arrive here.', 'plugin-monitor' ),
			'refused'        => __( 'The site refused: reports are switched off there, its clock is wrong, or it does not know this centre\'s key.', 'plugin-monitor' ),
			'unknown_plugin' => __( 'This plugin cannot be updated from here.', 'plugin-monitor' ),
			'working_copy'   => __( 'Not updated: the plugin there is a git working copy.', 'plugin-monitor' ),
			'not_allowed'    => __( 'Not updated: the site does not allow changing its files (DISALLOW_FILE_MODS).', 'plugin-monitor' ),
			'filesystem'     => __( 'Not updated: WordPress cannot write its own files there. Update it on the site.', 'plugin-monitor' ),
			'busy'           => __( 'Another update is running there. Try again in a few minutes.', 'plugin-monitor' ),
			'package'        => __( 'Not updated: the release on GitHub does not hold this plugin.', 'plugin-monitor' ),
			'up_to_date'     => __( 'There is nothing newer to install.', 'plugin-monitor' ),
			'incompatible'   => __( 'Not updated: the new version needs a newer PHP or WordPress than the site has.', 'plugin-monitor' ),
			'download'       => __( 'Not updated: the site could not download the release from GitHub.', 'plugin-monitor' ),
			'failed'         => __( 'Not updated: WordPress on the site reported an error. The former version is still there.', 'plugin-monitor' ),
			'restored'       => __( 'The site broke with the new version, so the former one was put back. The site runs.', 'plugin-monitor' ),
			'broken'         => __( 'The site broke with the new version, and the former one could not be put back. Look at it now.', 'plugin-monitor' ),
		);
	}
}

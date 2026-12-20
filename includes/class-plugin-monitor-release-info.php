<?php
/**
 * What a release says of its plugin, read from the repository as it was at
 * the release's tag: the same its beacon tells from a site (description,
 * author, what it needs, changelog, pictures of the README).
 *
 * @package Plugin_Monitor
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Plugin_Monitor_Release_Info {

	/**
	 * @param object $plugin  Row, with one of our repositories.
	 * @param array  $release The release's update.json, its version checked.
	 * @return array|null As a signal tells of a plugin, checked the same way; null when GitHub gave no answer.
	 */
	public static function read( $plugin, $release ) {
		$files = array();
		foreach ( array( $plugin->slug . '.php', 'readme.txt', 'README.md' ) as $file ) {
			$files[] = self::file( $plugin->repository, $release['version'], $file );
		}
		if ( in_array( null, $files, true ) ) {
			return null;
		}
		list( $main, $readme, $markdown ) = $files;
		$description = self::header( $main, 'Description' );
		$plugins     = Plugin_Monitor_Signal_Items::plugins(
			array(
				array(
					'slug'         => $plugin->slug,
					'version'      => $release['version'],
					'status'       => 'active', // Asked for in a signal; not kept.
					'description'  => '' === $description ? self::short( $readme ) : $description,
					'repository'   => $plugin->repository,
					'requires'     => self::header( $readme, 'Requires at least' ),
					'requires_php' => self::header( $readme, 'Requires PHP' ),
					'tested'       => self::header( $readme, 'Tested up to' ),
					'changelog'    => self::changelog( $readme ),
					'screenshots'  => self::screenshots( $markdown ),
				) + $release, // Its name and author.
			)
		);
		return isset( $plugins[ $plugin->slug ] ) ? $plugins[ $plugin->slug ] : null;
	}

	/**
	 * @param string $repository owner/name.
	 * @param string $version    Version, tagged v + the version.
	 * @param string $file       File name.
	 * @return string|null Its text, '' when there is none; null when GitHub gave no answer.
	 */
	private static function file( $repository, $version, $file ) {
		$response = Plugin_Monitor_Releases::get( 'https://raw.githubusercontent.com/' . $repository . '/v' . rawurlencode( $version ) . '/' . $file );
		$status   = (int) wp_remote_retrieve_response_code( $response );
		if ( 404 === $status ) {
			return '';
		}
		return 200 === $status ? str_replace( "\r\n", "\n", wp_remote_retrieve_body( $response ) ) : null;
	}

	/**
	 * @param string $text A plugin's main file or readme.txt.
	 * @param string $name A header's name.
	 * @return string '' when it is not there.
	 */
	private static function header( $text, $name ) {
		return preg_match( '/^[ \t\/*#@]*' . preg_quote( $name, '/' ) . ':[ \t]*(.+)$/mi', substr( $text, 0, 8 * KB_IN_BYTES ), $match ) ? trim( $match[1] ) : '';
	}

	/**
	 * @param string $readme readme.txt.
	 * @return string Its short description: the line above the first section.
	 */
	private static function short( $readme ) {
		$top   = preg_split( '/^==[^=]/m', $readme )[0];
		$lines = preg_grep( '/^(?!===|[A-Z][A-Za-z ]+:).*\S/', explode( "\n", $top ) );
		return (string) reset( $lines );
	}

	/**
	 * @param string $readme readme.txt.
	 * @return array[] version, notes; newest first.
	 */
	private static function changelog( $readme ) {
		$out = array();
		foreach ( Plugin_Monitor_Changelog::parse( $readme ) as $version => $notes ) {
			$out[] = array( 'version' => (string) $version, 'notes' => $notes );
		}
		return $out;
	}

	/**
	 * The pictures of a README.md, ![caption](path), as the beacon finds them.
	 * Those from elsewhere are left out: the centre shows only the repository's.
	 *
	 * @param string $markdown README.md.
	 * @return array[] path, caption.
	 */
	private static function screenshots( $markdown ) {
		$out = array();
		preg_match_all( '/!\[([^\]]*)\]\(\s*([^)\s]+)(?:\s+"[^"]*")?\s*\)/', $markdown, $matches, PREG_SET_ORDER );
		foreach ( $matches as $match ) {
			$path = preg_replace( '#\A\./#', '', $match[2] );
			if ( ! preg_match( '#\A[a-z]+:|\A/|\.\.#i', $path ) ) {
				$out[] = array( 'path' => $path, 'caption' => mb_substr( trim( $match[1] ), 0, 200 ) );
			}
		}
		return $out;
	}
}

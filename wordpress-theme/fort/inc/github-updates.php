<?php
/**
 * Updates from GitHub, for the Fort Weekly and Fort Stats plugins and the Fort theme. The three
 * copies of this file (fort-weekly/includes/, fort-stats/includes/, the theme's inc/) are
 * identical; scripts/release-check.sh makes sure of it. Whichever loads first defines the class.
 *
 * Each release at github.com/thefortf3/f3thefort/releases carries the three zips and an
 * updates.json (scripts/release-manifest.sh):
 *
 *   { "tag": "v2026.12.07",
 *     "fort-weekly": { "version": "0.4.0", "package": "https://github.com/…/releases/download/v2026.12.07/fort-weekly.zip" },
 *     "fort-stats":  { … },
 *     "fort":        { … } }
 *
 * Each package's header has "Update URI: https://github.com/thefortf3/f3thefort". That makes
 * WordPress (6.1+) ask the update_plugins_github.com / update_themes_github.com filters instead of
 * wordpress.org, and this answers them from the latest release's updates.json. A newer version
 * then shows in Dashboard → Updates like any other, and "Enable auto-updates" on the Plugins and
 * Themes screens works for these too.
 *
 * In wp-config.php, FORT_UPDATES_URL points at a different updates.json (for testing), and false
 * turns these updates off.
 *
 * @package Fort
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Fort_GitHub_Updates' ) ) {

	final class Fort_GitHub_Updates {

		const REPO     = 'https://github.com/thefortf3/f3thefort';
		const MANIFEST = 'https://github.com/thefortf3/f3thefort/releases/latest/download/updates.json';

		/** @var array<string, string> 'plugin:<file>' or 'theme:<stylesheet>' => key in updates.json */
		private static $ids = array();

		/** @var array|null The manifest, once read in this request. */
		private static $manifest = null;

		/** Registers a plugin (its main file) under its key in updates.json. */
		public static function plugin( $file, $key ) {
			self::$ids[ 'plugin:' . plugin_basename( $file ) ] = $key;
			self::hook();
		}

		/** Registers a theme (its folder name) under its key in updates.json. */
		public static function theme( $stylesheet, $key ) {
			self::$ids[ 'theme:' . $stylesheet ] = $key;
			self::hook();
		}

		private static function hook() {
			static $hooked = false;
			if ( $hooked ) {
				return;
			}
			$hooked = true;
			add_filter( 'update_plugins_github.com', array( __CLASS__, 'for_plugin' ), 10, 3 );
			add_filter( 'update_themes_github.com', array( __CLASS__, 'for_theme' ), 10, 3 );
			// After an update, read the manifest afresh next time.
			add_action( 'upgrader_process_complete', fn() => delete_site_transient( 'fort_updates_manifest' ) );
		}

		/** update_plugins_github.com: this plugin's latest release, or $update for anyone else's. */
		public static function for_plugin( $update, $data, $file ) {
			$u = self::entry( self::$ids[ 'plugin:' . $file ] ?? null, $data['UpdateURI'] ?? '' );
			if ( ! $u ) {
				return $update;
			}
			return array(
				'id'           => self::REPO . '#' . dirname( $file ),
				'slug'         => dirname( $file ),
				'plugin'       => $file,
				'version'      => $u['version'],
				'url'          => self::REPO,
				'package'      => $u['package'],
				'requires_php' => $u['requires_php'] ?? '',
				'requires'     => $u['requires'] ?? '',
			);
		}

		/** update_themes_github.com: this theme's latest release, or $update for anyone else's. */
		public static function for_theme( $update, $data, $stylesheet ) {
			$u = self::entry( self::$ids[ 'theme:' . $stylesheet ] ?? null, $data['UpdateURI'] ?? '' );
			if ( ! $u ) {
				return $update;
			}
			return array(
				'id'           => self::REPO . '#' . $stylesheet,
				'theme'        => $stylesheet,
				'version'      => $u['version'],
				'url'          => self::REPO,
				'package'      => $u['package'],
				'requires_php' => $u['requires_php'] ?? '',
				'requires'     => $u['requires'] ?? '',
			);
		}

		/** The manifest's entry for $key, if the package points here and the entry is usable. */
		private static function entry( $key, $uri ) {
			if ( ! $key || untrailingslashit( (string) $uri ) !== self::REPO ) {
				return null;
			}
			$url = self::manifest_url();
			$u   = $url ? ( self::manifest( $url )[ $key ] ?? null ) : null;
			if ( ! is_array( $u ) || empty( $u['version'] ) || empty( $u['package'] ) ) {
				return null;
			}
			// Packages only from this repository's releases (or, when testing, from the test manifest's host).
			$from = self::MANIFEST === $url ? self::REPO . '/releases/download/' : (string) wp_parse_url( $url, PHP_URL_SCHEME ) . '://' . wp_parse_url( $url, PHP_URL_HOST );
			return str_starts_with( (string) $u['package'], $from ) ? $u : null;
		}

		private static function manifest_url() {
			$url = defined( 'FORT_UPDATES_URL' ) ? FORT_UPDATES_URL : self::MANIFEST;
			return (string) apply_filters( 'fort_updates_url', $url );
		}

		/** updates.json, kept for an hour (15 minutes after a failure); "Check again" reads it afresh. */
		private static function manifest( $url ) {
			if ( null !== self::$manifest ) {
				return self::$manifest;
			}
			$kept  = get_site_transient( 'fort_updates_manifest' );
			$fresh = is_admin() && isset( $_GET['force-check'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- only skips a cache.
			if ( ! $fresh && is_array( $kept ) && ( $kept['url'] ?? '' ) === $url ) {
				return self::$manifest = (array) $kept['data'];
			}
			$res  = wp_remote_get( $url, array( 'timeout' => 10 ) );
			$data = ! is_wp_error( $res ) && 200 === (int) wp_remote_retrieve_response_code( $res ) ? json_decode( (string) wp_remote_retrieve_body( $res ), true ) : null;
			if ( ! is_array( $data ) ) {
				$data = array();
			}
			set_site_transient( 'fort_updates_manifest', array( 'url' => $url, 'data' => $data ), $data ? HOUR_IN_SECONDS : 15 * MINUTE_IN_SECONDS );
			return self::$manifest = $data;
		}
	}
}

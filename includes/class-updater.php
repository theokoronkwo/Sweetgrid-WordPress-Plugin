<?php
namespace CEW;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * GitHub updates.
 *
 * Uses the bundled Plugin Update Checker library (MIT licence, lib/plugin-update-checker)
 * so that when a new version is released on GitHub, WordPress shows the normal
 * "There is a new version of Sweetgrid Elementor Widgets available" notice and an
 * "update now" link on the Plugins screen, exactly like a plugin from WordPress.org.
 *
 * How a release is found: the checker asks GitHub for the latest *release* of the
 * repository. The release's attached zip (built by .github/workflows/release.yml)
 * is what gets installed, and its version number comes from the "Version:" line in
 * sweetgrid.php. Updates never touch your content or settings: they replace the
 * plugin's files only.
 *
 * Settings (all optional, put them in wp-config.php):
 *   define( 'SWEETGRID_UPDATE_REPO',  'https://github.com/owner/repo/' );  // use a different repository
 *   define( 'SWEETGRID_GITHUB_TOKEN', 'ghp_...' );                         // only for a PRIVATE repository
 *   define( 'SWEETGRID_DISABLE_UPDATES', true );                           // turn the checker off
 * The repository can also be changed with the `sweetgrid_update_repo` filter.
 */
final class Updater {

	/** Where releases are published. Change it here, in wp-config.php, or with the filter. */
	const DEFAULT_REPO = 'https://github.com/Free-prince/Sweetgrid-WordPress-Plugin/';

	/** @var object|null The update checker instance (kept so tests and other code can reach it). */
	public static $checker = null;

	public static function boot(): void {
		if ( defined( 'SWEETGRID_DISABLE_UPDATES' ) && SWEETGRID_DISABLE_UPDATES ) {
			return;
		}

		$lib = CEW_PLUGIN_DIR . 'lib/plugin-update-checker/plugin-update-checker.php';
		if ( ! file_exists( $lib ) ) {
			return;
		}

		$repo = defined( 'SWEETGRID_UPDATE_REPO' ) ? (string) SWEETGRID_UPDATE_REPO : self::DEFAULT_REPO;
		$repo = (string) apply_filters( 'sweetgrid_update_repo', $repo );
		if ( '' === trim( $repo ) ) {
			return;
		}

		try {
			require_once $lib;

			self::$checker = \YahnisElsts\PluginUpdateChecker\v6\PucFactory::buildUpdateChecker( $repo, CEW_PLUGIN_FILE, 'sweetgrid' );
			self::$checker->setBranch( 'main' );

			// Install the zip attached to the GitHub release (it has the correct "sweetgrid" folder inside).
			self::$checker->getVcsApi()->enableReleaseAssets( '/sweetgrid.*\.zip($|[?&#])/i' );

			if ( defined( 'SWEETGRID_GITHUB_TOKEN' ) && '' !== (string) SWEETGRID_GITHUB_TOKEN ) {
				self::$checker->setAuthentication( (string) SWEETGRID_GITHUB_TOKEN );
			}
		} catch ( \Throwable $e ) {
			// An update-checker problem must never take the site down.
			self::$checker = null;
		}
	}
}

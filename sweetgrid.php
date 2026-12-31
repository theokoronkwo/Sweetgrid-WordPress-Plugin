<?php
/**
 * Plugin Name:       Sweetgrid Elementor Widgets
 * Description:       Custom Elementor widget pack: Packages (pricing cards, auto-built comparison table, request form with PDF invoice and WhatsApp hand-off), Portfolio (project manager, Portfolio Grid and Project Details widgets, [sweetgrid_portfolio] shortcode), Dual Button, Vertical Timeline, Comparison Table, Video Playlist, Team Organogram, Episode Grid, Episode Player, Guest Grid (all three require the companion Episode Manager plugin, Guest Grid needs v1.1.0+), WooCommerce Mini Cart, My Account, Checkout, User Profile, and a composite Header.
 * Version:           3.8.1
 * Requires PHP:      7.4
 * Requires Plugins:  elementor
 * Author:            Aqentris Tech
 * Author URI:        https://aqentristech.com
 * Plugin URI:        https://aqentristech.com
 * Update URI:        https://github.com/Free-prince/Sweetgrid-WordPress-Plugin
 * License:           GPL v2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       sweetgrid
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // No direct access.
}

// Internal constant/namespace prefixes (CEW_ / \CEW\) are left as-is from
// earlier development — they're not user-facing, so renaming them carries
// real risk of breaking something for zero benefit. Only the plugin's
// display name, slug, folder, and Text Domain need to match the brand;
// WordPress.org doesn't require internal code identifiers to match too.
define( 'CEW_VERSION', '3.8.1' );
define( 'CEW_PLUGIN_FILE', __FILE__ );
define( 'CEW_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'CEW_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'CEW_MIN_ELEMENTOR_VERSION', '3.8.1' );
define( 'CEW_MIN_PHP_VERSION', '7.4' );

require_once CEW_PLUGIN_DIR . 'includes/class-plugin.php';
require_once CEW_PLUGIN_DIR . 'includes/class-updater.php';

// GitHub update notices. Runs even if Elementor is missing, so the plugin can still be updated.
\CEW\Updater::boot();

/**
 * Boot the plugin once all plugins are loaded, so we can reliably
 * check whether Elementor (and later, WooCommerce) is active.
 */
function cew_run_plugin() {
	return \CEW\Plugin::instance();
}
add_action( 'plugins_loaded', 'cew_run_plugin' );

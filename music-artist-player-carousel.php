<?php
/**
 * Plugin Name: Music Artist Player & Carousel
 * Description: Display music releases as a cover-art carousel with an integrated audio player. Manage reusable tracks and ordered playlists, then drop the [music_artist_player] shortcode into any page, post or custom post type. Theme-independent, no jQuery required.
 * Version: 1.1.0
 * Author: Tudor
 * License: GPL-2.0-or-later
 * Text Domain: music-artist-player-carousel
 * Requires at least: 5.8
 * Requires PHP: 7.4
 *
 * This plugin is intentionally theme-independent: it never relies on theme
 * markup, styles or scripts. All frontend output is self-contained.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'MAPC_VERSION', '1.1.0' );
define( 'MAPC_FILE', __FILE__ );
define( 'MAPC_BASENAME', plugin_basename( __FILE__ ) );
define( 'MAPC_PATH', plugin_dir_path( __FILE__ ) );
define( 'MAPC_URL', plugin_dir_url( __FILE__ ) );

/** Custom post type / taxonomy keys. */
define( 'MAPC_TRACK_POST_TYPE', 'mapc_track' );
define( 'MAPC_PLAYLIST_POST_TYPE', 'mapc_playlist' );
define( 'MAPC_MIXTAPE_POST_TYPE', 'mapc_mixtape' );

/** Admin menu slug for the top-level page. */
define( 'MAPC_MENU_SLUG', 'mapc-dashboard' );

/**
 * Simple PSR-4-ish autoloader for the plugin's own classes.
 *
 * Class names map to files under includes/ using WordPress file naming
 * conventions, e.g. MAPC_Track => includes/class-mapc-track.php.
 *
 * @param string $class Class name.
 * @return void
 */
function mapc_autoload( $class ) {
	if ( 0 !== strpos( $class, 'MAPC_' ) ) {
		return;
	}

	$slug = strtolower( str_replace( '_', '-', $class ) );

	$paths = array(
		MAPC_PATH . 'includes/class-' . $slug . '.php',
		MAPC_PATH . 'includes/admin/class-' . $slug . '.php',
		MAPC_PATH . 'includes/providers/class-' . $slug . '.php',
	);

	foreach ( $paths as $path ) {
		if ( is_readable( $path ) ) {
			require_once $path;
			return;
		}
	}
}
spl_autoload_register( 'mapc_autoload' );

require_once MAPC_PATH . 'includes/class-mapc-plugin.php';

/**
 * Boot the plugin once all plugins are loaded so other code can hook in.
 *
 * @return void
 */
function mapc_boot() {
	MAPC_Plugin::instance();
}
add_action( 'plugins_loaded', 'mapc_boot' );

/**
 * Activation routine.
 *
 * Registers post types first so rewrite rules are generated, then flushes.
 *
 * @return void
 */
function mapc_activate() {
	MAPC_Post_Types::register();
	MAPC_DB::install();
	flush_rewrite_rules();
}
register_activation_hook( __FILE__, 'mapc_activate' );

/**
 * Deactivation routine.
 *
 * @return void
 */
function mapc_deactivate() {
	flush_rewrite_rules();
}
register_deactivation_hook( __FILE__, 'mapc_deactivate' );

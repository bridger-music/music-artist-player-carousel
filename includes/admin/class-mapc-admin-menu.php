<?php
/**
 * Admin menu registration.
 *
 * Menu layout:
 *   Music Player
 *     ├─ Dashboard        (playlist cards, collapsed)
 *     ├─ Add Playlist     (create / edit a playlist)
 *     ├─ Tracks           (manage tracks)
 *     └─ Add Track        (create / edit a track)
 *
 * @package MusicArtistPlayerCarousel
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Menu registration.
 */
class MAPC_Admin_Menu {

	/**
	 * Singleton instance.
	 *
	 * @var MAPC_Admin_Menu|null
	 */
	private static $instance = null;

	/**
	 * Get the singleton instance.
	 *
	 * @return MAPC_Admin_Menu
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Constructor.
	 */
	private function __construct() {
		add_action( 'admin_menu', array( $this, 'register' ) );
	}

	/**
	 * Register the menu and submenus.
	 *
	 * @return void
	 */
	public function register() {
		$cap = MAPC_Admin::capability();

		add_menu_page(
			__( 'Music Artist Player', 'music-artist-player-carousel' ),
			__( 'Music Player', 'music-artist-player-carousel' ),
			$cap,
			MAPC_MENU_SLUG,
			array( 'MAPC_Admin_Playlists', 'render_dashboard' ),
			'dashicons-format-audio',
			30
		);

		// First submenu item — same slug as the top level page.
		add_submenu_page(
			MAPC_MENU_SLUG,
			__( 'Dashboard', 'music-artist-player-carousel' ),
			__( 'Dashboard', 'music-artist-player-carousel' ),
			$cap,
			MAPC_MENU_SLUG,
			array( 'MAPC_Admin_Playlists', 'render_dashboard' )
		);

		add_submenu_page(
			MAPC_MENU_SLUG,
			__( 'Add Playlist', 'music-artist-player-carousel' ),
			__( 'Add Playlist', 'music-artist-player-carousel' ),
			$cap,
			'mapc-playlist-edit',
			array( 'MAPC_Admin_Playlists', 'render_edit' )
		);

		add_submenu_page(
			MAPC_MENU_SLUG,
			__( 'Visualiser', 'music-artist-player-carousel' ),
			__( 'Visualiser', 'music-artist-player-carousel' ),
			$cap,
			'mapc-visualiser',
			array( 'MAPC_Admin_Visualiser', 'render' )
		);

		add_submenu_page(
			MAPC_MENU_SLUG,
			__( 'Tracks', 'music-artist-player-carousel' ),
			__( 'Tracks', 'music-artist-player-carousel' ),
			$cap,
			'mapc-tracks',
			array( 'MAPC_Admin_Tracks', 'render_list' )
		);

		// Add Track page (hidden from the menu — reachable via the Tracks screen).
		add_submenu_page(
			MAPC_MENU_SLUG,
			__( 'Add Track', 'music-artist-player-carousel' ),
			__( 'Add Track', 'music-artist-player-carousel' ),
			$cap,
			'mapc-track-edit',
			array( 'MAPC_Admin_Tracks', 'render_edit' )
		);

		add_submenu_page(
			MAPC_MENU_SLUG,
			__( 'Mixtapes', 'music-artist-player-carousel' ),
			__( 'Mixtapes', 'music-artist-player-carousel' ),
			$cap,
			'mapc-mixtapes',
			array( 'MAPC_Admin_Mixtapes', 'render_list' )
		);

		add_submenu_page(
			MAPC_MENU_SLUG,
			__( 'Add Mixtape', 'music-artist-player-carousel' ),
			__( 'Add Mixtape', 'music-artist-player-carousel' ),
			$cap,
			'mapc-mixtape-edit',
			array( 'MAPC_Admin_Mixtapes', 'render_edit' )
		);

		add_submenu_page(
			MAPC_MENU_SLUG,
			__( 'Artists', 'music-artist-player-carousel' ),
			__( 'Artists', 'music-artist-player-carousel' ),
			$cap,
			'mapc-artists',
			array( 'MAPC_Admin_Artists', 'render_list' )
		);

		// Add Artist page (hidden — reachable from the Artists screen).
		add_submenu_page(
			MAPC_MENU_SLUG,
			__( 'Add Artist', 'music-artist-player-carousel' ),
			__( 'Add Artist', 'music-artist-player-carousel' ),
			$cap,
			'mapc-artist-edit',
			array( 'MAPC_Admin_Artists', 'render_edit' )
		);

		add_submenu_page(
			MAPC_MENU_SLUG,
			__( 'Shop', 'music-artist-player-carousel' ),
			__( 'Shop', 'music-artist-player-carousel' ),
			$cap,
			'mapc-shop',
			array( 'MAPC_Admin_Shop', 'render' )
		);

		add_submenu_page(
			MAPC_MENU_SLUG,
			__( 'Twitch', 'music-artist-player-carousel' ),
			__( 'Twitch', 'music-artist-player-carousel' ),
			$cap,
			'mapc-twitch',
			array( 'MAPC_Admin_Twitch', 'render' )
		);

		add_submenu_page(
			MAPC_MENU_SLUG,
			__( 'Settings', 'music-artist-player-carousel' ),
			__( 'Settings', 'music-artist-player-carousel' ),
			$cap,
			'mapc-settings',
			array( 'MAPC_Admin_Settings', 'render' )
		);

		// Hidden pages (still reachable by URL). We hide them with CSS rather
		// than remove_submenu_page(), which also blocks access to the page.
		add_action( 'admin_head', array( __CLASS__, 'hide_add_submenus' ) );
	}

	/**
	 * Hide the "Add …" editor submenus while keeping the pages reachable.
	 *
	 * @return void
	 */
	public static function hide_add_submenus() {
		$slugs = array( 'mapc-track-edit', 'mapc-mixtape-edit', 'mapc-artist-edit' );

		echo '<style id="mapc-hide-submenus">';
		foreach ( $slugs as $slug ) {
			echo '#toplevel_page_' . esc_attr( MAPC_MENU_SLUG ) . ' .wp-submenu a[href*="page=' . esc_attr( $slug ) . '"]{display:none;}';
		}
		echo '</style>';
	}
}

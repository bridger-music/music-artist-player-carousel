<?php
/**
 * Admin bootstrap: assets, notices and screen wiring.
 *
 * @package MusicArtistPlayerCarousel
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Admin controller.
 */
class MAPC_Admin {

	/**
	 * Singleton instance.
	 *
	 * @var MAPC_Admin|null
	 */
	private static $instance = null;

	/**
	 * Get the singleton instance.
	 *
	 * @return MAPC_Admin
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
		MAPC_Admin_Menu::instance();
		MAPC_Admin_Playlists::instance();
		MAPC_Admin_Tracks::instance();
		MAPC_Admin_Mixtapes::instance();
		MAPC_Admin_Artists::instance();
		MAPC_Admin_Visualiser::instance();
		MAPC_Admin_Shop::instance();
		MAPC_Admin_Twitch::instance();
		MAPC_Admin_Share::instance();
		MAPC_Admin_Buttons::instance();
		MAPC_Admin_Settings::instance();
		MAPC_Admin_Export::instance();

		add_action( 'admin_enqueue_scripts', array( $this, 'assets' ) );
		add_action( 'admin_notices', array( $this, 'notices' ) );
	}

	/**
	 * Capability required to manage the plugin.
	 *
	 * @return string
	 */
	public static function capability() {
		return apply_filters( 'mapc_admin_capability', 'manage_options' );
	}

	/**
	 * Enqueue admin assets on the plugin's screens only.
	 *
	 * @param string $hook Current admin page hook.
	 * @return void
	 */
	public function assets( $hook ) {
		if ( false === strpos( (string) $hook, 'mapc' ) ) {
			return;
		}

		wp_enqueue_media();

		// The Visualiser renders the real frontend player, so load its assets.
		if ( false !== strpos( (string) $hook, 'mapc-visualiser' ) ) {
			MAPC_Assets::enqueue_preview();
		}

		wp_enqueue_style(
			'mapc-admin',
			MAPC_URL . 'assets/css/admin.css',
			array(),
			MAPC_Assets::asset_version( 'assets/css/admin.css' )
		);

		wp_enqueue_script(
			'mapc-admin',
			MAPC_URL . 'assets/js/admin.js',
			array(),
			MAPC_Assets::asset_version( 'assets/js/admin.js' ),
			true
		);

		wp_localize_script(
			'mapc-admin',
			'MAPC_ADMIN',
			array(
				'selectCover'  => __( 'Select cover artwork', 'music-artist-player-carousel' ),
				'useCover'     => __( 'Use this image', 'music-artist-player-carousel' ),
				'selectAudio'  => __( 'Select audio file', 'music-artist-player-carousel' ),
				'useAudio'     => __( 'Use this file', 'music-artist-player-carousel' ),
				'confirmDelete' => __( 'Delete this permanently? This cannot be undone.', 'music-artist-player-carousel' ),
				'noTracks'     => __( 'No tracks in this playlist yet.', 'music-artist-player-carousel' ),
				'add'          => __( 'Add', 'music-artist-player-carousel' ),
				'remove'       => __( 'Remove', 'music-artist-player-carousel' ),
				'copied'       => __( 'Copied!', 'music-artist-player-carousel' ),
				'copy'         => __( 'Copy', 'music-artist-player-carousel' ),
				'detected'     => __( 'Length detected automatically.', 'music-artist-player-carousel' ),
				'ajaxUrl'      => admin_url( 'admin-ajax.php' ),
				'createArtistNonce' => wp_create_nonce( 'mapc_create_artist' ),
				'newArtistPrompt'   => __( 'New artist name:', 'music-artist-player-carousel' ),
				'percentTotal'      => __( 'Total', 'music-artist-player-carousel' ),
				'cueingUnavailable' => __( 'Cueing not available for %s — cues are listed as a tracklist with their buy links, but they won’t highlight or jump during playback.', 'music-artist-player-carousel' ),
				'detecting'    => __( 'Detecting…', 'music-artist-player-carousel' ),
				'detectFailed' => __( 'Could not detect the length — set it manually.', 'music-artist-player-carousel' ),
				'fadeIn'       => (float) MAPC_Settings::get()['fade_in'],
				'fadeOut'      => (float) MAPC_Settings::get()['fade_out'],
			)
		);
	}

	/**
	 * Render admin notices triggered by redirect query args.
	 *
	 * @return void
	 */
	public function notices() {
		$screen = get_current_screen();
		if ( ! $screen || false === strpos( (string) $screen->id, 'mapc' ) ) {
			return;
		}

		$notice = isset( $_GET['mapc_notice'] ) ? sanitize_key( wp_unslash( $_GET['mapc_notice'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( '' === $notice ) {
			return;
		}

		$messages = array(
			'created' => array( 'success', __( 'Created successfully.', 'music-artist-player-carousel' ) ),
			'saved'   => array( 'success', __( 'Changes saved.', 'music-artist-player-carousel' ) ),
			'deleted' => array( 'success', __( 'Deleted.', 'music-artist-player-carousel' ) ),
			'archived' => array( 'success', __( 'Artist archived. Existing credits and sales attribution are untouched.', 'music-artist-player-carousel' ) ),
			'restored' => array( 'success', __( 'Artist restored.', 'music-artist-player-carousel' ) ),
			'error'   => array( 'error', __( 'Something went wrong. Please try again.', 'music-artist-player-carousel' ) ),
		);

		if ( ! isset( $messages[ $notice ] ) ) {
			return;
		}

		$message = isset( $_GET['mapc_message'] ) ? sanitize_text_field( rawurldecode( wp_unslash( $_GET['mapc_message'] ) ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		printf(
			'<div class="notice notice-%1$s is-dismissible"><p>%2$s</p></div>',
			esc_attr( $messages[ $notice ][0] ),
			esc_html( '' !== $message ? $message : $messages[ $notice ][1] )
		);
	}

	/**
	 * Build an admin URL for one of the plugin screens.
	 *
	 * @param string $page Page slug.
	 * @param array  $args Extra query args.
	 * @return string
	 */
	public static function url( $page, $args = array() ) {
		return add_query_arg(
			array_merge( array( 'page' => $page ), $args ),
			admin_url( 'admin.php' )
		);
	}

	/**
	 * Redirect helper that appends a notice.
	 *
	 * @param string $page    Page slug.
	 * @param array  $args    Query args.
	 * @param string $notice  Notice key.
	 * @param string $message Optional custom message.
	 * @return void
	 */
	public static function redirect( $page, $args = array(), $notice = '', $message = '' ) {
		if ( '' !== $notice ) {
			$args['mapc_notice'] = $notice;
		}
		if ( '' !== $message ) {
			$args['mapc_message'] = rawurlencode( $message );
		}

		wp_safe_redirect( self::url( $page, $args ) );
		exit;
	}
}

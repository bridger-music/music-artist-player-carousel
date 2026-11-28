<?php
/**
 * Admin: playlist dashboard and editor.
 *
 * @package MusicArtistPlayerCarousel
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Playlist admin screens + handlers.
 */
class MAPC_Admin_Playlists {

	/**
	 * Singleton instance.
	 *
	 * @var MAPC_Admin_Playlists|null
	 */
	private static $instance = null;

	/**
	 * Get the singleton instance.
	 *
	 * @return MAPC_Admin_Playlists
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
		add_action( 'admin_post_mapc_save_playlist', array( $this, 'handle_save' ) );
		add_action( 'admin_post_mapc_delete_playlist', array( $this, 'handle_delete' ) );
	}

	/**
	 * Dashboard: cards of every playlist, all collapsed by default.
	 *
	 * @return void
	 */
	public static function render_dashboard() {
		if ( ! current_user_can( MAPC_Admin::capability() ) ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', 'music-artist-player-carousel' ) );
		}

		$playlists = MAPC_Playlist::get_all();
		$tracks    = MAPC_Track::get_all();
		$mixtapes  = MAPC_Mixtape::get_all();

		include MAPC_PATH . 'includes/admin/views/dashboard.php';
	}

	/**
	 * Add / edit playlist screen.
	 *
	 * @return void
	 */
	public static function render_edit() {
		if ( ! current_user_can( MAPC_Admin::capability() ) ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', 'music-artist-player-carousel' ) );
		}

		$playlist_id = isset( $_GET['playlist'] ) ? absint( $_GET['playlist'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$playlist    = $playlist_id > 0 ? MAPC_Playlist::get( $playlist_id ) : null;

		if ( $playlist_id > 0 && ! $playlist ) {
			wp_die( esc_html__( 'Playlist not found.', 'music-artist-player-carousel' ) );
		}

		if ( ! $playlist ) {
			$playlist = array(
				'id'            => 0,
				'title'         => '',
				'description'   => '',
				'show_title'    => 'no',
				'in_collection' => 'no',
				'continuous'    => 'yes',
				'cover_id'      => 0,
				'track_ids'     => array(),
			);
		}

		$all_tracks = MAPC_Track::get_all();

		include MAPC_PATH . 'includes/admin/views/playlist-edit.php';
	}

	/**
	 * Handle playlist save.
	 *
	 * @return void
	 */
	public function handle_save() {
		if ( ! current_user_can( MAPC_Admin::capability() ) ) {
			wp_die( esc_html__( 'You do not have permission to do that.', 'music-artist-player-carousel' ) );
		}

		check_admin_referer( 'mapc_save_playlist' );

		$id   = isset( $_POST['playlist_id'] ) ? absint( $_POST['playlist_id'] ) : 0;
		$data = array(
			'title'         => isset( $_POST['title'] ) ? $_POST['title'] : '',
			'description'   => isset( $_POST['description'] ) ? $_POST['description'] : '',
			'show_title'    => isset( $_POST['show_title'] ) ? $_POST['show_title'] : 'no',
			'in_collection' => isset( $_POST['in_collection'] ) ? $_POST['in_collection'] : 'no',
			'continuous'    => isset( $_POST['continuous'] ) ? $_POST['continuous'] : 'no',
			'cover_id'      => isset( $_POST['cover_id'] ) ? absint( $_POST['cover_id'] ) : 0,
			'tracks'        => isset( $_POST['tracks'] ) ? (array) wp_unslash( $_POST['tracks'] ) : array(),
		);

		$result = MAPC_Playlist::save( $id, $data );

		if ( is_wp_error( $result ) ) {
			MAPC_Admin::redirect(
				'mapc-playlist-edit',
				$id > 0 ? array( 'playlist' => $id ) : array(),
				'error',
				$result->get_error_message()
			);
		}

		MAPC_Admin::redirect(
			'mapc-playlist-edit',
			array( 'playlist' => (int) $result ),
			$id > 0 ? 'saved' : 'created'
		);
	}

	/**
	 * Handle playlist delete.
	 *
	 * @return void
	 */
	public function handle_delete() {
		if ( ! current_user_can( MAPC_Admin::capability() ) ) {
			wp_die( esc_html__( 'You do not have permission to do that.', 'music-artist-player-carousel' ) );
		}

		$id = isset( $_GET['playlist'] ) ? absint( $_GET['playlist'] ) : 0;
		check_admin_referer( 'mapc_delete_playlist_' . $id );

		MAPC_Playlist::delete( $id );

		MAPC_Admin::redirect( MAPC_MENU_SLUG, array(), 'deleted' );
	}
}

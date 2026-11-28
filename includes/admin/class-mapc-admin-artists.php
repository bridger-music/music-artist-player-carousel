<?php
/**
 * Admin: Artists / people catalogue.
 *
 * @package MusicArtistPlayerCarousel
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Artists admin screens + handlers.
 */
class MAPC_Admin_Artists {

	/**
	 * Singleton instance.
	 *
	 * @var MAPC_Admin_Artists|null
	 */
	private static $instance = null;

	/**
	 * Get the singleton instance.
	 *
	 * @return MAPC_Admin_Artists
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
		add_action( 'admin_post_mapc_save_artist', array( $this, 'handle_save' ) );
		add_action( 'admin_post_mapc_delete_artist', array( $this, 'handle_delete' ) );
		add_action( 'admin_post_mapc_archive_artist', array( $this, 'handle_archive' ) );
		add_action( 'admin_post_mapc_restore_artist', array( $this, 'handle_restore' ) );
		add_action( 'wp_ajax_mapc_create_artist', array( $this, 'ajax_create' ) );
	}

	/**
	 * AJAX: create an artist and return it.
	 *
	 * @return void
	 */
	public function ajax_create() {
		check_ajax_referer( 'mapc_create_artist', 'nonce' );

		if ( ! current_user_can( MAPC_Admin::capability() ) ) {
			wp_send_json_error( array( 'message' => __( 'Permission denied.', 'music-artist-player-carousel' ) ) );
		}

		$name   = isset( $_POST['name'] ) ? sanitize_text_field( wp_unslash( $_POST['name'] ) ) : '';
		$result = MAPC_Artist::create( $name );

		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => $result->get_error_message() ) );
		}

		$artist = MAPC_Artist::get( (int) $result );

		wp_send_json_success(
			array(
				'id'   => $artist['id'],
				'name' => $artist['name'],
			)
		);
	}

	/**
	 * Artist list screen.
	 *
	 * @return void
	 */
	public static function render_list() {
		if ( ! current_user_can( MAPC_Admin::capability() ) ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', 'music-artist-player-carousel' ) );
		}

		$status = isset( $_GET['status'] ) ? sanitize_key( wp_unslash( $_GET['status'] ) ) : 'active'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( ! in_array( $status, array( 'active', 'archived', 'all' ), true ) ) {
			$status = 'active';
		}

		$artists = MAPC_Artist::get_all( array( 'status' => 'all' === $status ? '' : $status ) );

		$counts = array();
		foreach ( $artists as $artist ) {
			$counts[ $artist['id'] ] = MAPC_Credit::counts_for_artist( $artist['id'] );
		}

		$mapc_status = $status;

		include MAPC_PATH . 'includes/admin/views/artists-list.php';
	}

	/**
	 * Add / edit artist screen.
	 *
	 * @return void
	 */
	public static function render_edit() {
		if ( ! current_user_can( MAPC_Admin::capability() ) ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', 'music-artist-player-carousel' ) );
		}

		$artist_id = isset( $_GET['artist'] ) ? absint( $_GET['artist'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$artist    = $artist_id > 0 ? MAPC_Artist::get( $artist_id ) : null;

		if ( $artist_id > 0 && ! $artist ) {
			wp_die( esc_html__( 'Artist not found.', 'music-artist-player-carousel' ) );
		}

		if ( ! $artist ) {
			$artist = array(
				'id'           => 0,
				'name'         => '',
				'display_name' => '',
				'notes'        => '',
			);
		}

		$release_tracks  = $artist_id > 0 ? MAPC_Credit::track_ids_for_artist( $artist_id, MAPC_Credit::ROLE_RELEASE ) : array();
		$composer_tracks = $artist_id > 0 ? MAPC_Credit::track_ids_for_artist( $artist_id, MAPC_Credit::ROLE_COMPOSER ) : array();

		include MAPC_PATH . 'includes/admin/views/artist-edit.php';
	}

	/**
	 * Save artist.
	 *
	 * @return void
	 */
	public function handle_save() {
		if ( ! current_user_can( MAPC_Admin::capability() ) ) {
			wp_die( esc_html__( 'You do not have permission to do that.', 'music-artist-player-carousel' ) );
		}

		check_admin_referer( 'mapc_save_artist' );

		$id     = isset( $_POST['artist_id'] ) ? absint( $_POST['artist_id'] ) : 0;
		$result = $id > 0 ? MAPC_Artist::update( $id, $_POST ) : MAPC_Artist::create( isset( $_POST['name'] ) ? $_POST['name'] : '', isset( $_POST['display_name'] ) ? $_POST['display_name'] : '', isset( $_POST['notes'] ) ? $_POST['notes'] : '' );

		if ( is_wp_error( $result ) ) {
			MAPC_Admin::redirect(
				'mapc-artist-edit',
				$id > 0 ? array( 'artist' => $id ) : array(),
				'error',
				$result->get_error_message()
			);
		}

		$saved_id = $id > 0 ? $id : (int) $result;

		MAPC_Admin::redirect( 'mapc-artist-edit', array( 'artist' => $saved_id ), $id > 0 ? 'saved' : 'created' );
	}

	/**
	 * Delete artist.
	 *
	 * @return void
	 */
	public function handle_delete() {
		if ( ! current_user_can( MAPC_Admin::capability() ) ) {
			wp_die( esc_html__( 'You do not have permission to do that.', 'music-artist-player-carousel' ) );
		}

		$id = isset( $_GET['artist'] ) ? absint( $_GET['artist'] ) : 0;
		check_admin_referer( 'mapc_delete_artist_' . $id );

		$result = MAPC_Artist::delete( $id );

		if ( is_wp_error( $result ) ) {
			MAPC_Admin::redirect( 'mapc-artists', array(), 'error', $result->get_error_message() );
		}

		MAPC_Admin::redirect( 'mapc-artists', array(), 'deleted' );
	}

	/**
	 * Archive artist.
	 *
	 * @return void
	 */
	public function handle_archive() {
		if ( ! current_user_can( MAPC_Admin::capability() ) ) {
			wp_die( esc_html__( 'You do not have permission to do that.', 'music-artist-player-carousel' ) );
		}

		$id = isset( $_GET['artist'] ) ? absint( $_GET['artist'] ) : 0;
		check_admin_referer( 'mapc_archive_artist_' . $id );

		$result = MAPC_Artist::archive( $id );

		if ( is_wp_error( $result ) ) {
			MAPC_Admin::redirect( 'mapc-artists', array(), 'error', $result->get_error_message() );
		}

		MAPC_Admin::redirect( 'mapc-artists', array( 'status' => 'archived' ), 'archived' );
	}

	/**
	 * Restore artist.
	 *
	 * @return void
	 */
	public function handle_restore() {
		if ( ! current_user_can( MAPC_Admin::capability() ) ) {
			wp_die( esc_html__( 'You do not have permission to do that.', 'music-artist-player-carousel' ) );
		}

		$id = isset( $_GET['artist'] ) ? absint( $_GET['artist'] ) : 0;
		check_admin_referer( 'mapc_restore_artist_' . $id );

		$result = MAPC_Artist::restore( $id );

		if ( is_wp_error( $result ) ) {
			MAPC_Admin::redirect( 'mapc-artists', array(), 'error', $result->get_error_message() );
		}

		MAPC_Admin::redirect( 'mapc-artists', array( 'status' => 'active' ), 'restored' );
	}
}

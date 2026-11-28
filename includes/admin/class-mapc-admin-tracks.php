<?php
/**
 * Admin: track list and editor.
 *
 * @package MusicArtistPlayerCarousel
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Track admin screens + handlers.
 */
class MAPC_Admin_Tracks {

	/**
	 * Singleton instance.
	 *
	 * @var MAPC_Admin_Tracks|null
	 */
	private static $instance = null;

	/**
	 * Get the singleton instance.
	 *
	 * @return MAPC_Admin_Tracks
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
		add_action( 'admin_post_mapc_save_track', array( $this, 'handle_save' ) );
		add_action( 'admin_post_mapc_delete_track', array( $this, 'handle_delete' ) );
	}

	/**
	 * Track list screen.
	 *
	 * @return void
	 */
	public static function render_list() {
		if ( ! current_user_can( MAPC_Admin::capability() ) ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', 'music-artist-player-carousel' ) );
		}

		$tracks = MAPC_Track::get_all();

		include MAPC_PATH . 'includes/admin/views/tracks-list.php';
	}

	/**
	 * Add / edit track screen.
	 *
	 * @return void
	 */
	public static function render_edit() {
		if ( ! current_user_can( MAPC_Admin::capability() ) ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', 'music-artist-player-carousel' ) );
		}

		$track_id = isset( $_GET['track'] ) ? absint( $_GET['track'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$track    = $track_id > 0 ? MAPC_Track::get( $track_id ) : null;

		if ( $track_id > 0 && ! $track ) {
			wp_die( esc_html__( 'Track not found.', 'music-artist-player-carousel' ) );
		}

		if ( ! $track ) {
			$track = array(
				'id'          => 0,
				'title'       => '',
				'artist'      => '',
				'cover_id'    => 0,
				'source_type' => MAPC_Plugin::instance()->providers()->default_id(),
				'local_url'   => '',
				'local_id'    => 0,
				'soundcloud'  => '',
				'audius'      => '',
				'release'     => '',
				'description' => '',
				'clip_start'  => 0,
				'clip_end'    => 0,
				'sell'        => 'no',
				'price'       => '',
				'product_id'  => 0,
				'links'       => array(),
			);
		}

		$providers = array_filter(
			MAPC_Plugin::instance()->providers()->all(),
			static function ( $provider ) {
				return $provider->supports_tracks();
			}
		);

		include MAPC_PATH . 'includes/admin/views/track-edit.php';
	}

	/**
	 * Handle track save.
	 *
	 * @return void
	 */
	public function handle_save() {
		if ( ! current_user_can( MAPC_Admin::capability() ) ) {
			wp_die( esc_html__( 'You do not have permission to do that.', 'music-artist-player-carousel' ) );
		}

		check_admin_referer( 'mapc_save_track' );

		$id   = isset( $_POST['track_id'] ) ? absint( $_POST['track_id'] ) : 0;
		$data = array(
			'title'          => isset( $_POST['title'] ) ? $_POST['title'] : '',
			'artist'         => isset( $_POST['artist'] ) ? $_POST['artist'] : '',
			'cover_id'       => isset( $_POST['cover_id'] ) ? $_POST['cover_id'] : 0,
			'source_type'    => isset( $_POST['source_type'] ) ? $_POST['source_type'] : '',
			'local_url'      => isset( $_POST['local_url'] ) ? $_POST['local_url'] : '',
			'local_id'       => isset( $_POST['local_id'] ) ? $_POST['local_id'] : 0,
			'soundcloud_url' => isset( $_POST['soundcloud_url'] ) ? $_POST['soundcloud_url'] : '',
			'audius_url'     => isset( $_POST['audius_url'] ) ? $_POST['audius_url'] : '',
			'youtube_url'    => isset( $_POST['youtube_url'] ) ? $_POST['youtube_url'] : '',
			'youtube_show_video' => isset( $_POST['youtube_show_video'] ) ? $_POST['youtube_show_video'] : '',
			'external_url'   => isset( $_POST['external_url'] ) ? $_POST['external_url'] : '',
			'external_label' => isset( $_POST['external_label'] ) ? $_POST['external_label'] : '',
			'release'        => isset( $_POST['release'] ) ? $_POST['release'] : '',
			'description'    => isset( $_POST['description'] ) ? $_POST['description'] : '',
			'clip_start'     => isset( $_POST['clip_start'] ) ? $_POST['clip_start'] : '',
			'clip_end'       => isset( $_POST['clip_end'] ) ? $_POST['clip_end'] : '',
			'sell'           => isset( $_POST['sell'] ) ? $_POST['sell'] : 'no',
			'price'          => isset( $_POST['price'] ) ? $_POST['price'] : '',
			'links'          => isset( $_POST['links'] ) ? (array) $_POST['links'] : array(),
			'external_show_link' => isset( $_POST['external_show_link'] ) ? $_POST['external_show_link'] : 'no',
		);

		$result = MAPC_Track::save( $id, $data );

		if ( is_wp_error( $result ) ) {
			MAPC_Admin::redirect(
				'mapc-track-edit',
				$id > 0 ? array( 'track' => $id ) : array(),
				'error',
				$result->get_error_message()
			);
		}

		$saved_id = (int) $result;

		// Credits & splits (release artists / composers).
		if ( isset( $_POST['release_artists'] ) ) {
			MAPC_Credit::set_for_track( $saved_id, MAPC_Credit::ROLE_RELEASE, (array) wp_unslash( $_POST['release_artists'] ) );
		}
		if ( isset( $_POST['composers'] ) ) {
			MAPC_Credit::set_for_track( $saved_id, MAPC_Credit::ROLE_COMPOSER, (array) wp_unslash( $_POST['composers'] ) );
		}

		// Playlist membership (only when the picker was rendered).
		if ( isset( $_POST['playlists'] ) ) {
			MAPC_Playlist::set_membership( $saved_id, array_map( 'absint', (array) wp_unslash( $_POST['playlists'] ) ) );
		}

		// Protected local audio: removal first, then a fresh upload.
		$storage_error = '';
		if ( isset( $_POST['mapc_private_remove'] ) && 'yes' === $_POST['mapc_private_remove'] ) {
			$existing = (string) get_post_meta( $saved_id, MAPC_Track::meta_key( MAPC_Storage::META_FILE ), true );
			if ( '' !== $existing ) {
				MAPC_Storage::delete( $existing );
			}
			delete_post_meta( $saved_id, MAPC_Track::meta_key( MAPC_Storage::META_FILE ) );
		}

		if ( ! empty( $_FILES['mapc_audio_file'] ) && ! empty( $_FILES['mapc_audio_file']['name'] ) ) {
			$stored = MAPC_Storage::store_upload( $_FILES['mapc_audio_file'] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- validated inside.
			if ( is_wp_error( $stored ) ) {
				$storage_error = $stored->get_error_message();
			} else {
				$old = (string) get_post_meta( $saved_id, MAPC_Track::meta_key( MAPC_Storage::META_FILE ), true );
				if ( '' !== $old && $old !== $stored ) {
					MAPC_Storage::delete( $old );
				}
				update_post_meta( $saved_id, MAPC_Track::meta_key( MAPC_Storage::META_FILE ), $stored );
			}
		}

		// Keep the WooCommerce product in sync when the track is sellable.
		$product_error = '';
		if ( isset( $data['sell'] ) && 'yes' === $data['sell'] && MAPC_Woo::is_active() ) {
			$product = MAPC_Woo::ensure_product( $saved_id );
			if ( is_wp_error( $product ) ) {
				$product_error = $product->get_error_message();
			}
		}

		if ( '' !== $storage_error || '' !== $product_error ) {
			MAPC_Admin::redirect(
				'mapc-track-edit',
				array( 'track' => $saved_id ),
				'error',
				trim( sprintf(
					/* translators: 1: storage error, 2: product error. */
					__( 'Track saved. %1$s %2$s', 'music-artist-player-carousel' ),
					$storage_error,
					$product_error
				) )
			);
		}

		MAPC_Admin::redirect(
			'mapc-track-edit',
			array( 'track' => $saved_id ),
			$id > 0 ? 'saved' : 'created'
		);
	}

	/**
	 * Handle track delete.
	 *
	 * @return void
	 */
	public function handle_delete() {
		if ( ! current_user_can( MAPC_Admin::capability() ) ) {
			wp_die( esc_html__( 'You do not have permission to do that.', 'music-artist-player-carousel' ) );
		}

		$id = isset( $_GET['track'] ) ? absint( $_GET['track'] ) : 0;
		check_admin_referer( 'mapc_delete_track_' . $id );

		MAPC_Track::delete( $id );

		MAPC_Admin::redirect( 'mapc-tracks', array(), 'deleted' );
	}
}

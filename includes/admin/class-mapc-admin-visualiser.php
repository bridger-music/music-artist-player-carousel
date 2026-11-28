<?php
/**
 * Admin: Visualiser.
 *
 * A live preview of a playlist exactly as the shortcode renders it on the
 * frontend, with desktop/phone toggles and the embed shortcode ready to copy.
 *
 * @package MusicArtistPlayerCarousel
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Visualiser screen.
 */
class MAPC_Admin_Visualiser {

	/**
	 * Singleton instance.
	 *
	 * @var MAPC_Admin_Visualiser|null
	 */
	private static $instance = null;

	/**
	 * Get the singleton instance.
	 *
	 * @return MAPC_Admin_Visualiser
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
	private function __construct() {}

	/**
	 * Render the Visualiser screen.
	 *
	 * @return void
	 */
	public static function render() {
		if ( ! current_user_can( MAPC_Admin::capability() ) ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', 'music-artist-player-carousel' ) );
		}

		$playlists = MAPC_Playlist::get_all();
		$mixtapes  = MAPC_Mixtape::get_all();

		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- read-only preview options.
		$submitted   = isset( $_GET['mapc_visualised'] );
		$type        = isset( $_GET['type'] ) ? sanitize_key( wp_unslash( $_GET['type'] ) ) : 'playlist';
		$playlist_id = isset( $_GET['playlist'] ) ? absint( $_GET['playlist'] ) : 0;
		$mixtape_id  = isset( $_GET['mixtape'] ) ? absint( $_GET['mixtape'] ) : 0;
		$autoplay    = ( $submitted && isset( $_GET['autoplay'] ) && 'yes' === $_GET['autoplay'] ) ? 'yes' : 'no';
		$links       = ( ! $submitted || ( isset( $_GET['links'] ) && 'yes' === $_GET['links'] ) ) ? 'yes' : 'no';
		$description = ( ! $submitted || ( isset( $_GET['description'] ) && 'yes' === $_GET['description'] ) ) ? 'yes' : 'no';
		$heading     = isset( $_GET['heading'] ) ? sanitize_text_field( wp_unslash( $_GET['heading'] ) ) : '';
		// phpcs:enable WordPress.Security.NonceVerification.Recommended

		if ( ! in_array( $type, array( 'playlist', 'mixtape' ), true ) ) {
			$type = 'playlist';
		}

		if ( 0 === $playlist_id && ! empty( $playlists ) ) {
			$playlist_id = (int) $playlists[0]['id'];
		}
		if ( 0 === $mixtape_id && ! empty( $mixtapes ) ) {
			$mixtape_id = (int) $mixtapes[0]['id'];
		}

		$preview   = '';
		$shortcode = '';

		if ( 'mixtape' === $type ) {
			if ( $mixtape_id > 0 ) {
				MAPC_Assets::enqueue_preview();
				$preview = MAPC_Shortcode::render_mixtape( array( 'id' => $mixtape_id ) );
			}

			$shortcode = 0 === $mixtape_id
				? '[music_artist_mixtape]'
				: '[music_artist_mixtape id="' . $mixtape_id . '"]';
		} else {
			$atts = array(
				'playlist'    => $playlist_id,
				'autoplay'    => $autoplay,
				'links'       => $links,
				'description' => $description,
			);
			if ( '' !== $heading ) {
				$atts['title'] = $heading;
			}

			if ( $playlist_id > 0 ) {
				MAPC_Assets::enqueue_preview();
				$preview = MAPC_Shortcode::render( $atts );
			}

			// Build the shortcode from the non-default options so what you copy
			// matches what you just previewed.
			$parts = array();

			if ( $playlist_id > 0 ) {
				$parts[] = 'playlist="' . $playlist_id . '"';
			}
			if ( '' !== $heading ) {
				$parts[] = 'title="' . str_replace( '"', '', $heading ) . '"';
			}
			if ( 'yes' === $autoplay ) {
				$parts[] = 'autoplay="yes"';
			}
			if ( 'no' === $links ) {
				$parts[] = 'links="no"';
			}
			if ( 'no' === $description ) {
				$parts[] = 'description="no"';
			}

			$shortcode = '[music_artist_player' . ( empty( $parts ) ? '' : ' ' . implode( ' ', $parts ) ) . ']';
		}

		include MAPC_PATH . 'includes/admin/views/visualiser.php';
	}
}

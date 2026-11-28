<?php
/**
 * SoundCloud audio provider.
 *
 * We deliberately avoid embedding the SoundCloud SDK globally. Instead we
 * store the canonical track URL and let the frontend build the official
 * widget iframe only when the track is actually selected for playback.
 *
 * @package MusicArtistPlayerCarousel
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * SoundCloud provider.
 */
class MAPC_Provider_SoundCloud extends MAPC_Audio_Provider {

	/**
	 * Provider id.
	 *
	 * @return string
	 */
	public function get_id() {
		return 'soundcloud';
	}

	/**
	 * Label.
	 *
	 * @return string
	 */
	public function get_label() {
		return __( 'SoundCloud', 'music-artist-player-carousel' );
	}

	/**
	 * Description.
	 *
	 * @return string
	 */
	public function get_description() {
		return __( 'Paste a SoundCloud track or set URL. The player iframe is only created when the track plays.', 'music-artist-player-carousel' );
	}

	/**
	 * SoundCloud is a third-party embed.
	 *
	 * @return bool
	 */
	public function is_external() {
		return true;
	}

	/**
	 * Admin fields.
	 *
	 * @return array
	 */
	public function get_admin_fields() {
		return array(
			array(
				'key'   => 'soundcloud_url',
				'label' => __( 'SoundCloud URL', 'music-artist-player-carousel' ),
				'type'  => 'url',
				'help'  => __( 'e.g. https://soundcloud.com/artist/track-name', 'music-artist-player-carousel' ),
			),
		);
	}

	/**
	 * Frontend config.
	 *
	 * @param int $track_id Track id.
	 * @return array|null
	 */
	public function get_frontend_config( $track_id ) {
		$url = $this->get_meta( $track_id, 'soundcloud_url', '' );
		if ( ! is_string( $url ) || '' === trim( $url ) ) {
			return null;
		}

		$url = esc_url_raw( $url );
		if ( ! $this->is_soundcloud_url( $url ) ) {
			return null;
		}

		return array(
			'provider' => 'soundcloud',
			'type'     => 'embed',
			'embed'    => $this->build_widget_url( $url ),
			'source'   => $url,
		);
	}

	/**
	 * Build the SoundCloud widget iframe URL.
	 *
	 * @param string $track_url Canonical track URL.
	 * @return string
	 */
	public function build_widget_url( $track_url ) {
		$args = array(
			'url'          => $track_url,
			'color'        => '#ff5500',
			'auto_play'    => 'true',
			'hide_related' => 'true',
			'show_comments' => 'false',
			'show_user'    => 'true',
			'show_reposts' => 'false',
			'visual'       => 'false',
		);

		return add_query_arg( $args, 'https://w.soundcloud.com/player/' );
	}

	/**
	 * Loose validation that the URL points at SoundCloud.
	 *
	 * @param string $url URL.
	 * @return bool
	 */
	private function is_soundcloud_url( $url ) {
		$host = strtolower( (string) wp_parse_url( $url, PHP_URL_HOST ) );
		return false !== strpos( $host, 'soundcloud.com' );
	}
}

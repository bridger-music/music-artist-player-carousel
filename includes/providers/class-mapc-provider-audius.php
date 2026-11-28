<?php
/**
 * Audius audio provider.
 *
 * Audius exposes a lightweight embeddable player. As with SoundCloud we only
 * build the iframe URL here and let the frontend create it on demand.
 *
 * @package MusicArtistPlayerCarousel
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Audius provider.
 */
class MAPC_Provider_Audius extends MAPC_Audio_Provider {

	/**
	 * Provider id.
	 *
	 * @return string
	 */
	public function get_id() {
		return 'audius';
	}

	/**
	 * Label.
	 *
	 * @return string
	 */
	public function get_label() {
		return __( 'Audius', 'music-artist-player-carousel' );
	}

	/**
	 * Description.
	 *
	 * @return string
	 */
	public function get_description() {
		return __( 'Paste an Audius track URL. The embed iframe is only created when the track plays.', 'music-artist-player-carousel' );
	}

	/**
	 * Audius is a third-party embed.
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
				'key'   => 'audius_url',
				'label' => __( 'Audius URL', 'music-artist-player-carousel' ),
				'type'  => 'url',
				'help'  => __( 'e.g. https://audius.co/artist/track-name', 'music-artist-player-carousel' ),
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
		$url = $this->get_meta( $track_id, 'audius_url', '' );
		if ( ! is_string( $url ) || '' === trim( $url ) ) {
			return null;
		}

		$url = esc_url_raw( $url );
		if ( ! $this->is_audius_url( $url ) ) {
			return null;
		}

		return array(
			'provider' => 'audius',
			'type'     => 'embed',
			'embed'    => $this->build_embed_url( $url ),
			'source'   => $url,
		);
	}

	/**
	 * Convert a canonical Audius URL into its embed URL.
	 *
	 * @param string $track_url Canonical URL.
	 * @return string
	 */
	public function build_embed_url( $track_url ) {
		$parts = wp_parse_url( $track_url );
		if ( empty( $parts['path'] ) ) {
			return $track_url;
		}

		$path = $parts['path'];
		if ( 0 !== strpos( $path, '/embed/' ) ) {
			$path = '/embed' . $path;
		}

		$scheme = isset( $parts['scheme'] ) ? $parts['scheme'] : 'https';
		$host   = isset( $parts['host'] ) ? $parts['host'] : 'audius.co';

		return $scheme . '://' . $host . $path;
	}

	/**
	 * Loose validation that the URL points at Audius.
	 *
	 * @param string $url URL.
	 * @return bool
	 */
	private function is_audius_url( $url ) {
		$host = strtolower( (string) wp_parse_url( $url, PHP_URL_HOST ) );
		return false !== strpos( $host, 'audius.co' );
	}
}

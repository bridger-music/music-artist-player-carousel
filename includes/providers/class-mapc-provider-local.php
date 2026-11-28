<?php
/**
 * Local file audio provider (MP3, WAV, M4A/AAC, OGG).
 *
 * Files are never converted — we hand the URL straight to the browser's
 * native <audio> element and let it decide what it can play.
 *
 * @package MusicArtistPlayerCarousel
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Local audio provider.
 */
class MAPC_Provider_Local extends MAPC_Audio_Provider {

	/**
	 * Supported file extensions mapped to MIME types.
	 *
	 * @var array
	 */
	const MIME_MAP = array(
		'mp3'  => 'audio/mpeg',
		'wav'  => 'audio/wav',
		'm4a'  => 'audio/mp4',
		'aac'  => 'audio/aac',
		'ogg'  => 'audio/ogg',
		'oga'  => 'audio/ogg',
		'opus' => 'audio/ogg',
	);

	/**
	 * Provider id.
	 *
	 * @return string
	 */
	public function get_id() {
		return 'local';
	}

	/**
	 * Label.
	 *
	 * @return string
	 */
	public function get_label() {
		return __( 'Local audio file', 'music-artist-player-carousel' );
	}

	/**
	 * Description.
	 *
	 * @return string
	 */
	public function get_description() {
		return __( 'Upload or link an MP3, WAV, M4A/AAC or OGG file. Played natively by the browser — no conversion.', 'music-artist-player-carousel' );
	}

	/**
	 * Admin fields.
	 *
	 * @return array
	 */
	public function get_admin_fields() {
		return array(
			array(
				'key'   => 'local_url',
				'label' => __( 'Audio file', 'music-artist-player-carousel' ),
				'type'  => 'media',
				'media' => 'audio',
				'help'  => __( 'Choose a file from the media library or paste a direct URL. Files here are publicly accessible. Supported: MP3, WAV, M4A/AAC, OGG.', 'music-artist-player-carousel' ),
			),
			array(
				'key'   => 'local_id',
				'label' => __( 'Attachment ID', 'music-artist-player-carousel' ),
				'type'  => 'hidden',
			),
		);
	}

	/**
	 * Build the frontend config.
	 *
	 * @param int $track_id Track id.
	 * @return array|null
	 */
	public function get_frontend_config( $track_id ) {
		$private = MAPC_Storage::file_for_track( $track_id );
		if ( '' !== $private ) {
			return array(
				'provider' => 'local',
				'type'     => 'audio',
				'src'      => MAPC_Storage::stream_url( $track_id ),
				'mime'     => MAPC_Storage::mime_for( $private ),
				'private'  => true,
			);
		}

		$url = $this->resolve_url( $track_id );

		if ( '' === $url ) {
			return null;
		}

		return array(
			'provider' => 'local',
			'type'     => 'audio',
			'src'      => $url,
			'mime'     => $this->guess_mime( $url ),
			'private'  => false,
		);
	}

	/**
	 * Resolve the best available URL (attachment first, then raw URL).
	 *
	 * @param int $track_id Track id.
	 * @return string
	 */
	private function resolve_url( $track_id ) {
		$attachment_id = (int) $this->get_meta( $track_id, 'local_id', 0 );
		if ( $attachment_id > 0 ) {
			$url = wp_get_attachment_url( $attachment_id );
			if ( $url ) {
				return $url;
			}
		}

		$url = $this->get_meta( $track_id, 'local_url', '' );
		return is_string( $url ) ? esc_url_raw( $url ) : '';
	}

	/**
	 * Guess a MIME type from the file extension.
	 *
	 * @param string $url File URL.
	 * @return string
	 */
	private function guess_mime( $url ) {
		$ext = strtolower( pathinfo( wp_parse_url( $url, PHP_URL_PATH ), PATHINFO_EXTENSION ) );
		return isset( self::MIME_MAP[ $ext ] ) ? self::MIME_MAP[ $ext ] : '';
	}

	/**
	 * Extensions this provider accepts (used by the admin uploader).
	 *
	 * @return string[]
	 */
	public static function supported_extensions() {
		return array_keys( self::MIME_MAP );
	}
}

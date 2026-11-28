<?php
/**
 * YouTube audio/video provider.
 *
 * YouTube is a video source, but its IFrame Player API exposes everything the
 * player needs (play, pause, seek, position, duration, volume), so we drive it
 * exactly like the other providers. The YouTube player is shown in the source
 * bar and our own waveform is hidden for it.
 *
 * @package MusicArtistPlayerCarousel
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * YouTube provider.
 */
class MAPC_Provider_YouTube extends MAPC_Audio_Provider {

	/**
	 * Provider id.
	 *
	 * @return string
	 */
	public function get_id() {
		return 'youtube';
	}

	/**
	 * Label.
	 *
	 * @return string
	 */
	public function get_label() {
		return __( 'YouTube', 'music-artist-player-carousel' );
	}

	/**
	 * Description.
	 *
	 * @return string
	 */
	public function get_description() {
		return __( 'Paste a YouTube video URL. The YouTube player loads only when the track plays.', 'music-artist-player-carousel' );
	}

	/**
	 * YouTube is a third-party embed.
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
				'key'   => 'youtube_url',
				'label' => __( 'YouTube URL', 'music-artist-player-carousel' ),
				'type'  => 'url',
				'help'  => __( 'e.g. https://www.youtube.com/watch?v=XXXXXXXXXXX or https://youtu.be/XXXXXXXXXXX', 'music-artist-player-carousel' ),
			),
			array(
				'key'     => 'youtube_show_video',
				'label'   => __( 'Show the video', 'music-artist-player-carousel' ),
				'type'    => 'checkbox',
				'help'    => __( 'Off by default — the track plays audio-only with the cover art and waveform. Tick to show the video above the player instead.', 'music-artist-player-carousel' ),
				'default' => $this->show_video_default(),
			),
		);
	}

	/**
	 * Whether a brand-new track should show the video, taken from the site-wide
	 * "hide the YouTube video" setting. Saved tracks always use their own value.
	 *
	 * @return string 'yes' or 'no'.
	 */
	private function show_video_default() {
		$settings = MAPC_Settings::get();
		$hidden   = isset( $settings['youtube_hide_video'] ) ? $settings['youtube_hide_video'] : 'yes';
		return 'yes' === $hidden ? 'no' : 'yes';
	}

	/**
	 * Frontend config.
	 *
	 * @param int $track_id Track id.
	 * @return array|null
	 */
	public function get_frontend_config( $track_id ) {
		$url = $this->get_meta( $track_id, 'youtube_url', '' );
		if ( ! is_string( $url ) || '' === trim( $url ) ) {
			return null;
		}

		$url = esc_url_raw( $url );
		$id  = self::extract_id( $url );

		if ( '' === $id ) {
			return null;
		}

		$show_video = (string) $this->get_meta( $track_id, 'youtube_show_video', '' );
		if ( '' === $show_video ) {
			$show_video = $this->show_video_default();
		}

		return array(
			'provider'  => 'youtube',
			'type'      => 'embed',
			'videoId'   => $id,
			'embed'     => 'https://www.youtube.com/embed/' . $id,
			'source'    => $url,
			'showVideo' => 'yes' === $show_video,
		);
	}

	/**
	 * Pull the video id out of any common YouTube URL form.
	 *
	 * @param string $url URL.
	 * @return string
	 */
	public static function extract_id( $url ) {
		$url = trim( (string) $url );
		if ( '' === $url ) {
			return '';
		}

		if ( preg_match( '#youtu\.be/([A-Za-z0-9_-]{6,})#', $url, $m ) ) {
			return $m[1];
		}
		if ( preg_match( '#[?&]v=([A-Za-z0-9_-]{6,})#', $url, $m ) ) {
			return $m[1];
		}
		if ( preg_match( '#/(?:embed|shorts|live|v)/([A-Za-z0-9_-]{6,})#', $url, $m ) ) {
			return $m[1];
		}
		if ( preg_match( '#^[A-Za-z0-9_-]{11}$#', $url ) ) {
			return $url;
		}

		return '';
	}
}

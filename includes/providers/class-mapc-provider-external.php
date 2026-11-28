<?php
/**
 * External URL provider.
 *
 * For mixes or tracks hosted elsewhere (Apple Podcasts, Spotify, Mixcloud,
 * mixtape.com, a podcast host, …). These are not directly playable, so the
 * player presents a link button that opens the URL rather than audio playback.
 *
 * @package MusicArtistPlayerCarousel
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * External URL provider.
 */
class MAPC_Provider_External extends MAPC_Audio_Provider {

	/**
	 * Provider id.
	 *
	 * @return string
	 */
	public function get_id() {
		return 'external';
	}

	/**
	 * Label.
	 *
	 * @return string
	 */
	public function get_label() {
		return __( 'External URL (podcast, Spotify, Apple…)', 'music-artist-player-carousel' );
	}

	/**
	 * Description.
	 *
	 * @return string
	 */
	public function get_description() {
		return __( 'Link to a mix hosted elsewhere. The player shows a button that opens the URL.', 'music-artist-player-carousel' );
	}

	/**
	 * It is a third-party destination.
	 *
	 * @return bool
	 */
	public function is_external() {
		return true;
	}

	/**
	 * External URLs are for mixtapes (podcasts), not individual tracks.
	 *
	 * @return bool
	 */
	public function supports_tracks() {
		return false;
	}

	/**
	 * A plain external URL exposes no playback position, so cues can't be
	 * tracked or jumped to.
	 *
	 * @return bool
	 */
	public function supports_cueing() {
		return false;
	}

	/**
	 * Admin fields.
	 *
	 * @return array
	 */
	public function get_admin_fields() {
		return array(
			array(
				'key'   => 'external_url',
				'label' => __( 'External URL', 'music-artist-player-carousel' ),
				'type'  => 'url',
				'help'  => __( 'e.g. an Apple Podcasts, Spotify, Mixcloud or mixtape.com link.', 'music-artist-player-carousel' ),
			),
			array(
				'key'   => 'external_label',
				'label' => __( 'Link label', 'music-artist-player-carousel' ),
				'type'  => 'text',
				'help'  => __( 'Optional. Shown on the button, e.g. "Listen on Mixcloud".', 'music-artist-player-carousel' ),
			),
			array(
				'key'   => 'external_show_link',
				'label' => __( 'Show the podcast link on the player', 'music-artist-player-carousel' ),
				'type'  => 'checkbox',
				'help'  => __( 'Off by default. When off, the player shows no link — the cues below still list the tracks and their buy links.', 'music-artist-player-carousel' ),
			),
		);
	}

	/**
	 * Frontend config.
	 *
	 * @param int $track_id Track / mixtape id.
	 * @return array|null
	 */
	public function get_frontend_config( $track_id ) {
		$url = $this->get_meta( $track_id, 'external_url', '' );
		if ( ! is_string( $url ) || '' === trim( $url ) ) {
			return null;
		}

		$url = esc_url_raw( $url );
		if ( '' === $url ) {
			return null;
		}

		$label = (string) $this->get_meta( $track_id, 'external_label', '' );
		$show  = 'yes' === $this->get_meta( $track_id, 'external_show_link', 'no' );

		return array(
			'provider' => 'external',
			'type'     => 'external',
			'url'      => $url,
			'label'    => '' !== $label ? $label : __( 'Listen', 'music-artist-player-carousel' ),
			'showLink' => $show,
		);
	}
}

<?php
/**
 * Base class for audio providers.
 *
 * A provider is responsible for turning a stored track value (a local file
 * URL, a SoundCloud link, an Audius link, …) into a small config array the
 * frontend player understands. Adding a new provider later means writing a
 * subclass and registering it — the core player never has to change.
 *
 * @package MusicArtistPlayerCarousel
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Abstract audio provider.
 */
abstract class MAPC_Audio_Provider {

	/**
	 * Unique provider id (used in meta values and JS).
	 *
	 * @return string
	 */
	abstract public function get_id();

	/**
	 * Human readable label shown in the admin.
	 *
	 * @return string
	 */
	abstract public function get_label();

	/**
	 * Build the frontend configuration for a track, or null when the track
	 * does not have a usable source for this provider.
	 *
	 * Expected return shape:
	 *  array(
	 *      'provider' => 'local',
	 *      'type'     => 'audio'|'embed',
	 *      'src'      => 'https://…',   // when type=audio
	 *      'mime'     => 'audio/mpeg',  // optional, when type=audio
	 *      'embed'    => 'https://…',   // when type=embed
	 *  )
	 *
	 * @param int $track_id Track post id.
	 * @return array|null
	 */
	abstract public function get_frontend_config( $track_id );

	/**
	 * Whether the provider requires third-party scripts loaded on demand.
	 *
	 * @return bool
	 */
	public function is_external() {
		return false;
	}

	/**
	 * Whether this provider can be used as a track's audio source.
	 *
	 * Mixtape-only providers (e.g. a plain external URL) return false so they
	 * don't appear in the track editor.
	 *
	 * @return bool
	 */
	public function supports_tracks() {
		return true;
	}

	/**
	 * Whether timestamped cues can be tracked during playback.
	 *
	 * True wherever the engine exposes a position and accepts a seek — that
	 * covers the HTML5 audio providers and both embeds (SoundCloud and YouTube).
	 * A plain external URL exposes neither, so it returns false: the cue list
	 * still renders as a tracklist with buy links, but cues won't highlight or
	 * jump.
	 *
	 * @return bool
	 */
	public function supports_cueing() {
		return true;
	}

	/**
	 * Short description shown next to the provider option.
	 *
	 * @return string
	 */
	public function get_description() {
		return '';
	}

	/**
	 * Admin field definitions for this provider.
	 *
	 * Each field: array( 'key' => meta key suffix, 'label' => '', 'type' =>
	 * 'url'|'media'|'text', 'help' => '' ).
	 *
	 * @return array
	 */
	public function get_admin_fields() {
		return array();
	}

	/**
	 * Read a track meta value.
	 *
	 * @param int    $track_id Track id.
	 * @param string $key      Meta key suffix (without prefix).
	 * @param mixed  $default  Default value.
	 * @return mixed
	 */
	protected function get_meta( $track_id, $key, $default = '' ) {
		$value = get_post_meta( $track_id, MAPC_Track::meta_key( $key ), true );
		return ( '' === $value || null === $value ) ? $default : $value;
	}
}

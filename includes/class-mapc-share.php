<?php
/**
 * Share button + network options.
 *
 * Adds a small share button to the player that opens an inline popup of
 * networks (no redirect to a separate share page). Which networks appear is
 * controlled in Music Player → Share.
 *
 * @package MusicArtistPlayerCarousel
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Share settings + network definitions.
 */
class MAPC_Share {

	/**
	 * Settings option key.
	 */
	const OPTION = 'mapc_share_settings';

	/**
	 * Available networks.
	 *
	 * @return array
	 */
	public static function networks() {
		return array(
			'facebook' => __( 'Facebook', 'music-artist-player-carousel' ),
			'x'        => __( 'X (Twitter)', 'music-artist-player-carousel' ),
			'whatsapp' => __( 'WhatsApp', 'music-artist-player-carousel' ),
			'telegram' => __( 'Telegram', 'music-artist-player-carousel' ),
			'linkedin' => __( 'LinkedIn', 'music-artist-player-carousel' ),
			'reddit'   => __( 'Reddit', 'music-artist-player-carousel' ),
			'email'    => __( 'Email', 'music-artist-player-carousel' ),
			'copy'     => __( 'Copy link', 'music-artist-player-carousel' ),
		);
	}

	/**
	 * Settings with defaults.
	 *
	 * @return array
	 */
	public static function settings() {
		$defaults = array(
			'enabled'     => 'no',
			'collections' => 'no',
			'url_source'  => 'current',
			'custom_url'  => '',
			'label'       => __( 'Share', 'music-artist-player-carousel' ),
		);

		foreach ( array_keys( self::networks() ) as $network ) {
			$defaults[ $network ] = 'yes';
		}

		$saved = get_option( self::OPTION, array() );
		if ( ! is_array( $saved ) ) {
			$saved = array();
		}

		return wp_parse_args( $saved, $defaults );
	}

	/**
	 * Persist settings from raw input.
	 *
	 * @param array $data Raw data.
	 * @return void
	 */
	public static function update( $data ) {
		$settings = array(
			'enabled'     => ( isset( $data['enabled'] ) && 'yes' === $data['enabled'] ) ? 'yes' : 'no',
			'collections' => ( isset( $data['collections'] ) && 'yes' === $data['collections'] ) ? 'yes' : 'no',
			'url_source'  => ( isset( $data['url_source'] ) && 'custom' === $data['url_source'] ) ? 'custom' : 'current',
			'custom_url'  => isset( $data['custom_url'] ) ? esc_url_raw( wp_unslash( $data['custom_url'] ) ) : '',
			'label'       => isset( $data['label'] ) ? sanitize_text_field( wp_unslash( $data['label'] ) ) : __( 'Share', 'music-artist-player-carousel' ),
		);

		if ( '' === $settings['label'] ) {
			$settings['label'] = __( 'Share', 'music-artist-player-carousel' );
		}

		foreach ( array_keys( self::networks() ) as $network ) {
			$settings[ $network ] = ( isset( $data[ $network ] ) && 'yes' === $data[ $network ] ) ? 'yes' : 'no';
		}

		update_option( self::OPTION, $settings );
	}

	/**
	 * Enabled networks for the frontend.
	 *
	 * @return string[]
	 */
	public static function enabled_networks() {
		$settings = self::settings();
		$enabled  = array();

		foreach ( array_keys( self::networks() ) as $network ) {
			if ( 'yes' === $settings[ $network ] ) {
				$enabled[] = $network;
			}
		}

		return $enabled;
	}

	/**
	 * Frontend config for the player payload, or null when disabled.
	 *
	 * @return array|null
	 */
	public static function frontend_config() {
		$settings = self::settings();
		if ( 'yes' !== $settings['enabled'] ) {
			return null;
		}

		$networks = self::enabled_networks();
		if ( empty( $networks ) ) {
			return null;
		}

		$url = 'current' === $settings['url_source'] ? '' : $settings['custom_url'];

		return array(
			'label'    => $settings['label'],
			'url'      => $url,
			'networks' => $networks,
		);
	}
}

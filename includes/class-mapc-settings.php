<?php
/**
 * Player settings.
 *
 * Controls the look and behaviour of the frontend player: accent colour, the
 * play button (position, shape, size), where the progress bar lives, and the
 * skip controls. Stored as a single option and passed to the player payload.
 *
 * @package MusicArtistPlayerCarousel
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Settings storage + defaults.
 */
class MAPC_Settings {

	/**
	 * Option key.
	 */
	const OPTION = 'mapc_player_settings';

	/**
	 * Default settings.
	 *
	 * @return array
	 */
	public static function defaults() {
		return array(
			'accent'            => '#e2378b',
			'play_position'     => 'cover',
			'play_shape'        => 'circle',
			'play_size'         => 'medium',
			'player_mode'       => 'full',
			'cover_shape'       => 'square',
			'playbar_position'  => 'under_carousel',
			'show_skip'         => 'yes',
			'skip_seconds'      => 15,
			'youtube_hide_video' => 'yes',
			'fade_in'           => 0,
			'fade_out'          => 0,
			'buy_color'         => '',
			'buy_bg'            => '',
			'buy_link_cover'    => 'no',
			'buy_inherit'       => 'no',
			'font_family'       => '',
			'font_color'        => '',
			'title_size'        => 0,
			'artist_size'       => 0,
			'playlist_thumbs'   => 'yes',
			'pl_title_family'   => '',
			'pl_title_size'     => 0,
			'pl_title_color'    => '',
			'pl_artist_family'  => '',
			'pl_artist_size'    => 0,
			'pl_artist_color'   => '',
			'share_font_family' => '',
			'share_size'        => 0,
			'share_color'       => '',
			'heading_family'    => '',
			'heading_size'      => 0,
			'heading_color'     => '',
			'custom_css'        => '',
		);
	}

	/**
	 * Allowed values for enumerated settings.
	 *
	 * @return array
	 */
	private static function allowed() {
		return array(
			'play_position'     => array( 'cover', 'bar' ),
			'play_shape'        => array( 'circle', 'plain' ),
			'play_size'         => array( 'small', 'medium', 'large' ),
			'player_mode'       => array( 'full', 'cover' ),
			'cover_shape'       => array( 'square', 'rectangle' ),
			'playbar_position'  => array( 'under_carousel', 'page_bottom', 'both' ),
		);
	}

	/**
	 * Checkbox settings.
	 *
	 * An unchecked box is simply absent from the request, so anything missing
	 * here means "no" — not "keep the default".
	 *
	 * @return string[]
	 */
	private static function checkboxes() {
		return array(
			'buy_link_cover',
			'buy_inherit',
			'playlist_thumbs',
			'show_skip',
			'youtube_hide_video',
		);
	}

	/**
	 * Get the merged settings.
	 *
	 * @return array
	 */
	public static function get() {
		$saved = get_option( self::OPTION, array() );
		if ( ! is_array( $saved ) ) {
			$saved = array();
		}

		$settings = wp_parse_args( $saved, self::defaults() );

		$accent = sanitize_hex_color( $settings['accent'] );
		$settings['accent'] = $accent ? $accent : self::defaults()['accent'];
		$settings['skip_seconds'] = max( 1, min( 120, (int) $settings['skip_seconds'] ) );
		$settings['fade_in']  = self::clamp_fade( $settings['fade_in'] );
		$settings['fade_out'] = self::clamp_fade( $settings['fade_out'] );
		$settings['buy_color'] = (string) sanitize_hex_color( (string) $settings['buy_color'] );
		$settings['buy_bg']    = (string) sanitize_hex_color( (string) $settings['buy_bg'] );

		$settings['font_family'] = self::sanitize_font_family( $settings['font_family'] );
		$settings['font_color']  = (string) sanitize_hex_color( (string) $settings['font_color'] );
		$settings['title_size']  = max( 0, min( 120, (int) $settings['title_size'] ) );
		$settings['artist_size'] = max( 0, min( 120, (int) $settings['artist_size'] ) );

		$settings['pl_title_family']  = self::sanitize_font_family( $settings['pl_title_family'] );
		$settings['pl_title_size']    = max( 0, min( 120, (int) $settings['pl_title_size'] ) );
		$settings['pl_title_color']   = (string) sanitize_hex_color( (string) $settings['pl_title_color'] );
		$settings['pl_artist_family'] = self::sanitize_font_family( $settings['pl_artist_family'] );
		$settings['pl_artist_size']   = max( 0, min( 120, (int) $settings['pl_artist_size'] ) );
		$settings['pl_artist_color']  = (string) sanitize_hex_color( (string) $settings['pl_artist_color'] );

		$settings['share_font_family'] = self::sanitize_font_family( $settings['share_font_family'] );
		$settings['share_size']        = max( 0, min( 120, (int) $settings['share_size'] ) );
		$settings['share_color']       = (string) sanitize_hex_color( (string) $settings['share_color'] );

		$settings['heading_family'] = self::sanitize_font_family( $settings['heading_family'] );
		$settings['heading_size']   = max( 0, min( 120, (int) $settings['heading_size'] ) );
		$settings['heading_color']  = (string) sanitize_hex_color( (string) $settings['heading_color'] );

		$settings['custom_css'] = (string) $settings['custom_css'];

		return $settings;
	}

	/**
	 * Sanitise a CSS font-family stack (empty = inherit from the theme).
	 *
	 * @param mixed $value Raw value.
	 * @return string
	 */
	private static function sanitize_font_family( $value ) {
		$value = trim( (string) $value );
		if ( '' === $value ) {
			return '';
		}
		$value = preg_replace( '/[^A-Za-z0-9 ,\'"\-_]/', '', $value );
		return trim( $value );
	}

	/**
	 * Clamp a fade duration to a sane range (0–60 seconds).
	 *
	 * @param mixed $value Raw value.
	 * @return float
	 */
	private static function clamp_fade( $value ) {
		$value = (float) str_replace( ',', '.', (string) $value );
		return round( max( 0, min( 60, $value ) ), 2 );
	}

	/**
	 * Sanitise the custom CSS (admin-only, but never allow tag break-outs).
	 *
	 * @param mixed $css Raw CSS.
	 * @return string
	 */
	private static function sanitize_css( $css ) {
		$css = (string) $css;
		$css = preg_replace( '#</\s*style#i', '', $css );
		$css = preg_replace( '#</\s*script#i', '', $css );
		return trim( $css );
	}

	/**
	 * Persist settings from raw input.
	 *
	 * @param array $data Raw data.
	 * @return void
	 */
	public static function update( $data ) {
		$allowed  = self::allowed();
		$defaults = self::defaults();
		$settings = array();

		$accent = isset( $data['accent'] ) ? sanitize_hex_color( wp_unslash( $data['accent'] ) ) : '';
		$settings['accent'] = $accent ? $accent : $defaults['accent'];

		foreach ( $allowed as $key => $values ) {
			$value = isset( $data[ $key ] ) ? sanitize_key( wp_unslash( $data[ $key ] ) ) : '';
			$settings[ $key ] = in_array( $value, $values, true ) ? $value : $defaults[ $key ];
		}

		foreach ( self::checkboxes() as $key ) {
			$value = isset( $data[ $key ] ) ? sanitize_key( wp_unslash( $data[ $key ] ) ) : '';
			$settings[ $key ] = 'yes' === $value ? 'yes' : 'no';
		}

		$skip = isset( $data['skip_seconds'] ) ? absint( $data['skip_seconds'] ) : $defaults['skip_seconds'];
		$settings['skip_seconds'] = max( 1, min( 120, $skip ) );

		$settings['fade_in']  = self::clamp_fade( isset( $data['fade_in'] ) ? wp_unslash( $data['fade_in'] ) : 0 );
		$settings['fade_out'] = self::clamp_fade( isset( $data['fade_out'] ) ? wp_unslash( $data['fade_out'] ) : 0 );
		$settings['buy_color'] = (string) sanitize_hex_color( isset( $data['buy_color'] ) ? wp_unslash( $data['buy_color'] ) : '' );
		$settings['buy_bg']    = (string) sanitize_hex_color( isset( $data['buy_bg'] ) ? wp_unslash( $data['buy_bg'] ) : '' );

		$settings['font_family'] = self::sanitize_font_family( isset( $data['font_family'] ) ? wp_unslash( $data['font_family'] ) : '' );
		$settings['font_color']  = (string) sanitize_hex_color( isset( $data['font_color'] ) ? wp_unslash( $data['font_color'] ) : '' );
		$settings['title_size']  = isset( $data['title_size'] ) ? max( 0, min( 120, absint( $data['title_size'] ) ) ) : 0;
		$settings['artist_size'] = isset( $data['artist_size'] ) ? max( 0, min( 120, absint( $data['artist_size'] ) ) ) : 0;

		$settings['pl_title_family']  = self::sanitize_font_family( isset( $data['pl_title_family'] ) ? wp_unslash( $data['pl_title_family'] ) : '' );
		$settings['pl_title_size']    = isset( $data['pl_title_size'] ) ? max( 0, min( 120, absint( $data['pl_title_size'] ) ) ) : 0;
		$settings['pl_title_color']   = (string) sanitize_hex_color( isset( $data['pl_title_color'] ) ? wp_unslash( $data['pl_title_color'] ) : '' );
		$settings['pl_artist_family'] = self::sanitize_font_family( isset( $data['pl_artist_family'] ) ? wp_unslash( $data['pl_artist_family'] ) : '' );
		$settings['pl_artist_size']   = isset( $data['pl_artist_size'] ) ? max( 0, min( 120, absint( $data['pl_artist_size'] ) ) ) : 0;
		$settings['pl_artist_color']  = (string) sanitize_hex_color( isset( $data['pl_artist_color'] ) ? wp_unslash( $data['pl_artist_color'] ) : '' );

		$settings['share_font_family'] = self::sanitize_font_family( isset( $data['share_font_family'] ) ? wp_unslash( $data['share_font_family'] ) : '' );
		$settings['share_size']        = isset( $data['share_size'] ) ? max( 0, min( 120, absint( $data['share_size'] ) ) ) : 0;
		$settings['share_color']       = (string) sanitize_hex_color( isset( $data['share_color'] ) ? wp_unslash( $data['share_color'] ) : '' );

		$settings['heading_family'] = self::sanitize_font_family( isset( $data['heading_family'] ) ? wp_unslash( $data['heading_family'] ) : '' );
		$settings['heading_size']   = isset( $data['heading_size'] ) ? max( 0, min( 120, absint( $data['heading_size'] ) ) ) : 0;
		$settings['heading_color']  = (string) sanitize_hex_color( isset( $data['heading_color'] ) ? wp_unslash( $data['heading_color'] ) : '' );

		$settings['custom_css'] = isset( $data['custom_css'] ) ? self::sanitize_css( wp_unslash( $data['custom_css'] ) ) : '';

		update_option( self::OPTION, $settings );
	}

	/**
	 * Pick a readable foreground colour for a background colour.
	 *
	 * @param string $hex Background hex.
	 * @return string
	 */
	public static function contrast_color( $hex ) {
		$hex = ltrim( (string) $hex, '#' );

		if ( 3 === strlen( $hex ) ) {
			$hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
		}

		if ( 6 !== strlen( $hex ) ) {
			return '#ffffff';
		}

		$r = hexdec( substr( $hex, 0, 2 ) );
		$g = hexdec( substr( $hex, 2, 2 ) );
		$b = hexdec( substr( $hex, 4, 2 ) );

		$luminance = ( 0.299 * $r + 0.587 * $g + 0.114 * $b ) / 255;

		return $luminance > 0.55 ? '#101014' : '#ffffff';
	}
}

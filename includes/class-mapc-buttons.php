<?php
/**
 * Global button styling.
 *
 * A small "designer" for the player's buttons (share, playlist pills, links):
 * style, text/background/border colours and corner radius. Emitted as CSS
 * variables so it applies everywhere the player renders.
 *
 * @package MusicArtistPlayerCarousel
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Button settings + CSS variable output.
 */
class MAPC_Buttons {

	/**
	 * Option key.
	 */
	const OPTION = 'mapc_button_settings';

	/**
	 * Settings with defaults.
	 *
	 * @return array
	 */
	public static function settings() {
		$defaults = array(
			'style'        => 'outline',
			'radius'       => 'pill',
			'size'         => 'medium',
			'link_only'    => 'no',
			'font'         => '',
			'text_color'   => '',
			'bg_color'     => '',
			'border_color' => '',
		);

		$saved = get_option( self::OPTION, array() );
		if ( ! is_array( $saved ) ) {
			$saved = array();
		}

		return wp_parse_args( $saved, $defaults );
	}

	/**
	 * Available Google fonts (label => family).
	 *
	 * @return array
	 */
	public static function fonts() {
		return array(
			''           => __( 'Inherit (theme / player font)', 'music-artist-player-carousel' ),
			'Inter'      => 'Inter',
			'Poppins'    => 'Poppins',
			'Montserrat' => 'Montserrat',
			'Raleway'    => 'Raleway',
			'Oswald'     => 'Oswald',
			'Bebas Neue' => 'Bebas Neue',
			'Roboto'     => 'Roboto',
			'Lato'       => 'Lato',
			'Nunito'     => 'Nunito',
		);
	}

	/**
	 * Persist settings.
	 *
	 * @param array $data Raw data.
	 * @return void
	 */
	public static function update( $data ) {
		$styles = array( 'solid', 'outline', 'plain' );
		$radii  = array( 'pill', 'rounded', 'square' );
		$sizes  = array( 'small', 'medium', 'large' );

		$font = isset( $data['font'] ) ? sanitize_text_field( wp_unslash( $data['font'] ) ) : '';
		if ( ! array_key_exists( $font, self::fonts() ) ) {
			$font = '';
		}

		$settings = array(
			'style'        => isset( $data['style'] ) && in_array( $data['style'], $styles, true ) ? $data['style'] : 'outline',
			'radius'       => isset( $data['radius'] ) && in_array( $data['radius'], $radii, true ) ? $data['radius'] : 'pill',
			'size'         => isset( $data['size'] ) && in_array( $data['size'], $sizes, true ) ? $data['size'] : 'medium',
			'link_only'    => ( isset( $data['link_only'] ) && 'yes' === $data['link_only'] ) ? 'yes' : 'no',
			'font'         => $font,
			'text_color'   => (string) sanitize_hex_color( isset( $data['text_color'] ) ? wp_unslash( $data['text_color'] ) : '' ),
			'bg_color'     => (string) sanitize_hex_color( isset( $data['bg_color'] ) ? wp_unslash( $data['bg_color'] ) : '' ),
			'border_color' => (string) sanitize_hex_color( isset( $data['border_color'] ) ? wp_unslash( $data['border_color'] ) : '' ),
		);

		update_option( self::OPTION, $settings );
	}

	/**
	 * Root class for the button style.
	 *
	 * @return string
	 */
	public static function style_class() {
		$settings = self::settings();
		$classes  = array( 'mapc-btn-' . $settings['style'] );

		if ( 'yes' === $settings['link_only'] ) {
			$classes[] = 'mapc-btn-linkonly';
		}
		$classes[] = 'mapc-btnsize-' . $settings['size'];

		return implode( ' ', $classes );
	}

	/**
	 * The Google font family name, or empty.
	 *
	 * @return string
	 */
	public static function font_family() {
		$settings = self::settings();
		return $settings['font'];
	}

	/**
	 * Inline CSS variables for the player root.
	 *
	 * @return string
	 */
	public static function css_vars() {
		$settings = self::settings();
		$radius   = array(
			'pill'    => '999px',
			'rounded' => '10px',
			'square'  => '0',
		);
		$padding  = array(
			'small'  => '6px 12px',
			'medium' => '9px 16px',
			'large'  => '13px 24px',
		);

		$vars = '--mapc-btn-radius: ' . ( isset( $radius[ $settings['radius'] ] ) ? $radius[ $settings['radius'] ] : '999px' ) . ';';
		$vars .= ' --mapc-btn-pad: ' . ( isset( $padding[ $settings['size'] ] ) ? $padding[ $settings['size'] ] : '9px 16px' ) . ';';

		if ( '' !== $settings['font'] ) {
			$vars .= " --mapc-btn-font: '" . $settings['font'] . "', sans-serif;";
		}
		if ( '' !== $settings['text_color'] ) {
			$vars .= ' --mapc-btn-text: ' . $settings['text_color'] . ';';
		}
		if ( '' !== $settings['bg_color'] ) {
			$vars .= ' --mapc-btn-bg: ' . $settings['bg_color'] . ';';
		}
		if ( '' !== $settings['border_color'] ) {
			$vars .= ' --mapc-btn-border: ' . $settings['border_color'] . ';';
		}

		return $vars;
	}
}

<?php
/**
 * Frontend asset registration and on-demand enqueueing.
 *
 * Assets are registered globally but only enqueued when the player is
 * actually present: either detected early from the queried post content, or
 * on demand when the shortcode renders. If the shortcode renders after
 * wp_head (the common case for post content) we make sure the stylesheet is
 * still printed in the footer.
 *
 * @package MusicArtistPlayerCarousel
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Asset handling.
 */
class MAPC_Assets {

	/**
	 * Singleton instance.
	 *
	 * @var MAPC_Assets|null
	 */
	private static $instance = null;

	/**
	 * Whether the frontend assets have been enqueued this request.
	 *
	 * @var bool
	 */
	private static $enqueued = false;

	/**
	 * Get the singleton instance.
	 *
	 * @return MAPC_Assets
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
	private function __construct() {
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'register' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'maybe_enqueue_early' ), 20 );
		add_action( 'wp_head', array( __CLASS__, 'print_custom_css' ), 100 );
	}

	/**
	 * The user's Custom CSS, or an empty string when none is set.
	 *
	 * @return string
	 */
	public static function custom_css() {
		$settings = MAPC_Settings::get();
		return trim( (string) $settings['custom_css'] );
	}

	/**
	 * Print the user's custom CSS (Settings → Custom CSS) in the head so it
	 * overrides theme/plugin styles.
	 *
	 * @return void
	 */
	public static function print_custom_css() {
		$css = self::custom_css();
		if ( '' === $css ) {
			return;
		}
		echo "\n<style id=\"mapc-custom-css\">\n" . $css . "\n</style>\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- admin-provided CSS.
	}

	/**
	 * Register frontend assets.
	 *
	 * @return void
	 */
	public static function register() {
		wp_register_style(
			'mapc-player',
			MAPC_URL . 'assets/css/player.css',
			array(),
			self::asset_version( 'assets/css/player.css' )
		);

		wp_register_script(
			'mapc-player',
			MAPC_URL . 'assets/js/player.js',
			array(),
			self::asset_version( 'assets/js/player.js' ),
			true
		);

		wp_register_style(
			'mapc-twitch',
			MAPC_URL . 'assets/css/twitch.css',
			array(),
			self::asset_version( 'assets/css/twitch.css' )
		);

		wp_register_script(
			'mapc-twitch',
			MAPC_URL . 'assets/js/twitch.js',
			array(),
			self::asset_version( 'assets/js/twitch.js' ),
			true
		);

		$font = MAPC_Buttons::font_family();
		if ( '' !== $font ) {
			wp_register_style(
				'mapc-google-font',
				'https://fonts.googleapis.com/css2?family=' . str_replace( ' ', '+', $font ) . ':wght@400;600;700&display=swap',
				array(),
				null
			);
		}
	}

	/**
	 * Cache-busting version based on the file's modification time, so changes
	 * show up immediately (Visualiser + frontend) without bumping a version.
	 *
	 * @param string $relative Path relative to the plugin root.
	 * @return string
	 */
	public static function asset_version( $relative ) {
		$path = MAPC_PATH . $relative;
		if ( file_exists( $path ) ) {
			return (string) filemtime( $path );
		}
		return MAPC_VERSION;
	}

	/**
	 * Enqueue early when the queried content is known to contain the shortcode.
	 *
	 * This keeps the stylesheet in the head for the common case. The on-demand
	 * enqueue in the shortcode remains as a fallback for widgets, template
	 * parts and other late-rendered locations.
	 *
	 * @return void
	 */
	public static function maybe_enqueue_early() {
		if ( is_admin() ) {
			return;
		}

		$object = get_queried_object();

		if ( $object instanceof WP_Post && has_shortcode( (string) $object->post_content, MAPC_Shortcode::TAG ) ) {
			self::enqueue();
		}
	}

	/**
	 * Enqueue the frontend assets.
	 *
	 * @return void
	 */
	public static function enqueue() {
		if ( self::$enqueued ) {
			return;
		}

		if ( ! wp_style_is( 'mapc-player', 'registered' ) ) {
			self::register();
		}

		wp_enqueue_style( 'mapc-player' );
		wp_enqueue_script( 'mapc-player' );

		if ( wp_style_is( 'mapc-google-font', 'registered' ) ) {
			wp_enqueue_style( 'mapc-google-font' );
		}

		self::$enqueued = true;

		// If the head has already rendered, print any late styles in the footer.
		if ( did_action( 'wp_head' ) && ! did_action( 'wp_footer' ) ) {
			add_action( 'wp_footer', 'wp_print_styles', 5 );
		}
	}

	/**
	 * Force-enqueue the frontend assets inside the admin (Visualiser preview).
	 *
	 * @return void
	 */
	public static function enqueue_preview() {
		self::register();
		wp_enqueue_style( 'mapc-player' );
		wp_enqueue_script( 'mapc-player' );

		// The frontend prints the Custom CSS on wp_head, which never fires in
		// wp-admin. Attach it to the stylesheet here so the Visualiser preview
		// reflects the user's overrides exactly like the frontend does.
		$css = self::custom_css();
		if ( '' !== $css ) {
			wp_add_inline_style( 'mapc-player', $css );
		}
	}
}

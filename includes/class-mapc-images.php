<?php
/**
 * Cover-art image sizes.
 *
 * The plugin dictates its own square crops rather than relying on the active
 * theme's thumbnail sizes, so the carousel looks identical everywhere and the
 * browser is served a phone-sized or desktop-sized file via srcset.
 *
 * @package MusicArtistPlayerCarousel
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Image size registration and helpers.
 */
class MAPC_Images {

	/**
	 * Large square cover (desktop / retina).
	 */
	const SIZE = 'mapc-cover';

	/**
	 * Small square cover (phone).
	 */
	const SIZE_SM = 'mapc-cover-sm';

	/**
	 * Singleton instance.
	 *
	 * @var MAPC_Images|null
	 */
	private static $instance = null;

	/**
	 * Get the singleton instance.
	 *
	 * @return MAPC_Images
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
		add_action( 'after_setup_theme', array( __CLASS__, 'register_sizes' ) );
	}

	/**
	 * Register the plugin's square image sizes.
	 *
	 * @return void
	 */
	public static function register_sizes() {
		add_image_size( self::SIZE, 900, 900, true );
		add_image_size( self::SIZE_SM, 450, 450, true );
	}

	/**
	 * The `sizes` attribute used by the carousel images.
	 *
	 * Matches the CSS stage width at each breakpoint so phones download the
	 * small crop and desktops the large one.
	 *
	 * @return string
	 */
	public static function sizes_attr() {
		return '(max-width: 420px) 210px, (max-width: 780px) 260px, 320px';
	}
}

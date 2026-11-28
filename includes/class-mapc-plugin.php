<?php
/**
 * Main plugin bootstrap.
 *
 * @package MusicArtistPlayerCarousel
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Wires the plugin components together.
 */
final class MAPC_Plugin {

	/**
	 * Singleton instance.
	 *
	 * @var MAPC_Plugin|null
	 */
	private static $instance = null;

	/**
	 * Audio provider registry.
	 *
	 * @var MAPC_Audio_Providers|null
	 */
	public $providers = null;

	/**
	 * Get the singleton instance.
	 *
	 * @return MAPC_Plugin
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Constructor. Registers hooks.
	 */
	private function __construct() {
		$this->providers = new MAPC_Audio_Providers();
		$this->providers->register_defaults();

		MAPC_Post_Types::instance();
		MAPC_Images::instance();
		MAPC_Storage::instance();
		MAPC_Assets::instance();
		MAPC_Shortcode::instance();
		MAPC_Twitch::init();

		add_action( 'init', array( 'MAPC_DB', 'maybe_upgrade' ) );

		if ( is_admin() ) {
			MAPC_Admin::instance();
		}

		/**
		 * Fires once the plugin has loaded so add-ons can register providers.
		 *
		 * @param MAPC_Plugin $plugin Plugin instance.
		 */
		do_action( 'mapc_loaded', $this );
	}

	/**
	 * Fetch a registered audio provider by id.
	 *
	 * @param string $id Provider id.
	 * @return MAPC_Audio_Provider|null
	 */
	public function get_provider( $id ) {
		return $this->providers->get( $id );
	}

	/**
	 * Access the provider registry.
	 *
	 * @return MAPC_Audio_Providers
	 */
	public function providers() {
		return $this->providers;
	}
}

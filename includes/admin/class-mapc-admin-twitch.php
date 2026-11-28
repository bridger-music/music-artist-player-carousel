<?php
/**
 * Admin: Twitch live embed.
 *
 * @package MusicArtistPlayerCarousel
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Twitch settings screen + handler.
 */
class MAPC_Admin_Twitch {

	/**
	 * Singleton instance.
	 *
	 * @var MAPC_Admin_Twitch|null
	 */
	private static $instance = null;

	/**
	 * Get the singleton instance.
	 *
	 * @return MAPC_Admin_Twitch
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
		add_action( 'admin_post_mapc_twitch_settings', array( $this, 'handle_save' ) );
	}

	/**
	 * Render the screen.
	 *
	 * @return void
	 */
	public static function render() {
		if ( ! current_user_can( MAPC_Admin::capability() ) ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', 'music-artist-player-carousel' ) );
		}

		$settings  = MAPC_Twitch::settings();
		$shortcode = '[' . MAPC_Twitch::TAG . ']';

		include MAPC_PATH . 'includes/admin/views/twitch.php';
	}

	/**
	 * Save settings.
	 *
	 * @return void
	 */
	public function handle_save() {
		if ( ! current_user_can( MAPC_Admin::capability() ) ) {
			wp_die( esc_html__( 'You do not have permission to do that.', 'music-artist-player-carousel' ) );
		}

		check_admin_referer( 'mapc_twitch_settings' );

		MAPC_Twitch::update( $_POST ); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- verified above.

		MAPC_Admin::redirect( 'mapc-twitch', array(), 'saved' );
	}
}

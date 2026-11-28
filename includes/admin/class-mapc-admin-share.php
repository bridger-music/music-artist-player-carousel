<?php
/**
 * Admin: Share options.
 *
 * @package MusicArtistPlayerCarousel
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Share settings screen + handler.
 */
class MAPC_Admin_Share {

	/**
	 * Singleton instance.
	 *
	 * @var MAPC_Admin_Share|null
	 */
	private static $instance = null;

	/**
	 * Get the singleton instance.
	 *
	 * @return MAPC_Admin_Share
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
		add_action( 'admin_post_mapc_share_settings', array( $this, 'handle_save' ) );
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

		$settings = MAPC_Share::settings();
		$networks = MAPC_Share::networks();

		include MAPC_PATH . 'includes/admin/views/share.php';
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

		check_admin_referer( 'mapc_share_settings' );

		MAPC_Share::update( $_POST ); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- verified above.

		MAPC_Admin::redirect( 'mapc-share', array(), 'saved' );
	}
}

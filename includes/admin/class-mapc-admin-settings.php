<?php
/**
 * Admin: Player settings.
 *
 * @package MusicArtistPlayerCarousel
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Settings screen + handler.
 */
class MAPC_Admin_Settings {

	/**
	 * Singleton instance.
	 *
	 * @var MAPC_Admin_Settings|null
	 */
	private static $instance = null;

	/**
	 * Get the singleton instance.
	 *
	 * @return MAPC_Admin_Settings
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
		add_action( 'admin_post_mapc_save_settings', array( $this, 'handle_save' ) );
	}

	/**
	 * Render the settings screen.
	 *
	 * @return void
	 */
	public static function render() {
		if ( ! current_user_can( MAPC_Admin::capability() ) ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', 'music-artist-player-carousel' ) );
		}

		$settings = MAPC_Settings::get();

		include MAPC_PATH . 'includes/admin/views/settings.php';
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

		check_admin_referer( 'mapc_save_settings' );

		MAPC_Settings::update( $_POST ); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- verified above.

		if ( isset( $_POST['share'] ) && is_array( $_POST['share'] ) ) {
			MAPC_Share::update( wp_unslash( $_POST['share'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
		}
		if ( isset( $_POST['buttons'] ) && is_array( $_POST['buttons'] ) ) {
			MAPC_Buttons::update( wp_unslash( $_POST['buttons'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
		}
		if ( isset( $_POST['shop'] ) && is_array( $_POST['shop'] ) ) {
			MAPC_Woo::update_settings( wp_unslash( $_POST['shop'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
		}

		MAPC_Admin::redirect( 'mapc-settings', array(), 'saved' );
	}
}

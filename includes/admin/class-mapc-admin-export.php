<?php
/**
 * Admin: CSV export downloads.
 *
 * @package MusicArtistPlayerCarousel
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Handles the admin_post endpoint that streams a CSV export.
 */
class MAPC_Admin_Export {

	/**
	 * Singleton instance.
	 *
	 * @var MAPC_Admin_Export|null
	 */
	private static $instance = null;

	/**
	 * Get the instance.
	 *
	 * @return MAPC_Admin_Export
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	/**
	 * Hook the download endpoint.
	 */
	private function __construct() {
		add_action( 'admin_post_mapc_export', array( $this, 'handle_download' ) );
	}

	/**
	 * Stream the requested CSV.
	 *
	 * @return void
	 */
	public function handle_download() {
		if ( ! current_user_can( MAPC_Admin::capability() ) ) {
			wp_die( esc_html__( 'You do not have permission to do that.', 'music-artist-player-carousel' ) );
		}

		$type = isset( $_GET['type'] ) ? sanitize_key( wp_unslash( $_GET['type'] ) ) : '';
		check_admin_referer( 'mapc_export_' . $type );

		if ( ! array_key_exists( $type, MAPC_Export::datasets() ) ) {
			wp_die( esc_html__( 'Unknown export.', 'music-artist-player-carousel' ) );
		}

		MAPC_Export::stream( $type );
	}

	/**
	 * Signed download URL for an export.
	 *
	 * @param string $type Dataset key.
	 * @return string
	 */
	public static function url( $type ) {
		return wp_nonce_url(
			add_query_arg(
				array(
					'action' => 'mapc_export',
					'type'   => $type,
				),
				admin_url( 'admin-post.php' )
			),
			'mapc_export_' . $type
		);
	}
}

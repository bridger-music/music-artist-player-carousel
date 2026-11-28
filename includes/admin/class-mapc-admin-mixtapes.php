<?php
/**
 * Admin: mixtape list and editor.
 *
 * @package MusicArtistPlayerCarousel
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Mixtape admin screens + handlers.
 */
class MAPC_Admin_Mixtapes {

	/**
	 * Singleton instance.
	 *
	 * @var MAPC_Admin_Mixtapes|null
	 */
	private static $instance = null;

	/**
	 * Get the singleton instance.
	 *
	 * @return MAPC_Admin_Mixtapes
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
		add_action( 'admin_post_mapc_save_mixtape', array( $this, 'handle_save' ) );
		add_action( 'admin_post_mapc_delete_mixtape', array( $this, 'handle_delete' ) );
	}

	/**
	 * Mixtape list screen.
	 *
	 * @return void
	 */
	public static function render_list() {
		if ( ! current_user_can( MAPC_Admin::capability() ) ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', 'music-artist-player-carousel' ) );
		}

		$mixtapes = MAPC_Mixtape::get_all();

		include MAPC_PATH . 'includes/admin/views/mixtapes-list.php';
	}

	/**
	 * Add / edit mixtape screen.
	 *
	 * @return void
	 */
	public static function render_edit() {
		if ( ! current_user_can( MAPC_Admin::capability() ) ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', 'music-artist-player-carousel' ) );
		}

		$mixtape_id = isset( $_GET['mixtape'] ) ? absint( $_GET['mixtape'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$mixtape    = $mixtape_id > 0 ? MAPC_Mixtape::get( $mixtape_id ) : null;

		if ( $mixtape_id > 0 && ! $mixtape ) {
			wp_die( esc_html__( 'Mixtape not found.', 'music-artist-player-carousel' ) );
		}

		if ( ! $mixtape ) {
			$mixtape = array(
				'id'          => 0,
				'title'       => '',
				'description' => '',
				'cover_id'    => 0,
				'source_type' => MAPC_Plugin::instance()->providers()->default_id(),
				'local_url'   => '',
				'local_id'    => 0,
				'soundcloud'  => '',
				'audius'      => '',
				'youtube'     => '',
				'cues'        => array(),
			);
		}

		$providers = MAPC_Plugin::instance()->providers()->all();

		include MAPC_PATH . 'includes/admin/views/mixtape-edit.php';
	}

	/**
	 * Handle mixtape save.
	 *
	 * @return void
	 */
	public function handle_save() {
		if ( ! current_user_can( MAPC_Admin::capability() ) ) {
			wp_die( esc_html__( 'You do not have permission to do that.', 'music-artist-player-carousel' ) );
		}

		check_admin_referer( 'mapc_save_mixtape' );

		$id   = isset( $_POST['mixtape_id'] ) ? absint( $_POST['mixtape_id'] ) : 0;
		$data = array(
			'title'          => isset( $_POST['title'] ) ? $_POST['title'] : '',
			'description'    => isset( $_POST['description'] ) ? $_POST['description'] : '',
			'cover_id'       => isset( $_POST['cover_id'] ) ? $_POST['cover_id'] : 0,
			'source_type'    => isset( $_POST['source_type'] ) ? $_POST['source_type'] : '',
			'local_url'      => isset( $_POST['local_url'] ) ? $_POST['local_url'] : '',
			'local_id'       => isset( $_POST['local_id'] ) ? $_POST['local_id'] : 0,
			'soundcloud_url' => isset( $_POST['soundcloud_url'] ) ? $_POST['soundcloud_url'] : '',
			'audius_url'     => isset( $_POST['audius_url'] ) ? $_POST['audius_url'] : '',
			'youtube_url'    => isset( $_POST['youtube_url'] ) ? $_POST['youtube_url'] : '',
			'external_url'   => isset( $_POST['external_url'] ) ? $_POST['external_url'] : '',
			'external_label' => isset( $_POST['external_label'] ) ? $_POST['external_label'] : '',
			'cues'           => isset( $_POST['cues'] ) ? (array) $_POST['cues'] : array(),
			'external_show_link' => isset( $_POST['external_show_link'] ) ? $_POST['external_show_link'] : 'no',
		);

		$result = MAPC_Mixtape::save( $id, $data );

		if ( is_wp_error( $result ) ) {
			MAPC_Admin::redirect(
				'mapc-mixtape-edit',
				$id > 0 ? array( 'mixtape' => $id ) : array(),
				'error',
				$result->get_error_message()
			);
		}

		MAPC_Admin::redirect(
			'mapc-mixtape-edit',
			array( 'mixtape' => (int) $result ),
			$id > 0 ? 'saved' : 'created'
		);
	}

	/**
	 * Handle mixtape delete.
	 *
	 * @return void
	 */
	public function handle_delete() {
		if ( ! current_user_can( MAPC_Admin::capability() ) ) {
			wp_die( esc_html__( 'You do not have permission to do that.', 'music-artist-player-carousel' ) );
		}

		$id = isset( $_GET['mixtape'] ) ? absint( $_GET['mixtape'] ) : 0;
		check_admin_referer( 'mapc_delete_mixtape_' . $id );

		MAPC_Mixtape::delete( $id );

		MAPC_Admin::redirect( 'mapc-mixtapes', array(), 'deleted' );
	}
}

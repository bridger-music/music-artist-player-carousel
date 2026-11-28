<?php
/**
 * Admin: Shop (WooCommerce) screen.
 *
 * Lets the user sell tracks through WooCommerce without creating products by
 * hand. Products are generated from tracks and the Buy button feeds into the
 * normal WooCommerce cart.
 *
 * @package MusicArtistPlayerCarousel
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Shop admin screen + handlers.
 */
class MAPC_Admin_Shop {

	/**
	 * Singleton instance.
	 *
	 * @var MAPC_Admin_Shop|null
	 */
	private static $instance = null;

	/**
	 * Get the singleton instance.
	 *
	 * @return MAPC_Admin_Shop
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
		add_action( 'admin_post_mapc_shop_settings', array( $this, 'handle_save_settings' ) );
		add_action( 'admin_post_mapc_sync_product', array( $this, 'handle_sync_product' ) );
		add_action( 'admin_post_mapc_unsync_product', array( $this, 'handle_unsync_product' ) );
		add_action( 'admin_post_mapc_sync_all', array( $this, 'handle_sync_all' ) );
	}

	/**
	 * Render the Shop screen.
	 *
	 * @return void
	 */
	public static function render() {
		if ( ! current_user_can( MAPC_Admin::capability() ) ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', 'music-artist-player-carousel' ) );
		}

		$active   = MAPC_Woo::is_active();
		$settings = MAPC_Woo::settings();
		$tracks   = MAPC_Track::get_all();

		// Report period + filters.
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- read-only view.
		$period = isset( $_GET['period'] ) ? sanitize_key( wp_unslash( $_GET['period'] ) ) : 'month';
		if ( ! array_key_exists( $period, MAPC_Sales::periods() ) ) {
			$period = 'month';
		}
		$artist_filter = isset( $_GET['artist'] ) ? absint( $_GET['artist'] ) : 0;
		$orderby       = isset( $_GET['orderby'] ) && 'title' === $_GET['orderby'] ? 'title' : 'revenue';
		// phpcs:enable WordPress.Security.NonceVerification.Recommended

		$sales = $active ? MAPC_Sales::get_track_sales( $period ) : array();

		if ( $artist_filter > 0 ) {
			$artist_track_ids = MAPC_Credit::track_ids_for_artist( $artist_filter );
			$sales            = array_intersect_key( $sales, array_flip( $artist_track_ids ) );
		}

		$totals      = MAPC_Sales::get_totals( $sales );
		$attribution = MAPC_Sales::get_attribution( $sales, MAPC_Credit::ROLE_RELEASE );
		$artists     = MAPC_Artist::get_all();

		// Best-selling first by default.
		uasort(
			$sales,
			static function ( $a, $b ) use ( $orderby ) {
				if ( 'title' === $orderby ) {
					return strcmp( get_the_title( $a['track_id'] ?? 0 ), get_the_title( $b['track_id'] ?? 0 ) );
				}
				return $b['total'] <=> $a['total'];
			}
		);

		include MAPC_PATH . 'includes/admin/views/shop.php';
	}

	/**
	 * Save shop settings.
	 *
	 * @return void
	 */
	public function handle_save_settings() {
		if ( ! current_user_can( MAPC_Admin::capability() ) ) {
			wp_die( esc_html__( 'You do not have permission to do that.', 'music-artist-player-carousel' ) );
		}

		check_admin_referer( 'mapc_shop_settings' );

		MAPC_Woo::update_settings( $_POST ); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- verified above.

		MAPC_Admin::redirect( 'mapc-shop', array(), 'saved' );
	}

	/**
	 * Sync a single track's product.
	 *
	 * @return void
	 */
	public function handle_sync_product() {
		if ( ! current_user_can( MAPC_Admin::capability() ) ) {
			wp_die( esc_html__( 'You do not have permission to do that.', 'music-artist-player-carousel' ) );
		}

		$track_id = isset( $_GET['track'] ) ? absint( $_GET['track'] ) : 0;
		check_admin_referer( 'mapc_sync_product_' . $track_id );

		$result = MAPC_Woo::ensure_product( $track_id );

		if ( is_wp_error( $result ) ) {
			MAPC_Admin::redirect( 'mapc-shop', array(), 'error', $result->get_error_message() );
		}

		MAPC_Admin::redirect( 'mapc-shop', array(), 'saved', __( 'Product created / updated.', 'music-artist-player-carousel' ) );
	}

	/**
	 * Remove a track's product link.
	 *
	 * @return void
	 */
	public function handle_unsync_product() {
		if ( ! current_user_can( MAPC_Admin::capability() ) ) {
			wp_die( esc_html__( 'You do not have permission to do that.', 'music-artist-player-carousel' ) );
		}

		$track_id = isset( $_GET['track'] ) ? absint( $_GET['track'] ) : 0;
		check_admin_referer( 'mapc_unsync_product_' . $track_id );

		MAPC_Woo::delete_product( $track_id );

		MAPC_Admin::redirect( 'mapc-shop', array(), 'deleted' );
	}

	/**
	 * Sync every sellable track.
	 *
	 * @return void
	 */
	public function handle_sync_all() {
		if ( ! current_user_can( MAPC_Admin::capability() ) ) {
			wp_die( esc_html__( 'You do not have permission to do that.', 'music-artist-player-carousel' ) );
		}

		check_admin_referer( 'mapc_sync_all' );

		if ( ! MAPC_Woo::is_active() ) {
			MAPC_Admin::redirect( 'mapc-shop', array(), 'error', __( 'WooCommerce is not active.', 'music-artist-player-carousel' ) );
		}

		$count = 0;
		foreach ( MAPC_Track::get_all_ids() as $track_id ) {
			if ( 'yes' !== get_post_meta( $track_id, MAPC_Track::meta_key( 'sell' ), true ) ) {
				continue;
			}
			if ( ! is_wp_error( MAPC_Woo::ensure_product( $track_id ) ) ) {
				$count++;
			}
		}

		MAPC_Admin::redirect(
			'mapc-shop',
			array(),
			'saved',
			sprintf(
				/* translators: %d: number of products. */
				_n( '%d product synced.', '%d products synced.', $count, 'music-artist-player-carousel' ),
				$count
			)
		);
	}
}

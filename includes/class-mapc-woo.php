<?php
/**
 * WooCommerce integration.
 *
 * When WooCommerce is active the plugin can sell tracks without the user
 * having to create a product by hand. Each sellable track gets a hidden,
 * virtual, downloadable WooCommerce product whose downloadable file lives in
 * WooCommerce's protected uploads directory. The frontend "Buy" button links
 * straight into WooCommerce's add-to-cart / cart / checkout flow.
 *
 * Everything here is defensive: if WooCommerce is not active the plugin still
 * works, it simply exposes no shop features.
 *
 * @package MusicArtistPlayerCarousel
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * WooCommerce bridge.
 */
class MAPC_Woo {

	/**
	 * Settings option key.
	 */
	const OPTION = 'mapc_shop_settings';

	/**
	 * Whether WooCommerce is active and usable.
	 *
	 * @return bool
	 */
	public static function is_active() {
		return class_exists( 'WooCommerce' ) && function_exists( 'wc_get_product' );
	}

	/**
	 * Shop settings with defaults.
	 *
	 * @return array
	 */
	public static function settings() {
		$defaults = array(
			'enabled'       => 'yes',
			'buy_label'     => __( 'Buy', 'music-artist-player-carousel' ),
			'buy_symbol'    => 'no',
			'buy_action'    => 'add_to_cart',
			'protect_files' => 'yes',
		);

		$saved = get_option( self::OPTION, array() );
		if ( ! is_array( $saved ) ) {
			$saved = array();
		}

		return wp_parse_args( $saved, $defaults );
	}

	/**
	 * Persist shop settings from raw input.
	 *
	 * @param array $data Raw data.
	 * @return void
	 */
	public static function update_settings( $data ) {
		$actions = array( 'add_to_cart', 'cart', 'checkout' );

		$settings = array(
			'enabled'       => ( isset( $data['enabled'] ) && 'yes' === $data['enabled'] ) ? 'yes' : 'no',
			'buy_label'     => isset( $data['buy_label'] ) ? sanitize_text_field( wp_unslash( $data['buy_label'] ) ) : __( 'Buy', 'music-artist-player-carousel' ),
			'buy_symbol'    => ( isset( $data['buy_symbol'] ) && 'yes' === $data['buy_symbol'] ) ? 'yes' : 'no',
			'buy_action'    => isset( $data['buy_action'] ) && in_array( $data['buy_action'], $actions, true ) ? $data['buy_action'] : 'add_to_cart',
			'protect_files' => ( isset( $data['protect_files'] ) && 'yes' === $data['protect_files'] ) ? 'yes' : 'no',
		);

		if ( '' === $settings['buy_label'] ) {
			$settings['buy_label'] = __( 'Buy', 'music-artist-player-carousel' );
		}

		update_option( self::OPTION, $settings );
	}

	/**
	 * The WooCommerce protected uploads directory.
	 *
	 * @return array { path, url }
	 */
	public static function protected_dir() {
		$upload = wp_get_upload_dir();

		return array(
			'path' => trailingslashit( $upload['basedir'] ) . 'woocommerce_uploads',
			'url'  => trailingslashit( $upload['baseurl'] ) . 'woocommerce_uploads',
		);
	}

	/**
	 * Ensure the protected directory and its .htaccess exist.
	 *
	 * @return array { path, url }
	 */
	public static function ensure_protected_dir() {
		$dir = self::protected_dir();

		if ( ! file_exists( $dir['path'] ) ) {
			wp_mkdir_p( $dir['path'] );
		}

		$htaccess = trailingslashit( $dir['path'] ) . '.htaccess';
		if ( ! file_exists( $htaccess ) ) {
			@file_put_contents( $htaccess, "deny from all\n" ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged, WordPress.WP.AlternativeFunctions.file_system_read_file_put_contents
		}

		return $dir;
	}

	/**
	 * Resolve the local audio file path for a track, if any.
	 *
	 * @param int $track_id Track id.
	 * @return string Absolute path or empty string.
	 */
	public static function local_file_path( $track_id ) {
		$attachment_id = (int) get_post_meta( $track_id, MAPC_Track::meta_key( 'local_id' ), true );
		if ( $attachment_id > 0 ) {
			$path = get_attached_file( $attachment_id );
			if ( $path && file_exists( $path ) ) {
				return $path;
			}
		}

		$url = (string) get_post_meta( $track_id, MAPC_Track::meta_key( 'local_url' ), true );
		if ( '' === $url ) {
			return '';
		}

		$upload = wp_get_upload_dir();
		if ( 0 === strpos( $url, $upload['baseurl'] ) ) {
			$path = $upload['basedir'] . substr( $url, strlen( $upload['baseurl'] ) );
			if ( file_exists( $path ) ) {
				return $path;
			}
		}

		return '';
	}

	/**
	 * Copy a file into the protected directory.
	 *
	 * @param string $source_path Absolute source path.
	 * @return array|WP_Error { path, url, name }
	 */
	public static function copy_to_protected( $source_path ) {
		if ( ! file_exists( $source_path ) ) {
			return new WP_Error( 'mapc_woo_missing_file', __( 'The source audio file could not be found.', 'music-artist-player-carousel' ) );
		}

		$dir      = self::ensure_protected_dir();
		$filename = wp_unique_filename( $dir['path'], basename( $source_path ) );
		$dest     = trailingslashit( $dir['path'] ) . $filename;

		if ( ! @copy( $source_path, $dest ) ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
			return new WP_Error( 'mapc_woo_copy_failed', __( 'Could not copy the audio file into the WooCommerce protected directory.', 'music-artist-player-carousel' ) );
		}

		return array(
			'path' => $dest,
			'url'  => trailingslashit( $dir['url'] ) . $filename,
			'name' => $filename,
		);
	}

	/**
	 * Create or update the WooCommerce product for a track.
	 *
	 * @param int $track_id Track id.
	 * @return int|WP_Error Product id on success.
	 */
	public static function ensure_product( $track_id ) {
		if ( ! self::is_active() ) {
			return new WP_Error( 'mapc_woo_inactive', __( 'WooCommerce is not active.', 'music-artist-player-carousel' ) );
		}

		$track = MAPC_Track::get( $track_id );
		if ( ! $track ) {
			return new WP_Error( 'mapc_woo_no_track', __( 'Track not found.', 'music-artist-player-carousel' ) );
		}

		$product_id = (int) get_post_meta( $track_id, MAPC_Track::meta_key( 'product_id' ), true );
		$product    = $product_id > 0 ? wc_get_product( $product_id ) : false;

		if ( ! $product ) {
			$product    = new WC_Product_Simple();
			$product_id = 0;
		}

		$product->set_name( '' !== $track['title'] ? $track['title'] : __( 'Untitled track', 'music-artist-player-carousel' ) );
		$product->set_status( 'publish' );
		$product->set_catalog_visibility( 'hidden' );
		$product->set_virtual( true );
		$product->set_downloadable( true );
		$product->set_sold_individually( true );

		$price = self::normalize_price( $track['price'] );
		if ( '' !== $price ) {
			$product->set_regular_price( $price );
			$product->set_price( $price );
		}

		if ( '' !== $track['description'] ) {
			$product->set_short_description( $track['description'] );
		}

		if ( $track['cover_id'] > 0 ) {
			$product->set_image_id( (int) $track['cover_id'] );
		}

		if ( class_exists( 'WC_Product_Download' ) ) {
			$download_url = '';

			$private = MAPC_Storage::file_for_track( $track_id );
			if ( '' !== $private ) {
				$dir          = MAPC_Storage::dir();
				$download_url = trailingslashit( $dir['url'] ) . $private;
			} elseif ( 'yes' === self::settings()['protect_files'] ) {
				$source = self::local_file_path( $track_id );
				if ( '' !== $source ) {
					$copied = self::copy_to_protected( $source );
					if ( ! is_wp_error( $copied ) ) {
						$download_url = $copied['url'];
					}
				}
			}

			if ( '' !== $download_url ) {
				$download = new WC_Product_Download();
				$download->set_name( $track['title'] );
				$download->set_file( $download_url );
				$product->set_downloads( array( $download ) );
			}
		}

		$new_id = $product->save();

		if ( ! $new_id ) {
			return new WP_Error( 'mapc_woo_save_failed', __( 'Could not save the WooCommerce product.', 'music-artist-player-carousel' ) );
		}

		update_post_meta( $track_id, MAPC_Track::meta_key( 'product_id' ), (int) $new_id );

		return (int) $new_id;
	}

	/**
	 * Normalise a price string to a WooCommerce decimal (or empty).
	 *
	 * @param string $price Raw price.
	 * @return string
	 */
	public static function normalize_price( $price ) {
		$price = trim( (string) $price );
		if ( '' === $price ) {
			return '';
		}

		$price = preg_replace( '/[^0-9.,]/', '', $price );
		$price = str_replace( ',', '.', $price );

		return is_numeric( $price ) ? $price : '';
	}

	/**
	 * Build the buy URL for a product based on the chosen action.
	 *
	 * @param int $product_id Product id.
	 * @return string
	 */
	public static function buy_url( $product_id ) {
		$settings = self::settings();
		$product_id = (int) $product_id;

		if ( 'cart' === $settings['buy_action'] && function_exists( 'wc_get_cart_url' ) ) {
			return wc_get_cart_url();
		}

		if ( 'checkout' === $settings['buy_action'] && function_exists( 'wc_get_checkout_url' ) ) {
			return wc_get_checkout_url();
		}

		$base = function_exists( 'wc_get_cart_url' ) ? wc_get_cart_url() : home_url( '/' );

		return add_query_arg( 'add-to-cart', $product_id, $base );
	}

	/**
	 * Whether a track has a live product.
	 *
	 * @param int $track_id Track id.
	 * @return int Product id, or 0.
	 */
	public static function product_id_for_track( $track_id ) {
		$product_id = (int) get_post_meta( $track_id, MAPC_Track::meta_key( 'product_id' ), true );
		if ( $product_id <= 0 ) {
			return 0;
		}
		if ( 'publish' !== get_post_status( $product_id ) ) {
			return 0;
		}
		return $product_id;
	}

	/**
	 * Plain-text price for display next to the Buy button.
	 *
	 * @param int $track_id Track id.
	 * @return string
	 */
	public static function price_display( $track_id ) {
		$price = self::normalize_price( (string) get_post_meta( $track_id, MAPC_Track::meta_key( 'price' ), true ) );
		if ( '' === $price ) {
			return '';
		}

		if ( function_exists( 'wc_price' ) ) {
			$formatted = wp_strip_all_tags( wc_price( $price ) );
			return trim( html_entity_decode( $formatted, ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
		}

		return $price;
	}

	/**
	 * Admin URL to edit the linked product.
	 *
	 * @param int $product_id Product id.
	 * @return string
	 */
	public static function product_edit_url( $product_id ) {
		return admin_url( 'post.php?post=' . (int) $product_id . '&action=edit' );
	}

	/**
	 * Delete the linked product for a track.
	 *
	 * @param int $track_id Track id.
	 * @return void
	 */
	public static function delete_product( $track_id ) {
		$product_id = (int) get_post_meta( $track_id, MAPC_Track::meta_key( 'product_id' ), true );
		if ( $product_id > 0 ) {
			wp_delete_post( $product_id, true );
			delete_post_meta( $track_id, MAPC_Track::meta_key( 'product_id' ) );
		}
	}
}

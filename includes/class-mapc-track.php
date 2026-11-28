<?php
/**
 * Track model.
 *
 * Wraps a track post and its meta in a tidy, sanitised API used by both the
 * admin screens and the frontend shortcode.
 *
 * @package MusicArtistPlayerCarousel
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Track data access.
 */
class MAPC_Track {

	/**
	 * Meta key prefix.
	 */
	const META_PREFIX = '_mapc_';

	/**
	 * Build a fully prefixed meta key.
	 *
	 * @param string $suffix Meta key suffix.
	 * @return string
	 */
	public static function meta_key( $suffix ) {
		return self::META_PREFIX . $suffix;
	}

	/**
	 * Whether a post is a track.
	 *
	 * @param int $id Post id.
	 * @return bool
	 */
	public static function exists( $id ) {
		return MAPC_Post_Types::is_type( (int) $id, MAPC_TRACK_POST_TYPE );
	}

	/**
	 * Fetch a track as a sanitised array.
	 *
	 * @param int $id Track id.
	 * @return array|null
	 */
	public static function get( $id ) {
		$id = (int) $id;
		if ( ! self::exists( $id ) ) {
			return null;
		}

		$post = get_post( $id );

		return array(
			'id'           => $id,
			'title'        => $post->post_title,
			'artist'       => (string) get_post_meta( $id, self::meta_key( 'artist' ), true ),
			'cover_id'     => (int) get_post_meta( $id, self::meta_key( 'cover_id' ), true ),
			'source_type'  => (string) get_post_meta( $id, self::meta_key( 'source_type' ), true ),
			'local_url'    => (string) get_post_meta( $id, self::meta_key( 'local_url' ), true ),
			'local_id'     => (int) get_post_meta( $id, self::meta_key( 'local_id' ), true ),
			'soundcloud'   => (string) get_post_meta( $id, self::meta_key( 'soundcloud_url' ), true ),
			'audius'       => (string) get_post_meta( $id, self::meta_key( 'audius_url' ), true ),
			'release'      => (string) get_post_meta( $id, self::meta_key( 'release' ), true ),
			'description'  => (string) get_post_meta( $id, self::meta_key( 'description' ), true ),
			'clip_start'   => (int) get_post_meta( $id, self::meta_key( 'clip_start' ), true ),
			'clip_end'     => (int) get_post_meta( $id, self::meta_key( 'clip_end' ), true ),
			'sell'         => (string) get_post_meta( $id, self::meta_key( 'sell' ), true ),
			'price'        => (string) get_post_meta( $id, self::meta_key( 'price' ), true ),
			'product_id'   => (int) get_post_meta( $id, self::meta_key( 'product_id' ), true ),
			'links'        => self::get_links( $id ),
		);
	}

	/**
	 * Fetch all tracks ordered by title.
	 *
	 * @param array $args Optional WP_Query overrides.
	 * @return int[]
	 */
	public static function get_all_ids( $args = array() ) {
		$defaults = array(
			'post_type'      => MAPC_TRACK_POST_TYPE,
			'post_status'    => 'publish',
			'posts_per_page' => -1,
			'orderby'        => 'title',
			'order'          => 'ASC',
			'fields'         => 'ids',
			'no_found_rows'  => true,
		);

		$query = new WP_Query( array_merge( $defaults, $args ) );
		return array_map( 'intval', $query->posts );
	}

	/**
	 * Fetch every track as an array of data.
	 *
	 * @return array
	 */
	public static function get_all() {
		$tracks = array();
		foreach ( self::get_all_ids() as $id ) {
			$tracks[] = self::get( $id );
		}
		return $tracks;
	}

	/**
	 * Get the purchase/streaming links for a track.
	 *
	 * @param int $id Track id.
	 * @return array
	 */
	public static function get_links( $id ) {
		$raw   = get_post_meta( $id, self::meta_key( 'links' ), true );
		$links = array();

		if ( ! is_array( $raw ) ) {
			return $links;
		}

		foreach ( $raw as $link ) {
			if ( ! is_array( $link ) ) {
				continue;
			}
			$label = isset( $link['label'] ) ? trim( (string) $link['label'] ) : '';
			$url   = isset( $link['url'] ) ? trim( (string) $link['url'] ) : '';
			if ( '' === $url ) {
				continue;
			}
			$links[] = array(
				'label' => '' !== $label ? $label : __( 'Listen', 'music-artist-player-carousel' ),
				'url'   => $url,
			);
		}

		return $links;
	}

	/**
	 * Create or update a track.
	 *
	 * @param int   $id   Track id (0 to create).
	 * @param array $data Raw, untrusted data (usually $_POST).
	 * @return int|WP_Error Track id on success.
	 */
	public static function save( $id, $data ) {
		$id = (int) $id;

		$title = isset( $data['title'] ) ? sanitize_text_field( wp_unslash( $data['title'] ) ) : '';
		if ( '' === $title ) {
			return new WP_Error( 'mapc_missing_title', __( 'A track title is required.', 'music-artist-player-carousel' ) );
		}

		$source_type = isset( $data['source_type'] ) ? sanitize_key( $data['source_type'] ) : '';
		if ( ! MAPC_Plugin::instance()->providers()->get( $source_type ) ) {
			$source_type = MAPC_Plugin::instance()->providers()->default_id();
		}

		$postarr = array(
			'post_type'   => MAPC_TRACK_POST_TYPE,
			'post_title'  => $title,
			'post_status' => 'publish',
		);
		if ( $id > 0 ) {
			$postarr['ID'] = $id;
		}

		$result = $id > 0 ? wp_update_post( $postarr, true ) : wp_insert_post( $postarr, true );
		if ( is_wp_error( $result ) ) {
			return $result;
		}
		$id = (int) $result;

		update_post_meta( $id, self::meta_key( 'artist' ), isset( $data['artist'] ) ? sanitize_text_field( wp_unslash( $data['artist'] ) ) : '' );
		update_post_meta( $id, self::meta_key( 'cover_id' ), isset( $data['cover_id'] ) ? absint( $data['cover_id'] ) : 0 );
		update_post_meta( $id, self::meta_key( 'source_type' ), $source_type );
		update_post_meta( $id, self::meta_key( 'release' ), isset( $data['release'] ) ? sanitize_text_field( wp_unslash( $data['release'] ) ) : '' );
		update_post_meta( $id, self::meta_key( 'description' ), isset( $data['description'] ) ? wp_kses_post( wp_unslash( $data['description'] ) ) : '' );
		update_post_meta( $id, self::meta_key( 'clip_start' ), self::parse_time( isset( $data['clip_start'] ) ? $data['clip_start'] : '' ) );
		update_post_meta( $id, self::meta_key( 'clip_end' ), self::parse_time( isset( $data['clip_end'] ) ? $data['clip_end'] : '' ) );
		update_post_meta( $id, self::meta_key( 'sell' ), ( isset( $data['sell'] ) && 'yes' === $data['sell'] ) ? 'yes' : 'no' );
		update_post_meta( $id, self::meta_key( 'price' ), isset( $data['price'] ) ? sanitize_text_field( wp_unslash( $data['price'] ) ) : '' );

		update_post_meta( $id, self::meta_key( 'local_url' ), isset( $data['local_url'] ) ? esc_url_raw( wp_unslash( $data['local_url'] ) ) : '' );
		update_post_meta( $id, self::meta_key( 'local_id' ), isset( $data['local_id'] ) ? absint( $data['local_id'] ) : 0 );
		update_post_meta( $id, self::meta_key( 'soundcloud_url' ), isset( $data['soundcloud_url'] ) ? esc_url_raw( wp_unslash( $data['soundcloud_url'] ) ) : '' );
		update_post_meta( $id, self::meta_key( 'audius_url' ), isset( $data['audius_url'] ) ? esc_url_raw( wp_unslash( $data['audius_url'] ) ) : '' );
		update_post_meta( $id, self::meta_key( 'youtube_url' ), isset( $data['youtube_url'] ) ? esc_url_raw( wp_unslash( $data['youtube_url'] ) ) : '' );
		update_post_meta( $id, self::meta_key( 'youtube_show_video' ), ( isset( $data['youtube_show_video'] ) && 'yes' === $data['youtube_show_video'] ) ? 'yes' : 'no' );
		update_post_meta( $id, self::meta_key( 'external_url' ), isset( $data['external_url'] ) ? esc_url_raw( wp_unslash( $data['external_url'] ) ) : '' );
		update_post_meta( $id, self::meta_key( 'external_label' ), isset( $data['external_label'] ) ? sanitize_text_field( wp_unslash( $data['external_label'] ) ) : '' );
		update_post_meta( $id, self::meta_key( 'external_show_link' ), ( isset( $data['external_show_link'] ) && 'yes' === $data['external_show_link'] ) ? 'yes' : 'no' );

		update_post_meta( $id, self::meta_key( 'links' ), self::sanitize_links( isset( $data['links'] ) ? $data['links'] : array() ) );

		return $id;
	}

	/**
	 * Sanitise a repeater of purchase/streaming links.
	 *
	 * @param array $links Raw links.
	 * @return array
	 */
	public static function sanitize_links( $links ) {
		$clean = array();
		if ( ! is_array( $links ) ) {
			return $clean;
		}

		foreach ( $links as $link ) {
			if ( ! is_array( $link ) ) {
				continue;
			}
			$url = isset( $link['url'] ) ? esc_url_raw( wp_unslash( $link['url'] ) ) : '';
			if ( '' === $url ) {
				continue;
			}
			$clean[] = array(
				'label' => isset( $link['label'] ) ? sanitize_text_field( wp_unslash( $link['label'] ) ) : '',
				'url'   => $url,
			);
		}

		return $clean;
	}

	/**
	 * Delete a track and its meta.
	 *
	 * @param int $id Track id.
	 * @return bool
	 */
	public static function delete( $id ) {
		if ( ! self::exists( $id ) ) {
			return false;
		}
		return (bool) wp_delete_post( (int) $id, true );
	}

	/**
	 * Resolve cover artwork URLs.
	 *
	 * @param int    $id   Track id.
	 * @param string $size Image size.
	 * @return array { full, thumb, alt }
	 */
	public static function get_cover( $id, $size = 'large' ) {
		$cover_id = (int) get_post_meta( $id, self::meta_key( 'cover_id' ), true );

		if ( $cover_id > 0 ) {
			$full  = wp_get_attachment_image_url( $cover_id, 'full' );
			$thumb = wp_get_attachment_image_url( $cover_id, $size );
			$alt   = (string) get_post_meta( $cover_id, '_wp_attachment_image_alt', true );

			if ( $full ) {
				return array(
					'full'  => $full,
					'thumb' => $thumb ? $thumb : $full,
					'alt'   => $alt,
				);
			}
		}

		return array(
			'full'  => '',
			'thumb' => '',
			'alt'   => '',
		);
	}

	/**
	 * Parse a human time value into seconds.
	 *
	 * Accepts "90", "1:30", "01:30" or "1:02:03". Empty input returns 0.
	 *
	 * @param mixed $value Raw value.
	 * @return int
	 */
	public static function parse_time( $value ) {
		$value = trim( (string) $value );
		if ( '' === $value ) {
			return 0;
		}

		if ( preg_match( '/^(\d+)[.,\s](\d{1,2})[.,\s](\d{2})$/', $value, $m ) ) {
			return ( (int) $m[1] ) * 3600 + ( (int) $m[2] ) * 60 + (int) $m[3];
		}

		// People type timestamps as 2:30, 2.30, 2,30 or 2 30. Only reinterpret
		// the dot/comma/space forms when the trailing group is exactly two
		// digits, so a genuine decimal such as 12.5 keeps its old meaning.
		if ( preg_match( '/^(\d+)[.,\s](\d{2})$/', $value, $m ) ) {
			return ( (int) $m[1] ) * 60 + (int) $m[2];
		}

		if ( preg_match( '/^(\d+):(\d{1,2}):(\d{1,2})$/', $value, $m ) ) {
			return ( (int) $m[1] ) * 3600 + ( (int) $m[2] ) * 60 + (int) $m[3];
		}

		if ( preg_match( '/^(\d+):(\d{1,2})$/', $value, $m ) ) {
			return ( (int) $m[1] ) * 60 + (int) $m[2];
		}

		return max( 0, (int) $value );
	}

	/**
	 * Format seconds as m:ss (or h:mm:ss).
	 *
	 * @param int $seconds Seconds.
	 * @return string
	 */
	public static function format_time( $seconds ) {
		$seconds = max( 0, (int) $seconds );
		$hours   = (int) floor( $seconds / 3600 );
		$minutes = (int) floor( ( $seconds % 3600 ) / 60 );
		$secs    = $seconds % 60;

		if ( $hours > 0 ) {
			return sprintf( '%d:%02d:%02d', $hours, $minutes, $secs );
		}

		return sprintf( '%d:%02d', $minutes, $secs );
	}

	/**
	 * Build the responsive cover payload used by the carousel.
	 *
	 * Returns the plugin's own square crops with a srcset so phones and
	 * desktops are served the appropriate file.
	 *
	 * @param int $id Track id.
	 * @return array { src, srcset, sizes, alt }
	 */
	public static function get_frontend_cover( $id ) {
		$empty    = array(
			'src'    => '',
			'srcset' => '',
			'sizes'  => MAPC_Images::sizes_attr(),
			'alt'    => '',
		);
		$cover_id = (int) get_post_meta( $id, self::meta_key( 'cover_id' ), true );

		if ( $cover_id <= 0 ) {
			return $empty;
		}

		$src = wp_get_attachment_image_url( $cover_id, MAPC_Images::SIZE );
		if ( ! $src ) {
			$src = wp_get_attachment_image_url( $cover_id, 'large' );
		}
		if ( ! $src ) {
			$src = wp_get_attachment_image_url( $cover_id, 'full' );
		}
		if ( ! $src ) {
			return $empty;
		}

		$srcset = wp_get_attachment_image_srcset( $cover_id, MAPC_Images::SIZE );
		if ( ! $srcset ) {
			$srcset = wp_get_attachment_image_srcset( $cover_id, 'large' );
		}

		return array(
			'src'    => $src,
			'srcset' => $srcset ? $srcset : '',
			'sizes'  => MAPC_Images::sizes_attr(),
			'alt'    => (string) get_post_meta( $cover_id, '_wp_attachment_image_alt', true ),
		);
	}

	/**
	 * Build the frontend payload for a track.
	 *
	 * @param int $id Track id.
	 * @return array|null
	 */
	public static function to_frontend( $id ) {
		$track = self::get( $id );
		if ( ! $track ) {
			return null;
		}

		$provider = MAPC_Plugin::instance()->get_provider( $track['source_type'] );
		$source   = $provider ? $provider->get_frontend_config( $id ) : null;

		$buy = null;
		if ( 'yes' === $track['sell'] && MAPC_Woo::is_active() && 'yes' === MAPC_Woo::settings()['enabled'] ) {
			$product_id = MAPC_Woo::product_id_for_track( $id );
			if ( $product_id > 0 ) {
				$settings = MAPC_Woo::settings();
				$buy      = array(
					'url'    => MAPC_Woo::buy_url( $product_id ),
					'label'  => $settings['buy_label'],
					'symbol' => 'yes' === $settings['buy_symbol'] ? '🛒' : '',
					'price'  => MAPC_Woo::price_display( $id ),
				);
			}
		}

		return array(
			'id'          => $track['id'],
			'title'       => $track['title'],
			'artist'      => $track['artist'],
			'release'     => $track['release'],
			'description' => $track['description'],
			'cover'       => self::get_frontend_cover( $id ),
			'links'       => $track['links'],
			'clip'        => array(
				'start' => (int) $track['clip_start'],
				'end'   => (int) $track['clip_end'],
			),
			'buy'         => $buy,
			'source'      => $source,
			'hasSource'   => null !== $source,
		);
	}
}

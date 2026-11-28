<?php
/**
 * Mixtape model.
 *
 * A mixtape is a single continuous mix with timestamped cues. As the mix
 * plays, the current cue (track title, artist, buy link) is shown — like
 * YouTube chapters. It is a separate entity from playlists and tracks.
 *
 * The audio source reuses the same meta keys as tracks so the existing audio
 * providers (local, SoundCloud, Audius, YouTube) work unchanged.
 *
 * @package MusicArtistPlayerCarousel
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Mixtape data access.
 */
class MAPC_Mixtape {

	/**
	 * Meta key prefix.
	 */
	const META_PREFIX = '_mapc_mixtape_';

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
	 * Whether a post is a mixtape.
	 *
	 * @param int $id Post id.
	 * @return bool
	 */
	public static function exists( $id ) {
		return MAPC_Post_Types::is_type( (int) $id, MAPC_MIXTAPE_POST_TYPE );
	}

	/**
	 * Fetch a mixtape as a sanitised array.
	 *
	 * @param int $id Mixtape id.
	 * @return array|null
	 */
	public static function get( $id ) {
		$id = (int) $id;
		if ( ! self::exists( $id ) ) {
			return null;
		}

		$post = get_post( $id );

		return array(
			'id'          => $id,
			'title'       => $post->post_title,
			'description' => (string) get_post_meta( $id, self::meta_key( 'description' ), true ),
			'cover_id'    => (int) get_post_meta( $id, self::meta_key( 'cover_id' ), true ),
			'source_type' => (string) get_post_meta( $id, MAPC_Track::meta_key( 'source_type' ), true ),
			'local_url'   => (string) get_post_meta( $id, MAPC_Track::meta_key( 'local_url' ), true ),
			'local_id'    => (int) get_post_meta( $id, MAPC_Track::meta_key( 'local_id' ), true ),
			'soundcloud'  => (string) get_post_meta( $id, MAPC_Track::meta_key( 'soundcloud_url' ), true ),
			'audius'      => (string) get_post_meta( $id, MAPC_Track::meta_key( 'audius_url' ), true ),
			'youtube'     => (string) get_post_meta( $id, MAPC_Track::meta_key( 'youtube_url' ), true ),
			'cues'        => self::get_cues( $id ),
		);
	}

	/**
	 * Cues for a mixtape, sorted by time.
	 *
	 * @param int $id Mixtape id.
	 * @return array
	 */
	public static function get_cues( $id ) {
		$raw = get_post_meta( (int) $id, self::meta_key( 'cues' ), true );
		if ( ! is_array( $raw ) ) {
			return array();
		}

		$cues = array();
		foreach ( $raw as $cue ) {
			if ( ! is_array( $cue ) ) {
				continue;
			}
			$time  = MAPC_Track::parse_time( isset( $cue['time'] ) ? $cue['time'] : '' );
			$title = isset( $cue['title'] ) ? trim( (string) $cue['title'] ) : '';
			if ( 0 === $time && '' === $title ) {
				continue;
			}
			$cues[] = array(
				'time'   => $time,
				'title'  => $title,
				'artist' => isset( $cue['artist'] ) ? trim( (string) $cue['artist'] ) : '',
				'label'  => isset( $cue['label'] ) ? trim( (string) $cue['label'] ) : '',
				'url'    => isset( $cue['url'] ) ? trim( (string) $cue['url'] ) : '',
			);
		}

		usort(
			$cues,
			static function ( $a, $b ) {
				return $a['time'] - $b['time'];
			}
		);

		return $cues;
	}

	/**
	 * Fetch all mixtapes.
	 *
	 * @param array $args Optional WP_Query overrides.
	 * @return array
	 */
	public static function get_all( $args = array() ) {
		$defaults = array(
			'post_type'      => MAPC_MIXTAPE_POST_TYPE,
			'post_status'    => 'publish',
			'posts_per_page' => -1,
			'orderby'        => 'date',
			'order'          => 'DESC',
		);

		$query = new WP_Query( array_merge( $defaults, $args ) );

		$mixtapes = array();
		foreach ( $query->posts as $post ) {
			$mixtape = self::get( $post->ID );
			if ( $mixtape ) {
				$mixtapes[] = $mixtape;
			}
		}

		return $mixtapes;
	}

	/**
	 * Create or update a mixtape.
	 *
	 * @param int   $id   Mixtape id (0 to create).
	 * @param array $data Raw, untrusted data.
	 * @return int|WP_Error
	 */
	public static function save( $id, $data ) {
		$id = (int) $id;

		$title = isset( $data['title'] ) ? sanitize_text_field( wp_unslash( $data['title'] ) ) : '';
		if ( '' === $title ) {
			return new WP_Error( 'mapc_mixtape_title', __( 'A mixtape name is required.', 'music-artist-player-carousel' ) );
		}

		$postarr = array(
			'post_type'   => MAPC_MIXTAPE_POST_TYPE,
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

		$source_type = isset( $data['source_type'] ) ? sanitize_key( $data['source_type'] ) : '';
		if ( ! MAPC_Plugin::instance()->providers()->get( $source_type ) ) {
			$source_type = MAPC_Plugin::instance()->providers()->default_id();
		}

		update_post_meta( $id, self::meta_key( 'description' ), isset( $data['description'] ) ? wp_kses_post( wp_unslash( $data['description'] ) ) : '' );
		update_post_meta( $id, self::meta_key( 'cover_id' ), isset( $data['cover_id'] ) ? absint( $data['cover_id'] ) : 0 );

		update_post_meta( $id, MAPC_Track::meta_key( 'source_type' ), $source_type );
		update_post_meta( $id, MAPC_Track::meta_key( 'local_url' ), isset( $data['local_url'] ) ? esc_url_raw( wp_unslash( $data['local_url'] ) ) : '' );
		update_post_meta( $id, MAPC_Track::meta_key( 'local_id' ), isset( $data['local_id'] ) ? absint( $data['local_id'] ) : 0 );
		update_post_meta( $id, MAPC_Track::meta_key( 'soundcloud_url' ), isset( $data['soundcloud_url'] ) ? esc_url_raw( wp_unslash( $data['soundcloud_url'] ) ) : '' );
		update_post_meta( $id, MAPC_Track::meta_key( 'audius_url' ), isset( $data['audius_url'] ) ? esc_url_raw( wp_unslash( $data['audius_url'] ) ) : '' );
		update_post_meta( $id, MAPC_Track::meta_key( 'youtube_url' ), isset( $data['youtube_url'] ) ? esc_url_raw( wp_unslash( $data['youtube_url'] ) ) : '' );
		update_post_meta( $id, MAPC_Track::meta_key( 'external_url' ), isset( $data['external_url'] ) ? esc_url_raw( wp_unslash( $data['external_url'] ) ) : '' );
		update_post_meta( $id, MAPC_Track::meta_key( 'external_label' ), isset( $data['external_label'] ) ? sanitize_text_field( wp_unslash( $data['external_label'] ) ) : '' );
		update_post_meta( $id, MAPC_Track::meta_key( 'external_show_link' ), ( isset( $data['external_show_link'] ) && 'yes' === $data['external_show_link'] ) ? 'yes' : 'no' );

		update_post_meta( $id, self::meta_key( 'cues' ), self::sanitize_cues( isset( $data['cues'] ) ? $data['cues'] : array() ) );

		return $id;
	}

	/**
	 * Sanitise the cue repeater.
	 *
	 * @param array $cues Raw cues.
	 * @return array
	 */
	public static function sanitize_cues( $cues ) {
		$clean = array();
		if ( ! is_array( $cues ) ) {
			return $clean;
		}

		foreach ( $cues as $cue ) {
			if ( ! is_array( $cue ) ) {
				continue;
			}
			$time  = isset( $cue['time'] ) ? sanitize_text_field( wp_unslash( $cue['time'] ) ) : '';
			$title = isset( $cue['title'] ) ? sanitize_text_field( wp_unslash( $cue['title'] ) ) : '';
			if ( '' === trim( $time ) && '' === trim( $title ) ) {
				continue;
			}
			$clean[] = array(
				'time'   => $time,
				'title'  => $title,
				'artist' => isset( $cue['artist'] ) ? sanitize_text_field( wp_unslash( $cue['artist'] ) ) : '',
				'label'  => isset( $cue['label'] ) ? sanitize_text_field( wp_unslash( $cue['label'] ) ) : '',
				'url'    => isset( $cue['url'] ) ? esc_url_raw( wp_unslash( $cue['url'] ) ) : '',
			);
		}

		return $clean;
	}

	/**
	 * Delete a mixtape.
	 *
	 * @param int $id Mixtape id.
	 * @return bool
	 */
	public static function delete( $id ) {
		if ( ! self::exists( $id ) ) {
			return false;
		}
		return (bool) wp_delete_post( (int) $id, true );
	}

	/**
	 * Cover artwork for a mixtape.
	 *
	 * @param int    $id   Mixtape id.
	 * @param string $size Image size.
	 * @return array { src, srcset, sizes, alt }
	 */
	public static function get_cover( $id, $size = 'mapc-cover' ) {
		$cover_id = (int) get_post_meta( (int) $id, self::meta_key( 'cover_id' ), true );
		$empty    = array(
			'src'    => '',
			'srcset' => '',
			'sizes'  => MAPC_Images::sizes_attr(),
			'alt'    => '',
		);

		if ( $cover_id <= 0 ) {
			return $empty;
		}

		$src = wp_get_attachment_image_url( $cover_id, $size );
		if ( ! $src ) {
			$src = wp_get_attachment_image_url( $cover_id, 'large' );
		}
		if ( ! $src ) {
			return $empty;
		}

		$srcset = wp_get_attachment_image_srcset( $cover_id, $size );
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
	 * Build the frontend payload for a mixtape.
	 *
	 * @param int $id Mixtape id.
	 * @return array|null
	 */
	public static function to_frontend( $id ) {
		$mixtape = self::get( $id );
		if ( ! $mixtape ) {
			return null;
		}

		$provider = MAPC_Plugin::instance()->get_provider( $mixtape['source_type'] );
		$source   = $provider ? $provider->get_frontend_config( $id ) : null;

		$track = array(
			'id'          => $mixtape['id'],
			'title'       => $mixtape['title'],
			'artist'      => '',
			'release'     => '',
			'description' => $mixtape['description'],
			'cover'       => self::get_cover( $id ),
			'links'       => array(),
			'clip'        => array(
				'start' => 0,
				'end'   => 0,
			),
			'buy'         => null,
			'source'      => $source,
			'hasSource'   => null !== $source,
		);

		return array(
			'id'      => $mixtape['id'],
			'title'   => $mixtape['title'],
			'cues'    => $mixtape['cues'],
			'tracks'  => array( $track ),
		);
	}
}

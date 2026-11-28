<?php
/**
 * Playlist model.
 *
 * Playlists reference tracks by id in an explicit order, so a track can live
 * in any number of playlists without being duplicated.
 *
 * @package MusicArtistPlayerCarousel
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Playlist data access.
 */
class MAPC_Playlist {

	/**
	 * Meta key prefix.
	 */
	const META_PREFIX = '_mapc_playlist_';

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
	 * Whether a post is a playlist.
	 *
	 * @param int $id Post id.
	 * @return bool
	 */
	public static function exists( $id ) {
		return MAPC_Post_Types::is_type( (int) $id, MAPC_PLAYLIST_POST_TYPE );
	}

	/**
	 * Fetch a playlist as a sanitised array.
	 *
	 * @param int $id Playlist id.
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
			'show_title'  => (string) get_post_meta( $id, self::meta_key( 'show_title' ), true ),
			'in_collection' => (string) get_post_meta( $id, self::meta_key( 'in_collection' ), true ),
			// On by default — an unset meta means the playlist predates the toggle.
			'continuous'  => 'no' === get_post_meta( $id, self::meta_key( 'continuous' ), true ) ? 'no' : 'yes',
			'cover_id'    => (int) get_post_meta( $id, self::meta_key( 'cover_id' ), true ),
			'track_ids'   => self::get_track_ids( $id ),
		);
	}

	/**
	 * Playlist ids that currently contain a track.
	 *
	 * @param int $track_id Track id.
	 * @return int[]
	 */
	public static function get_for_track( $track_id ) {
		$track_id = (int) $track_id;
		if ( $track_id <= 0 ) {
			return array();
		}

		$found = array();
		foreach ( self::get_all() as $playlist ) {
			if ( in_array( $track_id, $playlist['track_ids'], true ) ) {
				$found[] = (int) $playlist['id'];
			}
		}

		return $found;
	}

	/**
	 * Sync a track's playlist membership.
	 *
	 * Playlists already holding the track keep their position; newly selected
	 * playlists get the track appended.
	 *
	 * @param int   $track_id     Track id.
	 * @param int[] $playlist_ids Playlists the track should belong to.
	 * @return void
	 */
	public static function set_membership( $track_id, $playlist_ids ) {
		$track_id = (int) $track_id;
		if ( $track_id <= 0 || ! MAPC_Track::exists( $track_id ) ) {
			return;
		}

		$wanted = array();
		foreach ( (array) $playlist_ids as $playlist_id ) {
			$playlist_id = (int) $playlist_id;
			if ( $playlist_id > 0 && self::exists( $playlist_id ) ) {
				$wanted[] = $playlist_id;
			}
		}

		foreach ( self::get_all() as $playlist ) {
			$ids    = $playlist['track_ids'];
			$has    = in_array( $track_id, $ids, true );
			$should = in_array( (int) $playlist['id'], $wanted, true );

			if ( $has === $should ) {
				continue;
			}

			if ( $should ) {
				$ids[] = $track_id;
			} else {
				$ids = array_values( array_diff( $ids, array( $track_id ) ) );
			}

			update_post_meta( (int) $playlist['id'], self::meta_key( 'tracks' ), $ids );
		}
	}

	/**
	 * Ordered track ids for a playlist.
	 *
	 * @param int $id Playlist id.
	 * @return int[]
	 */
	public static function get_track_ids( $id ) {
		$raw = get_post_meta( (int) $id, self::meta_key( 'tracks' ), true );
		if ( ! is_array( $raw ) ) {
			return array();
		}

		$ids = array();
		foreach ( $raw as $track_id ) {
			$track_id = (int) $track_id;
			if ( $track_id > 0 && MAPC_Track::exists( $track_id ) && ! in_array( $track_id, $ids, true ) ) {
				$ids[] = $track_id;
			}
		}

		return $ids;
	}

	/**
	 * Fetch all playlists.
	 *
	 * @param array $args Optional WP_Query overrides.
	 * @return array
	 */
	public static function get_all( $args = array() ) {
		$defaults = array(
			'post_type'      => MAPC_PLAYLIST_POST_TYPE,
			'post_status'    => 'publish',
			'posts_per_page' => -1,
			'orderby'        => 'title',
			'order'          => 'ASC',
		);

		$query     = new WP_Query( array_merge( $defaults, $args ) );
		$playlists = array();

		foreach ( $query->posts as $post ) {
			$playlists[] = self::get( $post->ID );
		}

		return $playlists;
	}

	/**
	 * Create or update a playlist.
	 *
	 * @param int   $id   Playlist id (0 to create).
	 * @param array $data Raw, untrusted data (usually $_POST).
	 * @return int|WP_Error Playlist id on success.
	 */
	public static function save( $id, $data ) {
		$id = (int) $id;

		$title = isset( $data['title'] ) ? sanitize_text_field( wp_unslash( $data['title'] ) ) : '';
		if ( '' === $title ) {
			return new WP_Error( 'mapc_missing_title', __( 'A playlist name is required.', 'music-artist-player-carousel' ) );
		}

		$postarr = array(
			'post_type'   => MAPC_PLAYLIST_POST_TYPE,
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

		update_post_meta( $id, self::meta_key( 'description' ), isset( $data['description'] ) ? wp_kses_post( wp_unslash( $data['description'] ) ) : '' );
		update_post_meta( $id, self::meta_key( 'show_title' ), ( isset( $data['show_title'] ) && 'yes' === $data['show_title'] ) ? 'yes' : 'no' );
		update_post_meta( $id, self::meta_key( 'in_collection' ), ( isset( $data['in_collection'] ) && 'yes' === $data['in_collection'] ) ? 'yes' : 'no' );
		update_post_meta( $id, self::meta_key( 'continuous' ), ( isset( $data['continuous'] ) && 'yes' === $data['continuous'] ) ? 'yes' : 'no' );
		update_post_meta( $id, self::meta_key( 'cover_id' ), isset( $data['cover_id'] ) ? absint( $data['cover_id'] ) : 0 );
		update_post_meta( $id, self::meta_key( 'tracks' ), self::sanitize_track_ids( isset( $data['tracks'] ) ? $data['tracks'] : array() ) );

		return $id;
	}

	/**
	 * Sanitise and validate an ordered list of track ids.
	 *
	 * @param array $ids Raw ids.
	 * @return int[]
	 */
	public static function sanitize_track_ids( $ids ) {
		$clean = array();
		if ( ! is_array( $ids ) ) {
			return $clean;
		}

		foreach ( $ids as $track_id ) {
			$track_id = (int) $track_id;
			if ( $track_id > 0 && MAPC_Track::exists( $track_id ) && ! in_array( $track_id, $clean, true ) ) {
				$clean[] = $track_id;
			}
		}

		return $clean;
	}

	/**
	 * Delete a playlist.
	 *
	 * @param int $id Playlist id.
	 * @return bool
	 */
	public static function delete( $id ) {
		if ( ! self::exists( $id ) ) {
			return false;
		}
		return (bool) wp_delete_post( (int) $id, true );
	}

	/**
	 * Build the frontend payload for a playlist.
	 *
	 * @param int $id Playlist id.
	 * @return array|null
	 */
	public static function to_frontend( $id ) {
		$playlist = self::get( $id );
		if ( ! $playlist ) {
			return null;
		}

		$tracks = array();
		foreach ( $playlist['track_ids'] as $track_id ) {
			$track = MAPC_Track::to_frontend( $track_id );
			if ( $track ) {
				$tracks[] = $track;
			}
		}

		return array(
			'id'          => $playlist['id'],
			'title'       => $playlist['title'],
			'description' => $playlist['description'],
			'tracks'      => $tracks,
		);
	}

	/**
	 * Number of tracks in a playlist.
	 *
	 * @param int $id Playlist id.
	 * @return int
	 */
	public static function count( $id ) {
		return count( self::get_track_ids( $id ) );
	}

	/**
	 * Collection cover — the playlist's own cover, or the first track's cover.
	 *
	 * @param int    $id   Playlist id.
	 * @param string $size Image size.
	 * @return array { src, srcset, sizes, alt }
	 */
	public static function get_cover( $id, $size = 'mapc-cover' ) {
		$cover_id = (int) get_post_meta( (int) $id, self::meta_key( 'cover_id' ), true );

		if ( $cover_id > 0 ) {
			$src = wp_get_attachment_image_url( $cover_id, $size );
			if ( ! $src ) {
				$src = wp_get_attachment_image_url( $cover_id, 'large' );
			}
			if ( $src ) {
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
		}

		$track_ids = self::get_track_ids( $id );
		if ( ! empty( $track_ids ) ) {
			return MAPC_Track::get_frontend_cover( $track_ids[0] );
		}

		return array(
			'src'    => '',
			'srcset' => '',
			'sizes'  => MAPC_Images::sizes_attr(),
			'alt'    => '',
		);
	}
}

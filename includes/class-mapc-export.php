<?php
/**
 * CSV exports.
 *
 * Streams the catalogue (artists, credits, tracks, playlists, mixtapes) and the
 * WooCommerce-derived sales figures as CSV, for accounting or for moving the
 * plugin to another site. Nothing here writes to the database.
 *
 * @package MusicArtistPlayerCarousel
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * CSV export builder + streamer.
 */
class MAPC_Export {

	/**
	 * Available exports: key => label.
	 *
	 * @return array
	 */
	public static function datasets() {
		return array(
			'artists'          => __( 'Artists', 'music-artist-player-carousel' ),
			'credits'          => __( 'Credits & splits', 'music-artist-player-carousel' ),
			'tracks'           => __( 'Tracks (catalogue)', 'music-artist-player-carousel' ),
			'playlists'        => __( 'Playlists', 'music-artist-player-carousel' ),
			'mixtapes'         => __( 'Mixtapes', 'music-artist-player-carousel' ),
			'sales_by_month'   => __( 'Sales by month', 'music-artist-player-carousel' ),
			'sales_by_track'   => __( 'Sales by track', 'music-artist-player-carousel' ),
			'sales_by_artist'  => __( 'Sales by artist', 'music-artist-player-carousel' ),
		);
	}

	/**
	 * Short description shown next to each download link.
	 *
	 * @param string $type Dataset key.
	 * @return string
	 */
	public static function description( $type ) {
		$map = array(
			'artists'         => __( 'The central people database, including archived artists.', 'music-artist-player-carousel' ),
			'credits'         => __( 'Every track credit: who is credited, in what role, at what split.', 'music-artist-player-carousel' ),
			'tracks'          => __( 'Full catalogue with sources, pricing and a credits summary.', 'music-artist-player-carousel' ),
			'playlists'       => __( 'Playlists with their track order.', 'music-artist-player-carousel' ),
			'mixtapes'        => __( 'Mixtapes with sources and cue counts.', 'music-artist-player-carousel' ),
			'sales_by_month'  => __( 'Paid revenue, units and orders per calendar month.', 'music-artist-player-carousel' ),
			'sales_by_track'  => __( 'Paid units and revenue per track.', 'music-artist-player-carousel' ),
			'sales_by_artist' => __( 'Revenue attributed to each artist from the track splits.', 'music-artist-player-carousel' ),
		);

		return isset( $map[ $type ] ) ? $map[ $type ] : '';
	}

	/**
	 * Whether an export needs WooCommerce.
	 *
	 * @param string $type Dataset key.
	 * @return bool
	 */
	public static function needs_woocommerce( $type ) {
		return 0 === strpos( $type, 'sales_' );
	}

	/**
	 * Column headers for a dataset.
	 *
	 * @param string $type Dataset key.
	 * @return string[]
	 */
	public static function headers( $type ) {
		switch ( $type ) {
			case 'artists':
				return array(
					'id',
					'name',
					'display_name',
					'slug',
					'status',
					'release_credits',
					'composer_credits',
					'notes',
					'created_at',
					'updated_at',
				);

			case 'credits':
				return array(
					'credit_id',
					'track_id',
					'track_title',
					'artist_id',
					'artist_name',
					'role',
					'percentage',
					'position',
				);

			case 'tracks':
				return array(
					'id',
					'title',
					'artist',
					'album',
					'source_type',
					'source_url',
					'clip_start',
					'clip_end',
					'sell',
					'price',
					'product_id',
					'release_artists',
					'composers',
					'playlists',
					'description',
				);

			case 'playlists':
				return array(
					'id',
					'title',
					'in_collection',
					'show_title',
					'cover_id',
					'track_count',
					'track_ids',
					'track_titles',
					'description',
				);

			case 'mixtapes':
				return array(
					'id',
					'title',
					'source_type',
					'source_url',
					'cue_count',
					'cues',
					'description',
				);

			case 'sales_by_month':
				return array(
					'month',
					'orders',
					'units',
					'line_items',
					'tracks',
					'revenue',
				);

			case 'sales_by_track':
				return array(
					'track_id',
					'title',
					'artist',
					'units',
					'orders',
					'revenue',
				);

			case 'sales_by_artist':
				return array(
					'artist_id',
					'artist',
					'role',
					'tracks',
					'percentage_total',
					'amount',
				);
		}

		return array();
	}

	/**
	 * Rows for a dataset.
	 *
	 * @param string $type Dataset key.
	 * @return array[]
	 */
	public static function rows( $type ) {
		switch ( $type ) {
			case 'artists':
				return self::rows_artists();
			case 'credits':
				return self::rows_credits();
			case 'tracks':
				return self::rows_tracks();
			case 'playlists':
				return self::rows_playlists();
			case 'mixtapes':
				return self::rows_mixtapes();
			case 'sales_by_month':
				return self::rows_sales_by_month();
			case 'sales_by_track':
				return self::rows_sales_by_track();
			case 'sales_by_artist':
				return self::rows_sales_by_artist();
		}

		return array();
	}

	/**
	 * Filename for a dataset.
	 *
	 * @param string $type Dataset key.
	 * @return string
	 */
	public static function filename( $type ) {
		$site = sanitize_title( get_bloginfo( 'name' ) );
		if ( '' === $site ) {
			$site = 'site';
		}

		return sprintf(
			'mapc-%1$s-%2$s-%3$s.csv',
			$type,
			$site,
			gmdate( 'Y-m-d' )
		);
	}

	/**
	 * Send the CSV as a download. Must be called before any output.
	 *
	 * @param string $type Dataset key.
	 * @return void
	 */
	public static function stream( $type ) {
		$headers = self::headers( $type );
		if ( empty( $headers ) ) {
			wp_die( esc_html__( 'Unknown export.', 'music-artist-player-carousel' ) );
		}

		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="' . self::filename( $type ) . '"' );

		$out = fopen( 'php://output', 'w' );

		// Excel needs a BOM to read UTF-8 accents correctly.
		fwrite( $out, "\xEF\xBB\xBF" );
		fputcsv( $out, $headers, ',', '"', '\\' );

		foreach ( self::rows( $type ) as $row ) {
			$line = array();
			foreach ( $headers as $column ) {
				$value = isset( $row[ $column ] ) ? $row[ $column ] : '';
				if ( is_array( $value ) ) {
					$value = implode( '; ', $value );
				}
				$line[] = self::safe_cell( (string) $value );
			}
			fputcsv( $out, $line, ',', '"', '\\' );
		}

		fclose( $out ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
		exit;
	}

	/**
	 * Neutralise spreadsheet formula injection (=, +, -, @ prefixes).
	 *
	 * @param string $value Cell value.
	 * @return string
	 */
	private static function safe_cell( $value ) {
		if ( '' !== $value && in_array( $value[0], array( '=', '+', '-', '@' ), true ) ) {
			return "'" . $value;
		}

		return $value;
	}

	/* ------------------------------------------------------------------ *
	 * Catalogue
	 * ------------------------------------------------------------------ */

	/**
	 * Artists rows.
	 *
	 * @return array[]
	 */
	private static function rows_artists() {
		$rows = array();

		foreach ( MAPC_Artist::get_all() as $artist ) {
			$counts = MAPC_Credit::counts_for_artist( $artist['id'] );

			$rows[] = array(
				'id'               => $artist['id'],
				'name'             => $artist['name'],
				'display_name'     => $artist['display_name'],
				'slug'             => $artist['slug'],
				'status'           => $artist['status'],
				'release_credits'  => isset( $counts[ MAPC_Credit::ROLE_RELEASE ] ) ? $counts[ MAPC_Credit::ROLE_RELEASE ] : 0,
				'composer_credits' => isset( $counts[ MAPC_Credit::ROLE_COMPOSER ] ) ? $counts[ MAPC_Credit::ROLE_COMPOSER ] : 0,
				'notes'            => $artist['notes'],
				'created_at'       => $artist['created_at'],
				'updated_at'       => $artist['updated_at'],
			);
		}

		return $rows;
	}

	/**
	 * Credits rows.
	 *
	 * @return array[]
	 */
	private static function rows_credits() {
		$rows = array();

		foreach ( MAPC_Track::get_all() as $track ) {
			$credits = MAPC_Credit::get_for_track( $track['id'] );
			if ( empty( $credits ) ) {
				continue;
			}

			foreach ( $credits as $credit ) {
				$rows[] = array(
					'credit_id'    => $credit['id'],
					'track_id'     => $track['id'],
					'track_title'  => $track['title'],
					'artist_id'    => $credit['artist_id'],
					'artist_name'  => $credit['artist_name'],
					'role'         => $credit['role'],
					'percentage'   => null === $credit['percentage'] ? '' : $credit['percentage'],
					'position'     => $credit['position'],
				);
			}
		}

		return $rows;
	}

	/**
	 * Catalogue rows.
	 *
	 * @return array[]
	 */
	private static function rows_tracks() {
		$rows = array();

		foreach ( MAPC_Track::get_all() as $track ) {
			$release   = MAPC_Credit::get_for_track( $track['id'], MAPC_Credit::ROLE_RELEASE );
			$composers = MAPC_Credit::get_for_track( $track['id'], MAPC_Credit::ROLE_COMPOSER );
			$playlists = array();

			foreach ( MAPC_Playlist::get_for_track( $track['id'] ) as $playlist_id ) {
				$playlist = MAPC_Playlist::get( $playlist_id );
				if ( $playlist ) {
					$playlists[] = $playlist['title'];
				}
			}

			$rows[] = array(
				'id'              => $track['id'],
				'title'           => $track['title'],
				'artist'          => $track['artist'],
				'album'           => $track['release'],
				'source_type'     => $track['source_type'],
				'source_url'      => self::track_source_url( $track ),
				'clip_start'      => $track['clip_start'] > 0 ? $track['clip_start'] : '',
				'clip_end'        => $track['clip_end'] > 0 ? $track['clip_end'] : '',
				'sell'            => $track['sell'],
				'price'           => $track['price'],
				'product_id'      => $track['product_id'] > 0 ? $track['product_id'] : '',
				'release_artists' => self::credit_summary( $release ),
				'composers'       => self::credit_summary( $composers ),
				'playlists'       => $playlists,
				'description'     => wp_strip_all_tags( $track['description'] ),
			);
		}

		return $rows;
	}

	/**
	 * Playlist rows.
	 *
	 * @return array[]
	 */
	private static function rows_playlists() {
		$rows = array();

		foreach ( MAPC_Playlist::get_all() as $playlist ) {
			$ids    = $playlist['track_ids'];
			$titles = array();

			foreach ( $ids as $track_id ) {
				$track = MAPC_Track::get( $track_id );
				if ( $track ) {
					$titles[] = $track['title'];
				}
			}

			$rows[] = array(
				'id'            => $playlist['id'],
				'title'         => $playlist['title'],
				'in_collection' => $playlist['in_collection'],
				'show_title'    => $playlist['show_title'],
				'cover_id'      => $playlist['cover_id'] > 0 ? $playlist['cover_id'] : '',
				'track_count'   => count( $ids ),
				'track_ids'     => $ids,
				'track_titles'  => $titles,
				'description'   => wp_strip_all_tags( $playlist['description'] ),
			);
		}

		return $rows;
	}

	/**
	 * Mixtape rows.
	 *
	 * @return array[]
	 */
	private static function rows_mixtapes() {
		$rows = array();

		foreach ( MAPC_Mixtape::get_all() as $mixtape ) {
			$cues = array();

			foreach ( $mixtape['cues'] as $cue ) {
				$cues[] = trim( $cue['time'] . ' ' . $cue['title'] . ' ' . $cue['artist'] );
			}

			$rows[] = array(
				'id'          => $mixtape['id'],
				'title'       => $mixtape['title'],
				'source_type' => $mixtape['source_type'],
				'source_url'  => self::mixtape_source_url( $mixtape ),
				'cue_count'   => count( $mixtape['cues'] ),
				'cues'        => $cues,
				'description' => wp_strip_all_tags( $mixtape['description'] ),
			);
		}

		return $rows;
	}

	/* ------------------------------------------------------------------ *
	 * Sales (read from WooCommerce)
	 * ------------------------------------------------------------------ */

	/**
	 * Monthly totals.
	 *
	 * @return array[]
	 */
	private static function rows_sales_by_month() {
		$rows = array();

		foreach ( MAPC_Sales::get_sales_by_month() as $month ) {
			$rows[] = array(
				'month'      => $month['month'],
				'orders'     => count( $month['orders'] ),
				'units'      => $month['quantity'],
				'line_items' => $month['items'],
				'tracks'     => count( $month['tracks'] ),
				'revenue'    => number_format( $month['revenue'], 2, '.', '' ),
			);
		}

		return $rows;
	}

	/**
	 * Per-track totals.
	 *
	 * @return array[]
	 */
	private static function rows_sales_by_track() {
		$rows  = array();
		$sales = MAPC_Sales::get_track_sales( 'all' );

		uasort(
			$sales,
			static function ( $a, $b ) {
				return $b['total'] <=> $a['total'];
			}
		);

		foreach ( $sales as $track_id => $row ) {
			$track = MAPC_Track::get( $track_id );

			$rows[] = array(
				'track_id' => $track_id,
				'title'    => $track ? $track['title'] : '',
				'artist'   => $track ? $track['artist'] : '',
				'units'    => $row['quantity'],
				'orders'   => count( $row['orders'] ),
				'revenue'  => number_format( $row['total'], 2, '.', '' ),
			);
		}

		return $rows;
	}

	/**
	 * Attributed totals per artist, one row per role.
	 *
	 * @return array[]
	 */
	private static function rows_sales_by_artist() {
		$rows  = array();
		$sales = MAPC_Sales::get_track_sales( 'all' );

		foreach ( array( MAPC_Credit::ROLE_RELEASE, MAPC_Credit::ROLE_COMPOSER ) as $role ) {
			$attribution = MAPC_Sales::get_attribution( $sales, $role );

			foreach ( $attribution as $artist_id => $row ) {
				$rows[] = array(
					'artist_id'        => $artist_id,
					'artist'           => $row['name'],
					'role'             => $role,
					'tracks'           => $row['tracks'],
					'percentage_total' => number_format( self::percentage_for( $sales, $artist_id, $role ), 2, '.', '' ),
					'amount'           => number_format( $row['amount'], 2, '.', '' ),
				);
			}
		}

		return $rows;
	}

	/**
	 * Sum of the splits an artist holds across the tracks that sold.
	 *
	 * @param array  $sales     Per-track sales.
	 * @param int    $artist_id Artist id.
	 * @param string $role      Credit role.
	 * @return float
	 */
	private static function percentage_for( $sales, $artist_id, $role ) {
		$total = 0.0;

		foreach ( array_keys( $sales ) as $track_id ) {
			foreach ( MAPC_Credit::get_for_track( $track_id, $role ) as $credit ) {
				if ( (int) $credit['artist_id'] === (int) $artist_id && null !== $credit['percentage'] ) {
					$total += (float) $credit['percentage'];
				}
			}
		}

		return $total;
	}

	/* ------------------------------------------------------------------ *
	 * Helpers
	 * ------------------------------------------------------------------ */

	/**
	 * The playable URL for a track's selected source.
	 *
	 * @param array $track Track row.
	 * @return string
	 */
	private static function track_source_url( $track ) {
		$key = MAPC_Track::meta_key( $track['source_type'] . '_url' );
		return (string) get_post_meta( $track['id'], $key, true );
	}

	/**
	 * The playable URL for a mixtape's selected source.
	 *
	 * @param array $mixtape Mixtape row.
	 * @return string
	 */
	private static function mixtape_source_url( $mixtape ) {
		$key = MAPC_Track::meta_key( $mixtape['source_type'] . '_url' );
		return (string) get_post_meta( $mixtape['id'], $key, true );
	}

	/**
	 * "Name 50%, Other 50%" style summary of a credit list.
	 *
	 * @param array $credits Credits.
	 * @return string
	 */
	private static function credit_summary( $credits ) {
		$parts = array();

		foreach ( $credits as $credit ) {
			$part = $credit['artist_name'];
			if ( null !== $credit['percentage'] && '' !== $credit['percentage'] ) {
				$part .= ' ' . rtrim( rtrim( number_format( (float) $credit['percentage'], 2, '.', '' ), '0' ), '.' ) . '%';
			}
			$parts[] = $part;
		}

		return implode( '; ', $parts );
	}
}

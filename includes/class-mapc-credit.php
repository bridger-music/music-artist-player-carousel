<?php
/**
 * Track credits (release artists + composers) and their split percentages.
 *
 * Many-to-many between tracks (WordPress posts) and the central artists table.
 *
 * @package MusicArtistPlayerCarousel
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Credit data access.
 */
class MAPC_Credit {

	/**
	 * Release/performing artist role.
	 */
	const ROLE_RELEASE = 'release_artist';

	/**
	 * Composer / songwriter role.
	 */
	const ROLE_COMPOSER = 'composer';

	/**
	 * Role labels.
	 *
	 * @return array
	 */
	public static function roles() {
		return array(
			self::ROLE_RELEASE  => __( 'Release artist', 'music-artist-player-carousel' ),
			self::ROLE_COMPOSER => __( 'Composer / songwriter', 'music-artist-player-carousel' ),
		);
	}

	/**
	 * Credits for a track, optionally for one role.
	 *
	 * @param int         $track_id Track id.
	 * @param string|null $role     Role, or null for all.
	 * @return array
	 */
	public static function get_for_track( $track_id, $role = null ) {
		global $wpdb;

		$credits = MAPC_DB::credits_table();
		$artists = MAPC_DB::artists_table();

		if ( null === $role ) {
			$rows = $wpdb->get_results( $wpdb->prepare( "SELECT c.*, a.name AS artist_name, a.display_name AS artist_display FROM {$credits} c LEFT JOIN {$artists} a ON a.id = c.artist_id WHERE c.track_id = %d ORDER BY c.role ASC, c.position ASC, c.id ASC", (int) $track_id ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		} else {
			$rows = $wpdb->get_results( $wpdb->prepare( "SELECT c.*, a.name AS artist_name, a.display_name AS artist_display FROM {$credits} c LEFT JOIN {$artists} a ON a.id = c.artist_id WHERE c.track_id = %d AND c.role = %s ORDER BY c.position ASC, c.id ASC", (int) $track_id, $role ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		}

		return array_map( array( __CLASS__, 'hydrate' ), (array) $rows );
	}

	/**
	 * Replace all credits for a track + role.
	 *
	 * @param int    $track_id Track id.
	 * @param string $role     Role.
	 * @param array  $rows     Array of { artist_id, percentage }.
	 * @return void
	 */
	public static function set_for_track( $track_id, $role, $rows ) {
		global $wpdb;

		if ( ! array_key_exists( $role, self::roles() ) ) {
			return;
		}

		$track_id = (int) $track_id;
		$credits  = MAPC_DB::credits_table();

		$wpdb->delete( $credits, array( 'track_id' => $track_id, 'role' => $role ), array( '%d', '%s' ) );

		$position = 0;
		$seen     = array();

		foreach ( (array) $rows as $row ) {
			$artist_id = isset( $row['artist_id'] ) ? (int) $row['artist_id'] : 0;
			if ( $artist_id <= 0 || in_array( $artist_id, $seen, true ) ) {
				continue;
			}
			if ( ! MAPC_Artist::get( $artist_id ) ) {
				continue;
			}
			$seen[] = $artist_id;

			$percentage = null;
			if ( isset( $row['percentage'] ) && '' !== trim( (string) $row['percentage'] ) ) {
				$percentage = (float) str_replace( ',', '.', $row['percentage'] );
				$percentage = max( 0, min( 100, $percentage ) );
			}

			$now = current_time( 'mysql' );

			$wpdb->insert(
				$credits,
				array(
					'track_id'   => $track_id,
					'artist_id'  => $artist_id,
					'role'       => $role,
					'percentage' => null === $percentage ? null : $percentage,
					'position'   => $position,
					'created_at' => $now,
					'updated_at' => $now,
				),
				array( '%d', '%d', '%s', '%f', '%d', '%s', '%s' )
			);

			$position++;
		}
	}

	/**
	 * Sum of percentages for a track + role.
	 *
	 * @param int    $track_id Track id.
	 * @param string $role     Role.
	 * @return float
	 */
	public static function total_percentage( $track_id, $role ) {
		global $wpdb;
		$credits = MAPC_DB::credits_table();
		return (float) $wpdb->get_var( $wpdb->prepare( "SELECT COALESCE(SUM(percentage),0) FROM {$credits} WHERE track_id = %d AND role = %s", (int) $track_id, $role ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	}

	/**
	 * Delete every credit for a track.
	 *
	 * @param int $track_id Track id.
	 * @return void
	 */
	public static function delete_for_track( $track_id ) {
		global $wpdb;
		$wpdb->delete( MAPC_DB::credits_table(), array( 'track_id' => (int) $track_id ), array( '%d' ) );
	}

	/**
	 * Track ids an artist is credited on.
	 *
	 * @param int         $artist_id Artist id.
	 * @param string|null $role      Role, or null for all.
	 * @return int[]
	 */
	public static function track_ids_for_artist( $artist_id, $role = null ) {
		global $wpdb;
		$credits = MAPC_DB::credits_table();

		if ( null === $role ) {
			$ids = $wpdb->get_col( $wpdb->prepare( "SELECT DISTINCT track_id FROM {$credits} WHERE artist_id = %d", (int) $artist_id ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		} else {
			$ids = $wpdb->get_col( $wpdb->prepare( "SELECT DISTINCT track_id FROM {$credits} WHERE artist_id = %d AND role = %s", (int) $artist_id, $role ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		}

		return array_map( 'intval', (array) $ids );
	}

	/**
	 * Count credits for an artist by role.
	 *
	 * @param int $artist_id Artist id.
	 * @return array role => count
	 */
	public static function counts_for_artist( $artist_id ) {
		global $wpdb;
		$credits = MAPC_DB::credits_table();
		$rows    = $wpdb->get_results( $wpdb->prepare( "SELECT role, COUNT(DISTINCT track_id) AS total FROM {$credits} WHERE artist_id = %d GROUP BY role", (int) $artist_id ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared

		$counts = array(
			self::ROLE_RELEASE  => 0,
			self::ROLE_COMPOSER => 0,
		);
		foreach ( (array) $rows as $row ) {
			$counts[ $row['role'] ] = (int) $row['total'];
		}
		return $counts;
	}

	/**
	 * Normalise a DB row.
	 *
	 * @param array $row Raw row.
	 * @return array
	 */
	private static function hydrate( $row ) {
		return array(
			'id'           => (int) $row['id'],
			'track_id'     => (int) $row['track_id'],
			'artist_id'    => (int) $row['artist_id'],
			'role'         => (string) $row['role'],
			'percentage'   => null === $row['percentage'] ? null : (float) $row['percentage'],
			'position'     => (int) $row['position'],
			'artist_name'  => isset( $row['artist_name'] ) ? (string) $row['artist_name'] : '',
			'display_name' => isset( $row['artist_display'] ) ? (string) $row['artist_display'] : '',
		);
	}
}

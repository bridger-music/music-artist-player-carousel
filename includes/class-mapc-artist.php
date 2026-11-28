<?php
/**
 * Artist / person catalogue.
 *
 * A single central record per person, referenced by many tracks via the
 * credits table. Artists do not need a WordPress account.
 *
 * @package MusicArtistPlayerCarousel
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Artist data access.
 */
class MAPC_Artist {

	/**
	 * Fetch one artist.
	 *
	 * @param int $id Artist id.
	 * @return array|null
	 */
	public static function get( $id ) {
		global $wpdb;
		$table = MAPC_DB::artists_table();
		$row   = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", (int) $id ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		return $row ? self::hydrate( $row ) : null;
	}

	/**
	 * Fetch by slug.
	 *
	 * @param string $slug Slug.
	 * @return array|null
	 */
	public static function get_by_slug( $slug ) {
		global $wpdb;
		$table = MAPC_DB::artists_table();
		$row   = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE slug = %s", $slug ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		return $row ? self::hydrate( $row ) : null;
	}

	/**
	 * All artists.
	 *
	 * @param array $args Optional orderby/order/limit/status.
	 * @return array
	 */
	public static function get_all( $args = array() ) {
		global $wpdb;

		$args  = wp_parse_args(
			$args,
			array(
				'orderby' => 'name',
				'order'   => 'ASC',
				'limit'   => 0,
				'offset'  => 0,
				'status'  => '',
			)
		);
		$table = MAPC_DB::artists_table();

		$orderby = in_array( strtolower( $args['orderby'] ), array( 'name', 'created_at', 'updated_at' ), true ) ? $args['orderby'] : 'name';
		$order   = 'DESC' === strtoupper( $args['order'] ) ? 'DESC' : 'ASC';

		$where = '';
		if ( in_array( $args['status'], array( 'active', 'archived' ), true ) ) {
			$where = $wpdb->prepare( ' WHERE status = %s', $args['status'] );
		}

		$sql = "SELECT * FROM {$table}{$where} ORDER BY {$orderby} {$order}"; // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		if ( (int) $args['limit'] > 0 ) {
			$sql .= $wpdb->prepare( ' LIMIT %d OFFSET %d', (int) $args['limit'], (int) $args['offset'] );
		}

		$rows = $wpdb->get_results( $sql, ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		return array_map( array( __CLASS__, 'hydrate' ), (array) $rows );
	}

	/**
	 * Artists that can be picked for a new credit.
	 *
	 * Archived artists are excluded — they still resolve for existing credits
	 * and sales reports, but shouldn't be offered for new work.
	 *
	 * @return array
	 */
	public static function get_active() {
		return self::get_all( array( 'status' => 'active' ) );
	}

	/**
	 * Search artists by name.
	 *
	 * @param string $term  Search term.
	 * @param int    $limit Max results.
	 * @return array
	 */
	public static function search( $term, $limit = 20 ) {
		global $wpdb;
		$table = MAPC_DB::artists_table();
		$like  = '%' . $wpdb->esc_like( $term ) . '%';
		$rows  = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$table} WHERE name LIKE %s OR display_name LIKE %s ORDER BY name ASC LIMIT %d", $like, $like, (int) $limit ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		return array_map( array( __CLASS__, 'hydrate' ), (array) $rows );
	}

	/**
	 * Count artists.
	 *
	 * @return int
	 */
	public static function count() {
		global $wpdb;
		$table = MAPC_DB::artists_table();
		return (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table}" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	}

	/**
	 * Create an artist.
	 *
	 * @param string $name         Name.
	 * @param string $display_name Optional display name.
	 * @param string $notes        Optional notes.
	 * @return int|WP_Error Artist id.
	 */
	public static function create( $name, $display_name = '', $notes = '' ) {
		global $wpdb;

		$name = trim( sanitize_text_field( $name ) );
		if ( '' === $name ) {
			return new WP_Error( 'mapc_artist_name', __( 'An artist name is required.', 'music-artist-player-carousel' ) );
		}

		// Reuse an existing record with the same name instead of duplicating.
		$existing = self::find_by_name( $name );
		if ( $existing ) {
			return (int) $existing['id'];
		}

		$slug = self::unique_slug( $name );
		if ( '' === $slug ) {
			return new WP_Error( 'mapc_artist_slug', __( 'Could not build a unique slug for that name.', 'music-artist-player-carousel' ) );
		}

		$now = current_time( 'mysql' );

		$wpdb->insert(
			MAPC_DB::artists_table(),
			array(
				'name'         => $name,
				'display_name' => trim( sanitize_text_field( $display_name ) ),
				'slug'         => $slug,
				'notes'        => wp_kses_post( $notes ),
				'created_at'   => $now,
				'updated_at'   => $now,
			),
			array( '%s', '%s', '%s', '%s', '%s', '%s' )
		);

		return (int) $wpdb->insert_id;
	}

	/**
	 * Update an artist.
	 *
	 * @param int   $id   Artist id.
	 * @param array $data Raw data.
	 * @return bool|WP_Error
	 */
	public static function update( $id, $data ) {
		global $wpdb;

		$id      = (int) $id;
		$current = self::get( $id );
		if ( ! $current ) {
			return new WP_Error( 'mapc_artist_missing', __( 'Artist not found.', 'music-artist-player-carousel' ) );
		}

		$name = isset( $data['name'] ) ? trim( sanitize_text_field( wp_unslash( $data['name'] ) ) ) : $current['name'];
		if ( '' === $name ) {
			return new WP_Error( 'mapc_artist_name', __( 'An artist name is required.', 'music-artist-player-carousel' ) );
		}

		$wpdb->update(
			MAPC_DB::artists_table(),
			array(
				'name'         => $name,
				'display_name' => isset( $data['display_name'] ) ? trim( sanitize_text_field( wp_unslash( $data['display_name'] ) ) ) : $current['display_name'],
				'slug'         => self::unique_slug( $name, $id ),
				'notes'        => isset( $data['notes'] ) ? wp_kses_post( wp_unslash( $data['notes'] ) ) : $current['notes'],
				'updated_at'   => current_time( 'mysql' ),
			),
			array( 'id' => $id ),
			array( '%s', '%s', '%s', '%s', '%s' ),
			array( '%d' )
		);

		return true;
	}

	/**
	 * Delete an artist, unless still referenced by a track credit.
	 *
	 * @param int $id Artist id.
	 * @return bool|WP_Error
	 */
	public static function delete( $id ) {
		global $wpdb;
		$id = (int) $id;

		if ( self::is_referenced( $id ) ) {
			return new WP_Error( 'mapc_artist_in_use', __( 'This artist is credited on one or more tracks, so it can’t be deleted. Archive it instead — the credits and any sales attribution stay intact.', 'music-artist-player-carousel' ) );
		}

		$wpdb->delete( MAPC_DB::artists_table(), array( 'id' => $id ), array( '%d' ) );
		return true;
	}

	/**
	 * Set an artist's status.
	 *
	 * @param int    $id     Artist id.
	 * @param string $status 'active' or 'archived'.
	 * @return bool|WP_Error
	 */
	public static function set_status( $id, $status ) {
		global $wpdb;
		$id     = (int) $id;
		$status = 'archived' === $status ? 'archived' : 'active';

		if ( ! self::get( $id ) ) {
			return new WP_Error( 'mapc_artist_missing', __( 'Artist not found.', 'music-artist-player-carousel' ) );
		}

		$wpdb->update(
			MAPC_DB::artists_table(),
			array(
				'status'     => $status,
				'updated_at' => current_time( 'mysql' ),
			),
			array( 'id' => $id ),
			array( '%s', '%s' ),
			array( '%d' )
		);

		return true;
	}

	/**
	 * Archive an artist: keep the record and every credit, hide it from pickers.
	 *
	 * @param int $id Artist id.
	 * @return bool|WP_Error
	 */
	public static function archive( $id ) {
		return self::set_status( $id, 'archived' );
	}

	/**
	 * Bring an archived artist back into the pickers.
	 *
	 * @param int $id Artist id.
	 * @return bool|WP_Error
	 */
	public static function restore( $id ) {
		return self::set_status( $id, 'active' );
	}

	/**
	 * Whether an artist is archived.
	 *
	 * @param array $artist Artist row.
	 * @return bool
	 */
	public static function is_archived( $artist ) {
		return is_array( $artist ) && isset( $artist['status'] ) && 'archived' === $artist['status'];
	}

	/**
	 * Whether an artist is referenced by any credit.
	 *
	 * @param int $id Artist id.
	 * @return bool
	 */
	public static function is_referenced( $id ) {
		global $wpdb;
		$table = MAPC_DB::credits_table();
		return (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$table} WHERE artist_id = %d", (int) $id ) ) > 0; // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	}

	/**
	 * Find an artist by exact name (case-insensitive).
	 *
	 * @param string $name Name.
	 * @return array|null
	 */
	public static function find_by_name( $name ) {
		global $wpdb;
		$name  = trim( (string) $name );
		if ( '' === $name ) {
			return null;
		}
		$table = MAPC_DB::artists_table();
		$row   = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE LOWER(name) = LOWER(%s) LIMIT 1", $name ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		return $row ? self::hydrate( $row ) : null;
	}

	/**
	 * Build a unique slug for a name.
	 *
	 * @param string $name       Name.
	 * @param int    $exclude_id Id to ignore (when updating).
	 * @return string
	 */
	public static function unique_slug( $name, $exclude_id = 0 ) {
		global $wpdb;

		$base = sanitize_title( $name );
		if ( '' === $base ) {
			$base = 'artist';
		}

		$table = MAPC_DB::artists_table();
		$slug  = $base;
		$i     = 2;

		while ( true ) {
			$existing = $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$table} WHERE slug = %s", $slug ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			if ( null === $existing || (int) $existing === (int) $exclude_id ) {
				return $slug;
			}
			$slug = $base . '-' . $i;
			$i++;
		}
	}

	/**
	 * Normalise a DB row.
	 *
	 * @param array $row Raw row.
	 * @return array
	 */
	private static function hydrate( $row ) {
		$status = isset( $row['status'] ) ? (string) $row['status'] : '';

		return array(
			'id'           => (int) $row['id'],
			'name'         => (string) $row['name'],
			'display_name' => (string) $row['display_name'],
			'slug'         => (string) $row['slug'],
			'notes'        => (string) $row['notes'],
			'status'       => 'archived' === $status ? 'archived' : 'active',
			'created_at'   => (string) $row['created_at'],
			'updated_at'   => (string) $row['updated_at'],
		);
	}
}

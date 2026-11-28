<?php
/**
 * Database schema + migrations.
 *
 * Creates the plugin's own catalogue tables (artists and track credits) using
 * dbDelta so existing installs upgrade safely. WooCommerce remains the source
 * of truth for orders; these tables only hold people and credits/splits.
 *
 * @package MusicArtistPlayerCarousel
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Schema management.
 */
class MAPC_DB {

	/**
	 * Option storing the installed schema version.
	 */
	const VERSION_OPTION = 'mapc_db_version';

	/**
	 * Current schema version.
	 */
	const VERSION = '1.1.0';

	/**
	 * Artists table name (without prefix).
	 */
	const ARTISTS = 'mapc_artists';

	/**
	 * Credits table name (without prefix).
	 */
	const CREDITS = 'mapc_track_credits';

	/**
	 * Fully-qualified artists table name.
	 *
	 * @return string
	 */
	public static function artists_table() {
		global $wpdb;
		return $wpdb->prefix . self::ARTISTS;
	}

	/**
	 * Fully-qualified credits table name.
	 *
	 * @return string
	 */
	public static function credits_table() {
		global $wpdb;
		return $wpdb->prefix . self::CREDITS;
	}

	/**
	 * Run migrations if the schema version changed.
	 *
	 * @return void
	 */
	public static function maybe_upgrade() {
		if ( self::VERSION === get_option( self::VERSION_OPTION ) ) {
			return;
		}
		self::install();
	}

	/**
	 * Create / update the tables.
	 *
	 * @return void
	 */
	public static function install() {
		global $wpdb;

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$charset_collate = $wpdb->get_charset_collate();
		$artists         = self::artists_table();
		$credits         = self::credits_table();

		$sql = array();

		$sql[] = "CREATE TABLE {$artists} (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			name VARCHAR(191) NOT NULL,
			display_name VARCHAR(191) NULL,
			slug VARCHAR(191) NOT NULL,
			notes TEXT NULL,
			status VARCHAR(20) NOT NULL DEFAULT 'active',
			created_at DATETIME NOT NULL DEFAULT '0000-00-00 00:00:00',
			updated_at DATETIME NOT NULL DEFAULT '0000-00-00 00:00:00',
			PRIMARY KEY  (id),
			UNIQUE KEY slug (slug),
			KEY name (name),
			KEY status (status)
		) {$charset_collate};";

		$sql[] = "CREATE TABLE {$credits} (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			track_id BIGINT UNSIGNED NOT NULL,
			artist_id BIGINT UNSIGNED NOT NULL,
			role VARCHAR(20) NOT NULL,
			percentage DECIMAL(6,2) NULL,
			position INT UNSIGNED NOT NULL DEFAULT 0,
			created_at DATETIME NOT NULL DEFAULT '0000-00-00 00:00:00',
			updated_at DATETIME NOT NULL DEFAULT '0000-00-00 00:00:00',
			PRIMARY KEY  (id),
			UNIQUE KEY track_artist_role (track_id, artist_id, role),
			KEY track_role (track_id, role),
			KEY artist_id (artist_id)
		) {$charset_collate};";

		foreach ( $sql as $statement ) {
			dbDelta( $statement );
		}

		update_option( self::VERSION_OPTION, self::VERSION );
	}
}

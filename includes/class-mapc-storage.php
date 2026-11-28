<?php
/**
 * Protected local audio storage.
 *
 * Local audio is kept in WooCommerce's protected uploads directory (the same
 * one WooCommerce uses for downloadable product files) instead of the public
 * media library. Because that directory is denied by .htaccess, the player
 * streams the file through a token-gated endpoint with HTTP Range support so
 * seeking still works, while the raw file URL cannot be fetched directly.
 *
 * @package MusicArtistPlayerCarousel
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Protected file storage + streaming.
 */
class MAPC_Storage {

	/**
	 * Meta key (suffix) holding the stored filename.
	 */
	const META_FILE = 'private_file';

	/**
	 * Singleton instance.
	 *
	 * @var MAPC_Storage|null
	 */
	private static $instance = null;

	/**
	 * Get the singleton instance.
	 *
	 * @return MAPC_Storage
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
		add_action( 'init', array( __CLASS__, 'serve' ), 0 );
	}

	/**
	 * Allowed audio extensions.
	 *
	 * @return array
	 */
	public static function allowed_extensions() {
		return array( 'mp3', 'wav', 'm4a', 'aac', 'ogg', 'oga', 'opus' );
	}

	/**
	 * Cached protected directory.
	 *
	 * @var array|null
	 */
	private static $cache = null;

	/**
	 * Directory the `upload_dir` filter should redirect to.
	 *
	 * Captured before the filter is attached so the filter never has to
	 * resolve the directory (which would recurse through wp_upload_dir()).
	 *
	 * @var array|null
	 */
	private static $filter_target = null;

	/**
	 * Cached base upload directory.
	 *
	 * @var array|null
	 */
	private static $base = null;

	/**
	 * Re-entrancy guard for base().
	 *
	 * @var bool
	 */
	private static $resolving_base = false;

	/**
	 * The base WordPress upload directory, resolved exactly once.
	 *
	 * Resolving it once means the `upload_dir` filter only ever fires before
	 * our filter is attached, which avoids infinite recursion.
	 *
	 * @return array
	 */
	private static function base() {
		if ( null !== self::$base ) {
			return self::$base;
		}

		// Re-entrancy guard: if resolving the base dir somehow triggers this
		// again, return a safe placeholder instead of recursing forever.
		if ( self::$resolving_base ) {
			return array(
				'basedir' => '',
				'baseurl' => '',
			);
		}

		self::$resolving_base = true;
		self::$base           = wp_get_upload_dir();
		self::$resolving_base = false;

		return self::$base;
	}

	/**
	 * The protected directory (inside WooCommerce's protected uploads).
	 *
	 * @return array { path, url }
	 */
	public static function dir() {
		if ( null !== self::$cache ) {
			return self::$cache;
		}

		$upload = self::base();
		$sub    = MAPC_Woo::is_active() ? 'woocommerce_uploads/mapc' : 'mapc-private';

		self::$cache = array(
			'path' => trailingslashit( $upload['basedir'] ) . $sub,
			'url'  => trailingslashit( $upload['baseurl'] ) . $sub,
		);

		return self::$cache;
	}

	/**
	 * Ensure the directory exists and is denied from direct access.
	 *
	 * @return array { path, url }
	 */
	public static function ensure_dir() {
		$dir = self::dir();

		if ( ! file_exists( $dir['path'] ) ) {
			wp_mkdir_p( $dir['path'] );
		}

		$htaccess = trailingslashit( $dir['path'] ) . '.htaccess';
		if ( ! file_exists( $htaccess ) ) {
			$rules = "<IfModule mod_authz_core.c>\n\tRequire all denied\n</IfModule>\n"
				. "<IfModule !mod_authz_core.c>\n\tOrder deny,allow\n\tDeny from all\n</IfModule>\n"
				. "php_flag engine off\n";
			@file_put_contents( $htaccess, $rules ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged, WordPress.WP.AlternativeFunctions.file_system_read_file_put_contents
		}

		return $dir;
	}

	/**
	 * Every directory a protected file might live in.
	 *
	 * Covers the case where WooCommerce is deactivated after files were stored
	 * in its protected uploads directory.
	 *
	 * @return array
	 */
	public static function candidate_dirs() {
		$upload = self::base();

		return array(
			trailingslashit( $upload['basedir'] ) . 'woocommerce_uploads/mapc',
			trailingslashit( $upload['basedir'] ) . 'mapc-private',
		);
	}

	/**
	 * Absolute path for a stored filename (searches all candidate dirs).
	 *
	 * @param string $filename Stored filename.
	 * @return string
	 */
	public static function path_for( $filename ) {
		$filename = basename( (string) $filename );
		if ( '' === $filename ) {
			return '';
		}

		foreach ( self::candidate_dirs() as $dir ) {
			$path = trailingslashit( $dir ) . $filename;
			if ( file_exists( $path ) ) {
				return $path;
			}
		}

		$primary = self::dir();
		return trailingslashit( $primary['path'] ) . $filename;
	}

	/**
	 * MIME type for a stored filename.
	 *
	 * @param string $filename Filename.
	 * @return string
	 */
	public static function mime_for( $filename ) {
		$ext = strtolower( pathinfo( (string) $filename, PATHINFO_EXTENSION ) );
		$map = MAPC_Provider_Local::MIME_MAP;
		return isset( $map[ $ext ] ) ? $map[ $ext ] : 'audio/mpeg';
	}

	/**
	 * Whether a track has a protected file.
	 *
	 * @param int $track_id Track id.
	 * @return string Stored filename or empty string.
	 */
	public static function file_for_track( $track_id ) {
		$filename = (string) get_post_meta( (int) $track_id, MAPC_Track::meta_key( self::META_FILE ), true );
		if ( '' === $filename ) {
			return '';
		}
		$path = self::path_for( $filename );
		return file_exists( $path ) ? basename( $filename ) : '';
	}

	/**
	 * Token for streaming a track.
	 *
	 * @param int $track_id Track id.
	 * @return string
	 */
	public static function token( $track_id ) {
		return hash_hmac( 'sha1', 'mapc_stream_' . (int) $track_id, wp_salt( 'mapc_stream' ) );
	}

	/**
	 * The token-gated streaming URL for a track.
	 *
	 * @param int $track_id Track id.
	 * @return string
	 */
	public static function stream_url( $track_id ) {
		return add_query_arg(
			array(
				'mapc_stream' => (int) $track_id,
				'token'       => self::token( $track_id ),
			),
			home_url( '/' )
		);
	}

	/**
	 * Redirect uploads into the protected directory (mirrors how WooCommerce
	 * stores downloadable product files).
	 *
	 * @param array $dirs Upload directory data.
	 * @return array
	 */
	public static function filter_upload_dir( $dirs ) {
		// Never resolve the directory here — that would call wp_upload_dir()
		// and recurse. If no target was captured, leave the dirs untouched.
		if ( null === self::$filter_target ) {
			return $dirs;
		}

		$protected = self::$filter_target;

		$dirs['path']    = $protected['path'];
		$dirs['url']     = $protected['url'];
		$dirs['subdir']  = '';
		$dirs['basedir'] = $protected['path'];
		$dirs['baseurl'] = $protected['url'];
		$dirs['error']   = false;

		return $dirs;
	}

	/**
	 * MIME map for upload validation.
	 *
	 * @return array
	 */
	private static function upload_mimes() {
		$mimes = array();
		foreach ( self::allowed_extensions() as $ext ) {
			$mimes[ $ext ] = MAPC_Provider_Local::MIME_MAP[ $ext ];
		}
		return $mimes;
	}

	/**
	 * Store an uploaded file in the protected directory.
	 *
	 * Uses WordPress' uploader with the upload directory redirected into
	 * WooCommerce's protected folder, so the file never touches the public
	 * media library.
	 *
	 * @param array $file $_FILES entry.
	 * @return string|WP_Error Stored filename on success.
	 */
	public static function store_upload( $file ) {
		if ( ! isset( $file['tmp_name'] ) || ! is_uploaded_file( $file['tmp_name'] ) ) {
			return new WP_Error( 'mapc_upload_failed', __( 'The upload did not complete.', 'music-artist-player-carousel' ) );
		}

		if ( ! empty( $file['error'] ) && UPLOAD_ERR_OK !== (int) $file['error'] ) {
			return new WP_Error( 'mapc_upload_error', __( 'There was a problem with the upload.', 'music-artist-player-carousel' ) );
		}

		$original = isset( $file['name'] ) ? sanitize_file_name( wp_unslash( $file['name'] ) ) : 'audio';
		$ext      = strtolower( pathinfo( $original, PATHINFO_EXTENSION ) );

		if ( ! in_array( $ext, self::allowed_extensions(), true ) ) {
			return new WP_Error( 'mapc_upload_type', __( 'Unsupported audio format. Allowed: MP3, WAV, M4A/AAC, OGG.', 'music-artist-player-carousel' ) );
		}

		if ( ! function_exists( 'wp_handle_upload' ) ) {
			require_once ABSPATH . 'wp-admin/includes/file.php';
		}

		self::ensure_dir();

		$overrides = array(
			'test_form' => false,
			'test_type' => false,
			'mimes'     => self::upload_mimes(),
		);

		// Resolve the target before attaching the filter so the filter never
		// has to call wp_upload_dir() (which would recurse).
		self::$filter_target = self::dir();
		add_filter( 'upload_dir', array( __CLASS__, 'filter_upload_dir' ) );
		$moved = wp_handle_upload( $file, $overrides );
		remove_filter( 'upload_dir', array( __CLASS__, 'filter_upload_dir' ) );
		self::$filter_target = null;

		if ( ! is_array( $moved ) || isset( $moved['error'] ) ) {
			$message = is_array( $moved ) && isset( $moved['error'] ) ? $moved['error'] : __( 'Could not store the file in the protected directory.', 'music-artist-player-carousel' );
			return new WP_Error( 'mapc_upload_move', $message );
		}

		return basename( $moved['file'] );
	}

	/**
	 * Delete a stored file by filename.
	 *
	 * @param string $filename Filename.
	 * @return void
	 */
	public static function delete( $filename ) {
		$path = self::path_for( $filename );
		if ( '' !== $path && file_exists( $path ) ) {
			@unlink( $path ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged, WordPress.WP.AlternativeFunctions.unlink_unlink
		}
	}

	/**
	 * Streaming endpoint. Serves the protected file with Range support.
	 *
	 * @return void
	 */
	public static function serve() {
		if ( ! isset( $_GET['mapc_stream'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return;
		}

		$track_id = absint( wp_unslash( $_GET['mapc_stream'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$token    = isset( $_GET['token'] ) ? sanitize_text_field( wp_unslash( $_GET['token'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		if ( '' === $token || ! hash_equals( self::token( $track_id ), $token ) ) {
			status_header( 403 );
			exit;
		}

		$filename = self::file_for_track( $track_id );
		$path     = self::path_for( $filename );

		if ( '' === $filename || ! file_exists( $path ) ) {
			status_header( 404 );
			exit;
		}

		$size = (int) filesize( $path );

		// Drop any output buffering so byte ranges are exact and stream promptly.
		while ( ob_get_level() > 0 ) {
			ob_end_clean();
		}

		$start   = 0;
		$end     = $size - 1;
		$partial = false;

		$range_header = isset( $_SERVER['HTTP_RANGE'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_RANGE'] ) ) : '';

		if ( '' !== $range_header && preg_match( '/bytes=(\d*)-(\d*)/', $range_header, $matches ) ) {
			$range_start = $matches[1];
			$range_end   = $matches[2];

			if ( '' === $range_start && '' !== $range_end ) {
				// Suffix range: the final N bytes.
				$suffix = (int) $range_end;
				$start  = max( 0, $size - $suffix );
				$end    = $size - 1;
			} else {
				$start = '' !== $range_start ? (int) $range_start : 0;
				$end   = '' !== $range_end ? (int) $range_end : $size - 1;
			}

			$end = min( $end, $size - 1 );

			if ( $start > $end || $start >= $size ) {
				status_header( 416 );
				header( 'Content-Range: bytes */' . $size );
				exit;
			}

			$partial = true;
		}

		$length = $end - $start + 1;

		@ini_set( 'zlib.output_compression', 'Off' ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
		if ( function_exists( 'apache_setenv' ) ) {
			@apache_setenv( 'no-gzip', '1' ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
		}

		status_header( $partial ? 206 : 200 );
		header( 'Content-Type: ' . self::mime_for( $filename ) );
		header( 'Accept-Ranges: bytes' );
		header( 'Content-Length: ' . $length );
		header( 'Content-Disposition: inline; filename="' . basename( $filename ) . '"' );
		header( 'Content-Encoding: identity' );
		header( 'Cache-Control: private, max-age=0, no-transform' );

		if ( $partial ) {
			header( 'Content-Range: bytes ' . $start . '-' . $end . '/' . $size );
		}

		$handle = fopen( $path, 'rb' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_read_fopen
		if ( false === $handle ) {
			exit;
		}

		fseek( $handle, $start );
		$remaining = $length;
		$chunk     = 1024 * 64;

		while ( $remaining > 0 && ! feof( $handle ) && 0 === connection_status() ) {
			$read = ( $remaining > $chunk ) ? $chunk : $remaining;
			echo fread( $handle, $read ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped, WordPress.WP.AlternativeFunctions.file_system_read_fread
			$remaining -= $read;
			flush();
		}

		fclose( $handle ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_read_fclose
		exit;
	}
}

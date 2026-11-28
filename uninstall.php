<?php
/**
 * Uninstall routine — removes all plugin data.
 *
 * @package MusicArtistPlayerCarousel
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

$mapc_post_types = array( 'mapc_track', 'mapc_playlist' );
$mapc_upload     = wp_upload_dir();
$mapc_dirs       = array(
	trailingslashit( $mapc_upload['basedir'] ) . 'woocommerce_uploads/mapc',
	trailingslashit( $mapc_upload['basedir'] ) . 'mapc-private',
);

foreach ( $mapc_post_types as $mapc_post_type ) {
	$mapc_ids = get_posts(
		array(
			'post_type'      => $mapc_post_type,
			'post_status'    => 'any',
			'posts_per_page' => -1,
			'fields'         => 'ids',
			'no_found_rows'  => true,
		)
	);

	foreach ( $mapc_ids as $mapc_id ) {
		$mapc_private = (string) get_post_meta( (int) $mapc_id, '_mapc_private_file', true );
		if ( '' !== $mapc_private ) {
			foreach ( $mapc_dirs as $mapc_dir ) {
				$mapc_path = $mapc_dir . '/' . basename( $mapc_private );
				if ( file_exists( $mapc_path ) ) {
					@unlink( $mapc_path ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged, WordPress.WP.AlternativeFunctions.unlink_unlink
				}
			}
		}

		wp_delete_post( (int) $mapc_id, true );
	}
}

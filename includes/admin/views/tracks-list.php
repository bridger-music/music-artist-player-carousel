<?php
/**
 * Admin view: track list.
 *
 * @package MusicArtistPlayerCarousel
 *
 * @var array $tracks All tracks.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$mapc_usage = array();
foreach ( MAPC_Playlist::get_all() as $mapc_playlist ) {
	foreach ( $mapc_playlist['track_ids'] as $mapc_tid ) {
		$mapc_usage[ $mapc_tid ] = isset( $mapc_usage[ $mapc_tid ] ) ? $mapc_usage[ $mapc_tid ] + 1 : 1;
	}
}
?>
<div class="wrap mapc-wrap">
	<h1 class="wp-heading-inline"><?php esc_html_e( 'Tracks', 'music-artist-player-carousel' ); ?></h1>
	<a href="<?php echo esc_url( MAPC_Admin::url( 'mapc-track-edit' ) ); ?>" class="page-title-action">
		<?php esc_html_e( 'Add Track', 'music-artist-player-carousel' ); ?>
	</a>
	<hr class="wp-header-end">

	<?php if ( empty( $tracks ) ) : ?>
		<div class="mapc-empty-state">
			<p><?php esc_html_e( 'No tracks yet. Add your first track to start building playlists.', 'music-artist-player-carousel' ); ?></p>
			<a href="<?php echo esc_url( MAPC_Admin::url( 'mapc-track-edit' ) ); ?>" class="button button-primary">
				<?php esc_html_e( 'Add Track', 'music-artist-player-carousel' ); ?>
			</a>
		</div>
	<?php else : ?>
		<table class="wp-list-table widefat fixed striped mapc-table">
			<thead>
				<tr>
					<th scope="col" class="mapc-col-cover"><?php esc_html_e( 'Cover', 'music-artist-player-carousel' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Title', 'music-artist-player-carousel' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Artist', 'music-artist-player-carousel' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Album', 'music-artist-player-carousel' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Source', 'music-artist-player-carousel' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Playlists', 'music-artist-player-carousel' ); ?></th>
					<th scope="col" class="mapc-col-actions"><?php esc_html_e( 'Actions', 'music-artist-player-carousel' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( $tracks as $mapc_track ) : ?>
					<?php
					$mapc_provider = MAPC_Plugin::instance()->get_provider( $mapc_track['source_type'] );
					$mapc_cover    = MAPC_Track::get_cover( $mapc_track['id'], 'thumbnail' );
					$mapc_used     = isset( $mapc_usage[ $mapc_track['id'] ] ) ? (int) $mapc_usage[ $mapc_track['id'] ] : 0;
					?>
					<tr>
						<td class="mapc-col-cover">
							<?php if ( $mapc_cover['thumb'] ) : ?>
								<img class="mapc-thumb" src="<?php echo esc_url( $mapc_cover['thumb'] ); ?>" alt="">
							<?php else : ?>
								<span class="mapc-thumb mapc-thumb--empty" aria-hidden="true">&#9835;</span>
							<?php endif; ?>
						</td>
						<td>
							<strong>
								<a href="<?php echo esc_url( MAPC_Admin::url( 'mapc-track-edit', array( 'track' => $mapc_track['id'] ) ) ); ?>">
									<?php echo esc_html( $mapc_track['title'] ); ?>
								</a>
							</strong>
						</td>
						<td><?php echo esc_html( $mapc_track['artist'] ); ?></td>
						<td><?php echo esc_html( $mapc_track['release'] ); ?></td>
						<td>
							<?php if ( $mapc_provider ) : ?>
								<span class="mapc-badge"><?php echo esc_html( $mapc_provider->get_label() ); ?></span>
							<?php else : ?>
								<span class="mapc-muted">&mdash;</span>
							<?php endif; ?>
						</td>
						<td>
							<?php if ( $mapc_used > 0 ) : ?>
								<?php
								printf(
									/* translators: %d: number of playlists. */
									esc_html( _n( '%d playlist', '%d playlists', $mapc_used, 'music-artist-player-carousel' ) ),
									(int) $mapc_used
								);
								?>
							<?php else : ?>
								<span class="mapc-muted">&mdash;</span>
							<?php endif; ?>
						</td>
						<td class="mapc-col-actions">
							<a class="button button-small" href="<?php echo esc_url( MAPC_Admin::url( 'mapc-track-edit', array( 'track' => $mapc_track['id'] ) ) ); ?>">
								<?php esc_html_e( 'Edit', 'music-artist-player-carousel' ); ?>
							</a>
							<a class="button button-small button-link-delete mapc-confirm-delete" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=mapc_delete_track&track=' . $mapc_track['id'] ), 'mapc_delete_track_' . $mapc_track['id'] ) ); ?>">
								<?php esc_html_e( 'Delete', 'music-artist-player-carousel' ); ?>
							</a>
						</td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
	<?php endif; ?>
</div>

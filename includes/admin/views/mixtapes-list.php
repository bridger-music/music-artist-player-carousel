<?php
/**
 * Admin view: mixtape list.
 *
 * @package MusicArtistPlayerCarousel
 *
 * @var array $mixtapes All mixtapes.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="wrap mapc-wrap">
	<h1 class="wp-heading-inline"><?php esc_html_e( 'Mixtapes', 'music-artist-player-carousel' ); ?></h1>
	<a href="<?php echo esc_url( MAPC_Admin::url( 'mapc-mixtape-edit' ) ); ?>" class="page-title-action">
		<?php esc_html_e( 'Add Mixtape', 'music-artist-player-carousel' ); ?>
	</a>
	<hr class="wp-header-end">

	<p class="description">
		<?php esc_html_e( 'A mixtape is one continuous mix with timestamped cues. As it plays, the current track name, artist and buy link are shown — like chapters in a video.', 'music-artist-player-carousel' ); ?>
	</p>

	<?php if ( empty( $mixtapes ) ) : ?>
		<div class="mapc-empty-state">
			<p><?php esc_html_e( 'No mixtapes yet.', 'music-artist-player-carousel' ); ?></p>
			<a href="<?php echo esc_url( MAPC_Admin::url( 'mapc-mixtape-edit' ) ); ?>" class="button button-primary">
				<?php esc_html_e( 'Add Mixtape', 'music-artist-player-carousel' ); ?>
			</a>
		</div>
	<?php else : ?>
		<table class="wp-list-table widefat fixed striped mapc-table">
			<thead>
				<tr>
					<th scope="col" class="mapc-col-cover"><?php esc_html_e( 'Cover', 'music-artist-player-carousel' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Title', 'music-artist-player-carousel' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Cues', 'music-artist-player-carousel' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Source', 'music-artist-player-carousel' ); ?></th>
					<th scope="col" class="mapc-col-actions"><?php esc_html_e( 'Actions', 'music-artist-player-carousel' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( $mixtapes as $mapc_mix ) : ?>
					<?php
					$mapc_provider = MAPC_Plugin::instance()->get_provider( $mapc_mix['source_type'] );
					$mapc_cover    = MAPC_Mixtape::get_cover( $mapc_mix['id'], 'thumbnail' );
					$mapc_shortcode = '[music_artist_mixtape id="' . (int) $mapc_mix['id'] . '"]';
					?>
					<tr>
						<td class="mapc-col-cover">
							<?php if ( $mapc_cover['src'] ) : ?>
								<img class="mapc-thumb" src="<?php echo esc_url( $mapc_cover['src'] ); ?>" alt="">
							<?php else : ?>
								<span class="mapc-thumb mapc-thumb--empty" aria-hidden="true">&#9835;</span>
							<?php endif; ?>
						</td>
						<td>
							<strong>
								<a href="<?php echo esc_url( MAPC_Admin::url( 'mapc-mixtape-edit', array( 'mixtape' => $mapc_mix['id'] ) ) ); ?>">
									<?php echo esc_html( $mapc_mix['title'] ); ?>
								</a>
							</strong>
							<div><code class="mapc-shortcode"><?php echo esc_html( $mapc_shortcode ); ?></code></div>
						</td>
						<td><?php echo esc_html( count( $mapc_mix['cues'] ) ); ?></td>
						<td>
							<?php if ( $mapc_provider ) : ?>
								<span class="mapc-badge"><?php echo esc_html( $mapc_provider->get_label() ); ?></span>
							<?php else : ?>
								<span class="mapc-muted">&mdash;</span>
							<?php endif; ?>
						</td>
						<td class="mapc-col-actions">
							<a class="button button-small" href="<?php echo esc_url( MAPC_Admin::url( 'mapc-mixtape-edit', array( 'mixtape' => $mapc_mix['id'] ) ) ); ?>">
								<?php esc_html_e( 'Edit', 'music-artist-player-carousel' ); ?>
							</a>
							<a class="button button-small button-link-delete mapc-confirm-delete" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=mapc_delete_mixtape&mixtape=' . $mapc_mix['id'] ), 'mapc_delete_mixtape_' . $mapc_mix['id'] ) ); ?>">
								<?php esc_html_e( 'Delete', 'music-artist-player-carousel' ); ?>
							</a>
						</td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
	<?php endif; ?>
</div>

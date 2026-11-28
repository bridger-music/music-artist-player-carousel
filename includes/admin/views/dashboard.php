<?php
/**
 * Admin view: playlist dashboard.
 *
 * @package MusicArtistPlayerCarousel
 *
 * @var array $playlists Playlists.
 * @var array $tracks    All tracks (used for the stats bar).
 * @var array $mixtapes  All mixtapes.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$mapc_track_count = count( $tracks );
?>
<div class="wrap mapc-wrap">
	<h1 class="wp-heading-inline"><?php esc_html_e( 'Music Artist Player', 'music-artist-player-carousel' ); ?></h1>
	<a href="<?php echo esc_url( MAPC_Admin::url( 'mapc-playlist-edit' ) ); ?>" class="page-title-action">
		<?php esc_html_e( 'Add Playlist', 'music-artist-player-carousel' ); ?>
	</a>
	<hr class="wp-header-end">

	<div class="mapc-stats">
		<div class="mapc-stat">
			<span class="mapc-stat__value"><?php echo esc_html( number_format_i18n( count( $playlists ) ) ); ?></span>
			<span class="mapc-stat__label"><?php esc_html_e( 'Playlists', 'music-artist-player-carousel' ); ?></span>
		</div>
		<div class="mapc-stat">
			<span class="mapc-stat__value"><?php echo esc_html( number_format_i18n( $mapc_track_count ) ); ?></span>
			<span class="mapc-stat__label"><?php esc_html_e( 'Tracks', 'music-artist-player-carousel' ); ?></span>
		</div>
		<div class="mapc-stat">
			<span class="mapc-stat__value"><?php echo esc_html( number_format_i18n( count( $mixtapes ) ) ); ?></span>
			<span class="mapc-stat__label"><?php esc_html_e( 'Mixtapes', 'music-artist-player-carousel' ); ?></span>
		</div>
		<div class="mapc-stat mapc-stat--wide">
			<span class="mapc-stat__label"><?php esc_html_e( 'Shortcode', 'music-artist-player-carousel' ); ?></span>
			<code class="mapc-shortcode">[music_artist_player]</code>
		</div>
	</div>

	<h2 class="mapc-section-title"><?php esc_html_e( 'Export', 'music-artist-player-carousel' ); ?></h2>

	<div class="mapc-panel">
		<p class="description">
			<?php esc_html_e( 'Download CSV files for accounting or to move this catalogue to another site. Sales figures are read live from WooCommerce orders — nothing is stored twice.', 'music-artist-player-carousel' ); ?>
		</p>

		<ul class="mapc-export-list">
			<?php foreach ( MAPC_Export::datasets() as $mapc_export_key => $mapc_export_label ) : ?>
				<?php
				$mapc_export_needs_woo = MAPC_Export::needs_woocommerce( $mapc_export_key );
				$mapc_export_disabled  = $mapc_export_needs_woo && ! MAPC_Woo::is_active();
				?>
				<li class="mapc-export-item<?php echo $mapc_export_disabled ? ' mapc-export-item--disabled' : ''; ?>">
					<?php if ( $mapc_export_disabled ) : ?>
						<span class="mapc-export-item__label"><?php echo esc_html( $mapc_export_label ); ?></span>
					<?php else : ?>
						<a class="mapc-export-item__label" href="<?php echo esc_url( MAPC_Admin_Export::url( $mapc_export_key ) ); ?>">
							<?php echo esc_html( $mapc_export_label ); ?>
						</a>
					<?php endif; ?>
					<span class="mapc-export-item__desc">
						<?php
						echo esc_html(
							$mapc_export_disabled
								? __( 'Requires WooCommerce.', 'music-artist-player-carousel' )
								: MAPC_Export::description( $mapc_export_key )
						);
						?>
					</span>
				</li>
			<?php endforeach; ?>
		</ul>
	</div>

	<h2 class="mapc-section-title"><?php esc_html_e( 'Playlists', 'music-artist-player-carousel' ); ?></h2>

	<?php if ( empty( $playlists ) ) : ?>
		<div class="mapc-empty-state">
			<p><?php esc_html_e( 'No playlists yet. Create your first playlist to start building a carousel.', 'music-artist-player-carousel' ); ?></p>
			<a href="<?php echo esc_url( MAPC_Admin::url( 'mapc-playlist-edit' ) ); ?>" class="button button-primary">
				<?php esc_html_e( 'Add Playlist', 'music-artist-player-carousel' ); ?>
			</a>
		</div>
	<?php else : ?>
		<div class="mapc-cards">
			<?php
			foreach ( $playlists as $mapc_playlist ) :
				$mapc_track_ids = $mapc_playlist['track_ids'];
				$mapc_count     = count( $mapc_track_ids );
				$mapc_shortcode = '[music_artist_player playlist="' . (int) $mapc_playlist['id'] . '"]';
				?>
				<details class="mapc-card">
					<summary class="mapc-card__summary">
						<span class="mapc-card__title"><?php echo esc_html( $mapc_playlist['title'] ); ?></span>
						<span class="mapc-card__meta">
							<?php
							printf(
								/* translators: %d: number of tracks. */
								esc_html( _n( '%d track', '%d tracks', $mapc_count, 'music-artist-player-carousel' ) ),
								(int) $mapc_count
							);
							?>
						</span>
						<span class="mapc-card__chevron" aria-hidden="true"></span>
					</summary>

					<div class="mapc-card__body">
						<?php if ( '' !== $mapc_playlist['description'] ) : ?>
							<p class="mapc-card__description"><?php echo esc_html( wp_strip_all_tags( $mapc_playlist['description'] ) ); ?></p>
						<?php endif; ?>

						<div class="mapc-card__shortcode">
							<label><?php esc_html_e( 'Shortcode', 'music-artist-player-carousel' ); ?></label>
							<code class="mapc-shortcode"><?php echo esc_html( $mapc_shortcode ); ?></code>
							<button type="button" class="button button-small mapc-copy" data-mapc-copy="<?php echo esc_attr( $mapc_shortcode ); ?>">
								<?php esc_html_e( 'Copy', 'music-artist-player-carousel' ); ?>
							</button>
						</div>

						<?php if ( empty( $mapc_track_ids ) ) : ?>
							<p class="mapc-muted"><?php esc_html_e( 'This playlist has no tracks yet.', 'music-artist-player-carousel' ); ?></p>
						<?php else : ?>
							<ol class="mapc-card__tracks">
								<?php
								foreach ( $mapc_track_ids as $mapc_track_id ) :
									$mapc_track = MAPC_Track::get( $mapc_track_id );
									if ( ! $mapc_track ) {
										continue;
									}
									?>
									<li>
										<span class="mapc-card__track-title"><?php echo esc_html( $mapc_track['title'] ); ?></span>
										<?php if ( '' !== $mapc_track['artist'] ) : ?>
											<span class="mapc-card__track-artist"><?php echo esc_html( $mapc_track['artist'] ); ?></span>
										<?php endif; ?>
									</li>
								<?php endforeach; ?>
							</ol>
						<?php endif; ?>

						<div class="mapc-card__actions">
							<a class="button button-primary" href="<?php echo esc_url( MAPC_Admin::url( 'mapc-playlist-edit', array( 'playlist' => $mapc_playlist['id'] ) ) ); ?>">
								<?php esc_html_e( 'Edit playlist', 'music-artist-player-carousel' ); ?>
							</a>
							<a class="button button-link-delete mapc-confirm-delete" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=mapc_delete_playlist&playlist=' . $mapc_playlist['id'] ), 'mapc_delete_playlist_' . $mapc_playlist['id'] ) ); ?>">
								<?php esc_html_e( 'Delete', 'music-artist-player-carousel' ); ?>
							</a>
						</div>
					</div>
				</details>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>

	<h2 class="mapc-section-title"><?php esc_html_e( 'Mixtapes', 'music-artist-player-carousel' ); ?></h2>

	<?php if ( empty( $mixtapes ) ) : ?>
		<div class="mapc-empty-state">
			<p><?php esc_html_e( 'No mixtapes yet. A mixtape is one continuous mix with timestamped cues.', 'music-artist-player-carousel' ); ?></p>
			<a href="<?php echo esc_url( MAPC_Admin::url( 'mapc-mixtape-edit' ) ); ?>" class="button button-primary">
				<?php esc_html_e( 'Add Mixtape', 'music-artist-player-carousel' ); ?>
			</a>
		</div>
	<?php else : ?>
		<div class="mapc-cards">
			<?php
			foreach ( $mixtapes as $mapc_mixtape ) :
				$mapc_provider  = MAPC_Plugin::instance()->get_provider( $mapc_mixtape['source_type'] );
				$mapc_cue_count = count( $mapc_mixtape['cues'] );
				$mapc_shortcode = '[music_artist_mixtape id="' . (int) $mapc_mixtape['id'] . '"]';
				?>
				<details class="mapc-card">
					<summary class="mapc-card__summary">
						<span class="mapc-card__title"><?php echo esc_html( $mapc_mixtape['title'] ); ?></span>
						<span class="mapc-card__meta">
							<?php
							printf(
								/* translators: %d: number of cues. */
								esc_html( _n( '%d cue', '%d cues', $mapc_cue_count, 'music-artist-player-carousel' ) ),
								(int) $mapc_cue_count
							);
							?>
						</span>
						<span class="mapc-card__chevron" aria-hidden="true"></span>
					</summary>

					<div class="mapc-card__body">
						<?php if ( '' !== $mapc_mixtape['description'] ) : ?>
							<p class="mapc-card__description"><?php echo esc_html( wp_strip_all_tags( $mapc_mixtape['description'] ) ); ?></p>
						<?php endif; ?>

						<p class="mapc-card__meta-line">
							<?php if ( $mapc_provider ) : ?>
								<span class="mapc-badge"><?php echo esc_html( $mapc_provider->get_label() ); ?></span>
							<?php else : ?>
								<span class="mapc-muted">&mdash;</span>
							<?php endif; ?>
						</p>

						<div class="mapc-card__shortcode">
							<label><?php esc_html_e( 'Shortcode', 'music-artist-player-carousel' ); ?></label>
							<code class="mapc-shortcode"><?php echo esc_html( $mapc_shortcode ); ?></code>
							<button type="button" class="button button-small mapc-copy" data-mapc-copy="<?php echo esc_attr( $mapc_shortcode ); ?>">
								<?php esc_html_e( 'Copy', 'music-artist-player-carousel' ); ?>
							</button>
						</div>

						<?php if ( $mapc_cue_count > 0 ) : ?>
							<ol class="mapc-card__tracks">
								<?php foreach ( $mapc_mixtape['cues'] as $mapc_cue ) : ?>
									<li>
										<span class="mapc-card__track-title"><?php echo esc_html( $mapc_cue['title'] ); ?></span>
										<?php if ( '' !== $mapc_cue['artist'] ) : ?>
											<span class="mapc-card__track-artist"><?php echo esc_html( $mapc_cue['artist'] ); ?></span>
										<?php endif; ?>
										<span class="mapc-muted"><?php echo esc_html( MAPC_Track::format_time( $mapc_cue['time'] ) ); ?></span>
									</li>
								<?php endforeach; ?>
							</ol>
						<?php else : ?>
							<p class="mapc-muted"><?php esc_html_e( 'This mixtape has no cues yet.', 'music-artist-player-carousel' ); ?></p>
						<?php endif; ?>

						<div class="mapc-card__actions">
							<a class="button button-primary" href="<?php echo esc_url( MAPC_Admin::url( 'mapc-mixtape-edit', array( 'mixtape' => $mapc_mixtape['id'] ) ) ); ?>">
								<?php esc_html_e( 'Edit mixtape', 'music-artist-player-carousel' ); ?>
							</a>
							<a class="button button-link-delete mapc-confirm-delete" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=mapc_delete_mixtape&mixtape=' . $mapc_mixtape['id'] ), 'mapc_delete_mixtape_' . $mapc_mixtape['id'] ) ); ?>">
								<?php esc_html_e( 'Delete', 'music-artist-player-carousel' ); ?>
							</a>
						</div>
					</div>
				</details>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>
</div>

<?php
/**
 * Admin view: add / edit playlist.
 *
 * @package MusicArtistPlayerCarousel
 *
 * @var array $playlist   Playlist data.
 * @var array $all_tracks Every available track.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$mapc_is_edit   = $playlist['id'] > 0;
$mapc_selected  = array_map( 'intval', $playlist['track_ids'] );
$mapc_by_id     = array();
foreach ( $all_tracks as $mapc_t ) {
	$mapc_by_id[ (int) $mapc_t['id'] ] = $mapc_t;
}
?>
<div class="wrap mapc-wrap">
	<h1 class="wp-heading-inline">
		<?php echo esc_html( $mapc_is_edit ? __( 'Edit Playlist', 'music-artist-player-carousel' ) : __( 'Add Playlist', 'music-artist-player-carousel' ) ); ?>
	</h1>
	<a href="<?php echo esc_url( MAPC_Admin::url( MAPC_MENU_SLUG ) ); ?>" class="page-title-action">
		<?php esc_html_e( 'Back to Dashboard', 'music-artist-player-carousel' ); ?>
	</a>
	<hr class="wp-header-end">

	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="mapc-form">
		<input type="hidden" name="action" value="mapc_save_playlist">
		<input type="hidden" name="playlist_id" value="<?php echo esc_attr( $playlist['id'] ); ?>">
		<?php wp_nonce_field( 'mapc_save_playlist' ); ?>

		<div class="mapc-panel">
			<h2 class="mapc-panel__title"><?php esc_html_e( 'Playlist details', 'music-artist-player-carousel' ); ?></h2>

			<div class="mapc-field">
				<label class="mapc-field__label" for="mapc-playlist-title"><?php esc_html_e( 'Playlist name', 'music-artist-player-carousel' ); ?> <span class="mapc-required">*</span></label>
				<input type="text" id="mapc-playlist-title" name="title" class="regular-text" required
					value="<?php echo esc_attr( $playlist['title'] ); ?>"
					placeholder="<?php esc_attr_e( 'e.g. Latest Releases', 'music-artist-player-carousel' ); ?>">
			</div>

			<div class="mapc-field">
				<label class="mapc-field__label" for="mapc-playlist-description"><?php esc_html_e( 'Description', 'music-artist-player-carousel' ); ?></label>
				<textarea id="mapc-playlist-description" name="description" rows="3" class="large-text"><?php echo esc_textarea( $playlist['description'] ); ?></textarea>
			</div>

			<label class="mapc-checkbox">
				<input type="checkbox" name="show_title" value="yes" <?php checked( $playlist['show_title'], 'yes' ); ?>>
				<?php esc_html_e( 'Show the playlist name above the carousel (as an H2 heading)', 'music-artist-player-carousel' ); ?>
			</label>

			<label class="mapc-checkbox">
				<input type="checkbox" name="in_collection" value="yes" <?php checked( $playlist['in_collection'], 'yes' ); ?>>
				<?php esc_html_e( 'Add this as a collection (show it on the collections page)', 'music-artist-player-carousel' ); ?>
			</label>

			<label class="mapc-checkbox">
				<input type="checkbox" name="continuous" value="yes" <?php checked( $playlist['continuous'], 'yes' ); ?>>
				<?php esc_html_e( 'Continuous playback — when a track ends, play the next one automatically', 'music-artist-player-carousel' ); ?>
			</label>

			<div class="mapc-field">
				<label class="mapc-field__label"><?php esc_html_e( 'Collection cover', 'music-artist-player-carousel' ); ?></label>
				<?php $mapc_pl_cover = $playlist['cover_id'] > 0 ? wp_get_attachment_image_url( $playlist['cover_id'], 'medium' ) : ''; ?>
				<div class="mapc-cover-field" data-mapc-cover>
					<div class="mapc-cover-preview">
						<?php if ( $mapc_pl_cover ) : ?>
							<img src="<?php echo esc_url( $mapc_pl_cover ); ?>" alt="" data-mapc-cover-image>
						<?php else : ?>
							<span class="mapc-cover-placeholder" data-mapc-cover-placeholder aria-hidden="true">&#9835;</span>
						<?php endif; ?>
					</div>
					<input type="hidden" name="cover_id" value="<?php echo esc_attr( $playlist['cover_id'] ); ?>" data-mapc-cover-id>
					<button type="button" class="button" data-mapc-cover-pick><?php esc_html_e( 'Select cover', 'music-artist-player-carousel' ); ?></button>
					<button type="button" class="button-link" data-mapc-cover-clear><?php esc_html_e( 'Remove', 'music-artist-player-carousel' ); ?></button>
				</div>
				<p class="mapc-field__help"><?php esc_html_e( 'Shown as the album cover on the collections page. Leave blank to use the first track\'s cover.', 'music-artist-player-carousel' ); ?></p>
			</div>
		</div>

		<div class="mapc-panel">
			<h2 class="mapc-panel__title"><?php esc_html_e( 'Tracks', 'music-artist-player-carousel' ); ?></h2>
			<p class="description"><?php esc_html_e( 'Add tracks from the left and drag them on the right to set the order they play in.', 'music-artist-player-carousel' ); ?></p>

			<div class="mapc-builder" data-mapc-builder>
				<div class="mapc-builder__col">
					<h3 class="mapc-builder__heading"><?php esc_html_e( 'Available tracks', 'music-artist-player-carousel' ); ?></h3>
					<input type="search" class="mapc-search" placeholder="<?php esc_attr_e( 'Search tracks…', 'music-artist-player-carousel' ); ?>" aria-label="<?php esc_attr_e( 'Search tracks', 'music-artist-player-carousel' ); ?>">

					<?php if ( empty( $all_tracks ) ) : ?>
						<p class="mapc-muted">
							<?php
							printf(
								/* translators: %s: add track URL. */
								wp_kses_post( __( 'No tracks yet. <a href="%s">Add a track</a> first.', 'music-artist-player-carousel' ) ),
								esc_url( MAPC_Admin::url( 'mapc-track-edit' ) )
							);
							?>
						</p>
					<?php else : ?>
						<ul class="mapc-track-list" data-mapc-available>
							<?php foreach ( $all_tracks as $mapc_track ) : ?>
								<?php
								$mapc_is_selected = in_array( (int) $mapc_track['id'], $mapc_selected, true );
								$mapc_search      = strtolower( $mapc_track['title'] . ' ' . $mapc_track['artist'] . ' ' . $mapc_track['release'] );
								?>
								<li class="mapc-track-item" data-mapc-id="<?php echo esc_attr( $mapc_track['id'] ); ?>" data-mapc-search="<?php echo esc_attr( $mapc_search ); ?>" <?php echo $mapc_is_selected ? 'hidden' : ''; ?>>
									<span class="mapc-track-item__label">
										<strong><?php echo esc_html( $mapc_track['title'] ); ?></strong>
										<?php if ( '' !== $mapc_track['artist'] ) : ?>
											<em><?php echo esc_html( $mapc_track['artist'] ); ?></em>
										<?php endif; ?>
									</span>
									<button type="button" class="button button-small" data-mapc-add><?php esc_html_e( 'Add', 'music-artist-player-carousel' ); ?></button>
								</li>
							<?php endforeach; ?>
						</ul>
						<p class="mapc-muted mapc-search-empty" data-mapc-search-empty hidden><?php esc_html_e( 'No matching tracks.', 'music-artist-player-carousel' ); ?></p>
					<?php endif; ?>
				</div>

				<div class="mapc-builder__col">
					<h3 class="mapc-builder__heading"><?php esc_html_e( 'Playlist order', 'music-artist-player-carousel' ); ?></h3>
					<ul class="mapc-track-list mapc-track-list--selected" data-mapc-selected>
						<?php foreach ( $mapc_selected as $mapc_track_id ) : ?>
							<?php
							if ( ! isset( $mapc_by_id[ $mapc_track_id ] ) ) {
								continue;
							}
							$mapc_track = $mapc_by_id[ $mapc_track_id ];
							?>
							<li class="mapc-track-item" data-mapc-id="<?php echo esc_attr( $mapc_track['id'] ); ?>" draggable="true">
								<span class="mapc-track-item__handle" aria-hidden="true">&#9776;</span>
								<span class="mapc-track-item__label">
									<strong><?php echo esc_html( $mapc_track['title'] ); ?></strong>
									<?php if ( '' !== $mapc_track['artist'] ) : ?>
										<em><?php echo esc_html( $mapc_track['artist'] ); ?></em>
									<?php endif; ?>
								</span>
								<button type="button" class="button-link mapc-track-item__remove" data-mapc-remove><?php esc_html_e( 'Remove', 'music-artist-player-carousel' ); ?></button>
								<input type="hidden" name="tracks[]" value="<?php echo esc_attr( $mapc_track['id'] ); ?>">
							</li>
						<?php endforeach; ?>
					</ul>
					<p class="mapc-muted" data-mapc-selected-empty <?php echo empty( $mapc_selected ) ? '' : 'hidden'; ?>>
						<?php esc_html_e( 'No tracks in this playlist yet.', 'music-artist-player-carousel' ); ?>
					</p>
				</div>
			</div>
		</div>

		<p class="mapc-actions">
			<button type="submit" class="button button-primary button-hero">
				<?php echo esc_html( $mapc_is_edit ? __( 'Save Playlist', 'music-artist-player-carousel' ) : __( 'Create Playlist', 'music-artist-player-carousel' ) ); ?>
			</button>
		</p>
	</form>
</div>

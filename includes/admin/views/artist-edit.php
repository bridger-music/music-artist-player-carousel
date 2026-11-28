<?php
/**
 * Admin view: add / edit artist.
 *
 * @package MusicArtistPlayerCarousel
 *
 * @var array $artist          Artist data.
 * @var int[] $release_tracks  Tracks where the artist is a release artist.
 * @var int[] $composer_tracks Tracks where the artist is a composer.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$mapc_is_edit = $artist['id'] > 0;
$mapc_archived = $mapc_is_edit && MAPC_Artist::is_archived( $artist );
?>
<div class="wrap mapc-wrap">
	<h1 class="wp-heading-inline">
		<?php echo esc_html( $mapc_is_edit ? __( 'Edit Artist', 'music-artist-player-carousel' ) : __( 'Add Artist', 'music-artist-player-carousel' ) ); ?>
	</h1>
	<a href="<?php echo esc_url( MAPC_Admin::url( 'mapc-artists' ) ); ?>" class="page-title-action">
		<?php esc_html_e( 'Back to Artists', 'music-artist-player-carousel' ); ?>
	</a>
	<?php if ( $mapc_archived ) : ?>
		<a href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=mapc_restore_artist&artist=' . $artist['id'] ), 'mapc_restore_artist_' . $artist['id'] ) ); ?>" class="page-title-action">
			<?php esc_html_e( 'Restore', 'music-artist-player-carousel' ); ?>
		</a>
	<?php elseif ( $mapc_is_edit ) : ?>
		<a href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=mapc_archive_artist&artist=' . $artist['id'] ), 'mapc_archive_artist_' . $artist['id'] ) ); ?>" class="page-title-action">
			<?php esc_html_e( 'Archive', 'music-artist-player-carousel' ); ?>
		</a>
	<?php endif; ?>
	<hr class="wp-header-end">

	<?php if ( $mapc_archived ) : ?>
		<div class="mapc-notice">
			<?php esc_html_e( 'This artist is archived. Credits and sales attribution are kept, but the artist no longer appears in the pickers when adding new credits. Restore to make them selectable again.', 'music-artist-player-carousel' ); ?>
		</div>
	<?php endif; ?>

	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="mapc-form">
		<input type="hidden" name="action" value="mapc_save_artist">
		<input type="hidden" name="artist_id" value="<?php echo esc_attr( $artist['id'] ); ?>">
		<?php wp_nonce_field( 'mapc_save_artist' ); ?>

		<div class="mapc-panel">
			<h2 class="mapc-panel__title"><?php esc_html_e( 'Artist details', 'music-artist-player-carousel' ); ?></h2>

			<div class="mapc-field">
				<label class="mapc-field__label" for="mapc-artist-name"><?php esc_html_e( 'Name', 'music-artist-player-carousel' ); ?> <span class="mapc-required">*</span></label>
				<input type="text" id="mapc-artist-name" name="name" class="regular-text" required value="<?php echo esc_attr( $artist['name'] ); ?>">
			</div>

			<div class="mapc-field">
				<label class="mapc-field__label" for="mapc-artist-display"><?php esc_html_e( 'Display name', 'music-artist-player-carousel' ); ?></label>
				<input type="text" id="mapc-artist-display" name="display_name" class="regular-text" value="<?php echo esc_attr( $artist['display_name'] ); ?>">
				<p class="mapc-field__help"><?php esc_html_e( 'Optional. Used for display when it differs from the credit name.', 'music-artist-player-carousel' ); ?></p>
			</div>

			<div class="mapc-field">
				<label class="mapc-field__label" for="mapc-artist-notes"><?php esc_html_e( 'Notes', 'music-artist-player-carousel' ); ?></label>
				<textarea id="mapc-artist-notes" name="notes" rows="3" class="large-text"><?php echo esc_textarea( $artist['notes'] ); ?></textarea>
			</div>
		</div>

		<p class="mapc-actions">
			<button type="submit" class="button button-primary button-hero">
				<?php echo esc_html( $mapc_is_edit ? __( 'Save Artist', 'music-artist-player-carousel' ) : __( 'Create Artist', 'music-artist-player-carousel' ) ); ?>
			</button>
		</p>
	</form>

	<?php if ( $mapc_is_edit ) : ?>
		<div class="mapc-columns">
			<div class="mapc-columns__main">
				<div class="mapc-panel">
					<h2 class="mapc-panel__title"><?php esc_html_e( 'Release artist on', 'music-artist-player-carousel' ); ?></h2>
					<?php if ( empty( $release_tracks ) ) : ?>
						<p class="mapc-muted"><?php esc_html_e( 'Not credited as a release artist on any tracks.', 'music-artist-player-carousel' ); ?></p>
					<?php else : ?>
						<ul class="mapc-credit-list">
							<?php foreach ( $release_tracks as $mapc_track_id ) : ?>
								<?php $mapc_track = MAPC_Track::get( $mapc_track_id ); ?>
								<?php if ( $mapc_track ) : ?>
									<li>
										<a href="<?php echo esc_url( MAPC_Admin::url( 'mapc-track-edit', array( 'track' => $mapc_track_id ) ) ); ?>">
											<?php echo esc_html( $mapc_track['title'] ); ?>
										</a>
									</li>
								<?php endif; ?>
							<?php endforeach; ?>
						</ul>
					<?php endif; ?>
				</div>
			</div>
			<div class="mapc-columns__side">
				<div class="mapc-panel">
					<h2 class="mapc-panel__title"><?php esc_html_e( 'Composer on', 'music-artist-player-carousel' ); ?></h2>
					<?php if ( empty( $composer_tracks ) ) : ?>
						<p class="mapc-muted"><?php esc_html_e( 'Not credited as a composer on any tracks.', 'music-artist-player-carousel' ); ?></p>
					<?php else : ?>
						<ul class="mapc-credit-list">
							<?php foreach ( $composer_tracks as $mapc_track_id ) : ?>
								<?php $mapc_track = MAPC_Track::get( $mapc_track_id ); ?>
								<?php if ( $mapc_track ) : ?>
									<li>
										<a href="<?php echo esc_url( MAPC_Admin::url( 'mapc-track-edit', array( 'track' => $mapc_track_id ) ) ); ?>">
											<?php echo esc_html( $mapc_track['title'] ); ?>
										</a>
									</li>
								<?php endif; ?>
							<?php endforeach; ?>
						</ul>
					<?php endif; ?>
				</div>
			</div>
		</div>
	<?php endif; ?>
</div>

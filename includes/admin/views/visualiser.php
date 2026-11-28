<?php
/**
 * Admin view: Visualiser.
 *
 * @package MusicArtistPlayerCarousel
 *
 * @var array  $playlists  All playlists.
 * @var array  $mixtapes   All mixtapes.
 * @var string $type       playlist|mixtape.
 * @var int    $playlist_id Selected playlist id.
 * @var int    $mixtape_id  Selected mixtape id.
 * @var string $autoplay   yes|no.
 * @var string $links      yes|no.
 * @var string $description yes|no.
 * @var string $heading    Optional heading.
 * @var string $preview    Rendered shortcode output.
 * @var string $shortcode  Shortcode string for the current selection.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$mapc_device = 'desktop';
?>
<div class="wrap mapc-wrap">
	<h1 class="wp-heading-inline"><?php esc_html_e( 'Visualiser', 'music-artist-player-carousel' ); ?></h1>
	<hr class="wp-header-end">

	<p class="description">
		<?php esc_html_e( 'Preview exactly how a playlist or mixtape renders on the frontend, switch between desktop and phone layouts, and copy the embed shortcode.', 'music-artist-player-carousel' ); ?>
	</p>

	<?php if ( empty( $playlists ) && empty( $mixtapes ) ) : ?>
		<div class="mapc-empty-state">
			<p><?php esc_html_e( 'Nothing to preview yet. Create a playlist or a mixtape first, then come back to visualise it.', 'music-artist-player-carousel' ); ?></p>
			<a href="<?php echo esc_url( MAPC_Admin::url( 'mapc-playlist-edit' ) ); ?>" class="button button-primary">
				<?php esc_html_e( 'Add Playlist', 'music-artist-player-carousel' ); ?>
			</a>
		</div>
	<?php else : ?>

		<form method="get" action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>" class="mapc-visualiser__controls">
			<input type="hidden" name="page" value="mapc-visualiser">
			<input type="hidden" name="mapc_visualised" value="1">

			<label class="mapc-visualiser__control">
				<span><?php esc_html_e( 'Show', 'music-artist-player-carousel' ); ?></span>
				<select name="type" data-mapc-visualiser-type>
					<option value="playlist" <?php selected( $type, 'playlist' ); ?>><?php esc_html_e( 'Playlist', 'music-artist-player-carousel' ); ?></option>
					<option value="mixtape" <?php selected( $type, 'mixtape' ); ?>><?php esc_html_e( 'Mixtape', 'music-artist-player-carousel' ); ?></option>
				</select>
			</label>

			<label class="mapc-visualiser__control" data-mapc-visualiser-group="playlist" <?php echo 'playlist' === $type ? '' : 'hidden'; ?>>
				<span><?php esc_html_e( 'Playlist', 'music-artist-player-carousel' ); ?></span>
				<select name="playlist">
					<?php foreach ( $playlists as $mapc_pl ) : ?>
						<option value="<?php echo esc_attr( $mapc_pl['id'] ); ?>" <?php selected( $playlist_id, $mapc_pl['id'] ); ?>>
							<?php echo esc_html( $mapc_pl['title'] ); ?>
							(<?php echo esc_html( count( $mapc_pl['track_ids'] ) ); ?>)
						</option>
					<?php endforeach; ?>
				</select>
			</label>

			<label class="mapc-visualiser__control" data-mapc-visualiser-group="mixtape" <?php echo 'mixtape' === $type ? '' : 'hidden'; ?>>
				<span><?php esc_html_e( 'Mixtape', 'music-artist-player-carousel' ); ?></span>
				<select name="mixtape">
					<?php if ( empty( $mixtapes ) ) : ?>
						<option value="0"><?php esc_html_e( 'No mixtapes yet', 'music-artist-player-carousel' ); ?></option>
					<?php else : ?>
						<?php foreach ( $mixtapes as $mapc_mix ) : ?>
							<option value="<?php echo esc_attr( $mapc_mix['id'] ); ?>" <?php selected( $mixtape_id, $mapc_mix['id'] ); ?>>
								<?php echo esc_html( $mapc_mix['title'] ); ?>
								(<?php echo esc_html( count( $mapc_mix['cues'] ) ); ?>)
							</option>
						<?php endforeach; ?>
					<?php endif; ?>
				</select>
			</label>

			<label class="mapc-visualiser__control" data-mapc-visualiser-group="playlist" <?php echo 'playlist' === $type ? '' : 'hidden'; ?>>
				<span><?php esc_html_e( 'Heading', 'music-artist-player-carousel' ); ?></span>
				<input type="text" name="heading" value="<?php echo esc_attr( $heading ); ?>" placeholder="<?php esc_attr_e( 'Optional', 'music-artist-player-carousel' ); ?>">
			</label>

			<label class="mapc-visualiser__check" data-mapc-visualiser-group="playlist" <?php echo 'playlist' === $type ? '' : 'hidden'; ?>>
				<input type="checkbox" name="autoplay" value="yes" <?php checked( $autoplay, 'yes' ); ?>>
				<?php esc_html_e( 'Autoplay', 'music-artist-player-carousel' ); ?>
			</label>
			<label class="mapc-visualiser__check" data-mapc-visualiser-group="playlist" <?php echo 'playlist' === $type ? '' : 'hidden'; ?>>
				<input type="checkbox" name="links" value="yes" <?php checked( $links, 'yes' ); ?>>
				<?php esc_html_e( 'Show links', 'music-artist-player-carousel' ); ?>
			</label>
			<label class="mapc-visualiser__check" data-mapc-visualiser-group="playlist" <?php echo 'playlist' === $type ? '' : 'hidden'; ?>>
				<input type="checkbox" name="description" value="yes" <?php checked( $description, 'yes' ); ?>>
				<?php esc_html_e( 'Show description', 'music-artist-player-carousel' ); ?>
			</label>

			<button type="submit" class="button button-primary"><?php esc_html_e( 'Update preview', 'music-artist-player-carousel' ); ?></button>
		</form>

		<div class="mapc-visualiser__toolbar">
			<div class="mapc-device-toggle" role="group" aria-label="<?php esc_attr_e( 'Preview width', 'music-artist-player-carousel' ); ?>">
				<button type="button" class="button is-active" data-mapc-device="desktop"><?php esc_html_e( 'Desktop', 'music-artist-player-carousel' ); ?></button>
				<button type="button" class="button" data-mapc-device="mobile"><?php esc_html_e( 'Phone', 'music-artist-player-carousel' ); ?></button>
			</div>

			<div class="mapc-visualiser__embed">
				<code class="mapc-shortcode"><?php echo esc_html( $shortcode ); ?></code>
				<button type="button" class="button button-small mapc-copy" data-mapc-copy="<?php echo esc_attr( $shortcode ); ?>">
					<?php esc_html_e( 'Copy shortcode', 'music-artist-player-carousel' ); ?>
				</button>
			</div>
		</div>

		<div class="mapc-visualiser__stage is-desktop" data-mapc-stage data-device="<?php echo esc_attr( $mapc_device ); ?>">
			<div class="mapc-visualiser__device">
				<div class="mapc-visualiser__notch" aria-hidden="true"></div>
				<div class="mapc-visualiser__screen">
					<?php
					if ( '' !== $preview ) {
						echo $preview; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- shortcode output is already escaped.
					} else {
						echo '<p class="mapc-muted">' . esc_html(
							'mixtape' === $type
								? __( 'This mixtape has no playable source yet.', 'music-artist-player-carousel' )
								: __( 'This playlist has no playable tracks yet.', 'music-artist-player-carousel' )
						) . '</p>';
					}
					?>
				</div>
				<div class="mapc-visualiser__home" aria-hidden="true"></div>
			</div>
		</div>

	<?php endif; ?>
</div>

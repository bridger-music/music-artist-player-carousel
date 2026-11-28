<?php
/**
 * Admin view: add / edit track.
 *
 * @package MusicArtistPlayerCarousel
 *
 * @var array $track     Track data.
 * @var array $providers Registered audio providers.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$mapc_is_edit = $track['id'] > 0;
$mapc_artist_names = MAPC_Artist::get_active();
$mapc_playlists       = MAPC_Playlist::get_all();
$mapc_track_playlists = $mapc_is_edit ? MAPC_Playlist::get_for_track( $track['id'] ) : array();
$mapc_cover   = $mapc_is_edit ? MAPC_Track::get_cover( $track['id'], 'medium' ) : array(
	'full'  => '',
	'thumb' => '',
	'alt'   => '',
);

$mapc_get_value = static function ( $key ) use ( $track ) {
	if ( $track['id'] > 0 ) {
		return get_post_meta( $track['id'], MAPC_Track::meta_key( $key ), true );
	}
	return '';
};

$mapc_links = ! empty( $track['links'] ) ? $track['links'] : array(
	array(
		'label' => '',
		'url'   => '',
	),
);
?>
<div class="wrap mapc-wrap">
	<h1 class="wp-heading-inline">
		<?php echo esc_html( $mapc_is_edit ? __( 'Edit Track', 'music-artist-player-carousel' ) : __( 'Add Track', 'music-artist-player-carousel' ) ); ?>
	</h1>
	<a href="<?php echo esc_url( MAPC_Admin::url( 'mapc-tracks' ) ); ?>" class="page-title-action">
		<?php esc_html_e( 'Back to Tracks', 'music-artist-player-carousel' ); ?>
	</a>
	<hr class="wp-header-end">

	<form method="post" enctype="multipart/form-data" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="mapc-form">
		<input type="hidden" name="action" value="mapc_save_track">
		<input type="hidden" name="track_id" value="<?php echo esc_attr( $track['id'] ); ?>">
		<?php wp_nonce_field( 'mapc_save_track' ); ?>

		<div class="mapc-columns">
			<div class="mapc-columns__main">

				<div class="mapc-panel">
					<h2 class="mapc-panel__title"><?php esc_html_e( 'Track details', 'music-artist-player-carousel' ); ?></h2>

					<div class="mapc-field">
						<label class="mapc-field__label" for="mapc-track-title"><?php esc_html_e( 'Track title', 'music-artist-player-carousel' ); ?> <span class="mapc-required">*</span></label>
						<input type="text" id="mapc-track-title" name="title" class="regular-text" required
							value="<?php echo esc_attr( $track['title'] ); ?>">
					</div>

					<div class="mapc-field">
						<label class="mapc-field__label" for="mapc-track-artist"><?php esc_html_e( 'Artist name', 'music-artist-player-carousel' ); ?></label>
						<input type="text" id="mapc-track-artist" name="artist" class="regular-text" list="mapc-artist-names"
							value="<?php echo esc_attr( $track['artist'] ); ?>"
							placeholder="<?php esc_attr_e( 'Choose an artist or type a new name', 'music-artist-player-carousel' ); ?>">
						<datalist id="mapc-artist-names">
							<?php foreach ( $mapc_artist_names as $mapc_artist_name ) : ?>
								<option value="<?php echo esc_attr( $mapc_artist_name['name'] ); ?>"></option>
							<?php endforeach; ?>
						</datalist>
						<p class="mapc-field__help">
							<?php
							printf(
								/* translators: %s: artists admin URL. */
								wp_kses_post( __( 'Start typing to pick an existing artist, or type a new name. Manage the list in <a href="%s">Artists</a>. For multiple release artists, use the Credits &amp; splits panel below.', 'music-artist-player-carousel' ) ),
								esc_url( MAPC_Admin::url( 'mapc-artists' ) )
							);
							?>
						</p>
					</div>

					<div class="mapc-field">
						<label class="mapc-field__label" for="mapc-track-release"><?php esc_html_e( 'Album', 'music-artist-player-carousel' ); ?></label>
						<input type="text" id="mapc-track-release" name="release" class="regular-text"
							value="<?php echo esc_attr( $track['release'] ); ?>">
					</div>

					<div class="mapc-field">
						<label class="mapc-field__label" for="mapc-track-description"><?php esc_html_e( 'Description', 'music-artist-player-carousel' ); ?></label>
						<textarea id="mapc-track-description" name="description" rows="3" class="large-text"><?php echo esc_textarea( $track['description'] ); ?></textarea>
					</div>

					<?php if ( ! empty( $mapc_playlists ) ) : ?>
						<div class="mapc-field">
							<label class="mapc-field__label" for="mapc-track-playlists"><?php esc_html_e( 'Add to existing playlist', 'music-artist-player-carousel' ); ?></label>
							<select id="mapc-track-playlists" name="playlists[]" multiple size="<?php echo esc_attr( min( 6, max( 3, count( $mapc_playlists ) ) ) ); ?>" class="mapc-select">
								<?php foreach ( $mapc_playlists as $mapc_playlist ) : ?>
									<option value="<?php echo esc_attr( $mapc_playlist['id'] ); ?>" <?php selected( in_array( (int) $mapc_playlist['id'], $mapc_track_playlists, true ) ); ?>>
										<?php echo esc_html( $mapc_playlist['title'] ); ?>
									</option>
								<?php endforeach; ?>
							</select>
							<p class="mapc-field__help">
								<?php esc_html_e( 'Optional. Hold ⌘/Ctrl to pick more than one. The track is appended to each selected playlist — reorder tracks in the playlist editor.', 'music-artist-player-carousel' ); ?>
							</p>
						</div>
					<?php endif; ?>
				</div>

				<div class="mapc-panel">
					<h2 class="mapc-panel__title"><?php esc_html_e( 'Audio source', 'music-artist-player-carousel' ); ?></h2>
					<p class="description"><?php esc_html_e( 'Choose where this track plays from. Only the selected provider loads its player on the frontend.', 'music-artist-player-carousel' ); ?></p>

					<div class="mapc-source-picker">
						<?php foreach ( $providers as $mapc_provider ) : ?>
							<label class="mapc-source-option">
								<input type="radio" name="source_type" value="<?php echo esc_attr( $mapc_provider->get_id() ); ?>" <?php checked( $track['source_type'], $mapc_provider->get_id() ); ?>>
								<span class="mapc-source-option__body">
									<strong><?php echo esc_html( $mapc_provider->get_label() ); ?></strong>
									<span class="mapc-source-option__desc"><?php echo esc_html( $mapc_provider->get_description() ); ?></span>
								</span>
							</label>
						<?php endforeach; ?>
					</div>

					<?php foreach ( $providers as $mapc_provider ) : ?>
						<div class="mapc-provider-panel" data-mapc-provider-panel="<?php echo esc_attr( $mapc_provider->get_id() ); ?>" <?php echo $track['source_type'] === $mapc_provider->get_id() ? '' : 'hidden'; ?>>
							<?php foreach ( $mapc_provider->get_admin_fields() as $mapc_field ) : ?>
								<?php
								$mapc_key   = $mapc_field['key'];
								$mapc_type  = isset( $mapc_field['type'] ) ? $mapc_field['type'] : 'text';
								$mapc_value = $mapc_get_value( $mapc_key );
								if ( '' === (string) $mapc_value && isset( $mapc_field['default'] ) ) {
									$mapc_value = $mapc_field['default'];
								}
								$mapc_id    = 'mapc-field-' . $mapc_provider->get_id() . '-' . $mapc_key;
								?>
								<div class="mapc-field">
									<?php if ( 'checkbox' !== $mapc_type ) : ?>
										<label class="mapc-field__label" for="<?php echo esc_attr( $mapc_id ); ?>"><?php echo esc_html( $mapc_field['label'] ); ?></label>
									<?php endif; ?>

									<?php if ( 'checkbox' === $mapc_type ) : ?>
										<label class="mapc-checkbox">
											<input type="checkbox" id="<?php echo esc_attr( $mapc_id ); ?>" name="<?php echo esc_attr( $mapc_key ); ?>" value="yes" <?php checked( $mapc_value, 'yes' ); ?>>
											<?php echo esc_html( $mapc_field['label'] ); ?>
										</label>
									<?php elseif ( 'hidden' === $mapc_type ) : ?>
										<input type="hidden" id="<?php echo esc_attr( $mapc_id ); ?>" name="<?php echo esc_attr( $mapc_key ); ?>" value="<?php echo esc_attr( $mapc_value ); ?>" data-mapc-media-id>
									<?php elseif ( 'file' === $mapc_type ) : ?>
										<div class="mapc-file-field">
											<input type="file" name="mapc_audio_file" accept=".mp3,.wav,.m4a,.aac,.ogg,.oga,audio/*">
											<?php if ( '' !== (string) $mapc_value ) : ?>
												<p class="mapc-field__help">
													<span class="mapc-badge mapc-badge--on"><?php esc_html_e( 'Protected', 'music-artist-player-carousel' ); ?></span>
													<code><?php echo esc_html( $mapc_value ); ?></code>
													<label class="mapc-checkbox mapc-checkbox--inline">
														<input type="checkbox" name="mapc_private_remove" value="yes">
														<?php esc_html_e( 'Remove stored file', 'music-artist-player-carousel' ); ?>
													</label>
												</p>
											<?php endif; ?>
										</div>
									<?php elseif ( 'media' === $mapc_type ) : ?>
										<?php $mapc_media_kind = isset( $mapc_field['media'] ) ? $mapc_field['media'] : 'audio'; ?>
										<div class="mapc-media-field" data-mapc-media-field="<?php echo esc_attr( $mapc_media_kind ); ?>">
											<input type="text" id="<?php echo esc_attr( $mapc_id ); ?>" class="regular-text" name="<?php echo esc_attr( $mapc_key ); ?>" value="<?php echo esc_attr( $mapc_value ); ?>" data-mapc-media-url readonly>
											<button type="button" class="button" data-mapc-media-pick="<?php echo esc_attr( $mapc_media_kind ); ?>"><?php esc_html_e( 'Select file', 'music-artist-player-carousel' ); ?></button>
											<button type="button" class="button-link" data-mapc-media-clear><?php esc_html_e( 'Remove', 'music-artist-player-carousel' ); ?></button>
										</div>
									<?php else : ?>
										<input type="url" id="<?php echo esc_attr( $mapc_id ); ?>" class="regular-text" name="<?php echo esc_attr( $mapc_key ); ?>" value="<?php echo esc_attr( $mapc_value ); ?>" placeholder="https://">
									<?php endif; ?>

									<?php if ( ! empty( $mapc_field['help'] ) ) : ?>
										<p class="mapc-field__help"><?php echo esc_html( $mapc_field['help'] ); ?></p>
									<?php endif; ?>
								</div>
							<?php endforeach; ?>
						</div>
					<?php endforeach; ?>
				</div>

				<div class="mapc-panel">
					<h2 class="mapc-panel__title"><?php esc_html_e( 'Preview / sample', 'music-artist-player-carousel' ); ?></h2>
					<p class="description"><?php esc_html_e( 'Optionally play only a segment of the track to encourage listeners to open the full song on the platform. Drag the handles to set the range; leave them at the ends to play the whole track.', 'music-artist-player-carousel' ); ?></p>

					<?php
					$mapc_clip_start = (int) $track['clip_start'];
					$mapc_clip_end   = (int) $track['clip_end'];
					$mapc_clip_max   = 600;
					$mapc_clip_src   = '';

					if ( 'local' === $track['source_type'] ) {
						if ( (int) $track['local_id'] > 0 ) {
							$mapc_clip_src = (string) wp_get_attachment_url( (int) $track['local_id'] );
						} elseif ( '' !== (string) $track['local_url'] ) {
							$mapc_clip_src = (string) $track['local_url'];
						}
					}

					$mapc_clip_max = max( $mapc_clip_max, $mapc_clip_start, $mapc_clip_end );
					$mapc_clip_end_pos = $mapc_clip_end > 0 ? $mapc_clip_end : $mapc_clip_max;

					$mapc_clip_url = '';
					if ( 'soundcloud' === $track['source_type'] ) {
						$mapc_clip_url = (string) $mapc_get_value( 'soundcloud_url' );
					} elseif ( 'audius' === $track['source_type'] ) {
						$mapc_clip_url = (string) $mapc_get_value( 'audius_url' );
					}

					$mapc_stream_url = ( $track['id'] > 0 && '' !== MAPC_Storage::file_for_track( $track['id'] ) )
						? MAPC_Storage::stream_url( $track['id'] )
						: '';
					?>
					<div class="mapc-clip"
						data-mapc-clip
						data-max="<?php echo esc_attr( $mapc_clip_max ); ?>"
						data-src="<?php echo esc_url( $mapc_clip_src ); ?>"
						data-stream="<?php echo esc_url( $mapc_stream_url ); ?>"
						data-source="<?php echo esc_attr( $track['source_type'] ); ?>"
						data-url="<?php echo esc_url( $mapc_clip_url ); ?>"
						data-label-full="<?php esc_attr_e( 'Full track', 'music-artist-player-carousel' ); ?>"
						data-label-preview="<?php esc_attr_e( 'Preview', 'music-artist-player-carousel' ); ?>">

						<div class="mapc-clip__head">
							<span class="mapc-clip__badge" data-mapc-clip-label><?php esc_html_e( 'Full track', 'music-artist-player-carousel' ); ?></span>
							<button type="button" class="button-link" data-mapc-clip-reset><?php esc_html_e( 'Reset to full track', 'music-artist-player-carousel' ); ?></button>
						</div>

						<div class="mapc-clip__slider">
							<span class="mapc-clip__rail" aria-hidden="true"></span>
							<span class="mapc-clip__fill" data-mapc-clip-fill aria-hidden="true"></span>
							<input type="range" min="0" max="<?php echo esc_attr( $mapc_clip_max ); ?>" step="1"
								value="<?php echo esc_attr( $mapc_clip_start ); ?>"
								data-mapc-clip-start aria-label="<?php esc_attr_e( 'Preview start', 'music-artist-player-carousel' ); ?>">
							<input type="range" min="0" max="<?php echo esc_attr( $mapc_clip_max ); ?>" step="1"
								value="<?php echo esc_attr( $mapc_clip_end_pos ); ?>"
								data-mapc-clip-end aria-label="<?php esc_attr_e( 'Preview end', 'music-artist-player-carousel' ); ?>">
						</div>

						<div class="mapc-clip__scale">
							<span>0:00</span>
							<span data-mapc-clip-max-label><?php echo esc_html( MAPC_Track::format_time( $mapc_clip_max ) ); ?></span>
						</div>

						<div class="mapc-clip__length">
							<label>
								<?php esc_html_e( 'Track length', 'music-artist-player-carousel' ); ?>
								<input type="text" class="small-text" value="<?php echo esc_attr( MAPC_Track::format_time( $mapc_clip_max ) ); ?>" data-mapc-clip-length>
							</label>
							<button type="button" class="button button-small" data-mapc-clip-detect>
								<?php esc_html_e( 'Detect length', 'music-artist-player-carousel' ); ?>
							</button>
							<span class="mapc-clip__length-hint" data-mapc-clip-length-hint>
								<?php esc_html_e( 'Detected automatically for local files, SoundCloud and Audius.', 'music-artist-player-carousel' ); ?>
							</span>
						</div>

						<input type="hidden" name="clip_start" value="<?php echo esc_attr( $mapc_clip_start ); ?>" data-mapc-clip-start-value>
						<input type="hidden" name="clip_end" value="<?php echo esc_attr( $mapc_clip_end ); ?>" data-mapc-clip-end-value>

						<div class="mapc-tester" data-mapc-clip-tester>
							<div class="mapc-tester__head">
								<span class="mapc-tester__title"><?php esc_html_e( 'Test player', 'music-artist-player-carousel' ); ?></span>
								<button type="button" class="button button-small" data-mapc-tester-load>
									<?php esc_html_e( 'Load preview', 'music-artist-player-carousel' ); ?>
								</button>
							</div>
							<div class="mapc-tester__stage" data-mapc-tester-stage>
								<p class="mapc-muted" data-mapc-tester-empty><?php esc_html_e( 'Add an audio source above, then load it here to pick your start and end points.', 'music-artist-player-carousel' ); ?></p>
							</div>
							<div class="mapc-tester__actions" data-mapc-tester-actions hidden>
								<span class="mapc-tester__pos" data-mapc-tester-pos>0:00</span>
								<button type="button" class="button button-small" data-mapc-tester-set-start><?php esc_html_e( 'Set start here', 'music-artist-player-carousel' ); ?></button>
								<button type="button" class="button button-small" data-mapc-tester-set-end><?php esc_html_e( 'Set end here', 'music-artist-player-carousel' ); ?></button>
								<button type="button" class="button button-small button-primary" data-mapc-tester-play-range><?php esc_html_e( 'Play preview range', 'music-artist-player-carousel' ); ?></button>
							</div>
						</div>
					</div>

					<p class="mapc-field__help"><?php esc_html_e( 'Works with local files and SoundCloud. Audius resolves through the Audius API so clips work there too, and falls back to its standard embed if the API is unavailable.', 'music-artist-player-carousel' ); ?></p>
				</div>

				<div class="mapc-panel">
					<h2 class="mapc-panel__title"><?php esc_html_e( 'Shop', 'music-artist-player-carousel' ); ?></h2>

					<?php if ( ! MAPC_Woo::is_active() ) : ?>
						<div class="mapc-inline-notice">
							<?php esc_html_e( 'WooCommerce is not active. Install and activate WooCommerce to sell this track. Your settings are kept.', 'music-artist-player-carousel' ); ?>
						</div>
					<?php endif; ?>

					<label class="mapc-checkbox">
						<input type="checkbox" name="sell" value="yes" <?php checked( $track['sell'], 'yes' ); ?>>
						<?php esc_html_e( 'Sell this track', 'music-artist-player-carousel' ); ?>
					</label>

					<div class="mapc-field">
						<label class="mapc-field__label" for="mapc-track-price"><?php esc_html_e( 'Price', 'music-artist-player-carousel' ); ?></label>
						<input type="text" id="mapc-track-price" name="price" class="small-text" value="<?php echo esc_attr( $track['price'] ); ?>" placeholder="9.99">
						<p class="mapc-field__help"><?php esc_html_e( 'Leave blank for a free download. The Buy button sends buyers straight into your WooCommerce cart — no product setup needed.', 'music-artist-player-carousel' ); ?></p>
					</div>

					<div class="mapc-field">
						<label class="mapc-field__label" for="mapc-track-sell-file"><?php esc_html_e( 'Downloadable file (what buyers get)', 'music-artist-player-carousel' ); ?></label>
						<?php $mapc_private = $mapc_get_value( 'private_file' ); ?>
						<div class="mapc-file-field">
							<input type="file" id="mapc-track-sell-file" name="mapc_audio_file" accept=".mp3,.wav,.m4a,.aac,.ogg,.oga,audio/*">
							<?php if ( '' !== (string) $mapc_private ) : ?>
								<p class="mapc-field__help">
									<span class="mapc-badge mapc-badge--on"><?php esc_html_e( 'Stored', 'music-artist-player-carousel' ); ?></span>
									<code><?php echo esc_html( $mapc_private ); ?></code>
									<label class="mapc-checkbox mapc-checkbox--inline">
										<input type="checkbox" name="mapc_private_remove" value="yes">
										<?php esc_html_e( 'Remove stored file', 'music-artist-player-carousel' ); ?>
									</label>
								</p>
							<?php endif; ?>
						</div>
						<p class="mapc-field__help"><?php esc_html_e( 'Upload the master audio to sell. It is stored in WooCommerce\'s protected directory and only buyers can download it — so you can play a SoundCloud/streaming source in the player while selling the full file here.', 'music-artist-player-carousel' ); ?></p>
					</div>

					<?php if ( $track['product_id'] > 0 && get_post_status( $track['product_id'] ) ) : ?>
						<p class="mapc-field__help">
							<?php esc_html_e( 'Linked product:', 'music-artist-player-carousel' ); ?>
							<a href="<?php echo esc_url( MAPC_Woo::product_edit_url( $track['product_id'] ) ); ?>">
								#<?php echo esc_html( $track['product_id'] ); ?> <?php echo esc_html( get_the_title( $track['product_id'] ) ); ?>
							</a>
						</p>
					<?php elseif ( MAPC_Woo::is_active() ) : ?>
						<p class="mapc-field__help"><?php esc_html_e( 'Saving will create a hidden WooCommerce product for this track, with the audio file stored in WooCommerce\'s protected directory.', 'music-artist-player-carousel' ); ?></p>
					<?php endif; ?>
				</div>

				<?php include MAPC_PATH . 'includes/admin/views/track-credits.php'; ?>

				<div class="mapc-panel">
					<h2 class="mapc-panel__title"><?php esc_html_e( 'Purchase / streaming links', 'music-artist-player-carousel' ); ?></h2>
					<p class="description"><?php esc_html_e( 'Optional. These appear as buttons under the player.', 'music-artist-player-carousel' ); ?></p>

					<div class="mapc-links-repeater" data-mapc-links>
						<?php foreach ( $mapc_links as $mapc_index => $mapc_link ) : ?>
							<div class="mapc-link-row">
								<input type="text" name="links[<?php echo esc_attr( $mapc_index ); ?>][label]" value="<?php echo esc_attr( $mapc_link['label'] ); ?>" placeholder="<?php esc_attr_e( 'Label (e.g. Buy on Bandcamp)', 'music-artist-player-carousel' ); ?>">
								<input type="url" name="links[<?php echo esc_attr( $mapc_index ); ?>][url]" value="<?php echo esc_attr( $mapc_link['url'] ); ?>" placeholder="https://">
								<button type="button" class="button-link mapc-link-row__remove" data-mapc-link-remove><?php esc_html_e( 'Remove', 'music-artist-player-carousel' ); ?></button>
							</div>
						<?php endforeach; ?>
					</div>
					<p><button type="button" class="button" data-mapc-link-add><?php esc_html_e( 'Add link', 'music-artist-player-carousel' ); ?></button></p>
				</div>
			</div>

			<div class="mapc-columns__side">
				<div class="mapc-panel">
					<h2 class="mapc-panel__title"><?php esc_html_e( 'Cover artwork', 'music-artist-player-carousel' ); ?></h2>

					<div class="mapc-cover-field" data-mapc-cover>
						<div class="mapc-cover-preview">
							<?php if ( $mapc_cover['thumb'] ) : ?>
								<img src="<?php echo esc_url( $mapc_cover['thumb'] ); ?>" alt="" data-mapc-cover-image>
							<?php else : ?>
								<span class="mapc-cover-placeholder" data-mapc-cover-placeholder aria-hidden="true">&#9835;</span>
							<?php endif; ?>
						</div>
						<input type="hidden" name="cover_id" value="<?php echo esc_attr( $track['cover_id'] ); ?>" data-mapc-cover-id>
						<button type="button" class="button" data-mapc-cover-pick><?php esc_html_e( 'Select cover artwork', 'music-artist-player-carousel' ); ?></button>
						<button type="button" class="button-link" data-mapc-cover-clear><?php esc_html_e( 'Remove', 'music-artist-player-carousel' ); ?></button>
					</div>
					<p class="mapc-field__help"><?php esc_html_e( 'Square art, at least 900×900 (e.g. 3000×3000 is fine). The plugin generates its own phone and desktop crops, so the right size is served automatically.', 'music-artist-player-carousel' ); ?></p>
				</div>
			</div>
		</div>

		<p class="mapc-actions">
			<button type="submit" class="button button-primary button-hero">
				<?php echo esc_html( $mapc_is_edit ? __( 'Save Track', 'music-artist-player-carousel' ) : __( 'Create Track', 'music-artist-player-carousel' ) ); ?>
			</button>
		</p>
	</form>
</div>

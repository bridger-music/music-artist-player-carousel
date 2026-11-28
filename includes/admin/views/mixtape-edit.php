<?php
/**
 * Admin view: add / edit mixtape.
 *
 * @package MusicArtistPlayerCarousel
 *
 * @var array $mixtape   Mixtape data.
 * @var array $providers Registered audio providers.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$mapc_is_edit = $mixtape['id'] > 0;
$mapc_cover   = $mapc_is_edit ? MAPC_Mixtape::get_cover( $mixtape['id'], 'medium' ) : array(
	'src'    => '',
	'srcset' => '',
	'sizes'  => '',
	'alt'    => '',
);

$mapc_get_value = static function ( $key ) use ( $mixtape ) {
	if ( $mixtape['id'] > 0 ) {
		return get_post_meta( $mixtape['id'], MAPC_Track::meta_key( $key ), true );
	}
	return '';
};

$mapc_cues = ! empty( $mixtape['cues'] ) ? $mixtape['cues'] : array(
	array(
		'time'   => '',
		'title'  => '',
		'artist' => '',
		'label'  => '',
		'url'    => '',
	),
);
?>
<div class="wrap mapc-wrap">
	<h1 class="wp-heading-inline">
		<?php echo esc_html( $mapc_is_edit ? __( 'Edit Mixtape', 'music-artist-player-carousel' ) : __( 'Add Mixtape', 'music-artist-player-carousel' ) ); ?>
	</h1>
	<a href="<?php echo esc_url( MAPC_Admin::url( 'mapc-mixtapes' ) ); ?>" class="page-title-action">
		<?php esc_html_e( 'Back to Mixtapes', 'music-artist-player-carousel' ); ?>
	</a>
	<hr class="wp-header-end">

	<form method="post" enctype="multipart/form-data" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="mapc-form">
		<input type="hidden" name="action" value="mapc_save_mixtape">
		<input type="hidden" name="mixtape_id" value="<?php echo esc_attr( $mixtape['id'] ); ?>">
		<?php wp_nonce_field( 'mapc_save_mixtape' ); ?>

		<div class="mapc-columns">
			<div class="mapc-columns__main">

				<div class="mapc-panel">
					<h2 class="mapc-panel__title"><?php esc_html_e( 'Mixtape details', 'music-artist-player-carousel' ); ?></h2>

					<div class="mapc-field">
						<label class="mapc-field__label" for="mapc-mixtape-title"><?php esc_html_e( 'Name', 'music-artist-player-carousel' ); ?> <span class="mapc-required">*</span></label>
						<input type="text" id="mapc-mixtape-title" name="title" class="regular-text" required value="<?php echo esc_attr( $mixtape['title'] ); ?>">
					</div>

					<div class="mapc-field">
						<label class="mapc-field__label" for="mapc-mixtape-description"><?php esc_html_e( 'Description', 'music-artist-player-carousel' ); ?></label>
						<textarea id="mapc-mixtape-description" name="description" rows="3" class="large-text"><?php echo esc_textarea( $mixtape['description'] ); ?></textarea>
					</div>
				</div>

				<div class="mapc-panel">
					<h2 class="mapc-panel__title"><?php esc_html_e( 'Audio source', 'music-artist-player-carousel' ); ?></h2>
					<p class="description"><?php esc_html_e( 'The continuous mix. Only the selected provider loads on the frontend.', 'music-artist-player-carousel' ); ?></p>

					<div class="mapc-source-picker">
						<?php foreach ( $providers as $mapc_provider ) : ?>
							<label class="mapc-source-option">
								<input type="radio" name="source_type" value="<?php echo esc_attr( $mapc_provider->get_id() ); ?>" data-mapc-cueing="<?php echo $mapc_provider->supports_cueing() ? '1' : '0'; ?>" data-mapc-provider-label="<?php echo esc_attr( $mapc_provider->get_label() ); ?>" <?php checked( $mixtape['source_type'], $mapc_provider->get_id() ); ?>>
								<span class="mapc-source-option__body">
									<strong><?php echo esc_html( $mapc_provider->get_label() ); ?></strong>
									<span class="mapc-source-option__desc"><?php echo esc_html( $mapc_provider->get_description() ); ?></span>
								</span>
							</label>
						<?php endforeach; ?>
					</div>

					<?php foreach ( $providers as $mapc_provider ) : ?>
						<div class="mapc-provider-panel" data-mapc-provider-panel="<?php echo esc_attr( $mapc_provider->get_id() ); ?>" <?php echo $mixtape['source_type'] === $mapc_provider->get_id() ? '' : 'hidden'; ?>>
							<?php foreach ( $mapc_provider->get_admin_fields() as $mapc_field ) : ?>
								<?php
								$mapc_key   = $mapc_field['key'];
								$mapc_type  = isset( $mapc_field['type'] ) ? $mapc_field['type'] : 'text';
								$mapc_value = $mapc_get_value( $mapc_key );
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
					<h2 class="mapc-panel__title"><?php esc_html_e( 'Cues', 'music-artist-player-carousel' ); ?></h2>
					<p class="description"><?php esc_html_e( 'Add a row for each track in the mix: the time it starts, its name/artist, and an optional buy link. The current cue shows while the mix plays.', 'music-artist-player-carousel' ); ?></p>
					<p class="mapc-field__help">
						<?php esc_html_e( 'Times can be written as 2:30, 2.30, 2,30 or as plain seconds (150). Over an hour use 1:02:30.', 'music-artist-player-carousel' ); ?>
					</p>

					<p class="mapc-notice mapc-notice--warning" data-mapc-cueing-unavailable hidden></p>

					<div class="mapc-cues" data-mapc-cues>
						<?php foreach ( $mapc_cues as $mapc_index => $mapc_cue ) : ?>
							<?php
							// Stored cues carry a parsed integer; show it back as m:ss
							// rather than a raw second count.
							$mapc_cue_time = '' === (string) $mapc_cue['time']
								? ''
								: MAPC_Track::format_time( $mapc_cue['time'] );
							?>
							<div class="mapc-cue-row">
								<input type="text" class="mapc-cue-row__time" name="cues[<?php echo esc_attr( $mapc_index ); ?>][time]" value="<?php echo esc_attr( $mapc_cue_time ); ?>" placeholder="2:30">
								<input type="text" name="cues[<?php echo esc_attr( $mapc_index ); ?>][title]" value="<?php echo esc_attr( $mapc_cue['title'] ); ?>" placeholder="<?php esc_attr_e( 'Track title', 'music-artist-player-carousel' ); ?>">
								<input type="text" name="cues[<?php echo esc_attr( $mapc_index ); ?>][artist]" value="<?php echo esc_attr( $mapc_cue['artist'] ); ?>" placeholder="<?php esc_attr_e( 'Artist', 'music-artist-player-carousel' ); ?>">
								<input type="text" class="mapc-cue-row__label" name="cues[<?php echo esc_attr( $mapc_index ); ?>][label]" value="<?php echo esc_attr( $mapc_cue['label'] ); ?>" placeholder="<?php esc_attr_e( 'Buy label', 'music-artist-player-carousel' ); ?>">
								<input type="url" name="cues[<?php echo esc_attr( $mapc_index ); ?>][url]" value="<?php echo esc_attr( $mapc_cue['url'] ); ?>" placeholder="https://">
								<button type="button" class="button-link mapc-cue-row__remove" data-mapc-cue-remove><?php esc_html_e( 'Remove', 'music-artist-player-carousel' ); ?></button>
							</div>
						<?php endforeach; ?>
					</div>
					<p><button type="button" class="button" data-mapc-cue-add><?php esc_html_e( 'Add cue', 'music-artist-player-carousel' ); ?></button></p>
				</div>
			</div>

			<div class="mapc-columns__side">
				<div class="mapc-panel">
					<h2 class="mapc-panel__title"><?php esc_html_e( 'Cover artwork', 'music-artist-player-carousel' ); ?></h2>

					<div class="mapc-cover-field" data-mapc-cover>
						<div class="mapc-cover-preview">
							<?php if ( $mapc_cover['src'] ) : ?>
								<img src="<?php echo esc_url( $mapc_cover['src'] ); ?>" alt="" data-mapc-cover-image>
							<?php else : ?>
								<span class="mapc-cover-placeholder" data-mapc-cover-placeholder aria-hidden="true">&#9835;</span>
							<?php endif; ?>
						</div>
						<input type="hidden" name="cover_id" value="<?php echo esc_attr( $mixtape['cover_id'] ); ?>" data-mapc-cover-id>
						<button type="button" class="button" data-mapc-cover-pick><?php esc_html_e( 'Select cover artwork', 'music-artist-player-carousel' ); ?></button>
						<button type="button" class="button-link" data-mapc-cover-clear><?php esc_html_e( 'Remove', 'music-artist-player-carousel' ); ?></button>
					</div>
				</div>
			</div>
		</div>

		<p class="mapc-actions">
			<button type="submit" class="button button-primary button-hero">
				<?php echo esc_html( $mapc_is_edit ? __( 'Save Mixtape', 'music-artist-player-carousel' ) : __( 'Create Mixtape', 'music-artist-player-carousel' ) ); ?>
			</button>
		</p>
	</form>
</div>

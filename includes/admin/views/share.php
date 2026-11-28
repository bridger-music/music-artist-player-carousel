<?php
/**
 * Admin view: Share options.
 *
 * @package MusicArtistPlayerCarousel
 *
 * @var array $settings Share settings.
 * @var array $networks Network id => label.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="wrap mapc-wrap">
	<h1 class="wp-heading-inline"><?php esc_html_e( 'Share', 'music-artist-player-carousel' ); ?></h1>
	<hr class="wp-header-end">

	<p class="description">
		<?php esc_html_e( 'Adds a small Share button to the player. Clicking it opens a mini popup of the networks you enable below — the visitor is never sent to a separate share page.', 'music-artist-player-carousel' ); ?>
	</p>

	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<input type="hidden" name="action" value="mapc_share_settings">
		<?php wp_nonce_field( 'mapc_share_settings' ); ?>

		<div class="mapc-panel">
			<h2 class="mapc-panel__title"><?php esc_html_e( 'Share settings', 'music-artist-player-carousel' ); ?></h2>

			<label class="mapc-checkbox">
				<input type="checkbox" name="enabled" value="yes" <?php checked( $settings['enabled'], 'yes' ); ?>>
				<?php esc_html_e( 'Show the Share button on the player', 'music-artist-player-carousel' ); ?>
			</label>

			<label class="mapc-checkbox">
				<input type="checkbox" name="collections" value="yes" <?php checked( $settings['collections'], 'yes' ); ?>>
				<?php esc_html_e( 'Show a Share button on the collections / albums page (shares that page)', 'music-artist-player-carousel' ); ?>
			</label>

			<div class="mapc-field">
				<label class="mapc-field__label" for="mapc-share-label"><?php esc_html_e( 'Button label', 'music-artist-player-carousel' ); ?></label>
				<input type="text" id="mapc-share-label" name="label" class="regular-text" value="<?php echo esc_attr( $settings['label'] ); ?>">
			</div>

			<div class="mapc-field">
				<label class="mapc-field__label" for="mapc-share-url-source"><?php esc_html_e( 'What gets shared', 'music-artist-player-carousel' ); ?></label>
				<select id="mapc-share-url-source" name="url_source">
					<option value="current" <?php selected( $settings['url_source'], 'current' ); ?>><?php esc_html_e( 'The current page URL', 'music-artist-player-carousel' ); ?></option>
					<option value="custom" <?php selected( $settings['url_source'], 'custom' ); ?>><?php esc_html_e( 'A custom URL', 'music-artist-player-carousel' ); ?></option>
				</select>
			</div>

			<div class="mapc-field">
				<label class="mapc-field__label" for="mapc-share-custom-url"><?php esc_html_e( 'Custom URL', 'music-artist-player-carousel' ); ?></label>
				<input type="url" id="mapc-share-custom-url" name="custom_url" class="regular-text" value="<?php echo esc_attr( $settings['custom_url'] ); ?>" placeholder="https://">
				<p class="mapc-field__help"><?php esc_html_e( 'Only used when "A custom URL" is selected above.', 'music-artist-player-carousel' ); ?></p>
			</div>
		</div>

		<div class="mapc-panel">
			<h2 class="mapc-panel__title"><?php esc_html_e( 'Networks', 'music-artist-player-carousel' ); ?></h2>
			<p class="description"><?php esc_html_e( 'Tick the options that should appear in the Share popup.', 'music-artist-player-carousel' ); ?></p>

			<?php foreach ( $networks as $mapc_id => $mapc_label ) : ?>
				<label class="mapc-checkbox">
					<input type="checkbox" name="<?php echo esc_attr( $mapc_id ); ?>" value="yes" <?php checked( $settings[ $mapc_id ], 'yes' ); ?>>
					<?php echo esc_html( $mapc_label ); ?>
				</label>
			<?php endforeach; ?>
		</div>

		<p class="mapc-actions">
			<button type="submit" class="button button-primary button-hero"><?php esc_html_e( 'Save settings', 'music-artist-player-carousel' ); ?></button>
		</p>
	</form>
</div>

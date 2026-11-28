<?php
/**
 * Admin view: button designer.
 *
 * @package MusicArtistPlayerCarousel
 *
 * @var array $settings Button settings.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="wrap mapc-wrap">
	<h1 class="wp-heading-inline"><?php esc_html_e( 'Buttons', 'music-artist-player-carousel' ); ?></h1>
	<hr class="wp-header-end">

	<p class="description">
		<?php esc_html_e( 'Design the player buttons — Share, the playlist Buy pills and the link buttons. The main Buy button keeps its own colours (Shop → Buy button).', 'music-artist-player-carousel' ); ?>
	</p>

	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<input type="hidden" name="action" value="mapc_button_settings">
		<?php wp_nonce_field( 'mapc_button_settings' ); ?>

		<div class="mapc-panel">
			<h2 class="mapc-panel__title"><?php esc_html_e( 'Button designer', 'music-artist-player-carousel' ); ?></h2>

			<div class="mapc-field">
				<label class="mapc-field__label" for="mapc-btn-style"><?php esc_html_e( 'Button type', 'music-artist-player-carousel' ); ?></label>
				<select id="mapc-btn-style" name="style">
					<option value="solid" <?php selected( $settings['style'], 'solid' ); ?>><?php esc_html_e( 'Solid', 'music-artist-player-carousel' ); ?></option>
					<option value="outline" <?php selected( $settings['style'], 'outline' ); ?>><?php esc_html_e( 'Outline', 'music-artist-player-carousel' ); ?></option>
					<option value="plain" <?php selected( $settings['style'], 'plain' ); ?>><?php esc_html_e( 'Plain (no border/background)', 'music-artist-player-carousel' ); ?></option>
				</select>
			</div>

			<div class="mapc-field">
				<label class="mapc-field__label" for="mapc-btn-radius"><?php esc_html_e( 'Corner shape', 'music-artist-player-carousel' ); ?></label>
				<select id="mapc-btn-radius" name="radius">
					<option value="pill" <?php selected( $settings['radius'], 'pill' ); ?>><?php esc_html_e( 'Pill (rounded ends)', 'music-artist-player-carousel' ); ?></option>
					<option value="rounded" <?php selected( $settings['radius'], 'rounded' ); ?>><?php esc_html_e( 'Rounded', 'music-artist-player-carousel' ); ?></option>
					<option value="square" <?php selected( $settings['radius'], 'square' ); ?>><?php esc_html_e( 'Square', 'music-artist-player-carousel' ); ?></option>
				</select>
			</div>

			<div class="mapc-field">
				<label class="mapc-field__label" for="mapc-btn-text-color"><?php esc_html_e( 'Font / text colour', 'music-artist-player-carousel' ); ?></label>
				<span class="mapc-color-field">
					<input type="color" value="<?php echo esc_attr( $settings['text_color'] ? $settings['text_color'] : '#f5f5f7' ); ?>" data-mapc-color>
					<input type="text" id="mapc-btn-text-color" name="text_color" class="regular-text" value="<?php echo esc_attr( $settings['text_color'] ); ?>" placeholder="<?php esc_attr_e( 'Inherit', 'music-artist-player-carousel' ); ?>" data-mapc-color-text>
				</span>
			</div>

			<div class="mapc-field">
				<label class="mapc-field__label" for="mapc-btn-bg-color"><?php esc_html_e( 'Background colour', 'music-artist-player-carousel' ); ?></label>
				<span class="mapc-color-field">
					<input type="color" value="<?php echo esc_attr( $settings['bg_color'] ? $settings['bg_color'] : '#e2378b' ); ?>" data-mapc-color>
					<input type="text" id="mapc-btn-bg-color" name="bg_color" class="regular-text" value="<?php echo esc_attr( $settings['bg_color'] ); ?>" placeholder="<?php esc_attr_e( 'Transparent', 'music-artist-player-carousel' ); ?>" data-mapc-color-text>
				</span>
			</div>

			<div class="mapc-field">
				<label class="mapc-field__label" for="mapc-btn-border-color"><?php esc_html_e( 'Link / border colour', 'music-artist-player-carousel' ); ?></label>
				<span class="mapc-color-field">
					<input type="color" value="<?php echo esc_attr( $settings['border_color'] ? $settings['border_color'] : '#e2378b' ); ?>" data-mapc-color>
					<input type="text" id="mapc-btn-border-color" name="border_color" class="regular-text" value="<?php echo esc_attr( $settings['border_color'] ); ?>" placeholder="<?php esc_attr_e( 'Accent', 'music-artist-player-carousel' ); ?>" data-mapc-color-text>
				</span>
				<p class="mapc-field__help"><?php esc_html_e( 'Used for the button border and for text links. Leave blank to use the accent colour.', 'music-artist-player-carousel' ); ?></p>
			</div>
		</div>

		<p class="mapc-actions">
			<button type="submit" class="button button-primary button-hero"><?php esc_html_e( 'Save settings', 'music-artist-player-carousel' ); ?></button>
		</p>
	</form>
</div>

<?php
/**
 * Admin view: Player settings.
 *
 * @package MusicArtistPlayerCarousel
 *
 * @var array $settings Current settings.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$mapc_visualiser_url = MAPC_Admin::url( 'mapc-visualiser' );

$mapc_shop     = MAPC_Woo::settings();
$mapc_woo_on   = MAPC_Woo::is_active();
$mapc_share    = MAPC_Share::settings();
$mapc_networks = MAPC_Share::networks();
$mapc_buttons  = MAPC_Buttons::settings();
$mapc_fonts    = MAPC_Buttons::fonts();
?>
<div class="wrap mapc-wrap">
	<h1 class="wp-heading-inline"><?php esc_html_e( 'Player Settings', 'music-artist-player-carousel' ); ?></h1>
	<a href="<?php echo esc_url( $mapc_visualiser_url ); ?>" class="page-title-action">
		<?php esc_html_e( 'Open Visualiser', 'music-artist-player-carousel' ); ?>
	</a>
	<hr class="wp-header-end">

	<p class="description">
		<?php esc_html_e( 'These options control how the carousel and player look and behave on the frontend. The Visualiser previews them live. Click a card to open it.', 'music-artist-player-carousel' ); ?>
	</p>

	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="mapc-form">
		<input type="hidden" name="action" value="mapc_save_settings">
		<?php wp_nonce_field( 'mapc_save_settings' ); ?>

		<div class="mapc-settings-stack">

			<details class="mapc-panel mapc-acc">
				<summary class="mapc-acc__head"><?php esc_html_e( 'Player style', 'music-artist-player-carousel' ); ?></summary>
				<div class="mapc-acc__body">
					<div class="mapc-field">
						<span class="mapc-field__label"><?php esc_html_e( 'What the shortcode shows', 'music-artist-player-carousel' ); ?></span>
						<label class="mapc-radio">
							<input type="radio" name="player_mode" value="full" <?php checked( $settings['player_mode'], 'full' ); ?>>
							<?php esc_html_e( 'Full player (cover, title, artist, play bar, links)', 'music-artist-player-carousel' ); ?>
						</label>
						<label class="mapc-radio">
							<input type="radio" name="player_mode" value="cover" <?php checked( $settings['player_mode'], 'cover' ); ?>>
							<?php esc_html_e( 'Cover art only (just the cover and the play button)', 'music-artist-player-carousel' ); ?>
						</label>
					</div>
				</div>
			</details>

			<details class="mapc-panel mapc-acc">
				<summary class="mapc-acc__head"><?php esc_html_e( 'Play button', 'music-artist-player-carousel' ); ?></summary>
				<div class="mapc-acc__body">
					<div class="mapc-field">
						<label class="mapc-field__label" for="mapc-settings-accent"><?php esc_html_e( 'Accent colour', 'music-artist-player-carousel' ); ?></label>
						<span class="mapc-color-field">
							<input type="color" value="<?php echo esc_attr( $settings['accent'] ); ?>" data-mapc-color>
							<input type="text" id="mapc-settings-accent" name="accent" class="regular-text" value="<?php echo esc_attr( $settings['accent'] ); ?>" data-mapc-color-text>
						</span>
						<p class="mapc-field__help"><?php esc_html_e( 'Used for the play button, progress bar and waveform.', 'music-artist-player-carousel' ); ?></p>
					</div>

					<div class="mapc-field">
						<span class="mapc-field__label"><?php esc_html_e( 'Play button position', 'music-artist-player-carousel' ); ?></span>
						<label class="mapc-radio">
							<input type="radio" name="play_position" value="cover" <?php checked( $settings['play_position'], 'cover' ); ?>>
							<?php esc_html_e( 'On the cover (centre)', 'music-artist-player-carousel' ); ?>
						</label>
						<label class="mapc-radio">
							<input type="radio" name="play_position" value="bar" <?php checked( $settings['play_position'], 'bar' ); ?>>
							<?php esc_html_e( 'In the play bar', 'music-artist-player-carousel' ); ?>
						</label>
					</div>

					<div class="mapc-field">
						<span class="mapc-field__label"><?php esc_html_e( 'Play button shape', 'music-artist-player-carousel' ); ?></span>
						<label class="mapc-radio">
							<input type="radio" name="play_shape" value="circle" <?php checked( $settings['play_shape'], 'circle' ); ?>>
							<?php esc_html_e( 'Circle', 'music-artist-player-carousel' ); ?>
						</label>
						<label class="mapc-radio">
							<input type="radio" name="play_shape" value="plain" <?php checked( $settings['play_shape'], 'plain' ); ?>>
							<?php esc_html_e( 'No circle (bare icon)', 'music-artist-player-carousel' ); ?>
						</label>
					</div>

					<div class="mapc-field">
						<label class="mapc-field__label" for="mapc-settings-play-size"><?php esc_html_e( 'Play button size', 'music-artist-player-carousel' ); ?></label>
						<select id="mapc-settings-play-size" name="play_size">
							<option value="small" <?php selected( $settings['play_size'], 'small' ); ?>><?php esc_html_e( 'Small', 'music-artist-player-carousel' ); ?></option>
							<option value="medium" <?php selected( $settings['play_size'], 'medium' ); ?>><?php esc_html_e( 'Medium', 'music-artist-player-carousel' ); ?></option>
							<option value="large" <?php selected( $settings['play_size'], 'large' ); ?>><?php esc_html_e( 'Large', 'music-artist-player-carousel' ); ?></option>
						</select>
					</div>
				</div>
			</details>

			<details class="mapc-panel mapc-acc">
				<summary class="mapc-acc__head"><?php esc_html_e( 'Cover art', 'music-artist-player-carousel' ); ?></summary>
				<div class="mapc-acc__body">
					<div class="mapc-field">
						<span class="mapc-field__label"><?php esc_html_e( 'Cover shape', 'music-artist-player-carousel' ); ?></span>
						<label class="mapc-radio">
							<input type="radio" name="cover_shape" value="square" <?php checked( $settings['cover_shape'], 'square' ); ?>>
							<?php esc_html_e( 'Square (1:1)', 'music-artist-player-carousel' ); ?>
						</label>
						<label class="mapc-radio">
							<input type="radio" name="cover_shape" value="rectangle" <?php checked( $settings['cover_shape'], 'rectangle' ); ?>>
							<?php esc_html_e( 'Rectangle (16:9)', 'music-artist-player-carousel' ); ?>
						</label>
						<p class="mapc-field__help"><?php esc_html_e( 'Rectangle crops the cover art to a landscape shape. Preview it in the Visualiser.', 'music-artist-player-carousel' ); ?></p>
					</div>
				</div>
			</details>

			<details class="mapc-panel mapc-acc">
				<summary class="mapc-acc__head"><?php esc_html_e( 'Play bar & progress', 'music-artist-player-carousel' ); ?></summary>
				<div class="mapc-acc__body">
					<div class="mapc-field">
						<label class="mapc-field__label" for="mapc-settings-playbar"><?php esc_html_e( 'Play bar position', 'music-artist-player-carousel' ); ?></label>
						<select id="mapc-settings-playbar" name="playbar_position">
							<option value="under_carousel" <?php selected( $settings['playbar_position'], 'under_carousel' ); ?>><?php esc_html_e( 'Under the carousel', 'music-artist-player-carousel' ); ?></option>
							<option value="page_bottom" <?php selected( $settings['playbar_position'], 'page_bottom' ); ?>><?php esc_html_e( 'Full width at the bottom of the page', 'music-artist-player-carousel' ); ?></option>
							<option value="both" <?php selected( $settings['playbar_position'], 'both' ); ?>><?php esc_html_e( 'Both (source player under the carousel + sticky controls at the bottom)', 'music-artist-player-carousel' ); ?></option>
						</select>
						<p class="mapc-field__help"><?php esc_html_e( 'The bottom bar is fixed to the viewport so it stays visible while scrolling.', 'music-artist-player-carousel' ); ?></p>
					</div>

					<div class="mapc-field">
						<label class="mapc-checkbox">
							<input type="checkbox" name="show_skip" value="yes" <?php checked( $settings['show_skip'], 'yes' ); ?>>
							<?php esc_html_e( 'Show jump back / forward buttons', 'music-artist-player-carousel' ); ?>
						</label>
					</div>

					<div class="mapc-field">
						<label class="mapc-checkbox">
							<input type="checkbox" name="playlist_thumbs" value="yes" <?php checked( $settings['playlist_thumbs'], 'yes' ); ?>>
							<?php esc_html_e( 'Show cover thumbnails in the playlist', 'music-artist-player-carousel' ); ?>
						</label>
					</div>

					<div class="mapc-field">
						<label class="mapc-field__label" for="mapc-settings-skip"><?php esc_html_e( 'Jump amount (seconds)', 'music-artist-player-carousel' ); ?></label>
						<input type="number" id="mapc-settings-skip" name="skip_seconds" min="1" max="120" step="1" class="small-text" value="<?php echo esc_attr( $settings['skip_seconds'] ); ?>">
					</div>

					<div class="mapc-field">
						<label class="mapc-checkbox">
							<input type="checkbox" name="youtube_hide_video" value="yes" <?php checked( $settings['youtube_hide_video'], 'yes' ); ?>>
							<?php esc_html_e( 'Hide the YouTube video by default (audio only)', 'music-artist-player-carousel' ); ?>
						</label>
						<p class="mapc-field__help"><?php esc_html_e( 'Sets the starting value of the “Show the video” tick box on new YouTube tracks. Each track can override it — off means the cover art and waveform show instead of the video.', 'music-artist-player-carousel' ); ?></p>
					</div>
				</div>
			</details>

			<details class="mapc-panel mapc-acc">
				<summary class="mapc-acc__head"><?php esc_html_e( 'Fade', 'music-artist-player-carousel' ); ?></summary>
				<div class="mapc-acc__body">
					<div class="mapc-field">
						<label class="mapc-field__label" for="mapc-settings-fade-in"><?php esc_html_e( 'Fade in (seconds)', 'music-artist-player-carousel' ); ?></label>
						<input type="number" id="mapc-settings-fade-in" name="fade_in" min="0" max="60" step="0.5" class="small-text" value="<?php echo esc_attr( $settings['fade_in'] ); ?>">
					</div>

					<div class="mapc-field">
						<label class="mapc-field__label" for="mapc-settings-fade-out"><?php esc_html_e( 'Fade out (seconds)', 'music-artist-player-carousel' ); ?></label>
						<input type="number" id="mapc-settings-fade-out" name="fade_out" min="0" max="60" step="0.5" class="small-text" value="<?php echo esc_attr( $settings['fade_out'] ); ?>">
					</div>

					<p class="mapc-field__help"><?php esc_html_e( 'Applies to every source — local files, SoundCloud and Audius. Fade out finishes at the preview end point, or at the end of the track.', 'music-artist-player-carousel' ); ?></p>
				</div>
			</details>

			<details class="mapc-panel mapc-acc">
				<summary class="mapc-acc__head"><?php esc_html_e( 'Buy button', 'music-artist-player-carousel' ); ?></summary>
				<div class="mapc-acc__body">
					<label class="mapc-checkbox">
						<input type="checkbox" name="buy_inherit" value="yes" <?php checked( $settings['buy_inherit'], 'yes' ); ?>>
						<?php esc_html_e( 'Use theme colours (inherit)', 'music-artist-player-carousel' ); ?>
					</label>

					<div class="mapc-field">
						<label class="mapc-field__label" for="mapc-settings-buy-color"><?php esc_html_e( 'Button text colour', 'music-artist-player-carousel' ); ?></label>
						<span class="mapc-color-field">
							<input type="color" value="<?php echo esc_attr( $settings['buy_color'] ? $settings['buy_color'] : '#ffffff' ); ?>" data-mapc-color>
							<input type="text" id="mapc-settings-buy-color" name="buy_color" class="regular-text" value="<?php echo esc_attr( $settings['buy_color'] ); ?>" placeholder="<?php esc_attr_e( 'Accent', 'music-artist-player-carousel' ); ?>" data-mapc-color-text>
						</span>
					</div>

					<div class="mapc-field">
						<label class="mapc-field__label" for="mapc-settings-buy-bg"><?php esc_html_e( 'Button background', 'music-artist-player-carousel' ); ?></label>
						<span class="mapc-color-field">
							<input type="color" value="<?php echo esc_attr( $settings['buy_bg'] ? $settings['buy_bg'] : '#e2378b' ); ?>" data-mapc-color>
							<input type="text" id="mapc-settings-buy-bg" name="buy_bg" class="regular-text" value="<?php echo esc_attr( $settings['buy_bg'] ); ?>" placeholder="<?php esc_attr_e( 'Accent', 'music-artist-player-carousel' ); ?>" data-mapc-color-text>
						</span>
					</div>

					<label class="mapc-checkbox">
						<input type="checkbox" name="buy_link_cover" value="yes" <?php checked( $settings['buy_link_cover'], 'yes' ); ?>>
						<?php esc_html_e( 'Make the cover art link to the buy page', 'music-artist-player-carousel' ); ?>
					</label>

					<p class="mapc-field__help"><?php esc_html_e( 'Leave the colours blank to use the accent colour. "Use theme colours" makes the Buy button inherit your theme\'s text colour on a transparent background.', 'music-artist-player-carousel' ); ?></p>
				</div>
			</details>

			<details class="mapc-panel mapc-acc">
				<summary class="mapc-acc__head"><?php esc_html_e( 'Typography', 'music-artist-player-carousel' ); ?></summary>
				<div class="mapc-acc__body">
					<div class="mapc-field">
						<label class="mapc-field__label" for="mapc-settings-font-family"><?php esc_html_e( 'Font family', 'music-artist-player-carousel' ); ?></label>
						<input type="text" id="mapc-settings-font-family" name="font_family" class="regular-text" value="<?php echo esc_attr( $settings['font_family'] ); ?>" placeholder="<?php esc_attr_e( 'Inherit from theme', 'music-artist-player-carousel' ); ?>">
						<p class="mapc-field__help"><?php esc_html_e( 'A CSS font stack, e.g. Georgia, serif. Leave blank to use your theme\'s font.', 'music-artist-player-carousel' ); ?></p>
					</div>

					<div class="mapc-field">
						<label class="mapc-field__label" for="mapc-settings-font-color"><?php esc_html_e( 'Font colour', 'music-artist-player-carousel' ); ?></label>
						<span class="mapc-color-field">
							<input type="color" value="<?php echo esc_attr( $settings['font_color'] ? $settings['font_color'] : '#f5f5f7' ); ?>" data-mapc-color>
							<input type="text" id="mapc-settings-font-color" name="font_color" class="regular-text" value="<?php echo esc_attr( $settings['font_color'] ); ?>" placeholder="<?php esc_attr_e( 'Inherit / default', 'music-artist-player-carousel' ); ?>" data-mapc-color-text>
						</span>
					</div>

					<div class="mapc-field">
						<label class="mapc-field__label" for="mapc-settings-title-size"><?php esc_html_e( 'Track name size (px)', 'music-artist-player-carousel' ); ?></label>
						<input type="number" id="mapc-settings-title-size" name="title_size" min="0" max="120" step="1" class="small-text" value="<?php echo esc_attr( $settings['title_size'] ); ?>" placeholder="24">
					</div>

					<div class="mapc-field">
						<label class="mapc-field__label" for="mapc-settings-artist-size"><?php esc_html_e( 'Artist size (px)', 'music-artist-player-carousel' ); ?></label>
						<input type="number" id="mapc-settings-artist-size" name="artist_size" min="0" max="120" step="1" class="small-text" value="<?php echo esc_attr( $settings['artist_size'] ); ?>" placeholder="16">
					</div>

					<p class="mapc-field__help"><?php esc_html_e( 'Leave sizes at 0 to keep the defaults.', 'music-artist-player-carousel' ); ?></p>
				</div>
			</details>

			<details class="mapc-panel mapc-acc">
				<summary class="mapc-acc__head"><?php esc_html_e( 'Playlist title', 'music-artist-player-carousel' ); ?></summary>
				<div class="mapc-acc__body">
					<p class="description"><?php esc_html_e( 'The heading shown above the carousel. It sits left-aligned in the full player, and centred above the artwork in cover-only mode.', 'music-artist-player-carousel' ); ?></p>
					<p class="description"><?php esc_html_e( 'Leave these blank and the heading uses your theme\'s own h1/h2/h3 styles. Fill any in to override just that one thing.', 'music-artist-player-carousel' ); ?></p>

					<div class="mapc-field">
						<label class="mapc-field__label" for="mapc-settings-heading-family"><?php esc_html_e( 'Font family', 'music-artist-player-carousel' ); ?></label>
						<input type="text" id="mapc-settings-heading-family" name="heading_family" class="regular-text" value="<?php echo esc_attr( $settings['heading_family'] ); ?>" placeholder="<?php esc_attr_e( 'Inherit', 'music-artist-player-carousel' ); ?>">
					</div>

					<div class="mapc-field">
						<label class="mapc-field__label" for="mapc-settings-heading-size"><?php esc_html_e( 'Font size (px)', 'music-artist-player-carousel' ); ?></label>
						<input type="number" id="mapc-settings-heading-size" name="heading_size" min="0" max="120" step="1" class="small-text" value="<?php echo esc_attr( $settings['heading_size'] ); ?>" placeholder="22">
					</div>

					<div class="mapc-field">
						<label class="mapc-field__label" for="mapc-settings-heading-color"><?php esc_html_e( 'Colour', 'music-artist-player-carousel' ); ?></label>
						<span class="mapc-color-field">
							<input type="color" value="<?php echo esc_attr( $settings['heading_color'] ? $settings['heading_color'] : '#f5f5f7' ); ?>" data-mapc-color>
							<input type="text" id="mapc-settings-heading-color" name="heading_color" class="regular-text" value="<?php echo esc_attr( $settings['heading_color'] ); ?>" placeholder="<?php esc_attr_e( 'Inherit / default', 'music-artist-player-carousel' ); ?>" data-mapc-color-text>
						</span>
					</div>

					<p class="mapc-field__help"><?php esc_html_e( 'Leave blank to inherit. Size 0 keeps the default (1.4rem).', 'music-artist-player-carousel' ); ?></p>
				</div>
			</details>

			<details class="mapc-panel mapc-acc">
				<summary class="mapc-acc__head"><?php esc_html_e( 'Playlist typography', 'music-artist-player-carousel' ); ?></summary>
				<div class="mapc-acc__body">
					<h3 class="mapc-subheading"><?php esc_html_e( 'Track name', 'music-artist-player-carousel' ); ?></h3>

					<div class="mapc-field">
						<label class="mapc-field__label" for="mapc-settings-pl-title-family"><?php esc_html_e( 'Font family', 'music-artist-player-carousel' ); ?></label>
						<input type="text" id="mapc-settings-pl-title-family" name="pl_title_family" class="regular-text" value="<?php echo esc_attr( $settings['pl_title_family'] ); ?>" placeholder="<?php esc_attr_e( 'Inherit', 'music-artist-player-carousel' ); ?>">
					</div>

					<div class="mapc-field">
						<label class="mapc-field__label" for="mapc-settings-pl-title-size"><?php esc_html_e( 'Size (px)', 'music-artist-player-carousel' ); ?></label>
						<input type="number" id="mapc-settings-pl-title-size" name="pl_title_size" min="0" max="120" step="1" class="small-text" value="<?php echo esc_attr( $settings['pl_title_size'] ); ?>" placeholder="14">
					</div>

					<div class="mapc-field">
						<label class="mapc-field__label" for="mapc-settings-pl-title-color"><?php esc_html_e( 'Colour', 'music-artist-player-carousel' ); ?></label>
						<span class="mapc-color-field">
							<input type="color" value="<?php echo esc_attr( $settings['pl_title_color'] ? $settings['pl_title_color'] : '#f5f5f7' ); ?>" data-mapc-color>
							<input type="text" id="mapc-settings-pl-title-color" name="pl_title_color" class="regular-text" value="<?php echo esc_attr( $settings['pl_title_color'] ); ?>" placeholder="<?php esc_attr_e( 'Inherit / default', 'music-artist-player-carousel' ); ?>" data-mapc-color-text>
						</span>
					</div>

					<h3 class="mapc-subheading"><?php esc_html_e( 'Artist name', 'music-artist-player-carousel' ); ?></h3>

					<div class="mapc-field">
						<label class="mapc-field__label" for="mapc-settings-pl-artist-family"><?php esc_html_e( 'Font family', 'music-artist-player-carousel' ); ?></label>
						<input type="text" id="mapc-settings-pl-artist-family" name="pl_artist_family" class="regular-text" value="<?php echo esc_attr( $settings['pl_artist_family'] ); ?>" placeholder="<?php esc_attr_e( 'Inherit', 'music-artist-player-carousel' ); ?>">
					</div>

					<div class="mapc-field">
						<label class="mapc-field__label" for="mapc-settings-pl-artist-size"><?php esc_html_e( 'Size (px)', 'music-artist-player-carousel' ); ?></label>
						<input type="number" id="mapc-settings-pl-artist-size" name="pl_artist_size" min="0" max="120" step="1" class="small-text" value="<?php echo esc_attr( $settings['pl_artist_size'] ); ?>" placeholder="12">
					</div>

					<div class="mapc-field">
						<label class="mapc-field__label" for="mapc-settings-pl-artist-color"><?php esc_html_e( 'Colour', 'music-artist-player-carousel' ); ?></label>
						<span class="mapc-color-field">
							<input type="color" value="<?php echo esc_attr( $settings['pl_artist_color'] ? $settings['pl_artist_color'] : '#a1a1ac' ); ?>" data-mapc-color>
							<input type="text" id="mapc-settings-pl-artist-color" name="pl_artist_color" class="regular-text" value="<?php echo esc_attr( $settings['pl_artist_color'] ); ?>" placeholder="<?php esc_attr_e( 'Inherit / default', 'music-artist-player-carousel' ); ?>" data-mapc-color-text>
						</span>
					</div>

					<p class="mapc-field__help"><?php esc_html_e( 'Leave blank to inherit. Sizes at 0 keep the defaults.', 'music-artist-player-carousel' ); ?></p>
				</div>
			</details>

			<details class="mapc-panel mapc-acc">
				<summary class="mapc-acc__head"><?php esc_html_e( 'Share button', 'music-artist-player-carousel' ); ?></summary>
				<div class="mapc-acc__body">
					<div class="mapc-field">
						<label class="mapc-field__label" for="mapc-settings-share-family"><?php esc_html_e( 'Font family', 'music-artist-player-carousel' ); ?></label>
						<input type="text" id="mapc-settings-share-family" name="share_font_family" class="regular-text" value="<?php echo esc_attr( $settings['share_font_family'] ); ?>" placeholder="<?php esc_attr_e( 'Inherit', 'music-artist-player-carousel' ); ?>">
					</div>

					<div class="mapc-field">
						<label class="mapc-field__label" for="mapc-settings-share-size"><?php esc_html_e( 'Font size (px)', 'music-artist-player-carousel' ); ?></label>
						<input type="number" id="mapc-settings-share-size" name="share_size" min="0" max="120" step="1" class="small-text" value="<?php echo esc_attr( $settings['share_size'] ); ?>" placeholder="14">
					</div>

					<div class="mapc-field">
						<label class="mapc-field__label" for="mapc-settings-share-color"><?php esc_html_e( 'Text colour', 'music-artist-player-carousel' ); ?></label>
						<span class="mapc-color-field">
							<input type="color" value="<?php echo esc_attr( $settings['share_color'] ? $settings['share_color'] : '#f5f5f7' ); ?>" data-mapc-color>
							<input type="text" id="mapc-settings-share-color" name="share_color" class="regular-text" value="<?php echo esc_attr( $settings['share_color'] ); ?>" placeholder="<?php esc_attr_e( 'Inherit / default', 'music-artist-player-carousel' ); ?>" data-mapc-color-text>
						</span>
					</div>

					<p class="mapc-field__help"><?php esc_html_e( 'Styling only — which networks appear is set under Share. Leave blank to inherit; size 0 keeps the default.', 'music-artist-player-carousel' ); ?></p>
				</div>
			</details>

			<details class="mapc-panel mapc-acc">
				<summary class="mapc-acc__head"><?php esc_html_e( 'Buttons', 'music-artist-player-carousel' ); ?></summary>
				<div class="mapc-acc__body">
					<div class="mapc-field">
						<label class="mapc-field__label" for="mapc-btn-style"><?php esc_html_e( 'Button type', 'music-artist-player-carousel' ); ?></label>
						<select id="mapc-btn-style" name="buttons[style]">
							<option value="solid" <?php selected( $mapc_buttons['style'], 'solid' ); ?>><?php esc_html_e( 'Solid', 'music-artist-player-carousel' ); ?></option>
							<option value="outline" <?php selected( $mapc_buttons['style'], 'outline' ); ?>><?php esc_html_e( 'Outline', 'music-artist-player-carousel' ); ?></option>
							<option value="plain" <?php selected( $mapc_buttons['style'], 'plain' ); ?>><?php esc_html_e( 'Plain', 'music-artist-player-carousel' ); ?></option>
						</select>
					</div>

					<div class="mapc-field">
						<label class="mapc-field__label" for="mapc-btn-radius"><?php esc_html_e( 'Corner shape', 'music-artist-player-carousel' ); ?></label>
						<select id="mapc-btn-radius" name="buttons[radius]">
							<option value="pill" <?php selected( $mapc_buttons['radius'], 'pill' ); ?>><?php esc_html_e( 'Pill', 'music-artist-player-carousel' ); ?></option>
							<option value="rounded" <?php selected( $mapc_buttons['radius'], 'rounded' ); ?>><?php esc_html_e( 'Rounded', 'music-artist-player-carousel' ); ?></option>
							<option value="square" <?php selected( $mapc_buttons['radius'], 'square' ); ?>><?php esc_html_e( 'Square', 'music-artist-player-carousel' ); ?></option>
						</select>
					</div>

					<div class="mapc-field">
						<label class="mapc-field__label" for="mapc-btn-size"><?php esc_html_e( 'Button size (width/height)', 'music-artist-player-carousel' ); ?></label>
						<select id="mapc-btn-size" name="buttons[size]">
							<option value="small" <?php selected( $mapc_buttons['size'], 'small' ); ?>><?php esc_html_e( 'Small', 'music-artist-player-carousel' ); ?></option>
							<option value="medium" <?php selected( $mapc_buttons['size'], 'medium' ); ?>><?php esc_html_e( 'Medium', 'music-artist-player-carousel' ); ?></option>
							<option value="large" <?php selected( $mapc_buttons['size'], 'large' ); ?>><?php esc_html_e( 'Large', 'music-artist-player-carousel' ); ?></option>
						</select>
					</div>

					<label class="mapc-checkbox">
						<input type="checkbox" name="buttons[link_only]" value="yes" <?php checked( $mapc_buttons['link_only'], 'yes' ); ?>>
						<?php esc_html_e( 'Link only (plain text, no border or background)', 'music-artist-player-carousel' ); ?>
					</label>

					<div class="mapc-field">
						<label class="mapc-field__label" for="mapc-btn-font"><?php esc_html_e( 'Button font', 'music-artist-player-carousel' ); ?></label>
						<select id="mapc-btn-font" name="buttons[font]">
							<?php foreach ( $mapc_fonts as $mapc_font_value => $mapc_font_label ) : ?>
								<option value="<?php echo esc_attr( $mapc_font_value ); ?>" <?php selected( $mapc_buttons['font'], $mapc_font_value ); ?>>
									<?php echo esc_html( $mapc_font_label ); ?>
								</option>
							<?php endforeach; ?>
						</select>
						<p class="mapc-field__help"><?php esc_html_e( 'Google Fonts are loaded automatically when selected.', 'music-artist-player-carousel' ); ?></p>
					</div>

					<div class="mapc-field">
						<label class="mapc-field__label" for="mapc-btn-text-color"><?php esc_html_e( 'Font / text colour', 'music-artist-player-carousel' ); ?></label>
						<span class="mapc-color-field">
							<input type="color" value="<?php echo esc_attr( $mapc_buttons['text_color'] ? $mapc_buttons['text_color'] : '#f5f5f7' ); ?>" data-mapc-color>
							<input type="text" id="mapc-btn-text-color" name="buttons[text_color]" class="regular-text" value="<?php echo esc_attr( $mapc_buttons['text_color'] ); ?>" placeholder="<?php esc_attr_e( 'Inherit', 'music-artist-player-carousel' ); ?>" data-mapc-color-text>
						</span>
					</div>

					<div class="mapc-field">
						<label class="mapc-field__label" for="mapc-btn-bg-color"><?php esc_html_e( 'Background colour', 'music-artist-player-carousel' ); ?></label>
						<span class="mapc-color-field">
							<input type="color" value="<?php echo esc_attr( $mapc_buttons['bg_color'] ? $mapc_buttons['bg_color'] : '#e2378b' ); ?>" data-mapc-color>
							<input type="text" id="mapc-btn-bg-color" name="buttons[bg_color]" class="regular-text" value="<?php echo esc_attr( $mapc_buttons['bg_color'] ); ?>" placeholder="<?php esc_attr_e( 'Transparent', 'music-artist-player-carousel' ); ?>" data-mapc-color-text>
						</span>
					</div>

					<div class="mapc-field">
						<label class="mapc-field__label" for="mapc-btn-border-color"><?php esc_html_e( 'Link / border colour', 'music-artist-player-carousel' ); ?></label>
						<span class="mapc-color-field">
							<input type="color" value="<?php echo esc_attr( $mapc_buttons['border_color'] ? $mapc_buttons['border_color'] : '#e2378b' ); ?>" data-mapc-color>
							<input type="text" id="mapc-btn-border-color" name="buttons[border_color]" class="regular-text" value="<?php echo esc_attr( $mapc_buttons['border_color'] ); ?>" placeholder="<?php esc_attr_e( 'Accent', 'music-artist-player-carousel' ); ?>" data-mapc-color-text>
						</span>
					</div>
				</div>
			</details>

			<details class="mapc-panel mapc-acc">
				<summary class="mapc-acc__head"><?php esc_html_e( 'Share', 'music-artist-player-carousel' ); ?></summary>
				<div class="mapc-acc__body">
					<label class="mapc-checkbox">
						<input type="checkbox" name="share[enabled]" value="yes" <?php checked( $mapc_share['enabled'], 'yes' ); ?>>
						<?php esc_html_e( 'Show the Share button on the player', 'music-artist-player-carousel' ); ?>
					</label>

					<label class="mapc-checkbox">
						<input type="checkbox" name="share[collections]" value="yes" <?php checked( $mapc_share['collections'], 'yes' ); ?>>
						<?php esc_html_e( 'Show a Share button on the collections / albums page', 'music-artist-player-carousel' ); ?>
					</label>

					<div class="mapc-field">
						<label class="mapc-field__label" for="mapc-share-label"><?php esc_html_e( 'Button label', 'music-artist-player-carousel' ); ?></label>
						<input type="text" id="mapc-share-label" name="share[label]" class="regular-text" value="<?php echo esc_attr( $mapc_share['label'] ); ?>">
					</div>

					<div class="mapc-field">
						<label class="mapc-field__label" for="mapc-share-url-source"><?php esc_html_e( 'What gets shared', 'music-artist-player-carousel' ); ?></label>
						<select id="mapc-share-url-source" name="share[url_source]">
							<option value="current" <?php selected( $mapc_share['url_source'], 'current' ); ?>><?php esc_html_e( 'The current page URL', 'music-artist-player-carousel' ); ?></option>
							<option value="custom" <?php selected( $mapc_share['url_source'], 'custom' ); ?>><?php esc_html_e( 'A custom URL', 'music-artist-player-carousel' ); ?></option>
						</select>
					</div>

					<div class="mapc-field">
						<label class="mapc-field__label" for="mapc-share-custom-url"><?php esc_html_e( 'Custom URL', 'music-artist-player-carousel' ); ?></label>
						<input type="url" id="mapc-share-custom-url" name="share[custom_url]" class="regular-text" value="<?php echo esc_attr( $mapc_share['custom_url'] ); ?>" placeholder="https://">
					</div>

					<span class="mapc-field__label"><?php esc_html_e( 'Networks', 'music-artist-player-carousel' ); ?></span>
					<?php foreach ( $mapc_networks as $mapc_net_id => $mapc_net_label ) : ?>
						<label class="mapc-checkbox">
							<input type="checkbox" name="share[<?php echo esc_attr( $mapc_net_id ); ?>]" value="yes" <?php checked( $mapc_share[ $mapc_net_id ], 'yes' ); ?>>
							<?php echo esc_html( $mapc_net_label ); ?>
						</label>
					<?php endforeach; ?>
				</div>
			</details>

			<details class="mapc-panel mapc-acc">
				<summary class="mapc-acc__head"><?php esc_html_e( 'Shop', 'music-artist-player-carousel' ); ?></summary>
				<div class="mapc-acc__body">
					<?php if ( ! $mapc_woo_on ) : ?>
						<div class="mapc-inline-notice mapc-inline-notice--warning">
							<?php esc_html_e( 'WooCommerce is not active. These settings apply once it is.', 'music-artist-player-carousel' ); ?>
						</div>
					<?php endif; ?>

					<label class="mapc-checkbox">
						<input type="checkbox" name="shop[enabled]" value="yes" <?php checked( $mapc_shop['enabled'], 'yes' ); ?>>
						<?php esc_html_e( 'Enable the Buy button on the frontend', 'music-artist-player-carousel' ); ?>
					</label>

					<label class="mapc-checkbox">
						<input type="checkbox" name="shop[protect_files]" value="yes" <?php checked( $mapc_shop['protect_files'], 'yes' ); ?>>
						<?php esc_html_e( 'Store purchased files in WooCommerce\'s protected directory', 'music-artist-player-carousel' ); ?>
					</label>

					<div class="mapc-field">
						<label class="mapc-field__label" for="mapc-shop-buy-label"><?php esc_html_e( 'Buy button label', 'music-artist-player-carousel' ); ?></label>
						<input type="text" id="mapc-shop-buy-label" name="shop[buy_label]" class="regular-text" value="<?php echo esc_attr( $mapc_shop['buy_label'] ); ?>">
					</div>

					<label class="mapc-checkbox">
						<input type="checkbox" name="shop[buy_symbol]" value="yes" <?php checked( $mapc_shop['buy_symbol'], 'yes' ); ?>>
						<?php esc_html_e( 'Show a shopping cart symbol 🛒 on the Buy button', 'music-artist-player-carousel' ); ?>
					</label>

					<div class="mapc-field">
						<label class="mapc-field__label" for="mapc-shop-buy-action"><?php esc_html_e( 'When the Buy button is clicked', 'music-artist-player-carousel' ); ?></label>
						<select id="mapc-shop-buy-action" name="shop[buy_action]">
							<option value="add_to_cart" <?php selected( $mapc_shop['buy_action'], 'add_to_cart' ); ?>><?php esc_html_e( 'Add to cart, then show the cart', 'music-artist-player-carousel' ); ?></option>
							<option value="cart" <?php selected( $mapc_shop['buy_action'], 'cart' ); ?>><?php esc_html_e( 'Go straight to the cart page', 'music-artist-player-carousel' ); ?></option>
							<option value="checkout" <?php selected( $mapc_shop['buy_action'], 'checkout' ); ?>><?php esc_html_e( 'Go straight to checkout', 'music-artist-player-carousel' ); ?></option>
						</select>
					</div>

					<p class="mapc-field__help">
						<?php
						printf(
							/* translators: %s: shop page URL. */
							wp_kses_post( __( 'Sales reports are on the <a href="%s">Shop</a> screen.', 'music-artist-player-carousel' ) ),
							esc_url( MAPC_Admin::url( 'mapc-shop' ) )
						);
						?>
					</p>
				</div>
			</details>

			<details class="mapc-panel mapc-acc">
				<summary class="mapc-acc__head"><?php esc_html_e( 'Custom CSS', 'music-artist-player-carousel' ); ?></summary>
				<div class="mapc-acc__body">
					<p class="description"><?php esc_html_e( 'Added to the frontend after the theme and plugin styles, so it overrides them. Use it to fine-tune anything.', 'music-artist-player-carousel' ); ?></p>
					<div class="mapc-field">
						<textarea id="mapc-custom-css" name="custom_css" rows="10" class="large-text code" spellcheck="false" placeholder=".mapc-player { --mapc-accent: #e2378b; }"><?php echo esc_textarea( $settings['custom_css'] ); ?></textarea>
					</div>
				</div>
			</details>

		</div>

		<p class="mapc-actions">
			<button type="submit" class="button button-primary button-hero"><?php esc_html_e( 'Save settings', 'music-artist-player-carousel' ); ?></button>
		</p>
	</form>
</div>

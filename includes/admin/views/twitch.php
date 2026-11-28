<?php
/**
 * Admin view: Twitch.
 *
 * @package MusicArtistPlayerCarousel
 *
 * @var array  $settings  Twitch settings.
 * @var string $shortcode The shortcode to copy.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$mapc_streams = ! empty( $settings['streams'] ) ? $settings['streams'] : array(
	array(
		'channel'  => '',
		'label'    => '',
		'priority' => 1,
	),
);
?>
<div class="wrap mapc-wrap">
	<h1 class="wp-heading-inline"><?php esc_html_e( 'Twitch', 'music-artist-player-carousel' ); ?></h1>
	<hr class="wp-header-end">

	<p class="description">
		<?php esc_html_e( 'Embed one or many Twitch channels. Priority decides who shows when several are live at once — 1 always wins. In multi mode a grid of everyone who is live sits under the featured player, and guests can pick one to watch. Viewers never need a Twitch account, and this is completely separate from the shop.', 'music-artist-player-carousel' ); ?>
	</p>

	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<input type="hidden" name="action" value="mapc_twitch_settings">
		<?php wp_nonce_field( 'mapc_twitch_settings' ); ?>

		<div class="mapc-panel">
			<h2 class="mapc-panel__title"><?php esc_html_e( 'Streams', 'music-artist-player-carousel' ); ?></h2>

			<label class="mapc-checkbox">
				<input type="checkbox" name="enabled" value="yes" <?php checked( $settings['enabled'], 'yes' ); ?>>
				<?php esc_html_e( 'Enable the Twitch embed', 'music-artist-player-carousel' ); ?>
			</label>

			<div class="mapc-field">
				<label class="mapc-field__label" for="mapc-twitch-mode"><?php esc_html_e( 'Mode', 'music-artist-player-carousel' ); ?></label>
				<select id="mapc-twitch-mode" name="mode">
					<option value="single" <?php selected( $settings['mode'], 'single' ); ?>><?php esc_html_e( 'Single — show the highest-priority live stream', 'music-artist-player-carousel' ); ?></option>
					<option value="multi" <?php selected( $settings['mode'], 'multi' ); ?>><?php esc_html_e( 'Multi — featured player plus a grid of live streams', 'music-artist-player-carousel' ); ?></option>
				</select>
				<p class="mapc-field__help"><?php esc_html_e( 'In multi mode guests can click a stream in the grid to swap it into the featured player.', 'music-artist-player-carousel' ); ?></p>
			</div>

			<div class="mapc-field">
				<span class="mapc-field__label"><?php esc_html_e( 'Channels', 'music-artist-player-carousel' ); ?></span>
				<div class="mapc-streams" data-mapc-streams>
					<?php foreach ( $mapc_streams as $mapc_i => $mapc_stream ) : ?>
						<div class="mapc-stream-row">
							<input type="number" class="mapc-stream-row__priority" name="streams[<?php echo esc_attr( $mapc_i ); ?>][priority]" value="<?php echo esc_attr( $mapc_stream['priority'] ); ?>" min="1" max="<?php echo esc_attr( MAPC_Twitch::MAX_PRIORITY ); ?>" step="1" placeholder="1" aria-label="<?php esc_attr_e( 'Priority', 'music-artist-player-carousel' ); ?>">
							<input type="text" class="mapc-stream-row__channel" name="streams[<?php echo esc_attr( $mapc_i ); ?>][channel]" value="<?php echo esc_attr( $mapc_stream['channel'] ); ?>" placeholder="<?php esc_attr_e( 'channel name', 'music-artist-player-carousel' ); ?>">
							<input type="text" class="mapc-stream-row__label" name="streams[<?php echo esc_attr( $mapc_i ); ?>][label]" value="<?php echo esc_attr( $mapc_stream['label'] ); ?>" placeholder="<?php esc_attr_e( 'DJ name (optional)', 'music-artist-player-carousel' ); ?>">
							<input type="text" class="mapc-stream-row__genre" name="streams[<?php echo esc_attr( $mapc_i ); ?>][genre]" value="<?php echo esc_attr( $mapc_stream['genre'] ); ?>" placeholder="<?php esc_attr_e( 'genre (e.g. house)', 'music-artist-player-carousel' ); ?>" list="mapc-twitch-genres">
							<button type="button" class="button-link mapc-stream-row__remove" data-mapc-stream-remove>
								<?php esc_html_e( 'Remove', 'music-artist-player-carousel' ); ?>
							</button>
						</div>
					<?php endforeach; ?>
				</div>
				<p>
					<button type="button" class="button" data-mapc-stream-add><?php esc_html_e( '+ Add stream', 'music-artist-player-carousel' ); ?></button>
				</p>
				<datalist id="mapc-twitch-genres">
					<?php foreach ( MAPC_Twitch::genres() as $mapc_genre ) : ?>
						<option value="<?php echo esc_attr( $mapc_genre ); ?>"></option>
					<?php endforeach; ?>
				</datalist>

				<p class="mapc-field__help">
					<?php
					printf(
						/* translators: %d: highest priority number. */
						esc_html__( 'Priority is a number from 1 to %d — 1 wins. If the top stream ends, the next live one takes over automatically. Channel can be a username or a full twitch.tv URL.', 'music-artist-player-carousel' ),
						(int) MAPC_Twitch::MAX_PRIORITY
					);
					?>
				</p>
				<p class="mapc-field__help"><?php esc_html_e( 'Genre is optional — it groups streams into types so you can embed one at a time, e.g. genre="house" or genre="trance". Streams with no genre only appear in an embed that has no genre.', 'music-artist-player-carousel' ); ?></p>
			</div>
		</div>

		<div class="mapc-panel">
			<h2 class="mapc-panel__title"><?php esc_html_e( 'Player', 'music-artist-player-carousel' ); ?></h2>

			<div class="mapc-field">
				<label class="mapc-field__label" for="mapc-twitch-height"><?php esc_html_e( 'Player height (px)', 'music-artist-player-carousel' ); ?></label>
				<input type="number" id="mapc-twitch-height" name="height" min="200" max="1200" step="10" class="small-text" value="<?php echo esc_attr( $settings['height'] ); ?>">
			</div>

			<div class="mapc-field">
				<label class="mapc-field__label" for="mapc-twitch-columns"><?php esc_html_e( 'Grid columns (multi mode)', 'music-artist-player-carousel' ); ?></label>
				<input type="number" id="mapc-twitch-columns" name="columns" min="1" max="6" step="1" class="small-text" value="<?php echo esc_attr( $settings['columns'] ); ?>">
			</div>

			<div class="mapc-field">
				<label class="mapc-checkbox">
					<input type="checkbox" name="autoplay" value="yes" <?php checked( $settings['autoplay'], 'yes' ); ?>>
					<?php esc_html_e( 'Autoplay when live (browsers usually require muted for this)', 'music-artist-player-carousel' ); ?>
				</label>
			</div>

			<div class="mapc-field">
				<label class="mapc-checkbox">
					<input type="checkbox" name="muted" value="yes" <?php checked( $settings['muted'], 'yes' ); ?>>
					<?php esc_html_e( 'Start muted', 'music-artist-player-carousel' ); ?>
				</label>
			</div>

			<div class="mapc-field">
				<label class="mapc-field__label" for="mapc-twitch-label"><?php esc_html_e( 'Optional heading', 'music-artist-player-carousel' ); ?></label>
				<input type="text" id="mapc-twitch-label" name="label" class="regular-text" value="<?php echo esc_attr( $settings['label'] ); ?>" placeholder="<?php esc_attr_e( 'e.g. Live now', 'music-artist-player-carousel' ); ?>">
			</div>

			<div class="mapc-field">
				<label class="mapc-field__label" for="mapc-twitch-offline"><?php esc_html_e( 'Message when nobody is live', 'music-artist-player-carousel' ); ?></label>
				<input type="text" id="mapc-twitch-offline" name="offline_text" class="regular-text" value="<?php echo esc_attr( $settings['offline_text'] ); ?>" placeholder="<?php esc_attr_e( 'Leave blank to hide everything when not live', 'music-artist-player-carousel' ); ?>">
				<p class="mapc-field__help"><?php esc_html_e( 'If set, this text shows instead of the player while everyone is offline. If blank, nothing shows until someone goes live.', 'music-artist-player-carousel' ); ?></p>
			</div>
		</div>

		<div class="mapc-panel">
			<h2 class="mapc-panel__title"><?php esc_html_e( 'Shortcode', 'music-artist-player-carousel' ); ?></h2>
			<p class="description"><?php esc_html_e( 'Paste this on any page, post or widget where you want the live player. It stays hidden until someone is streaming.', 'music-artist-player-carousel' ); ?></p>
			<p>
				<code class="mapc-shortcode"><?php echo esc_html( $shortcode ); ?></code>
				<button type="button" class="button button-small mapc-copy" data-mapc-copy="<?php echo esc_attr( $shortcode ); ?>">
					<?php esc_html_e( 'Copy shortcode', 'music-artist-player-carousel' ); ?>
				</button>
			</p>
			<p class="mapc-field__help">
				<?php esc_html_e( 'Optional attributes: channel="…" (forces single mode), genre="house", mode="single|multi", columns="4", height="480", autoplay="yes|no", muted="yes|no", label="…", offline_text="…".', 'music-artist-player-carousel' ); ?>
			</p>

			<?php $mapc_genres = MAPC_Twitch::genres(); ?>
			<?php if ( ! empty( $mapc_genres ) ) : ?>
				<h3 class="mapc-subheading"><?php esc_html_e( 'By genre', 'music-artist-player-carousel' ); ?></h3>
				<p class="description"><?php esc_html_e( 'One shortcode per stream type. Each only shows the streams tagged with that genre.', 'music-artist-player-carousel' ); ?></p>
				<ul class="mapc-genre-shortcodes">
					<?php foreach ( $mapc_genres as $mapc_genre ) : ?>
						<?php $mapc_genre_code = '[' . MAPC_Twitch::TAG . ' genre="' . $mapc_genre . '"]'; ?>
						<li>
							<code class="mapc-shortcode"><?php echo esc_html( $mapc_genre_code ); ?></code>
							<button type="button" class="button button-small mapc-copy" data-mapc-copy="<?php echo esc_attr( $mapc_genre_code ); ?>">
								<?php esc_html_e( 'Copy', 'music-artist-player-carousel' ); ?>
							</button>
						</li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>
		</div>

		<p class="mapc-actions">
			<button type="submit" class="button button-primary button-hero"><?php esc_html_e( 'Save settings', 'music-artist-player-carousel' ); ?></button>
		</p>
	</form>
</div>

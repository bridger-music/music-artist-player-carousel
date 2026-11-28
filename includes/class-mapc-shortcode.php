<?php
/**
 * [music_artist_player] shortcode.
 *
 * Renders a self-contained, theme-independent carousel + audio player. All
 * track data is embedded as JSON and the vanilla-JS player progressively
 * enhances the container, so the shortcode works anywhere shortcodes run.
 *
 * @package MusicArtistPlayerCarousel
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Shortcode handler.
 */
class MAPC_Shortcode {

	/**
	 * Shortcode tag.
	 */
	const TAG = 'music_artist_player';

	/**
	 * Counter used to generate unique instance ids.
	 *
	 * @var int
	 */
	private static $instance_count = 0;

	/**
	 * Collected JSON-LD schemas, printed once in the footer.
	 *
	 * @var array
	 */
	private static $schemas = array();

	/**
	 * Whether the footer printer has been hooked.
	 *
	 * @var bool
	 */
	private static $schema_hooked = false;

	/**
	 * Singleton instance.
	 *
	 * @var MAPC_Shortcode|null
	 */
	private static $instance = null;

	/**
	 * Get the singleton instance.
	 *
	 * @return MAPC_Shortcode
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Constructor.
	 */
	private function __construct() {
		add_shortcode( self::TAG, array( __CLASS__, 'render' ) );
		add_shortcode( 'music_artist_collections', array( __CLASS__, 'render_collections' ) );
		add_shortcode( 'music_artist_albums', array( __CLASS__, 'render_albums' ) );
		add_shortcode( MAPC_Twitch::TAG, array( 'MAPC_Twitch', 'render' ) );
		add_shortcode( 'music_artist_mixtape', array( __CLASS__, 'render_mixtape' ) );
	}

	/**
	 * Shared i18n strings for the player payload.
	 *
	 * @return array
	 */
	private static function i18n() {
		return array(
			'play'         => __( 'Play', 'music-artist-player-carousel' ),
			'pause'        => __( 'Pause', 'music-artist-player-carousel' ),
			'prev'         => __( 'Previous track', 'music-artist-player-carousel' ),
			'next'         => __( 'Next track', 'music-artist-player-carousel' ),
			'loading'      => __( 'Loading…', 'music-artist-player-carousel' ),
			'noSource'     => __( 'No playable source for this track.', 'music-artist-player-carousel' ),
			'track'        => __( 'Track', 'music-artist-player-carousel' ),
			'back'         => __( 'Jump back', 'music-artist-player-carousel' ),
			'forward'      => __( 'Jump forward', 'music-artist-player-carousel' ),
			'buy'          => __( 'Buy', 'music-artist-player-carousel' ),
			'volume'       => __( 'Volume', 'music-artist-player-carousel' ),
			'preview'      => __( 'Preview', 'music-artist-player-carousel' ),
			'previewEnded' => __( 'Preview ended — listen to the full track via the links below.', 'music-artist-player-carousel' ),
			'embedBlocked' => __( 'The embedded player did not load. Check the URL points at a public track or set, and that your browser or network isn’t blocking third-party embeds.', 'music-artist-player-carousel' ),
		);
	}

	/**
	 * Inline style for the playlist heading, built only from settings the user
	 * actually filled in — anything left blank falls through to the theme's
	 * own heading styles.
	 *
	 * @param array $settings Player settings.
	 * @return string
	 */
	private static function heading_style( $settings ) {
		$css = '';

		if ( '' !== $settings['heading_family'] ) {
			$css .= 'font-family:' . $settings['heading_family'] . ';';
		}
		if ( $settings['heading_size'] > 0 ) {
			$css .= 'font-size:' . (int) $settings['heading_size'] . 'px;';
		}
		if ( '' !== $settings['heading_color'] ) {
			$css .= 'color:' . $settings['heading_color'] . ';';
		}

		return $css;
	}

	/**
	 * Root classes + inline style for a player instance.
	 *
	 * @param array $settings Player settings.
	 * @return array { 0: string[], 1: string }
	 */
	private static function root_attrs( $settings ) {
		$classes = array(
			'mapc-player',
			'mapc-mode-' . $settings['player_mode'],
			'mapc-pos-' . $settings['play_position'],
			'mapc-shape-' . $settings['play_shape'],
			'mapc-size-' . $settings['play_size'],
			'mapc-cover-' . $settings['cover_shape'],
			'mapc-playbar-' . $settings['playbar_position'],
		);

		foreach ( array(
			'show_skip'       => 'mapc-has-skip',
			'buy_inherit'     => 'mapc-buy-inherit',
			'buy_link_cover'  => 'mapc-cover-link',
			'playlist_thumbs' => 'mapc-playlist-thumbs',
		) as $key => $class ) {
			if ( 'yes' === $settings[ $key ] ) {
				$classes[] = $class;
			}
		}

		$classes[] = MAPC_Buttons::style_class();

		$style = sprintf(
			'--mapc-accent: %1$s; --mapc-accent-contrast: %2$s;',
			$settings['accent'],
			MAPC_Settings::contrast_color( $settings['accent'] )
		);

		foreach ( array(
			'buy_color'         => '--mapc-buy-color',
			'buy_bg'            => '--mapc-buy-bg',
			'font_color'        => '--mapc-font-color',
			'pl_title_color'    => '--mapc-pl-title-color',
			'pl_artist_color'   => '--mapc-pl-artist-color',
			'share_color'       => '--mapc-share-color',
		) as $key => $var ) {
			if ( '' !== $settings[ $key ] ) {
				$style .= ' ' . $var . ': ' . $settings[ $key ] . ';';
			}
		}

		if ( '' !== $settings['font_family'] ) {
			$style .= ' --mapc-font: ' . $settings['font_family'] . ';';
		}
		if ( '' !== $settings['pl_title_family'] ) {
			$style .= ' --mapc-pl-title-font: ' . $settings['pl_title_family'] . ';';
		}
		if ( '' !== $settings['pl_artist_family'] ) {
			$style .= ' --mapc-pl-artist-font: ' . $settings['pl_artist_family'] . ';';
		}
		if ( $settings['title_size'] > 0 ) {
			$style .= ' --mapc-title-size: ' . (int) $settings['title_size'] . 'px;';
		}
		if ( $settings['artist_size'] > 0 ) {
			$style .= ' --mapc-artist-size: ' . (int) $settings['artist_size'] . 'px;';
		}
		if ( $settings['pl_title_size'] > 0 ) {
			$style .= ' --mapc-pl-title-size: ' . (int) $settings['pl_title_size'] . 'px;';
		}
		if ( $settings['pl_artist_size'] > 0 ) {
			$style .= ' --mapc-pl-artist-size: ' . (int) $settings['pl_artist_size'] . 'px;';
		}
		if ( '' !== $settings['share_font_family'] ) {
			$style .= ' --mapc-share-font: ' . $settings['share_font_family'] . ';';
		}
		if ( $settings['share_size'] > 0 ) {
			$style .= ' --mapc-share-size: ' . (int) $settings['share_size'] . 'px;';
		}

		$style .= ' ' . MAPC_Buttons::css_vars();

		return array( $classes, $style );
	}

	/**
	 * [music_artist_mixtape] — a continuous mix with timestamped cues.
	 *
	 * @param array $atts Shortcode attributes.
	 * @return string
	 */
	public static function render_mixtape( $atts ) {
		$atts = shortcode_atts( array( 'id' => 0 ), $atts, 'music_artist_mixtape' );
		$id   = absint( $atts['id'] );

		$mixtape = $id > 0 ? MAPC_Mixtape::to_frontend( $id ) : null;

		if ( ! $mixtape ) {
			if ( current_user_can( 'edit_posts' ) ) {
				return '<div class="mapc-player mapc-player--empty"><p>' .
					esc_html__( 'Music Artist Player: mixtape not found. Add one in Music Player → Mixtapes.', 'music-artist-player-carousel' ) .
					'</p></div>';
			}
			return '';
		}

		MAPC_Assets::enqueue();

		$settings = MAPC_Settings::get();

		self::$instance_count++;
		$instance_id = 'mapc-mixtape-' . self::$instance_count . '-' . wp_rand( 1000, 9999 );

		$payload = array(
			'id'         => $instance_id,
			'heading'    => $mixtape['title'],
			'playlist'   => '',
			'autoplay'   => false,
			'showLinks'  => true,
			'showDesc'   => true,
			'settings'   => $settings,
			'shopSymbol' => MAPC_Woo::is_active() ? MAPC_Woo::settings()['buy_symbol'] : '',
			'share'      => MAPC_Share::frontend_config(),
			'mixtape'    => true,
			'cues'       => $mixtape['cues'],
			'tracks'     => $mixtape['tracks'],
			'i18n'       => self::i18n(),
		);

		list( $root_classes, $root_style ) = self::root_attrs( $settings );

		ob_start();
		?>
		<div id="<?php echo esc_attr( $instance_id ); ?>" class="<?php echo esc_attr( implode( ' ', $root_classes ) ); ?>" data-mapc-player style="<?php echo esc_attr( $root_style ); ?>">
			<?php $mapc_heading_style = self::heading_style( $settings ); ?>
			<h2 class="mapc-player__heading"<?php echo '' !== $mapc_heading_style ? ' style="' . esc_attr( $mapc_heading_style ) . '"' : ''; ?>><?php echo esc_html( $mixtape['title'] ); ?></h2>
			<script type="application/json" class="mapc-player__data"><?php echo wp_json_encode( $payload, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ); ?></script>
			<div class="mapc-player__app" aria-live="polite"></div>
		</div>
		<?php
		return ob_get_clean();
	}

	/**
	 * Render the shortcode.
	 *
	 * Supported attributes:
	 *  - playlist:    playlist id or slug (optional)
	 *  - tracks:      comma separated track ids (optional)
	 *  - artist:      only include tracks by this artist (optional)
	 *  - limit:       max number of tracks, 0 = all (optional)
	 *  - title:       optional heading shown above the carousel
	 *  - autoplay:    yes|no (default no)
	 *  - links:       yes|no show purchase/streaming links (default yes)
	 *  - description: yes|no show track description (default yes)
	 *
	 * @param array $atts Shortcode attributes.
	 * @return string
	 */
	public static function render( $atts ) {
		$atts = shortcode_atts(
			array(
				'playlist'    => '',
				'tracks'      => '',
				'artist'      => '',
				'limit'       => 0,
				'title'       => '',
				'autoplay'    => 'no',
				'links'       => 'yes',
				'description' => 'yes',
			),
			$atts,
			self::TAG
		);

		$track_ids = self::resolve_track_ids( $atts );

		if ( empty( $track_ids ) ) {
			if ( current_user_can( 'edit_posts' ) ) {
				return '<div class="mapc-player mapc-player--empty"><p>' .
					esc_html__( 'Music Artist Player: no tracks found. Add tracks and a playlist in the admin, or check the shortcode attributes.', 'music-artist-player-carousel' ) .
					'</p></div>';
			}
			return '';
		}

		$tracks = array();
		foreach ( $track_ids as $track_id ) {
			$track = MAPC_Track::to_frontend( $track_id );
			if ( $track ) {
				$tracks[] = $track;
			}
		}

		if ( empty( $tracks ) ) {
			return '';
		}

		MAPC_Assets::enqueue();

		self::$instance_count++;
		$instance_id = 'mapc-player-' . self::$instance_count . '-' . wp_rand( 1000, 9999 );

		$playlist_title      = '';
		$playlist_show_title = false;
		$continuous          = true;
		if ( '' !== $atts['playlist'] ) {
			$playlist = self::resolve_playlist( $atts['playlist'] );
			if ( $playlist ) {
				$playlist_title      = $playlist['title'];
				$playlist_show_title = ( 'yes' === $playlist['show_title'] );
				$continuous          = ( 'yes' === $playlist['continuous'] );
			}
		}

		$settings = MAPC_Settings::get();

		$payload = array(
			'id'          => $instance_id,
			'heading'     => $atts['title'],
			'playlist'    => $playlist_title,
			'autoplay'    => in_array( strtolower( $atts['autoplay'] ), array( 'yes', 'true', '1' ), true ),
			'showLinks'   => in_array( strtolower( $atts['links'] ), array( 'yes', 'true', '1' ), true ),
			'showDesc'    => in_array( strtolower( $atts['description'] ), array( 'yes', 'true', '1' ), true ),
			'settings'    => $settings,
			'continuous'  => $continuous,
			'shopSymbol'  => MAPC_Woo::is_active() ? MAPC_Woo::settings()['buy_symbol'] : '',
			'share'       => MAPC_Share::frontend_config(),
			'tracks'      => $tracks,
			'i18n'        => self::i18n(),
		);

		$heading_style = self::heading_style( $settings );
		if ( '' !== $heading_style ) {
			$heading_style = ' style="' . esc_attr( $heading_style ) . '"';
		}

		$heading = '';
		if ( '' !== $atts['title'] ) {
			$heading = '<h2 class="mapc-player__heading"' . $heading_style . '>' . esc_html( $atts['title'] ) . '</h2>';
		} elseif ( $playlist_show_title && '' !== $playlist_title ) {
			$heading = '<h2 class="mapc-player__heading"' . $heading_style . '>' . esc_html( $playlist_title ) . '</h2>';
		}

		// Same classes and CSS variables as the mixtape player — see root_attrs().
		list( $root_classes, $root_style ) = self::root_attrs( $settings );

		// Structured data so search engines can read the release as a playlist.
		$schema_tracks = array();
		foreach ( $tracks as $mapc_track ) {
			$mapc_item = array(
				'@type' => 'MusicRecording',
				'name'  => $mapc_track['title'],
			);
			if ( '' !== $mapc_track['artist'] ) {
				$mapc_item['byArtist'] = array(
					'@type' => 'MusicGroup',
					'name'  => $mapc_track['artist'],
				);
			}
			if ( '' !== $mapc_track['release'] ) {
				$mapc_item['inAlbum'] = array(
					'@type' => 'MusicAlbum',
					'name'  => $mapc_track['release'],
				);
			}
			if ( ! empty( $mapc_track['cover']['src'] ) ) {
				$mapc_item['image'] = $mapc_track['cover']['src'];
			}
			if ( '' !== trim( wp_strip_all_tags( $mapc_track['description'] ) ) ) {
				$mapc_item['description'] = trim( wp_strip_all_tags( $mapc_track['description'] ) );
			}
			$mapc_track_url = '';
			if ( ! empty( $mapc_track['buy']['url'] ) ) {
				$mapc_track_url = $mapc_track['buy']['url'];
			} elseif ( ! empty( $mapc_track['links'][0]['url'] ) ) {
				$mapc_track_url = $mapc_track['links'][0]['url'];
			}
			if ( '' !== $mapc_track_url ) {
				$mapc_item['url'] = $mapc_track_url;
			}
			$schema_tracks[] = $mapc_item;
		}

		$schema_name = '' !== $atts['title'] ? $atts['title'] : ( '' !== $playlist_title ? $playlist_title : __( 'Music', 'music-artist-player-carousel' ) );

		$schema = array(
			'@context'  => 'https://schema.org',
			'@type'     => 'MusicPlaylist',
			'name'      => $schema_name,
			'numTracks' => count( $schema_tracks ),
			'track'     => $schema_tracks,
		);

		// Collect schemas and print one combined block in the footer.
		self::$schemas[] = $schema;
		$schema_output   = '';
		if ( did_action( 'wp_footer' ) ) {
			$schema_output  = self::schemas_script();
			self::$schemas  = array();
		} elseif ( ! self::$schema_hooked ) {
			self::$schema_hooked = true;
			add_action( 'wp_footer', array( __CLASS__, 'print_schemas' ), 20 );
		}

		ob_start();
		?>
		<div id="<?php echo esc_attr( $instance_id ); ?>" class="<?php echo esc_attr( implode( ' ', $root_classes ) ); ?>" data-mapc-player style="<?php echo esc_attr( $root_style ); ?>">
			<?php echo $heading; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above. ?>
			<script type="application/json" class="mapc-player__data"><?php echo wp_json_encode( $payload, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ); ?></script>
			<div class="mapc-player__app" aria-live="polite">
				<noscript>
					<ul class="mapc-noscript">
						<?php foreach ( $tracks as $mapc_track ) : ?>
							<li>
								<strong><?php echo esc_html( $mapc_track['title'] ); ?></strong>
								<?php if ( '' !== $mapc_track['artist'] ) : ?>
									<span> &mdash; <?php echo esc_html( $mapc_track['artist'] ); ?></span>
								<?php endif; ?>
								<?php if ( '' !== $mapc_track['release'] ) : ?>
									<span> (<?php echo esc_html( $mapc_track['release'] ); ?>)</span>
								<?php endif; ?>
								<?php if ( '' !== trim( wp_strip_all_tags( $mapc_track['description'] ) ) ) : ?>
									<p><?php echo esc_html( trim( wp_strip_all_tags( $mapc_track['description'] ) ) ); ?></p>
								<?php endif; ?>
							</li>
						<?php endforeach; ?>
					</ul>
				</noscript>
			</div>
			<?php echo $schema_output; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- JSON-LD built above. ?>
		</div>
		<?php
		return ob_get_clean();
	}

	/**
	 * Build the combined JSON-LD script for all players on the page.
	 *
	 * @return string
	 */
	private static function schemas_script() {
		if ( empty( self::$schemas ) ) {
			return '';
		}

		$graph = array(
			'@context' => 'https://schema.org',
			'@graph'   => self::$schemas,
		);

		return '<script type="application/ld+json">' . wp_json_encode( $graph, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . '</script>';
	}

	/**
	 * Print the combined JSON-LD in the footer.
	 *
	 * @return void
	 */
	public static function print_schemas() {
		echo self::schemas_script(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- JSON-LD.
	}

	/**
	 * Standalone share button for the collections / albums page.
	 *
	 * @return string
	 */
	private static function share_widget() {
		$share = MAPC_Share::frontend_config();
		if ( ! $share ) {
			return '';
		}

		$settings = MAPC_Share::settings();
		if ( 'yes' !== $settings['collections'] ) {
			return '';
		}

		ob_start();
		?>
		<div class="mapc-share-standalone" data-mapc-share>
			<script type="application/json" class="mapc-share__config"><?php echo wp_json_encode( $share, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ); ?></script>
		</div>
		<?php
		return ob_get_clean();
	}

	/**
	 * [music_artist_collections] — a grid of playlists marked as collections,
	 * with the selected playlist's player shown inline below the grid.
	 *
	 * Attributes: columns (1–6), heading.
	 *
	 * @param array $atts Shortcode attributes.
	 * @return string
	 */
	public static function render_collections( $atts ) {
		$atts = shortcode_atts(
			array(
				'columns' => 4,
				'heading' => '',
			),
			$atts,
			'music_artist_collections'
		);

		$collections = array();
		foreach ( MAPC_Playlist::get_all() as $mapc_playlist ) {
			if ( 'yes' === $mapc_playlist['in_collection'] ) {
				$collections[] = $mapc_playlist;
			}
		}

		if ( empty( $collections ) ) {
			if ( current_user_can( 'edit_posts' ) ) {
				return '<div class="mapc-player mapc-player--empty"><p>' .
					esc_html__( 'Music Artist Player: no collections yet. Edit a playlist and tick "Add this as a collection".', 'music-artist-player-carousel' ) .
					'</p></div>';
			}
			return '';
		}

		MAPC_Assets::enqueue();

		$columns = max( 1, min( 6, (int) $atts['columns'] ) );

		ob_start();
		?>
		<div class="mapc-collections" data-mapc-collections style="--mapc-cols: <?php echo esc_attr( $columns ); ?>">
			<?php if ( '' !== $atts['heading'] ) : ?>
				<h2 class="mapc-collections__heading"><?php echo esc_html( $atts['heading'] ); ?></h2>
			<?php endif; ?>

			<div class="mapc-collections__grid">
				<?php foreach ( $collections as $mapc_i => $mapc_pl ) : ?>
					<?php
					$mapc_cover = MAPC_Playlist::get_cover( $mapc_pl['id'] );
					$mapc_count = count( $mapc_pl['track_ids'] );
					?>
					<button type="button" class="mapc-collection<?php echo 0 === $mapc_i ? ' is-active' : ''; ?>" data-mapc-collection="mapc-collection-<?php echo esc_attr( $mapc_pl['id'] ); ?>">
						<span class="mapc-collection__art">
							<?php if ( '' !== $mapc_cover['src'] ) : ?>
								<img class="mapc-collection__img"
									src="<?php echo esc_url( $mapc_cover['src'] ); ?>"
									<?php if ( '' !== $mapc_cover['srcset'] ) : ?>srcset="<?php echo esc_attr( $mapc_cover['srcset'] ); ?>" sizes="<?php echo esc_attr( $mapc_cover['sizes'] ); ?>"<?php endif; ?>
									alt="<?php echo esc_attr( '' !== $mapc_cover['alt'] ? $mapc_cover['alt'] : $mapc_pl['title'] ); ?>"
									loading="lazy">
							<?php else : ?>
								<span class="mapc-collection__placeholder" aria-hidden="true">&#9835;</span>
							<?php endif; ?>
						</span>
						<span class="mapc-collection__title"><?php echo esc_html( $mapc_pl['title'] ); ?></span>
						<span class="mapc-collection__count">
							<?php
							printf(
								esc_html( _n( '%d track', '%d tracks', $mapc_count, 'music-artist-player-carousel' ) ),
								(int) $mapc_count
							);
							?>
						</span>
					</button>
				<?php endforeach; ?>
			</div>

			<div class="mapc-collections__player">
				<?php foreach ( $collections as $mapc_i => $mapc_pl ) : ?>
					<div class="mapc-collection-panel" id="mapc-collection-<?php echo esc_attr( $mapc_pl['id'] ); ?>" <?php echo 0 === $mapc_i ? '' : 'hidden'; ?>>
						<?php echo self::render( array( 'playlist' => $mapc_pl['id'] ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- shortcode output is already escaped. ?>
					</div>
				<?php endforeach; ?>
			</div>

			<?php echo self::share_widget(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built above. ?>
		</div>
		<?php
		return ob_get_clean();
	}

	/**
	 * [music_artist_albums] — the newest album at the top with its player, and
	 * a grid of all the other albums below. Clicking one loads it on top.
	 *
	 * Attributes: columns (1–6), heading.
	 *
	 * @param array $atts Shortcode attributes.
	 * @return string
	 */
	public static function render_albums( $atts ) {
		$atts = shortcode_atts(
			array(
				'columns' => 4,
				'heading' => '',
			),
			$atts,
			'music_artist_albums'
		);

		$collections = array();
		foreach ( MAPC_Playlist::get_all( array( 'orderby' => 'date', 'order' => 'DESC' ) ) as $mapc_playlist ) {
			if ( 'yes' === $mapc_playlist['in_collection'] ) {
				$collections[] = $mapc_playlist;
			}
		}

		if ( empty( $collections ) ) {
			if ( current_user_can( 'edit_posts' ) ) {
				return '<div class="mapc-player mapc-player--empty"><p>' .
					esc_html__( 'Music Artist Player: no albums yet. Edit a playlist and tick "Add this as a collection".', 'music-artist-player-carousel' ) .
					'</p></div>';
			}
			return '';
		}

		MAPC_Assets::enqueue();

		$columns = max( 1, min( 6, (int) $atts['columns'] ) );

		ob_start();
		?>
		<div class="mapc-collections mapc-albums" data-mapc-collections style="--mapc-cols: <?php echo esc_attr( $columns ); ?>">
			<?php if ( '' !== $atts['heading'] ) : ?>
				<h2 class="mapc-collections__heading"><?php echo esc_html( $atts['heading'] ); ?></h2>
			<?php endif; ?>

			<div class="mapc-collections__player mapc-albums__featured">
				<?php foreach ( $collections as $mapc_i => $mapc_pl ) : ?>
					<div class="mapc-collection-panel" id="mapc-collection-<?php echo esc_attr( $mapc_pl['id'] ); ?>" <?php echo 0 === $mapc_i ? '' : 'hidden'; ?>>
						<?php echo self::render( array( 'playlist' => $mapc_pl['id'] ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- shortcode output is already escaped. ?>
					</div>
				<?php endforeach; ?>
			</div>

			<div class="mapc-collections__grid mapc-albums__grid">
				<?php foreach ( $collections as $mapc_i => $mapc_pl ) : ?>
					<?php
					$mapc_cover = MAPC_Playlist::get_cover( $mapc_pl['id'] );
					$mapc_count = count( $mapc_pl['track_ids'] );
					?>
					<button type="button" class="mapc-collection<?php echo 0 === $mapc_i ? ' is-active' : ''; ?>" data-mapc-collection="mapc-collection-<?php echo esc_attr( $mapc_pl['id'] ); ?>">
						<span class="mapc-collection__art">
							<?php if ( '' !== $mapc_cover['src'] ) : ?>
								<img class="mapc-collection__img"
									src="<?php echo esc_url( $mapc_cover['src'] ); ?>"
									<?php if ( '' !== $mapc_cover['srcset'] ) : ?>srcset="<?php echo esc_attr( $mapc_cover['srcset'] ); ?>" sizes="<?php echo esc_attr( $mapc_cover['sizes'] ); ?>"<?php endif; ?>
									alt="<?php echo esc_attr( '' !== $mapc_cover['alt'] ? $mapc_cover['alt'] : $mapc_pl['title'] ); ?>"
									loading="lazy">
							<?php else : ?>
								<span class="mapc-collection__placeholder" aria-hidden="true">&#9835;</span>
							<?php endif; ?>
						</span>
						<span class="mapc-collection__title"><?php echo esc_html( $mapc_pl['title'] ); ?></span>
						<span class="mapc-collection__count">
							<?php
							printf(
								esc_html( _n( '%d track', '%d tracks', $mapc_count, 'music-artist-player-carousel' ) ),
								(int) $mapc_count
							);
							?>
						</span>
					</button>
				<?php endforeach; ?>
			</div>

			<?php echo self::share_widget(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built above. ?>
		</div>
		<?php
		return ob_get_clean();
	}

	/**
	 * Work out which tracks to render from the shortcode attributes.
	 *
	 * @param array $atts Sanitised shortcode attributes.
	 * @return int[]
	 */
	private static function resolve_track_ids( $atts ) {		$ids = array();

		if ( '' !== trim( (string) $atts['playlist'] ) ) {
			$playlist = self::resolve_playlist( $atts['playlist'] );
			if ( $playlist ) {
				$ids = $playlist['track_ids'];
			}
		} elseif ( '' !== trim( (string) $atts['tracks'] ) ) {
			foreach ( explode( ',', (string) $atts['tracks'] ) as $maybe_id ) {
				$maybe_id = (int) trim( $maybe_id );
				if ( $maybe_id > 0 && MAPC_Track::exists( $maybe_id ) ) {
					$ids[] = $maybe_id;
				}
			}
		} else {
			$ids = MAPC_Track::get_all_ids();
		}

		if ( '' !== trim( (string) $atts['artist'] ) ) {
			$artist = strtolower( trim( (string) $atts['artist'] ) );
			$ids    = array_values(
				array_filter(
					$ids,
					static function ( $id ) use ( $artist ) {
						$track = MAPC_Track::get( $id );
						return $track && false !== strpos( strtolower( $track['artist'] ), $artist );
					}
				)
			);
		}

		$limit = (int) $atts['limit'];
		if ( $limit > 0 ) {
			$ids = array_slice( $ids, 0, $limit );
		}

		return array_values( array_unique( array_map( 'intval', $ids ) ) );
	}

	/**
	 * Resolve a playlist by numeric id or slug.
	 *
	 * @param string|int $reference Playlist id or slug.
	 * @return array|null
	 */
	private static function resolve_playlist( $reference ) {
		$reference = trim( (string) $reference );

		if ( ctype_digit( $reference ) && MAPC_Playlist::exists( (int) $reference ) ) {
			return MAPC_Playlist::get( (int) $reference );
		}

		$post = get_page_by_path( sanitize_title( $reference ), OBJECT, MAPC_PLAYLIST_POST_TYPE );
		if ( $post instanceof WP_Post ) {
			return MAPC_Playlist::get( $post->ID );
		}

		return null;
	}
}

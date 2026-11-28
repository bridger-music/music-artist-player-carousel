<?php
/**
 * Optional Twitch live-player embed.
 *
 * Deliberately separate from the music/player and WooCommerce features: it is
 * a standalone shortcode that shows the artist's live channel(s). Multiple
 * streams can be configured with a priority (1–99, lowest wins); "multi" mode
 * shows a grid of whoever is live with a featured player above it.
 *
 * Live/offline is worked out from Twitch's public preview CDN, so no API key,
 * Client ID or Twitch account is required anywhere.
 *
 * @package MusicArtistPlayerCarousel
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Twitch settings + shortcode.
 */
class MAPC_Twitch {

	/**
	 * Settings option key.
	 */
	const OPTION = 'mapc_twitch_settings';

	/**
	 * Shortcode tag.
	 */
	const TAG = 'music_artist_twitch';

	/**
	 * How long a live/offline probe is cached, in seconds.
	 */
	const CACHE_TTL = 60;

	/**
	 * Highest usable priority number. 1 always wins.
	 */
	const MAX_PRIORITY = 99;

	/**
	 * Register hooks (AJAX status refresh).
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'wp_ajax_mapc_twitch_status', array( __CLASS__, 'ajax_status' ) );
		add_action( 'wp_ajax_nopriv_mapc_twitch_status', array( __CLASS__, 'ajax_status' ) );
	}

	/**
	 * Settings with defaults.
	 *
	 * @return array
	 */
	public static function settings() {
		$defaults = array(
			'enabled'      => 'no',
			'channel'      => '',
			'streams'      => array(),
			'mode'         => 'single',
			'autoplay'     => 'no',
			'muted'        => 'yes',
			'height'       => 480,
			'columns'      => 4,
			'label'        => '',
			'offline_text' => '',
		);

		$saved = get_option( self::OPTION, array() );
		if ( ! is_array( $saved ) ) {
			$saved = array();
		}

		$settings = wp_parse_args( $saved, $defaults );

		$settings['height']  = max( 200, min( 1200, (int) $settings['height'] ) );
		$settings['columns'] = max( 1, min( 6, (int) $settings['columns'] ) );
		$settings['mode']    = in_array( $settings['mode'], array( 'single', 'multi' ), true ) ? $settings['mode'] : 'single';
		$settings['streams'] = self::normalise_streams( $settings['streams'], $settings['channel'] );

		return $settings;
	}

	/**
	 * Persist settings from raw input.
	 *
	 * @param array $data Raw data.
	 * @return void
	 */
	public static function update( $data ) {
		$raw = isset( $data['streams'] ) && is_array( $data['streams'] ) ? wp_unslash( $data['streams'] ) : array();

		$streams = array();
		foreach ( $raw as $row ) {
			if ( ! is_array( $row ) ) {
				continue;
			}

			$channel = self::sanitize_channel( isset( $row['channel'] ) ? $row['channel'] : '' );
			if ( '' === $channel ) {
				continue;
			}

			// A blank priority is filled from the row position later, so don't
			// let it collapse to 1 and steal top billing.
			$priority = isset( $row['priority'] ) ? absint( $row['priority'] ) : 0;

			$streams[] = array(
				'channel'  => $channel,
				'label'    => isset( $row['label'] ) ? sanitize_text_field( (string) $row['label'] ) : '',
				'genre'    => isset( $row['genre'] ) ? self::sanitize_genre( $row['genre'] ) : '',
				'priority' => $priority > 0 ? max( 1, min( self::MAX_PRIORITY, $priority ) ) : 0,
			);
		}

		$mode = isset( $data['mode'] ) ? sanitize_key( wp_unslash( $data['mode'] ) ) : 'single';

		$settings = array(
			'enabled'      => ( isset( $data['enabled'] ) && 'yes' === $data['enabled'] ) ? 'yes' : 'no',
			// Kept in sync so older shortcodes/attributes keep working.
			'channel'      => isset( $streams[0] ) ? $streams[0]['channel'] : '',
			'streams'      => $streams,
			'mode'         => in_array( $mode, array( 'single', 'multi' ), true ) ? $mode : 'single',
			'autoplay'     => ( isset( $data['autoplay'] ) && 'yes' === $data['autoplay'] ) ? 'yes' : 'no',
			'muted'        => ( isset( $data['muted'] ) && 'yes' === $data['muted'] ) ? 'yes' : 'no',
			'height'       => isset( $data['height'] ) ? max( 200, min( 1200, absint( $data['height'] ) ) ) : 480,
			'columns'      => isset( $data['columns'] ) ? max( 1, min( 6, absint( $data['columns'] ) ) ) : 4,
			'label'        => isset( $data['label'] ) ? sanitize_text_field( wp_unslash( $data['label'] ) ) : '',
			'offline_text' => isset( $data['offline_text'] ) ? sanitize_text_field( wp_unslash( $data['offline_text'] ) ) : '',
		);

		update_option( self::OPTION, $settings );
	}

	/**
	 * Sanitise a channel name / URL down to the login.
	 *
	 * @param string $value Raw value.
	 * @return string
	 */
	public static function sanitize_channel( $value ) {
		$value = trim( (string) $value );

		if ( '' === $value ) {
			return '';
		}

		// Accept a full URL and pull the channel out of it.
		if ( false !== strpos( $value, 'twitch.tv' ) ) {
			// player.twitch.tv/?channel=name
			$query = (string) wp_parse_url( $value, PHP_URL_QUERY );
			$args  = array();
			if ( '' !== $query ) {
				wp_parse_str( $query, $args );
			}

			if ( ! empty( $args['channel'] ) ) {
				$value = $args['channel'];
			} else {
				// Drop scheme, host and query, then the login is the first
				// remaining path segment — twitch.tv/<channel>[/videos|clips|…].
				$path = preg_replace( '#^[a-z][a-z0-9+.-]*://#i', '', $value );
				$path = ltrim( (string) $path, '/' );
				$path = preg_replace( '#^[^/]*twitch\.tv#i', '', $path );
				$path = preg_replace( '~[?#].*$~', '', $path );
				$path = trim( (string) $path, '/' );

				$parts = '' === $path ? array() : explode( '/', $path );
				$value = empty( $parts ) ? '' : $parts[0];
			}
		}

		return strtolower( preg_replace( '/[^A-Za-z0-9_]/', '', $value ) );
	}

	/**
	 * Sanitise a genre label. Kept human-readable (spaces allowed) because it is
	 * only ever used for matching and display, never in a query.
	 *
	 * @param string $value Raw value.
	 * @return string
	 */
	public static function sanitize_genre( $value ) {
		$value = sanitize_text_field( trim( (string) $value ) );
		return mb_substr( $value, 0, 40 );
	}

	/**
	 * Genres currently in use, for the admin datalist and the shortcode docs.
	 *
	 * @return string[]
	 */
	public static function genres() {
		$settings = self::settings();
		$genres   = array();

		foreach ( $settings['streams'] as $row ) {
			if ( '' === $row['genre'] ) {
				continue;
			}
			$key = strtolower( $row['genre'] );
			if ( ! isset( $genres[ $key ] ) ) {
				$genres[ $key ] = $row['genre'];
			}
		}

		return array_values( $genres );
	}

	/**
	 * Filter a stream list down to one genre (case-insensitive).
	 *
	 * @param array  $streams Stream rows.
	 * @param string $genre   Genre to keep.
	 * @return array
	 */
	public static function filter_by_genre( $streams, $genre ) {
		$genre = self::sanitize_genre( $genre );
		if ( '' === $genre ) {
			return $streams;
		}

		$wanted = strtolower( $genre );
		$out    = array();

		foreach ( $streams as $row ) {
			if ( isset( $row['genre'] ) && strtolower( $row['genre'] ) === $wanted ) {
				$out[] = $row;
			}
		}

		return $out;
	}

	/**
	 * Clean, de-duplicated, priority-ordered stream list.
	 *
	 * Falls back to the legacy single `channel` setting so existing installs
	 * keep working without a re-save.
	 *
	 * @param mixed  $streams        Raw rows.
	 * @param string $legacy_channel Legacy channel value.
	 * @return array
	 */
	public static function normalise_streams( $streams, $legacy_channel = '' ) {
		$clean = array();

		if ( is_array( $streams ) ) {
			foreach ( $streams as $row ) {
				if ( ! is_array( $row ) ) {
					continue;
				}

				$channel = self::sanitize_channel( isset( $row['channel'] ) ? $row['channel'] : '' );
				if ( '' === $channel ) {
					continue;
				}

				$clean[] = array(
					'channel'  => $channel,
					'label'    => isset( $row['label'] ) ? sanitize_text_field( (string) $row['label'] ) : '',
					'genre'    => isset( $row['genre'] ) ? self::sanitize_genre( $row['genre'] ) : '',
					'priority' => isset( $row['priority'] ) ? max( 0, min( self::MAX_PRIORITY, absint( $row['priority'] ) ) ) : 0,
				);
			}
		}

		if ( empty( $clean ) ) {
			$channel = self::sanitize_channel( $legacy_channel );
			if ( '' !== $channel ) {
				$clean[] = array(
					'channel'  => $channel,
					'label'    => '',
					'genre'    => '',
					'priority' => 1,
				);
			}
		}

		// One row per channel, first occurrence wins.
		$seen = array();
		$out  = array();
		foreach ( $clean as $row ) {
			if ( isset( $seen[ $row['channel'] ] ) ) {
				continue;
			}
			$seen[ $row['channel'] ] = true;
			$out[]                   = $row;
		}

		// Fill any missing priorities from the row position.
		foreach ( $out as $i => $row ) {
			if ( 0 === $row['priority'] ) {
				$out[ $i ]['priority'] = min( self::MAX_PRIORITY, $i + 1 );
			}
		}

		usort( $out, array( __CLASS__, 'compare_streams' ) );

		return array_values( $out );
	}

	/**
	 * Order two streams: lowest priority number wins.
	 *
	 * @param array $a Stream.
	 * @param array $b Stream.
	 * @return int
	 */
	public static function compare_streams( $a, $b ) {
		return (int) $a['priority'] <=> (int) $b['priority'];
	}

	/**
	 * Whether the embed is ready to show.
	 *
	 * @return bool
	 */
	public static function is_configured() {
		$settings = self::settings();
		return ( 'yes' === $settings['enabled'] && ! empty( $settings['streams'] ) );
	}

	/**
	 * The domain Twitch requires in its `parent` parameter.
	 *
	 * @return string
	 */
	public static function parent_domain() {
		$host = (string) wp_parse_url( home_url(), PHP_URL_HOST );
		return $host;
	}

	/**
	 * Public preview thumbnail for a channel.
	 *
	 * @param string $channel Channel login.
	 * @param int    $width   Width.
	 * @param int    $height  Height.
	 * @return string
	 */
	public static function thumb_url( $channel, $width = 320, $height = 180 ) {
		return sprintf(
			'https://static-cdn.jtvnw.net/previews-ttv/live_user_%1$s-%2$dx%3$d.jpg',
			self::sanitize_channel( $channel ),
			(int) $width,
			(int) $height
		);
	}

	/**
	 * Whether a channel is currently live.
	 *
	 * The preview CDN redirects offline channels to a static 404 placeholder,
	 * which is how we tell the difference without an API key.
	 *
	 * @param string $channel Channel login.
	 * @return bool
	 */
	public static function is_live( $channel ) {
		$channel = self::sanitize_channel( $channel );
		if ( '' === $channel ) {
			return false;
		}

		$response = wp_remote_head(
			self::thumb_url( $channel ),
			array(
				'timeout'     => 3,
				'redirection' => 0,
				'user-agent'  => 'MusicArtistPlayerCarousel/' . MAPC_VERSION . '; ' . home_url(),
			)
		);

		if ( is_wp_error( $response ) ) {
			return false;
		}

		$code = (int) wp_remote_retrieve_response_code( $response );

		if ( in_array( $code, array( 301, 302, 303, 307, 308 ), true ) ) {
			$location = (string) wp_remote_retrieve_header( $response, 'location' );
			return false === strpos( $location, '404_preview' );
		}

		return 200 === $code;
	}

	/**
	 * Live streams, ordered by priority, with thumbnail URLs.
	 *
	 * @param bool $force Skip the cache.
	 * @return array
	 */
	public static function live_streams( $force = false ) {
		$settings = self::settings();
		return self::probe_streams( $settings['streams'], $force );
	}

	/**
	 * Probe an arbitrary stream list for who is live, ordered by priority.
	 *
	 * @param array $streams Stream rows.
	 * @param bool  $force   Skip the cache.
	 * @return array
	 */
	public static function probe_streams( $streams, $force = false ) {
		if ( empty( $streams ) || ! is_array( $streams ) ) {
			return array();
		}

		$key = 'mapc_twitch_live_' . md5( wp_json_encode( wp_list_pluck( $streams, 'channel' ) ) );

		if ( ! $force ) {
			$cached = get_transient( $key );
			if ( is_array( $cached ) ) {
				return $cached;
			}
		}

		$live = array();
		foreach ( $streams as $row ) {
			if ( ! self::is_live( $row['channel'] ) ) {
				continue;
			}
			$row['thumb'] = self::thumb_url( $row['channel'] );
			$live[]       = $row;
		}

		set_transient( $key, $live, self::CACHE_TTL );

		return $live;
	}

	/**
	 * AJAX: current live streams (used to refresh the grid and failover).
	 *
	 * @return void
	 */
	public static function ajax_status() {
		$settings = self::settings();

		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- read-only status.
		$genre   = isset( $_POST['genre'] ) ? self::sanitize_genre( wp_unslash( $_POST['genre'] ) ) : '';
		$streams = self::filter_by_genre( $settings['streams'], $genre );

		$live = self::probe_streams( $streams );
		$out  = array();
		foreach ( $live as $row ) {
			$out[] = array(
				'channel'  => $row['channel'],
				'label'    => $row['label'],
				'genre'    => $row['genre'],
				'priority' => (int) $row['priority'],
				'thumb'    => $row['thumb'],
			);
		}

		wp_send_json_success(
			array(
				'live' => $out,
				'text' => $settings['offline_text'],
			)
		);
	}

	/**
	 * Shortcode: [music_artist_twitch].
	 *
	 * Attributes: channel, mode, columns, height, autoplay, muted, label,
	 * offline_text.
	 *
	 * @param array $atts Shortcode attributes.
	 * @return string
	 */
	public static function render( $atts ) {
		$settings = self::settings();

		if ( 'yes' !== $settings['enabled'] ) {
			if ( current_user_can( 'edit_posts' ) ) {
				return '<div class="mapc-player mapc-player--empty"><p>' .
					esc_html__( 'Music Artist Player: the Twitch player is disabled. Enable it in Music Player → Twitch.', 'music-artist-player-carousel' ) .
					'</p></div>';
			}
			return '';
		}

		$atts = shortcode_atts(
			array(
				'channel'      => '',
				'genre'        => '',
				'mode'         => $settings['mode'],
				'columns'      => $settings['columns'],
				'height'       => $settings['height'],
				'autoplay'     => $settings['autoplay'],
				'muted'        => $settings['muted'],
				'label'        => $settings['label'],
				'offline_text' => $settings['offline_text'],
			),
			$atts,
			self::TAG
		);

		// A genre narrows the pool to one stream type, e.g. genre="house".
		$streams = self::filter_by_genre( $settings['streams'], $atts['genre'] );

		// A channel attribute forces single mode with just that channel.
		if ( '' !== trim( (string) $atts['channel'] ) ) {
			$forced  = self::sanitize_channel( $atts['channel'] );
			$streams = '' === $forced ? array() : array(
				array(
					'channel'  => $forced,
					'label'    => '',
					'priority' => 1,
				),
			);
			$atts['mode'] = 'single';
		}

		$parent = self::parent_domain();
		if ( empty( $streams ) || '' === $parent ) {
			if ( current_user_can( 'edit_posts' ) ) {
				$genre = self::sanitize_genre( $atts['genre'] );

				$message = '' !== $genre
					? sprintf(
						/* translators: %s: genre name. */
						__( 'Music Artist Player: no Twitch streams tagged “%s”. Tag a channel with that genre in Music Player → Twitch.', 'music-artist-player-carousel' ),
						$genre
					)
					: __( 'Music Artist Player: no Twitch channel set. Add one in Music Player → Twitch.', 'music-artist-player-carousel' );

				return '<div class="mapc-player mapc-player--empty"><p>' . esc_html( $message ) . '</p></div>';
			}
			return '';
		}

		$mode    = in_array( $atts['mode'], array( 'single', 'multi' ), true ) ? $atts['mode'] : 'single';
		$height  = max( 200, min( 1200, (int) $atts['height'] ) );
		$columns = max( 1, min( 6, (int) $atts['columns'] ) );
		$live    = self::probe_streams( $streams );

		wp_enqueue_style( 'mapc-twitch' );
		wp_enqueue_script( 'mapc-twitch' );

		$config = array(
			'parent'   => $parent,
			'autoplay' => in_array( strtolower( (string) $atts['autoplay'] ), array( 'yes', 'true', '1' ), true ),
			'muted'    => in_array( strtolower( (string) $atts['muted'] ), array( 'yes', 'true', '1' ), true ),
			'mode'     => $mode,
			'genre'    => self::sanitize_genre( $atts['genre'] ),
			'ajaxUrl'  => admin_url( 'admin-ajax.php' ),
			'offline'  => (string) $atts['offline_text'],
			'streams'  => array_map(
				static function ( $row ) {
					return array(
						'channel'  => $row['channel'],
						'label'    => $row['label'],
						'genre'    => $row['genre'],
						'priority' => (int) $row['priority'],
					);
				},
				$streams
			),
			'i18n'     => array(
				'live' => __( 'Live', 'music-artist-player-carousel' ),
			),
		);

		// Single mode: the highest-priority live channel, else the top of the list.
		$featured = ! empty( $live ) ? $live[0] : $streams[0];
		$config['featured'] = array(
			'channel' => $featured['channel'],
			'label'   => $featured['label'],
		);

		ob_start();
		?>
		<div class="mapc-twitch<?php echo 'multi' === $mode ? ' mapc-twitch--multi' : ''; ?>" data-mapc-twitch data-mode="<?php echo esc_attr( $mode ); ?>" hidden>
			<?php if ( '' !== (string) $atts['label'] ) : ?>
				<h2 class="mapc-twitch__heading"><?php echo esc_html( $atts['label'] ); ?></h2>
			<?php endif; ?>

			<div class="mapc-twitch__now">
				<div class="mapc-twitch__frame" data-mapc-twitch-frame style="--mapc-twitch-height: <?php echo esc_attr( $height ); ?>px;"></div>
				<?php if ( 'multi' === $mode ) : ?>
					<p class="mapc-twitch__now-label" data-mapc-twitch-now-label hidden></p>
				<?php endif; ?>
			</div>

			<p class="mapc-twitch__offline" data-mapc-twitch-offline hidden></p>

			<?php if ( 'multi' === $mode ) : ?>
				<ul class="mapc-twitch__grid" data-mapc-twitch-grid style="--mapc-twitch-cols: <?php echo esc_attr( $columns ); ?>;">
					<?php foreach ( $live as $row ) : ?>
						<li class="mapc-twitch__tile" data-channel="<?php echo esc_attr( $row['channel'] ); ?>" data-priority="<?php echo esc_attr( $row['priority'] ); ?>">
							<button type="button" class="mapc-twitch__tile-button">
								<span class="mapc-twitch__thumb-wrap">
									<img class="mapc-twitch__thumb" src="<?php echo esc_url( $row['thumb'] ); ?>" alt="" loading="lazy">
									<span class="mapc-twitch__live"><?php esc_html_e( 'Live', 'music-artist-player-carousel' ); ?></span>
								</span>
								<span class="mapc-twitch__tile-name"><?php echo esc_html( '' !== $row['label'] ? $row['label'] : $row['channel'] ); ?></span>
							</button>
						</li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>

			<script type="application/json" class="mapc-twitch__config"><?php echo wp_json_encode( $config, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ); ?></script>
		</div>
		<?php
		return ob_get_clean();
	}
}

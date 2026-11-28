<?php
/**
 * Custom post types used to store tracks and playlists.
 *
 * The post types are deliberately hidden from the standard WordPress admin
 * menus — the plugin ships its own admin screens — but they give us the
 * benefits of core storage (revisions, meta, capability checks, REST-ready
 * IDs) without reinventing a database layer.
 *
 * @package MusicArtistPlayerCarousel
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers the plugin post types.
 */
class MAPC_Post_Types {

	/**
	 * Singleton instance.
	 *
	 * @var MAPC_Post_Types|null
	 */
	private static $instance = null;

	/**
	 * Get the singleton instance.
	 *
	 * @return MAPC_Post_Types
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
		add_action( 'init', array( __CLASS__, 'register' ) );
	}

	/**
	 * Register both post types.
	 *
	 * @return void
	 */
	public static function register() {
		$shared = array(
			'public'              => false,
			'show_ui'             => false,
			'show_in_menu'        => false,
			'show_in_nav_menus'   => false,
			'show_in_rest'        => false,
			'exclude_from_search' => true,
			'publicly_queryable'  => false,
			'supports'            => array( 'title' ),
			'map_meta_cap'        => true,
			'capability_type'     => 'post',
			'labels'              => array(),
		);

		register_post_type(
			MAPC_TRACK_POST_TYPE,
			array_merge(
				$shared,
				array(
					'labels' => array(
						'name'          => __( 'Tracks', 'music-artist-player-carousel' ),
						'singular_name' => __( 'Track', 'music-artist-player-carousel' ),
					),
				)
			)
		);

		register_post_type(
			MAPC_PLAYLIST_POST_TYPE,
			array_merge(
				$shared,
				array(
					'labels' => array(
						'name'          => __( 'Playlists', 'music-artist-player-carousel' ),
						'singular_name' => __( 'Playlist', 'music-artist-player-carousel' ),
					),
				)
			)
		);

		register_post_type(
			MAPC_MIXTAPE_POST_TYPE,
			array_merge(
				$shared,
				array(
					'labels' => array(
						'name'          => __( 'Mixtapes', 'music-artist-player-carousel' ),
						'singular_name' => __( 'Mixtape', 'music-artist-player-carousel' ),
					),
				)
			)
		);
	}

	/**
	 * Check whether a post exists and is of the given type.
	 *
	 * @param int    $post_id   Post id.
	 * @param string $post_type Expected post type.
	 * @return bool
	 */
	public static function is_type( $post_id, $post_type ) {
		$post = get_post( $post_id );
		return $post instanceof WP_Post && $post_type === $post->post_type;
	}
}

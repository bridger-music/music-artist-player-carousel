<?php
/**
 * Admin partial: track credits & splits (release artists + composers).
 *
 * @package MusicArtistPlayerCarousel
 *
 * @var array $track Track data.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$mapc_is_edit = ! empty( $track['id'] );

$mapc_release_rows  = $mapc_is_edit ? MAPC_Credit::get_for_track( $track['id'], MAPC_Credit::ROLE_RELEASE ) : array();
$mapc_composer_rows = $mapc_is_edit ? MAPC_Credit::get_for_track( $track['id'], MAPC_Credit::ROLE_COMPOSER ) : array();

// Pre-fill the release artist from the "Artist name" field at the top of the form.
$mapc_top_artist_id = 0;
if ( '' !== trim( (string) $track['artist'] ) ) {
	$mapc_found = MAPC_Artist::find_by_name( $track['artist'] );
	if ( $mapc_found ) {
		$mapc_top_artist_id = (int) $mapc_found['id'];
	}
}
if ( empty( $mapc_release_rows ) && $mapc_top_artist_id > 0 ) {
	$mapc_release_rows = array(
		array(
			'artist_id'    => $mapc_top_artist_id,
			'percentage'   => null,
			'artist_name'  => $track['artist'],
			'display_name' => '',
		),
	);
}

$mapc_credit_sets = array(
	'release_artists' => array(
		'role'      => MAPC_Credit::ROLE_RELEASE,
		'label'     => __( 'Release artists', 'music-artist-player-carousel' ),
		'help'      => __( 'Who the track is released as. A track can have any number of release artists.', 'music-artist-player-carousel' ),
		'add_label' => __( '+ Add artist', 'music-artist-player-carousel' ),
		'rows'      => $mapc_release_rows,
	),
	'composers'       => array(
		'role'      => MAPC_Credit::ROLE_COMPOSER,
		'label'     => __( 'Composers / songwriters', 'music-artist-player-carousel' ),
		'help'      => __( 'Writers of the composition — including original artists on remixes. Uses the same artist database.', 'music-artist-player-carousel' ),
		'add_label' => __( '+ Add composer', 'music-artist-player-carousel' ),
		'rows'      => $mapc_composer_rows,
	),
);

$mapc_all_artists = MAPC_Artist::get_active();

// Keep archived artists selectable in rows that already credit them, so
// archiving someone never silently drops an existing credit on save.
$mapc_known_ids = array_map( 'intval', wp_list_pluck( $mapc_all_artists, 'id' ) );
foreach ( array_merge( $mapc_release_rows, $mapc_composer_rows ) as $mapc_row ) {
	$mapc_row_artist = isset( $mapc_row['artist_id'] ) ? (int) $mapc_row['artist_id'] : 0;
	if ( $mapc_row_artist > 0 && ! in_array( $mapc_row_artist, $mapc_known_ids, true ) ) {
		$mapc_extra = MAPC_Artist::get( $mapc_row_artist );
		if ( $mapc_extra ) {
			$mapc_all_artists[] = $mapc_extra;
			$mapc_known_ids[]   = $mapc_row_artist;
		}
	}
}

usort(
	$mapc_all_artists,
	static function ( $a, $b ) {
		return strcasecmp( $a['name'], $b['name'] );
	}
);

$mapc_artist_label = static function ( $artist ) {
	return MAPC_Artist::is_archived( $artist )
		? $artist['name'] . ' — ' . __( 'archived', 'music-artist-player-carousel' )
		: $artist['name'];
};
?>
<details class="mapc-panel mapc-acc">
	<summary class="mapc-acc__head"><?php esc_html_e( 'Credits & splits', 'music-artist-player-carousel' ); ?></summary>
	<div class="mapc-acc__body">
		<p class="description">
			<?php esc_html_e( 'Credit artists and composers from the central artist database and set their percentage split. Percentages are an attribution record only — WooCommerce remains the source of actual sales.', 'music-artist-player-carousel' ); ?>
		</p>

		<?php foreach ( $mapc_credit_sets as $mapc_field => $mapc_set ) : ?>
			<div class="mapc-credits" data-mapc-credits data-field="<?php echo esc_attr( $mapc_field ); ?>">
				<div class="mapc-credits__head">
					<h3 class="mapc-subheading"><?php echo esc_html( $mapc_set['label'] ); ?></h3>
					<span class="mapc-credits__total" data-mapc-credits-total></span>
				</div>
				<p class="mapc-field__help"><?php echo esc_html( $mapc_set['help'] ); ?></p>

				<div class="mapc-credits__rows" data-mapc-credits-rows>
					<?php foreach ( $mapc_set['rows'] as $mapc_i => $mapc_credit ) : ?>
						<div class="mapc-credit-row">
							<select name="<?php echo esc_attr( $mapc_field ); ?>[<?php echo esc_attr( $mapc_i ); ?>][artist_id]" class="mapc-credit-row__artist">
								<option value=""><?php esc_html_e( '— Select artist —', 'music-artist-player-carousel' ); ?></option>
								<?php foreach ( $mapc_all_artists as $mapc_artist ) : ?>
									<option value="<?php echo esc_attr( $mapc_artist['id'] ); ?>" <?php selected( $mapc_credit['artist_id'], $mapc_artist['id'] ); ?>>
										<?php echo esc_html( $mapc_artist_label( $mapc_artist ) ); ?>
									</option>
								<?php endforeach; ?>
								<option value="__new__"><?php esc_html_e( '+ Add new artist…', 'music-artist-player-carousel' ); ?></option>
							</select>
							<input type="number" class="mapc-credit-row__pct" name="<?php echo esc_attr( $mapc_field ); ?>[<?php echo esc_attr( $mapc_i ); ?>][percentage]" value="<?php echo esc_attr( null !== $mapc_credit['percentage'] ? $mapc_credit['percentage'] : '' ); ?>" min="0" max="100" step="0.01" placeholder="%">
							<button type="button" class="button-link mapc-credit-row__remove" data-mapc-credit-remove>
								<?php esc_html_e( 'Remove', 'music-artist-player-carousel' ); ?>
							</button>
						</div>
					<?php endforeach; ?>
				</div>

				<p class="mapc-credits__actions">
					<button type="button" class="button" data-mapc-credit-add><?php echo esc_html( $mapc_set['add_label'] ); ?></button>
				</p>
			</div>
		<?php endforeach; ?>

		<p class="mapc-field__help">
			<?php
			printf(
				/* translators: %s: artists admin URL. */
				wp_kses_post( __( 'Manage the central artist database in <a href="%s">Music Player → Artists</a>.', 'music-artist-player-carousel' ) ),
				esc_url( MAPC_Admin::url( 'mapc-artists' ) )
			);
			?>
		</p>
	</div>
</details>

<template data-mapc-artist-options>
	<option value=""><?php esc_html_e( '— Select artist —', 'music-artist-player-carousel' ); ?></option>
	<?php foreach ( $mapc_all_artists as $mapc_artist ) : ?>
		<option value="<?php echo esc_attr( $mapc_artist['id'] ); ?>"><?php echo esc_html( $mapc_artist_label( $mapc_artist ) ); ?></option>
	<?php endforeach; ?>
	<option value="__new__"><?php esc_html_e( '+ Add new artist…', 'music-artist-player-carousel' ); ?></option>
</template>

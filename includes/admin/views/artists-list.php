<?php
/**
 * Admin view: artist list.
 *
 * @package MusicArtistPlayerCarousel
 *
 * @var array  $artists     Artists.
 * @var array  $counts      Artist id => [ role => count ].
 * @var string $mapc_status Current filter: active | archived | all.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$mapc_status = isset( $mapc_status ) ? $mapc_status : 'active';

$mapc_tabs = array(
	'active'   => __( 'Active', 'music-artist-player-carousel' ),
	'archived' => __( 'Archived', 'music-artist-player-carousel' ),
	'all'      => __( 'All', 'music-artist-player-carousel' ),
);
?>
<div class="wrap mapc-wrap">
	<h1 class="wp-heading-inline"><?php esc_html_e( 'Artists', 'music-artist-player-carousel' ); ?></h1>
	<a href="<?php echo esc_url( MAPC_Admin::url( 'mapc-artist-edit' ) ); ?>" class="page-title-action">
		<?php esc_html_e( 'Add Artist', 'music-artist-player-carousel' ); ?>
	</a>
	<hr class="wp-header-end">

	<p class="description">
		<?php esc_html_e( 'The central people database. Enter each artist, composer or remixer once, then credit them on any number of tracks. No WordPress account is required.', 'music-artist-player-carousel' ); ?>
	</p>

	<ul class="subsubsub mapc-status-filter">
		<?php
		$mapc_tab_parts = array();
		foreach ( $mapc_tabs as $mapc_key => $mapc_label ) {
			$mapc_tab_parts[] = sprintf(
				'<li><a href="%1$s" class="%2$s">%3$s</a></li>',
				esc_url( MAPC_Admin::url( 'mapc-artists', array( 'status' => $mapc_key ) ) ),
				$mapc_status === $mapc_key ? 'current' : '',
				esc_html( $mapc_label )
			);
		}
		echo wp_kses_post( implode( ' | ', $mapc_tab_parts ) );
		?>
	</ul>

	<?php if ( empty( $artists ) ) : ?>
		<div class="mapc-empty-state">
			<p>
				<?php
				echo esc_html(
					'archived' === $mapc_status
						? __( 'No archived artists.', 'music-artist-player-carousel' )
						: __( 'No artists yet.', 'music-artist-player-carousel' )
				);
				?>
			</p>
			<?php if ( 'archived' !== $mapc_status ) : ?>
				<a href="<?php echo esc_url( MAPC_Admin::url( 'mapc-artist-edit' ) ); ?>" class="button button-primary">
					<?php esc_html_e( 'Add Artist', 'music-artist-player-carousel' ); ?>
				</a>
			<?php endif; ?>
		</div>
	<?php else : ?>
		<table class="wp-list-table widefat fixed striped mapc-table">
			<thead>
				<tr>
					<th scope="col"><?php esc_html_e( 'Name', 'music-artist-player-carousel' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Release artist on', 'music-artist-player-carousel' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Composer on', 'music-artist-player-carousel' ); ?></th>
					<th scope="col" class="mapc-col-actions"><?php esc_html_e( 'Actions', 'music-artist-player-carousel' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( $artists as $mapc_artist ) : ?>
					<?php
					$mapc_counts  = isset( $counts[ $mapc_artist['id'] ] ) ? $counts[ $mapc_artist['id'] ] : array(
						MAPC_Credit::ROLE_RELEASE  => 0,
						MAPC_Credit::ROLE_COMPOSER => 0,
					);
					$mapc_archived = MAPC_Artist::is_archived( $mapc_artist );
					$mapc_total    = (int) $mapc_counts[ MAPC_Credit::ROLE_RELEASE ] + (int) $mapc_counts[ MAPC_Credit::ROLE_COMPOSER ];
					?>
					<tr<?php echo $mapc_archived ? ' class="mapc-row--archived"' : ''; ?>>
						<td>
							<strong>
								<a href="<?php echo esc_url( MAPC_Admin::url( 'mapc-artist-edit', array( 'artist' => $mapc_artist['id'] ) ) ); ?>">
									<?php echo esc_html( $mapc_artist['name'] ); ?>
								</a>
							</strong>
							<?php if ( $mapc_archived ) : ?>
								<span class="mapc-badge mapc-badge--off"><?php esc_html_e( 'Archived', 'music-artist-player-carousel' ); ?></span>
							<?php endif; ?>
							<?php if ( '' !== $mapc_artist['display_name'] && $mapc_artist['display_name'] !== $mapc_artist['name'] ) : ?>
								<br><span class="mapc-muted"><?php echo esc_html( $mapc_artist['display_name'] ); ?></span>
							<?php endif; ?>
						</td>
						<td><?php echo esc_html( number_format_i18n( $mapc_counts[ MAPC_Credit::ROLE_RELEASE ] ) ); ?></td>
						<td><?php echo esc_html( number_format_i18n( $mapc_counts[ MAPC_Credit::ROLE_COMPOSER ] ) ); ?></td>
						<td class="mapc-col-actions">
							<a class="button button-small" href="<?php echo esc_url( MAPC_Admin::url( 'mapc-artist-edit', array( 'artist' => $mapc_artist['id'] ) ) ); ?>">
								<?php esc_html_e( 'Edit', 'music-artist-player-carousel' ); ?>
							</a>

							<?php if ( $mapc_archived ) : ?>
								<a class="button button-small" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=mapc_restore_artist&artist=' . $mapc_artist['id'] ), 'mapc_restore_artist_' . $mapc_artist['id'] ) ); ?>">
									<?php esc_html_e( 'Restore', 'music-artist-player-carousel' ); ?>
								</a>
							<?php else : ?>
								<a class="button button-small" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=mapc_archive_artist&artist=' . $mapc_artist['id'] ), 'mapc_archive_artist_' . $mapc_artist['id'] ) ); ?>">
									<?php esc_html_e( 'Archive', 'music-artist-player-carousel' ); ?>
								</a>
							<?php endif; ?>

							<?php if ( 0 === $mapc_total ) : ?>
								<a class="button button-small button-link-delete mapc-confirm-delete" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=mapc_delete_artist&artist=' . $mapc_artist['id'] ), 'mapc_delete_artist_' . $mapc_artist['id'] ) ); ?>">
									<?php esc_html_e( 'Delete', 'music-artist-player-carousel' ); ?>
								</a>
							<?php else : ?>
								<span class="mapc-muted mapc-protected" title="<?php esc_attr_e( 'Credited on one or more tracks, so it can’t be deleted. Archive it instead to keep the credits and sales attribution.', 'music-artist-player-carousel' ); ?>">
									<?php esc_html_e( 'Protected', 'music-artist-player-carousel' ); ?>
								</span>
							<?php endif; ?>
						</td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
	<?php endif; ?>
</div>

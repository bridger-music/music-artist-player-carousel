<?php
/**
 * Admin view: Shop.
 *
 * @package MusicArtistPlayerCarousel
 *
 * @var bool  $active   Whether WooCommerce is active.
 * @var array $settings Shop settings.
 * @var array $tracks   All tracks.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$mapc_sync_all_url = wp_nonce_url( admin_url( 'admin-post.php?action=mapc_sync_all' ), 'mapc_sync_all' );
?>
<div class="wrap mapc-wrap">
	<h1 class="wp-heading-inline"><?php esc_html_e( 'Shop', 'music-artist-player-carousel' ); ?></h1>
	<?php if ( $active ) : ?>
		<a href="<?php echo esc_url( $mapc_sync_all_url ); ?>" class="page-title-action">
			<?php esc_html_e( 'Sync all products', 'music-artist-player-carousel' ); ?>
		</a>
	<?php endif; ?>
	<hr class="wp-header-end">

	<?php if ( ! $active ) : ?>
		<div class="mapc-inline-notice mapc-inline-notice--warning">
			<strong><?php esc_html_e( 'WooCommerce is required for the shop.', 'music-artist-player-carousel' ); ?></strong>
			<?php esc_html_e( 'Install and activate WooCommerce to sell tracks. The player and playlists keep working without it.', 'music-artist-player-carousel' ); ?>
		</div>
	<?php endif; ?>

	<div class="mapc-inline-notice">
		<?php
		printf(
			/* translators: %s: settings page URL. */
			wp_kses_post( __( 'Buy button and file-protection settings have moved to <a href="%s">Settings</a>.', 'music-artist-player-carousel' ) ),
			esc_url( MAPC_Admin::url( 'mapc-settings' ) )
		);
		?>
	</div>

	<?php if ( $active ) : ?>
		<form method="get" action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>" class="mapc-report-filters">
			<input type="hidden" name="page" value="mapc-shop">

			<label class="mapc-visualiser__control">
				<span><?php esc_html_e( 'Period', 'music-artist-player-carousel' ); ?></span>
				<select name="period" onchange="this.form.submit()">
					<?php foreach ( MAPC_Sales::periods() as $mapc_key => $mapc_label ) : ?>
						<option value="<?php echo esc_attr( $mapc_key ); ?>" <?php selected( $period, $mapc_key ); ?>><?php echo esc_html( $mapc_label ); ?></option>
					<?php endforeach; ?>
				</select>
			</label>

			<label class="mapc-visualiser__control">
				<span><?php esc_html_e( 'Artist', 'music-artist-player-carousel' ); ?></span>
				<select name="artist" onchange="this.form.submit()">
					<option value="0"><?php esc_html_e( 'All artists', 'music-artist-player-carousel' ); ?></option>
					<?php foreach ( $artists as $mapc_artist ) : ?>
						<option value="<?php echo esc_attr( $mapc_artist['id'] ); ?>" <?php selected( $artist_filter, $mapc_artist['id'] ); ?>><?php echo esc_html( $mapc_artist['name'] ); ?></option>
					<?php endforeach; ?>
				</select>
			</label>

			<label class="mapc-visualiser__control">
				<span><?php esc_html_e( 'Sort', 'music-artist-player-carousel' ); ?></span>
				<select name="orderby" onchange="this.form.submit()">
					<option value="revenue" <?php selected( $orderby, 'revenue' ); ?>><?php esc_html_e( 'Best selling', 'music-artist-player-carousel' ); ?></option>
					<option value="title" <?php selected( $orderby, 'title' ); ?>><?php esc_html_e( 'Title', 'music-artist-player-carousel' ); ?></option>
				</select>
			</label>
		</form>

		<div class="mapc-stats">
			<div class="mapc-stat">
				<span class="mapc-stat__value"><?php echo esc_html( MAPC_Sales::format( $totals['revenue'] ) ); ?></span>
				<span class="mapc-stat__label"><?php esc_html_e( 'Revenue', 'music-artist-player-carousel' ); ?></span>
			</div>
			<div class="mapc-stat">
				<span class="mapc-stat__value"><?php echo esc_html( number_format_i18n( $totals['orders'] ) ); ?></span>
				<span class="mapc-stat__label"><?php esc_html_e( 'Orders', 'music-artist-player-carousel' ); ?></span>
			</div>
			<div class="mapc-stat">
				<span class="mapc-stat__value"><?php echo esc_html( number_format_i18n( $totals['quantity'] ) ); ?></span>
				<span class="mapc-stat__label"><?php esc_html_e( 'Items sold', 'music-artist-player-carousel' ); ?></span>
			</div>
		</div>

		<?php if ( empty( $sales ) ) : ?>
			<div class="mapc-empty-state">
				<p><?php esc_html_e( 'No sales in this period.', 'music-artist-player-carousel' ); ?></p>
			</div>
		<?php else : ?>
			<table class="wp-list-table widefat fixed striped mapc-table">
				<thead>
					<tr>
						<th scope="col"><?php esc_html_e( 'Track', 'music-artist-player-carousel' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Release artists', 'music-artist-player-carousel' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Sold', 'music-artist-player-carousel' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Revenue', 'music-artist-player-carousel' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $sales as $mapc_row ) : ?>
						<?php
						$mapc_track = MAPC_Track::get( $mapc_row['track_id'] );
						if ( ! $mapc_track ) {
							continue;
						}
						$mapc_credits = MAPC_Credit::get_for_track( $mapc_row['track_id'], MAPC_Credit::ROLE_RELEASE );
						$mapc_names   = array();
						foreach ( $mapc_credits as $mapc_credit ) {
							$mapc_names[] = $mapc_credit['artist_name'];
						}
						?>
						<tr>
							<td>
								<a href="<?php echo esc_url( MAPC_Admin::url( 'mapc-track-edit', array( 'track' => $mapc_track['id'] ) ) ); ?>">
									<?php echo esc_html( $mapc_track['title'] ); ?>
								</a>
							</td>
							<td><?php echo esc_html( implode( ', ', $mapc_names ) ); ?></td>
							<td><?php echo esc_html( number_format_i18n( $mapc_row['quantity'] ) ); ?></td>
							<td><?php echo esc_html( MAPC_Sales::format( $mapc_row['total'] ) ); ?></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>

			<?php if ( ! empty( $attribution ) ) : ?>
				<h2 class="mapc-section-title"><?php esc_html_e( 'Attribution (release artists)', 'music-artist-player-carousel' ); ?></h2>
				<table class="wp-list-table widefat fixed striped mapc-table">
					<thead>
						<tr>
							<th scope="col"><?php esc_html_e( 'Artist', 'music-artist-player-carousel' ); ?></th>
							<th scope="col"><?php esc_html_e( 'Tracks', 'music-artist-player-carousel' ); ?></th>
							<th scope="col"><?php esc_html_e( 'Attributed', 'music-artist-player-carousel' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( $attribution as $mapc_artist_id => $mapc_attr ) : ?>
							<tr>
								<td>
									<a href="<?php echo esc_url( MAPC_Admin::url( 'mapc-artist-edit', array( 'artist' => $mapc_artist_id ) ) ); ?>">
										<?php echo esc_html( $mapc_attr['name'] ); ?>
									</a>
								</td>
								<td><?php echo esc_html( number_format_i18n( $mapc_attr['tracks'] ) ); ?></td>
								<td><?php echo esc_html( MAPC_Sales::format( $mapc_attr['amount'] ) ); ?></td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
				<p class="mapc-field__help">
					<?php esc_html_e( 'Attribution is calculated from each track\'s configured release-artist split. It is an accounting view only — not a payment. Actual sales come from WooCommerce.', 'music-artist-player-carousel' ); ?>
				</p>
			<?php endif; ?>
		<?php endif; ?>

		<h2 class="mapc-section-title"><?php esc_html_e( 'Products', 'music-artist-player-carousel' ); ?></h2>
	<?php endif; ?>

	<h2 class="mapc-section-title"><?php esc_html_e( 'Tracks', 'music-artist-player-carousel' ); ?></h2>

	<?php if ( empty( $tracks ) ) : ?>
		<div class="mapc-empty-state">
			<p><?php esc_html_e( 'No tracks yet.', 'music-artist-player-carousel' ); ?></p>
		</div>
	<?php else : ?>
		<table class="wp-list-table widefat fixed striped mapc-table">
			<thead>
				<tr>
					<th scope="col"><?php esc_html_e( 'Track', 'music-artist-player-carousel' ); ?></th>
					<th scope="col"><?php esc_html_e( 'For sale', 'music-artist-player-carousel' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Price', 'music-artist-player-carousel' ); ?></th>
					<th scope="col"><?php esc_html_e( 'WooCommerce product', 'music-artist-player-carousel' ); ?></th>
					<th scope="col" class="mapc-col-actions"><?php esc_html_e( 'Actions', 'music-artist-player-carousel' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( $tracks as $mapc_track ) : ?>
					<?php
					$mapc_sellable  = 'yes' === $mapc_track['sell'];
					$mapc_pid       = (int) $mapc_track['product_id'];
					$mapc_has_prod  = $mapc_pid > 0 && get_post_status( $mapc_pid );
					$mapc_sync_url  = wp_nonce_url( admin_url( 'admin-post.php?action=mapc_sync_product&track=' . $mapc_track['id'] ), 'mapc_sync_product_' . $mapc_track['id'] );
					$mapc_unsync_url = wp_nonce_url( admin_url( 'admin-post.php?action=mapc_unsync_product&track=' . $mapc_track['id'] ), 'mapc_unsync_product_' . $mapc_track['id'] );
					?>
					<tr>
						<td>
							<strong>
								<a href="<?php echo esc_url( MAPC_Admin::url( 'mapc-track-edit', array( 'track' => $mapc_track['id'] ) ) ); ?>">
									<?php echo esc_html( $mapc_track['title'] ); ?>
								</a>
							</strong>
							<?php if ( '' !== $mapc_track['artist'] ) : ?>
								<br><span class="mapc-muted"><?php echo esc_html( $mapc_track['artist'] ); ?></span>
							<?php endif; ?>
						</td>
						<td>
							<?php if ( $mapc_sellable ) : ?>
								<span class="mapc-badge mapc-badge--on"><?php esc_html_e( 'Yes', 'music-artist-player-carousel' ); ?></span>
							<?php else : ?>
								<span class="mapc-muted">&mdash;</span>
							<?php endif; ?>
						</td>
						<td>
							<?php
							$mapc_price = MAPC_Woo::price_display( $mapc_track['id'] );
							echo '' !== $mapc_price ? esc_html( $mapc_price ) : '<span class="mapc-muted">&mdash;</span>';
							?>
						</td>
						<td>
							<?php if ( $mapc_has_prod ) : ?>
								<a href="<?php echo esc_url( MAPC_Woo::product_edit_url( $mapc_pid ) ); ?>">
									#<?php echo esc_html( $mapc_pid ); ?>
								</a>
								<?php if ( 'publish' !== get_post_status( $mapc_pid ) ) : ?>
									<span class="mapc-muted">(<?php echo esc_html( get_post_status( $mapc_pid ) ); ?>)</span>
								<?php endif; ?>
							<?php else : ?>
								<span class="mapc-muted"><?php esc_html_e( 'Not created', 'music-artist-player-carousel' ); ?></span>
							<?php endif; ?>
						</td>
						<td class="mapc-col-actions">
							<?php if ( $active ) : ?>
								<a class="button button-small" href="<?php echo esc_url( $mapc_sync_url ); ?>">
									<?php echo $mapc_has_prod ? esc_html__( 'Update', 'music-artist-player-carousel' ) : esc_html__( 'Create product', 'music-artist-player-carousel' ); ?>
								</a>
								<?php if ( $mapc_has_prod ) : ?>
									<a class="button button-small button-link-delete mapc-confirm-delete" href="<?php echo esc_url( $mapc_unsync_url ); ?>">
										<?php esc_html_e( 'Remove', 'music-artist-player-carousel' ); ?>
									</a>
								<?php endif; ?>
							<?php else : ?>
								<span class="mapc-muted">&mdash;</span>
							<?php endif; ?>
						</td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
	<?php endif; ?>
</div>

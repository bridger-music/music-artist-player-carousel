<?php
/**
 * Sales reporting.
 *
 * Reads actual sales from WooCommerce orders and reports them per track, then
 * derives each artist's attributed amount from the track's configured credit
 * splits. WooCommerce stays the source of truth — nothing is duplicated.
 *
 * @package MusicArtistPlayerCarousel
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Sales reporting.
 */
class MAPC_Sales {

	/**
	 * Available periods.
	 *
	 * @return array
	 */
	public static function periods() {
		return array(
			'today' => __( 'Today', 'music-artist-player-carousel' ),
			'week'  => __( 'This week', 'music-artist-player-carousel' ),
			'month' => __( 'This month', 'music-artist-player-carousel' ),
			'year'  => __( 'This year', 'music-artist-player-carousel' ),
			'all'   => __( 'All time', 'music-artist-player-carousel' ),
		);
	}

	/**
	 * Date range for a period, in site time.
	 *
	 * @param string $period Period key.
	 * @return array { from, to }
	 */
	public static function period_bounds( $period ) {
		$now = current_time( 'timestamp' ); // phpcs:ignore WordPress.DateTime.CurrentTimeTimestamp.Requested

		switch ( $period ) {
			case 'today':
				$from = strtotime( 'today', $now );
				break;
			case 'week':
				$from = strtotime( 'monday this week', $now );
				if ( false === $from || $from > $now ) {
					$from = strtotime( 'monday last week', $now );
				}
				break;
			case 'month':
				$from = strtotime( 'first day of this month', $now );
				break;
			case 'year':
				$from = strtotime( 'first day of january', $now );
				break;
			default:
				$from = 0;
		}

		return array(
			'from' => $from > 0 ? gmdate( 'Y-m-d H:i:s', $from ) : '2000-01-01 00:00:00',
			'to'   => gmdate( 'Y-m-d H:i:s', $now ),
		);
	}

	/**
	 * Map WooCommerce product id => track id (cached per request).
	 *
	 * @return array
	 */
	public static function product_track_map() {
		static $map = null;
		if ( null !== $map ) {
			return $map;
		}

		$map   = array();
		$query = new WP_Query(
			array(
				'post_type'      => MAPC_TRACK_POST_TYPE,
				'post_status'    => 'any',
				'posts_per_page' => -1,
				'fields'         => 'ids',
				'meta_key'       => MAPC_Track::meta_key( 'product_id' ), // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
				'no_found_rows'  => true,
			)
		);

		foreach ( $query->posts as $track_id ) {
			$product_id = (int) get_post_meta( $track_id, MAPC_Track::meta_key( 'product_id' ), true );
			if ( $product_id > 0 ) {
				$map[ $product_id ] = (int) $track_id;
			}
		}

		return $map;
	}

	/**
	 * Per-track sales for a period.
	 *
	 * @param string $period Period key.
	 * @return array track_id => { quantity, total }
	 */
	public static function get_track_sales( $period ) {
		return self::get_track_sales_for_range( self::period_bounds( $period ) );
	}

	/**
	 * Per-track sales within explicit bounds.
	 *
	 * @param array $bounds { from, to } MySQL datetimes.
	 * @return array track_id => { track_id, quantity, total, orders }
	 */
	public static function get_track_sales_for_range( $bounds ) {
		if ( ! MAPC_Woo::is_active() || ! function_exists( 'wc_get_orders' ) ) {
			return array();
		}

		$map = self::product_track_map();

		$orders = wc_get_orders(
			array(
				'limit'        => -1,
				'status'       => wc_get_is_paid_statuses(),
				'date_created' => $bounds['from'] . '...' . $bounds['to'],
				'return'       => 'objects',
			)
		);

		$sales = array();

		foreach ( $orders as $order ) {
			if ( ! $order instanceof WC_Order ) {
				continue;
			}
			foreach ( $order->get_items() as $item ) {
				$product_id = (int) $item->get_product_id();
				if ( ! isset( $map[ $product_id ] ) ) {
					continue;
				}
				$track_id = $map[ $product_id ];

				if ( ! isset( $sales[ $track_id ] ) ) {
					$sales[ $track_id ] = array(
						'track_id' => $track_id,
						'quantity' => 0,
						'total'    => 0.0,
						'orders'   => array(),
					);
				}

				$sales[ $track_id ]['quantity'] += (int) $item->get_quantity();
				$sales[ $track_id ]['total']    += (float) $item->get_total();
				$sales[ $track_id ]['orders'][ $order->get_id() ] = true;
			}
		}

		return $sales;
	}

	/**
	 * Paid sales bucketed by calendar month, newest first.
	 *
	 * Only orders containing a plugin track are counted, so the figures match
	 * the per-track report. Used for accounting exports.
	 *
	 * @param array $bounds Optional { from, to } MySQL datetimes.
	 * @return array month (Y-m) => { month, revenue, quantity, items, orders, tracks }
	 */
	public static function get_sales_by_month( $bounds = array() ) {
		if ( ! MAPC_Woo::is_active() || ! function_exists( 'wc_get_orders' ) ) {
			return array();
		}

		$bounds = wp_parse_args(
			$bounds,
			array(
				'from' => '2000-01-01 00:00:00',
				'to'   => gmdate( 'Y-m-d H:i:s', current_time( 'timestamp' ) ), // phpcs:ignore WordPress.DateTime.CurrentTimeTimestamp.Requested
			)
		);

		$map    = self::product_track_map();
		$orders = wc_get_orders(
			array(
				'limit'        => -1,
				'status'       => wc_get_is_paid_statuses(),
				'date_created' => $bounds['from'] . '...' . $bounds['to'],
				'return'       => 'objects',
			)
		);

		$months = array();

		foreach ( $orders as $order ) {
			if ( ! $order instanceof WC_Order ) {
				continue;
			}

			$created = $order->get_date_created();
			$month   = $created ? $created->date( 'Y-m' ) : '';
			if ( '' === $month ) {
				continue;
			}

			foreach ( $order->get_items() as $item ) {
				$product_id = (int) $item->get_product_id();
				if ( ! isset( $map[ $product_id ] ) ) {
					continue;
				}

				if ( ! isset( $months[ $month ] ) ) {
					$months[ $month ] = array(
						'month'    => $month,
						'revenue'  => 0.0,
						'quantity' => 0,
						'items'    => 0,
						'orders'   => array(),
						'tracks'   => array(),
					);
				}

				$months[ $month ]['revenue']  += (float) $item->get_total();
				$months[ $month ]['quantity'] += (int) $item->get_quantity();
				$months[ $month ]['items']++;
				$months[ $month ]['tracks'][ $map[ $product_id ] ] = true;
				$months[ $month ]['orders'][ $order->get_id() ]    = true;
			}
		}

		krsort( $months );

		return $months;
	}

	/**
	 * Attributed amounts per artist, derived from the track splits.
	 *
	 * @param array  $sales Per-track sales.
	 * @param string $role  Credit role.
	 * @return array artist_id => { name, amount, tracks }
	 */
	public static function get_attribution( $sales, $role = MAPC_Credit::ROLE_RELEASE ) {
		$attribution = array();

		foreach ( $sales as $track_id => $row ) {
			$credits = MAPC_Credit::get_for_track( $track_id, $role );

			foreach ( $credits as $credit ) {
				if ( null === $credit['percentage'] || $credit['percentage'] <= 0 ) {
					continue;
				}
				$artist_id = $credit['artist_id'];

				if ( ! isset( $attribution[ $artist_id ] ) ) {
					$attribution[ $artist_id ] = array(
						'name'   => $credit['artist_name'],
						'amount' => 0.0,
						'tracks' => 0,
					);
				}

				$attribution[ $artist_id ]['amount'] += $row['total'] * ( $credit['percentage'] / 100 );
				$attribution[ $artist_id ]['tracks']++;
			}
		}

		uasort(
			$attribution,
			static function ( $a, $b ) {
				return $b['amount'] <=> $a['amount'];
			}
		);

		return $attribution;
	}

	/**
	 * Summary totals for a period.
	 *
	 * @param array $sales Per-track sales.
	 * @return array { revenue, orders, quantity, tracks }
	 */
	public static function get_totals( $sales ) {
		$totals = array(
			'revenue'  => 0.0,
			'quantity' => 0,
			'tracks'   => 0,
			'orders'   => array(),
		);

		foreach ( $sales as $row ) {
			$totals['revenue']  += $row['total'];
			$totals['quantity'] += $row['quantity'];
			$totals['tracks']++;
			$totals['orders'] = $totals['orders'] + $row['orders'];
		}

		$totals['orders'] = count( $totals['orders'] );

		return $totals;
	}

	/**
	 * Format an amount in the shop currency (plain text).
	 *
	 * @param float $amount Amount.
	 * @return string
	 */
	public static function format( $amount ) {
		if ( function_exists( 'wc_price' ) ) {
			return trim( html_entity_decode( wp_strip_all_tags( wc_price( $amount ) ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
		}
		return number_format_i18n( $amount, 2 );
	}
}

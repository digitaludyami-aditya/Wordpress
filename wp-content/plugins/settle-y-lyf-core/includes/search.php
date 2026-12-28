<?php
/**
 * Listing search, filters, saved searches and new-listing alerts.
 *
 * @package SettleYLyf
 */

defined( 'ABSPATH' ) || exit;

/**
 * Filter keys and their sanitizers.
 *
 * @return array
 */
function syl_filter_keys() {
	return array(
		'q'           => 'text',
		'industry'    => 'slug',
		'city'        => 'slug',
		'deal_type'   => 'key',
		'price_min'   => 'int',
		'price_max'   => 'int',
		'revenue_min' => 'key',
		'profit_min'  => 'key',
		'sort'        => 'key',
	);
}

/**
 * Clean a filters array (from GET or a saved search).
 *
 * @param array $raw Raw (unslashed).
 * @return array
 */
function syl_clean_filters( $raw ) {
	$out = array();
	foreach ( syl_filter_keys() as $key => $type ) {
		if ( ! isset( $raw[ $key ] ) || '' === $raw[ $key ] || is_array( $raw[ $key ] ) ) {
			continue;
		}
		$value = $raw[ $key ];
		switch ( $type ) {
			case 'int':
				$value = absint( $value );
				break;
			case 'slug':
				$value = sanitize_title( $value );
				break;
			case 'key':
				$value = sanitize_key( $value );
				break;
			default:
				$value = mb_substr( sanitize_text_field( $value ), 0, 100 );
		}
		if ( '' !== $value && 0 !== $value ) {
			$out[ $key ] = $value;
		}
	}
	if ( isset( $out['deal_type'] ) && ! array_key_exists( $out['deal_type'], syl_deal_types() ) ) {
		unset( $out['deal_type'] );
	}
	if ( isset( $out['revenue_min'] ) && ! array_key_exists( $out['revenue_min'], syl_revenue_bands() ) ) {
		unset( $out['revenue_min'] );
	}
	if ( isset( $out['profit_min'] ) && ! array_key_exists( $out['profit_min'], syl_profit_bands() ) ) {
		unset( $out['profit_min'] );
	}
	if ( isset( $out['industry'] ) && ! term_exists( $out['industry'], 'industry' ) ) {
		unset( $out['industry'] );
	}
	if ( isset( $out['city'] ) && ! term_exists( $out['city'], 'business_location' ) ) {
		unset( $out['city'] );
	}
	return $out;
}

/**
 * Filters from the current request.
 *
 * @param array $fixed Filters forced by the page (e.g. taxonomy archive).
 * @return array
 */
function syl_current_filters( $fixed = array() ) {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- public search form.
	$filters = syl_clean_filters( wp_unslash( $_GET ) );
	return array_merge( $filters, syl_clean_filters( $fixed ) );
}

/**
 * WP_Query arguments for filters.
 *
 * @param array $filters  Clean filters.
 * @param int   $paged    Page.
 * @param int   $per_page Per page.
 * @return array
 */
function syl_listing_query_args( $filters, $paged = 1, $per_page = 0 ) {
	$per_page = $per_page ? $per_page : (int) syl_setting( 'per_page', 12 );
	$args     = array(
		'post_type'      => 'business_listing',
		'post_status'    => 'publish',
		'posts_per_page' => max( 1, min( 60, $per_page ) ),
		'paged'          => max( 1, (int) $paged ),
		'tax_query'      => array(), // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
		'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
			'relation' => 'AND',
			'featured' => array(
				'key'  => '_syl_featured',
				'type' => 'NUMERIC',
			),
			array(
				'key'     => '_syl_sale_status',
				'value'   => 'sold',
				'compare' => '!=',
			),
		),
	);
	if ( ! empty( $filters['q'] ) ) {
		$args['s'] = $filters['q'];
	}
	if ( ! empty( $filters['industry'] ) ) {
		$args['tax_query'][] = array(
			'taxonomy' => 'industry',
			'field'    => 'slug',
			'terms'    => $filters['industry'],
		);
	}
	if ( ! empty( $filters['city'] ) ) {
		$args['tax_query'][] = array(
			'taxonomy' => 'business_location',
			'field'    => 'slug',
			'terms'    => $filters['city'],
		);
	}
	if ( ! empty( $filters['deal_type'] ) ) {
		$args['meta_query'][] = array(
			'key'   => '_syl_deal_type',
			'value' => $filters['deal_type'],
		);
	}
	if ( ! empty( $filters['price_min'] ) ) {
		$args['meta_query'][] = array(
			'key'     => '_syl_price',
			'value'   => (int) $filters['price_min'],
			'compare' => '>=',
			'type'    => 'NUMERIC',
		);
	}
	if ( ! empty( $filters['price_max'] ) ) {
		$args['meta_query'][] = array(
			'key'     => '_syl_price',
			'value'   => array( 1, (int) $filters['price_max'] ),
			'compare' => 'BETWEEN',
			'type'    => 'NUMERIC',
		);
	}
	if ( ! empty( $filters['revenue_min'] ) ) {
		$args['meta_query'][] = array(
			'key'     => '_syl_revenue_rank',
			'value'   => syl_band_rank( $filters['revenue_min'] ),
			'compare' => '>=',
			'type'    => 'NUMERIC',
		);
	}
	if ( ! empty( $filters['profit_min'] ) ) {
		$args['meta_query'][] = array(
			'key'     => '_syl_profit_rank',
			'value'   => syl_band_rank( $filters['profit_min'] ),
			'compare' => '>=',
			'type'    => 'NUMERIC',
		);
	}
	$sort = isset( $filters['sort'] ) ? $filters['sort'] : 'newest';
	switch ( $sort ) {
		case 'price_asc':
			$args['meta_key'] = '_syl_price'; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
			$args['orderby']  = array(
				'featured'       => 'DESC',
				'meta_value_num' => 'ASC',
			);
			break;
		case 'price_desc':
			$args['meta_key'] = '_syl_price'; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
			$args['orderby']  = array(
				'featured'       => 'DESC',
				'meta_value_num' => 'DESC',
			);
			break;
		default:
			$args['orderby'] = array(
				'featured' => 'DESC',
				'date'     => 'DESC',
			);
	}
	// Same price or date: keep a fixed order, so no listing repeats or goes missing from page to page.
	$args['orderby']['ID'] = 'DESC';
	return apply_filters( 'syl_listing_query_args', $args, $filters );
}

/**
 * Sort options.
 *
 * @return array
 */
function syl_sort_options() {
	return array(
		'newest'     => __( 'Newest first', 'settle-y-lyf' ),
		'price_asc'  => __( 'Price: low to high', 'settle-y-lyf' ),
		'price_desc' => __( 'Price: high to low', 'settle-y-lyf' ),
	);
}

/**
 * Plain-language summary of filters ("IT and software in Pune, up to ₹5 Cr").
 *
 * @param array $filters Filters.
 * @return string
 */
function syl_describe_filters( $filters ) {
	$parts = array();
	if ( ! empty( $filters['q'] ) ) {
		$parts[] = '"' . $filters['q'] . '"';
	}
	if ( ! empty( $filters['industry'] ) ) {
		$term    = get_term_by( 'slug', $filters['industry'], 'industry' );
		$parts[] = $term ? $term->name : $filters['industry'];
	}
	if ( ! empty( $filters['city'] ) ) {
		$term = get_term_by( 'slug', $filters['city'], 'business_location' );
		/* translators: %s: city */
		$parts[] = sprintf( __( 'in %s', 'settle-y-lyf' ), $term ? $term->name : $filters['city'] );
	}
	if ( ! empty( $filters['deal_type'] ) ) {
		$parts[] = syl_deal_types()[ $filters['deal_type'] ];
	}
	if ( ! empty( $filters['price_min'] ) ) {
		/* translators: %s: amount */
		$parts[] = sprintf( __( 'from %s', 'settle-y-lyf' ), syl_money( $filters['price_min'], true ) );
	}
	if ( ! empty( $filters['price_max'] ) ) {
		/* translators: %s: amount */
		$parts[] = sprintf( __( 'up to %s', 'settle-y-lyf' ), syl_money( $filters['price_max'], true ) );
	}
	if ( ! empty( $filters['revenue_min'] ) ) {
		/* translators: %s: band */
		$parts[] = sprintf( __( 'revenue %s or more', 'settle-y-lyf' ), syl_band_label( $filters['revenue_min'], 'revenue' ) );
	}
	if ( ! empty( $filters['profit_min'] ) ) {
		/* translators: %s: band */
		$parts[] = sprintf( __( 'profit %s or more', 'settle-y-lyf' ), syl_band_label( $filters['profit_min'], 'profit' ) );
	}
	return $parts ? implode( ', ', $parts ) : __( 'All businesses', 'settle-y-lyf' );
}

/**
 * Whether a published listing matches filters (used for alerts).
 *
 * @param int   $listing_id Listing ID.
 * @param array $filters    Filters.
 * @return bool
 */
function syl_listing_matches( $listing_id, $filters ) {
	unset( $filters['sort'] );
	$args                   = syl_listing_query_args( $filters, 1, 1 );
	$args['post__in']       = array( (int) $listing_id );
	$args['fields']         = 'ids';
	$args['no_found_rows']  = true;
	$args['orderby']        = 'ID';
	$query                  = new WP_Query( $args );
	return in_array( (int) $listing_id, array_map( 'intval', $query->posts ), true );
}

/**
 * Save the current search for the logged-in user.
 */
function syl_handle_save_search() {
	syl_verify_nonce( 'syl_save_search' );
	$user_id = get_current_user_id();
	if ( ! $user_id ) {
		syl_redirect( syl_login_url( syl_back_url() ) );
	}
	$raw     = isset( $_POST['syl_filters'] ) ? (array) json_decode( wp_unslash( $_POST['syl_filters'] ), true ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- cleaned below.
	$filters = syl_clean_filters( $raw );
	unset( $filters['sort'] );
	global $wpdb;
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery
	$count = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . syl_table( 'searches' ) . ' WHERE user_id = %d', $user_id ) );
	if ( $count >= 20 ) {
		syl_form_error( __( 'You can keep up to 20 saved searches. Remove one first.', 'settle-y-lyf' ) );
		syl_redirect( syl_back_url() );
	}
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery
	$wpdb->insert(
		syl_table( 'searches' ),
		array(
			'user_id'    => $user_id,
			'name'       => mb_substr( syl_describe_filters( $filters ), 0, 190 ),
			'query'      => wp_json_encode( $filters ),
			'created_at' => syl_now(),
		)
	);
	if ( ! syl_user_has_role( 'syl_buyer', $user_id ) && ! syl_is_staff( $user_id ) ) {
		( new WP_User( $user_id ) )->add_role( 'syl_buyer' );
	}
	syl_redirect( syl_back_url(), 'search_saved' );
}
add_action( 'admin_post_syl_save_search', 'syl_handle_save_search' );

/**
 * Delete a saved search.
 */
function syl_handle_delete_search() {
	syl_verify_nonce( 'syl_delete_search' );
	global $wpdb;
	$id = isset( $_POST['syl_search_id'] ) ? absint( $_POST['syl_search_id'] ) : 0;
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery
	$wpdb->delete(
		syl_table( 'searches' ),
		array(
			'id'      => $id,
			'user_id' => get_current_user_id(),
		)
	);
	syl_redirect( syl_back_url(), 'search_deleted' );
}
add_action( 'admin_post_syl_delete_search', 'syl_handle_delete_search' );

/**
 * Saved searches of a user.
 *
 * @param int $user_id User ID.
 * @return array
 */
function syl_user_searches( $user_id ) {
	global $wpdb;
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery
	return $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . syl_table( 'searches' ) . ' WHERE user_id = %d ORDER BY id DESC', $user_id ) );
}

/**
 * Email buyers whose saved searches match a newly published listing.
 *
 * @param int $listing_id Listing ID.
 */
function syl_send_search_alerts( $listing_id ) {
	global $wpdb;
	if ( 'publish' !== get_post_status( $listing_id ) || get_post_meta( $listing_id, '_syl_alerts_sent', true ) ) {
		return;
	}
	update_post_meta( $listing_id, '_syl_alerts_sent', gmdate( 'c' ) );
	$seller = syl_listing_seller( $listing_id );
	$last   = 0;
	$sent   = array();
	do {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . syl_table( 'searches' ) . ' WHERE id > %d ORDER BY id ASC LIMIT 200', $last ) );
		foreach ( $rows as $row ) {
			$last = (int) $row->id;
			if ( (int) $row->user_id === $seller || isset( $sent[ $row->user_id ] ) ) {
				continue;
			}
			$filters = (array) json_decode( $row->query, true );
			if ( ! syl_listing_matches( $listing_id, syl_clean_filters( $filters ) ) ) {
				continue;
			}
			$user = get_userdata( $row->user_id );
			if ( ! $user ) {
				continue;
			}
			$sent[ $row->user_id ] = true;
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->update( syl_table( 'searches' ), array( 'last_sent' => syl_now() ), array( 'id' => $row->id ) );
			syl_event(
				'search_alert',
				syl_listing_payload( $listing_id ) + syl_user_payload( $user->ID ) + array( 'search_name' => $row->name ),
				array(
					array(
						$user->user_email,
						/* translators: %s: listing title */
						sprintf( __( 'New business for you: %s', 'settle-y-lyf' ), get_the_title( $listing_id ) ),
						sprintf(
							/* translators: 1: name, 2: search, 3: title, 4: price, 5: url, 6: dashboard */
							__( "Hello %1\$s,\n\nA new business matches your saved search \"%2\$s\".\n\n%3\$s\nAsking: %4\$s\n%5\$s\n\nManage your alerts: %6\$s", 'settle-y-lyf' ),
							esc_html( syl_user_name( $user->ID ) ),
							esc_html( $row->name ),
							esc_html( get_the_title( $listing_id ) ),
							esc_html( syl_listing_display( $listing_id, 'price' ) ),
							esc_url( get_permalink( $listing_id ) ),
							esc_url( syl_dashboard_url( 'searches' ) )
						),
					),
				)
			);
		}
	} while ( count( $rows ) === 200 );
}
add_action( 'syl_search_alerts', 'syl_send_search_alerts' );

/**
 * Listings that match a buyer's profile (budget, industries, cities).
 *
 * @param int $user_id User ID.
 * @param int $limit   Max.
 * @return WP_Post[]
 */
function syl_matched_listings( $user_id, $limit = 6 ) {
	$args       = syl_listing_query_args( array(), 1, $limit );
	$industries = array_filter( (array) get_user_meta( $user_id, 'syl_industries', true ) );
	$cities     = array_filter( (array) get_user_meta( $user_id, 'syl_cities', true ) );
	$max        = (int) get_user_meta( $user_id, 'syl_budget_max', true );
	$min        = (int) get_user_meta( $user_id, 'syl_budget_min', true );
	if ( $industries ) {
		$args['tax_query'][] = array(
			'taxonomy' => 'industry',
			'field'    => 'slug',
			'terms'    => $industries,
		);
	}
	if ( $cities ) {
		$args['tax_query'][] = array(
			'taxonomy' => 'business_location',
			'field'    => 'slug',
			'terms'    => $cities,
		);
	}
	if ( $max ) {
		// Include listings with no price yet ("on request") as well as those within budget.
		$args['meta_query'][] = array(
			'relation' => 'OR',
			array(
				'key'     => '_syl_price',
				'value'   => array( $min, $max ),
				'compare' => 'BETWEEN',
				'type'    => 'NUMERIC',
			),
			array(
				'key'   => '_syl_price',
				'value' => 0,
				'type'  => 'NUMERIC',
			),
		);
	}
	$args['author__not_in'] = array( $user_id );
	$query                  = new WP_Query( $args );
	return $query->posts;
}

/**
 * Saved (favourite) listings of a user.
 *
 * @param int $user_id User ID.
 * @return int[]
 */
function syl_saved_listing_ids( $user_id ) {
	return array_map( 'intval', array_filter( (array) get_user_meta( $user_id, 'syl_saved_listings', true ) ) );
}

/**
 * Save or unsave a listing.
 */
function syl_handle_toggle_saved() {
	syl_verify_nonce( 'syl_toggle_saved' );
	$user_id    = get_current_user_id();
	$listing_id = isset( $_POST['syl_listing_id'] ) ? absint( $_POST['syl_listing_id'] ) : 0;
	if ( ! $user_id ) {
		syl_redirect( syl_login_url( syl_back_url() ) );
	}
	if ( 'business_listing' !== get_post_type( $listing_id ) ) {
		syl_redirect( syl_back_url() );
	}
	$saved = syl_saved_listing_ids( $user_id );
	if ( in_array( $listing_id, $saved, true ) ) {
		$saved  = array_values( array_diff( $saved, array( $listing_id ) ) );
		$notice = 'unsaved';
	} else {
		$saved[] = $listing_id;
		$saved   = array_slice( array_unique( $saved ), -200 );
		$notice  = 'saved';
	}
	update_user_meta( $user_id, 'syl_saved_listings', $saved );
	syl_redirect( syl_back_url(), $notice );
}
add_action( 'admin_post_syl_toggle_saved', 'syl_handle_toggle_saved' );

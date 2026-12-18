<?php
/**
 * Buyer search & filtering on the listings archive.
 *
 * Query args (all optional):
 *   keyword, bm_industry (term slug), bm_location (term slug),
 *   min_price, max_price, min_cashflow, bm_status (available|sold|all),
 *   deal (deal type key), financing (1),
 *   sort (newest|price_asc|price_desc|cashflow_desc|revenue_desc).
 *
 * The buyer-requests archive supports keyword, bm_industry, bm_location,
 * buyer_type and budget (minimum budget the buyer can spend).
 *
 * @package BizMarket
 */

defined( 'ABSPATH' ) || exit;

/**
 * Read the current filter values from the request.
 *
 * @return array
 */
function bm_current_filters() {
	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- public, read-only search form.
	$get = wp_unslash( $_GET );
	// phpcs:enable

	$sorts = array( 'newest', 'price_asc', 'price_desc', 'cashflow_desc', 'revenue_desc' );

	$filters = array(
		'keyword'      => isset( $get['keyword'] ) ? sanitize_text_field( $get['keyword'] ) : '',
		'industry'     => isset( $get['bm_industry'] ) ? sanitize_title( $get['bm_industry'] ) : '',
		'location'     => isset( $get['bm_location'] ) ? sanitize_title( $get['bm_location'] ) : '',
		'min_price'    => isset( $get['min_price'] ) ? absint( $get['min_price'] ) : 0,
		'max_price'    => isset( $get['max_price'] ) ? absint( $get['max_price'] ) : 0,
		'min_cashflow' => isset( $get['min_cashflow'] ) ? absint( $get['min_cashflow'] ) : 0,
		'status'       => isset( $get['bm_status'] ) && in_array( $get['bm_status'], array( 'available', 'sold', 'all' ), true ) ? $get['bm_status'] : 'available',
		'financing'    => ! empty( $get['financing'] ) ? 1 : 0,
		'deal'         => isset( $get['deal'] ) && array_key_exists( $get['deal'], bm_deal_types() ) ? $get['deal'] : '',
		'buyer_type'   => isset( $get['buyer_type'] ) && array_key_exists( $get['buyer_type'], bm_buyer_types() ) ? $get['buyer_type'] : '',
		'budget'       => isset( $get['budget'] ) ? absint( $get['budget'] ) : 0,
		'sort'         => isset( $get['sort'] ) && in_array( $get['sort'], $sorts, true ) ? $get['sort'] : 'newest',
	);

	// On an industry/location archive, pre-select that term in the filters.
	if ( is_tax( 'industry' ) && ! $filters['industry'] ) {
		$filters['industry'] = get_queried_object()->slug;
	}
	if ( is_tax( 'business_location' ) && ! $filters['location'] ) {
		$filters['location'] = get_queried_object()->slug;
	}

	return $filters;
}

add_action( 'pre_get_posts', 'bm_filter_listings_query' );

/**
 * Apply filters to the main listings query.
 *
 * @param WP_Query $q Query.
 */
function bm_filter_listings_query( $q ) {
	if ( is_admin() || ! $q->is_main_query() ) {
		return;
	}
	if ( $q->is_post_type_archive( 'buyer_request' ) ) {
		bm_filter_buyer_requests_query( $q );
		return;
	}
	if ( ! $q->is_post_type_archive( 'business_listing' ) && ! $q->is_tax( array( 'industry', 'business_location' ) ) ) {
		return;
	}

	$f = bm_current_filters();

	$q->set( 'post_type', 'business_listing' );
	$q->set( 'posts_per_page', (int) bm_setting( 'per_page', 12 ) );

	if ( '' !== $f['keyword'] ) {
		$q->set( 's', $f['keyword'] );
	}

	$tax_query = (array) $q->get( 'tax_query' );
	if ( $f['industry'] && ! $q->is_tax( 'industry' ) ) {
		$tax_query[] = array(
			'taxonomy' => 'industry',
			'field'    => 'slug',
			'terms'    => $f['industry'],
		);
	}
	if ( $f['location'] && ! $q->is_tax( 'business_location' ) ) {
		$tax_query[] = array(
			'taxonomy' => 'business_location',
			'field'    => 'slug',
			'terms'    => $f['location'],
		);
	}
	if ( $tax_query ) {
		$q->set( 'tax_query', $tax_query );
	}

	$meta_query = array( 'relation' => 'AND' );

	if ( 'available' === $f['status'] ) {
		$meta_query['status'] = array(
			'key'     => '_bm_listing_status',
			'value'   => array( 'active', 'under_offer' ),
			'compare' => 'IN',
		);
	} elseif ( 'sold' === $f['status'] ) {
		$meta_query['status'] = array(
			'key'   => '_bm_listing_status',
			'value' => 'sold',
		);
	}

	if ( $f['min_price'] ) {
		$meta_query[] = array(
			'key'     => '_bm_asking_price',
			'value'   => $f['min_price'],
			'compare' => '>=',
			'type'    => 'NUMERIC',
		);
	}
	if ( $f['max_price'] ) {
		$meta_query[] = array(
			'key'     => '_bm_asking_price',
			'value'   => $f['max_price'],
			'compare' => '<=',
			'type'    => 'NUMERIC',
		);
	}
	if ( $f['min_cashflow'] ) {
		$meta_query[] = array(
			'key'     => '_bm_cash_flow',
			'value'   => $f['min_cashflow'],
			'compare' => '>=',
			'type'    => 'NUMERIC',
		);
	}
	if ( $f['deal'] ) {
		$meta_query[] = array(
			'key'   => '_bm_deal_type',
			'value' => $f['deal'],
		);
	}
	if ( $f['financing'] ) {
		$meta_query[] = array(
			'key'   => '_bm_seller_financing',
			'value' => '1',
		);
	}

	$sort_keys = array(
		'price_asc'    => array( '_bm_asking_price', 'ASC' ),
		'price_desc'   => array( '_bm_asking_price', 'DESC' ),
		'cashflow_desc' => array( '_bm_cash_flow', 'DESC' ),
		'revenue_desc' => array( '_bm_gross_revenue', 'DESC' ),
	);
	if ( isset( $sort_keys[ $f['sort'] ] ) ) {
		list( $key, $order ) = $sort_keys[ $f['sort'] ];
		$meta_query['sort_clause'] = array(
			'key'     => $key,
			'compare' => 'EXISTS',
			'type'    => 'NUMERIC',
		);
		$q->set( 'orderby', array( 'sort_clause' => $order, 'date' => 'DESC' ) );
	} else {
		$q->set( 'orderby', 'date' );
		$q->set( 'order', 'DESC' );
	}

	if ( count( $meta_query ) > 1 ) {
		$q->set( 'meta_query', $meta_query );
	}
}

/**
 * Apply filters to the buyer requests archive.
 *
 * @param WP_Query $q Query.
 */
function bm_filter_buyer_requests_query( $q ) {
	$f = bm_current_filters();
	$q->set( 'posts_per_page', (int) bm_setting( 'per_page', 12 ) );
	if ( '' !== $f['keyword'] ) {
		$q->set( 's', $f['keyword'] );
	}
	$tax_query = array();
	foreach ( array( 'industry' => 'industry', 'location' => 'business_location' ) as $key => $taxonomy ) {
		if ( $f[ $key ] ) {
			$tax_query[] = array(
				'taxonomy' => $taxonomy,
				'field'    => 'slug',
				'terms'    => $f[ $key ],
			);
		}
	}
	if ( $tax_query ) {
		$q->set( 'tax_query', $tax_query );
	}
	$meta_query = array(
		array(
			'key'     => '_bm_listing_status',
			'value'   => 'sold',
			'compare' => '!=',
		),
	);
	if ( $f['buyer_type'] ) {
		$meta_query[] = array(
			'key'   => '_bm_buyer_type',
			'value' => $f['buyer_type'],
		);
	}
	if ( $f['budget'] ) {
		$meta_query[] = array(
			'key'     => '_bm_budget_max',
			'value'   => $f['budget'],
			'compare' => '>=',
			'type'    => 'NUMERIC',
		);
	}
	$q->set( 'meta_query', $meta_query );
}

/**
 * Price range options used by search forms.
 *
 * @return array value => label
 */
function bm_price_options() {
	return bm_amount_steps( 'price' );
}

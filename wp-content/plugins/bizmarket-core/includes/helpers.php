<?php
/**
 * Template helpers used by the plugin and by themes.
 *
 * @package BizMarket
 */

defined( 'ABSPATH' ) || exit;

/**
 * Default plugin settings.
 *
 * @return array
 */
function bm_default_settings() {
	return array(
		'currency_symbol'  => '₹',
		'number_format'    => 'indian',
		'notify_email'     => '',
		'require_approval' => 1,
		'per_page'         => 12,
	);
}

/**
 * Read a plugin setting.
 *
 * @param string $key     Setting key.
 * @param mixed  $default Fallback.
 * @return mixed
 */
function bm_setting( $key, $default = null ) {
	$settings = wp_parse_args( (array) get_option( 'bm_settings', array() ), bm_default_settings() );
	return array_key_exists( $key, $settings ) ? $settings[ $key ] : $default;
}

/**
 * Read a listing field value.
 *
 * @param string   $key     Field key (without prefix).
 * @param int|null $post_id Listing ID, defaults to current post.
 * @return mixed
 */
function bm_get( $key, $post_id = null ) {
	$post_id = $post_id ? $post_id : get_the_ID();
	$fields  = bm_fields( get_post_type( $post_id ) );
	$value   = get_post_meta( $post_id, '_bm_' . $key, true );
	if ( '' === $value && isset( $fields[ $key ]['default'] ) ) {
		$value = $fields[ $key ]['default'];
	}
	return $value;
}

/**
 * Group digits the Indian way: 1,25,00,000.
 *
 * @param float $amount Amount.
 * @return string
 */
function bm_indian_number( $amount ) {
	$int = (string) (int) round( abs( $amount ) );
	if ( strlen( $int ) <= 3 ) {
		return $int;
	}
	$last3 = substr( $int, -3 );
	$rest  = substr( $int, 0, -3 );
	$rest  = preg_replace( '/\B(?=(\d{2})+(?!\d))/', ',', $rest );
	return $rest . ',' . $last3;
}

/**
 * Trim trailing zeros from a decimal: "2.50" → "2.5", "3.00" → "3".
 *
 * @param float $value    Value.
 * @param int   $decimals Max decimals.
 * @return string
 */
function bm_trim_decimal( $value, $decimals = 2 ) {
	return rtrim( rtrim( number_format( $value, $decimals, '.', '' ), '0' ), '.' );
}

/**
 * Format a money amount.
 *
 * With the "indian" number format, compact values use lakh (L) and crore (Cr):
 * ₹45 L, ₹2.5 Cr. Full values use Indian digit grouping: ₹1,25,00,000.
 *
 * @param mixed $amount  Amount.
 * @param bool  $compact Use compact notation.
 * @return string
 */
function bm_money( $amount, $compact = false ) {
	$amount = (float) $amount;
	$symbol = bm_setting( 'currency_symbol', '₹' );
	if ( $amount <= 0 ) {
		return __( 'Not disclosed', 'bizmarket' );
	}

	if ( 'indian' === bm_setting( 'number_format', 'indian' ) ) {
		if ( $compact ) {
			if ( $amount >= 10000000 ) {
				return $symbol . bm_trim_decimal( $amount / 10000000 ) . ' Cr';
			}
			if ( $amount >= 100000 ) {
				return $symbol . bm_trim_decimal( $amount / 100000 ) . ' L';
			}
			if ( $amount >= 1000 ) {
				return $symbol . bm_trim_decimal( $amount / 1000, 1 ) . 'K';
			}
		}
		return $symbol . bm_indian_number( $amount );
	}

	if ( $compact ) {
		if ( $amount >= 1000000000 ) {
			return $symbol . bm_trim_decimal( $amount / 1000000000 ) . 'B';
		}
		if ( $amount >= 1000000 ) {
			return $symbol . bm_trim_decimal( $amount / 1000000 ) . 'M';
		}
		if ( $amount >= 1000 ) {
			return $symbol . number_format_i18n( round( $amount / 1000 ) ) . 'K';
		}
	}
	return $symbol . number_format_i18n( $amount );
}

/**
 * Price steps for search filters, in the configured number system.
 *
 * @param string $kind "price" or "earnings".
 * @return array value => label
 */
function bm_amount_steps( $kind = 'price' ) {
	$indian = 'indian' === bm_setting( 'number_format', 'indian' );
	if ( 'earnings' === $kind ) {
		$steps = $indian
			? array( 500000, 1000000, 2500000, 5000000, 10000000, 50000000 )
			: array( 50000, 100000, 250000, 500000, 1000000, 5000000 );
	} else {
		$steps = $indian
			? array( 1000000, 2500000, 5000000, 10000000, 25000000, 50000000, 100000000, 250000000, 500000000, 1000000000 )
			: array( 50000, 100000, 250000, 500000, 1000000, 2500000, 5000000, 10000000, 25000000 );
	}
	$out = array();
	foreach ( $steps as $step ) {
		$out[ $step ] = bm_money( $step, true );
	}
	return $out;
}

/**
 * Deal structures a seller can offer.
 *
 * @return array
 */
function bm_deal_types() {
	return array(
		'full_sale'  => __( 'Full acquisition', 'bizmarket' ),
		'majority'   => __( 'Majority stake', 'bizmarket' ),
		'minority'   => __( 'Minority stake / investment', 'bizmarket' ),
		'franchise'  => __( 'Franchise resale', 'bizmarket' ),
		'asset_sale' => __( 'Asset sale', 'bizmarket' ),
	);
}

/**
 * Buyer / investor profile types.
 *
 * @return array
 */
function bm_buyer_types() {
	return array(
		'individual' => __( 'Individual / entrepreneur', 'bizmarket' ),
		'strategic'  => __( 'Strategic acquirer (company)', 'bizmarket' ),
		'hni'        => __( 'HNI / family office', 'bizmarket' ),
		'fund'       => __( 'PE / VC fund', 'bizmarket' ),
	);
}

/**
 * Listing status options.
 *
 * @return array
 */
function bm_statuses() {
	return array(
		'active'      => __( 'Available', 'bizmarket' ),
		'under_offer' => __( 'Under Offer', 'bizmarket' ),
		'sold'        => __( 'Sold', 'bizmarket' ),
	);
}

/**
 * Human label for a listing status.
 *
 * @param string $status Status key.
 * @return string
 */
function bm_status_label( $status ) {
	$statuses = bm_statuses();
	return isset( $statuses[ $status ] ) ? $statuses[ $status ] : $statuses['active'];
}

/**
 * Price-to-cash-flow multiple, e.g. "2.8x".
 *
 * @param int|null $post_id Listing ID.
 * @return string Empty when not computable.
 */
function bm_multiple( $post_id = null ) {
	$price = (float) bm_get( 'asking_price', $post_id );
	$cash  = (float) bm_get( 'cash_flow', $post_id );
	if ( $price <= 0 || $cash <= 0 ) {
		return '';
	}
	return number_format_i18n( $price / $cash, 1 ) . 'x';
}

/**
 * URL of a marketplace page ("submit" or "dashboard").
 *
 * @param string $key  Page key.
 * @param array  $args Optional query args.
 * @return string
 */
function bm_page_url( $key, $args = array() ) {
	$pages = get_option( 'bm_pages', array() );
	$url   = ! empty( $pages[ $key ] ) ? get_permalink( $pages[ $key ] ) : home_url( '/' );
	return $args ? add_query_arg( $args, $url ) : $url;
}

/**
 * URL of the listings archive.
 *
 * @return string
 */
function bm_archive_url() {
	$url = get_post_type_archive_link( 'business_listing' );
	return $url ? $url : home_url( '/' );
}

/**
 * IDs of listings the current user saved.
 *
 * @param int $user_id User ID.
 * @return int[]
 */
function bm_saved_ids( $user_id = 0 ) {
	$user_id = $user_id ? $user_id : get_current_user_id();
	if ( ! $user_id ) {
		return array();
	}
	$ids = get_user_meta( $user_id, 'bm_saved_listings', true );
	return is_array( $ids ) ? array_values( array_map( 'absint', $ids ) ) : array();
}

/**
 * Whether the current user saved a listing.
 *
 * @param int $post_id Listing ID.
 * @return bool
 */
function bm_is_saved( $post_id ) {
	return in_array( (int) $post_id, bm_saved_ids(), true );
}

/**
 * Primary term name of a listing for a taxonomy.
 *
 * @param string   $taxonomy Taxonomy.
 * @param int|null $post_id  Listing ID.
 * @return WP_Term|null
 */
function bm_primary_term( $taxonomy, $post_id = null ) {
	$terms = get_the_terms( $post_id ? $post_id : get_the_ID(), $taxonomy );
	return ( $terms && ! is_wp_error( $terms ) ) ? $terms[0] : null;
}

/**
 * Count of buyer inquiries for a listing.
 *
 * @param int $post_id Listing ID.
 * @return int
 */
function bm_inquiry_count( $post_id ) {
	$q = new WP_Query(
		array(
			'post_type'      => 'bm_inquiry',
			'post_status'    => 'any',
			'fields'         => 'ids',
			'posts_per_page' => 1,
			'no_found_rows'  => false,
			'meta_key'       => '_bm_listing_id', // phpcs:ignore WordPress.DB.SlowDBQuery
			'meta_value'     => (int) $post_id, // phpcs:ignore WordPress.DB.SlowDBQuery
		)
	);
	return (int) $q->found_posts;
}

/**
 * Print a notice based on the bm_notice query arg.
 */
function bm_notice() {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display only, mapped to fixed strings.
	$key      = isset( $_GET['bm_notice'] ) ? sanitize_key( wp_unslash( $_GET['bm_notice'] ) ) : '';
	$messages = array(
		'submitted'     => array( 'success', __( 'Thanks! Your listing was submitted and will go live once our team reviews it.', 'bizmarket' ) ),
		'published'     => array( 'success', __( 'Your listing is live.', 'bizmarket' ) ),
		'updated'       => array( 'success', __( 'Your listing was updated.', 'bizmarket' ) ),
		'inquiry_sent'  => array( 'success', __( 'Your message was sent. The owner of this listing will contact you directly.', 'bizmarket' ) ),
		'inquiry_error' => array( 'error', __( 'Please complete all required fields with a valid email address and accept the confidentiality terms.', 'bizmarket' ) ),
		'slow_down'     => array( 'error', __( 'You just sent an inquiry. Please wait a minute before sending another.', 'bizmarket' ) ),
		'saved'         => array( 'success', __( 'Listing saved to your dashboard.', 'bizmarket' ) ),
		'unsaved'       => array( 'info', __( 'Listing removed from your saved list.', 'bizmarket' ) ),
		'status'        => array( 'success', __( 'Listing status updated.', 'bizmarket' ) ),
		'request_live'  => array( 'success', __( 'Your acquisition request is live. Sellers can now contact you.', 'bizmarket' ) ),
		'request_sent'  => array( 'success', __( 'Thanks! Your acquisition request will go live once our team reviews it.', 'bizmarket' ) ),
		'advisor_sent'  => array( 'success', __( 'Thank you. An advisor will get back to you within one business day.', 'bizmarket' ) ),
		'advisor_error' => array( 'error', __( 'Please enter your name, a valid email address and a short message.', 'bizmarket' ) ),
	);
	if ( isset( $messages[ $key ] ) ) {
		printf(
			'<div class="bm-notice bm-notice--%1$s" role="status">%2$s</div>',
			esc_attr( $messages[ $key ][0] ),
			esc_html( $messages[ $key ][1] )
		);
	}
}

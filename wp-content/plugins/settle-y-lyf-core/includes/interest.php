<?php
/**
 * "I'm interested": visitors tell us about a business without an account. Each one becomes a lead
 * of the type "Listing enquiry" with the business attached. Buyers who ask for the NDA count too.
 *
 * @package SettleYLyf
 */

defined( 'ABSPATH' ) || exit;

/**
 * Leads for a listing, newest first.
 *
 * @param int $listing_id Listing.
 * @return object[]
 */
function syl_listing_leads( $listing_id ) {
	global $wpdb;
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery
	return $wpdb->get_results( $wpdb->prepare( 'SELECT id, created_at, status, name, phone, email, user_id, message FROM ' . syl_table( 'leads' ) . " WHERE listing_id = %d AND type = 'listing_enquiry' ORDER BY id DESC LIMIT 1000", $listing_id ) );
}

/**
 * How many different people showed interest: the form and NDA requests together, each person once.
 *
 * @param int $listing_id Listing.
 * @return int
 */
function syl_interest_count( $listing_id ) {
	static $cache = array();
	if ( ! isset( $cache[ $listing_id ] ) ) {
		$people = array();
		foreach ( syl_listing_leads( $listing_id ) as $lead ) {
			$people[ $lead->user_id ? 'u' . $lead->user_id : ( $lead->phone ? $lead->phone : strtolower( $lead->email ) ) ] = 1;
		}
		foreach ( syl_query_ndas( array( 'listing_id' => (int) $listing_id ), 1000 ) as $nda ) {
			$people[ 'u' . $nda->buyer_id ] = 1;
		}
		$cache[ $listing_id ] = count( $people );
	}
	return $cache[ $listing_id ];
}

/**
 * "3 people interested", or '' when nobody is yet.
 *
 * @param int $listing_id Listing.
 * @return string
 */
function syl_interest_text( $listing_id ) {
	$count = syl_interest_count( $listing_id );
	/* translators: %s: number of people */
	return $count ? sprintf( _n( '%s person interested', '%s people interested', $count, 'settle-y-lyf' ), number_format_i18n( $count ) ) : '';
}

/**
 * Email for the seller when somebody is interested. It does not say who: our team speaks to them first.
 *
 * @param int $listing_id Listing.
 * @return array|null [ to, subject, body ]
 */
function syl_interest_seller_email( $listing_id ) {
	$seller = syl_listing_seller( $listing_id );
	$user   = $seller && ! syl_is_staff( $seller ) ? get_userdata( $seller ) : null;
	if ( ! $user || syl_is_sample( $listing_id ) ) {
		return null;
	}
	return array(
		$user->user_email,
		/* translators: %s: listing ref */
		sprintf( __( 'Someone is interested in your business (%s)', 'settle-y-lyf' ), syl_listing_ref( $listing_id ) ),
		sprintf(
			/* translators: 1: name, 2: listing title, 3: dashboard */
			__( "Hello %1\$s,\n\nA buyer showed interest in \"%2\$s\". Our team will speak to them first and tell you more. Your business name has not been shared.\n\nYour listings: %3\$s", 'settle-y-lyf' ),
			esc_html( syl_user_name( $seller ) ),
			esc_html( get_the_title( $listing_id ) ),
			esc_url( syl_dashboard_url( 'listings' ) )
		),
	);
}

/**
 * The form on a listing page, with WhatsApp when a number is set.
 *
 * @param int $listing_id Listing.
 * @return string HTML.
 */
function syl_interest_form( $listing_id ) {
	$sample = syl_is_sample( $listing_id );
	$html   = syl_shortcode_lead_form(
		array(
			'type'    => 'listing_enquiry',
			'title'   => $sample ? __( 'Want a business like this?', 'settle-y-lyf' ) : __( 'Interested in this business?', 'settle-y-lyf' ),
			'intro'   => $sample ? __( 'This one is a sample. Leave your number and an advisor will talk to you about what you want to buy.', 'settle-y-lyf' ) : __( 'Leave your number. An advisor will call you about it. You do not need an account.', 'settle-y-lyf' ),
			'button'  => __( 'I’m interested', 'settle-y-lyf' ),
			'listing' => $listing_id,
			'fields'  => 'message',
		)
	);
	$number = syl_setting( 'company_whatsapp' );
	if ( $number ) {
		/* translators: 1: title, 2: ref */
		$url   = syl_whatsapp_link( $number, sprintf( __( 'Hello, I am interested in "%1$s" (%2$s).', 'settle-y-lyf' ), get_the_title( $listing_id ), syl_listing_ref( $listing_id ) ) );
		$html .= '<p class="syl-interest__wa"><a class="syl-btn syl-btn--ghost syl-btn--block" href="' . esc_url( $url ) . '" target="_blank" rel="noopener">' . esc_html__( 'Ask on WhatsApp', 'settle-y-lyf' ) . '</a></p>';
	}
	return $html;
}

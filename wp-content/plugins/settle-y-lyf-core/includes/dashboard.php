<?php
/**
 * Front-end dashboard ([syl_dashboard]): one page with views per role.
 *
 * @package SettleYLyf
 */

defined( 'ABSPATH' ) || exit;

/**
 * Views the user can open, in menu order. Hidden views are reachable by link but not in the menu.
 *
 * @param int $user_id User ID.
 * @return array key => [ label, in_menu ]
 */
function syl_dashboard_views( $user_id ) {
	$roles  = syl_user_member_roles( $user_id );
	$staff  = syl_is_staff( $user_id );
	$seller = $staff || in_array( 'syl_seller', $roles, true );
	$buyer  = $staff || in_array( 'syl_buyer', $roles, true );

	$views = array( 'overview' => array( __( 'Overview', 'settle-y-lyf' ), true ) );
	if ( $seller ) {
		$views['listings'] = array( __( 'My listings', 'settle-y-lyf' ), true );
		$views['requests'] = array( __( 'NDA requests', 'settle-y-lyf' ), true );
		$views['edit']     = array( __( 'Edit listing', 'settle-y-lyf' ), false );
	}
	if ( $buyer ) {
		$views['saved']    = array( __( 'Saved and matched', 'settle-y-lyf' ), true );
		$views['searches'] = array( __( 'Search alerts', 'settle-y-lyf' ), true );
	}
	if ( $seller || $buyer || syl_query_ndas( array( 'buyer_id' => $user_id ), 1 ) ) {
		$views['dealrooms'] = array( __( 'Deal rooms', 'settle-y-lyf' ), true );
	}
	$views['dealroom']  = array( __( 'Deal room', 'settle-y-lyf' ), false );
	$views['nda']       = array( __( 'Sign NDA', 'settle-y-lyf' ), false );
	$views['doc']       = array( __( 'Document', 'settle-y-lyf' ), false );
	$views['documents'] = array( __( 'Documents', 'settle-y-lyf' ), true );
	$views['profile']   = array( __( 'Profile', 'settle-y-lyf' ), true );
	$views['privacy']   = array( __( 'Privacy', 'settle-y-lyf' ), true );
	return apply_filters( 'syl_dashboard_views', $views, $user_id );
}

/**
 * Render the dashboard.
 *
 * @return string
 */
function syl_render_dashboard() {
	syl_no_cache();
	if ( ! is_user_logged_in() ) {
		return syl_render(
			'login-form.php',
			array(
				'redirect' => syl_current_url(),
				'intro'    => __( 'Log in to see your dashboard.', 'settle-y-lyf' ),
			)
		);
	}
	$user_id = get_current_user_id();
	if ( syl_needs_onboarding( $user_id ) ) {
		return syl_render( 'onboarding.php', array( 'user_id' => $user_id ) );
	}
	$views = syl_dashboard_views( $user_id );
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- view routing only.
	$view = isset( $_GET['view'] ) ? sanitize_key( wp_unslash( $_GET['view'] ) ) : 'overview';
	if ( ! isset( $views[ $view ] ) ) {
		$view = 'overview';
	}
	$content = syl_render( 'dashboard/' . $view . '.php', array( 'user_id' => $user_id ) );
	$content = apply_filters( 'syl_dashboard_content', $content, $view, $user_id );
	return syl_render(
		'dashboard/layout.php',
		array(
			'user_id' => $user_id,
			'views'   => $views,
			'current' => $view,
			'content' => $content,
		)
	);
}

/**
 * Dashboard numbers for a seller.
 *
 * @param int $user_id User ID.
 * @return array
 */
function syl_seller_stats( $user_id ) {
	$listings = syl_seller_listings( $user_id );
	$ids      = wp_list_pluck( $listings, 'ID' );
	$stats    = array(
		'listings' => count( $listings ),
		'live'     => count( wp_list_filter( $listings, array( 'post_status' => 'publish' ) ) ),
		'views'    => 0,
		'requests' => 0,
		'pending'  => 0,
		'signed'   => 0,
		'offers'   => 0,
	);
	foreach ( $ids as $id ) {
		$stats['views']    += (int) get_post_meta( $id, '_syl_views', true );
		$stats['requests'] += syl_interest_count( $id );
	}
	if ( $ids ) {
		foreach ( syl_query_ndas( array( 'listing_id' => array_map( 'intval', $ids ) ), 1000 ) as $nda ) {
			if ( 'requested' === $nda->status ) {
				$stats['pending']++;
			}
			if ( 'signed' === $nda->status ) {
				$stats['signed']++;
			}
		}
		foreach ( $ids as $id ) {
			foreach ( syl_listing_offers( $id ) as $offer ) {
				if ( 'open' === $offer->status ) {
					$stats['offers']++;
				}
			}
		}
	}
	return $stats;
}

/**
 * Status label and tone for a listing in the seller's dashboard.
 *
 * @param WP_Post $post Listing.
 * @return array [ label, tone ]
 */
function syl_listing_state( $post ) {
	if ( 'publish' === $post->post_status ) {
		$sale = syl_sale_status( $post->ID );
		if ( 'sold' === $sale ) {
			return array( __( 'Sold', 'settle-y-lyf' ), 'muted' );
		}
		if ( 'under_offer' === $sale ) {
			return array( __( 'Live – under offer', 'settle-y-lyf' ), 'info' );
		}
		return array( __( 'Live', 'settle-y-lyf' ), 'success' );
	}
	if ( get_post_meta( $post->ID, '_syl_payment_due', true ) ) {
		return array( __( 'Waiting for payment', 'settle-y-lyf' ), 'warning' );
	}
	if ( 'pending' === $post->post_status ) {
		return array( __( 'In review', 'settle-y-lyf' ), 'warning' );
	}
	return array( __( 'Draft', 'settle-y-lyf' ), 'muted' );
}

/**
 * A small POST form with a single button.
 *
 * @param string $action  admin-post action (also the nonce action).
 * @param array  $fields  Hidden fields.
 * @param string $label   Button label.
 * @param string $class   Button class.
 * @param string $confirm Confirmation text (optional).
 * @return string
 */
function syl_button_form( $action, $fields, $label, $class = 'syl-btn syl-btn--small', $confirm = '' ) {
	$html  = '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="syl-inline-form"' . ( $confirm ? ' data-syl-confirm="' . esc_attr( $confirm ) . '"' : '' ) . '>';
	$html .= wp_nonce_field( $action, '_syl_nonce', true, false );
	$html .= '<input type="hidden" name="action" value="' . esc_attr( $action ) . '">';
	foreach ( $fields as $name => $value ) {
		$html .= '<input type="hidden" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '">';
	}
	$html .= '<button type="submit" class="' . esc_attr( $class ) . '">' . esc_html( $label ) . '</button></form>';
	return $html;
}

/**
 * Human-readable size.
 *
 * @param int $bytes Bytes.
 * @return string
 */
function syl_file_size( $bytes ) {
	return size_format( (int) $bytes, $bytes > MB_IN_BYTES ? 1 : 0 );
}

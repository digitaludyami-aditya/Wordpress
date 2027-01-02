<?php
/**
 * Shortcodes. Drop them into Elementor's Shortcode widget, the block editor or any theme.
 *
 * @package SettleYLyf
 */

defined( 'ABSPATH' ) || exit;

/**
 * Register shortcodes.
 */
function syl_register_shortcodes() {
	$codes = array(
		'syl_listings'            => 'syl_shortcode_listings',
		'syl_listing_grid'        => 'syl_shortcode_listing_grid',
		'syl_search_bar'          => 'syl_shortcode_search_bar',
		'syl_industries'          => 'syl_shortcode_industries',
		'syl_cities'              => 'syl_shortcode_cities',
		'syl_stats'               => 'syl_shortcode_stats',
		'syl_valuation_estimator' => 'syl_shortcode_valuation',
		'syl_register'            => 'syl_shortcode_register',
		'syl_login'               => 'syl_shortcode_login',
		'syl_dashboard'           => 'syl_shortcode_dashboard',
		'syl_sell'                => 'syl_shortcode_sell',
		'syl_lead_form'           => 'syl_shortcode_lead_form',
		'syl_company_details'     => 'syl_shortcode_company',
		'syl_pricing'             => 'syl_shortcode_pricing',
		'syl_account_links'       => 'syl_shortcode_account_links',
	);
	foreach ( $codes as $tag => $callback ) {
		add_shortcode( $tag, $callback );
	}
}
add_action( 'init', 'syl_register_shortcodes' );

/**
 * [syl_listings industry="" city="" per_page="12" search="yes"] Search form, results, pagination and "save this search".
 *
 * @param array $atts Attributes.
 * @return string
 */
function syl_shortcode_listings( $atts = array() ) {
	syl_use_assets();
	$atts    = shortcode_atts(
		array(
			'industry' => '',
			'city'     => '',
			'per_page' => 0,
			'search'   => 'yes',
		),
		$atts,
		'syl_listings'
	);
	$fixed   = array_filter(
		array(
			'industry' => $atts['industry'],
			'city'     => $atts['city'],
		)
	);
	$filters = syl_current_filters( $fixed );
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- pagination.
	$paged = isset( $_GET['pg'] ) ? max( 1, absint( $_GET['pg'] ) ) : 1;
	$query = new WP_Query( syl_listing_query_args( $filters, $paged, (int) $atts['per_page'] ) );
	return syl_render(
		'listings.php',
		array(
			'query'       => $query,
			'filters'     => $filters,
			'fixed'       => $fixed,
			'paged'       => $paged,
			'show_search' => 'no' !== $atts['search'],
		)
	);
}

/**
 * [syl_listing_grid count="6" industry="" city="" featured="no"] A simple grid for the home page.
 *
 * @param array $atts Attributes.
 * @return string
 */
function syl_shortcode_listing_grid( $atts = array() ) {
	syl_use_assets();
	$atts    = shortcode_atts(
		array(
			'count'    => 6,
			'industry' => '',
			'city'     => '',
			'featured' => 'no',
		),
		$atts,
		'syl_listing_grid'
	);
	$filters = syl_clean_filters(
		array(
			'industry' => $atts['industry'],
			'city'     => $atts['city'],
		)
	);
	$args    = syl_listing_query_args( $filters, 1, max( 1, min( 24, (int) $atts['count'] ) ) );
	$args['no_found_rows'] = true;
	if ( 'yes' === $atts['featured'] ) {
		$args['meta_query'][] = array(
			'key'   => '_syl_featured',
			'value' => 1,
		);
	}
	$query = new WP_Query( $args );
	if ( ! $query->have_posts() ) {
		return '<p class="syl-empty">' . esc_html__( 'New businesses are added every week. Check back soon.', 'settle-y-lyf' ) . '</p>';
	}
	$html = '<div class="syl syl-grid">';
	foreach ( $query->posts as $post ) {
		$html .= syl_render( 'listing-card.php', array( 'listing_id' => $post->ID ) );
	}
	return $html . '</div>';
}

/**
 * [syl_search_bar] Compact search for the hero section; submits to the listings page.
 *
 * @return string
 */
function syl_shortcode_search_bar() {
	syl_use_assets();
	return syl_render( 'search-bar.php', array() );
}

/**
 * [syl_industries count="12" counts="yes"] Industry tiles linking to their pages.
 *
 * @param array $atts Attributes.
 * @return string
 */
function syl_shortcode_industries( $atts = array() ) {
	return syl_term_tiles( 'industry', $atts, 'syl_industries' );
}

/**
 * [syl_cities count="12" counts="yes"] City tiles linking to "Businesses for sale in …".
 *
 * @param array $atts Attributes.
 * @return string
 */
function syl_shortcode_cities( $atts = array() ) {
	return syl_term_tiles( 'business_location', $atts, 'syl_cities' );
}

/**
 * Term tiles.
 *
 * @param string $taxonomy Taxonomy.
 * @param array  $atts     Attributes.
 * @param string $tag      Shortcode.
 * @return string
 */
function syl_term_tiles( $taxonomy, $atts, $tag ) {
	syl_use_assets();
	$atts  = shortcode_atts(
		array(
			'count'  => 12,
			'counts' => 'yes',
			'empty'  => 'yes',
		),
		$atts,
		$tag
	);
	$terms = get_terms(
		array(
			'taxonomy'   => $taxonomy,
			'hide_empty' => 'no' === $atts['empty'],
			'number'     => max( 1, (int) $atts['count'] ),
			'orderby'    => 'count',
			'order'      => 'DESC',
		)
	);
	if ( is_wp_error( $terms ) || ! $terms ) {
		return '';
	}
	$html = '<ul class="syl syl-tiles">';
	foreach ( $terms as $term ) {
		$html .= '<li><a class="syl-tile" href="' . esc_url( get_term_link( $term ) ) . '"><span class="syl-tile__name">' . esc_html( $term->name ) . '</span>';
		if ( 'yes' === $atts['counts'] && $term->count > 0 ) {
			/* translators: %d: number of listings */
			$html .= '<span class="syl-tile__count">' . esc_html( sprintf( _n( '%d business', '%d businesses', $term->count, 'settle-y-lyf' ), $term->count ) ) . '</span>';
		}
		$html .= '</a></li>';
	}
	return $html . '</ul>';
}

/**
 * [syl_stats] Real numbers only: live listings, registered buyers, signed NDAs, plus deals closed and
 * businesses valued if you enter them in Settings (left out when empty).
 *
 * @return string
 */
function syl_shortcode_stats() {
	syl_use_assets();
	$stats = get_transient( 'syl_stats' );
	if ( false === $stats ) {
		global $wpdb;
		$listings = max( 0, (int) wp_count_posts( 'business_listing' )->publish - count( syl_sample_ids() ) );
		$buyers   = count_users();
		$buyers   = isset( $buyers['avail_roles']['syl_buyer'] ) ? (int) $buyers['avail_roles']['syl_buyer'] : 0;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$ndas  = (int) $wpdb->get_var( 'SELECT COUNT(*) FROM ' . syl_table( 'ndas' ) . " WHERE status = 'signed'" );
		$stats = array(
			'listings' => $listings,
			'buyers'   => $buyers,
			'ndas'     => $ndas,
		);
		set_transient( 'syl_stats', $stats, HOUR_IN_SECONDS );
	}
	$items = array(
		array( $stats['listings'], __( 'Businesses for sale', 'settle-y-lyf' ) ),
		array( $stats['buyers'], __( 'Registered buyers', 'settle-y-lyf' ) ),
		array( $stats['ndas'], __( 'NDAs signed', 'settle-y-lyf' ) ),
	);
	if ( '' !== (string) syl_setting( 'stat_deals_closed' ) ) {
		$items[] = array( (int) syl_setting( 'stat_deals_closed' ), __( 'Deals closed', 'settle-y-lyf' ) );
	}
	if ( '' !== (string) syl_setting( 'stat_valued' ) ) {
		$items[] = array( (int) syl_setting( 'stat_valued' ), __( 'Businesses valued', 'settle-y-lyf' ) );
	}
	$html = '<dl class="syl syl-stats">';
	foreach ( $items as $item ) {
		$html .= '<div class="syl-stat"><dt>' . esc_html( $item[1] ) . '</dt><dd>' . esc_html( number_format_i18n( $item[0] ) ) . '</dd></div>';
	}
	return $html . '</dl>';
}

/**
 * [syl_valuation_estimator]
 *
 * @return string
 */
function syl_shortcode_valuation() {
	syl_use_assets();
	$input  = syl_estimator_input();
	$result = $input ? syl_estimate_value( $input ) : null;
	return syl_render(
		'valuation.php',
		array(
			'input'  => $input,
			'result' => $result,
		)
	);
}

/**
 * [syl_register role=""] One sign-up with a role pick. If a "sign-up plugin shortcode" is set in Settings
 * (an OTP or Google sign-in plugin), that plugin's form is shown and the role is picked after.
 *
 * @param array $atts Attributes.
 * @return string
 */
function syl_shortcode_register( $atts = array() ) {
	syl_use_assets();
	syl_no_cache();
	$atts = shortcode_atts( array( 'role' => '' ), $atts, 'syl_register' );
	if ( is_user_logged_in() ) {
		if ( syl_needs_onboarding( get_current_user_id() ) ) {
			return syl_render( 'onboarding.php', array( 'user_id' => get_current_user_id() ) );
		}
		return '<div class="syl syl-card"><p>' . esc_html__( 'You are logged in.', 'settle-y-lyf' ) . ' <a class="syl-btn" href="' . esc_url( syl_dashboard_url() ) . '">' . esc_html__( 'Go to your dashboard', 'settle-y-lyf' ) . '</a></p></div>';
	}
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- preselect only.
	$role = isset( $_GET['role'] ) ? sanitize_key( wp_unslash( $_GET['role'] ) ) : $atts['role'];
	if ( $role && 0 !== strpos( $role, 'syl_' ) ) {
		$role = 'syl_' . $role;
	}
	return syl_render( 'register-form.php', array( 'role' => array_key_exists( $role, syl_member_roles() ) ? $role : '' ) );
}

/**
 * [syl_login]
 *
 * @return string
 */
function syl_shortcode_login() {
	syl_use_assets();
	syl_no_cache();
	if ( is_user_logged_in() ) {
		return '<div class="syl syl-card"><p>' . esc_html__( 'You are logged in.', 'settle-y-lyf' ) . ' <a class="syl-btn" href="' . esc_url( syl_dashboard_url() ) . '">' . esc_html__( 'Go to your dashboard', 'settle-y-lyf' ) . '</a></p></div>';
	}
	return syl_render( 'login-form.php', array( 'redirect' => syl_redirect_target( syl_dashboard_url() ) ) );
}

/**
 * [syl_dashboard]
 *
 * @return string
 */
function syl_shortcode_dashboard() {
	syl_use_assets();
	return syl_render_dashboard();
}

/**
 * [syl_sell] Listing form. Guests create their account in the same form.
 *
 * @return string
 */
function syl_shortcode_sell() {
	syl_use_assets();
	syl_no_cache();
	return syl_render(
		'sell-form.php',
		array(
			'listing_id' => 0,
			'user_id'    => get_current_user_id(),
		)
	);
}

/**
 * [syl_lead_form type="enquiry" title="" button="" listing="" fields="city,message" redirect=""]
 * Types: enquiry, seller, buyer, startup, partner, valuation, valuation_report, mediation, compliance, callback.
 *
 * @param array $atts Attributes.
 * @return string
 */
function syl_shortcode_lead_form( $atts = array() ) {
	syl_use_assets();
	$atts = shortcode_atts(
		array(
			'type'     => 'enquiry',
			'title'    => '',
			'intro'    => '',
			'button'   => __( 'Request a call back', 'settle-y-lyf' ),
			'listing'  => 0,
			'fields'   => 'city,message',
			'redirect' => '',
			'extra'    => array(),
		),
		$atts,
		'syl_lead_form'
	);
	$atts['fields'] = array_map( 'trim', explode( ',', (string) $atts['fields'] ) );
	return syl_render( 'lead-form.php', array( 'atts' => $atts ) );
}

/**
 * [syl_company_details show="name,cin,address,phone,email,gstin,grievance"] Company block for the footer.
 *
 * @param array $atts Attributes.
 * @return string
 */
function syl_shortcode_company( $atts = array() ) {
	syl_use_assets();
	$atts = shortcode_atts( array( 'show' => 'name,cin,address,phone,email,gstin,grievance' ), $atts, 'syl_company_details' );
	$show = array_map( 'trim', explode( ',', $atts['show'] ) );
	$rows = array(
		'name'      => array( '', syl_setting( 'company_name' ) ),
		'cin'       => array( __( 'CIN', 'settle-y-lyf' ), syl_setting( 'company_cin' ) ),
		'address'   => array( __( 'Registered office', 'settle-y-lyf' ), syl_setting( 'company_address' ) ),
		'phone'     => array( __( 'Phone', 'settle-y-lyf' ), syl_setting( 'company_phone' ) ),
		'email'     => array( __( 'Email', 'settle-y-lyf' ), syl_setting( 'company_email' ) ),
		'gstin'     => array( __( 'GSTIN', 'settle-y-lyf' ), syl_setting( 'company_gstin' ) ),
		'grievance' => array(
			__( 'Grievance officer', 'settle-y-lyf' ),
			trim( syl_setting( 'grievance_officer' ) . ( syl_setting( 'grievance_email' ) ? ', ' . syl_setting( 'grievance_email' ) : '' ) ),
		),
	);
	$html = '<div class="syl syl-company">';
	foreach ( $show as $key ) {
		if ( empty( $rows[ $key ][1] ) ) {
			continue;
		}
		list( $label, $value ) = $rows[ $key ];
		if ( 'phone' === $key ) {
			$value = '<a href="tel:' . esc_attr( preg_replace( '/[^\d+]/', '', $value ) ) . '">' . esc_html( $value ) . '</a>';
		} elseif ( 'email' === $key ) {
			$value = '<a href="mailto:' . esc_attr( $value ) . '">' . esc_html( $value ) . '</a>';
		} else {
			$value = nl2br( esc_html( $value ) );
		}
		$html .= '<p class="syl-company__' . esc_attr( $key ) . '">' . ( $label ? '<span>' . esc_html( $label ) . ':</span> ' : '<strong>' ) . $value . ( $label ? '' : '</strong>' ) . '</p>';
	}
	return $html . '</div>';
}

/**
 * [syl_pricing] Prices of the listing fee and featured upgrade from WooCommerce
 * (prices shown before payment, including GST as configured in WooCommerce).
 *
 * @return string
 */
function syl_shortcode_pricing() {
	syl_use_assets();
	if ( ! syl_wc_active() ) {
		return '';
	}
	$items = array(
		'product_listing'   => array( __( 'List your business', 'settle-y-lyf' ), __( 'Anonymous listing, staff review, NDA-gated details and deal room.', 'settle-y-lyf' ), syl_page_url( 'sell' ) ),
		'product_featured'  => array( __( 'Featured listing', 'settle-y-lyf' ), sprintf( /* translators: %d: days */ __( 'Shown first in search for %d days.', 'settle-y-lyf' ), (int) syl_setting( 'featured_days', 30 ) ), syl_dashboard_url( 'listings' ) ),
	);
	$html = '<div class="syl syl-pricing">';
	foreach ( $items as $setting => $item ) {
		$product = syl_wc_product( $setting );
		if ( ! $product ) {
			if ( 'product_listing' === $setting ) {
				$html .= '<div class="syl-card syl-price"><h3>' . esc_html( $item[0] ) . '</h3><p class="syl-price__amount">' . esc_html__( 'No fee at the moment', 'settle-y-lyf' ) . '</p><p>' . esc_html( $item[1] ) . '</p><a class="syl-btn" href="' . esc_url( $item[2] ) . '">' . esc_html__( 'Get started', 'settle-y-lyf' ) . '</a></div>';
			}
			continue;
		}
		$html .= '<div class="syl-card syl-price"><h3>' . esc_html( $item[0] ) . '</h3><p class="syl-price__amount">' . wp_kses_post( $product->get_price_html() ) . '</p><p>' . esc_html( $item[1] ) . '</p>';
		if ( $item[2] ) {
			$html .= '<a class="syl-btn" href="' . esc_url( $item[2] ) . '">' . esc_html__( 'Get started', 'settle-y-lyf' ) . '</a>';
		}
		$html .= '</div>';
	}
	return $html . '</div>';
}

/**
 * [syl_account_links] "Log in / Sign up" or "My account / Log out" for headers.
 *
 * @return string
 */
function syl_shortcode_account_links() {
	syl_use_assets();
	if ( is_user_logged_in() ) {
		return '<span class="syl syl-account-links"><a href="' . esc_url( syl_dashboard_url() ) . '">' . esc_html__( 'My account', 'settle-y-lyf' ) . '</a> <a href="' . esc_url( wp_logout_url( home_url( '/' ) ) ) . '">' . esc_html__( 'Log out', 'settle-y-lyf' ) . '</a></span>';
	}
	return '<span class="syl syl-account-links"><a href="' . esc_url( syl_login_url() ) . '">' . esc_html__( 'Log in', 'settle-y-lyf' ) . '</a> <a class="syl-btn syl-btn--small" href="' . esc_url( syl_page_url( 'register' ) ) . '">' . esc_html__( 'Sign up', 'settle-y-lyf' ) . '</a></span>';
}

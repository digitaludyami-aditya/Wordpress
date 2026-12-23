<?php
/**
 * Valuation estimator ("indicative only") and requests for a full report.
 *
 * Profit multiples per industry are edited on Listings → Industries.
 *
 * @package SettleYLyf
 */

defined( 'ABSPATH' ) || exit;

/**
 * Multiples for an industry.
 *
 * @param string $industry Industry slug.
 * @return array low, high, revenue
 */
function syl_industry_multiples( $industry ) {
	$term = $industry ? get_term_by( 'slug', $industry, 'industry' ) : null;
	$low  = $term ? (float) get_term_meta( $term->term_id, 'syl_multiple_low', true ) : 0;
	$high = $term ? (float) get_term_meta( $term->term_id, 'syl_multiple_high', true ) : 0;
	$rev  = $term ? (float) get_term_meta( $term->term_id, 'syl_revenue_multiple', true ) : 0;
	return array(
		'low'     => $low > 0 ? $low : 2,
		'high'    => $high > 0 ? max( $high, $low ) : 4,
		'revenue' => $rev > 0 ? $rev : 0.5,
	);
}

/**
 * Indicative value range.
 *
 * @param array $in industry, revenue, profit, growth (%), assets.
 * @return array low, high, method
 */
function syl_estimate_value( $in ) {
	$m       = syl_industry_multiples( isset( $in['industry'] ) ? $in['industry'] : '' );
	$revenue = max( 0, (float) ( isset( $in['revenue'] ) ? $in['revenue'] : 0 ) );
	$profit  = (float) ( isset( $in['profit'] ) ? $in['profit'] : 0 );
	$growth  = max( -50, min( 200, (float) ( isset( $in['growth'] ) ? $in['growth'] : 0 ) ) );
	$assets  = max( 0, (float) ( isset( $in['assets'] ) ? $in['assets'] : 0 ) );

	if ( $profit > 0 ) {
		$low    = $profit * $m['low'];
		$high   = $profit * $m['high'];
		$method = 'profit';
	} else {
		$low    = $revenue * $m['revenue'] * 0.5;
		$high   = $revenue * $m['revenue'];
		$method = 'revenue';
	}
	// Growth moves the range by up to −20% / +25%.
	$factor = 1 + max( -0.2, min( 0.25, $growth / 100 * 0.5 ) );
	$low   *= $factor;
	$high  *= $factor;
	// Net assets act as a floor.
	if ( $assets > $low ) {
		$low    = $assets;
		$high   = max( $high, $assets * 1.2 );
		$method = 'assets' === $method ? $method : $method . '+assets';
	}
	$round = function ( $value ) {
		$step = $value >= 10000000 ? 1000000 : 100000;
		return (int) ( round( $value / $step ) * $step );
	};
	return apply_filters(
		'syl_estimate_value',
		array(
			'low'    => $round( $low ),
			'high'   => $round( max( $high, $low ) ),
			'method' => $method,
		),
		$in
	);
}

/**
 * Inputs from the estimator form (GET).
 *
 * @return array|null
 */
function syl_estimator_input() {
	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- read-only calculator.
	if ( empty( $_GET['syl_val'] ) ) {
		return null;
	}
	$in = array(
		'industry' => isset( $_GET['industry'] ) ? sanitize_title( wp_unslash( $_GET['industry'] ) ) : '',
		'revenue'  => isset( $_GET['revenue'] ) ? absint( preg_replace( '/\D/', '', wp_unslash( $_GET['revenue'] ) ) ) : 0,
		'profit'   => isset( $_GET['profit'] ) ? (int) preg_replace( '/[^\d-]/', '', wp_unslash( $_GET['profit'] ) ) : 0,
		'growth'   => isset( $_GET['growth'] ) ? (float) wp_unslash( $_GET['growth'] ) : 0,
		'assets'   => isset( $_GET['assets'] ) ? absint( preg_replace( '/\D/', '', wp_unslash( $_GET['assets'] ) ) ) : 0,
	);
	// phpcs:enable
	return $in;
}

/**
 * Keep the estimator working on the front page. There, WordPress reads ?industry= as a request for the
 * industry archive and leaves the page; the estimator reads its own fields from the URL instead.
 *
 * @param array $vars Main query variables.
 * @return array
 */
function syl_estimator_request( $vars ) {
	if ( ! empty( $_GET['syl_val'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only calculator.
		unset( $vars['industry'] );
	}
	return $vars;
}
add_filter( 'request', 'syl_estimator_request' );

/**
 * Link to buy or request a full valuation report.
 *
 * @return string
 */
function syl_valuation_report_url() {
	$url = syl_checkout_url( 'product_valuation' );
	return $url ? $url : '';
}

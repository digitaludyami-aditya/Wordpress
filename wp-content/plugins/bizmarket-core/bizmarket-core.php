<?php
/**
 * Plugin Name:       BizMarket Core
 * Description:       Business-for-sale marketplace engine: business listings, industry & location taxonomies, buyer search filters, seller listing submissions, confidential buyer inquiries, saved listings and a member dashboard.
 * Version:           1.0.0
 * Requires at least: 6.2
 * Requires PHP:      7.4
 * Author:            DealHarbor
 * License:           GPL-2.0-or-later
 * Text Domain:       bizmarket
 *
 * @package BizMarket
 */

defined( 'ABSPATH' ) || exit;

define( 'BM_VERSION', '1.0.0' );
define( 'BM_FILE', __FILE__ );
define( 'BM_PATH', plugin_dir_path( __FILE__ ) );
define( 'BM_URL', plugin_dir_url( __FILE__ ) );

require_once BM_PATH . 'includes/helpers.php';
require_once BM_PATH . 'includes/post-types.php';
require_once BM_PATH . 'includes/fields.php';
require_once BM_PATH . 'includes/admin.php';
require_once BM_PATH . 'includes/settings.php';
require_once BM_PATH . 'includes/search.php';
require_once BM_PATH . 'includes/forms.php';
require_once BM_PATH . 'includes/shortcodes.php';

if ( defined( 'WP_CLI' ) && WP_CLI ) {
	require_once BM_PATH . 'includes/cli.php';
}

register_activation_hook( __FILE__, 'bm_activate' );
register_deactivation_hook( __FILE__, 'flush_rewrite_rules' );

/**
 * Plugin activation: register content types, seed taxonomy terms,
 * create the marketplace pages and open member registration.
 */
function bm_activate() {
	bm_register_post_types();
	bm_register_taxonomies();
	bm_insert_default_terms();
	bm_create_pages();

	// A marketplace needs buyers and sellers to be able to sign up.
	update_option( 'users_can_register', 1 );
	if ( 'subscriber' !== get_option( 'default_role' ) ) {
		update_option( 'default_role', 'subscriber' );
	}

	if ( false === get_option( 'bm_settings' ) ) {
		add_option( 'bm_settings', bm_default_settings() );
	}

	flush_rewrite_rules();
}

/**
 * Default industries and locations.
 */
function bm_insert_default_terms() {
	$industries = array(
		'Manufacturing',
		'Restaurants & Cafés',
		'FMCG & D2C Brands',
		'IT & SaaS',
		'Healthcare & Pharma',
		'Education & Schools',
		'Retail',
		'Hotels & Hospitality',
		'Trading & Distribution',
		'Services',
		'Logistics & Transport',
		'Textiles & Apparel',
		'Franchise Resales',
	);
	foreach ( $industries as $name ) {
		if ( ! term_exists( $name, 'industry' ) ) {
			wp_insert_term( $name, 'industry' );
		}
	}
}

/**
 * Create the "Sell Your Business" and "My Dashboard" pages if missing.
 */
function bm_create_pages() {
	$pages = array(
		'submit'       => array(
			'title'   => __( 'Sell Your Business', 'bizmarket' ),
			'content' => '<!-- wp:shortcode -->[bizmarket_submit_listing]<!-- /wp:shortcode -->',
		),
		'dashboard'    => array(
			'title'   => __( 'My Dashboard', 'bizmarket' ),
			'content' => '<!-- wp:shortcode -->[bizmarket_dashboard]<!-- /wp:shortcode -->',
		),
		'buyer_submit' => array(
			'title'   => __( 'Post an Acquisition Request', 'bizmarket' ),
			'content' => '<!-- wp:shortcode -->[bizmarket_submit_buyer]<!-- /wp:shortcode -->',
		),
		'advisor'      => array(
			'title'   => __( 'Talk to an Advisor', 'bizmarket' ),
			'content' => "<!-- wp:paragraph -->\n<p>Whether you are preparing to sell, looking for your first acquisition or raising investment for growth, our advisors can help with valuation, buyer outreach, NDAs, due diligence and deal structuring.</p>\n<!-- /wp:paragraph -->\n\n<!-- wp:shortcode -->[bizmarket_advisor_form]<!-- /wp:shortcode -->",
		),
	);

	$ids = get_option( 'bm_pages', array() );
	foreach ( $pages as $key => $page ) {
		if ( ! empty( $ids[ $key ] ) && get_post( $ids[ $key ] ) ) {
			continue;
		}
		$ids[ $key ] = wp_insert_post(
			array(
				'post_type'    => 'page',
				'post_status'  => 'publish',
				'post_title'   => $page['title'],
				'post_content' => $page['content'],
			)
		);
	}
	update_option( 'bm_pages', $ids );
}

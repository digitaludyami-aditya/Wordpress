<?php
/**
 * WP-CLI: wp syl seed | wp syl install | wp syl daily
 *
 * @package SettleYLyf
 */

defined( 'ABSPATH' ) || exit;

/**
 * Business Deal Karo commands.
 */
class SYL_CLI {

	/**
	 * Create tables, roles, pages and default terms again (safe to repeat).
	 *
	 * @subcommand install
	 */
	public function install() {
		syl_activate();
		WP_CLI::success( 'Tables, roles, pages and terms are in place.' );
	}

	/**
	 * Create the WooCommerce products for the listing fee, featured upgrade and valuation report
	 * (only those not set up yet) and choose them in Settings → Payments.
	 */
	public function products() {
		if ( ! syl_wc_active() ) {
			WP_CLI::error( 'WooCommerce is not active.' );
		}
		$created = syl_wc_create_products();
		foreach ( $created as $setting => $id ) {
			WP_CLI::log( sprintf( '%s: product %d', $setting, $id ) );
		}
		WP_CLI::success( $created ? sprintf( 'Created %d product(s).', count( $created ) ) : 'All three products are already set up.' );
	}

	/**
	 * Run the daily job now (follow-up emails, featured expiry).
	 */
	public function daily() {
		do_action( 'syl_daily' );
		WP_CLI::success( 'Daily job ran.' );
	}

	/**
	 * Add demo staff, members and listings for testing. Do not run on the live site.
	 *
	 * ## OPTIONS
	 *
	 * [--password=<password>]
	 * : Password for the demo accounts.
	 * ---
	 * default: demo-pass-123
	 * ---
	 *
	 * @param array $args       Args.
	 * @param array $assoc_args Options.
	 */
	public function seed( $args, $assoc_args ) {
		$pass  = $assoc_args['password'];
		$users = array(
			'advisor1' => array( 'Asha Menon', 'syl_staff', '+919800000001' ),
			'advisor2' => array( 'Rohit Kulkarni', 'syl_staff', '+919800000002' ),
			'seller1'  => array( 'Vikram Shah', 'syl_seller', '+919800000011' ),
			'seller2'  => array( 'Neha Iyer', 'syl_seller', '+919800000012' ),
			'buyer1'   => array( 'Arjun Mehta', 'syl_buyer', '+919800000021' ),
			'buyer2'   => array( 'Priya Nair', 'syl_buyer', '+919800000022' ),
		);
		$ids   = array();
		$GLOBALS['syl_registering'] = true;
		foreach ( $users as $login => $u ) {
			$existing = get_user_by( 'login', $login );
			if ( $existing ) {
				$ids[ $login ] = $existing->ID;
				continue;
			}
			$parts         = explode( ' ', $u[0], 2 );
			$ids[ $login ] = wp_insert_user(
				array(
					'user_login'   => $login,
					'user_email'   => $login . '@example.com',
					'user_pass'    => $pass,
					'display_name' => $u[0],
					'first_name'   => $parts[0],
					'last_name'    => $parts[1],
					'role'         => $u[1],
				)
			);
			update_user_meta( $ids[ $login ], 'syl_phone', $u[2] );
			update_user_meta( $ids[ $login ], 'syl_city', 'Pune' );
			update_user_meta( $ids[ $login ], 'syl_consents', array( 'privacy' => gmdate( 'c' ), 'whatsapp' => gmdate( 'c' ), 'marketing' => '' ) );
		}
		unset( $GLOBALS['syl_registering'] );
		foreach ( array( 'seller1', 'seller2', 'buyer1', 'buyer2' ) as $login ) {
			if ( ! get_user_meta( $ids[ $login ], 'syl_welcomed', true ) ) {
				syl_after_signup( $ids[ $login ], 'seed' );
			}
		}
		update_user_meta( $ids['buyer1'], 'syl_buyer_type', 'individual' );
		update_user_meta( $ids['buyer1'], 'syl_budget_max', 50000000 );
		update_user_meta( $ids['buyer1'], 'syl_industries', array( 'manufacturing', 'it-and-software' ) );
		update_user_meta( $ids['buyer1'], 'syl_timeline', '3m' );

		$listings = array(
			array( 'Profitable CNC machining unit with auto-sector clients', 'manufacturing', 'pune', 'full_sale', 18, '51-200', 'r4', 'p4', 42000000, 'retirement', "Precision CNC machining for tier-1 auto suppliers. 14 machines, 2 shifts, long-term purchase orders.\n\nOwner retiring; management team stays.", "15-year client relationships\nISO 9001:2015 certified\n70% repeat orders", 'seller1' ),
			array( 'Cloud accounting SaaS for small businesses', 'it-and-software', 'bengaluru', 'majority', 6, '11-50', 'r3', 'p3', 85000000, 'growth', 'Subscription accounting software used by 4,000 paying small businesses. Monthly recurring revenue growing 40% a year.', "4,000 paying customers\n92% gross margin\nGST-ready product", 'seller2' ),
			array( 'Busy café chain with three outlets', 'food-and-restaurants', 'mumbai', 'full_sale', 7, '11-50', 'r2', 'p2', 9500000, 'new_venture', 'Three cafés in high-footfall areas with a strong delivery share. Central kitchen and trained staff included.', "3 outlets, 1 central kitchen\n35% of sales from delivery apps", 'seller1' ),
			array( 'Diagnostic lab with NABL accreditation', 'healthcare-and-pharma', 'hyderabad', 'full_sale', 11, '51-200', 'r3', 'p3', 60000000, 'partner_exit', 'Pathology and imaging lab with 6 collection centres and corporate contracts.', "NABL accredited\n6 collection centres\nCorporate health-check contracts", 'seller2' ),
			array( 'D2C organic skincare brand', 'e-commerce-and-d2c', 'delhi-ncr', 'minority', 4, '11-50', 'r3', 'p1', 0, 'growth', 'Fast-growing organic skincare brand selling on its own site and marketplaces. Seeking a strategic investor.', "1.2 lakh customers\n4.6 average rating", 'seller1' ),
			array( 'Cold-chain logistics fleet', 'logistics-and-transport', 'chennai', 'asset_sale', 9, '51-200', 'r4', 'p3', 120000000, 'restructure', 'Fleet of 40 reefer trucks with contracts for dairy and pharma clients across South India.', "40 reefer trucks\nGPS-tracked fleet", 'seller2' ),
		);
		$made = 0;
		foreach ( $listings as $i => $l ) {
			$exists = get_posts(
				array(
					'post_type'      => 'business_listing',
					'post_status'    => 'any',
					'title'          => $l[0],
					'posts_per_page' => 1,
					'fields'         => 'ids',
				)
			);
			if ( $exists ) {
				continue;
			}
			$id = wp_insert_post(
				array(
					'post_type'    => 'business_listing',
					'post_status'  => 'publish',
					'post_title'   => $l[0],
					'post_content' => $l[10],
					'post_author'  => $ids[ $l[12] ],
				)
			);
			syl_save_listing_values(
				$id,
				array(
					'industry'      => $l[1],
					'city'          => $l[2],
					'deal_type'     => $l[3],
					'years_running' => $l[4],
					'employees'     => $l[5],
					'revenue_band'  => $l[6],
					'profit_band'   => $l[7],
					'price'         => $l[8],
					'need_valuation' => $l[8] ? 0 : 1,
					'stake'         => 'minority' === $l[3] ? 20 : ( 'majority' === $l[3] ? 60 : 100 ),
					'reason'        => $l[9],
					'highlights'    => $l[11],
					'premises'      => 'leased',
					'business_name' => 'Demo Business ' . ( $i + 1 ) . ' Pvt Ltd',
					'website'       => 'https://example.com/demo-' . ( $i + 1 ),
					'address'       => 'Demo address ' . ( $i + 1 ),
					'revenue_exact' => 0,
					'profit_exact'  => 0,
					'private_notes' => 'Private notes for serious buyers.',
				)
			);
			if ( 0 === $i ) {
				syl_make_featured( $id, 30 );
			}
			++$made;
		}
		WP_CLI::success( sprintf( 'Demo data ready: %d users, %d new listings. Password: %s', count( $ids ), $made, $pass ) );
	}
}
WP_CLI::add_command( 'syl', 'SYL_CLI' );

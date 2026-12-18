<?php
/**
 * WP-CLI: wp bizmarket seed [--author=<id>] [--force]
 *
 * @package BizMarket
 */

defined( 'ABSPATH' ) || exit;

/**
 * Marketplace commands.
 */
class BM_CLI_Command {

	/**
	 * Create sample business listings so the site has content to explore.
	 *
	 * ## OPTIONS
	 *
	 * [--author=<id>]
	 * : User ID to own the listings. Defaults to the first administrator.
	 *
	 * [--force]
	 * : Create the sample listings even if listings already exist.
	 *
	 * ## EXAMPLES
	 *
	 *     wp bizmarket seed
	 *
	 * @param array $args       Positional args.
	 * @param array $assoc_args Named args.
	 */
	public function seed( $args, $assoc_args ) {
		$existing = wp_count_posts( 'business_listing' );
		if ( ! empty( $existing->publish ) && empty( $assoc_args['force'] ) ) {
			WP_CLI::warning( 'Listings already exist. Use --force to add the sample listings anyway.' );
			return;
		}

		bm_insert_default_terms();
		bm_create_pages();

		$author = isset( $assoc_args['author'] ) ? absint( $assoc_args['author'] ) : 0;
		if ( ! $author ) {
			$admins = get_users(
				array(
					'role'   => 'administrator',
					'number' => 1,
					'fields' => 'ID',
				)
			);
			$author = $admins ? (int) $admins[0] : 1;
		}

		$count = 0;
		foreach ( self::samples() as $i => $s ) {
			$id = wp_insert_post(
				array(
					'post_type'    => 'business_listing',
					'post_status'  => 'publish',
					'post_author'  => $author,
					'post_title'   => $s['title'],
					'post_excerpt' => $s['summary'],
					'post_content' => $s['content'],
					'post_date'    => gmdate( 'Y-m-d H:i:s', time() - ( $i * DAY_IN_SECONDS * 2 ) ),
				),
				true
			);
			if ( is_wp_error( $id ) ) {
				WP_CLI::warning( $id->get_error_message() );
				continue;
			}
			$term = get_term_by( 'name', $s['industry'], 'industry' );
			if ( $term ) {
				wp_set_object_terms( $id, array( (int) $term->term_id ), 'industry' );
			}
			bm_assign_location( $id, $s['location'] );
			bm_save_fields( $id, $s['meta'], true );
			++$count;
		}

		$requests = 0;
		foreach ( self::buyer_samples() as $i => $s ) {
			$id = wp_insert_post(
				array(
					'post_type'    => 'buyer_request',
					'post_status'  => 'publish',
					'post_author'  => $author,
					'post_title'   => $s['title'],
					'post_content' => $s['content'],
					'post_date'    => gmdate( 'Y-m-d H:i:s', time() - ( $i * DAY_IN_SECONDS * 3 ) ),
				),
				true
			);
			if ( is_wp_error( $id ) ) {
				continue;
			}
			$term = get_term_by( 'name', $s['industry'], 'industry' );
			if ( $term ) {
				wp_set_object_terms( $id, array( (int) $term->term_id ), 'industry' );
			}
			bm_assign_location( $id, $s['location'] );
			bm_save_fields( $id, $s['meta'] + array( 'listing_status' => 'active' ), true );
			++$requests;
		}

		flush_rewrite_rules();
		WP_CLI::success( sprintf( 'Created %d sample listings and %d buyer requests.', $count, $requests ) );
	}

	/**
	 * Sample listings (India).
	 *
	 * @return array
	 */
	private static function samples() {
		$cr = 10000000; // 1 crore.
		$l  = 100000;   // 1 lakh.
		return array(
			array(
				'title'    => 'Profitable Bakery & Café Chain with 3 Outlets',
				'industry' => 'Restaurants & Cafés',
				'location' => 'Pune',
				'summary'  => 'Popular café brand with three company-run outlets, a central bakery kitchen and strong delivery-app ratings. Experienced managers at every outlet.',
				'content'  => "<p>This well-loved café brand has served Pune for nine years, known for fresh bakes, specialty coffee and all-day breakfast. All three outlets are in high-footfall neighbourhoods and are supplied by a central bakery kitchen.</p>\n<p>Each outlet has a trained manager and the founder spends about 20 hours a week on the business, mainly on menu development and marketing.</p>\n<h3>Highlights</h3>\n<ul><li>4.5★+ ratings on Zomato and Swiggy with 25,000+ reviews</li><li>Delivery contributes ~35% of turnover</li><li>Corporate catering contracts with four IT parks</li><li>Recipes, SOPs and brand trademark included</li></ul>",
				'meta'     => array(
					'deal_type'          => 'full_sale',
					'asking_price'       => 3.2 * $cr,
					'gross_revenue'      => 6.8 * $cr,
					'cash_flow'          => 95 * $l,
					'ebitda'             => 82 * $l,
					'inventory_value'    => 6 * $l,
					'ffe_value'          => 1.1 * $cr,
					'year_established'   => 2016,
					'employees'          => 48,
					'reason_for_selling' => 'Founder relocating abroad',
					'facilities'         => 'Three leased outlets (1,200–2,000 sq ft) and a 3,000 sq ft central kitchen. Leases run 6–9 more years.',
					'support_training'   => '3 months of handover, supplier introductions and recipe training.',
					'seller_financing'   => 1,
					'listing_status'     => 'active',
					'featured'           => 1,
					'verified'           => 1,
				),
			),
			array(
				'title'    => 'D2C Ayurvedic Skincare Brand — 51% Stake',
				'industry' => 'FMCG & D2C Brands',
				'location' => 'Mumbai',
				'summary'  => 'Fast-growing Ayurvedic skincare brand selling on its own website, Nykaa and Amazon. Founders seek a strategic partner for a majority stake.',
				'content'  => "<p>A clean-label Ayurvedic skincare brand with 40+ SKUs across face, hair and body care. Manufacturing is outsourced to two GMP-certified contract manufacturers; the team focuses on brand, content and distribution.</p>\n<p>The founders want to sell a 51% stake to a strategic partner who can help scale offline distribution, while continuing to run the business.</p>\n<h3>Highlights</h3>\n<ul><li>Turnover grew 70% year on year</li><li>2.1 lakh customers, 38% repeat purchase rate</li><li>Trademarks registered; listed on Nykaa, Amazon, Flipkart and quick-commerce apps</li></ul>",
				'meta'     => array(
					'deal_type'          => 'majority',
					'stake_percent'      => 51,
					'asking_price'       => 18 * $cr,
					'gross_revenue'      => 24 * $cr,
					'cash_flow'          => 2.9 * $cr,
					'ebitda'             => 2.6 * $cr,
					'inventory_value'    => 1.8 * $cr,
					'year_established'   => 2019,
					'employees'          => 32,
					'reason_for_selling' => 'Bring in a strategic partner to scale distribution',
					'support_training'   => 'Founders stay on as CEO and CMO for at least 3 years.',
					'home_based'         => 1,
					'relocatable'        => 1,
					'listing_status'     => 'active',
					'featured'           => 1,
					'verified'           => 1,
				),
			),
			array(
				'title'    => 'B2B SaaS for GST Reconciliation & Accounts Payable',
				'industry' => 'IT & SaaS',
				'location' => 'Bengaluru',
				'summary'  => 'Cloud software used by 650+ CA firms and mid-sized companies to reconcile GST and automate payables. 90% gross margin, low churn.',
				'content'  => "<p>Subscription software that automates GST reconciliation, vendor payments and TDS workflows. Customers include chartered accountancy firms and companies with ₹50–500 Cr turnover.</p>\n<p>The product is stable, well documented and hosted on AWS Mumbai. A team of 14 handles engineering, support and sales.</p>\n<h3>Highlights</h3>\n<ul><li>ARR of ₹7.4 Cr, growing 35% a year</li><li>Monthly logo churn below 1%</li><li>Integrations with Tally, Zoho Books and leading banks</li></ul>",
				'meta'     => array(
					'deal_type'          => 'full_sale',
					'asking_price'       => 30 * $cr,
					'gross_revenue'      => 7.4 * $cr,
					'cash_flow'          => 3.1 * $cr,
					'ebitda'             => 2.8 * $cr,
					'year_established'   => 2017,
					'employees'          => 14,
					'reason_for_selling' => 'Founders moving on to a new venture',
					'support_training'   => '12-month earn-out with founders available for product and customer transition.',
					'home_based'         => 1,
					'relocatable'        => 1,
					'seller_financing'   => 1,
					'listing_status'     => 'active',
					'featured'           => 1,
					'verified'           => 1,
				),
			),
			array(
				'title'    => 'Precision Auto-Components Manufacturer — IATF Certified',
				'industry' => 'Manufacturing',
				'location' => 'Chennai',
				'summary'  => 'IATF 16949 certified CNC machining unit supplying leading two-wheeler and passenger-vehicle OEMs. Owned land and building.',
				'content'  => "<p>Tier-2 supplier of precision-machined components for two-wheeler and passenger-vehicle OEMs, with long-standing supply relationships and scheduled annual volumes.</p>\n<p>The plant runs two shifts on 34 CNC and VMC machines, with recent investment in automated inspection.</p>",
				'meta'     => array(
					'deal_type'            => 'full_sale',
					'asking_price'         => 42 * $cr,
					'gross_revenue'        => 58 * $cr,
					'cash_flow'            => 8.5 * $cr,
					'ebitda'               => 7.9 * $cr,
					'inventory_value'      => 4 * $cr,
					'ffe_value'            => 19 * $cr,
					'year_established'     => 1998,
					'employees'            => 210,
					'reason_for_selling'   => 'Promoter retiring; no family successor',
					'facilities'           => '2.5-acre owned plot in an industrial estate with 60,000 sq ft built-up area.',
					'support_training'     => '12-month transition with the promoter as consultant.',
					'real_estate_included' => 1,
					'listing_status'       => 'active',
					'featured'             => 1,
					'verified'             => 1,
				),
			),
			array(
				'title'    => 'CBSE-Affiliated K-12 School with 900 Students',
				'industry' => 'Education & Schools',
				'location' => 'Hyderabad',
				'summary'  => 'Well-established CBSE school in a growing residential corridor, running at 85% capacity with strong board results.',
				'content'  => "<p>A CBSE-affiliated school offering nursery to Class 12, known for consistent board results and sports facilities. Run through a registered educational trust.</p>\n<p>The management is open to a full takeover of the trust or a long-term operating arrangement.</p>",
				'meta'     => array(
					'deal_type'            => 'full_sale',
					'asking_price'         => 24 * $cr,
					'gross_revenue'        => 9.5 * $cr,
					'cash_flow'            => 3.2 * $cr,
					'ffe_value'            => 2.5 * $cr,
					'year_established'     => 2006,
					'employees'            => 85,
					'reason_for_selling'   => 'Trustees retiring',
					'facilities'           => '4-acre campus with smart classrooms, labs, auditorium and playground.',
					'real_estate_included' => 1,
					'listing_status'       => 'under_offer',
					'verified'             => 1,
				),
			),
			array(
				'title'    => 'NABL-Accredited Diagnostic Centre — Raising Growth Capital',
				'industry' => 'Healthcare & Pharma',
				'location' => 'Ahmedabad',
				'summary'  => 'Pathology and radiology centre with two collection hubs and strong doctor referrals, offering a 26% stake to fund two new branches.',
				'content'  => "<p>Diagnostics business offering 900+ pathology tests, X-ray, ultrasound and CT. NABL accredited with a strong referral network of 150+ doctors and three corporate tie-ups.</p>\n<p>The promoters are raising growth capital for two new branches and are offering a 26% minority stake.</p>",
				'meta'     => array(
					'deal_type'          => 'minority',
					'stake_percent'      => 26,
					'asking_price'       => 4.5 * $cr,
					'gross_revenue'      => 7.2 * $cr,
					'cash_flow'          => 1.6 * $cr,
					'ebitda'             => 1.5 * $cr,
					'ffe_value'          => 3.8 * $cr,
					'year_established'   => 2012,
					'employees'          => 46,
					'reason_for_selling' => 'Expansion funding',
					'listing_status'     => 'active',
				),
			),
			array(
				'title'    => 'Running Franchise Café in a Prime Gurugram Location',
				'industry' => 'Franchise Resales',
				'location' => 'Gurugram',
				'summary'  => 'Franchise outlet of a well-known coffee chain in a busy commercial complex. Fully fitted out with franchise transfer approval in principle.',
				'content'  => "<p>A running franchise café in a high-footfall commercial complex surrounded by offices and residential towers. Strong weekday office crowd and weekend family traffic.</p>\n<p>The franchisor has approved the transfer in principle, subject to their standard onboarding of the new owner.</p>",
				'meta'     => array(
					'deal_type'          => 'franchise',
					'asking_price'       => 65 * $l,
					'gross_revenue'      => 1.4 * $cr,
					'cash_flow'          => 24 * $l,
					'inventory_value'    => 2 * $l,
					'ffe_value'          => 38 * $l,
					'year_established'   => 2021,
					'employees'          => 9,
					'reason_for_selling' => 'Owner moving to another city',
					'facilities'         => '1,100 sq ft ground-floor unit; lease with 6 years remaining.',
					'support_training'   => 'Franchisor training plus 30 days of handover from the current owner.',
					'listing_status'     => 'active',
				),
			),
			array(
				'title'    => 'Cold-Chain Logistics Fleet with Pharma Contracts',
				'industry' => 'Logistics & Transport',
				'location' => 'Delhi NCR',
				'summary'  => '42 reefer trucks with GPS temperature monitoring and multi-year contracts with pharma and dairy companies.',
				'content'  => "<p>Temperature-controlled logistics company serving pharmaceutical, vaccine and dairy customers across North India. All vehicles are fitted with real-time temperature and GPS tracking.</p>",
				'meta'     => array(
					'deal_type'          => 'full_sale',
					'asking_price'       => 14 * $cr,
					'gross_revenue'      => 21 * $cr,
					'cash_flow'          => 3.4 * $cr,
					'ebitda'             => 3.1 * $cr,
					'ffe_value'          => 9 * $cr,
					'year_established'   => 2010,
					'employees'          => 120,
					'reason_for_selling' => 'Promoters consolidating into another group business',
					'seller_financing'   => 1,
					'listing_status'     => 'active',
				),
			),
			array(
				'title'    => 'Boutique Heritage Homestay with 12 Rooms',
				'industry' => 'Hotels & Hospitality',
				'location' => 'Jaipur',
				'summary'  => 'Restored haveli operating as a boutique homestay with excellent reviews and high occupancy from international travellers.',
				'content'  => "<p>A beautifully restored haveli in the old city, operating as a 12-room boutique stay with a rooftop restaurant. Consistently ranked among the top stays in the city on major booking platforms.</p>",
				'meta'     => array(
					'deal_type'            => 'asset_sale',
					'asking_price'         => 11 * $cr,
					'gross_revenue'        => 2.6 * $cr,
					'cash_flow'            => 85 * $l,
					'ffe_value'            => 1.2 * $cr,
					'year_established'     => 2014,
					'employees'            => 22,
					'reason_for_selling'   => 'Family relocating',
					'real_estate_included' => 1,
					'listing_status'       => 'active',
				),
			),
			array(
				'title'    => 'Textile Export House with Europe & US Buyers',
				'industry' => 'Textiles & Apparel',
				'location' => 'Ludhiana',
				'summary'  => 'Knitwear exporter with GOTS and OEKO-TEX certifications and 20+ years of relationships with European and US retailers.',
				'content'  => "<p>Vertically integrated knitwear manufacturer and exporter with in-house knitting, dyeing and stitching. Certified for sustainable production.</p>",
				'meta'     => array(
					'deal_type'            => 'full_sale',
					'asking_price'         => 28 * $cr,
					'gross_revenue'        => 46 * $cr,
					'cash_flow'            => 5.8 * $cr,
					'ffe_value'            => 12 * $cr,
					'year_established'     => 1995,
					'employees'            => 340,
					'reason_for_selling'   => 'Succession',
					'real_estate_included' => 1,
					'listing_status'       => 'sold',
				),
			),
		);
	}

	/**
	 * Sample buyer / investor requests.
	 *
	 * @return array
	 */
	private static function buyer_samples() {
		$cr = 10000000;
		$l  = 100000;
		return array(
			array(
				'title'    => 'Looking to acquire a profitable restaurant or café chain',
				'industry' => 'Restaurants & Cafés',
				'location' => 'Bengaluru',
				'content'  => 'Hospitality group with 14 outlets looking to acquire a café or QSR brand with 2–6 outlets and a turnover above ₹3 Cr. Open to retaining the founding team.',
				'meta'     => array(
					'buyer_type'     => 'strategic',
					'preferred_deal' => 'full_sale',
					'budget_min'     => 2 * $cr,
					'budget_max'     => 8 * $cr,
					'verified'       => 1,
				),
			),
			array(
				'title'    => 'Family office seeking stakes in D2C consumer brands',
				'industry' => 'FMCG & D2C Brands',
				'location' => 'Pan India',
				'content'  => 'Family office investing ₹5–25 Cr per deal in profitable or near-profitable D2C brands with ₹15 Cr+ turnover. Majority or significant minority stakes.',
				'meta'     => array(
					'buyer_type'     => 'hni',
					'preferred_deal' => 'any',
					'budget_min'     => 5 * $cr,
					'budget_max'     => 25 * $cr,
					'verified'       => 1,
				),
			),
			array(
				'title'    => 'First-time buyer looking for a running franchise outlet',
				'industry' => 'Franchise Resales',
				'location' => 'Delhi NCR',
				'content'  => 'Former corporate professional looking to buy a running food or retail franchise outlet in Delhi NCR with a proven track record.',
				'meta'     => array(
					'buyer_type'     => 'individual',
					'preferred_deal' => 'franchise',
					'budget_min'     => 30 * $l,
					'budget_max'     => 90 * $l,
				),
			),
			array(
				'title'    => 'Acquiring precision engineering and auto-component units',
				'industry' => 'Manufacturing',
				'location' => 'Chennai',
				'content'  => 'Listed engineering company looking for CNC machining or forging units with OEM approvals, ₹25–100 Cr turnover, in Tamil Nadu, Karnataka or Maharashtra.',
				'meta'     => array(
					'buyer_type'     => 'strategic',
					'preferred_deal' => 'majority',
					'budget_min'     => 20 * $cr,
					'budget_max'     => 75 * $cr,
					'verified'       => 1,
				),
			),
		);
	}
}

WP_CLI::add_command( 'bizmarket', 'BM_CLI_Command' );

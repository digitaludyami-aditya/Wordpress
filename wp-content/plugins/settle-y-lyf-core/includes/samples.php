<?php
/**
 * Sample listings: a few invented businesses to see how the site looks when it is full.
 * Each is marked "Sample" everywhere and works like a real one (interest form, NDA, deal room), but stays
 * out of search engines and statistics, sends no alerts, and goes away with one button.
 *
 * @package SettleYLyf
 */

defined( 'ABSPATH' ) || exit;

/**
 * Whether a listing is a sample.
 *
 * @param int $listing_id Listing.
 * @return bool
 */
function syl_is_sample( $listing_id ) {
	return (bool) get_post_meta( $listing_id, '_syl_sample', true );
}

/**
 * IDs of the sample listings, or of their photos.
 *
 * @param string $type Post type.
 * @return int[]
 */
function syl_sample_ids( $type = 'business_listing' ) {
	return get_posts(
		array(
			'post_type'      => $type,
			'post_status'    => array( 'publish', 'pending', 'draft', 'private', 'future', 'trash', 'inherit' ),
			'posts_per_page' => 100,
			'fields'         => 'ids',
			'meta_key'       => '_syl_sample', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
			'meta_value'     => '1', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
		)
	);
}

/**
 * The samples. "photo" is a number on pexels.com (free to use).
 *
 * @return array
 */
function syl_sample_listings() {
	$keys = array( 'title', 'industry', 'city', 'deal_type', 'stake', 'years_running', 'employees', 'premises', 'revenue_band', 'profit_band', 'price', 'reason', 'text', 'highlights', 'photo', 'extra' );
	$rows = array(
		array( 'Busy café with a loyal office crowd', 'Food and restaurants', 'Pune', 'full_sale', 100, 6, '11-50', 'leased', 'r2', 'p2', 4500000, 'relocation', "A 40-seat café on a main road, close to three office parks. Mornings and lunch are full on working days, and delivery apps bring in extra orders in the evening.\n\nThe kitchen was refitted two years ago. The chef and the floor team would like to stay with a new owner.", "40 seats and a full kitchen\nSteady weekday breakfast and lunch trade\nTrained team ready to stay\nLease can pass to the buyer", 20505442, 'featured' ),
		array( 'Sheet-metal cutting and fabrication unit', 'Manufacturing', 'Coimbatore', 'full_sale', 100, 17, '51-200', 'owned', 'r4', 'p4', 65000000, 'retirement', "Laser cutting, bending and welding for pump, lift and farm-equipment makers. The unit runs two shifts and has room for one more machine line.\n\nThe owner is retiring and will stay for six months to hand over customers and suppliers.", "Laser, press-brake and welding lines\nMost orders come from repeat customers\nSecond-line managers run daily work\nOwn building with spare floor space", 37335764, '' ),
		array( 'Two-chair dental clinic in a family neighbourhood', 'Healthcare and pharma', 'Hyderabad', 'full_sale', 100, 9, '1-10', 'leased', 'r2', 'p3', 8500000, 'relocation', "A well-kept clinic with two treatment rooms, its own X-ray and a small lab corner. Patients come mostly through word of mouth from nearby housing societies.\n\nTwo visiting specialists are ready to continue. Suits a dentist who wants a running practice.", "Two equipped treatment rooms\nOn-site X-ray\nRegular family patients\nVisiting specialists ready to continue", 6812461, '' ),
		array( 'Women’s clothing shop on a high street', 'Retail', 'Jaipur', 'full_sale', 100, 11, '1-10', 'leased', 'r3', 'p2', 6000000, 'new_venture', "An 1,100 sq ft clothing shop known for everyday and festive wear. It sells in the shop and takes repeat orders on WhatsApp.\n\nThe price includes fittings and the billing system. Stock is counted and priced on the day of handover.", "Corner shop with a wide front\nStrong festive season\nRepeat orders on WhatsApp\nFittings and billing system included", 5531746, '' ),
		array( 'Carton and packaging distributor with warehouse', 'Logistics and transport', 'Ahmedabad', 'majority', 60, 13, '11-50', 'leased', 'r5', 'p4', 90000000, 'growth', "Supplies cartons, tape and wrap to online sellers, pharma companies and food brands across Gujarat from a 14,000 sq ft warehouse.\n\nThe founder wants a majority partner who can open a second warehouse, and will keep running sales.", "Over 200 active customers\nOwn delivery vehicles\nStock software linked to billing\nFounder stays to run sales", 10834810, 'under_offer' ),
		array( 'Billing software used by small clinics', 'IT and software', 'Bengaluru', 'minority', 20, 5, '11-50', 'leased', 'r3', 'p1', 20000000, 'growth', "A monthly-subscription product for appointments, billing and patient reminders. Clinics sign up online and most stay year after year.\n\nThe founders are raising money to add a pharmacy module and hire two sales people.", "Monthly subscription income\nLow support load\nProduct in English and Hindi\nFounders stay full time", 0, '' ),
		array( 'Coaching centre for school and entrance exams', 'Education and training', 'Lucknow', 'full_sale', 100, 8, '11-50', 'leased', 'r2', 'p3', 7000000, 'health', "Classes for grades 9 to 12 and entrance exams, in five rooms near two large schools. New batches start in April and June.\n\nTeachers work on yearly contracts, and two senior teachers can take over daily running.", "Five classrooms\nBatches filled mostly by referral\nRecorded lessons and test papers included\nSenior teachers ready to lead", 0, '' ),
		array( 'Boutique hotel with 14 rooms and a rooftop restaurant', 'Hospitality and travel', 'Kochi', 'full_sale', 100, 10, '11-50', 'owned', 'r3', 'p4', 0, 'partner_exit', "Fourteen rooms and a rooftop restaurant within walking distance of the waterfront. Guests book direct and through travel sites, with the best months from October to March.\n\nOne partner is leaving the business, so the owners prefer to sell it whole.", "14 rooms, all refreshed recently\nRooftop restaurant open to the public\nProperty is part of the sale\nGood share of direct bookings", 0, '' ),
		array( 'Spice grinding and packing unit', 'Agriculture and food processing', 'Indore', 'asset_sale', 100, 14, '11-50', 'owned', 'r4', 'p3', 32000000, 'restructure', "Cleans, grinds and packs turmeric, chilli and coriander for shop brands and its own local label. Machines, building and packing designs are offered together.\n\nThe group is closing this line to focus on another business.", "Cleaning, grinding and packing line\nFood licence and lab records in order\nSupplies several shop brands\nRoom for a second shift", 0, '' ),
	);
	return array_map(
		function ( $row ) use ( $keys ) {
			return array_combine( $keys, $row );
		},
		$rows
	);
}

/**
 * Fetch one photo into the media library.
 *
 * @param int    $number Photo number on pexels.com.
 * @param int    $parent Listing.
 * @param string $title  Title.
 * @return int Attachment ID, or 0: the listing then shows its painted shutter.
 */
function syl_sample_photo( $number, $parent, $title ) {
	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/media.php';
	require_once ABSPATH . 'wp-admin/includes/image.php';
	$tmp = download_url( "https://images.pexels.com/photos/$number/pexels-photo-$number.jpeg?auto=compress&cs=tinysrgb&fit=crop&w=1200&h=800", 20 );
	if ( is_wp_error( $tmp ) ) {
		return 0;
	}
	$id = media_handle_sideload( array( 'name' => "sample-$number.jpg", 'tmp_name' => $tmp ), $parent, $title );
	if ( is_wp_error( $id ) ) {
		wp_delete_file( $tmp );
		return 0;
	}
	update_post_meta( $id, '_syl_sample', 1 );
	return $id;
}

/**
 * Add the samples that are not there yet.
 *
 * @return int How many were added.
 */
function syl_add_samples() {
	$have = array();
	foreach ( syl_sample_ids() as $id ) {
		$have[] = get_post_field( 'post_title', $id );
	}
	// No "your listing is live" email and no alerts to buyers for an invented business.
	remove_action( 'transition_post_status', 'syl_on_listing_status', 10 );
	$made = 0;
	foreach ( array_reverse( syl_sample_listings() ) as $row ) { // The last one added shows first.
		$industry = get_term_by( 'name', $row['industry'], 'industry' );
		$city     = get_term_by( 'name', $row['city'], 'business_location' );
		if ( in_array( $row['title'], $have, true ) || ! $industry || ! $city ) {
			continue;
		}
		$id = wp_insert_post(
			wp_slash(
				array(
					'post_type'    => 'business_listing',
					'post_status'  => 'draft',
					'post_title'   => $row['title'],
					'post_content' => $row['text'],
					'post_author'  => get_current_user_id(),
				)
			)
		);
		if ( ! $id || is_wp_error( $id ) ) {
			continue;
		}
		update_post_meta( $id, '_syl_sample', 1 ); // Before it goes live, so it is never shown without the mark.
		update_post_meta( $id, '_syl_alerts_sent', gmdate( 'c' ) );
		$values             = array_diff_key( $row, array_flip( array( 'title', 'text', 'photo', 'extra' ) ) );
		$values['industry'] = $industry->slug;
		$values['city']     = $city->slug;
		syl_save_listing_values( $id, $values + array( 'business_name' => __( 'Sample business', 'settle-y-lyf' ) ) );
		$photo = $row['photo'] ? syl_sample_photo( $row['photo'], $id, $row['title'] ) : 0;
		if ( $photo ) {
			set_post_thumbnail( $id, $photo );
		}
		if ( 'under_offer' === $row['extra'] ) {
			update_post_meta( $id, '_syl_sale_status', 'under_offer' );
		}
		wp_update_post( array( 'ID' => $id, 'post_status' => 'publish' ) );
		syl_refresh_listing_index( $id );
		if ( 'featured' === $row['extra'] ) {
			syl_make_featured( $id, 30 );
		}
		++$made;
	}
	add_action( 'transition_post_status', 'syl_on_listing_status', 10, 3 );
	delete_transient( 'syl_stats' );
	return $made;
}

/**
 * A sample that was rewritten for a real business becomes an ordinary listing. Not while it still has the
 * headline it came with: an invented business must never be shown as a real one.
 *
 * @param int $listing_id Listing.
 * @return bool
 */
function syl_sample_to_real( $listing_id ) {
	$title = get_post_field( 'post_title', $listing_id );
	if ( ! syl_is_sample( $listing_id ) || in_array( $title, wp_list_pluck( syl_sample_listings(), 'title' ), true ) ) {
		return false;
	}
	delete_post_meta( $listing_id, '_syl_sample' );
	delete_post_meta( $listing_id, '_syl_alerts_sent' );
	$photo = get_post_thumbnail_id( $listing_id );
	if ( $photo ) {
		delete_post_meta( $photo, '_syl_sample' ); // Keep it when the other samples are removed.
	}
	delete_transient( 'syl_stats' );
	return true;
}

/**
 * Delete every sample and its photo. Real listings are never touched.
 *
 * @return int How many listings were deleted.
 */
function syl_remove_samples() {
	$gone = 0;
	foreach ( syl_sample_ids( 'attachment' ) as $id ) {
		wp_delete_attachment( $id, true );
	}
	global $wpdb;
	foreach ( syl_sample_ids() as $id ) {
		// NDA requests on a sample were only tries. People who left their number stay in Leads.
		$wpdb->delete( syl_table( 'ndas' ), array( 'listing_id' => $id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$gone += wp_delete_post( $id, true ) ? 1 : 0;
	}
	delete_transient( 'syl_stats' );
	return $gone;
}

/**
 * Buttons above the list of listings in wp-admin.
 */
function syl_samples_notice() {
	$screen = get_current_screen();
	if ( ! $screen || 'edit-business_listing' !== $screen->id || ! current_user_can( 'syl_manage_settings' ) ) {
		return;
	}
	$count = count( syl_sample_ids() );
	$form  = function ( $do, $label, $class ) {
		return '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" style="display:inline"><input type="hidden" name="action" value="syl_samples"><input type="hidden" name="syl_do" value="' . esc_attr( $do ) . '">' . wp_nonce_field( 'syl_samples', '_wpnonce', true, false ) . '<button class="button ' . esc_attr( $class ) . '">' . esc_html( $label ) . '</button></form>';
	};
	echo '<div class="notice notice-info"><p>';
	if ( $count ) {
		/* translators: %d: number of sample listings */
		echo esc_html( sprintf( _n( '%d sample listing is on the site, marked “Sample”. Remove it before you invite real buyers.', '%d sample listings are on the site, marked “Sample”. Remove them before you invite real buyers.', $count, 'settle-y-lyf' ), $count ) ) . ' ' . $form( 'remove', __( 'Remove all samples', 'settle-y-lyf' ), 'button-primary' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	} else {
		echo esc_html__( 'Want to see how the site looks with listings? Add nine invented ones, each marked “Sample”. You can remove them with one click.', 'settle-y-lyf' ) . ' ' . $form( 'add', __( 'Add sample listings', 'settle-y-lyf' ), '' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}
	echo '</p></div>';
}
add_action( 'admin_notices', 'syl_samples_notice' );

/**
 * The buttons.
 */
function syl_handle_samples() {
	if ( ! current_user_can( 'syl_manage_settings' ) ) {
		wp_die( esc_html__( 'You do not have access to that.', 'settle-y-lyf' ), 403 );
	}
	check_admin_referer( 'syl_samples' );
	if ( isset( $_POST['syl_do'] ) && 'remove' === $_POST['syl_do'] ) {
		syl_remove_samples();
	} else {
		syl_add_samples();
	}
	wp_safe_redirect( admin_url( 'edit.php?post_type=business_listing' ) );
	exit;
}
add_action( 'admin_post_syl_samples', 'syl_handle_samples' );

/**
 * Keep samples out of search engines.
 */
function syl_samples_robots() {
	if ( is_singular( 'business_listing' ) && syl_is_sample( get_queried_object_id() ) ) {
		add_filter( 'wp_robots', 'wp_robots_no_robots' );
		remove_action( 'wp_head', 'syl_listing_schema' );
	}
}
add_action( 'template_redirect', 'syl_samples_robots' );

add_filter(
	'wp_sitemaps_posts_query_args',
	function ( $args, $type ) {
		if ( 'business_listing' === $type ) {
			$args['post__not_in'] = array_merge( isset( $args['post__not_in'] ) ? $args['post__not_in'] : array(), syl_sample_ids() ); // phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams
		}
		return $args;
	},
	10,
	2
);

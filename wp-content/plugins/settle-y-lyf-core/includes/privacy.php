<?php
/**
 * DPDP Act 2023: consent records, withdrawal, export and erasure (through WordPress's privacy tools),
 * and suggested privacy-policy text.
 *
 * @package SettleYLyf
 */

defined( 'ABSPATH' ) || exit;

/**
 * Member updates WhatsApp / marketing consent from the dashboard.
 */
function syl_handle_consents() {
	syl_verify_nonce( 'syl_consents' );
	$user_id = get_current_user_id();
	if ( ! $user_id ) {
		syl_redirect( syl_login_url() );
	}
	$old            = (array) get_user_meta( $user_id, 'syl_consents', true );
	$new            = syl_consent_from_request();
	$new['privacy'] = ! empty( $old['privacy'] ) ? $old['privacy'] : gmdate( 'c' );
	syl_save_user_consents( $user_id, $new );
	syl_event(
		'consent_changed',
		syl_user_payload( $user_id ) + array(
			'whatsapp'  => $new['whatsapp'] ? 'yes' : 'no',
			'marketing' => $new['marketing'] ? 'yes' : 'no',
		)
	);
	syl_redirect( syl_back_url(), 'consent_saved' );
}
add_action( 'admin_post_syl_consents', 'syl_handle_consents' );

/**
 * Member asks for their account and data to be erased (confirmation email, then staff completes it
 * on Tools → Erase Personal Data).
 */
function syl_handle_erase_request() {
	syl_verify_nonce( 'syl_erase_request' );
	$user = wp_get_current_user();
	if ( ! $user->exists() ) {
		syl_redirect( syl_login_url() );
	}
	$request_id = wp_create_user_request( $user->user_email, 'remove_personal_data' );
	if ( ! is_wp_error( $request_id ) ) {
		wp_send_user_request( $request_id );
	}
	syl_event( 'erasure_requested', syl_user_payload( $user->ID ) );
	syl_redirect( syl_back_url(), 'erase_requested' );
}
add_action( 'admin_post_syl_erase_request', 'syl_handle_erase_request' );

/**
 * Register exporters.
 *
 * @param array $exporters Exporters.
 * @return array
 */
function syl_register_exporters( $exporters ) {
	$exporters['settle-y-lyf'] = array(
		'exporter_friendly_name' => __( 'Business Deal Karo marketplace', 'settle-y-lyf' ),
		'callback'               => 'syl_privacy_export',
	);
	return $exporters;
}
add_filter( 'wp_privacy_personal_data_exporters', 'syl_register_exporters' );

/**
 * Register erasers.
 *
 * @param array $erasers Erasers.
 * @return array
 */
function syl_register_erasers( $erasers ) {
	$erasers['settle-y-lyf'] = array(
		'eraser_friendly_name' => __( 'Business Deal Karo marketplace', 'settle-y-lyf' ),
		'callback'             => 'syl_privacy_erase',
	);
	return $erasers;
}
add_filter( 'wp_privacy_personal_data_erasers', 'syl_register_erasers' );

/**
 * Export personal data.
 *
 * @param string $email Email.
 * @param int    $page  Page.
 * @return array
 */
function syl_privacy_export( $email, $page = 1 ) {
	global $wpdb;
	$items = array();
	$user  = get_user_by( 'email', $email );

	// phpcs:ignore WordPress.DB.DirectDatabaseQuery
	$leads = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . syl_table( 'leads' ) . ' WHERE email = %s OR user_id = %d', $email, $user ? $user->ID : -1 ) );
	foreach ( $leads as $lead ) {
		$items[] = array(
			'group_id'    => 'syl-leads',
			'group_label' => __( 'Enquiries and leads', 'settle-y-lyf' ),
			'item_id'     => 'syl-lead-' . $lead->id,
			'data'        => array(
				array( 'name' => __( 'Date', 'settle-y-lyf' ), 'value' => $lead->created_at ),
				array( 'name' => __( 'Type', 'settle-y-lyf' ), 'value' => $lead->type ),
				array( 'name' => __( 'Name', 'settle-y-lyf' ), 'value' => $lead->name ),
				array( 'name' => __( 'Email', 'settle-y-lyf' ), 'value' => $lead->email ),
				array( 'name' => __( 'Mobile', 'settle-y-lyf' ), 'value' => $lead->phone ),
				array( 'name' => __( 'City', 'settle-y-lyf' ), 'value' => $lead->city ),
				array( 'name' => __( 'Message', 'settle-y-lyf' ), 'value' => $lead->message ),
				array( 'name' => __( 'Source', 'settle-y-lyf' ), 'value' => trim( $lead->source . ' ' . $lead->utm_source . ' ' . $lead->utm_campaign ) ),
				array( 'name' => __( 'Consent', 'settle-y-lyf' ), 'value' => $lead->consent ),
			),
		);
	}

	if ( $user ) {
		$profile = array(
			array( 'name' => __( 'Mobile', 'settle-y-lyf' ), 'value' => syl_user_phone( $user->ID ) ),
			array( 'name' => __( 'City', 'settle-y-lyf' ), 'value' => (string) get_user_meta( $user->ID, 'syl_city', true ) ),
			array( 'name' => __( 'Consents', 'settle-y-lyf' ), 'value' => wp_json_encode( get_user_meta( $user->ID, 'syl_consent_log', true ) ) ),
		);
		foreach ( syl_member_roles() as $role => $label ) {
			foreach ( syl_profile_fields( $role ) as $key => $def ) {
				$value = get_user_meta( $user->ID, 'syl_' . $key, true );
				if ( '' !== $value && array() !== $value && 'file' !== $def['type'] ) {
					$profile[] = array( 'name' => $def['label'], 'value' => is_array( $value ) ? implode( ', ', $value ) : (string) $value );
				}
			}
		}
		$items[] = array(
			'group_id'    => 'syl-profile',
			'group_label' => __( 'Marketplace profile', 'settle-y-lyf' ),
			'item_id'     => 'syl-profile-' . $user->ID,
			'data'        => $profile,
		);

		foreach ( syl_query_ndas( array( 'buyer_id' => $user->ID ), 1000 ) as $nda ) {
			$items[] = array(
				'group_id'    => 'syl-ndas',
				'group_label' => __( 'NDAs', 'settle-y-lyf' ),
				'item_id'     => 'syl-nda-' . $nda->id,
				'data'        => array(
					array( 'name' => __( 'Listing', 'settle-y-lyf' ), 'value' => syl_listing_ref( $nda->listing_id ) ),
					array( 'name' => __( 'Status', 'settle-y-lyf' ), 'value' => $nda->status ),
					array( 'name' => __( 'Requested', 'settle-y-lyf' ), 'value' => $nda->requested_at ),
					array( 'name' => __( 'Signed', 'settle-y-lyf' ), 'value' => (string) $nda->signed_at ),
					array( 'name' => __( 'Signed name', 'settle-y-lyf' ), 'value' => $nda->signed_name ),
					array( 'name' => __( 'IP address', 'settle-y-lyf' ), 'value' => $nda->signed_ip ),
				),
			);
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$messages = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . syl_table( 'messages' ) . ' WHERE sender_id = %d', $user->ID ) );
		foreach ( $messages as $message ) {
			$items[] = array(
				'group_id'    => 'syl-messages',
				'group_label' => __( 'Deal room messages', 'settle-y-lyf' ),
				'item_id'     => 'syl-message-' . $message->id,
				'data'        => array(
					array( 'name' => __( 'Date', 'settle-y-lyf' ), 'value' => $message->created_at ),
					array( 'name' => __( 'Listing', 'settle-y-lyf' ), 'value' => syl_listing_ref( $message->listing_id ) ),
					array( 'name' => __( 'Message', 'settle-y-lyf' ), 'value' => $message->body ),
				),
			);
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$offers = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . syl_table( 'offers' ) . ' WHERE created_by = %d', $user->ID ) );
		foreach ( $offers as $offer ) {
			$items[] = array(
				'group_id'    => 'syl-offers',
				'group_label' => __( 'Offers', 'settle-y-lyf' ),
				'item_id'     => 'syl-offer-' . $offer->id,
				'data'        => array(
					array( 'name' => __( 'Date', 'settle-y-lyf' ), 'value' => $offer->created_at ),
					array( 'name' => __( 'Listing', 'settle-y-lyf' ), 'value' => syl_listing_ref( $offer->listing_id ) ),
					array( 'name' => __( 'Amount', 'settle-y-lyf' ), 'value' => syl_money( $offer->amount ) ),
					array( 'name' => __( 'Terms', 'settle-y-lyf' ), 'value' => $offer->terms ),
					array( 'name' => __( 'Status', 'settle-y-lyf' ), 'value' => $offer->status ),
				),
			);
		}

		foreach ( syl_user_searches( $user->ID ) as $search ) {
			$items[] = array(
				'group_id'    => 'syl-searches',
				'group_label' => __( 'Saved searches', 'settle-y-lyf' ),
				'item_id'     => 'syl-search-' . $search->id,
				'data'        => array(
					array( 'name' => __( 'Search', 'settle-y-lyf' ), 'value' => $search->name ),
					array( 'name' => __( 'Saved', 'settle-y-lyf' ), 'value' => $search->created_at ),
				),
			);
		}
	}

	return array(
		'data' => $items,
		'done' => true,
	);
}

/**
 * Erase personal data. Signed NDAs, offers and deal-room messages are kept as records of a
 * legal agreement (the user is told), but the account's profile, leads, searches and private
 * documents are removed or anonymised.
 *
 * @param string $email Email.
 * @param int    $page  Page.
 * @return array
 */
function syl_privacy_erase( $email, $page = 1 ) {
	global $wpdb;
	$removed  = false;
	$retained = false;
	$messages = array();
	$user     = get_user_by( 'email', $email );

	// phpcs:ignore WordPress.DB.DirectDatabaseQuery
	$count = $wpdb->query(
		$wpdb->prepare(
			'UPDATE ' . syl_table( 'leads' ) . " SET name = %s, email = '', phone = '', city = '', message = '', data = '', referrer = '', page_url = '', updated_at = %s WHERE email = %s OR user_id = %d",
			__( 'Erased', 'settle-y-lyf' ),
			syl_now(),
			$email,
			$user ? $user->ID : -1
		)
	);
	if ( $count ) {
		$removed = true;
	}

	if ( $user ) {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		if ( $wpdb->delete( syl_table( 'searches' ), array( 'user_id' => $user->ID ) ) ) {
			$removed = true;
		}
		foreach ( syl_user_documents( $user->ID ) as $doc ) {
			syl_delete_document( $doc );
			$removed = true;
		}
		$keys = array( 'syl_phone', 'syl_city', 'syl_saved_listings', 'billing_phone' );
		foreach ( syl_member_roles() as $role => $label ) {
			foreach ( array_keys( syl_profile_fields( $role ) ) as $key ) {
				$keys[] = 'syl_' . $key;
			}
		}
		foreach ( $keys as $key ) {
			if ( delete_user_meta( $user->ID, $key ) ) {
				$removed = true;
			}
		}
		if ( syl_query_ndas( array( 'buyer_id' => $user->ID ), 1 ) || syl_seller_listings( $user->ID ) ) {
			$retained   = true;
			$messages[] = __( 'Signed NDAs, offers, deal-room messages and listings are kept as records of agreements, as the law allows. Contact the grievance officer to discuss them.', 'settle-y-lyf' );
		}
	}

	return array(
		'items_removed'  => $removed,
		'items_retained' => $retained,
		'messages'       => $messages,
		'done'           => true,
	);
}

/**
 * Suggested privacy-policy text (Settings → Privacy → Policy guide).
 */
function syl_privacy_policy_content() {
	if ( ! function_exists( 'wp_add_privacy_policy_content' ) ) {
		return;
	}
	$text = '<p>' . __( 'When you sign up, list a business, request details or fill in a form, we collect your name, mobile number, email, city and the details you enter. We record where you came from (page and campaign tags) to measure our marketing.', 'settle-y-lyf' ) . '</p>'
		. '<p>' . __( 'We use this to match buyers and sellers, assign you an advisor and contact you about your request. We send WhatsApp, SMS and marketing emails only if you agree, and you can withdraw that consent at any time from your dashboard.', 'settle-y-lyf' ) . '</p>'
		. '<p>' . __( 'Financial documents you upload are encrypted. Only our staff, the seller, and buyers whose NDA the seller approved can open deal-room documents. When you sign an NDA we store the date, time, IP address, browser and the exact text you signed.', 'settle-y-lyf' ) . '</p>'
		. '<p>' . __( 'You can download or erase your data from your dashboard (Privacy). Records of signed agreements may be kept as the law allows. Our grievance officer\'s contact details are shown in the footer.', 'settle-y-lyf' ) . '</p>';
	wp_add_privacy_policy_content( __( 'Business Deal Karo marketplace', 'settle-y-lyf' ), wp_kses_post( $text ) );
}
add_action( 'admin_init', 'syl_privacy_policy_content' );

/**
 * Member requests an export of their data.
 */
function syl_handle_export_request() {
	syl_verify_nonce( 'syl_export_request' );
	$user = wp_get_current_user();
	if ( ! $user->exists() ) {
		syl_redirect( syl_login_url() );
	}
	$request_id = wp_create_user_request( $user->user_email, 'export_personal_data' );
	if ( ! is_wp_error( $request_id ) ) {
		wp_send_user_request( $request_id );
	}
	syl_redirect( syl_back_url(), 'export_requested' );
}
add_action( 'admin_post_syl_export_request', 'syl_handle_export_request' );

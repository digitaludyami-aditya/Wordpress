<?php
/**
 * NDA gate: a buyer requests details, the seller or staff approves, the buyer signs
 * (click-to-accept with typed name, IP, browser, time and a SHA-256 hash of the exact text),
 * then the full listing and deal room open.
 *
 * External e-sign (Leegality, Digio…) can replace the built-in signing step through the
 * "syl_nda_signing_url" filter; call syl_mark_nda_signed() from its webhook.
 *
 * @package SettleYLyf
 */

defined( 'ABSPATH' ) || exit;

/**
 * NDA statuses.
 *
 * @return array
 */
function syl_nda_statuses() {
	return array(
		'requested' => __( 'Waiting for approval', 'settle-y-lyf' ),
		'approved'  => __( 'Approved – waiting for signature', 'settle-y-lyf' ),
		'signed'    => __( 'Signed – deal room open', 'settle-y-lyf' ),
		'rejected'  => __( 'Declined', 'settle-y-lyf' ),
		'revoked'   => __( 'Access withdrawn', 'settle-y-lyf' ),
	);
}

/**
 * Get an NDA row.
 *
 * @param int $nda_id NDA ID.
 * @return object|null
 */
function syl_get_nda( $nda_id ) {
	global $wpdb;
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery
	return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . syl_table( 'ndas' ) . ' WHERE id = %d', $nda_id ) );
}

/**
 * NDA of a buyer for a listing.
 *
 * @param int $listing_id Listing ID.
 * @param int $buyer_id   Buyer ID.
 * @return object|null
 */
function syl_find_nda( $listing_id, $buyer_id ) {
	global $wpdb;
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery
	return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . syl_table( 'ndas' ) . ' WHERE listing_id = %d AND buyer_id = %d', $listing_id, $buyer_id ) );
}

/**
 * Query NDAs.
 *
 * @param array $where column => value.
 * @param int   $limit Limit.
 * @return array
 */
function syl_query_ndas( $where, $limit = 200 ) {
	global $wpdb;
	$sql  = 'SELECT * FROM ' . syl_table( 'ndas' ) . ' WHERE 1=1';
	$args = array();
	foreach ( $where as $col => $value ) {
		if ( ! in_array( $col, array( 'listing_id', 'buyer_id', 'seller_id', 'status' ), true ) ) {
			continue;
		}
		if ( is_array( $value ) ) {
			$sql .= ' AND ' . $col . ' IN (' . implode( ',', array_fill( 0, count( $value ), '%s' ) ) . ')';
			$args = array_merge( $args, $value );
		} else {
			$sql   .= ' AND ' . $col . ' = %s';
			$args[] = $value;
		}
	}
	$sql   .= ' ORDER BY id DESC LIMIT %d';
	$args[] = (int) $limit;
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.NotPrepared -- placeholders built above.
	return $wpdb->get_results( $wpdb->prepare( $sql, $args ) );
}

/**
 * Whether the user can see the full (private) listing details.
 *
 * @param int $listing_id Listing ID.
 * @param int $user_id    User ID.
 * @return bool
 */
function syl_can_view_private( $listing_id, $user_id = 0 ) {
	$user_id = $user_id ? $user_id : get_current_user_id();
	if ( ! $user_id ) {
		return false;
	}
	if ( syl_can_manage_listing( $listing_id, $user_id ) ) {
		return true;
	}
	$nda = syl_find_nda( $listing_id, $user_id );
	return $nda && 'signed' === $nda->status;
}

/**
 * Who may approve NDA requests: "seller_or_staff" (default) or "staff".
 *
 * @param int $listing_id Listing ID.
 * @param int $user_id    User ID.
 * @return bool
 */
function syl_can_decide_nda( $listing_id, $user_id = 0 ) {
	$user_id = $user_id ? $user_id : get_current_user_id();
	if ( syl_is_staff( $user_id ) ) {
		return true;
	}
	return 'staff' !== syl_setting( 'nda_approver' ) && syl_listing_seller( $listing_id ) === (int) $user_id;
}

/**
 * NDA text for a listing and buyer. Placeholders: {company}, {buyer_name}, {buyer_email},
 * {listing_ref}, {listing_title}, {date}.
 *
 * @param int $listing_id Listing ID.
 * @param int $buyer_id   Buyer ID.
 * @return string
 */
function syl_nda_text( $listing_id, $buyer_id ) {
	$template = trim( (string) syl_setting( 'nda_template' ) );
	if ( ! $template ) {
		$template = syl_default_nda_template();
	}
	$buyer = get_userdata( $buyer_id );
	$repl  = array(
		'{company}'       => syl_setting( 'company_name' ),
		'{buyer_name}'    => syl_user_name( $buyer_id ),
		'{buyer_email}'   => $buyer ? $buyer->user_email : '',
		'{listing_ref}'   => syl_listing_ref( $listing_id ),
		'{listing_title}' => get_the_title( $listing_id ),
		'{date}'          => wp_date( get_option( 'date_format' ) ),
	);
	return strtr( $template, $repl );
}

/**
 * Default NDA wording. Have your legal adviser review and replace it in Settings.
 *
 * @return string
 */
function syl_default_nda_template() {
	return "NON-DISCLOSURE AGREEMENT\n\n"
		. "Date: {date}\n"
		. "Business: {listing_ref} – {listing_title}\n"
		. "Recipient: {buyer_name} ({buyer_email})\n"
		. "Facilitator: {company}\n\n"
		. "1. Purpose. The Recipient wants to evaluate a possible purchase of, or investment in, the Business. The seller of the Business (the \"Seller\") will share information through {company} for that purpose only.\n\n"
		. "2. Confidential information. All information about the Business that is not shown publicly on the listing, including its name, owners, address, customers, suppliers, staff, financial statements, contracts, documents in the deal room and the fact that the Business is for sale.\n\n"
		. "3. Obligations. The Recipient will (a) keep the confidential information secret; (b) use it only to evaluate the transaction; (c) not contact the Business's employees, customers, suppliers or landlord without the Seller's written consent; (d) share it only with their professional advisers or financiers who need to know it and who are bound by the same duty; and (e) not copy, download or record documents except as the deal room allows.\n\n"
		. "4. Exceptions. Information that is already public through no fault of the Recipient, that the Recipient already lawfully had, or that must be disclosed by law or a court order (after telling the Seller where the law allows).\n\n"
		. "5. Return. On request, or if the Recipient decides not to proceed, the Recipient will delete or return all confidential information.\n\n"
		. "6. No obligation. Neither party must proceed with any transaction. {company} does not guarantee the accuracy of the information or the outcome of any deal.\n\n"
		. "7. Non-circumvention. For 24 months the Recipient will not deal with the Seller about the Business except through {company}.\n\n"
		. "8. Duration and remedies. These obligations last for 3 years from the date above. A breach may cause harm that money cannot fully repair, and the Seller and {company} may seek an injunction as well as damages.\n\n"
		. "9. Law. This agreement is governed by the laws of India. Courts at the registered office of {company} have jurisdiction.\n\n"
		. "10. Electronic acceptance. The Recipient accepts this agreement electronically under the Information Technology Act, 2000 by typing their name and clicking \"I agree and sign\". The date, time, IP address and browser are recorded.";
}

/**
 * Buyer requests details (NDA) for a listing.
 */
function syl_handle_nda_request() {
	syl_verify_nonce( 'syl_nda_request' );
	$listing_id = isset( $_POST['syl_listing_id'] ) ? absint( $_POST['syl_listing_id'] ) : 0;
	$back       = $listing_id ? get_permalink( $listing_id ) : syl_page_url( 'listings' );
	$user_id    = get_current_user_id();
	if ( ! $user_id ) {
		syl_redirect( syl_login_url( $back ) );
	}
	if ( 'business_listing' !== get_post_type( $listing_id ) || 'publish' !== get_post_status( $listing_id ) || 'sold' === syl_sale_status( $listing_id ) || syl_is_sample( $listing_id ) ) {
		syl_redirect( $back, 'denied' );
	}
	if ( syl_listing_seller( $listing_id ) === $user_id ) {
		syl_redirect( $back, 'denied' );
	}
	if ( syl_find_nda( $listing_id, $user_id ) ) {
		syl_redirect( $back, 'nda_exists' );
	}
	$message = isset( $_POST['syl_message'] ) ? mb_substr( sanitize_textarea_field( wp_unslash( $_POST['syl_message'] ) ), 0, 1000 ) : '';

	global $wpdb;
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery
	$ok = $wpdb->insert(
		syl_table( 'ndas' ),
		array(
			'listing_id'   => $listing_id,
			'buyer_id'     => $user_id,
			'seller_id'    => syl_listing_seller( $listing_id ),
			'status'       => 'requested',
			'message'      => $message,
			'requested_at' => syl_now(),
		)
	);
	if ( ! $ok ) {
		syl_redirect( $back, 'nda_exists' );
	}
	$nda_id = (int) $wpdb->insert_id;

	if ( ! syl_user_has_role( 'syl_buyer', $user_id ) && ! syl_is_staff( $user_id ) ) {
		( new WP_User( $user_id ) )->add_role( 'syl_buyer' );
	}
	syl_log_activity( $listing_id, 'nda_requested', $nda_id );

	$seller    = syl_listing_seller( $listing_id );
	$seller_u  = get_userdata( $seller );
	$advisor   = syl_user_advisor( $seller );
	$buyer_adv = syl_user_advisor( $user_id );
	$buyer_sum = syl_buyer_summary( $user_id );
	$emails    = array();
	if ( $seller_u && 'staff' !== syl_setting( 'nda_approver' ) ) {
		$emails[] = array(
			$seller_u->user_email,
			/* translators: %s: listing ref */
			sprintf( __( 'A buyer wants details of %s', 'settle-y-lyf' ), syl_listing_ref( $listing_id ) ),
			sprintf(
				/* translators: 1: name, 2: title, 3: buyer summary, 4: link */
				__( "Hello %1\$s,\n\nA buyer asked for the full details of \"%2\$s\".\n\n%3\$s\n\nApprove or decline the request in your dashboard. They see your business name only after you approve and they sign the NDA.\n\n%4\$s", 'settle-y-lyf' ),
				esc_html( syl_user_name( $seller ) ),
				esc_html( get_the_title( $listing_id ) ),
				esc_html( $buyer_sum ),
				esc_url( syl_dashboard_url( 'requests' ) )
			),
		);
	}
	$emails[] = array(
		syl_staff_emails( $advisor ),
		/* translators: %s: listing ref */
		sprintf( __( 'NDA request for %s', 'settle-y-lyf' ), syl_listing_ref( $listing_id ) ),
		sprintf(
			/* translators: 1: title, 2: buyer name, 3: email, 4: phone, 5: summary, 6: message, 7: link */
			__( "Listing: %1\$s\nBuyer: %2\$s, %3\$s, %4\$s\n%5\$s\n\nMessage: %6\$s\n\n%7\$s", 'settle-y-lyf' ),
			esc_html( get_the_title( $listing_id ) ),
			esc_html( syl_user_name( $user_id ) ),
			esc_html( get_userdata( $user_id )->user_email ),
			esc_html( syl_user_phone( $user_id ) ),
			esc_html( $buyer_sum ),
			esc_html( $message ),
			admin_url( 'admin.php?page=syl-ndas' )
		),
	);
	syl_event(
		'nda_requested',
		syl_listing_payload( $listing_id ) + syl_user_payload( $user_id, 'buyer_' ) + syl_user_payload( $seller, 'seller_' ) + array(
			'nda_id'            => $nda_id,
			'buyer_advisor'     => $buyer_adv ? syl_user_name( $buyer_adv ) : '',
			'message'           => $message,
		),
		$emails
	);

	syl_create_lead(
		array(
			'type'       => 'listing_enquiry',
			'status'     => 'signed_up',
			'name'       => syl_user_name( $user_id ),
			'email'      => get_userdata( $user_id )->user_email,
			'phone'      => syl_user_phone( $user_id ),
			'city'       => (string) get_user_meta( $user_id, 'syl_city', true ),
			'user_id'    => $user_id,
			'listing_id' => $listing_id,
			'source'     => 'nda_request',
			'page_url'   => get_permalink( $listing_id ),
			'message'    => $message,
		)
	);

	syl_redirect( $back, 'nda_requested' );
}
add_action( 'admin_post_syl_nda_request', 'syl_handle_nda_request' );

/**
 * One-line buyer summary for sellers (no contact details).
 *
 * @param int $user_id Buyer ID.
 * @return string
 */
function syl_buyer_summary( $user_id ) {
	$parts = array();
	$type  = get_user_meta( $user_id, 'syl_buyer_type', true );
	if ( 'company' === $type ) {
		$company = get_user_meta( $user_id, 'syl_company_name', true );
		$parts[] = $company ? sprintf( /* translators: %s: company */ __( 'Company buyer (%s)', 'settle-y-lyf' ), $company ) : __( 'Company buyer', 'settle-y-lyf' );
	} elseif ( 'individual' === $type ) {
		$parts[] = __( 'Individual buyer', 'settle-y-lyf' );
	}
	$city = get_user_meta( $user_id, 'syl_city', true );
	if ( $city ) {
		/* translators: %s: city */
		$parts[] = sprintf( __( 'based in %s', 'settle-y-lyf' ), $city );
	}
	$max = (int) get_user_meta( $user_id, 'syl_budget_max', true );
	if ( $max ) {
		/* translators: %s: amount */
		$parts[] = sprintf( __( 'budget up to %s', 'settle-y-lyf' ), syl_money( $max, true ) );
	}
	if ( syl_user_documents( $user_id, 'proof_of_funds' ) ) {
		$parts[] = __( 'proof of funds shared with our team', 'settle-y-lyf' );
	}
	return $parts ? ucfirst( implode( ', ', $parts ) ) . '.' : __( 'Buyer profile not completed yet.', 'settle-y-lyf' );
}

/**
 * Seller or staff approves, declines or revokes an NDA request.
 */
function syl_handle_nda_decision() {
	syl_verify_nonce( 'syl_nda_decision' );
	$nda_id   = isset( $_POST['syl_nda_id'] ) ? absint( $_POST['syl_nda_id'] ) : 0;
	$decision = isset( $_POST['syl_decision'] ) ? sanitize_key( wp_unslash( $_POST['syl_decision'] ) ) : '';
	$nda      = syl_get_nda( $nda_id );
	if ( ! $nda || ! in_array( $decision, array( 'approve', 'reject', 'revoke', 'restore' ), true ) || ! syl_can_decide_nda( $nda->listing_id ) ) {
		syl_redirect( syl_dashboard_url(), 'denied' );
	}
	$result = syl_decide_nda( $nda, $decision );
	syl_redirect( syl_back_url(), $result );
}
add_action( 'admin_post_syl_nda_decision', 'syl_handle_nda_decision' );

/**
 * Apply an NDA decision.
 *
 * @param object $nda      NDA row.
 * @param string $decision approve|reject|revoke|restore.
 * @return string Notice key.
 */
function syl_decide_nda( $nda, $decision ) {
	global $wpdb;
	$allowed = array(
		'approve' => array( 'requested', 'rejected' ),
		'reject'  => array( 'requested', 'approved' ),
		'revoke'  => array( 'signed', 'approved' ),
		'restore' => array( 'revoked' ),
	);
	if ( ! in_array( $nda->status, $allowed[ $decision ], true ) ) {
		return 'denied';
	}
	$map    = array(
		'approve' => 'approved',
		'reject'  => 'rejected',
		'revoke'  => 'revoked',
		'restore' => $nda->signed_at ? 'signed' : 'approved',
	);
	$status = $map[ $decision ];
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery
	$wpdb->update(
		syl_table( 'ndas' ),
		array(
			'status'     => $status,
			'decided_at' => syl_now(),
			'decided_by' => get_current_user_id(),
		),
		array( 'id' => $nda->id )
	);
	syl_log_activity( $nda->listing_id, 'nda_' . $decision, $nda->id, '', $nda->id );

	$buyer   = get_userdata( $nda->buyer_id );
	$payload = syl_listing_payload( $nda->listing_id ) + syl_user_payload( $nda->buyer_id, 'buyer_' ) + array( 'nda_id' => (int) $nda->id );
	$emails  = array();
	if ( 'approved' === $status && $buyer ) {
		$payload['sign_url'] = syl_nda_sign_url( $nda->id );
		$emails[]            = array(
			$buyer->user_email,
			/* translators: %s: listing ref */
			sprintf( __( 'Approved: sign the NDA for %s', 'settle-y-lyf' ), syl_listing_ref( $nda->listing_id ) ),
			sprintf(
				/* translators: 1: name, 2: title, 3: link */
				__( "Hello %1\$s,\n\nYour request for \"%2\$s\" was approved. Sign the NDA to see the full details and open the deal room:\n\n%3\$s", 'settle-y-lyf' ),
				esc_html( syl_user_name( $nda->buyer_id ) ),
				esc_html( get_the_title( $nda->listing_id ) ),
				esc_url( $payload['sign_url'] )
			),
		);
		syl_event( 'nda_approved', $payload, $emails );
		return 'nda_approved';
	}
	if ( 'rejected' === $status && $buyer ) {
		$emails[] = array(
			$buyer->user_email,
			/* translators: %s: listing ref */
			sprintf( __( 'Update on your request for %s', 'settle-y-lyf' ), syl_listing_ref( $nda->listing_id ) ),
			sprintf(
				/* translators: 1: name, 2: title, 3: listings URL */
				__( "Hello %1\$s,\n\nThe seller of \"%2\$s\" is not sharing details with new buyers at the moment. Your advisor can suggest similar businesses.\n\nBrowse more: %3\$s", 'settle-y-lyf' ),
				esc_html( syl_user_name( $nda->buyer_id ) ),
				esc_html( get_the_title( $nda->listing_id ) ),
				esc_url( syl_page_url( 'listings' ) )
			),
		);
		syl_event( 'nda_rejected', $payload, $emails );
		return 'nda_rejected';
	}
	if ( 'revoked' === $status ) {
		syl_event( 'nda_revoked', $payload );
		return 'nda_revoked';
	}
	return 'status';
}

/**
 * Where a buyer signs an approved NDA.
 *
 * @param int $nda_id NDA ID.
 * @return string
 */
function syl_nda_sign_url( $nda_id ) {
	$url = syl_dashboard_url( 'nda', array( 'nda' => (int) $nda_id ) );
	return (string) apply_filters( 'syl_nda_signing_url', $url, $nda_id );
}

/**
 * Buyer signs the NDA (click-to-accept).
 */
function syl_handle_nda_sign() {
	syl_verify_nonce( 'syl_nda_sign' );
	$nda_id = isset( $_POST['syl_nda_id'] ) ? absint( $_POST['syl_nda_id'] ) : 0;
	$nda    = syl_get_nda( $nda_id );
	$back   = syl_back_url();
	if ( ! $nda || (int) $nda->buyer_id !== get_current_user_id() || 'approved' !== $nda->status ) {
		syl_redirect( syl_dashboard_url(), 'denied' );
	}
	$name  = isset( $_POST['syl_signed_name'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['syl_signed_name'] ) ) ) : '';
	$agree = ! empty( $_POST['syl_agree'] );
	$hash  = isset( $_POST['syl_nda_hash'] ) ? sanitize_text_field( wp_unslash( $_POST['syl_nda_hash'] ) ) : '';
	$text  = syl_nda_text( $nda->listing_id, $nda->buyer_id );
	if ( mb_strlen( $name ) < 3 || ! $agree ) {
		syl_redirect( $back, 'nda_sign_error' );
	}
	if ( ! hash_equals( hash( 'sha256', $text ), $hash ) ) {
		// The wording changed while the page was open; show it again.
		syl_form_error( __( 'The NDA wording was updated. Please read it again and sign.', 'settle-y-lyf' ) );
		syl_redirect( $back );
	}
	syl_mark_nda_signed( $nda_id, $name, $text );
	syl_redirect( syl_dashboard_url( 'dealroom', array( 'nda' => $nda_id ) ), 'nda_signed' );
}
add_action( 'admin_post_syl_nda_sign', 'syl_handle_nda_sign' );

/**
 * Record a signature. Also callable from an e-sign provider's webhook handler.
 *
 * @param int    $nda_id       NDA ID.
 * @param string $signed_name  Name typed by the buyer (or returned by the e-sign provider).
 * @param string $text         Exact text signed.
 * @param string $external_ref Reference from an e-sign provider.
 */
function syl_mark_nda_signed( $nda_id, $signed_name, $text, $external_ref = '' ) {
	global $wpdb;
	$nda = syl_get_nda( $nda_id );
	if ( ! $nda ) {
		return;
	}
	$ua = isset( $_SERVER['HTTP_USER_AGENT'] ) ? mb_substr( sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ), 0, 255 ) : '';
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery
	$wpdb->update(
		syl_table( 'ndas' ),
		array(
			'status'       => 'signed',
			'signed_at'    => syl_now(),
			'signed_name'  => mb_substr( $signed_name, 0, 190 ),
			'signed_ip'    => $external_ref ? 'e-sign' : syl_client_ip(),
			'signed_ua'    => $external_ref ? 'e-sign' : $ua,
			'nda_hash'     => hash( 'sha256', $text ),
			'nda_text'     => $text,
			'external_ref' => mb_substr( $external_ref, 0, 190 ),
		),
		array( 'id' => $nda_id )
	);
	syl_log_activity( $nda->listing_id, 'nda_signed', $nda_id, '', $nda_id, $nda->buyer_id );

	$nda     = syl_get_nda( $nda_id );
	$buyer   = get_userdata( $nda->buyer_id );
	$seller  = get_userdata( $nda->seller_id );
	$advisor = syl_user_advisor( $nda->seller_id );
	$record  = syl_nda_record_text( $nda );
	$emails  = array();
	if ( $buyer ) {
		$emails[] = array(
			$buyer->user_email,
			/* translators: %s: listing ref */
			sprintf( __( 'Your signed NDA for %s', 'settle-y-lyf' ), syl_listing_ref( $nda->listing_id ) ),
			sprintf(
				/* translators: 1: deal room link, 2: record */
				__( "Thank you for signing. The full details and the deal room are open: %1\$s\n\nA copy of what you signed:\n\n%2\$s", 'settle-y-lyf' ),
				esc_url( syl_dashboard_url( 'dealroom', array( 'nda' => $nda_id ) ) ),
				esc_html( $record )
			),
		);
	}
	$recipients = syl_staff_emails( $advisor );
	if ( $seller ) {
		$recipients[] = $seller->user_email;
	}
	$emails[] = array(
		array_unique( $recipients ),
		/* translators: %s: listing ref */
		sprintf( __( 'NDA signed for %s', 'settle-y-lyf' ), syl_listing_ref( $nda->listing_id ) ),
		sprintf(
			/* translators: 1: summary, 2: link */
			__( "A buyer signed the NDA and can now see the full details.\n\n%1\$s\n\nDeal room: %2\$s", 'settle-y-lyf' ),
			esc_html( syl_buyer_summary( $nda->buyer_id ) ),
			esc_url( syl_dashboard_url( 'dealroom', array( 'nda' => $nda_id ) ) )
		),
	);
	syl_event(
		'nda_signed',
		syl_listing_payload( $nda->listing_id ) + syl_user_payload( $nda->buyer_id, 'buyer_' ) + syl_user_payload( $nda->seller_id, 'seller_' ) + array(
			'nda_id'       => (int) $nda_id,
			'signed_at'    => $nda->signed_at,
			'dealroom_url' => syl_dashboard_url( 'dealroom', array( 'nda' => $nda_id ) ),
		),
		$emails
	);
}

/**
 * Text record of a signed NDA (agreement + signature block).
 *
 * @param object $nda NDA row.
 * @return string
 */
function syl_nda_record_text( $nda ) {
	return $nda->nda_text . "\n\n----\n"
		. sprintf( 'Signed by: %s', $nda->signed_name ) . "\n"
		. sprintf( 'Account: %s (user #%d)', get_userdata( $nda->buyer_id ) ? get_userdata( $nda->buyer_id )->user_email : '', $nda->buyer_id ) . "\n"
		. sprintf( 'Date and time (UTC): %s', $nda->signed_at ) . "\n"
		. sprintf( 'IP address: %s', $nda->signed_ip ) . "\n"
		. sprintf( 'Browser: %s', $nda->signed_ua ) . "\n"
		. sprintf( 'SHA-256 of agreement text: %s', $nda->nda_hash ) . "\n"
		. ( $nda->external_ref ? sprintf( 'E-sign reference: %s', $nda->external_ref ) . "\n" : '' );
}

/**
 * Download a signed NDA record as a text file (buyer, seller or staff).
 */
function syl_download_nda() {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- nonce checked below.
	if ( empty( $_GET['syl_nda_record'] ) ) {
		return;
	}
	$nda_id = absint( $_GET['syl_nda_record'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	check_admin_referer( 'syl_nda_record_' . $nda_id );
	$nda = syl_get_nda( $nda_id );
	if ( ! $nda || 'signed' !== $nda->status && 'revoked' !== $nda->status || ! $nda->signed_at ) {
		wp_die( esc_html__( 'Not found.', 'settle-y-lyf' ), 404 );
	}
	$user = get_current_user_id();
	if ( (int) $nda->buyer_id !== $user && ! syl_can_manage_listing( $nda->listing_id ) ) {
		wp_die( esc_html__( 'You do not have access to that.', 'settle-y-lyf' ), 403 );
	}
	syl_no_cache();
	header( 'Content-Type: text/plain; charset=utf-8' );
	header( 'Content-Disposition: attachment; filename="NDA-' . syl_listing_ref( $nda->listing_id ) . '-' . (int) $nda->id . '.txt"' );
	echo syl_nda_record_text( $nda ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- plain text download.
	exit;
}
add_action( 'template_redirect', 'syl_download_nda' );
add_action( 'admin_init', 'syl_download_nda' );

/**
 * Link to download a signed NDA record.
 *
 * @param int $nda_id NDA ID.
 * @return string
 */
function syl_nda_record_url( $nda_id ) {
	return wp_nonce_url( add_query_arg( 'syl_nda_record', (int) $nda_id, home_url( '/' ) ), 'syl_nda_record_' . (int) $nda_id );
}

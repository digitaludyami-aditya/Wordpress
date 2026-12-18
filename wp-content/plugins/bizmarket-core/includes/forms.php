<?php
/**
 * Front-end form handlers: listing submission, buyer inquiry,
 * save/unsave listing, and seller status changes.
 *
 * All forms post to admin-post.php and redirect back with a bm_notice arg.
 *
 * @package BizMarket
 */

defined( 'ABSPATH' ) || exit;

add_action( 'admin_post_bm_submit_listing', 'bm_handle_submit_listing' );
add_action( 'admin_post_nopriv_bm_submit_listing', 'bm_require_login' );
add_action( 'admin_post_bm_send_inquiry', 'bm_handle_inquiry' );
add_action( 'admin_post_nopriv_bm_send_inquiry', 'bm_handle_inquiry' );
add_action( 'admin_post_bm_toggle_save', 'bm_handle_toggle_save' );
add_action( 'admin_post_nopriv_bm_toggle_save', 'bm_require_login' );
add_action( 'admin_post_bm_submit_buyer', 'bm_handle_submit_buyer' );
add_action( 'admin_post_nopriv_bm_submit_buyer', 'bm_require_login' );
add_action( 'admin_post_bm_advisor_request', 'bm_handle_advisor_request' );
add_action( 'admin_post_nopriv_bm_advisor_request', 'bm_handle_advisor_request' );
add_action( 'admin_post_bm_set_status', 'bm_handle_set_status' );
add_action( 'admin_post_nopriv_bm_set_status', 'bm_require_login' );

/**
 * Send logged-out visitors to the login screen.
 */
function bm_require_login() {
	$back = wp_get_referer() ? wp_get_referer() : home_url( '/' );
	wp_safe_redirect( wp_login_url( $back ) );
	exit;
}

/**
 * Key for the transient holding a user's form errors and old input.
 *
 * @return string
 */
function bm_form_state_key() {
	return 'bm_form_state_' . get_current_user_id();
}

/**
 * Handle the "Sell your business" form (create or edit).
 */
function bm_handle_submit_listing() {
	check_admin_referer( 'bm_submit_listing', 'bm_nonce' );

	$user_id = get_current_user_id();
	$post    = wp_unslash( $_POST );
	$edit_id = isset( $post['listing_id'] ) ? absint( $post['listing_id'] ) : 0;

	if ( $edit_id ) {
		$existing = get_post( $edit_id );
		if ( ! $existing || 'business_listing' !== $existing->post_type || ! current_user_can( 'edit_post', $edit_id ) && (int) $existing->post_author !== $user_id ) {
			wp_die( esc_html__( 'You cannot edit this listing.', 'bizmarket' ), 403 );
		}
	}

	$title    = isset( $post['bm_title'] ) ? sanitize_text_field( $post['bm_title'] ) : '';
	$summary  = isset( $post['bm_summary'] ) ? sanitize_textarea_field( $post['bm_summary'] ) : '';
	$content  = isset( $post['bm_description'] ) ? wp_kses_post( $post['bm_description'] ) : '';
	$industry = isset( $post['bm_industry'] ) ? absint( $post['bm_industry'] ) : 0;
	$location = isset( $post['bm_location'] ) ? sanitize_text_field( $post['bm_location'] ) : '';
	$fields   = isset( $post['bm'] ) && is_array( $post['bm'] ) ? $post['bm'] : array();
	$price    = bm_sanitize_field( bm_fields()['asking_price'], isset( $fields['asking_price'] ) ? $fields['asking_price'] : '' );

	$errors = array();
	if ( mb_strlen( $title ) < 5 ) {
		$errors[] = __( 'Add a headline of at least 5 characters.', 'bizmarket' );
	}
	if ( mb_strlen( wp_strip_all_tags( $content ) ) < 40 ) {
		$errors[] = __( 'Describe the business in at least 40 characters.', 'bizmarket' );
	}
	if ( ! $industry || ! term_exists( $industry, 'industry' ) ) {
		$errors[] = __( 'Choose an industry.', 'bizmarket' );
	}
	if ( '' === $location ) {
		$errors[] = __( 'Enter the city or region.', 'bizmarket' );
	}
	if ( $price <= 0 ) {
		$errors[] = __( 'Enter an asking price.', 'bizmarket' );
	}

	$image_error = bm_validate_image_upload();
	if ( $image_error ) {
		$errors[] = $image_error;
	}

	$back = bm_page_url( 'submit', $edit_id ? array( 'edit' => $edit_id ) : array() );

	if ( $errors ) {
		set_transient(
			bm_form_state_key(),
			array(
				'errors' => $errors,
				'old'    => array(
					'bm_title'       => $title,
					'bm_summary'     => $summary,
					'bm_description' => $content,
					'bm_industry'    => $industry,
					'bm_location'    => $location,
					'bm'             => array_map( 'sanitize_text_field', array_filter( $fields, 'is_scalar' ) ),
				),
			),
			10 * MINUTE_IN_SECONDS
		);
		wp_safe_redirect( add_query_arg( 'bm_error', 1, $back ) . '#bm-form' );
		exit;
	}

	$needs_review = bm_setting( 'require_approval', 1 ) && ! current_user_can( 'publish_posts' );
	$status       = $needs_review ? 'pending' : 'publish';

	$postarr = array(
		'post_type'    => 'business_listing',
		'post_title'   => $title,
		'post_excerpt' => $summary,
		'post_content' => $content,
		'post_status'  => $status,
	);

	if ( $edit_id ) {
		$postarr['ID'] = $edit_id;
		$listing_id    = wp_update_post( $postarr, true );
	} else {
		$postarr['post_author'] = $user_id;
		$listing_id             = wp_insert_post( $postarr, true );
	}

	if ( is_wp_error( $listing_id ) ) {
		wp_die( esc_html( $listing_id->get_error_message() ) );
	}

	wp_set_object_terms( $listing_id, array( $industry ), 'industry' );
	bm_assign_location( $listing_id, $location );

	// Sellers manage financials and details; status changes go through the dashboard.
	bm_save_fields( $listing_id, $fields, current_user_can( 'manage_options' ), array( 'deal', 'financials', 'details' ) );
	if ( ! $edit_id ) {
		update_post_meta( $listing_id, '_bm_listing_status', 'active' );
		update_post_meta( $listing_id, '_bm_featured', 0 );
		update_post_meta( $listing_id, '_bm_verified', 0 );
	}

	bm_attach_uploaded_image( $listing_id );

	if ( $needs_review ) {
		bm_notify_new_submission( $listing_id, (bool) $edit_id );
	}

	delete_transient( bm_form_state_key() );

	$notice = $needs_review ? 'submitted' : ( $edit_id ? 'updated' : 'published' );
	wp_safe_redirect( bm_page_url( 'dashboard', array( 'bm_notice' => $notice ) ) );
	exit;
}

/**
 * Assign a location term by name, reusing an existing term or creating it.
 *
 * @param int    $listing_id Listing.
 * @param string $location   Location name.
 */
function bm_assign_location( $listing_id, $location ) {
	$location = mb_substr( trim( preg_replace( '/\s+/', ' ', $location ) ), 0, 60 );
	if ( '' === $location ) {
		return;
	}
	$term = get_term_by( 'name', $location, 'business_location' );
	if ( ! $term ) {
		$created = wp_insert_term( $location, 'business_location' );
		if ( is_wp_error( $created ) ) {
			return;
		}
		$term_id = (int) $created['term_id'];
	} else {
		$term_id = (int) $term->term_id;
	}
	wp_set_object_terms( $listing_id, array( $term_id ), 'business_location' );
}

/**
 * Validate the optional photo upload.
 *
 * @return string Error message or empty string.
 */
function bm_validate_image_upload() {
	// phpcs:ignore WordPress.Security.NonceVerification.Missing -- nonce checked by caller.
	if ( empty( $_FILES['bm_image']['name'] ) ) {
		return '';
	}
	// phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.ValidatedSanitizedInput
	$file = $_FILES['bm_image'];
	if ( ! empty( $file['error'] ) ) {
		return __( 'The photo could not be uploaded. Please try another file.', 'bizmarket' );
	}
	if ( (int) $file['size'] > 5 * MB_IN_BYTES ) {
		return __( 'The photo must be 5 MB or smaller.', 'bizmarket' );
	}
	$check = wp_check_filetype_and_ext( $file['tmp_name'], $file['name'], bm_image_mimes() );
	if ( empty( $check['type'] ) ) {
		return __( 'The photo must be a JPG, PNG or WebP image.', 'bizmarket' );
	}
	return '';
}

/**
 * Allowed image types.
 *
 * @return array
 */
function bm_image_mimes() {
	return array(
		'jpg|jpeg|jpe' => 'image/jpeg',
		'png'          => 'image/png',
		'webp'         => 'image/webp',
	);
}

/**
 * Store the uploaded photo as the listing's featured image.
 *
 * @param int $listing_id Listing.
 */
function bm_attach_uploaded_image( $listing_id ) {
	// phpcs:ignore WordPress.Security.NonceVerification.Missing -- nonce checked by caller.
	if ( empty( $_FILES['bm_image']['name'] ) ) {
		return;
	}
	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/media.php';
	require_once ABSPATH . 'wp-admin/includes/image.php';

	$attachment_id = media_handle_upload(
		'bm_image',
		$listing_id,
		array(),
		array(
			'test_form' => false,
			'mimes'     => bm_image_mimes(),
		)
	);
	if ( ! is_wp_error( $attachment_id ) ) {
		set_post_thumbnail( $listing_id, $attachment_id );
	}
}

/**
 * Tell the site team a listing needs review.
 *
 * @param int  $listing_id Listing.
 * @param bool $is_edit    Whether this was an edit.
 */
function bm_notify_new_submission( $listing_id, $is_edit ) {
	$subject = sprintf(
		/* translators: 1: site name, 2: listing title */
		$is_edit ? __( '[%1$s] Listing updated and awaiting review: %2$s', 'bizmarket' ) : __( '[%1$s] New listing awaiting review: %2$s', 'bizmarket' ),
		wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ),
		get_post_field( 'post_title', $listing_id )
	);
	$body = sprintf(
		/* translators: 1: listing title, 2: asking price, 3: review URL */
		__( "Listing: %1\$s\nAsking price: %2\$s\n\nReview it here:\n%3\$s", 'bizmarket' ),
		get_post_field( 'post_title', $listing_id ),
		bm_money( bm_get( 'asking_price', $listing_id ) ),
		admin_url( 'post.php?action=edit&post=' . $listing_id )
	);
	wp_mail( bm_notify_email(), $subject, $body );
}

/**
 * Handle a buyer inquiry about a listing.
 */
function bm_handle_inquiry() {
	$post       = wp_unslash( $_POST );
	$listing_id = isset( $post['listing_id'] ) ? absint( $post['listing_id'] ) : 0;
	check_admin_referer( 'bm_inquiry_' . $listing_id, 'bm_nonce' );

	$listing = get_post( $listing_id );
	if ( ! $listing || ! in_array( $listing->post_type, array( 'business_listing', 'buyer_request' ), true ) || 'publish' !== $listing->post_status ) {
		wp_die( esc_html__( 'This listing is not available.', 'bizmarket' ), 404 );
	}

	$back = get_permalink( $listing_id );

	// Honeypot: real people never fill this hidden field.
	if ( ! empty( $post['bm_website'] ) ) {
		wp_safe_redirect( add_query_arg( 'bm_notice', 'inquiry_sent', $back ) . '#contact' );
		exit;
	}

	$name    = isset( $post['bm_name'] ) ? sanitize_text_field( $post['bm_name'] ) : '';
	$email   = isset( $post['bm_email'] ) ? sanitize_email( $post['bm_email'] ) : '';
	$phone   = isset( $post['bm_phone'] ) ? sanitize_text_field( $post['bm_phone'] ) : '';
	$capital = isset( $post['bm_capital'] ) ? sanitize_text_field( $post['bm_capital'] ) : '';
	$message = isset( $post['bm_message'] ) ? sanitize_textarea_field( $post['bm_message'] ) : '';
	$agree   = ! empty( $post['bm_confidential'] );

	if ( '' === $name || ! is_email( $email ) || mb_strlen( $message ) < 10 || ! $agree ) {
		wp_safe_redirect( add_query_arg( 'bm_notice', 'inquiry_error', $back ) . '#contact' );
		exit;
	}

	$ip        = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
	$throttle  = 'bm_inq_' . md5( $ip . '|' . strtolower( $email ) );
	if ( get_transient( $throttle ) ) {
		wp_safe_redirect( add_query_arg( 'bm_notice', 'slow_down', $back ) . '#contact' );
		exit;
	}
	set_transient( $throttle, 1, MINUTE_IN_SECONDS );

	$seller_id  = (int) $listing->post_author;
	$inquiry_id = wp_insert_post(
		array(
			'post_type'    => 'bm_inquiry',
			'post_status'  => 'publish',
			/* translators: 1: buyer name, 2: listing title */
			'post_title'   => sprintf( __( '%1$s — %2$s', 'bizmarket' ), $name, $listing->post_title ),
			'post_content' => $message,
			'post_author'  => $seller_id,
		)
	);

	if ( $inquiry_id && ! is_wp_error( $inquiry_id ) ) {
		update_post_meta( $inquiry_id, '_bm_listing_id', $listing_id );
		update_post_meta( $inquiry_id, '_bm_seller_id', $seller_id );
		update_post_meta( $inquiry_id, '_bm_name', $name );
		update_post_meta( $inquiry_id, '_bm_email', $email );
		update_post_meta( $inquiry_id, '_bm_phone', $phone );
		update_post_meta( $inquiry_id, '_bm_capital', $capital );
		update_post_meta( $inquiry_id, '_bm_buyer_id', get_current_user_id() );
	}

	$seller  = get_userdata( $seller_id );
	$subject = sprintf(
		/* translators: 1: site name, 2: listing title */
		'buyer_request' === $listing->post_type ? __( '[%1$s] A seller responded to your request: %2$s', 'bizmarket' ) : __( '[%1$s] New buyer inquiry: %2$s', 'bizmarket' ),
		wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ),
		$listing->post_title
	);
	$body = sprintf(
		/* translators: 1: listing, 2: name, 3: email, 4: phone, 5: capital, 6: message, 7: dashboard URL */
		__( "You have a new message about \"%1\$s\".\n\nName: %2\$s\nEmail: %3\$s\nPhone: %4\$s\nCapital / deal size: %5\$s\n\nMessage:\n%6\$s\n\nThe sender agreed to keep all shared information confidential.\nSee all messages: %7\$s", 'bizmarket' ),
		$listing->post_title,
		$name,
		$email,
		$phone ? $phone : '—',
		$capital ? $capital : '—',
		$message,
		bm_page_url( 'dashboard' )
	);
	$headers = array( 'Reply-To: ' . $name . ' <' . $email . '>' );

	$recipients = array( bm_notify_email() );
	if ( $seller && is_email( $seller->user_email ) ) {
		array_unshift( $recipients, $seller->user_email );
	}
	wp_mail( array_unique( $recipients ), $subject, $body, $headers );

	wp_safe_redirect( add_query_arg( 'bm_notice', 'inquiry_sent', $back ) . '#contact' );
	exit;
}

/**
 * Save or unsave a listing for the current user.
 */
function bm_handle_toggle_save() {
	$listing_id = isset( $_POST['listing_id'] ) ? absint( $_POST['listing_id'] ) : 0;
	check_admin_referer( 'bm_toggle_save_' . $listing_id, 'bm_nonce' );

	if ( 'business_listing' !== get_post_type( $listing_id ) ) {
		wp_die( esc_html__( 'Listing not found.', 'bizmarket' ), 404 );
	}

	$ids = bm_saved_ids();
	if ( in_array( $listing_id, $ids, true ) ) {
		$ids    = array_values( array_diff( $ids, array( $listing_id ) ) );
		$notice = 'unsaved';
	} else {
		$ids[]  = $listing_id;
		$notice = 'saved';
	}
	update_user_meta( get_current_user_id(), 'bm_saved_listings', $ids );

	$back = wp_get_referer() ? wp_get_referer() : get_permalink( $listing_id );
	wp_safe_redirect( add_query_arg( 'bm_notice', $notice, remove_query_arg( 'bm_notice', $back ) ) );
	exit;
}

/**
 * Let a seller mark their listing available / under offer / sold.
 */
function bm_handle_set_status() {
	$listing_id = isset( $_POST['listing_id'] ) ? absint( $_POST['listing_id'] ) : 0;
	check_admin_referer( 'bm_set_status_' . $listing_id, 'bm_nonce' );

	$listing = get_post( $listing_id );
	if ( ! $listing || ! in_array( $listing->post_type, array( 'business_listing', 'buyer_request' ), true ) ) {
		wp_die( esc_html__( 'Listing not found.', 'bizmarket' ), 404 );
	}
	if ( (int) $listing->post_author !== get_current_user_id() && ! current_user_can( 'edit_post', $listing_id ) ) {
		wp_die( esc_html__( 'You cannot change this listing.', 'bizmarket' ), 403 );
	}

	$status  = isset( $_POST['bm_status'] ) ? sanitize_key( wp_unslash( $_POST['bm_status'] ) ) : '';
	$allowed = bm_fields( $listing->post_type )['listing_status']['options'];
	if ( array_key_exists( $status, $allowed ) ) {
		update_post_meta( $listing_id, '_bm_listing_status', $status );
	}

	wp_safe_redirect( bm_page_url( 'dashboard', array( 'bm_notice' => 'status' ) ) );
	exit;
}

/**
 * Handle the "Post an acquisition request" form (create or edit).
 */
function bm_handle_submit_buyer() {
	check_admin_referer( 'bm_submit_buyer', 'bm_nonce' );

	$user_id = get_current_user_id();
	$post    = wp_unslash( $_POST );
	$edit_id = isset( $post['request_id'] ) ? absint( $post['request_id'] ) : 0;

	if ( $edit_id ) {
		$existing = get_post( $edit_id );
		if ( ! $existing || 'buyer_request' !== $existing->post_type || ( (int) $existing->post_author !== $user_id && ! current_user_can( 'edit_post', $edit_id ) ) ) {
			wp_die( esc_html__( 'You cannot edit this request.', 'bizmarket' ), 403 );
		}
	}

	$title    = isset( $post['bm_title'] ) ? sanitize_text_field( $post['bm_title'] ) : '';
	$content  = isset( $post['bm_description'] ) ? sanitize_textarea_field( $post['bm_description'] ) : '';
	$industry = isset( $post['bm_industry'] ) ? absint( $post['bm_industry'] ) : 0;
	$location = isset( $post['bm_location'] ) ? sanitize_text_field( $post['bm_location'] ) : '';
	$fields   = isset( $post['bm'] ) && is_array( $post['bm'] ) ? $post['bm'] : array();
	$budget   = bm_sanitize_field( bm_buyer_fields()['budget_max'], isset( $fields['budget_max'] ) ? $fields['budget_max'] : '' );

	$errors = array();
	if ( mb_strlen( $title ) < 5 ) {
		$errors[] = __( 'Add a headline of at least 5 characters.', 'bizmarket' );
	}
	if ( mb_strlen( $content ) < 30 ) {
		$errors[] = __( 'Describe what you are looking for in at least 30 characters.', 'bizmarket' );
	}
	if ( $industry && ! term_exists( $industry, 'industry' ) ) {
		$errors[] = __( 'Choose a valid industry.', 'bizmarket' );
	}
	if ( $budget <= 0 ) {
		$errors[] = __( 'Enter your maximum budget.', 'bizmarket' );
	}

	$back = bm_page_url( 'buyer_submit', $edit_id ? array( 'edit' => $edit_id ) : array() );
	if ( $errors ) {
		set_transient(
			bm_form_state_key(),
			array(
				'errors' => $errors,
				'old'    => array(
					'bm_title'       => $title,
					'bm_description' => $content,
					'bm_industry'    => $industry,
					'bm_location'    => $location,
					'bm'             => array_map( 'sanitize_text_field', array_filter( $fields, 'is_scalar' ) ),
				),
			),
			10 * MINUTE_IN_SECONDS
		);
		wp_safe_redirect( add_query_arg( 'bm_error', 1, $back ) . '#bm-form' );
		exit;
	}

	$needs_review = bm_setting( 'require_approval', 1 ) && ! current_user_can( 'publish_posts' );
	$postarr      = array(
		'post_type'    => 'buyer_request',
		'post_title'   => $title,
		'post_content' => $content,
		'post_status'  => $needs_review ? 'pending' : 'publish',
	);
	if ( $edit_id ) {
		$postarr['ID'] = $edit_id;
		$request_id    = wp_update_post( $postarr, true );
	} else {
		$postarr['post_author'] = $user_id;
		$request_id             = wp_insert_post( $postarr, true );
	}
	if ( is_wp_error( $request_id ) ) {
		wp_die( esc_html( $request_id->get_error_message() ) );
	}

	wp_set_object_terms( $request_id, $industry ? array( $industry ) : array(), 'industry' );
	if ( '' !== $location ) {
		bm_assign_location( $request_id, $location );
	}
	bm_save_fields( $request_id, $fields, current_user_can( 'manage_options' ), array( 'profile', 'budget' ) );
	if ( ! $edit_id ) {
		update_post_meta( $request_id, '_bm_listing_status', 'active' );
		update_post_meta( $request_id, '_bm_verified', 0 );
	}

	if ( $needs_review ) {
		bm_notify_new_submission( $request_id, (bool) $edit_id );
	}
	delete_transient( bm_form_state_key() );

	wp_safe_redirect( bm_page_url( 'dashboard', array( 'bm_notice' => $needs_review ? 'request_sent' : 'request_live' ) ) . '#requests' );
	exit;
}

/**
 * Interest options for the advisor form.
 *
 * @return array
 */
function bm_advisor_interests() {
	return array(
		'sell'      => __( 'Selling my business', 'bizmarket' ),
		'buy'       => __( 'Buying a business', 'bizmarket' ),
		'fundraise' => __( 'Raising investment / selling a stake', 'bizmarket' ),
		'valuation' => __( 'Getting a business valuation', 'bizmarket' ),
	);
}

/**
 * Handle the "Talk to an advisor" form.
 */
function bm_handle_advisor_request() {
	check_admin_referer( 'bm_advisor_request', 'bm_nonce' );
	$post = wp_unslash( $_POST );
	$back = wp_get_referer() ? remove_query_arg( 'bm_notice', wp_get_referer() ) : bm_page_url( 'advisor' );

	if ( ! empty( $post['bm_website'] ) ) {
		wp_safe_redirect( add_query_arg( 'bm_notice', 'advisor_sent', $back ) . '#advisor' );
		exit;
	}

	$name      = isset( $post['bm_name'] ) ? sanitize_text_field( $post['bm_name'] ) : '';
	$email     = isset( $post['bm_email'] ) ? sanitize_email( $post['bm_email'] ) : '';
	$phone     = isset( $post['bm_phone'] ) ? sanitize_text_field( $post['bm_phone'] ) : '';
	$message   = isset( $post['bm_message'] ) ? sanitize_textarea_field( $post['bm_message'] ) : '';
	$interests = bm_advisor_interests();
	$interest  = isset( $post['bm_interest'], $interests[ $post['bm_interest'] ] ) ? $interests[ $post['bm_interest'] ] : '';

	if ( '' === $name || ! is_email( $email ) || mb_strlen( $message ) < 10 ) {
		wp_safe_redirect( add_query_arg( 'bm_notice', 'advisor_error', $back ) . '#advisor' );
		exit;
	}

	$ip       = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
	$throttle = 'bm_adv_' . md5( $ip . '|' . strtolower( $email ) );
	if ( get_transient( $throttle ) ) {
		wp_safe_redirect( add_query_arg( 'bm_notice', 'slow_down', $back ) . '#advisor' );
		exit;
	}
	set_transient( $throttle, 1, MINUTE_IN_SECONDS );

	$id = wp_insert_post(
		array(
			'post_type'    => 'bm_inquiry',
			'post_status'  => 'publish',
			/* translators: 1: name, 2: topic */
			'post_title'   => sprintf( __( 'Advisor request: %1$s — %2$s', 'bizmarket' ), $name, $interest ? $interest : __( 'General', 'bizmarket' ) ),
			'post_content' => $message,
		)
	);
	if ( $id && ! is_wp_error( $id ) ) {
		update_post_meta( $id, '_bm_listing_id', 0 );
		update_post_meta( $id, '_bm_seller_id', 0 );
		update_post_meta( $id, '_bm_name', $name );
		update_post_meta( $id, '_bm_email', $email );
		update_post_meta( $id, '_bm_phone', $phone );
		update_post_meta( $id, '_bm_interest', $interest );
	}

	wp_mail(
		bm_notify_email(),
		/* translators: 1: site name, 2: person name */
		sprintf( __( '[%1$s] Advisor request from %2$s', 'bizmarket' ), wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ), $name ),
		sprintf(
			/* translators: 1: name, 2: email, 3: phone, 4: topic, 5: message */
			__( "Name: %1\$s\nEmail: %2\$s\nPhone: %3\$s\nInterested in: %4\$s\n\n%5\$s", 'bizmarket' ),
			$name,
			$email,
			$phone ? $phone : '—',
			$interest ? $interest : '—',
			$message
		),
		array( 'Reply-To: ' . $name . ' <' . $email . '>' )
	);

	wp_safe_redirect( add_query_arg( 'bm_notice', 'advisor_sent', $back ) . '#advisor' );
	exit;
}

/* ---------------------------------------------------------------------
 * Small reusable front-end components (used by the theme)
 * ------------------------------------------------------------------ */

/**
 * Output the save / unsave button for a listing.
 *
 * @param int    $listing_id Listing.
 * @param string $variant    "icon" or "full".
 */
function bm_save_button( $listing_id, $variant = 'full' ) {
	$saved = bm_is_saved( $listing_id );
	$label = $saved ? __( 'Saved', 'bizmarket' ) : __( 'Save listing', 'bizmarket' );
	?>
	<form class="bm-save bm-save--<?php echo esc_attr( $variant ); ?><?php echo $saved ? ' is-saved' : ''; ?>" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<input type="hidden" name="action" value="bm_toggle_save">
		<input type="hidden" name="listing_id" value="<?php echo (int) $listing_id; ?>">
		<?php wp_nonce_field( 'bm_toggle_save_' . $listing_id, 'bm_nonce', true ); ?>
		<button type="submit" aria-pressed="<?php echo $saved ? 'true' : 'false'; ?>" title="<?php echo esc_attr( $label ); ?>">
			<svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true"><path d="M12 21s-7.5-4.6-9.6-9.2C.9 8.4 3 4.5 6.7 4.5c2.1 0 3.6 1.1 4.3 2.4.7-1.3 2.2-2.4 4.3-2.4 3.7 0 5.8 3.9 4.3 7.3C19.5 16.4 12 21 12 21z" fill="<?php echo $saved ? 'currentColor' : 'none'; ?>" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/></svg>
			<?php if ( 'full' === $variant ) : ?>
				<span><?php echo esc_html( $label ); ?></span>
			<?php else : ?>
				<span class="screen-reader-text"><?php echo esc_html( $label ); ?></span>
			<?php endif; ?>
		</button>
	</form>
	<?php
}

/**
 * Output the buyer inquiry form for a listing.
 *
 * @param int $listing_id Listing.
 */
function bm_inquiry_form( $listing_id ) {
	$user = wp_get_current_user();
	include BM_PATH . 'includes/views/inquiry-form.php';
}

<?php
/**
 * Seller listings: submit and edit from the front end, staff approval, sale status, featured listings.
 *
 * @package SettleYLyf
 */

defined( 'ABSPATH' ) || exit;

/**
 * Confirmations a seller must tick (from the legal section of the brief).
 *
 * @return array
 */
function syl_seller_confirmations() {
	return array(
		'owner'    => __( 'I own this business or am authorised by its owners to sell it.', 'settle-y-lyf' ),
		'unlisted' => __( 'This is not a company listed on a stock exchange, and I am not offering listed shares.', 'settle-y-lyf' ),
		'accurate' => __( 'The information I give is true. I understand the platform does not guarantee a sale or a price.', 'settle-y-lyf' ),
	);
}

/**
 * Handle the sell form ([syl_sell]): new listing or edit. Guests get an account at the same time.
 */
function syl_handle_listing_submit() {
	syl_verify_nonce( 'syl_listing' );
	$back = syl_back_url();
	if ( syl_is_bot() ) {
		syl_redirect( $back );
	}
	$input      = isset( $_POST['syl'] ) ? (array) wp_unslash( $_POST['syl'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitised per field.
	$listing_id = isset( $_POST['syl_listing_id'] ) ? absint( $_POST['syl_listing_id'] ) : 0;
	$is_new     = ! $listing_id;

	if ( $listing_id && ! syl_can_manage_listing( $listing_id ) ) {
		syl_redirect( syl_dashboard_url(), 'denied' );
	}

	list( $values, $errors ) = syl_collect_listing_input( $input );

	if ( $is_new ) {
		$confirm = isset( $_POST['syl_confirm'] ) ? (array) wp_unslash( $_POST['syl_confirm'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- only keys are read.
		foreach ( syl_seller_confirmations() as $key => $text ) {
			if ( empty( $confirm[ $key ] ) ) {
				$errors[ 'confirm_' . $key ] = __( 'Please tick all the confirmations.', 'settle-y-lyf' );
				break;
			}
		}
	}

	$account = isset( $_POST['syl_account'] ) ? (array) wp_unslash( $_POST['syl_account'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitised per field.
	if ( $errors ) {
		syl_form_error( implode( ' ', array_unique( $errors ) ), array_merge( $input, array( '_account' => array_diff_key( $account, array( 'password' => 1 ) ) ) ) );
		syl_redirect( $back );
	}

	$user_id = get_current_user_id();
	if ( ! $user_id ) {
		if ( syl_signup_throttled() ) {
			syl_form_error( syl_signup_wait_message(), array_merge( $input, array( '_account' => array_diff_key( $account, array( 'password' => 1 ) ) ) ) );
			syl_redirect( $back );
		}
		$user_id = syl_create_account( $account, 'syl_seller' );
		if ( is_wp_error( $user_id ) ) {
			if ( 'syl_exists' === $user_id->get_error_code() ) {
				syl_keep_draft( $input );
			}
			syl_form_error( $user_id->get_error_message(), array_merge( $input, array( '_account' => array_diff_key( $account, array( 'password' => 1 ) ) ) ) );
			syl_redirect( $back );
		}
		wp_set_current_user( $user_id );
		wp_set_auth_cookie( $user_id, true );
		$page = isset( $_POST['syl_page'] ) ? esc_url_raw( wp_unslash( $_POST['syl_page'] ) ) : '';
		syl_after_signup( $user_id, 'sell_form', array( 'page_url' => $page ) );
	} elseif ( ! syl_user_has_role( 'syl_seller', $user_id ) && ! syl_is_staff( $user_id ) ) {
		$user = new WP_User( $user_id );
		$user->add_role( 'syl_seller' );
	}

	$was_published = $listing_id && 'publish' === get_post_status( $listing_id );
	$postarr       = array(
		'post_type'    => 'business_listing',
		'post_title'   => $values['title'],
		'post_content' => $values['description'],
		'post_status'  => 'pending',
	);
	if ( $is_new ) {
		$postarr['post_author'] = $user_id;
		$postarr['post_name']   = sanitize_title( $values['title'] );
	} else {
		$postarr['ID'] = $listing_id;
		if ( syl_is_staff() && $was_published ) {
			$postarr['post_status'] = 'publish';
		}
	}
	$listing_id = $is_new ? wp_insert_post( $postarr, true ) : wp_update_post( $postarr, true );
	if ( is_wp_error( $listing_id ) || ! $listing_id ) {
		syl_form_error( __( 'Your listing could not be saved. Please try again.', 'settle-y-lyf' ), $input );
		syl_redirect( $back );
	}
	syl_save_listing_values( $listing_id, $values );

	if ( $is_new ) {
		syl_forget_draft();
		update_post_meta( $listing_id, '_syl_confirmations', array( 'time' => gmdate( 'c' ), 'ip' => syl_client_ip(), 'items' => array_keys( syl_seller_confirmations() ) ) );
		if ( syl_listing_fee_required() ) {
			update_post_meta( $listing_id, '_syl_payment_due', 1 );
		}
	}

	// Cover photo (public) and financial documents (encrypted, staff and seller only).
	syl_handle_cover_upload( $listing_id );
	foreach ( syl_uploaded_files( 'syl_file_financials' ) as $file ) {
		$doc = syl_store_document(
			$file,
			array(
				'kind'       => 'financials',
				'listing_id' => $listing_id,
				'user_id'    => syl_listing_seller( $listing_id ),
			)
		);
		if ( is_wp_error( $doc ) ) {
			syl_form_error( $doc->get_error_message() );
		}
	}

	if ( 'pending' === get_post_status( $listing_id ) ) {
		syl_notify_listing_submitted( $listing_id, $is_new );
	}

	if ( $is_new && get_post_meta( $listing_id, '_syl_payment_due', true ) ) {
		$pay = syl_checkout_url( 'product_listing', $listing_id );
		if ( $pay ) {
			wp_safe_redirect( $pay );
			exit;
		}
	}
	syl_redirect( syl_dashboard_url( 'listings' ), $is_new ? 'submitted' : 'updated' );
}
add_action( 'admin_post_syl_listing', 'syl_handle_listing_submit' );
add_action( 'admin_post_nopriv_syl_listing', 'syl_handle_listing_submit' );

/**
 * Tell the seller and staff that a listing waits for review.
 *
 * @param int  $listing_id Listing ID.
 * @param bool $is_new     New listing.
 */
function syl_notify_listing_submitted( $listing_id, $is_new ) {
	$seller  = syl_listing_seller( $listing_id );
	$user    = get_userdata( $seller );
	$advisor = syl_user_advisor( $seller );
	$title   = get_the_title( $listing_id );
	$emails  = array();
	if ( $user ) {
		$emails[] = array(
			$user->user_email,
			/* translators: %s: listing ref */
			sprintf( __( 'We received your listing %s', 'settle-y-lyf' ), syl_listing_ref( $listing_id ) ),
			sprintf(
				/* translators: 1: name, 2: title, 3: dashboard */
				__( "Hello %1\$s,\n\nThank you for listing \"%2\$s\". Our team checks every listing before it goes live, usually within one working day. Your advisor may call you to confirm a few details.\n\nTrack it here: %3\$s", 'settle-y-lyf' ),
				esc_html( syl_user_name( $seller ) ),
				esc_html( $title ),
				esc_url( syl_dashboard_url( 'listings' ) )
			),
		);
	}
	$emails[] = array(
		syl_staff_emails( $advisor ),
		/* translators: 1: new or changed, 2: ref, 3: title */
		sprintf( __( 'Listing to review (%1$s): %2$s %3$s', 'settle-y-lyf' ), $is_new ? __( 'new', 'settle-y-lyf' ) : __( 'changed', 'settle-y-lyf' ), syl_listing_ref( $listing_id ), $title ),
		sprintf(
			/* translators: 1: title, 2: seller, 3: payment note, 4: edit link */
			__( "%1\$s\nSeller: %2\$s\n%3\$s\n\nReview and publish: %4\$s", 'settle-y-lyf' ),
			esc_html( $title ),
			esc_html( syl_user_name( $seller ) ),
			get_post_meta( $listing_id, '_syl_payment_due', true ) ? esc_html__( 'Listing fee: not paid yet.', 'settle-y-lyf' ) : '',
			admin_url( 'post.php?action=edit&post=' . $listing_id )
		),
	);
	syl_event( 'listing_submitted', syl_listing_payload( $listing_id ) + syl_user_payload( $seller, 'seller_' ) + array( 'is_new' => $is_new ? 1 : 0 ), $emails );
}

/**
 * Staff approval: when a listing is published, tell the seller and queue saved-search alerts.
 *
 * @param string  $new  New status.
 * @param string  $old  Old status.
 * @param WP_Post $post Post.
 */
function syl_on_listing_status( $new, $old, $post ) {
	if ( 'business_listing' !== $post->post_type || 'publish' !== $new || 'publish' === $old ) {
		return;
	}
	syl_refresh_listing_index( $post->ID );
	update_post_meta( $post->ID, '_syl_approved', array( 'time' => gmdate( 'c' ), 'by' => get_current_user_id() ) );

	$seller = (int) $post->post_author;
	$user   = get_userdata( $seller );
	$emails = array();
	if ( $user ) {
		$emails[] = array(
			$user->user_email,
			/* translators: %s: listing ref */
			sprintf( __( 'Your listing %s is live', 'settle-y-lyf' ), syl_listing_ref( $post->ID ) ),
			sprintf(
				/* translators: 1: name, 2: url, 3: dashboard */
				__( "Hello %1\$s,\n\nYour listing is now live and visible to buyers without your business name: %2\$s\n\nWhen a buyer asks for full details, you will see the request in your dashboard: %3\$s", 'settle-y-lyf' ),
				esc_html( syl_user_name( $seller ) ),
				esc_url( get_permalink( $post->ID ) ),
				esc_url( syl_dashboard_url( 'requests' ) )
			),
		);
	}
	syl_event( 'listing_published', syl_listing_payload( $post->ID ) + syl_user_payload( $seller, 'seller_' ), $emails );

	if ( ! get_post_meta( $post->ID, '_syl_alerts_sent', true ) ) {
		wp_schedule_single_event( time() + 30, 'syl_search_alerts', array( (int) $post->ID ) );
	}
}
add_action( 'transition_post_status', 'syl_on_listing_status', 10, 3 );

/**
 * Seller or staff changes the sale status (available / under offer / sold).
 */
function syl_handle_sale_status() {
	syl_verify_nonce( 'syl_sale_status' );
	$listing_id = isset( $_POST['syl_listing_id'] ) ? absint( $_POST['syl_listing_id'] ) : 0;
	$status     = isset( $_POST['syl_status'] ) ? sanitize_key( wp_unslash( $_POST['syl_status'] ) ) : '';
	if ( ! $listing_id || ! syl_can_manage_listing( $listing_id ) || ! array_key_exists( $status, syl_sale_statuses() ) ) {
		syl_redirect( syl_dashboard_url(), 'denied' );
	}
	syl_set_sale_status( $listing_id, $status );
	syl_redirect( syl_back_url(), 'status' );
}
add_action( 'admin_post_syl_sale_status', 'syl_handle_sale_status' );

/**
 * Set the sale status and fire the event.
 *
 * @param int    $listing_id Listing ID.
 * @param string $status     Status.
 */
function syl_set_sale_status( $listing_id, $status ) {
	$old = syl_sale_status( $listing_id );
	if ( $old === $status ) {
		return;
	}
	update_post_meta( $listing_id, '_syl_sale_status', $status );
	$seller = syl_listing_seller( $listing_id );
	syl_event(
		'listing_status_changed',
		syl_listing_payload( $listing_id ) + syl_user_payload( $seller, 'seller_' ) + array(
			'old_status' => $old,
			'new_status' => $status,
		),
		array(
			array(
				syl_staff_emails( syl_user_advisor( $seller ) ),
				/* translators: 1: ref, 2: status */
				sprintf( __( 'Listing %1$s is now: %2$s', 'settle-y-lyf' ), syl_listing_ref( $listing_id ), syl_sale_statuses()[ $status ] ),
				esc_html( get_the_title( $listing_id ) ) . "\n\n" . admin_url( 'post.php?action=edit&post=' . $listing_id ),
			),
		)
	);
}

/**
 * Save an uploaded cover photo as the listing's featured image.
 *
 * @param int $listing_id Listing ID.
 */
function syl_handle_cover_upload( $listing_id ) {
	if ( empty( $_FILES['syl_file_cover']['name'] ) || ! empty( $_FILES['syl_file_cover']['error'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- verified by caller.
		return;
	}
	$check = wp_check_filetype_and_ext( $_FILES['syl_file_cover']['tmp_name'], $_FILES['syl_file_cover']['name'] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.NonceVerification.Missing
	if ( ! in_array( $check['type'], array( 'image/jpeg', 'image/png', 'image/webp' ), true ) ) {
		syl_form_error( __( 'The cover photo must be a JPG, PNG or WebP image.', 'settle-y-lyf' ) );
		return;
	}
	if ( (int) $_FILES['syl_file_cover']['size'] > 5 * MB_IN_BYTES ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
		syl_form_error( __( 'The cover photo must be under 5 MB.', 'settle-y-lyf' ) );
		return;
	}
	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/media.php';
	require_once ABSPATH . 'wp-admin/includes/image.php';
	$attachment = media_handle_upload( 'syl_file_cover', $listing_id, array(), array( 'test_form' => false ) );
	if ( ! is_wp_error( $attachment ) ) {
		$old = get_post_thumbnail_id( $listing_id );
		set_post_thumbnail( $listing_id, $attachment );
		if ( $old && (int) $old !== (int) $attachment && (int) get_post_field( 'post_parent', $old ) === (int) $listing_id ) {
			wp_delete_attachment( $old, true );
		}
	}
}

/**
 * Listings of a seller.
 *
 * @param int $user_id User ID.
 * @return WP_Post[]
 */
function syl_seller_listings( $user_id ) {
	return get_posts(
		array(
			'post_type'      => 'business_listing',
			'author'         => $user_id,
			'post_status'    => array( 'publish', 'pending', 'draft', 'private' ),
			'posts_per_page' => 100,
			'orderby'        => 'date',
			'order'          => 'DESC',
		)
	);
}

/**
 * Count listing views (once per visitor per day, without cookies: transient by IP hash).
 *
 * @param int $listing_id Listing ID.
 */
function syl_count_view( $listing_id ) {
	if ( is_user_logged_in() && syl_can_manage_listing( $listing_id ) ) {
		return;
	}
	$key = 'syl_v_' . md5( $listing_id . '|' . syl_client_ip() . '|' . gmdate( 'Ymd' ) );
	if ( get_transient( $key ) ) {
		return;
	}
	set_transient( $key, 1, DAY_IN_SECONDS );
	update_post_meta( $listing_id, '_syl_views', (int) get_post_meta( $listing_id, '_syl_views', true ) + 1 );
}

/**
 * Featured listings expire (daily job).
 */
function syl_expire_featured() {
	$posts = get_posts(
		array(
			'post_type'      => 'business_listing',
			'post_status'    => 'any',
			'posts_per_page' => 200,
			'fields'         => 'ids',
			// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
			'meta_query'     => array(
				array(
					'key'   => '_syl_featured',
					'value' => 1,
				),
				array(
					'key'     => '_syl_featured_until',
					'value'   => time(),
					'compare' => '<',
					'type'    => 'NUMERIC',
				),
			),
		)
	);
	foreach ( $posts as $id ) {
		update_post_meta( $id, '_syl_featured', 0 );
	}
}
add_action( 'syl_daily', 'syl_expire_featured' );

/**
 * Make a listing featured for a number of days.
 *
 * @param int $listing_id Listing ID.
 * @param int $days       Days.
 */
function syl_make_featured( $listing_id, $days ) {
	$until = max( time(), (int) get_post_meta( $listing_id, '_syl_featured_until', true ) ) + DAY_IN_SECONDS * max( 1, (int) $days );
	update_post_meta( $listing_id, '_syl_featured', 1 );
	update_post_meta( $listing_id, '_syl_featured_until', $until );
}

<?php
/**
 * Notifications. Every event:
 *  1. fires do_action( 'syl_event', $event, $payload ) and do_action( "syl_event_{$event}", $payload )
 *     so WhatsApp / SMS / automation plugins (Bit Flows, Uncanny Automator, WANotifier, WP SMS…) can act on it;
 *  2. is posted to the optional webhook URL (signed with HMAC-SHA256 in the X-SYL-Signature header);
 *  3. sends the matching emails through wp_mail (use an SMTP plugin for delivery).
 *
 * @package SettleYLyf
 */

defined( 'ABSPATH' ) || exit;

/**
 * Event names and what they mean (shown on the settings screen).
 *
 * @return array
 */
function syl_event_list() {
	return array(
		'account_created'       => __( 'Someone signed up (any sign-up method). Includes the assigned advisor.', 'settle-y-lyf' ),
		'lead_created'          => __( 'A lead was added (form, sign-up, Elementor form, REST API, import).', 'settle-y-lyf' ),
		'lead_status_changed'   => __( 'A lead moved to a new status.', 'settle-y-lyf' ),
		'listing_submitted'     => __( 'A seller submitted or changed a listing; it waits for review.', 'settle-y-lyf' ),
		'listing_published'     => __( 'Staff approved a listing and it is live.', 'settle-y-lyf' ),
		'listing_status_changed'=> __( 'A listing was marked available, under offer or sold.', 'settle-y-lyf' ),
		'nda_requested'         => __( 'A buyer asked for full details of a listing.', 'settle-y-lyf' ),
		'nda_approved'          => __( 'The seller or staff approved an NDA request; the buyer must sign.', 'settle-y-lyf' ),
		'nda_rejected'          => __( 'An NDA request was declined.', 'settle-y-lyf' ),
		'nda_signed'            => __( 'A buyer signed the NDA; the deal room is open.', 'settle-y-lyf' ),
		'nda_revoked'           => __( 'Access to a deal room was withdrawn.', 'settle-y-lyf' ),
		'message_posted'        => __( 'A message was posted in a deal room.', 'settle-y-lyf' ),
		'document_uploaded'     => __( 'A document was added to a deal room or account.', 'settle-y-lyf' ),
		'offer_made'            => __( 'An offer or counter-offer was made.', 'settle-y-lyf' ),
		'offer_accepted'        => __( 'An offer was accepted.', 'settle-y-lyf' ),
		'offer_rejected'        => __( 'An offer was rejected or withdrawn.', 'settle-y-lyf' ),
		'search_alert'          => __( 'A new listing matched a buyer\'s saved search.', 'settle-y-lyf' ),
		'valuation_requested'   => __( 'A full valuation report was requested or paid for.', 'settle-y-lyf' ),
		'payment_received'      => __( 'A WooCommerce order for a Settle Y Lyf product was paid.', 'settle-y-lyf' ),
		'follow_ups_due'        => __( 'Daily: a staff member has lead follow-ups due today.', 'settle-y-lyf' ),
	);
}

/**
 * Fire an event: hooks, webhook and emails.
 *
 * @param string $event   Event name.
 * @param array  $payload Flat data (strings and numbers) for automation tools.
 * @param array  $emails  List of [ to, subject, body ] to send.
 */
function syl_event( $event, $payload = array(), $emails = array() ) {
	$payload = array_merge(
		array(
			'event'        => $event,
			'time'         => gmdate( 'c' ),
			'site'         => home_url( '/' ),
			'company_name' => syl_setting( 'company_name' ),
		),
		$payload
	);
	$payload = apply_filters( 'syl_event_payload', $payload, $event );

	do_action( 'syl_event', $event, $payload );
	do_action( 'syl_event_' . $event, $payload );

	syl_send_webhook( $event, $payload );

	foreach ( $emails as $mail ) {
		if ( ! empty( $mail[0] ) ) {
			syl_mail( $mail[0], $mail[1], $mail[2] );
		}
	}
}

/**
 * POST the event to the webhook URL from the settings (non-blocking).
 *
 * @param string $event   Event.
 * @param array  $payload Payload.
 */
function syl_send_webhook( $event, $payload ) {
	$url = syl_setting( 'webhook_url' );
	if ( ! $url || ! wp_http_validate_url( $url ) ) {
		return;
	}
	$body    = wp_json_encode( $payload );
	$headers = array(
		'Content-Type' => 'application/json',
		'X-SYL-Event'  => $event,
	);
	$secret = syl_setting( 'webhook_secret' );
	if ( $secret ) {
		$headers['X-SYL-Signature'] = 'sha256=' . hash_hmac( 'sha256', $body, $secret );
	}
	wp_remote_post(
		$url,
		array(
			'body'     => $body,
			'headers'  => $headers,
			'timeout'  => 5,
			'blocking' => false,
		)
	);
}

/**
 * Staff addresses that receive admin notifications.
 *
 * @param int $advisor_id Assigned advisor to include.
 * @return string[]
 */
function syl_staff_emails( $advisor_id = 0 ) {
	$emails = array();
	if ( $advisor_id ) {
		$user = get_userdata( $advisor_id );
		if ( $user ) {
			$emails[] = $user->user_email;
		}
	}
	$list = syl_setting( 'notify_email' );
	$list = $list ? $list : get_option( 'admin_email' );
	foreach ( array_map( 'trim', explode( ',', $list ) ) as $email ) {
		if ( is_email( $email ) ) {
			$emails[] = $email;
		}
	}
	return array_values( array_unique( $emails ) );
}

/**
 * Send a branded HTML email.
 *
 * @param string|string[] $to      Recipient(s).
 * @param string          $subject Subject.
 * @param string          $body    Body: plain text with line breaks; URLs become links. HTML allowed via wp_kses_post.
 * @return bool
 */
function syl_mail( $to, $subject, $body ) {
	$company = syl_setting( 'company_name' );
	$color   = sanitize_hex_color( syl_setting( 'color_primary' ) );
	$color   = $color ? $color : '#0b3d6e';
	$html    = wpautop( make_clickable( wp_kses_post( $body ) ) );
	$footer  = esc_html( $company );
	if ( syl_setting( 'company_phone' ) ) {
		$footer .= ' · ' . esc_html( syl_setting( 'company_phone' ) );
	}
	$message = '<!doctype html><html><body style="margin:0;background:#f4f6f8;font-family:Arial,Helvetica,sans-serif;color:#1d2733">'
		. '<table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr><td align="center" style="padding:24px 12px">'
		. '<table role="presentation" width="600" cellpadding="0" cellspacing="0" style="max-width:600px;background:#ffffff;border-radius:8px;overflow:hidden">'
		. '<tr><td style="background:' . esc_attr( $color ) . ';color:#ffffff;padding:18px 24px;font-size:18px;font-weight:bold">' . esc_html( $company ) . '</td></tr>'
		. '<tr><td style="padding:24px;font-size:15px;line-height:1.55">' . $html . '</td></tr>'
		. '<tr><td style="padding:16px 24px;font-size:12px;color:#6b7785;border-top:1px solid #e5e9ee">' . $footer . '</td></tr>'
		. '</table></td></tr></table></body></html>';

	$headers = array( 'Content-Type: text/html; charset=UTF-8' );
	return wp_mail( $to, wp_specialchars_decode( $subject, ENT_QUOTES ), $message, $headers );
}

/**
 * Advisor details for messages.
 *
 * @param int $advisor_id Advisor user ID.
 * @return array name, email, phone, whatsapp_link
 */
function syl_advisor_details( $advisor_id ) {
	$user = $advisor_id ? get_userdata( $advisor_id ) : false;
	if ( ! $user ) {
		return array(
			'name'          => syl_setting( 'company_name' ),
			'email'         => syl_setting( 'company_email' ) ? syl_setting( 'company_email' ) : get_option( 'admin_email' ),
			'phone'         => syl_setting( 'company_phone' ),
			'whatsapp_link' => syl_whatsapp_link( syl_setting( 'company_whatsapp' ) ? syl_setting( 'company_whatsapp' ) : syl_setting( 'company_phone' ) ),
		);
	}
	$phone = syl_user_phone( $user->ID );
	$phone = $phone ? $phone : syl_setting( 'company_phone' );
	return array(
		'name'          => syl_user_name( $user->ID ),
		'email'         => $user->user_email,
		'phone'         => $phone,
		'whatsapp_link' => syl_whatsapp_link( $phone ),
	);
}

/**
 * wa.me link for a number.
 *
 * @param string $phone Phone.
 * @param string $text  Prefilled text.
 * @return string
 */
function syl_whatsapp_link( $phone, $text = '' ) {
	$digits = preg_replace( '/\D+/', '', syl_normalise_phone( $phone ) );
	if ( ! $digits ) {
		return '';
	}
	return 'https://wa.me/' . $digits . ( $text ? '?text=' . rawurlencode( $text ) : '' );
}

/**
 * Standard user fields for event payloads.
 *
 * @param int    $user_id User ID.
 * @param string $prefix  Key prefix (user_, buyer_, seller_).
 * @return array
 */
function syl_user_payload( $user_id, $prefix = 'user_' ) {
	$user = get_userdata( $user_id );
	if ( ! $user ) {
		return array();
	}
	return array(
		$prefix . 'id'    => $user->ID,
		$prefix . 'name'  => syl_user_name( $user->ID ),
		$prefix . 'email' => $user->user_email,
		$prefix . 'phone' => syl_user_phone( $user->ID ),
		$prefix . 'city'  => (string) get_user_meta( $user->ID, 'syl_city', true ),
		$prefix . 'roles' => implode( ',', syl_user_member_roles( $user->ID ) ),
		$prefix . 'whatsapp_opt_in' => syl_has_consent( $user->ID, 'whatsapp' ) ? 'yes' : 'no',
	);
}

/**
 * Standard listing fields for event payloads (public data only).
 *
 * @param int $listing_id Listing ID.
 * @return array
 */
function syl_listing_payload( $listing_id ) {
	return array(
		'listing_id'    => (int) $listing_id,
		'listing_ref'   => syl_listing_ref( $listing_id ),
		'listing_title' => get_the_title( $listing_id ),
		'listing_url'   => syl_listing_preview_url( $listing_id ),
		'listing_city'  => syl_listing_display( $listing_id, 'city' ),
		'listing_price' => syl_listing_display( $listing_id, 'price' ),
	);
}

/**
 * Whether a user has given a consent.
 *
 * @param int    $user_id User ID.
 * @param string $kind    privacy|whatsapp|marketing.
 * @return bool
 */
function syl_has_consent( $user_id, $kind ) {
	$consents = (array) get_user_meta( $user_id, 'syl_consents', true );
	return ! empty( $consents[ $kind ] );
}

<?php
/**
 * Leads: storage, advisor assignment, UTM capture, lead form, Elementor Pro forms and the REST endpoint.
 *
 * @package SettleYLyf
 */

defined( 'ABSPATH' ) || exit;

/**
 * Lead statuses from the brief.
 *
 * @return array
 */
function syl_lead_statuses() {
	return array(
		'new'           => __( 'New', 'settle-y-lyf' ),
		'contacted'     => __( 'Contacted', 'settle-y-lyf' ),
		'qualified'     => __( 'Qualified', 'settle-y-lyf' ),
		'not_qualified' => __( 'Not qualified', 'settle-y-lyf' ),
		'signed_up'     => __( 'Signed up', 'settle-y-lyf' ),
		'closed'        => __( 'Closed', 'settle-y-lyf' ),
	);
}

/**
 * Lead types.
 *
 * @return array
 */
function syl_lead_types() {
	return apply_filters(
		'syl_lead_types',
		array(
			'enquiry'          => __( 'General enquiry', 'settle-y-lyf' ),
			'signup'           => __( 'Sign-up', 'settle-y-lyf' ),
			'seller'           => __( 'Seller', 'settle-y-lyf' ),
			'buyer'            => __( 'Buyer', 'settle-y-lyf' ),
			'startup'          => __( 'Startup or company', 'settle-y-lyf' ),
			'partner'          => __( 'Partner', 'settle-y-lyf' ),
			'listing_enquiry'  => __( 'Listing enquiry', 'settle-y-lyf' ),
			'valuation'        => __( 'Valuation estimate', 'settle-y-lyf' ),
			'valuation_report' => __( 'Valuation report', 'settle-y-lyf' ),
			'mediation'        => __( 'Mediation and deal support', 'settle-y-lyf' ),
			'compliance'       => __( 'After-sale and compliance', 'settle-y-lyf' ),
			'meta_lead_ad'     => __( 'Meta lead ad', 'settle-y-lyf' ),
			'callback'         => __( 'Call back request', 'settle-y-lyf' ),
		)
	);
}

/**
 * Lead type that matches a member role.
 *
 * @param string $role Role.
 * @return string
 */
function syl_lead_type_for_role( $role ) {
	$map = array(
		'syl_seller'  => 'seller',
		'syl_buyer'   => 'buyer',
		'syl_founder' => 'startup',
		'syl_partner' => 'partner',
	);
	return isset( $map[ $role ] ) ? $map[ $role ] : 'signup';
}

/**
 * Pick the advisor for a new account or lead.
 *
 * @return int User ID (0 if no staff exist).
 */
function syl_next_advisor() {
	if ( 'fixed' === syl_setting( 'assign_mode' ) && get_userdata( (int) syl_setting( 'assign_user' ) ) ) {
		return (int) syl_setting( 'assign_user' );
	}
	$staff = get_users(
		array(
			'role__in' => array( 'syl_staff' ),
			'fields'   => 'ID',
			'orderby'  => 'ID',
			'order'    => 'ASC',
		)
	);
	$staff = apply_filters( 'syl_advisor_pool', array_map( 'intval', $staff ) );
	if ( empty( $staff ) ) {
		$admins = get_users(
			array(
				'role'    => 'administrator',
				'fields'  => 'ID',
				'orderby' => 'ID',
				'order'   => 'ASC',
				'number'  => 1,
			)
		);
		return $admins ? (int) $admins[0] : 0;
	}
	$last = (int) get_option( 'syl_rr_last', 0 );
	$next = $staff[0];
	foreach ( $staff as $id ) {
		if ( $id > $last ) {
			$next = $id;
			break;
		}
	}
	update_option( 'syl_rr_last', $next, false );
	return $next;
}

/**
 * A user's advisor, assigning one when missing.
 *
 * @param int $user_id User ID.
 * @return int
 */
function syl_user_advisor( $user_id ) {
	$advisor = (int) get_user_meta( $user_id, 'syl_advisor', true );
	if ( ! $advisor || ! get_userdata( $advisor ) ) {
		$advisor = syl_next_advisor();
		if ( $advisor ) {
			update_user_meta( $user_id, 'syl_advisor', $advisor );
		}
	}
	return $advisor;
}

/**
 * UTM and referrer data for the current visitor (from the syl_utm cookie set by syl.js
 * or by syl_capture_utm(), then from the current URL).
 *
 * @return array
 */
function syl_visitor_tracking() {
	$data = array();
	if ( ! empty( $_COOKIE['syl_utm'] ) ) {
		$decoded = json_decode( wp_unslash( $_COOKIE['syl_utm'] ), true ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitised below.
		if ( is_array( $decoded ) ) {
			$data = $decoded;
		}
	}
	foreach ( array( 'utm_source', 'utm_medium', 'utm_campaign', 'utm_term', 'utm_content', 'gclid', 'fbclid' ) as $key ) {
		// phpcs:ignore WordPress.Security.NonceVerification -- tracking parameters only.
		if ( ! empty( $_REQUEST[ $key ] ) ) {
			$data[ $key ] = wp_unslash( $_REQUEST[ $key ] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitised below.
		}
	}
	$out = array();
	foreach ( array( 'utm_source', 'utm_medium', 'utm_campaign', 'utm_term', 'utm_content', 'gclid', 'fbclid', 'landing', 'referrer' ) as $key ) {
		$out[ $key ] = isset( $data[ $key ] ) && is_scalar( $data[ $key ] ) ? mb_substr( sanitize_text_field( (string) $data[ $key ] ), 0, 190 ) : '';
	}
	if ( '' === $out['utm_source'] && $out['gclid'] ) {
		$out['utm_source'] = 'google';
		$out['utm_medium'] = $out['utm_medium'] ? $out['utm_medium'] : 'cpc';
	}
	if ( '' === $out['utm_source'] && $out['fbclid'] ) {
		$out['utm_source'] = 'facebook';
	}
	return $out;
}

/**
 * Remember UTM parameters server-side too (for visitors without JavaScript).
 */
function syl_capture_utm() {
	if ( is_admin() || wp_doing_ajax() || headers_sent() ) {
		return;
	}
	$keys = array( 'utm_source', 'utm_medium', 'utm_campaign', 'utm_term', 'utm_content', 'gclid', 'fbclid' );
	$data = array();
	foreach ( $keys as $key ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- tracking parameters only.
		if ( ! empty( $_GET[ $key ] ) ) {
			$data[ $key ] = mb_substr( sanitize_text_field( wp_unslash( $_GET[ $key ] ) ), 0, 190 );
		}
	}
	if ( ! $data ) {
		return;
	}
	$data['landing'] = syl_current_url();
	$ref             = wp_get_raw_referer();
	if ( $ref && wp_parse_url( $ref, PHP_URL_HOST ) !== wp_parse_url( home_url(), PHP_URL_HOST ) ) {
		$data['referrer'] = esc_url_raw( $ref );
	}
	setcookie( 'syl_utm', wp_json_encode( $data ), time() + 90 * DAY_IN_SECONDS, COOKIEPATH ? COOKIEPATH : '/', COOKIE_DOMAIN, is_ssl(), false );
	$_COOKIE['syl_utm'] = wp_slash( wp_json_encode( $data ) );
}
add_action( 'init', 'syl_capture_utm', 1 );

/**
 * Create a lead.
 *
 * @param array $args Lead fields: type, name, email, phone, city, user_id, listing_id, source, page_url,
 *                    message, data (array), consent (array), status, assigned_to, utm_* (optional overrides).
 * @return int Lead ID (0 on failure).
 */
function syl_create_lead( $args ) {
	global $wpdb;
	$tracking = syl_visitor_tracking();
	$now      = syl_now();

	$args = wp_parse_args(
		$args,
		array(
			'type'        => 'enquiry',
			'status'      => 'new',
			'name'        => '',
			'email'       => '',
			'phone'       => '',
			'city'        => '',
			'user_id'     => 0,
			'listing_id'  => 0,
			'assigned_to' => 0,
			'source'      => 'website',
			'page_url'    => '',
			'referrer'    => $tracking['referrer'],
			'message'     => '',
			'data'        => array(),
			'consent'     => array(),
		)
	);

	foreach ( array( 'utm_source', 'utm_medium', 'utm_campaign', 'utm_term', 'utm_content' ) as $key ) {
		if ( empty( $args[ $key ] ) ) {
			$args[ $key ] = $tracking[ $key ];
		}
	}
	if ( ! empty( $tracking['gclid'] ) ) {
		$args['data']['gclid'] = $tracking['gclid'];
	}
	if ( ! empty( $tracking['fbclid'] ) ) {
		$args['data']['fbclid'] = $tracking['fbclid'];
	}
	if ( ! empty( $tracking['landing'] ) ) {
		$args['data']['landing_page'] = $tracking['landing'];
	}
	if ( ! $args['page_url'] ) {
		$args['page_url'] = wp_get_referer() ? wp_get_referer() : '';
	}

	$assigned = (int) $args['assigned_to'];
	if ( ! $assigned && $args['user_id'] ) {
		$assigned = syl_user_advisor( (int) $args['user_id'] );
	}
	if ( ! $assigned ) {
		$assigned = syl_next_advisor();
	}

	$types  = syl_lead_types();
	$status = array_key_exists( $args['status'], syl_lead_statuses() ) ? $args['status'] : 'new';
	$row    = array(
		'created_at'   => $now,
		'updated_at'   => $now,
		'type'         => isset( $types[ $args['type'] ] ) ? $args['type'] : 'enquiry',
		'status'       => $status,
		'name'         => mb_substr( sanitize_text_field( $args['name'] ), 0, 190 ),
		'email'        => sanitize_email( $args['email'] ),
		'phone'        => mb_substr( syl_normalise_phone( $args['phone'] ), 0, 40 ),
		'city'         => mb_substr( sanitize_text_field( $args['city'] ), 0, 120 ),
		'user_id'      => (int) $args['user_id'],
		'listing_id'   => (int) $args['listing_id'],
		'assigned_to'  => $assigned,
		'source'       => mb_substr( sanitize_text_field( $args['source'] ), 0, 60 ),
		'page_url'     => mb_substr( esc_url_raw( $args['page_url'] ), 0, 500 ),
		'utm_source'   => mb_substr( sanitize_text_field( $args['utm_source'] ), 0, 190 ),
		'utm_medium'   => mb_substr( sanitize_text_field( $args['utm_medium'] ), 0, 190 ),
		'utm_campaign' => mb_substr( sanitize_text_field( $args['utm_campaign'] ), 0, 190 ),
		'utm_term'     => mb_substr( sanitize_text_field( $args['utm_term'] ), 0, 190 ),
		'utm_content'  => mb_substr( sanitize_text_field( $args['utm_content'] ), 0, 190 ),
		'referrer'     => mb_substr( esc_url_raw( $args['referrer'] ), 0, 500 ),
		'message'      => sanitize_textarea_field( $args['message'] ),
		'data'         => wp_json_encode( syl_clean_array( (array) $args['data'] ) ),
		'consent'      => wp_json_encode( syl_clean_array( (array) $args['consent'] ) ),
	);
	$row = apply_filters( 'syl_new_lead', $row, $args );

	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- custom table.
	$ok = $wpdb->insert( syl_table( 'leads' ), $row );
	if ( ! $ok ) {
		return 0;
	}
	$lead_id = (int) $wpdb->insert_id;

	$payload = array(
		'lead_id'       => $lead_id,
		'lead_type'     => $row['type'],
		'lead_status'   => $row['status'],
		'lead_name'     => $row['name'],
		'lead_email'    => $row['email'],
		'lead_phone'    => $row['phone'],
		'lead_city'     => $row['city'],
		'lead_source'   => $row['source'],
		'lead_page'     => $row['page_url'],
		'utm_source'    => $row['utm_source'],
		'utm_medium'    => $row['utm_medium'],
		'utm_campaign'  => $row['utm_campaign'],
		'lead_message'  => $row['message'],
		'advisor_id'    => $assigned,
		'advisor_name'  => $assigned ? syl_user_name( $assigned ) : '',
		'admin_url'     => admin_url( 'admin.php?page=syl-leads&lead=' . $lead_id ),
	);
	if ( $row['listing_id'] ) {
		$payload += syl_listing_payload( $row['listing_id'] );
	}

	$emails = array();
	if ( apply_filters( 'syl_email_staff_on_lead', 'signup' !== $row['type'], $row ) ) {
		$type_label = isset( $types[ $row['type'] ] ) ? $types[ $row['type'] ] : $row['type'];
		$emails[]   = array(
			syl_staff_emails( $assigned ),
			/* translators: 1: lead type, 2: name */
			sprintf( __( 'New lead: %1$s – %2$s', 'settle-y-lyf' ), $type_label, $row['name'] ? $row['name'] : $row['email'] ),
			sprintf(
				"%s\n\n%s: %s\n%s: %s\n%s: %s\n%s: %s\n%s: %s\n%s: %s\n\n%s\n\n%s",
				__( 'A new lead was added and assigned to you.', 'settle-y-lyf' ),
				__( 'Name', 'settle-y-lyf' ),
				esc_html( $row['name'] ),
				__( 'Mobile', 'settle-y-lyf' ),
				esc_html( $row['phone'] ),
				__( 'Email', 'settle-y-lyf' ),
				esc_html( $row['email'] ),
				__( 'City', 'settle-y-lyf' ),
				esc_html( $row['city'] ),
				__( 'Source', 'settle-y-lyf' ),
				esc_html( trim( $row['source'] . ' ' . $row['utm_source'] . ' ' . $row['utm_campaign'] ) ),
				__( 'Page', 'settle-y-lyf' ),
				esc_url( $row['page_url'] ),
				esc_html( trim( ( $row['listing_id'] ? syl_listing_ref( $row['listing_id'] ) . ' ' . get_the_title( $row['listing_id'] ) . "\n\n" : '' ) . $row['message'] ) ),
				$payload['admin_url']
			),
		);
	}
	if ( 'listing_enquiry' === $row['type'] && $row['listing_id'] ) {
		$emails[] = syl_interest_seller_email( $row['listing_id'] );
	}
	syl_event( 'lead_created', $payload, array_filter( $emails ) );
	return $lead_id;
}

/**
 * Recursively sanitise an array of scalar values.
 *
 * @param array $data Data.
 * @return array
 */
function syl_clean_array( $data ) {
	$out = array();
	foreach ( $data as $key => $value ) {
		$key = is_int( $key ) ? $key : sanitize_text_field( $key );
		if ( is_array( $value ) ) {
			$out[ $key ] = syl_clean_array( $value );
		} elseif ( is_scalar( $value ) || null === $value ) {
			$out[ $key ] = sanitize_textarea_field( (string) $value );
		}
	}
	return $out;
}

/**
 * Get a lead row.
 *
 * @param int $lead_id Lead ID.
 * @return object|null
 */
function syl_get_lead( $lead_id ) {
	global $wpdb;
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery
	return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . syl_table( 'leads' ) . ' WHERE id = %d', $lead_id ) );
}

/**
 * Update lead fields.
 *
 * @param int   $lead_id Lead ID.
 * @param array $fields  Fields.
 * @return bool
 */
function syl_update_lead( $lead_id, $fields ) {
	global $wpdb;
	$before = syl_get_lead( $lead_id );
	if ( ! $before ) {
		return false;
	}
	$fields['updated_at'] = syl_now();
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery
	$ok = false !== $wpdb->update( syl_table( 'leads' ), $fields, array( 'id' => $lead_id ) );
	if ( $ok && isset( $fields['status'] ) && $fields['status'] !== $before->status ) {
		syl_event(
			'lead_status_changed',
			array(
				'lead_id'     => (int) $lead_id,
				'lead_name'   => $before->name,
				'lead_email'  => $before->email,
				'lead_phone'  => $before->phone,
				'old_status'  => $before->status,
				'lead_status' => $fields['status'],
			)
		);
	}
	return $ok;
}

/**
 * Add a note to a lead.
 *
 * @param int    $lead_id Lead ID.
 * @param string $note    Note.
 * @param int    $user_id Author (0 = system).
 */
function syl_add_lead_note( $lead_id, $note, $user_id = null ) {
	global $wpdb;
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery
	$wpdb->insert(
		syl_table( 'notes' ),
		array(
			'lead_id'    => (int) $lead_id,
			'user_id'    => null === $user_id ? get_current_user_id() : (int) $user_id,
			'note'       => sanitize_textarea_field( $note ),
			'created_at' => syl_now(),
		)
	);
}

/**
 * Latest lead of a user (used to keep sign-up leads in step).
 *
 * @param int $user_id User ID.
 * @return object|null
 */
function syl_user_lead( $user_id ) {
	global $wpdb;
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery
	return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . syl_table( 'leads' ) . ' WHERE user_id = %d ORDER BY id DESC LIMIT 1', $user_id ) );
}

/**
 * Consent checkboxes for public forms.
 *
 * @param bool $privacy_required Whether privacy consent is required (always for new data).
 * @return string HTML.
 */
function syl_consent_fields( $privacy_required = true ) {
	$privacy_url = get_privacy_policy_url();
	$privacy     = $privacy_url
		/* translators: %s: privacy policy URL */
		? sprintf( __( 'I agree to the <a href="%s" target="_blank" rel="noopener">privacy policy</a> and to Business Deal Karo contacting me about this request.', 'settle-y-lyf' ), esc_url( $privacy_url ) )
		: __( 'I agree to the privacy policy and to Business Deal Karo contacting me about this request.', 'settle-y-lyf' );
	$privacy = str_replace( 'Business Deal Karo', esc_html( syl_setting( 'brand_name' ) ), $privacy );

	$html  = '<div class="syl-consents">';
	$html .= '<label class="syl-check"><input type="checkbox" name="syl_consent[privacy]" value="1"' . ( $privacy_required ? ' required' : '' ) . '> ' . wp_kses( $privacy, array( 'a' => array( 'href' => array(), 'target' => array(), 'rel' => array() ) ) ) . '</label>';
	$html .= '<label class="syl-check"><input type="checkbox" name="syl_consent[whatsapp]" value="1"> ' . esc_html__( 'Send me updates on WhatsApp and SMS (optional).', 'settle-y-lyf' ) . '</label>';
	$html .= '<label class="syl-check"><input type="checkbox" name="syl_consent[marketing]" value="1"> ' . esc_html__( 'Email me new businesses for sale and offers (optional).', 'settle-y-lyf' ) . '</label>';
	$html .= '</div>';
	return $html;
}

/**
 * Read consents from a request into a timestamped record.
 *
 * @return array
 */
function syl_consent_from_request() {
	// phpcs:ignore WordPress.Security.NonceVerification.Missing -- callers verify the nonce.
	$raw = isset( $_POST['syl_consent'] ) ? (array) wp_unslash( $_POST['syl_consent'] ) : array();
	$now = gmdate( 'c' );
	return array(
		'privacy'   => ! empty( $raw['privacy'] ) ? $now : '',
		'whatsapp'  => ! empty( $raw['whatsapp'] ) ? $now : '',
		'marketing' => ! empty( $raw['marketing'] ) ? $now : '',
		'ip'        => syl_client_ip(),
		'version'   => (string) apply_filters( 'syl_consent_version', '1' ),
	);
}

/**
 * Handle the public lead form ([syl_lead_form]).
 */
function syl_handle_lead_form() {
	syl_verify_nonce( 'syl_lead' );
	$back = syl_back_url();
	if ( syl_is_bot() ) {
		syl_redirect( $back, 'lead_sent' );
	}
	$name    = isset( $_POST['syl_name'] ) ? sanitize_text_field( wp_unslash( $_POST['syl_name'] ) ) : '';
	$email   = isset( $_POST['syl_email'] ) ? sanitize_email( wp_unslash( $_POST['syl_email'] ) ) : '';
	$phone   = isset( $_POST['syl_phone'] ) ? sanitize_text_field( wp_unslash( $_POST['syl_phone'] ) ) : '';
	$city    = isset( $_POST['syl_city'] ) ? sanitize_text_field( wp_unslash( $_POST['syl_city'] ) ) : '';
	$message = isset( $_POST['syl_message'] ) ? sanitize_textarea_field( wp_unslash( $_POST['syl_message'] ) ) : '';
	$type    = isset( $_POST['syl_type'] ) ? sanitize_key( wp_unslash( $_POST['syl_type'] ) ) : 'enquiry';
	$listing = isset( $_POST['syl_listing'] ) ? absint( $_POST['syl_listing'] ) : 0;
	$page    = isset( $_POST['syl_page'] ) ? esc_url_raw( wp_unslash( $_POST['syl_page'] ) ) : $back;
	$consent = syl_consent_from_request();

	$user_id = get_current_user_id();
	if ( $user_id ) {
		$user  = wp_get_current_user();
		$name  = $name ? $name : syl_user_name( $user_id );
		$email = $email ? $email : $user->user_email;
		$phone = $phone ? $phone : syl_user_phone( $user_id );
	}

	if ( ! $name || ( ! is_email( $email ) && ! syl_valid_phone( $phone ) ) || ! $consent['privacy'] ) {
		syl_redirect( $back, 'lead_error' );
	}
	if ( $listing && ( 'business_listing' !== get_post_type( $listing ) || 'publish' !== get_post_status( $listing ) ) ) {
		$listing = 0;
	}
	if ( syl_throttled( 'lead|' . $email . $phone, 30 ) ) {
		syl_redirect( $back, 'slow_down' );
	}

	$extra = array();
	// phpcs:ignore WordPress.Security.NonceVerification.Missing -- verified above.
	if ( ! empty( $_POST['syl_extra'] ) && is_array( $_POST['syl_extra'] ) ) {
		$extra = syl_clean_array( wp_unslash( $_POST['syl_extra'] ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitised by syl_clean_array.
	}

	syl_create_lead(
		array(
			'type'       => $type,
			'name'       => $name,
			'email'      => $email,
			'phone'      => $phone,
			'city'       => $city,
			'message'    => $message,
			'user_id'    => $user_id,
			'listing_id' => $listing,
			'source'     => 'lead_form',
			'page_url'   => $page,
			'consent'    => $consent,
			'data'       => $extra,
		)
	);

	$redirect = isset( $_POST['syl_redirect'] ) ? wp_validate_redirect( esc_url_raw( wp_unslash( $_POST['syl_redirect'] ) ), $back ) : $back;
	syl_redirect( $redirect, $listing && 'listing_enquiry' === $type ? 'interest_sent' : 'lead_sent' );
}
add_action( 'admin_post_syl_lead', 'syl_handle_lead_form' );
add_action( 'admin_post_nopriv_syl_lead', 'syl_handle_lead_form' );

/**
 * Elementor Pro forms → leads. Every Elementor Pro form submission becomes a lead.
 * Give a form field the ID name, email, phone (or mobile), city or message to map it;
 * other fields are kept in the lead's data. Set a hidden field "lead_type" to choose the type.
 * Return false from the "syl_capture_elementor_form" filter to skip a form.
 *
 * @param object $record  ElementorPro\Modules\Forms\Classes\Form_Record.
 * @param object $handler Ajax handler.
 */
function syl_capture_elementor_form( $record, $handler ) {
	if ( ! is_object( $record ) || ! method_exists( $record, 'get' ) ) {
		return;
	}
	$form_name = (string) $record->get_form_settings( 'form_name' );
	if ( ! apply_filters( 'syl_capture_elementor_form', true, $form_name, $record ) ) {
		return;
	}
	$fields = (array) $record->get( 'fields' );
	$map    = array(
		'name'    => array( 'name', 'full_name', 'fullname', 'your_name' ),
		'email'   => array( 'email', 'email_address', 'your_email' ),
		'phone'   => array( 'phone', 'mobile', 'tel', 'phone_number', 'mobile_number', 'whatsapp' ),
		'city'    => array( 'city', 'location' ),
		'message' => array( 'message', 'comments', 'requirement', 'details' ),
		'type'    => array( 'lead_type', 'type' ),
	);
	$lead = array();
	$data = array();
	foreach ( $fields as $id => $field ) {
		$value = isset( $field['value'] ) ? $field['value'] : '';
		$id    = strtolower( (string) ( isset( $field['id'] ) ? $field['id'] : $id ) );
		$title = strtolower( trim( (string) ( isset( $field['title'] ) ? $field['title'] : '' ) ) );
		$type  = isset( $field['type'] ) ? $field['type'] : '';
		$hit   = false;
		foreach ( $map as $target => $ids ) {
			if ( ! isset( $lead[ $target ] ) && ( in_array( $id, $ids, true ) || in_array( $title, $ids, true ) || ( 'email' === $target && 'email' === $type ) || ( 'phone' === $target && 'tel' === $type ) ) ) {
				$lead[ $target ] = $value;
				$hit             = true;
				break;
			}
		}
		if ( ! $hit ) {
			$data[ isset( $field['title'] ) && $field['title'] ? $field['title'] : $id ] = $value;
		}
	}
	if ( empty( $lead['email'] ) && empty( $lead['phone'] ) ) {
		return;
	}
	$meta = (array) $record->get( 'meta' );
	$page = isset( $meta['page_url']['value'] ) ? $meta['page_url']['value'] : '';
	$data['form_name'] = $form_name;

	syl_create_lead(
		array(
			'type'     => ! empty( $lead['type'] ) ? sanitize_key( $lead['type'] ) : 'enquiry',
			'name'     => isset( $lead['name'] ) ? $lead['name'] : '',
			'email'    => isset( $lead['email'] ) ? $lead['email'] : '',
			'phone'    => isset( $lead['phone'] ) ? $lead['phone'] : '',
			'city'     => isset( $lead['city'] ) ? $lead['city'] : '',
			'message'  => isset( $lead['message'] ) ? $lead['message'] : '',
			'user_id'  => get_current_user_id(),
			'source'   => 'elementor:' . sanitize_title( $form_name ),
			'page_url' => $page,
			'data'     => $data,
			'consent'  => array(
				'privacy' => gmdate( 'c' ),
				'ip'      => syl_client_ip(),
				'note'    => 'Elementor form',
			),
		)
	);
}
add_action( 'elementor_pro/forms/new_record', 'syl_capture_elementor_form', 10, 2 );

/**
 * REST endpoint for automation tools (Meta Lead Ads through Zapier, Make, Pabbly, Uncanny Automator, Bit Flows):
 * POST /wp-json/syl/v1/leads with header "X-SYL-Key: <API key from settings>" and a JSON body.
 */
function syl_register_rest() {
	register_rest_route(
		'syl/v1',
		'/leads',
		array(
			'methods'             => 'POST',
			'callback'            => 'syl_rest_create_lead',
			'permission_callback' => 'syl_rest_permission',
		)
	);
}
add_action( 'rest_api_init', 'syl_register_rest' );

/**
 * REST permission: valid API key or a staff user.
 *
 * @param WP_REST_Request $request Request.
 * @return bool|WP_Error
 */
function syl_rest_permission( $request ) {
	if ( current_user_can( 'syl_manage_leads' ) ) {
		return true;
	}
	$key      = (string) syl_setting( 'api_key' );
	$provided = (string) $request->get_header( 'x-syl-key' );
	if ( ! $provided ) {
		$provided = (string) $request->get_param( 'key' );
	}
	if ( strlen( $key ) >= 16 && $provided && hash_equals( $key, $provided ) ) {
		return true;
	}
	return new WP_Error( 'syl_forbidden', __( 'Invalid API key.', 'settle-y-lyf' ), array( 'status' => 401 ) );
}

/**
 * REST callback.
 *
 * @param WP_REST_Request $request Request.
 * @return WP_REST_Response|WP_Error
 */
function syl_rest_create_lead( $request ) {
	$params = $request->get_json_params();
	if ( ! is_array( $params ) || ! $params ) {
		$params = $request->get_body_params();
	}
	$params = is_array( $params ) ? $params : array();
	$name   = isset( $params['name'] ) ? $params['name'] : trim( ( isset( $params['first_name'] ) ? $params['first_name'] : '' ) . ' ' . ( isset( $params['last_name'] ) ? $params['last_name'] : '' ) );
	if ( empty( $params['full_name'] ) === false && ! $name ) {
		$name = $params['full_name'];
	}
	$email = isset( $params['email'] ) ? $params['email'] : '';
	$phone = isset( $params['phone'] ) ? $params['phone'] : ( isset( $params['phone_number'] ) ? $params['phone_number'] : '' );
	if ( ! is_email( $email ) && ! syl_valid_phone( $phone ) ) {
		return new WP_Error( 'syl_invalid', __( 'Send at least a valid email or phone number.', 'settle-y-lyf' ), array( 'status' => 400 ) );
	}
	$known = array( 'name', 'first_name', 'last_name', 'full_name', 'email', 'phone', 'phone_number', 'city', 'type', 'source', 'message', 'page_url', 'utm_source', 'utm_medium', 'utm_campaign', 'utm_term', 'utm_content', 'key' );
	$data  = array_diff_key( $params, array_flip( $known ) );
	$id    = syl_create_lead(
		array(
			'type'         => isset( $params['type'] ) ? sanitize_key( $params['type'] ) : 'meta_lead_ad',
			'name'         => is_scalar( $name ) ? (string) $name : '',
			'email'        => is_scalar( $email ) ? (string) $email : '',
			'phone'        => is_scalar( $phone ) ? (string) $phone : '',
			'city'         => isset( $params['city'] ) && is_scalar( $params['city'] ) ? (string) $params['city'] : '',
			'source'       => isset( $params['source'] ) && is_scalar( $params['source'] ) ? (string) $params['source'] : 'api',
			'message'      => isset( $params['message'] ) && is_scalar( $params['message'] ) ? (string) $params['message'] : '',
			'page_url'     => isset( $params['page_url'] ) && is_scalar( $params['page_url'] ) ? (string) $params['page_url'] : '',
			'utm_source'   => isset( $params['utm_source'] ) && is_scalar( $params['utm_source'] ) ? (string) $params['utm_source'] : '',
			'utm_medium'   => isset( $params['utm_medium'] ) && is_scalar( $params['utm_medium'] ) ? (string) $params['utm_medium'] : '',
			'utm_campaign' => isset( $params['utm_campaign'] ) && is_scalar( $params['utm_campaign'] ) ? (string) $params['utm_campaign'] : '',
			'utm_term'     => isset( $params['utm_term'] ) && is_scalar( $params['utm_term'] ) ? (string) $params['utm_term'] : '',
			'utm_content'  => isset( $params['utm_content'] ) && is_scalar( $params['utm_content'] ) ? (string) $params['utm_content'] : '',
			'data'         => $data,
			'consent'      => array(
				'privacy' => gmdate( 'c' ),
				'note'    => 'Collected by the external form (for example Meta lead ad form).',
			),
		)
	);
	if ( ! $id ) {
		return new WP_Error( 'syl_failed', __( 'The lead could not be saved.', 'settle-y-lyf' ), array( 'status' => 500 ) );
	}
	return new WP_REST_Response( array( 'id' => $id ), 201 );
}

/**
 * Daily: email each staff member their follow-ups due today.
 */
function syl_daily_follow_ups() {
	global $wpdb;
	$end = gmdate( 'Y-m-d 23:59:59', time() + (int) ( get_option( 'gmt_offset' ) * HOUR_IN_SECONDS ) );
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery
	$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . syl_table( 'leads' ) . " WHERE follow_up IS NOT NULL AND follow_up <= %s AND status NOT IN ('closed','not_qualified') ORDER BY follow_up ASC LIMIT 500", $end ) );
	$by   = array();
	foreach ( $rows as $row ) {
		$by[ (int) $row->assigned_to ][] = $row;
	}
	foreach ( $by as $staff_id => $leads ) {
		$user = get_userdata( $staff_id );
		if ( ! $user ) {
			continue;
		}
		$lines = array();
		foreach ( $leads as $lead ) {
			$lines[] = sprintf( '%s – %s %s (%s)', syl_date( $lead->follow_up, 'j M' ), $lead->name, $lead->phone, admin_url( 'admin.php?page=syl-leads&lead=' . $lead->id ) );
		}
		syl_event(
			'follow_ups_due',
			array(
				'staff_id'    => $staff_id,
				'staff_name'  => syl_user_name( $staff_id ),
				'staff_email' => $user->user_email,
				'count'       => count( $leads ),
			),
			array(
				array(
					$user->user_email,
					/* translators: %d: number of follow-ups */
					sprintf( _n( '%d lead follow-up due today', '%d lead follow-ups due today', count( $leads ), 'settle-y-lyf' ), count( $leads ) ),
					__( 'These leads are due for a follow-up:', 'settle-y-lyf' ) . "\n\n" . esc_html( implode( "\n", $lines ) ),
				),
			)
		);
	}
}
add_action( 'syl_daily', 'syl_daily_follow_ups' );

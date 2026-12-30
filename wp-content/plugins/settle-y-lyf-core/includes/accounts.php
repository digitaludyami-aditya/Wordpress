<?php
/**
 * Accounts: one sign-up with a role pick, role profile fields, onboarding for accounts made by
 * other plugins (OTP, Google, WooCommerce), advisor assignment, welcome message and access rules.
 *
 * @package SettleYLyf
 */

defined( 'ABSPATH' ) || exit;

/**
 * Basic account fields.
 *
 * @return array
 */
function syl_account_fields() {
	return array(
		'name'     => array(
			'label'        => __( 'Full name', 'settle-y-lyf' ),
			'type'         => 'text',
			'required'     => true,
			'autocomplete' => 'name',
			'max'          => 100,
		),
		'phone'    => array(
			'label'        => __( 'Mobile number', 'settle-y-lyf' ),
			'type'         => 'tel',
			'required'     => true,
			'autocomplete' => 'tel',
			'placeholder'  => '+91 98xxxxxxxx',
		),
		'email'    => array(
			'label'        => __( 'Email', 'settle-y-lyf' ),
			'type'         => 'email',
			'required'     => true,
			'autocomplete' => 'email',
		),
		'password' => array(
			'label'        => __( 'Create a password', 'settle-y-lyf' ),
			'type'         => 'password',
			'required'     => true,
			'autocomplete' => 'new-password',
			'help'         => __( 'At least 8 characters.', 'settle-y-lyf' ),
		),
		'city'     => array(
			'label'        => __( 'City', 'settle-y-lyf' ),
			'type'         => 'text',
			'required'     => true,
			'autocomplete' => 'address-level2',
			'max'          => 80,
		),
	);
}

/**
 * Role profile fields from the brief. Stored as user meta "syl_{key}".
 *
 * @param string $role Role.
 * @return array
 */
function syl_profile_fields( $role ) {
	$budget = array( '' => '' ) + syl_price_steps();
	unset( $budget[''] );
	$fields = array(
		'syl_buyer'   => array(
			'buyer_type'     => array(
				'label'    => __( 'Buying as', 'settle-y-lyf' ),
				'type'     => 'radio',
				'required' => true,
				'options'  => array(
					'individual' => __( 'Individual', 'settle-y-lyf' ),
					'company'    => __( 'Company or fund', 'settle-y-lyf' ),
				),
			),
			'company_name'   => array(
				'label' => __( 'Company name (if buying as a company)', 'settle-y-lyf' ),
				'type'  => 'text',
				'max'   => 120,
			),
			'budget_min'     => array(
				'label'   => __( 'Budget from', 'settle-y-lyf' ),
				'type'    => 'select',
				'options' => $budget,
			),
			'budget_max'     => array(
				'label'    => __( 'Budget up to', 'settle-y-lyf' ),
				'type'     => 'select',
				'required' => true,
				'options'  => $budget,
			),
			'industries'     => array(
				'label'   => __( 'Industries you are interested in', 'settle-y-lyf' ),
				'type'    => 'checkboxes',
				'options' => 'syl_industry_options',
			),
			'cities'         => array(
				'label'   => __( 'Preferred cities', 'settle-y-lyf' ),
				'type'    => 'checkboxes',
				'options' => 'syl_location_options',
			),
			'timeline'       => array(
				'label'    => __( 'How soon do you want to buy?', 'settle-y-lyf' ),
				'type'     => 'select',
				'required' => true,
				'options'  => array(
					'now'       => __( 'Right away', 'settle-y-lyf' ),
					'3m'        => __( 'Within 3 months', 'settle-y-lyf' ),
					'6m'        => __( 'Within 6 months', 'settle-y-lyf' ),
					'12m'       => __( 'Within a year', 'settle-y-lyf' ),
					'exploring' => __( 'Just exploring', 'settle-y-lyf' ),
				),
			),
			'proof_of_funds' => array(
				'label'  => __( 'Proof of funds (optional, PDF or image)', 'settle-y-lyf' ),
				'type'   => 'file',
				'accept' => '.pdf,.jpg,.jpeg,.png',
				'help'   => __( 'Stored encrypted. Only our team sees it. Speeds up NDA approval.', 'settle-y-lyf' ),
			),
		),
		'syl_founder' => array(
			'company_status' => array(
				'label'    => __( 'Where are you now?', 'settle-y-lyf' ),
				'type'     => 'radio',
				'required' => true,
				'options'  => array(
					'new'      => __( 'I want to start a new company', 'settle-y-lyf' ),
					'existing' => __( 'I already have a company', 'settle-y-lyf' ),
				),
			),
			'cin'            => array(
				'label' => __( 'CIN or LLPIN (existing companies)', 'settle-y-lyf' ),
				'type'  => 'text',
				'max'   => 25,
			),
			'entity_type'    => array(
				'label'   => __( 'Company type', 'settle-y-lyf' ),
				'type'    => 'select',
				'options' => array(
					'pvt_ltd'        => __( 'Private limited', 'settle-y-lyf' ),
					'llp'            => __( 'LLP', 'settle-y-lyf' ),
					'opc'            => __( 'One person company (OPC)', 'settle-y-lyf' ),
					'partnership'    => __( 'Partnership firm', 'settle-y-lyf' ),
					'proprietorship' => __( 'Proprietorship', 'settle-y-lyf' ),
					'not_sure'       => __( 'Not sure yet', 'settle-y-lyf' ),
				),
			),
			'directors'      => array(
				'label' => __( 'Number of directors or partners', 'settle-y-lyf' ),
				'type'  => 'number',
				'min'   => 1,
				'max'   => 50,
			),
			'services'       => array(
				'label'    => __( 'Services you need', 'settle-y-lyf' ),
				'type'     => 'checkboxes',
				'required' => true,
				'options'  => array(
					'incorporation' => __( 'Company registration', 'settle-y-lyf' ),
					'gst'           => __( 'GST registration and filing', 'settle-y-lyf' ),
					'compliance'    => __( 'ROC and annual compliance', 'settle-y-lyf' ),
					'accounting'    => __( 'Accounting and tax', 'settle-y-lyf' ),
					'trademark'     => __( 'Trademark', 'settle-y-lyf' ),
					'funding'       => __( 'Fund raising', 'settle-y-lyf' ),
					'valuation'     => __( 'Valuation', 'settle-y-lyf' ),
					'licences'      => __( 'Licences (FSSAI, MSME, IEC…)', 'settle-y-lyf' ),
				),
			),
		),
		'syl_partner' => array(
			'profession'    => array(
				'label'    => __( 'Profession', 'settle-y-lyf' ),
				'type'     => 'select',
				'required' => true,
				'options'  => array(
					'ca'     => __( 'Chartered accountant', 'settle-y-lyf' ),
					'cs'     => __( 'Company secretary', 'settle-y-lyf' ),
					'lawyer' => __( 'Lawyer', 'settle-y-lyf' ),
					'valuer' => __( 'Registered valuer', 'settle-y-lyf' ),
					'broker' => __( 'Business broker', 'settle-y-lyf' ),
					'other'  => __( 'Other', 'settle-y-lyf' ),
				),
			),
			'membership_no' => array(
				'label'    => __( 'Membership or registration number', 'settle-y-lyf' ),
				'type'     => 'text',
				'required' => true,
				'max'      => 40,
			),
			'firm'          => array(
				'label' => __( 'Firm name', 'settle-y-lyf' ),
				'type'  => 'text',
				'max'   => 120,
			),
			'cities'        => array(
				'label'   => __( 'Cities you serve', 'settle-y-lyf' ),
				'type'    => 'checkboxes',
				'options' => 'syl_location_options',
			),
		),
		'syl_seller'  => array(),
	);
	$out = isset( $fields[ $role ] ) ? $fields[ $role ] : array();
	return apply_filters( 'syl_profile_fields', $out, $role );
}

/**
 * Profile value for a user.
 *
 * @param int    $user_id User ID.
 * @param string $key     Field key.
 * @return mixed
 */
function syl_profile_value( $user_id, $key ) {
	return get_user_meta( $user_id, 'syl_' . $key, true );
}

/**
 * Save role profile fields from the request. Returns errors.
 *
 * @param int    $user_id User ID.
 * @param string $role    Role.
 * @param array  $input   Raw input for this role (unslashed).
 * @param bool   $check   Validate required fields.
 * @return array Errors.
 */
function syl_save_profile_fields( $user_id, $role, $input, $check = true ) {
	$errors = array();
	foreach ( syl_profile_fields( $role ) as $key => $def ) {
		if ( 'file' === $def['type'] ) {
			$files = syl_uploaded_files( 'syl_file_' . $key );
			foreach ( $files as $file ) {
				$doc = syl_store_document(
					$file,
					array(
						'kind'    => $key,
						'user_id' => $user_id,
						'title'   => $def['label'],
					)
				);
				if ( is_wp_error( $doc ) ) {
					$errors[ $key ] = $doc->get_error_message();
				}
			}
			continue;
		}
		$value = syl_sanitize_field( $def, isset( $input[ $key ] ) ? $input[ $key ] : '' );
		if ( $check && ! empty( $def['required'] ) && syl_value_empty( $value ) ) {
			/* translators: %s: field label */
			$errors[ $key ] = sprintf( __( '%s is required.', 'settle-y-lyf' ), $def['label'] );
		}
		update_user_meta( $user_id, 'syl_' . $key, $value );
	}
	if ( 'syl_buyer' === $role ) {
		$min = (int) get_user_meta( $user_id, 'syl_budget_min', true );
		$max = (int) get_user_meta( $user_id, 'syl_budget_max', true );
		if ( $min && $max && $min > $max ) {
			update_user_meta( $user_id, 'syl_budget_min', $max );
			update_user_meta( $user_id, 'syl_budget_max', $min );
		}
	}
	return $errors;
}

/**
 * Store a phone number where our plugin and common store plugins can read it.
 *
 * @param int    $user_id User ID.
 * @param string $phone   Phone.
 */
function syl_set_user_phone( $user_id, $phone ) {
	$phone = syl_normalise_phone( $phone );
	if ( ! $phone ) {
		return;
	}
	update_user_meta( $user_id, 'syl_phone', $phone );
	if ( ! get_user_meta( $user_id, 'billing_phone', true ) ) {
		update_user_meta( $user_id, 'billing_phone', $phone );
	}
	do_action( 'syl_user_phone_saved', $user_id, $phone );
}

/**
 * Save consents for a user, keeping a history.
 *
 * @param int   $user_id  User ID.
 * @param array $consents From syl_consent_from_request().
 */
function syl_save_user_consents( $user_id, $consents ) {
	update_user_meta( $user_id, 'syl_consents', $consents );
	$history   = (array) get_user_meta( $user_id, 'syl_consent_log', true );
	$history[] = $consents;
	update_user_meta( $user_id, 'syl_consent_log', array_slice( array_filter( $history ), -20 ) );
}

/**
 * Create an account from the sign-up or sell form. Returns user ID or WP_Error.
 *
 * @param array  $input Raw input (unslashed) with name, phone, email, password, city.
 * @param string $role  Member role.
 * @return int|WP_Error
 */
function syl_create_account( $input, $role ) {
	$fields = syl_account_fields();
	$values = array();
	foreach ( $fields as $key => $def ) {
		$values[ $key ] = 'password' === $key ? (string) ( isset( $input[ $key ] ) ? $input[ $key ] : '' ) : syl_sanitize_field( $def, isset( $input[ $key ] ) ? $input[ $key ] : '' );
	}
	if ( ! $values['name'] || ! $values['city'] ) {
		return new WP_Error( 'syl_missing', __( 'Please enter your name and city.', 'settle-y-lyf' ) );
	}
	if ( ! is_email( $values['email'] ) ) {
		return new WP_Error( 'syl_email', __( 'Please enter a valid email address.', 'settle-y-lyf' ) );
	}
	if ( email_exists( $values['email'] ) ) {
		return new WP_Error( 'syl_exists', __( 'An account with this email already exists. Please log in.', 'settle-y-lyf' ) );
	}
	if ( ! syl_valid_phone( $values['phone'] ) ) {
		return new WP_Error( 'syl_phone', __( 'Please enter a valid mobile number.', 'settle-y-lyf' ) );
	}
	if ( strlen( $values['password'] ) < 8 ) {
		return new WP_Error( 'syl_password', __( 'Your password must be at least 8 characters.', 'settle-y-lyf' ) );
	}
	if ( ! array_key_exists( $role, syl_member_roles() ) ) {
		return new WP_Error( 'syl_role', __( 'Please choose what you want to do.', 'settle-y-lyf' ) );
	}
	$consents = syl_consent_from_request();
	if ( ! $consents['privacy'] ) {
		return new WP_Error( 'syl_consent', __( 'Please accept the privacy policy to continue.', 'settle-y-lyf' ) );
	}

	$parts = preg_split( '/\s+/', $values['name'], 2 );
	$login = syl_unique_login( $values['email'] );

	$GLOBALS['syl_registering'] = true;
	$user_id                    = wp_insert_user(
		array(
			'user_login'   => $login,
			'user_email'   => $values['email'],
			'user_pass'    => $values['password'],
			'display_name' => $values['name'],
			'first_name'   => $parts[0],
			'last_name'    => isset( $parts[1] ) ? $parts[1] : '',
			'role'         => $role,
		)
	);
	unset( $GLOBALS['syl_registering'] );
	if ( is_wp_error( $user_id ) ) {
		return $user_id;
	}
	syl_set_user_phone( $user_id, $values['phone'] );
	update_user_meta( $user_id, 'syl_city', $values['city'] );
	syl_save_user_consents( $user_id, $consents );
	update_user_meta( $user_id, 'syl_signup_source', 'website' );
	return $user_id;
}

/**
 * Username from an email address.
 *
 * @param string $email Email.
 * @return string
 */
function syl_unique_login( $email ) {
	$base  = sanitize_user( strstr( $email, '@', true ), true );
	$base  = $base ? mb_substr( $base, 0, 40 ) : 'member';
	$login = $base;
	$i     = 1;
	while ( username_exists( $login ) ) {
		$login = $base . ++$i;
	}
	return $login;
}

/**
 * Finish a new account: advisor, lead (with page and UTM), welcome email and the account_created event.
 * Runs once per user whatever plugin created the account.
 *
 * @param int    $user_id User ID.
 * @param string $source  Where the account came from.
 * @param array  $extra   Extra lead data.
 */
function syl_after_signup( $user_id, $source = 'website', $extra = array() ) {
	if ( get_user_meta( $user_id, 'syl_welcomed', true ) ) {
		return;
	}
	update_user_meta( $user_id, 'syl_welcomed', gmdate( 'c' ) );

	$user    = get_userdata( $user_id );
	$advisor = syl_user_advisor( $user_id );
	$roles   = syl_user_member_roles( $user_id );
	$role    = $roles ? $roles[0] : '';
	$lead_id = syl_create_lead(
		array(
			'type'        => $role ? syl_lead_type_for_role( $role ) : 'signup',
			'status'      => 'signed_up',
			'name'        => syl_user_name( $user_id ),
			'email'       => $user->user_email,
			'phone'       => syl_user_phone( $user_id ),
			'city'        => (string) get_user_meta( $user_id, 'syl_city', true ),
			'user_id'     => $user_id,
			'assigned_to' => $advisor,
			'source'      => 'signup:' . $source,
			'page_url'    => isset( $extra['page_url'] ) ? $extra['page_url'] : '',
			'consent'     => (array) get_user_meta( $user_id, 'syl_consents', true ),
			'data'        => isset( $extra['data'] ) ? $extra['data'] : array(),
		)
	);
	update_user_meta( $user_id, 'syl_lead_id', $lead_id );
	syl_send_welcome( $user_id );
}

/**
 * Welcome email to the new member naming their advisor, a note to the advisor and the
 * account_created event (hook your WhatsApp plugin to it for the WhatsApp welcome).
 *
 * @param int $user_id User ID.
 */
function syl_send_welcome( $user_id ) {
	$user    = get_userdata( $user_id );
	$advisor = syl_user_advisor( $user_id );
	$adv     = syl_advisor_details( $advisor );
	$company = syl_setting( 'brand_name' );
	$roles   = syl_user_member_roles( $user_id );
	$labels  = array_intersect_key( syl_member_roles(), array_flip( $roles ) );

	$body = sprintf(
		/* translators: 1: name, 2: company, 3: advisor name, 4: advisor phone, 5: advisor email, 6: dashboard URL */
		__( "Hello %1\$s,\n\nWelcome to %2\$s. Your account is ready.\n\nYour advisor is %3\$s. They will call you shortly, or you can reach them on %4\$s or %5\$s.\n\nYour dashboard: %6\$s", 'settle-y-lyf' ),
		esc_html( syl_user_name( $user_id ) ),
		esc_html( $company ),
		esc_html( $adv['name'] ),
		esc_html( $adv['phone'] ),
		esc_html( $adv['email'] ),
		esc_url( syl_dashboard_url() )
	);
	$emails = array(
		/* translators: %s: company */
		array( $user->user_email, sprintf( __( 'Welcome to %s', 'settle-y-lyf' ), $company ), $body ),
	);
	$staff_body = sprintf(
		/* translators: 1: name, 2: roles, 3: phone, 4: email, 5: city, 6: link */
		__( "A new member was assigned to you.\n\nName: %1\$s\nProfile: %2\$s\nMobile: %3\$s\nEmail: %4\$s\nCity: %5\$s\n\n%6\$s", 'settle-y-lyf' ),
		esc_html( syl_user_name( $user_id ) ),
		esc_html( $labels ? implode( ', ', $labels ) : __( 'Not chosen yet', 'settle-y-lyf' ) ),
		esc_html( syl_user_phone( $user_id ) ),
		esc_html( $user->user_email ),
		esc_html( get_user_meta( $user_id, 'syl_city', true ) ),
		admin_url( 'admin.php?page=syl-leads&s=' . rawurlencode( $user->user_email ) )
	);
	/* translators: %s: name */
	$emails[] = array( syl_staff_emails( $advisor ), sprintf( __( 'New sign-up: %s', 'settle-y-lyf' ), syl_user_name( $user_id ) ), $staff_body );

	syl_event(
		'account_created',
		syl_user_payload( $user_id ) + array(
			'advisor_id'       => $advisor,
			'advisor_name'     => $adv['name'],
			'advisor_phone'    => $adv['phone'],
			'advisor_email'    => $adv['email'],
			'advisor_whatsapp' => $adv['whatsapp_link'],
			'dashboard_url'    => syl_dashboard_url(),
		),
		$emails
	);
}

/**
 * Any account made outside our own forms (OTP plugin, Google sign-in, WooCommerce checkout,
 * wp-login.php registration, Elementor, imports): give it an advisor, a lead and the welcome.
 * Accounts created by an administrator in wp-admin are skipped.
 *
 * @param int $user_id User ID.
 */
function syl_on_user_register( $user_id ) {
	if ( ! empty( $GLOBALS['syl_registering'] ) ) {
		return;
	}
	if ( is_admin() && ! wp_doing_ajax() && current_user_can( 'create_users' ) ) {
		return;
	}
	$user  = get_userdata( $user_id );
	$staff = array( 'administrator', 'editor', 'author', 'shop_manager', 'syl_staff' );
	if ( ! $user || array_intersect( $staff, (array) $user->roles ) ) {
		return;
	}
	// Other plugins often save the phone number after user_register, so finish at the end of the request.
	add_action(
		'shutdown',
		function () use ( $user_id ) {
			if ( ! get_user_meta( $user_id, 'syl_city', true ) && get_user_meta( $user_id, 'billing_city', true ) ) {
				update_user_meta( $user_id, 'syl_city', get_user_meta( $user_id, 'billing_city', true ) );
			}
			syl_after_signup( $user_id, 'plugin', array( 'page_url' => wp_get_referer() ? wp_get_referer() : '' ) );
		},
		1
	);
}
add_action( 'user_register', 'syl_on_user_register', 20 );

/**
 * Whether a user still needs to pick a role (accounts from OTP / Google / WooCommerce).
 *
 * @param int $user_id User ID.
 * @return bool
 */
function syl_needs_onboarding( $user_id ) {
	if ( ! $user_id || syl_is_staff( $user_id ) || user_can( $user_id, 'edit_posts' ) ) {
		return false;
	}
	return ! syl_user_member_roles( $user_id );
}

/**
 * Handle the sign-up form ([syl_register]).
 */
function syl_handle_register() {
	syl_verify_nonce( 'syl_register' );
	$back = syl_back_url();
	if ( syl_is_bot() ) {
		syl_redirect( $back );
	}
	$input = isset( $_POST['syl_account'] ) ? (array) wp_unslash( $_POST['syl_account'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitised per field.
	$role  = isset( $_POST['syl_role'] ) ? sanitize_key( wp_unslash( $_POST['syl_role'] ) ) : '';
	if ( syl_signup_throttled() ) {
		syl_form_error( syl_signup_wait_message(), $input );
		syl_redirect( add_query_arg( 'role', $role, $back ) );
	}

	$user_id = syl_create_account( $input, $role );
	if ( is_wp_error( $user_id ) ) {
		syl_form_error( $user_id->get_error_message(), $input );
		syl_redirect( add_query_arg( 'role', $role, $back ) );
	}
	$profile = isset( $_POST['syl_profile'][ $role ] ) ? (array) wp_unslash( $_POST['syl_profile'][ $role ] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitised per field.
	syl_save_profile_fields( $user_id, $role, $profile, false );

	wp_set_current_user( $user_id );
	wp_set_auth_cookie( $user_id, true );
	$page = isset( $_POST['syl_page'] ) ? esc_url_raw( wp_unslash( $_POST['syl_page'] ) ) : '';
	syl_after_signup( $user_id, 'website', array( 'page_url' => $page ) );

	$target = 'syl_seller' === $role ? syl_page_url( 'sell' ) : syl_dashboard_url();
	syl_redirect( syl_redirect_target( $target ), 'registered' );
}
add_action( 'admin_post_nopriv_syl_register', 'syl_handle_register' );
add_action( 'admin_post_syl_register', 'syl_handle_register' );

/**
 * Handle onboarding and "add a profile" (logged-in users choosing a role and filling its fields).
 */
function syl_handle_profile() {
	syl_verify_nonce( 'syl_profile' );
	$user_id = get_current_user_id();
	if ( ! $user_id ) {
		syl_redirect( syl_login_url( syl_dashboard_url() ) );
	}
	$back      = syl_back_url();
	$new_role  = isset( $_POST['syl_role'] ) ? sanitize_key( wp_unslash( $_POST['syl_role'] ) ) : '';
	$had_roles = syl_user_member_roles( $user_id );
	$account   = isset( $_POST['syl_account'] ) ? (array) wp_unslash( $_POST['syl_account'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitised below.

	// Basic details.
	$fields = syl_account_fields();
	if ( isset( $account['name'] ) ) {
		$name = syl_sanitize_field( $fields['name'], $account['name'] );
		if ( $name ) {
			$parts = preg_split( '/\s+/', $name, 2 );
			wp_update_user(
				array(
					'ID'           => $user_id,
					'display_name' => $name,
					'first_name'   => $parts[0],
					'last_name'    => isset( $parts[1] ) ? $parts[1] : '',
				)
			);
		}
	}
	if ( isset( $account['phone'] ) && syl_valid_phone( $account['phone'] ) ) {
		syl_set_user_phone( $user_id, $account['phone'] );
	}
	if ( isset( $account['city'] ) ) {
		update_user_meta( $user_id, 'syl_city', syl_sanitize_field( $fields['city'], $account['city'] ) );
	}
	if ( isset( $_POST['syl_consent'] ) ) {
		$consents = syl_consent_from_request();
		if ( ! $consents['privacy'] && ! syl_has_consent( $user_id, 'privacy' ) ) {
			syl_form_error( __( 'Please accept the privacy policy to continue.', 'settle-y-lyf' ) );
			syl_redirect( $back );
		}
		if ( ! $consents['privacy'] ) {
			$old                  = (array) get_user_meta( $user_id, 'syl_consents', true );
			$consents['privacy'] = isset( $old['privacy'] ) ? $old['privacy'] : '';
		}
		syl_save_user_consents( $user_id, $consents );
	}

	$user = new WP_User( $user_id );
	if ( $new_role && array_key_exists( $new_role, syl_member_roles() ) && ! in_array( $new_role, $had_roles, true ) && ! syl_is_staff( $user_id ) ) {
		if ( in_array( 'subscriber', (array) $user->roles, true ) ) {
			$user->remove_role( 'subscriber' );
		}
		$user->add_role( $new_role );
		$lead = syl_user_lead( $user_id );
		if ( $lead && 'signup' === $lead->type ) {
			syl_update_lead( $lead->id, array( 'type' => syl_lead_type_for_role( $new_role ) ) );
		} elseif ( $had_roles ) {
			syl_create_lead(
				array(
					'type'     => syl_lead_type_for_role( $new_role ),
					'status'   => 'signed_up',
					'name'     => syl_user_name( $user_id ),
					'email'    => $user->user_email,
					'phone'    => syl_user_phone( $user_id ),
					'city'     => (string) get_user_meta( $user_id, 'syl_city', true ),
					'user_id'  => $user_id,
					'source'   => 'add_profile',
				)
			);
		}
	}

	$profiles = isset( $_POST['syl_profile'] ) ? (array) wp_unslash( $_POST['syl_profile'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitised per field.
	$errors   = array();
	foreach ( syl_user_member_roles( $user_id ) as $role ) {
		if ( isset( $profiles[ $role ] ) || $role === $new_role ) {
			$errors = array_merge( $errors, syl_save_profile_fields( $user_id, $role, isset( $profiles[ $role ] ) ? (array) $profiles[ $role ] : array(), false ) );
		}
	}
	if ( ! get_user_meta( $user_id, 'syl_welcomed', true ) ) {
		syl_after_signup( $user_id, 'onboarding' );
	}
	if ( $errors ) {
		syl_form_error( implode( ' ', $errors ) );
	}

	if ( 'syl_seller' === $new_role && ! in_array( 'syl_seller', $had_roles, true ) ) {
		syl_redirect( syl_page_url( 'sell' ), 'role_added' );
	}
	syl_redirect( $new_role && ! in_array( $new_role, $had_roles, true ) && $had_roles ? syl_dashboard_url() : $back, $new_role && $had_roles ? 'role_added' : 'profile_saved' );
}
add_action( 'admin_post_syl_profile', 'syl_handle_profile' );

/**
 * Keep a one-time form error (and the entered values, minus passwords) for the next page view.
 *
 * @param string $message Message.
 * @param array  $input   Entered values.
 */
function syl_form_error( $message, $input = array() ) {
	unset( $input['password'] );
	$token = strtolower( wp_generate_password( 20, false ) );
	set_transient( 'syl_err_' . $token, array( 'message' => $message, 'input' => $input ), 10 * MINUTE_IN_SECONDS );
	setcookie( 'syl_err', $token, time() + 10 * MINUTE_IN_SECONDS, COOKIEPATH ? COOKIEPATH : '/', COOKIE_DOMAIN, is_ssl(), true );
	$_COOKIE['syl_err'] = $token;
}

/**
 * Read (once) the form error saved by syl_form_error().
 *
 * @return array|null message, input
 */
function syl_take_form_error() {
	static $taken = null;
	if ( null !== $taken ) {
		return $taken ? $taken : null;
	}
	$token = isset( $_COOKIE['syl_err'] ) ? sanitize_key( wp_unslash( $_COOKIE['syl_err'] ) ) : '';
	$taken = false;
	if ( $token ) {
		$data = get_transient( 'syl_err_' . $token );
		delete_transient( 'syl_err_' . $token );
		if ( ! headers_sent() ) {
			setcookie( 'syl_err', '', time() - 3600, COOKIEPATH ? COOKIEPATH : '/', COOKIE_DOMAIN, is_ssl(), true );
		}
		$taken = is_array( $data ) ? $data : false;
	}
	return $taken ? $taken : null;
}

/**
 * Print a form error, if any.
 *
 * @return string HTML.
 */
function syl_form_error_html() {
	$error = syl_take_form_error();
	return $error ? '<div class="syl-notice syl-notice--error" role="alert">' . esc_html( $error['message'] ) . '</div>' : '';
}

/**
 * Values entered before a form error (for refilling the form).
 *
 * @return array
 */
function syl_old_input() {
	$error = syl_take_form_error();
	return ( $error && isset( $error['input'] ) ) ? (array) $error['input'] : array();
}

/**
 * Keep a guest's listing for an hour, so nothing is lost if they turn out to have an account and
 * must log in first. Only the browser that typed it can get it back.
 *
 * @param array $input Entered listing values.
 */
function syl_keep_draft( $input ) {
	unset( $input['_account'], $input['password'] );
	$token = strtolower( wp_generate_password( 32, false ) );
	set_transient( 'syl_draft_' . $token, $input, HOUR_IN_SECONDS );
	setcookie( 'syl_draft', $token, time() + HOUR_IN_SECONDS, COOKIEPATH ? COOKIEPATH : '/', COOKIE_DOMAIN, is_ssl(), true );
}

/**
 * The listing kept by syl_keep_draft().
 *
 * @return array
 */
function syl_draft() {
	$token = isset( $_COOKIE['syl_draft'] ) ? sanitize_key( wp_unslash( $_COOKIE['syl_draft'] ) ) : '';
	$draft = $token ? get_transient( 'syl_draft_' . $token ) : false;
	return is_array( $draft ) ? $draft : array();
}

/**
 * Forget the kept listing once it is sent.
 */
function syl_forget_draft() {
	if ( ! empty( $_COOKIE['syl_draft'] ) ) {
		delete_transient( 'syl_draft_' . sanitize_key( wp_unslash( $_COOKIE['syl_draft'] ) ) );
		setcookie( 'syl_draft', '', time() - 3600, COOKIEPATH ? COOKIEPATH : '/', COOKIE_DOMAIN, is_ssl(), true );
	}
}
add_action( 'wp_logout', 'syl_forget_draft' );

/**
 * Members (not staff) land on their dashboard after logging in.
 *
 * @param string  $redirect  Redirect.
 * @param string  $requested Requested redirect.
 * @param WP_User $user      User.
 * @return string
 */
function syl_login_redirect( $redirect, $requested, $user ) {
	if ( $user instanceof WP_User && ! $user->has_cap( 'edit_posts' ) && ! $user->has_cap( 'syl_manage_leads' ) ) {
		if ( ! $requested || admin_url() === $requested || false !== strpos( $requested, '/wp-admin' ) ) {
			return syl_dashboard_url();
		}
	}
	return $redirect;
}
add_filter( 'login_redirect', 'syl_login_redirect', 20, 3 );

/**
 * Keep members out of wp-admin (they use the front-end dashboard).
 */
function syl_block_admin() {
	global $pagenow;
	if ( wp_doing_ajax() || 'admin-post.php' === $pagenow || ! is_user_logged_in() ) {
		return;
	}
	if ( current_user_can( 'edit_posts' ) || current_user_can( 'syl_manage_leads' ) || current_user_can( 'manage_woocommerce' ) ) {
		return;
	}
	if ( array_intersect( syl_user_member_roles( get_current_user_id() ), array_keys( syl_member_roles() ) ) ) {
		wp_safe_redirect( syl_dashboard_url() );
		exit;
	}
}
add_action( 'admin_init', 'syl_block_admin' );

/**
 * Hide the admin bar for members.
 *
 * @param bool $show Show.
 * @return bool
 */
function syl_hide_admin_bar( $show ) {
	if ( is_user_logged_in() && ! current_user_can( 'edit_posts' ) && ! current_user_can( 'syl_manage_leads' ) ) {
		return false;
	}
	return $show;
}
add_filter( 'show_admin_bar', 'syl_hide_admin_bar' );

/**
 * Handle the login form posted from [syl_login] (wraps wp_signon to keep errors on our page).
 */
function syl_handle_login() {
	syl_verify_nonce( 'syl_login' );
	$back = syl_back_url();
	if ( syl_throttled( 'login|' . ( isset( $_POST['log'] ) ? sanitize_text_field( wp_unslash( $_POST['log'] ) ) : '' ), 3 ) ) {
		syl_redirect( $back, 'slow_down' );
	}
	$login = isset( $_POST['log'] ) ? sanitize_text_field( wp_unslash( $_POST['log'] ) ) : '';
	if ( is_email( $login ) ) {
		$user  = get_user_by( 'email', $login );
		$login = $user ? $user->user_login : $login;
	}
	$user = wp_signon(
		array(
			'user_login'    => $login,
			'user_password' => isset( $_POST['pwd'] ) ? (string) wp_unslash( $_POST['pwd'] ) : '', // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- passwords are not sanitised.
			'remember'      => ! empty( $_POST['rememberme'] ),
		),
		is_ssl()
	);
	if ( is_wp_error( $user ) ) {
		syl_form_error( __( 'The email or password is not correct.', 'settle-y-lyf' ), array( 'log' => $login ) );
		syl_redirect( $back );
	}
	$default = ( $user->has_cap( 'edit_posts' ) || $user->has_cap( 'syl_manage_leads' ) ) ? admin_url() : syl_dashboard_url();
	wp_safe_redirect( syl_redirect_target( $default ) );
	exit;
}
add_action( 'admin_post_nopriv_syl_login', 'syl_handle_login' );
add_action( 'admin_post_syl_login', 'syl_handle_login' );

/**
 * Staff can see and change a member's advisor and phone on the user profile screen.
 *
 * @param WP_User $user User.
 */
function syl_user_profile_fields( $user ) {
	if ( ! current_user_can( 'syl_manage_leads' ) ) {
		return;
	}
	$staff = get_users(
		array(
			'role__in' => array( 'syl_staff', 'administrator' ),
			'orderby'  => 'display_name',
		)
	);
	$advisor = (int) get_user_meta( $user->ID, 'syl_advisor', true );
	?>
	<h2><?php esc_html_e( 'Business Deal Karo', 'settle-y-lyf' ); ?></h2>
	<table class="form-table" role="presentation">
		<tr>
			<th><label for="syl_phone"><?php esc_html_e( 'Mobile', 'settle-y-lyf' ); ?></label></th>
			<td><input type="tel" name="syl_phone" id="syl_phone" class="regular-text" value="<?php echo esc_attr( syl_user_phone( $user->ID ) ); ?>"></td>
		</tr>
		<tr>
			<th><label for="syl_advisor"><?php esc_html_e( 'Advisor', 'settle-y-lyf' ); ?></label></th>
			<td>
				<select name="syl_advisor" id="syl_advisor">
					<option value="0"><?php esc_html_e( '— None —', 'settle-y-lyf' ); ?></option>
					<?php foreach ( $staff as $member ) : ?>
						<option value="<?php echo (int) $member->ID; ?>" <?php selected( $advisor, $member->ID ); ?>><?php echo esc_html( $member->display_name ); ?></option>
					<?php endforeach; ?>
				</select>
			</td>
		</tr>
	</table>
	<?php
}
add_action( 'show_user_profile', 'syl_user_profile_fields' );
add_action( 'edit_user_profile', 'syl_user_profile_fields' );

/**
 * Save the staff-only profile fields.
 *
 * @param int $user_id User ID.
 */
function syl_save_user_profile_fields( $user_id ) {
	if ( ! current_user_can( 'syl_manage_leads' ) || ! current_user_can( 'edit_user', $user_id ) ) {
		return;
	}
	check_admin_referer( 'update-user_' . $user_id );
	if ( isset( $_POST['syl_phone'] ) ) {
		$phone = sanitize_text_field( wp_unslash( $_POST['syl_phone'] ) );
		if ( $phone ) {
			syl_set_user_phone( $user_id, $phone );
		}
	}
	if ( isset( $_POST['syl_advisor'] ) ) {
		update_user_meta( $user_id, 'syl_advisor', absint( $_POST['syl_advisor'] ) );
	}
}
add_action( 'personal_options_update', 'syl_save_user_profile_fields' );
add_action( 'edit_user_profile_update', 'syl_save_user_profile_fields' );

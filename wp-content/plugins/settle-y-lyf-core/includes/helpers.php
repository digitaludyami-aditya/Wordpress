<?php
/**
 * Shared helpers: settings, money, labels, URLs, notices, templates.
 *
 * @package SettleYLyf
 */

defined( 'ABSPATH' ) || exit;

/**
 * Default settings.
 *
 * @return array
 */
function syl_default_settings() {
	return array(
		// Company (used in the footer block, emails and the NDA).
		'brand_name'        => 'Business Deal Karo', // Shown to visitors and in emails.
		'company_name'      => 'Settle Y Lyf Financial Services Pvt Ltd',
		'company_cin'       => '',
		'company_gstin'     => '',
		'company_address'   => '',
		'company_phone'     => '',
		'company_whatsapp'  => '',
		'company_email'     => '',
		'grievance_officer' => '',
		'grievance_email'   => '',
		'grievance_days'    => '15',
		// Marketplace.
		'currency_symbol'   => '₹',
		'number_format'     => 'indian',
		'per_page'          => 12,
		'nda_approver'      => 'seller_or_staff',
		'notify_email'      => '',
		'assign_mode'       => 'round_robin',
		'assign_user'       => 0,
		'max_upload_mb'     => 15,
		'buyer_downloads'   => 0,
		'stat_deals_closed' => '',
		'stat_valued'       => '',
		// Look.
		'color_primary'     => '#0b3d6e',
		'color_accent'      => '#f2a541',
		'auto_header'       => 0,
		'auto_footer'       => 0,
		// Integrations.
		'phone_meta_keys'   => 'billing_phone, phone_number, phone, mobile, digits_phone, mo_phone_number',
		'social_shortcode'  => '',
		'signup_shortcode'  => '',
		'webhook_url'       => '',
		'webhook_secret'    => '',
		'api_key'           => '',
		'product_listing'   => 0,
		'product_featured'  => 0,
		'product_valuation' => 0,
		'featured_days'     => 30,
		'nda_template'      => '',
		'valuation_note'    => '',
	);
}

/**
 * Read a setting.
 *
 * @param string $key     Key.
 * @param mixed  $default Fallback.
 * @return mixed
 */
function syl_setting( $key, $default = null ) {
	$all = syl_settings();
	return array_key_exists( $key, $all ) ? $all[ $key ] : $default;
}

/**
 * Save some settings from code (not from the settings form), keeping the rest.
 *
 * @param array $changes key => value.
 */
function syl_save_settings( array $changes ) {
	$GLOBALS['syl_saving_settings'] = true;
	update_option( 'syl_settings', array_merge( (array) get_option( 'syl_settings', array() ), $changes ) );
	unset( $GLOBALS['syl_saving_settings'] );
	syl_settings( true );
}

/**
 * All settings merged with defaults (cached per request).
 *
 * @param bool $reset Forget the cache (after saving).
 * @return array
 */
function syl_settings( $reset = false ) {
	static $cache = null;
	if ( $reset || null === $cache ) {
		$cache = wp_parse_args( (array) get_option( 'syl_settings', array() ), syl_default_settings() );
	}
	return $cache;
}

/**
 * Indian digit grouping: 1,25,00,000.
 *
 * @param float $amount Amount.
 * @return string
 */
function syl_indian_number( $amount ) {
	$int = (string) (int) round( abs( (float) $amount ) );
	if ( strlen( $int ) <= 3 ) {
		return $int;
	}
	$last3 = substr( $int, -3 );
	$rest  = preg_replace( '/\B(?=(\d{2})+(?!\d))/', ',', substr( $int, 0, -3 ) );
	return $rest . ',' . $last3;
}

/**
 * "2.50" → "2.5".
 *
 * @param float $value    Value.
 * @param int   $decimals Decimals.
 * @return string
 */
function syl_trim_decimal( $value, $decimals = 2 ) {
	return rtrim( rtrim( number_format( (float) $value, $decimals, '.', '' ), '0' ), '.' );
}

/**
 * Format money: ₹45 L, ₹2.5 Cr (compact) or ₹1,25,00,000.
 *
 * @param mixed  $amount  Amount in rupees.
 * @param bool   $compact Compact notation.
 * @param string $empty   Text for zero / empty.
 * @return string
 */
function syl_money( $amount, $compact = false, $empty = null ) {
	$amount = (float) $amount;
	$symbol = syl_setting( 'currency_symbol', '₹' );
	if ( $amount <= 0 ) {
		return null === $empty ? __( 'On request', 'settle-y-lyf' ) : $empty;
	}
	if ( 'indian' === syl_setting( 'number_format', 'indian' ) ) {
		if ( $compact ) {
			if ( $amount >= 10000000 ) {
				return $symbol . syl_trim_decimal( $amount / 10000000 ) . ' Cr';
			}
			if ( $amount >= 100000 ) {
				return $symbol . syl_trim_decimal( $amount / 100000 ) . ' L';
			}
		}
		return $symbol . syl_indian_number( $amount );
	}
	if ( $compact && $amount >= 1000000 ) {
		return $symbol . syl_trim_decimal( $amount / 1000000 ) . 'M';
	}
	return $symbol . number_format_i18n( $amount );
}

/**
 * Price steps for the search filters.
 *
 * @return array value => label
 */
function syl_price_steps() {
	$steps = array( 1000000, 2500000, 5000000, 10000000, 25000000, 50000000, 100000000, 250000000, 500000000, 1000000000 );
	$out   = array();
	foreach ( $steps as $step ) {
		$out[ $step ] = syl_money( $step, true );
	}
	return $out;
}

/**
 * Yearly revenue bands. Each band: label, min, max (rupees). Rank = order.
 *
 * @return array
 */
function syl_revenue_bands() {
	return array(
		'r1' => array( 'label' => __( 'Under ₹50 L', 'settle-y-lyf' ), 'min' => 0, 'max' => 5000000 ),
		'r2' => array( 'label' => __( '₹50 L – 1 Cr', 'settle-y-lyf' ), 'min' => 5000000, 'max' => 10000000 ),
		'r3' => array( 'label' => __( '₹1 – 5 Cr', 'settle-y-lyf' ), 'min' => 10000000, 'max' => 50000000 ),
		'r4' => array( 'label' => __( '₹5 – 10 Cr', 'settle-y-lyf' ), 'min' => 50000000, 'max' => 100000000 ),
		'r5' => array( 'label' => __( '₹10 – 25 Cr', 'settle-y-lyf' ), 'min' => 100000000, 'max' => 250000000 ),
		'r6' => array( 'label' => __( '₹25 – 50 Cr', 'settle-y-lyf' ), 'min' => 250000000, 'max' => 500000000 ),
		'r7' => array( 'label' => __( '₹50 – 100 Cr', 'settle-y-lyf' ), 'min' => 500000000, 'max' => 1000000000 ),
		'r8' => array( 'label' => __( 'Over ₹100 Cr', 'settle-y-lyf' ), 'min' => 1000000000, 'max' => 0 ),
	);
}

/**
 * Yearly profit bands.
 *
 * @return array
 */
function syl_profit_bands() {
	return array(
		'p0' => array( 'label' => __( 'Loss-making or break-even', 'settle-y-lyf' ), 'min' => -PHP_INT_MAX, 'max' => 1 ),
		'p1' => array( 'label' => __( 'Under ₹10 L', 'settle-y-lyf' ), 'min' => 1, 'max' => 1000000 ),
		'p2' => array( 'label' => __( '₹10 – 25 L', 'settle-y-lyf' ), 'min' => 1000000, 'max' => 2500000 ),
		'p3' => array( 'label' => __( '₹25 L – 1 Cr', 'settle-y-lyf' ), 'min' => 2500000, 'max' => 10000000 ),
		'p4' => array( 'label' => __( '₹1 – 5 Cr', 'settle-y-lyf' ), 'min' => 10000000, 'max' => 50000000 ),
		'p5' => array( 'label' => __( '₹5 – 10 Cr', 'settle-y-lyf' ), 'min' => 50000000, 'max' => 100000000 ),
		'p6' => array( 'label' => __( 'Over ₹10 Cr', 'settle-y-lyf' ), 'min' => 100000000, 'max' => 0 ),
	);
}

/**
 * Band key for an exact amount.
 *
 * @param float  $amount Amount.
 * @param string $kind   revenue|profit.
 * @return string
 */
function syl_band_for( $amount, $kind ) {
	$bands = 'profit' === $kind ? syl_profit_bands() : syl_revenue_bands();
	foreach ( $bands as $key => $band ) {
		if ( $amount >= $band['min'] && ( 0 === $band['max'] || $amount < $band['max'] ) ) {
			return $key;
		}
	}
	return '';
}

/**
 * Label of a band.
 *
 * @param string $key  Band key.
 * @param string $kind revenue|profit.
 * @return string
 */
function syl_band_label( $key, $kind ) {
	$bands = 'profit' === $kind ? syl_profit_bands() : syl_revenue_bands();
	return isset( $bands[ $key ] ) ? $bands[ $key ]['label'] : '';
}

/**
 * Numeric rank of a band (for "at least" filters).
 *
 * @param string $key Band key.
 * @return int
 */
function syl_band_rank( $key ) {
	return (int) substr( (string) $key, 1 );
}

/**
 * Deal structures.
 *
 * @return array
 */
function syl_deal_types() {
	return array(
		'full_sale'  => __( 'Full sale', 'settle-y-lyf' ),
		'majority'   => __( 'Majority stake', 'settle-y-lyf' ),
		'minority'   => __( 'Minority stake or investment', 'settle-y-lyf' ),
		'asset_sale' => __( 'Asset sale', 'settle-y-lyf' ),
		'franchise'  => __( 'Franchise resale', 'settle-y-lyf' ),
	);
}

/**
 * Reasons for sale.
 *
 * @return array
 */
function syl_sale_reasons() {
	return array(
		'retirement'   => __( 'Retirement', 'settle-y-lyf' ),
		'new_venture'  => __( 'Starting a new venture', 'settle-y-lyf' ),
		'partner_exit' => __( 'Partner exit', 'settle-y-lyf' ),
		'relocation'   => __( 'Relocation', 'settle-y-lyf' ),
		'growth'       => __( 'Raising capital for growth', 'settle-y-lyf' ),
		'health'       => __( 'Health or family reasons', 'settle-y-lyf' ),
		'restructure'  => __( 'Financial restructuring', 'settle-y-lyf' ),
		'other'        => __( 'Other', 'settle-y-lyf' ),
	);
}

/**
 * Listing sale statuses.
 *
 * @return array
 */
function syl_sale_statuses() {
	return array(
		'active'      => __( 'Available', 'settle-y-lyf' ),
		'under_offer' => __( 'Under offer', 'settle-y-lyf' ),
		'sold'        => __( 'Sold', 'settle-y-lyf' ),
	);
}

/**
 * Account roles a person can pick at sign-up.
 *
 * @return array role => label
 */
function syl_member_roles() {
	return array(
		'syl_seller'  => __( 'Seller', 'settle-y-lyf' ),
		'syl_buyer'   => __( 'Buyer or investor', 'settle-y-lyf' ),
		'syl_founder' => __( 'Startup or company', 'settle-y-lyf' ),
		'syl_partner' => __( 'Partner (CA, CS, lawyer, valuer, broker)', 'settle-y-lyf' ),
	);
}

/**
 * Whether a user has a role.
 *
 * @param string $role    Role.
 * @param int    $user_id User ID (current by default).
 * @return bool
 */
function syl_user_has_role( $role, $user_id = 0 ) {
	$user = $user_id ? get_userdata( $user_id ) : wp_get_current_user();
	return $user && $user->exists() && in_array( $role, (array) $user->roles, true );
}

/**
 * Whether a user is Business Deal Karo staff (or an administrator).
 *
 * @param int $user_id User ID (current by default).
 * @return bool
 */
function syl_is_staff( $user_id = 0 ) {
	return $user_id ? user_can( $user_id, 'syl_manage_leads' ) : current_user_can( 'syl_manage_leads' );
}

/**
 * The marketplace roles a user holds.
 *
 * @param int $user_id User ID.
 * @return string[]
 */
function syl_user_member_roles( $user_id ) {
	$user = get_userdata( $user_id );
	if ( ! $user ) {
		return array();
	}
	return array_values( array_intersect( (array) $user->roles, array_keys( syl_member_roles() ) ) );
}

/**
 * A user's phone number. Reads our own field first, then the keys that OTP,
 * SMS and WooCommerce plugins use (configurable in the settings).
 *
 * @param int $user_id User ID.
 * @return string
 */
function syl_user_phone( $user_id ) {
	$phone = get_user_meta( $user_id, 'syl_phone', true );
	if ( $phone ) {
		return $phone;
	}
	$keys = array_filter( array_map( 'trim', explode( ',', (string) syl_setting( 'phone_meta_keys', '' ) ) ) );
	foreach ( $keys as $key ) {
		$value = get_user_meta( $user_id, sanitize_key( $key ), true );
		if ( is_string( $value ) && '' !== trim( $value ) ) {
			return trim( $value );
		}
	}
	return '';
}

/**
 * Normalise an Indian mobile number to +91XXXXXXXXXX where possible.
 *
 * @param string $phone Raw.
 * @return string
 */
function syl_normalise_phone( $phone ) {
	$digits = preg_replace( '/\D+/', '', (string) $phone );
	if ( 10 === strlen( $digits ) ) {
		return '+91' . $digits;
	}
	if ( 12 === strlen( $digits ) && 0 === strpos( $digits, '91' ) ) {
		return '+' . $digits;
	}
	if ( 11 === strlen( $digits ) && 0 === strpos( $digits, '0' ) ) {
		return '+91' . substr( $digits, 1 );
	}
	return $digits ? '+' . ltrim( $digits, '+' ) : '';
}

/**
 * Whether a phone number looks valid (8–15 digits).
 *
 * @param string $phone Phone.
 * @return bool
 */
function syl_valid_phone( $phone ) {
	$digits = preg_replace( '/\D+/', '', (string) $phone );
	return strlen( $digits ) >= 8 && strlen( $digits ) <= 15;
}

/**
 * Display name for a user.
 *
 * @param int $user_id User ID.
 * @return string
 */
function syl_user_name( $user_id ) {
	$user = get_userdata( $user_id );
	if ( ! $user ) {
		return __( 'Unknown', 'settle-y-lyf' );
	}
	$name = trim( $user->first_name . ' ' . $user->last_name );
	return $name ? $name : $user->display_name;
}

/**
 * URL of one of the plugin's pages.
 *
 * @param string $key  listings|sell|dashboard|register|login|valuation.
 * @param array  $args Query args.
 * @return string
 */
function syl_page_url( $key, $args = array() ) {
	$pages = (array) get_option( 'syl_pages', array() );
	$url   = ! empty( $pages[ $key ] ) && get_post( $pages[ $key ] ) ? get_permalink( $pages[ $key ] ) : '';
	if ( ! $url ) {
		$url = 'login' === $key ? wp_login_url() : home_url( '/' );
	}
	return $args ? add_query_arg( $args, $url ) : $url;
}

/**
 * Dashboard URL for a view.
 *
 * @param string $view View key.
 * @param array  $args Extra args.
 * @return string
 */
function syl_dashboard_url( $view = '', $args = array() ) {
	if ( $view ) {
		$args = array_merge( array( 'view' => $view ), $args );
	}
	return syl_page_url( 'dashboard', $args );
}

/**
 * Login URL that comes back to a page.
 *
 * @param string $redirect Redirect URL.
 * @return string
 */
function syl_login_url( $redirect = '' ) {
	$redirect = $redirect ? $redirect : syl_current_url();
	$pages    = (array) get_option( 'syl_pages', array() );
	if ( ! empty( $pages['login'] ) && get_post( $pages['login'] ) ) {
		return add_query_arg( 'redirect_to', rawurlencode( $redirect ), get_permalink( $pages['login'] ) );
	}
	return wp_login_url( $redirect );
}

/**
 * Sign-up URL that comes back to a page.
 *
 * @param string $redirect Redirect URL.
 * @param string $role     Pre-selected role.
 * @return string
 */
function syl_register_url( $redirect = '', $role = '' ) {
	$args = array();
	if ( $redirect ) {
		$args['redirect_to'] = rawurlencode( $redirect );
	}
	if ( $role ) {
		$args['role'] = $role;
	}
	return syl_page_url( 'register', $args );
}

/**
 * Current front-end URL.
 *
 * @return string
 */
function syl_current_url() {
	$uri = isset( $_SERVER['REQUEST_URI'] ) ? esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '/';
	return home_url( $uri );
}

/**
 * A redirect target from the request, limited to this site.
 *
 * @param string $fallback Fallback URL.
 * @return string
 */
function syl_redirect_target( $fallback ) {
	// phpcs:ignore WordPress.Security.NonceVerification -- only read to choose a safe redirect.
	$raw = isset( $_REQUEST['redirect_to'] ) ? rawurldecode( wp_unslash( $_REQUEST['redirect_to'] ) ) : '';
	return $raw ? wp_validate_redirect( esc_url_raw( $raw ), $fallback ) : $fallback;
}

/**
 * Client IP address (first public address in X-Forwarded-For behind Cloudflare, else REMOTE_ADDR).
 *
 * @return string
 */
function syl_client_ip() {
	$candidates = array();
	if ( ! empty( $_SERVER['HTTP_CF_CONNECTING_IP'] ) && apply_filters( 'syl_trust_proxy_headers', true ) ) {
		$candidates[] = sanitize_text_field( wp_unslash( $_SERVER['HTTP_CF_CONNECTING_IP'] ) );
	}
	if ( ! empty( $_SERVER['REMOTE_ADDR'] ) ) {
		$candidates[] = sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) );
	}
	foreach ( $candidates as $ip ) {
		if ( filter_var( $ip, FILTER_VALIDATE_IP ) ) {
			return $ip;
		}
	}
	return '0.0.0.0';
}

/**
 * Current time in MySQL format (UTC).
 *
 * @return string
 */
function syl_now() {
	return current_time( 'mysql', true );
}

/**
 * Format a stored UTC datetime in the site's timezone.
 *
 * @param string $mysql  Datetime (UTC).
 * @param string $format Format; site date + time format by default.
 * @return string
 */
function syl_date( $mysql, $format = '' ) {
	if ( ! $mysql || '0000-00-00 00:00:00' === $mysql ) {
		return '';
	}
	$format = $format ? $format : get_option( 'date_format' ) . ' ' . get_option( 'time_format' );
	return get_date_from_gmt( $mysql, $format );
}

/**
 * Stop page caches from storing the current page (dashboards, forms, NDA pages).
 */
function syl_no_cache() {
	if ( ! defined( 'DONOTCACHEPAGE' ) ) {
		define( 'DONOTCACHEPAGE', true );
	}
	do_action( 'litespeed_control_set_nocache', 'settle-y-lyf private page' );
	if ( ! headers_sent() ) {
		nocache_headers();
	}
}

/**
 * Find a template: the active theme can override any file by copying it to
 * /settle-y-lyf/{name} inside the theme.
 *
 * @param string $name Relative file name.
 * @return string Path.
 */
function syl_locate_template( $name ) {
	$name   = ltrim( $name, '/' );
	$themed = locate_template( array( 'settle-y-lyf/' . $name ) );
	return $themed ? $themed : SYL_PATH . 'templates/' . $name;
}

/**
 * Render a template to a string.
 *
 * @param string $name Template name.
 * @param array  $vars Variables made available to the template.
 * @return string
 */
function syl_render( $name, $vars = array() ) {
	$file = syl_locate_template( $name );
	if ( ! file_exists( $file ) ) {
		return '';
	}
	ob_start();
	// phpcs:ignore WordPress.PHP.DontExtract.extract_extract -- templates receive named variables.
	extract( $vars, EXTR_SKIP );
	include $file;
	return ob_get_clean();
}

/**
 * Notice keys → messages, shown after a redirect (?syl_notice=key).
 *
 * @return array
 */
function syl_notice_messages() {
	return apply_filters(
		'syl_notice_messages',
		array(
			'offer_closed'    => array( 'info', __( 'An offer was already accepted here, so no new offers can be made. Talk to your advisor about next steps.', 'settle-y-lyf' ) ),
			'registered'      => array( 'success', __( 'Welcome! Your account is ready and an advisor has been assigned to you.', 'settle-y-lyf' ) ),
			'profile_saved'   => array( 'success', __( 'Your profile was saved.', 'settle-y-lyf' ) ),
			'submitted'       => array( 'success', __( 'Thank you. Your listing was sent for review and goes live once our team approves it.', 'settle-y-lyf' ) ),
			'updated'         => array( 'success', __( 'Your listing was updated.', 'settle-y-lyf' ) ),
			'status'          => array( 'success', __( 'Listing status updated.', 'settle-y-lyf' ) ),
			'lead_sent'       => array( 'success', __( 'Thank you. An advisor will contact you within one working day.', 'settle-y-lyf' ) ),
			'interest_sent'   => array( 'success', __( 'Thank you. We have your interest in this business, and an advisor will contact you within one working day.', 'settle-y-lyf' ) ),
			'lead_error'      => array( 'error', __( 'Please fill in your name, a valid email or mobile number, and tick the consent box.', 'settle-y-lyf' ) ),
			'slow_down'       => array( 'error', __( 'You sent a request moments ago. Please wait a minute before sending another.', 'settle-y-lyf' ) ),
			'nda_requested'   => array( 'success', __( 'Your request was sent. You will get an email as soon as it is approved, and then you can sign the NDA.', 'settle-y-lyf' ) ),
			'nda_exists'      => array( 'info', __( 'You have already requested details for this business.', 'settle-y-lyf' ) ),
			'nda_approved'    => array( 'success', __( 'The request was approved. The buyer has been asked to sign the NDA.', 'settle-y-lyf' ) ),
			'nda_rejected'    => array( 'info', __( 'The request was declined.', 'settle-y-lyf' ) ),
			'nda_revoked'     => array( 'info', __( 'Access was withdrawn.', 'settle-y-lyf' ) ),
			'nda_signed'      => array( 'success', __( 'Thank you. The NDA is signed and the full details and deal room are now open.', 'settle-y-lyf' ) ),
			'nda_sign_error'  => array( 'error', __( 'Type your full name and tick the box to accept the NDA.', 'settle-y-lyf' ) ),
			'doc_uploaded'    => array( 'success', __( 'Document uploaded.', 'settle-y-lyf' ) ),
			'doc_deleted'     => array( 'info', __( 'Document removed.', 'settle-y-lyf' ) ),
			'doc_error'       => array( 'error', __( 'The file could not be uploaded. Check its type and size.', 'settle-y-lyf' ) ),
			'message_sent'    => array( 'success', __( 'Message sent.', 'settle-y-lyf' ) ),
			'offer_sent'      => array( 'success', __( 'Your offer was sent.', 'settle-y-lyf' ) ),
			'offer_updated'   => array( 'success', __( 'The offer was updated.', 'settle-y-lyf' ) ),
			'offer_error'     => array( 'error', __( 'Enter an offer amount greater than zero.', 'settle-y-lyf' ) ),
			'search_saved'    => array( 'success', __( 'Search saved. We will email you when a new business matches it.', 'settle-y-lyf' ) ),
			'search_deleted'  => array( 'info', __( 'Saved search removed.', 'settle-y-lyf' ) ),
			'saved'           => array( 'success', __( 'Business saved to your dashboard.', 'settle-y-lyf' ) ),
			'unsaved'         => array( 'info', __( 'Business removed from your saved list.', 'settle-y-lyf' ) ),
			'consent_saved'   => array( 'success', __( 'Your communication preferences were saved.', 'settle-y-lyf' ) ),
			'erase_requested' => array( 'success', __( 'Your deletion request was received. Please confirm it from the email we just sent you.', 'settle-y-lyf' ) ),
			'export_requested' => array( 'success', __( 'Please confirm your request from the email we just sent you. We will then email you a copy of your data.', 'settle-y-lyf' ) ),
			'fee_paid'            => array( 'info', __( 'The listing fee for this listing is already paid.', 'settle-y-lyf' ) ),
			'feature_unavailable' => array( 'info', __( 'This listing is already featured, or it is not live yet.', 'settle-y-lyf' ) ),
			'checkout_error'      => array( 'error', __( 'We could not start the payment. Please try again or contact your advisor.', 'settle-y-lyf' ) ),
			'payments_closed'     => array( 'info', __( 'Online payment is not open yet. Your advisor will contact you to complete it.', 'settle-y-lyf' ) ),
			'denied'          => array( 'error', __( 'You do not have access to that.', 'settle-y-lyf' ) ),
			'role_added'      => array( 'success', __( 'Profile added to your account.', 'settle-y-lyf' ) ),
		)
	);
}

/**
 * Print the notice for ?syl_notice=key.
 *
 * @return string HTML.
 */
function syl_notice_html() {
	static $shown = false;
	if ( $shown ) {
		return '';
	}
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display only, mapped to fixed strings.
	$key      = isset( $_GET['syl_notice'] ) ? sanitize_key( wp_unslash( $_GET['syl_notice'] ) ) : '';
	$messages = syl_notice_messages();
	if ( ! isset( $messages[ $key ] ) ) {
		return '';
	}
	$shown = true;
	return sprintf(
		'<div class="syl-notice syl-notice--%1$s" role="status">%2$s</div>',
		esc_attr( $messages[ $key ][0] ),
		esc_html( $messages[ $key ][1] )
	);
}

/**
 * Redirect back with a notice and stop.
 *
 * @param string $url    Target URL.
 * @param string $notice Notice key.
 */
function syl_redirect( $url, $notice = '' ) {
	$url = remove_query_arg( array( 'syl_notice' ), $url );
	if ( $notice ) {
		$url = add_query_arg( 'syl_notice', $notice, $url );
	}
	wp_safe_redirect( $url );
	exit;
}

/**
 * Where to send the user after a form post: the referring page on this site.
 *
 * @return string
 */
function syl_back_url() {
	$ref = wp_get_referer();
	return $ref ? $ref : home_url( '/' );
}

/**
 * Stop a form handler unless the nonce is valid.
 *
 * @param string $action Nonce action.
 */
function syl_verify_nonce( $action ) {
	$nonce = isset( $_POST['_syl_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['_syl_nonce'] ) ) : '';
	if ( ! wp_verify_nonce( $nonce, $action ) ) {
		wp_die( esc_html__( 'This form has expired. Please go back, reload the page and try again.', 'settle-y-lyf' ), 403 );
	}
}

/**
 * Rate-limit a form by IP and key. Returns true when the action should be blocked.
 * Allows $max attempts per window, so people sharing one IP (mobile networks, offices) are not
 * blocked by each other.
 *
 * @param string $key     Bucket key.
 * @param int    $seconds Window.
 * @param int    $max     Attempts allowed in the window.
 * @return bool
 */
function syl_throttled( $key, $seconds = 60, $max = 1 ) {
	$bucket = 'syl_rl_' . md5( $key . '|' . syl_client_ip() );
	$saved  = get_transient( $bucket );
	$now    = time();
	// The window starts at the first attempt and is not extended by later ones.
	if ( ! is_array( $saved ) || $now >= $saved['until'] ) {
		$saved = array(
			'hits'  => 0,
			'until' => $now + $seconds,
		);
	}
	if ( $saved['hits'] >= $max ) {
		return true;
	}
	++$saved['hits'];
	set_transient( $bucket, $saved, max( 1, $saved['until'] - $now ) );
	return false;
}

/**
 * Sign-up limit per network address. Mobile networks put many people behind one address, so the
 * limit is generous: the hidden-field check stops simple bots and this only stops floods.
 *
 * @return bool True when sign-ups from this address should wait.
 */
function syl_signup_throttled() {
	return syl_throttled( 'register', 10 * MINUTE_IN_SECONDS, max( 1, (int) apply_filters( 'syl_signup_limit', 60 ) ) );
}

/**
 * Message when the sign-up limit is reached. The form keeps what was typed.
 *
 * @return string
 */
function syl_signup_wait_message() {
	return __( 'Too many accounts are being created from your network right now. What you typed is kept below. Enter your password again and try in a few minutes.', 'settle-y-lyf' );
}

/**
 * Hidden fields shared by public forms: nonce, honeypot, page and UTM data.
 *
 * @param string $action Nonce action.
 * @return string HTML.
 */
function syl_form_hidden( $action ) {
	$html  = wp_nonce_field( $action, '_syl_nonce', true, false );
	$html .= '<input type="hidden" name="action" value="' . esc_attr( $action ) . '">';
	$html .= '<input type="hidden" name="syl_page" value="' . esc_url( syl_current_url() ) . '" data-syl-page>';
	$html .= '<div class="syl-hp" aria-hidden="true"><label>' . esc_html__( 'Leave this empty', 'settle-y-lyf' ) . '<input type="text" name="syl_website" tabindex="-1" autocomplete="off"></label></div>';
	return $html;
}

/**
 * True when the honeypot field was filled (a bot).
 *
 * @return bool
 */
function syl_is_bot() {
	// phpcs:ignore WordPress.Security.NonceVerification.Missing -- checked by callers.
	return ! empty( $_POST['syl_website'] );
}

/**
 * Industries as slug => name.
 *
 * @return array
 */
function syl_industry_options() {
	$terms = get_terms(
		array(
			'taxonomy'   => 'industry',
			'hide_empty' => false,
		)
	);
	$out = array();
	if ( ! is_wp_error( $terms ) ) {
		foreach ( $terms as $term ) {
			$out[ $term->slug ] = $term->name;
		}
	}
	return $out;
}

/**
 * Locations as slug => name.
 *
 * @param bool $hide_empty Only cities with listings.
 * @return array
 */
function syl_location_options( $hide_empty = false ) {
	$terms = get_terms(
		array(
			'taxonomy'   => 'business_location',
			'hide_empty' => $hide_empty,
		)
	);
	$out = array();
	if ( ! is_wp_error( $terms ) ) {
		foreach ( $terms as $term ) {
			$out[ $term->slug ] = $term->name;
		}
	}
	return $out;
}

/**
 * Render <option> tags.
 *
 * @param array  $options  value => label.
 * @param string $selected Selected value(s).
 * @param string $empty    Placeholder label (no placeholder when null).
 * @return string
 */
function syl_options( $options, $selected = '', $empty = null ) {
	$html     = null === $empty ? '' : '<option value="">' . esc_html( $empty ) . '</option>';
	$selected = (array) $selected;
	foreach ( $options as $value => $label ) {
		$html .= sprintf(
			'<option value="%1$s"%2$s>%3$s</option>',
			esc_attr( $value ),
			in_array( (string) $value, array_map( 'strval', $selected ), true ) ? ' selected' : '',
			esc_html( $label )
		);
	}
	return $html;
}

/**
 * Primary term of a listing.
 *
 * @param string $taxonomy Taxonomy.
 * @param int    $post_id  Listing ID.
 * @return WP_Term|null
 */
function syl_primary_term( $taxonomy, $post_id ) {
	$terms = get_the_terms( $post_id, $taxonomy );
	return ( $terms && ! is_wp_error( $terms ) ) ? $terms[0] : null;
}

/**
 * Short public reference for a listing, e.g. SYL-1042.
 *
 * @param int $post_id Listing ID.
 * @return string
 */
function syl_listing_ref( $post_id ) {
	return 'SYL-' . ( 1000 + (int) $post_id );
}

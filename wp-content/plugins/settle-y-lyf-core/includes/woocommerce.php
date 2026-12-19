<?php
/**
 * WooCommerce bridge. Payments (Razorpay, Cashfree, PayU, PhonePe…), GST and invoices are handled by
 * WooCommerce and its plugins. This file only links three products to the marketplace:
 *  - listing fee: a new listing waits for payment before review;
 *  - featured upgrade: the listing is shown first for N days;
 *  - full valuation report: creates a valuation request for the team.
 * Buyers and sellers pay each other directly for the business itself; that money never passes through the site.
 *
 * @package SettleYLyf
 */

defined( 'ABSPATH' ) || exit;

/**
 * Whether WooCommerce is active.
 *
 * @return bool
 */
function syl_wc_active() {
	return class_exists( 'WooCommerce' ) && function_exists( 'wc_get_product' );
}

/**
 * Product configured for a purpose, if it exists and can be bought.
 *
 * @param string $setting product_listing|product_featured|product_valuation.
 * @return WC_Product|null
 */
function syl_wc_product( $setting ) {
	if ( ! syl_wc_active() ) {
		return null;
	}
	$id      = (int) syl_setting( $setting );
	$product = $id ? wc_get_product( $id ) : null;
	return ( $product && $product->is_purchasable() ) ? $product : null;
}

/**
 * Whether WooCommerce is in "Coming soon" mode for this visitor: it then shows its coming-soon page
 * instead of the cart and checkout (new stores start this way until set to Live).
 *
 * @return bool
 */
function syl_wc_store_closed() {
	if ( ! syl_wc_active() || 'yes' !== get_option( 'woocommerce_coming_soon' ) ) {
		return false;
	}
	return ! current_user_can( 'manage_woocommerce' );
}

/**
 * Whether new listings must pay the listing fee.
 *
 * @return bool
 */
function syl_listing_fee_required() {
	return (bool) syl_wc_product( 'product_listing' );
}

/**
 * Link that puts a product in the cart (with the listing it is for) and opens the checkout.
 * It goes through syl_wc_handle_buy() rather than WooCommerce's ?add-to-cart=, so problems are
 * shown on our pages and never left behind as WooCommerce notices (the block checkout refuses
 * to place an order while an old error notice is in the session).
 *
 * @param string $setting    Product setting key.
 * @param int    $listing_id Listing ID (listing fee and featured upgrade).
 * @return string Empty when not available.
 */
function syl_checkout_url( $setting, $listing_id = 0 ) {
	if ( ! syl_wc_product( $setting ) ) {
		return '';
	}
	$args = array( 'syl_buy' => str_replace( 'product_', '', $setting ) );
	if ( $listing_id ) {
		$args['syl_listing'] = (int) $listing_id;
	}
	return add_query_arg( $args, home_url( '/' ) );
}

/**
 * Why a listing product cannot be bought for a listing right now ('' when it can).
 *
 * @param string $purpose    listing|featured.
 * @param int    $listing_id Listing ID.
 * @param int    $user_id    Buyer.
 * @return string Notice key.
 */
function syl_wc_listing_problem( $purpose, $listing_id, $user_id ) {
	if ( ! $listing_id || 'business_listing' !== get_post_type( $listing_id ) || ! $user_id || syl_listing_seller( $listing_id ) !== (int) $user_id ) {
		return 'denied';
	}
	if ( 'listing' === $purpose && ! get_post_meta( $listing_id, '_syl_payment_due', true ) ) {
		return 'fee_paid';
	}
	if ( 'featured' === $purpose && ( 'publish' !== get_post_status( $listing_id ) || get_post_meta( $listing_id, '_syl_featured', true ) ) ) {
		return 'feature_unavailable';
	}
	return '';
}

/**
 * Handle ?syl_buy=listing|featured|valuation[&syl_listing=ID]: check, fill the cart, open the checkout.
 */
function syl_wc_handle_buy() {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- only adds the user's own item to their cart.
	if ( empty( $_GET['syl_buy'] ) || ! syl_wc_active() || is_admin() ) {
		return;
	}
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$purpose    = sanitize_key( wp_unslash( $_GET['syl_buy'] ) );
	$listing_id = isset( $_GET['syl_listing'] ) ? absint( $_GET['syl_listing'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$product    = in_array( $purpose, array( 'listing', 'featured', 'valuation' ), true ) ? syl_wc_product( 'product_' . $purpose ) : null;
	if ( ! $product ) {
		syl_redirect( home_url( '/' ) );
	}
	syl_no_cache();
	if ( 'valuation' !== $purpose ) {
		if ( ! is_user_logged_in() ) {
			syl_redirect( syl_login_url( syl_current_url() ) );
		}
		$problem = syl_wc_listing_problem( $purpose, $listing_id, get_current_user_id() );
		if ( $problem ) {
			syl_redirect( syl_dashboard_url( 'listings' ), $problem );
		}
	}
	if ( syl_wc_store_closed() ) {
		syl_redirect( 'valuation' === $purpose ? syl_page_url( 'valuation' ) : syl_dashboard_url( 'listings' ), 'payments_closed' );
	}
	if ( null === WC()->cart && function_exists( 'wc_load_cart' ) ) {
		wc_load_cart();
	}
	// Drop error notices from earlier attempts and any other copy of this product.
	wc_clear_notices();
	foreach ( WC()->cart->get_cart() as $key => $item ) {
		if ( (int) $item['product_id'] === $product->get_id() ) {
			WC()->cart->remove_cart_item( $key );
		}
	}
	$GLOBALS['syl_wc_adding'] = $listing_id;
	$added = WC()->cart->add_to_cart( $product->get_id(), 1, 0, array(), $listing_id ? array( 'syl_listing_id' => $listing_id ) : array() );
	unset( $GLOBALS['syl_wc_adding'] );
	wc_clear_notices();
	if ( ! $added ) {
		syl_redirect( 'valuation' === $purpose ? syl_page_url( 'valuation' ) : syl_dashboard_url( 'listings' ), 'checkout_error' );
	}
	wp_safe_redirect( wc_get_checkout_url() );
	exit;
}
add_action( 'template_redirect', 'syl_wc_handle_buy', 5 );

/**
 * WooCommerce sends users who cannot edit posts away from wp-admin. Staff (advisors) need wp-admin
 * for listings, leads and NDAs, so let them in. Members are still kept out (see accounts.php).
 *
 * @param bool $prevent Whether to block.
 * @return bool
 */
function syl_wc_staff_admin_access( $prevent ) {
	return syl_is_staff() ? false : $prevent;
}
add_filter( 'woocommerce_prevent_admin_access', 'syl_wc_staff_admin_access' );

/**
 * Keep the admin bar for staff when WooCommerce would hide it.
 *
 * @param bool $disable Whether to hide it.
 * @return bool
 */
function syl_wc_staff_admin_bar( $disable ) {
	return syl_is_staff() ? false : $disable;
}
add_filter( 'woocommerce_disable_admin_bar', 'syl_wc_staff_admin_bar' );

/**
 * Purpose of a product.
 *
 * @param int $product_id Product ID.
 * @return string listing|featured|valuation|''
 */
function syl_wc_purpose( $product_id ) {
	$map = array(
		'listing'   => (int) syl_setting( 'product_listing' ),
		'featured'  => (int) syl_setting( 'product_featured' ),
		'valuation' => (int) syl_setting( 'product_valuation' ),
	);
	foreach ( $map as $purpose => $id ) {
		if ( $id && $id === (int) $product_id ) {
			return $purpose;
		}
	}
	return '';
}

/**
 * Listing and featured products need a listing the customer owns.
 *
 * @param bool $passed     Valid.
 * @param int  $product_id Product.
 * @return bool
 */
function syl_wc_validate_add( $passed, $product_id ) {
	$purpose = syl_wc_purpose( $product_id );
	if ( ! in_array( $purpose, array( 'listing', 'featured' ), true ) ) {
		return $passed;
	}
	if ( isset( $GLOBALS['syl_wc_adding'] ) ) {
		$listing_id = (int) $GLOBALS['syl_wc_adding'];
	} else {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- the listing is checked for ownership.
		$listing_id = isset( $_REQUEST['syl_listing'] ) ? absint( $_REQUEST['syl_listing'] ) : 0;
	}
	if ( syl_wc_listing_problem( $purpose, $listing_id, get_current_user_id() ) ) {
		// A plain notice, not an error: an error left in the session would block the next checkout.
		wc_add_notice( __( 'Open this from your dashboard so we know which listing it is for.', 'settle-y-lyf' ), 'notice' );
		return false;
	}
	return $passed;
}
add_filter( 'woocommerce_add_to_cart_validation', 'syl_wc_validate_add', 10, 2 );

/**
 * Remember the listing on the cart item.
 *
 * @param array $data       Cart item data.
 * @param int   $product_id Product.
 * @return array
 */
function syl_wc_cart_item_data( $data, $product_id ) {
	if ( in_array( syl_wc_purpose( $product_id ), array( 'listing', 'featured' ), true ) ) {
		if ( empty( $data['syl_listing_id'] ) ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- validated in syl_wc_validate_add().
			$data['syl_listing_id'] = isset( $_REQUEST['syl_listing'] ) ? absint( $_REQUEST['syl_listing'] ) : 0;
		}
	}
	return $data;
}
add_filter( 'woocommerce_add_cart_item_data', 'syl_wc_cart_item_data', 10, 2 );

/**
 * Show the listing in the cart and checkout.
 *
 * @param array $item_data Data.
 * @param array $item      Cart item.
 * @return array
 */
function syl_wc_item_data( $item_data, $item ) {
	if ( ! empty( $item['syl_listing_id'] ) ) {
		$item_data[] = array(
			'key'   => __( 'Listing', 'settle-y-lyf' ),
			'value' => syl_listing_ref( $item['syl_listing_id'] ) . ' – ' . get_the_title( $item['syl_listing_id'] ),
		);
	}
	return $item_data;
}
add_filter( 'woocommerce_get_item_data', 'syl_wc_item_data', 10, 2 );

/**
 * Save the listing on the order line.
 *
 * @param WC_Order_Item_Product $item   Line.
 * @param string                $key    Cart key.
 * @param array                 $values Cart item.
 */
function syl_wc_order_line( $item, $key, $values ) {
	if ( ! empty( $values['syl_listing_id'] ) ) {
		$item->add_meta_data( '_syl_listing_id', (int) $values['syl_listing_id'], true );
		$item->add_meta_data( __( 'Listing', 'settle-y-lyf' ), syl_listing_ref( $values['syl_listing_id'] ), true );
	}
}
add_action( 'woocommerce_checkout_create_order_line_item', 'syl_wc_order_line', 10, 3 );

/**
 * Our products are bought one at a time.
 *
 * @param bool       $sold_individually Value.
 * @param WC_Product $product           Product.
 * @return bool
 */
function syl_wc_sold_individually( $sold_individually, $product ) {
	return syl_wc_purpose( $product->get_id() ) ? true : $sold_individually;
}
add_filter( 'woocommerce_is_sold_individually', 'syl_wc_sold_individually', 10, 2 );

/**
 * Act on a paid order (runs once per order).
 *
 * @param int $order_id Order ID.
 */
function syl_wc_order_paid( $order_id ) {
	$order = wc_get_order( $order_id );
	if ( ! $order || $order->get_meta( '_syl_processed' ) ) {
		return;
	}
	$handled = false;
	foreach ( $order->get_items() as $item ) {
		$purpose    = syl_wc_purpose( $item->get_product_id() );
		$listing_id = (int) $item->get_meta( '_syl_listing_id' );
		if ( ! $purpose ) {
			continue;
		}
		$handled = true;
		if ( 'listing' === $purpose && $listing_id ) {
			delete_post_meta( $listing_id, '_syl_payment_due' );
			update_post_meta( $listing_id, '_syl_listing_order', $order_id );
			syl_notify_listing_submitted( $listing_id, true );
		} elseif ( 'featured' === $purpose && $listing_id ) {
			syl_make_featured( $listing_id, (int) syl_setting( 'featured_days', 30 ) );
		} elseif ( 'valuation' === $purpose ) {
			$user_id = (int) $order->get_customer_id();
			$lead    = syl_create_lead(
				array(
					'type'    => 'valuation_report',
					'status'  => 'qualified',
					'name'    => trim( $order->get_billing_first_name() . ' ' . $order->get_billing_last_name() ),
					'email'   => $order->get_billing_email(),
					'phone'   => $order->get_billing_phone(),
					'city'    => $order->get_billing_city(),
					'user_id' => $user_id,
					'source'  => 'woocommerce',
					/* translators: %d: order number */
					'message' => sprintf( __( 'Paid for a full valuation report (order #%d).', 'settle-y-lyf' ), $order->get_order_number() ),
					'data'    => array( 'order_id' => $order_id ),
				)
			);
			syl_event(
				'valuation_requested',
				array(
					'lead_id'  => $lead,
					'order_id' => $order_id,
					'name'     => trim( $order->get_billing_first_name() . ' ' . $order->get_billing_last_name() ),
					'email'    => $order->get_billing_email(),
					'phone'    => $order->get_billing_phone(),
				)
			);
		}
	}
	if ( $handled ) {
		$order->update_meta_data( '_syl_processed', gmdate( 'c' ) );
		$order->save();
		syl_event(
			'payment_received',
			array(
				'order_id'     => $order_id,
				'order_number' => $order->get_order_number(),
				'total'        => $order->get_total(),
				'email'        => $order->get_billing_email(),
				'phone'        => $order->get_billing_phone(),
			)
		);
	}
}
add_action( 'woocommerce_payment_complete', 'syl_wc_order_paid' );
add_action( 'woocommerce_order_status_processing', 'syl_wc_order_paid' );
add_action( 'woocommerce_order_status_completed', 'syl_wc_order_paid' );

/**
 * Orders that contain only our (virtual) products complete automatically once paid.
 *
 * @param string   $status   Status.
 * @param int      $order_id Order.
 * @param WC_Order $order    Order.
 * @return string
 */
function syl_wc_autocomplete( $status, $order_id, $order = null ) {
	$order = $order ? $order : wc_get_order( $order_id );
	if ( ! $order || 'processing' !== $status ) {
		return $status;
	}
	foreach ( $order->get_items() as $item ) {
		if ( ! syl_wc_purpose( $item->get_product_id() ) ) {
			return $status;
		}
	}
	return 'completed';
}
add_filter( 'woocommerce_payment_complete_order_status', 'syl_wc_autocomplete', 10, 3 );

/**
 * Declare compatibility with WooCommerce order storage (HPOS) and the block checkout.
 */
function syl_wc_declare_compat() {
	if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
		\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', SYL_FILE, true );
		\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', SYL_FILE, true );
	}
}
add_action( 'before_woocommerce_init', 'syl_wc_declare_compat' );

/**
 * Members with a WooCommerce "customer" role keep it; their dashboard links to WooCommerce orders.
 *
 * @return string
 */
function syl_orders_url() {
	if ( ! syl_wc_active() ) {
		return '';
	}
	$page = wc_get_page_permalink( 'myaccount' );
	return $page ? wc_get_endpoint_url( 'orders', '', $page ) : '';
}

/**
 * The three products the marketplace sells, with starting prices (change them in WooCommerce).
 *
 * @return array setting => [ name, price, short description ]
 */
function syl_wc_product_definitions() {
	return array(
		'product_listing'   => array( __( 'Business listing fee', 'settle-y-lyf' ), 4999, __( 'Publish one business on the marketplace after review by our team. Your name stays hidden until a buyer signs an NDA.', 'settle-y-lyf' ) ),
		'product_featured'  => array( __( 'Featured listing upgrade', 'settle-y-lyf' ), 2999, __( 'Show one live listing first in search results and on the home page.', 'settle-y-lyf' ) ),
		'product_valuation' => array( __( 'Full business valuation report', 'settle-y-lyf' ), 9999, __( 'A detailed valuation report prepared by an IBBI-registered valuer.', 'settle-y-lyf' ) ),
	);
}

/**
 * Settings that have no working product yet.
 *
 * @return string[]
 */
function syl_wc_missing_products() {
	if ( ! syl_wc_active() ) {
		return array();
	}
	return array_values( array_filter( array_keys( syl_wc_product_definitions() ), static function ( $setting ) {
		return ! syl_wc_product( $setting );
	} ) );
}

/**
 * Create each product that is not set up yet (virtual, sold one at a time, hidden from the shop,
 * taxable for GST) and choose it in Settings → Payments.
 *
 * @return array setting => new product ID.
 */
function syl_wc_create_products() {
	$defs    = syl_wc_product_definitions();
	$created = array();
	foreach ( syl_wc_missing_products() as $setting ) {
		$product = new WC_Product_Simple();
		$product->set_name( $defs[ $setting ][0] );
		$product->set_regular_price( (string) $defs[ $setting ][1] );
		$product->set_short_description( $defs[ $setting ][2] );
		$product->set_virtual( true );
		$product->set_sold_individually( true );
		$product->set_catalog_visibility( 'hidden' );
		$product->set_tax_status( 'taxable' );
		$product->set_status( 'publish' );
		$id = $product->save();
		if ( $id ) {
			$created[ $setting ] = $id;
		}
	}
	if ( $created ) {
		syl_save_settings( $created );
	}
	return $created;
}

/**
 * Settings → Payments → "Create the missing products".
 */
function syl_wc_handle_create_products() {
	if ( ! current_user_can( 'syl_manage_settings' ) ) {
		wp_die( esc_html__( 'You do not have access to that.', 'settle-y-lyf' ), 403 );
	}
	check_admin_referer( 'syl_wc_create_products' );
	$created = syl_wc_active() ? syl_wc_create_products() : array();
	wp_safe_redirect( add_query_arg( array( 'page' => 'syl-settings', 'tab' => 'payments', 'syl_created' => count( $created ) ), admin_url( 'admin.php' ) ) );
	exit;
}
add_action( 'admin_post_syl_wc_create_products', 'syl_wc_handle_create_products' );

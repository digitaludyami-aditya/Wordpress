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
 * Whether new listings must pay the listing fee.
 *
 * @return bool
 */
function syl_listing_fee_required() {
	return (bool) syl_wc_product( 'product_listing' );
}

/**
 * Checkout link that adds a product to the cart (with the listing it is for).
 *
 * @param string $setting    Product setting key.
 * @param int    $listing_id Listing ID (listing fee and featured upgrade).
 * @return string Empty when not available.
 */
function syl_checkout_url( $setting, $listing_id = 0 ) {
	$product = syl_wc_product( $setting );
	if ( ! $product ) {
		return '';
	}
	$args = array( 'add-to-cart' => $product->get_id() );
	if ( $listing_id ) {
		$args['syl_listing'] = (int) $listing_id;
	}
	return add_query_arg( $args, wc_get_checkout_url() );
}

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
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- the listing is checked for ownership.
	$listing_id = isset( $_REQUEST['syl_listing'] ) ? absint( $_REQUEST['syl_listing'] ) : 0;
	if ( ! $listing_id || ! is_user_logged_in() || syl_listing_seller( $listing_id ) !== get_current_user_id() ) {
		wc_add_notice( __( 'Open this from your dashboard so we know which listing it is for.', 'settle-y-lyf' ), 'error' );
		return false;
	}
	if ( 'listing' === $purpose && ! get_post_meta( $listing_id, '_syl_payment_due', true ) ) {
		wc_add_notice( __( 'The listing fee for this listing is already paid.', 'settle-y-lyf' ), 'notice' );
		return false;
	}
	foreach ( WC()->cart->get_cart() as $item ) {
		if ( (int) $item['product_id'] === (int) $product_id && isset( $item['syl_listing_id'] ) && (int) $item['syl_listing_id'] === $listing_id ) {
			return false; // Already in the cart.
		}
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
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- validated in syl_wc_validate_add().
		$data['syl_listing_id'] = isset( $_REQUEST['syl_listing'] ) ? absint( $_REQUEST['syl_listing'] ) : 0;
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

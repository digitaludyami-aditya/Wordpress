<?php
/**
 * Admin screens: listing meta box, list-table columns, inquiry details.
 *
 * @package BizMarket
 */

defined( 'ABSPATH' ) || exit;

add_action( 'add_meta_boxes', 'bm_add_meta_boxes' );

/**
 * Register meta boxes.
 */
function bm_add_meta_boxes() {
	add_meta_box( 'bm_listing_details', __( 'Business Details & Financials', 'bizmarket' ), 'bm_render_listing_meta_box', 'business_listing', 'normal', 'high' );
	add_meta_box( 'bm_listing_details', __( 'Buyer Profile & Budget', 'bizmarket' ), 'bm_render_listing_meta_box', 'buyer_request', 'normal', 'high' );
	add_meta_box( 'bm_inquiry_details', __( 'Inquiry Details', 'bizmarket' ), 'bm_render_inquiry_meta_box', 'bm_inquiry', 'normal', 'high' );
}

/**
 * Listing meta box.
 *
 * @param WP_Post $post Listing.
 */
function bm_render_listing_meta_box( $post ) {
	wp_nonce_field( 'bm_save_meta', 'bm_meta_nonce' );
	$groups = array(
		'status'     => __( 'Status', 'bizmarket' ),
		'deal'       => __( 'Deal structure', 'bizmarket' ),
		'financials' => __( 'Financials', 'bizmarket' ),
		'details'    => __( 'Business details', 'bizmarket' ),
		'profile'    => __( 'Buyer profile', 'bizmarket' ),
		'budget'     => __( 'Budget', 'bizmarket' ),
		'admin'      => __( 'Promotion & verification', 'bizmarket' ),
	);
	echo '<div class="bm-admin">';
	foreach ( $groups as $group => $title ) {
		$fields = wp_list_filter( bm_fields( $post->post_type ), array( 'group' => $group ) );
		if ( ! $fields ) {
			continue;
		}
		if ( 'admin' === $group && ! current_user_can( 'manage_options' ) ) {
			continue;
		}
		printf( '<h4>%s</h4><div class="bm-admin__grid">', esc_html( $title ) );
		foreach ( $fields as $key => $field ) {
			bm_render_field( $key, $field, bm_get( $key, $post->ID ) );
		}
		echo '</div>';
	}
	echo '</div>';
	?>
	<style>
		.bm-admin h4{margin:18px 0 8px;font-size:13px;text-transform:uppercase;letter-spacing:.04em;color:#50575e}
		.bm-admin__grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(230px,1fr));gap:12px 18px}
		.bm-admin .bm-field label{display:block;font-weight:600;margin-bottom:4px}
		.bm-admin input[type=text],.bm-admin input[type=number],.bm-admin textarea,.bm-admin select{width:100%}
		.bm-admin .bm-money{display:flex;align-items:center;gap:6px}
		.bm-admin .bm-help{margin:4px 0 0;color:#646970;font-size:12px}
		.bm-admin .bm-check{display:flex;gap:6px;align-items:center;padding-top:6px}
	</style>
	<?php
}

add_action( 'save_post_business_listing', 'bm_save_listing_meta_box', 10, 1 );
add_action( 'save_post_buyer_request', 'bm_save_listing_meta_box', 10, 1 );

/**
 * Persist meta box values.
 *
 * @param int $post_id Listing ID.
 */
function bm_save_listing_meta_box( $post_id ) {
	if ( ! isset( $_POST['bm_meta_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['bm_meta_nonce'] ) ), 'bm_save_meta' ) ) {
		return;
	}
	if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) ) {
		return;
	}
	if ( ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}
	// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitized per field in bm_save_fields().
	$data = isset( $_POST['bm'] ) ? wp_unslash( $_POST['bm'] ) : array();
	bm_save_fields( $post_id, $data, current_user_can( 'manage_options' ) );
}

/**
 * Inquiry meta box (read-only).
 *
 * @param WP_Post $post Inquiry.
 */
function bm_render_inquiry_meta_box( $post ) {
	$listing_id = (int) get_post_meta( $post->ID, '_bm_listing_id', true );
	$rows       = array(
		__( 'About', 'bizmarket' )             => $listing_id ? '<a href="' . esc_url( get_edit_post_link( $listing_id ) ) . '">' . esc_html( get_the_title( $listing_id ) ) . '</a>' : esc_html__( 'General advisory request', 'bizmarket' ),
		__( 'Interested in', 'bizmarket' )     => esc_html( get_post_meta( $post->ID, '_bm_interest', true ) ),
		__( 'Name', 'bizmarket' )              => esc_html( get_post_meta( $post->ID, '_bm_name', true ) ),
		__( 'Email', 'bizmarket' )             => '<a href="mailto:' . esc_attr( get_post_meta( $post->ID, '_bm_email', true ) ) . '">' . esc_html( get_post_meta( $post->ID, '_bm_email', true ) ) . '</a>',
		__( 'Phone', 'bizmarket' )             => esc_html( get_post_meta( $post->ID, '_bm_phone', true ) ),
		__( 'Capital available', 'bizmarket' ) => esc_html( get_post_meta( $post->ID, '_bm_capital', true ) ),
		__( 'Received', 'bizmarket' )          => esc_html( get_the_date( '', $post ) . ' ' . get_the_time( '', $post ) ),
	);
	echo '<table class="widefat striped"><tbody>';
	foreach ( $rows as $label => $value ) {
		// Values are escaped above.
		echo '<tr><th style="width:180px">' . esc_html( $label ) . '</th><td>' . $value . '</td></tr>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}
	echo '</tbody></table>';
}

/* ---------------------------------------------------------------------
 * List table columns
 * ------------------------------------------------------------------ */

add_filter( 'manage_business_listing_posts_columns', 'bm_listing_columns' );

/**
 * Add listing columns.
 *
 * @param array $columns Columns.
 * @return array
 */
function bm_listing_columns( $columns ) {
	$new = array();
	foreach ( $columns as $key => $label ) {
		$new[ $key ] = $label;
		if ( 'title' === $key ) {
			$new['bm_price']     = __( 'Asking price', 'bizmarket' );
			$new['bm_cashflow']  = __( 'Cash flow', 'bizmarket' );
			$new['bm_deal']      = __( 'Deal', 'bizmarket' );
			$new['bm_status']    = __( 'Sale status', 'bizmarket' );
			$new['bm_inquiries'] = __( 'Inquiries', 'bizmarket' );
		}
	}
	return $new;
}

add_action( 'manage_business_listing_posts_custom_column', 'bm_listing_column_content', 10, 2 );

/**
 * Render listing column values.
 *
 * @param string $column  Column key.
 * @param int    $post_id Listing ID.
 */
function bm_listing_column_content( $column, $post_id ) {
	switch ( $column ) {
		case 'bm_price':
			echo esc_html( bm_money( bm_get( 'asking_price', $post_id ) ) );
			break;
		case 'bm_cashflow':
			echo esc_html( bm_money( bm_get( 'cash_flow', $post_id ) ) );
			break;
		case 'bm_deal':
			$deals = bm_deal_types();
			$deal  = bm_get( 'deal_type', $post_id );
			echo esc_html( isset( $deals[ $deal ] ) ? $deals[ $deal ] : '' );
			break;
		case 'bm_status':
			echo esc_html( bm_status_label( bm_get( 'listing_status', $post_id ) ) );
			if ( bm_get( 'verified', $post_id ) ) {
				echo ' <span class="dashicons dashicons-yes-alt" style="color:#0f6b5c" title="' . esc_attr__( 'Verified', 'bizmarket' ) . '"></span>';
			}
			if ( bm_get( 'featured', $post_id ) ) {
				echo ' <span class="dashicons dashicons-star-filled" style="color:#dba617" title="' . esc_attr__( 'Featured', 'bizmarket' ) . '"></span>';
			}
			break;
		case 'bm_inquiries':
			echo (int) bm_inquiry_count( $post_id );
			break;
	}
}

add_filter( 'manage_bm_inquiry_posts_columns', 'bm_inquiry_columns' );

/**
 * Inquiry columns.
 *
 * @param array $columns Columns.
 * @return array
 */
function bm_inquiry_columns( $columns ) {
	return array(
		'cb'         => $columns['cb'],
		'title'      => __( 'Inquiry', 'bizmarket' ),
		'bm_email'   => __( 'Email', 'bizmarket' ),
		'bm_listing' => __( 'Listing', 'bizmarket' ),
		'date'       => $columns['date'],
	);
}

add_action( 'manage_bm_inquiry_posts_custom_column', 'bm_inquiry_column_content', 10, 2 );

/**
 * Render inquiry column values.
 *
 * @param string $column  Column key.
 * @param int    $post_id Inquiry ID.
 */
function bm_inquiry_column_content( $column, $post_id ) {
	if ( 'bm_email' === $column ) {
		echo esc_html( get_post_meta( $post_id, '_bm_email', true ) );
	} elseif ( 'bm_listing' === $column ) {
		$listing_id = (int) get_post_meta( $post_id, '_bm_listing_id', true );
		echo $listing_id ? esc_html( get_the_title( $listing_id ) ) : '&mdash;';
	}
}

add_action( 'admin_notices', 'bm_pending_notice' );

/**
 * Remind admins about listings awaiting review.
 */
function bm_pending_notice() {
	if ( ! current_user_can( 'edit_others_posts' ) ) {
		return;
	}
	$types = array(
		/* translators: %d: number of listings */
		'business_listing' => _n_noop( '%d business listing is waiting for review.', '%d business listings are waiting for review.', 'bizmarket' ),
		/* translators: %d: number of requests */
		'buyer_request'    => _n_noop( '%d buyer request is waiting for review.', '%d buyer requests are waiting for review.', 'bizmarket' ),
	);
	foreach ( $types as $type => $noop ) {
		$count = (int) wp_count_posts( $type )->pending;
		if ( ! $count ) {
			continue;
		}
		printf(
			'<div class="notice notice-info"><p>%1$s <a href="%2$s">%3$s</a></p></div>',
			esc_html( sprintf( translate_nooped_plural( $noop, $count, 'bizmarket' ), $count ) ),
			esc_url( admin_url( 'edit.php?post_status=pending&post_type=' . $type ) ),
			esc_html__( 'Review now', 'bizmarket' )
		);
	}
}

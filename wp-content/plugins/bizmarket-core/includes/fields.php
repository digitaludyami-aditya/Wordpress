<?php
/**
 * Listing field definitions, sanitizing, saving and rendering.
 *
 * @package BizMarket
 */

defined( 'ABSPATH' ) || exit;

/**
 * Field definitions for a post type. Stored as post meta with the "_bm_" prefix.
 *
 * Types: money, int, text, textarea, bool, select.
 *
 * @param string $post_type business_listing (default) or buyer_request.
 * @return array
 */
function bm_fields( $post_type = 'business_listing' ) {
	if ( 'buyer_request' === $post_type ) {
		return bm_buyer_fields();
	}
	return array(
		'deal_type'            => array(
			'label'   => __( 'Deal type', 'bizmarket' ),
			'type'    => 'select',
			'options' => bm_deal_types(),
			'default' => 'full_sale',
			'group'   => 'deal',
		),
		'stake_percent'        => array(
			'label' => __( 'Stake offered (%)', 'bizmarket' ),
			'help'  => __( 'For majority or minority stake deals.', 'bizmarket' ),
			'type'  => 'int',
			'group' => 'deal',
			'min'   => 1,
			'max'   => 100,
		),
		'asking_price'         => array(
			'label'    => __( 'Asking price', 'bizmarket' ),
			'type'     => 'money',
			'group'    => 'financials',
			'required' => true,
		),
		'gross_revenue'        => array(
			'label' => __( 'Annual turnover', 'bizmarket' ),
			'type'  => 'money',
			'group' => 'financials',
		),
		'cash_flow'            => array(
			'label' => __( 'Net profit / owner earnings (annual)', 'bizmarket' ),
			'help'  => __( "Profit plus the owner's salary and personal expenses run through the business.", 'bizmarket' ),
			'type'  => 'money',
			'group' => 'financials',
		),
		'ebitda'               => array(
			'label' => __( 'EBITDA (annual)', 'bizmarket' ),
			'type'  => 'money',
			'group' => 'financials',
		),
		'inventory_value'      => array(
			'label' => __( 'Inventory / stock value', 'bizmarket' ),
			'type'  => 'money',
			'group' => 'financials',
		),
		'ffe_value'            => array(
			'label' => __( 'Plant, machinery & equipment', 'bizmarket' ),
			'type'  => 'money',
			'group' => 'financials',
		),
		'year_established'     => array(
			'label' => __( 'Year established', 'bizmarket' ),
			'type'  => 'int',
			'group' => 'details',
			'min'   => 1800,
			'max'   => (int) gmdate( 'Y' ),
		),
		'employees'            => array(
			'label' => __( 'Employees', 'bizmarket' ),
			'type'  => 'int',
			'group' => 'details',
			'min'   => 0,
			'max'   => 100000,
		),
		'reason_for_selling'   => array(
			'label' => __( 'Reason for selling', 'bizmarket' ),
			'type'  => 'text',
			'group' => 'details',
		),
		'facilities'           => array(
			'label' => __( 'Premises & lease', 'bizmarket' ),
			'type'  => 'textarea',
			'group' => 'details',
		),
		'support_training'     => array(
			'label' => __( 'Handover support & training', 'bizmarket' ),
			'type'  => 'textarea',
			'group' => 'details',
		),
		'seller_financing'     => array(
			'label' => __( 'Deferred payment / seller financing possible', 'bizmarket' ),
			'type'  => 'bool',
			'group' => 'details',
		),
		'real_estate_included' => array(
			'label' => __( 'Land / building included', 'bizmarket' ),
			'type'  => 'bool',
			'group' => 'details',
		),
		'relocatable'          => array(
			'label' => __( 'Relocatable', 'bizmarket' ),
			'type'  => 'bool',
			'group' => 'details',
		),
		'home_based'           => array(
			'label' => __( 'Online / can be run remotely', 'bizmarket' ),
			'type'  => 'bool',
			'group' => 'details',
		),
		'listing_status'       => array(
			'label'   => __( 'Listing status', 'bizmarket' ),
			'type'    => 'select',
			'options' => bm_statuses(),
			'default' => 'active',
			'group'   => 'status',
		),
		'featured'             => array(
			'label'      => __( 'Featured listing', 'bizmarket' ),
			'type'       => 'bool',
			'group'      => 'admin',
			'admin_only' => true,
		),
		'verified'             => array(
			'label'      => __( 'Verified by our team', 'bizmarket' ),
			'help'       => __( 'Tick once you have checked the seller identity and business documents.', 'bizmarket' ),
			'type'       => 'bool',
			'group'      => 'admin',
			'admin_only' => true,
		),
	);
}

/**
 * Fields for buyer / investor acquisition requests.
 *
 * @return array
 */
function bm_buyer_fields() {
	return array(
		'buyer_type'     => array(
			'label'   => __( 'I am a', 'bizmarket' ),
			'type'    => 'select',
			'options' => bm_buyer_types(),
			'default' => 'individual',
			'group'   => 'profile',
		),
		'preferred_deal' => array(
			'label'   => __( 'Preferred deal', 'bizmarket' ),
			'type'    => 'select',
			'options' => array( 'any' => __( 'Open to any structure', 'bizmarket' ) ) + bm_deal_types(),
			'default' => 'any',
			'group'   => 'profile',
		),
		'budget_min'     => array(
			'label' => __( 'Budget from', 'bizmarket' ),
			'type'  => 'money',
			'group' => 'budget',
		),
		'budget_max'     => array(
			'label'    => __( 'Budget up to', 'bizmarket' ),
			'type'     => 'money',
			'group'    => 'budget',
			'required' => true,
		),
		'listing_status' => array(
			'label'   => __( 'Request status', 'bizmarket' ),
			'type'    => 'select',
			'options' => array(
				'active' => __( 'Actively looking', 'bizmarket' ),
				'sold'   => __( 'Closed', 'bizmarket' ),
			),
			'default' => 'active',
			'group'   => 'status',
		),
		'verified'       => array(
			'label'      => __( 'Verified buyer', 'bizmarket' ),
			'type'       => 'bool',
			'group'      => 'admin',
			'admin_only' => true,
		),
	);
}

/**
 * Sanitize a single field value.
 *
 * @param array $field Field definition.
 * @param mixed $value Raw value.
 * @return mixed
 */
function bm_sanitize_field( $field, $value ) {
	switch ( $field['type'] ) {
		case 'money':
			$clean = preg_replace( '/[^0-9.]/', '', (string) $value );
			return $clean === '' ? 0 : (int) round( (float) $clean );
		case 'int':
			$clean = preg_replace( '/[^0-9]/', '', (string) $value );
			if ( '' === $clean ) {
				return '';
			}
			$int = (int) $clean;
			if ( isset( $field['min'] ) ) {
				$int = max( $field['min'], $int );
			}
			if ( isset( $field['max'] ) ) {
				$int = min( $field['max'], $int );
			}
			return $int;
		case 'bool':
			return empty( $value ) ? 0 : 1;
		case 'select':
			$value = sanitize_key( (string) $value );
			return array_key_exists( $value, $field['options'] ) ? $value : $field['default'];
		case 'textarea':
			return sanitize_textarea_field( (string) $value );
		default:
			return sanitize_text_field( (string) $value );
	}
}

/**
 * Save submitted field values for a listing.
 *
 * @param int   $post_id      Listing ID.
 * @param array $data         Unslashed values keyed by field key.
 * @param bool  $allow_admin  Whether admin-only fields may be written.
 * @param array $only_groups  Restrict to these groups (empty = all).
 */
function bm_save_fields( $post_id, $data, $allow_admin = false, $only_groups = array() ) {
	$data = is_array( $data ) ? $data : array();
	foreach ( bm_fields( get_post_type( $post_id ) ) as $key => $field ) {
		if ( ! empty( $field['admin_only'] ) && ! $allow_admin ) {
			continue;
		}
		if ( $only_groups && ! in_array( $field['group'], $only_groups, true ) ) {
			continue;
		}
		// Unchecked checkboxes are absent from POST data and mean "no".
		if ( 'bool' !== $field['type'] && ! array_key_exists( $key, $data ) ) {
			continue;
		}
		$value = bm_sanitize_field( $field, isset( $data[ $key ] ) ? $data[ $key ] : '' );
		update_post_meta( $post_id, '_bm_' . $key, $value );
	}
}

add_action( 'init', 'bm_register_meta' );

/**
 * Expose listing fields through the REST API.
 */
function bm_register_meta() {
	foreach ( array( 'business_listing', 'buyer_request' ) as $post_type ) {
		foreach ( bm_fields( $post_type ) as $key => $field ) {
			bm_register_field_meta( $post_type, $key, $field );
		}
	}
}

/**
 * Register one field as REST-visible post meta.
 *
 * @param string $post_type Post type.
 * @param string $key       Field key.
 * @param array  $field     Field definition.
 */
function bm_register_field_meta( $post_type, $key, $field ) {
	$type = in_array( $field['type'], array( 'money', 'int', 'bool' ), true ) ? 'integer' : 'string';
	register_post_meta(
		$post_type,
		'_bm_' . $key,
		array(
			'type'              => $type,
			'single'            => true,
			'show_in_rest'      => 'int' !== $field['type'], // Year/employees may be empty strings.
			'sanitize_callback' => function ( $value ) use ( $field ) {
				return bm_sanitize_field( $field, $value );
			},
			'auth_callback'     => function ( $allowed, $meta_key, $post_id ) use ( $field ) {
				if ( ! empty( $field['admin_only'] ) ) {
					return current_user_can( 'manage_options' );
				}
				return current_user_can( 'edit_post', $post_id );
			},
		)
	);
}

/**
 * Render the input for one field.
 *
 * @param string $key   Field key.
 * @param array  $field Field definition.
 * @param mixed  $value Current value.
 */
function bm_render_field( $key, $field, $value ) {
	$id   = 'bm-field-' . $key;
	$name = 'bm[' . $key . ']';

	if ( 'bool' === $field['type'] ) {
		printf(
			'<label class="bm-check" for="%1$s"><input type="checkbox" id="%1$s" name="%2$s" value="1" %3$s> <span>%4$s</span></label>',
			esc_attr( $id ),
			esc_attr( $name ),
			checked( (int) $value, 1, false ),
			esc_html( $field['label'] )
		);
		return;
	}

	echo '<div class="bm-field">';
	printf(
		'<label for="%1$s">%2$s%3$s</label>',
		esc_attr( $id ),
		esc_html( $field['label'] ),
		! empty( $field['required'] ) ? ' <span class="bm-req" aria-hidden="true">*</span>' : ''
	);

	switch ( $field['type'] ) {
		case 'money':
			printf(
				'<div class="bm-money"><span class="bm-money__symbol">%1$s</span><input type="text" inputmode="numeric" id="%2$s" name="%3$s" value="%4$s" placeholder="0" %5$s></div>',
				esc_html( bm_setting( 'currency_symbol', '₹' ) ),
				esc_attr( $id ),
				esc_attr( $name ),
				esc_attr( $value ? ( 'indian' === bm_setting( 'number_format', 'indian' ) ? bm_indian_number( $value ) : number_format( (float) $value ) ) : '' ),
				! empty( $field['required'] ) ? 'required' : ''
			);
			break;
		case 'int':
			printf(
				'<input type="number" id="%1$s" name="%2$s" value="%3$s" min="%4$d" max="%5$d">',
				esc_attr( $id ),
				esc_attr( $name ),
				esc_attr( $value ),
				isset( $field['min'] ) ? (int) $field['min'] : 0,
				isset( $field['max'] ) ? (int) $field['max'] : 999999
			);
			break;
		case 'textarea':
			printf(
				'<textarea id="%1$s" name="%2$s" rows="3">%3$s</textarea>',
				esc_attr( $id ),
				esc_attr( $name ),
				esc_textarea( $value )
			);
			break;
		case 'select':
			printf( '<select id="%1$s" name="%2$s">', esc_attr( $id ), esc_attr( $name ) );
			foreach ( $field['options'] as $opt => $label ) {
				printf( '<option value="%1$s" %2$s>%3$s</option>', esc_attr( $opt ), selected( $value, $opt, false ), esc_html( $label ) );
			}
			echo '</select>';
			break;
		default:
			printf(
				'<input type="text" id="%1$s" name="%2$s" value="%3$s">',
				esc_attr( $id ),
				esc_attr( $name ),
				esc_attr( $value )
			);
	}

	if ( ! empty( $field['help'] ) ) {
		printf( '<p class="bm-help">%s</p>', esc_html( $field['help'] ) );
	}
	echo '</div>';
}

<?php
/**
 * Field definitions and a small form-field renderer shared by listing and profile forms.
 *
 * @package SettleYLyf
 */

defined( 'ABSPATH' ) || exit;

/**
 * Listing fields. Keys map to post fields, taxonomies or meta "_syl_{key}".
 *
 * Each field: label, type, section, required, options, help, public (shown before NDA).
 *
 * @return array
 */
function syl_listing_fields() {
	$revenue = array();
	foreach ( syl_revenue_bands() as $key => $band ) {
		$revenue[ $key ] = $band['label'];
	}
	$profit = array();
	foreach ( syl_profit_bands() as $key => $band ) {
		$profit[ $key ] = $band['label'];
	}
	$fields = array(
		'title'          => array(
			'label'    => __( 'Headline', 'settle-y-lyf' ),
			'type'     => 'text',
			'section'  => 'about',
			'required' => true,
			'public'   => true,
			'help'     => __( 'Describe the business without naming it, e.g. "Profitable CNC machining unit in Pune".', 'settle-y-lyf' ),
			'max'      => 120,
		),
		'industry'       => array(
			'label'    => __( 'Industry', 'settle-y-lyf' ),
			'type'     => 'select',
			'section'  => 'about',
			'required' => true,
			'public'   => true,
			'options'  => 'syl_industry_options',
		),
		'city'           => array(
			'label'    => __( 'City', 'settle-y-lyf' ),
			'type'     => 'select',
			'section'  => 'about',
			'required' => true,
			'public'   => true,
			'options'  => 'syl_location_options',
		),
		'deal_type'      => array(
			'label'    => __( 'What are you offering?', 'settle-y-lyf' ),
			'type'     => 'select',
			'section'  => 'about',
			'required' => true,
			'public'   => true,
			'options'  => 'syl_deal_types',
		),
		'years_running'  => array(
			'label'    => __( 'Years in business', 'settle-y-lyf' ),
			'type'     => 'number',
			'section'  => 'about',
			'required' => true,
			'public'   => true,
			'min'      => 0,
			'max'      => 200,
		),
		'employees'      => array(
			'label'   => __( 'Employees', 'settle-y-lyf' ),
			'type'    => 'select',
			'section' => 'about',
			'public'  => true,
			'options' => array(
				'1-10'    => '1–10',
				'11-50'   => '11–50',
				'51-200'  => '51–200',
				'201-500' => '201–500',
				'500+'    => '500+',
			),
		),
		'premises'       => array(
			'label'   => __( 'Premises', 'settle-y-lyf' ),
			'type'    => 'select',
			'section' => 'about',
			'public'  => true,
			'options' => array(
				'owned'  => __( 'Owned', 'settle-y-lyf' ),
				'leased' => __( 'Leased or rented', 'settle-y-lyf' ),
				'none'   => __( 'No premises (online or home-based)', 'settle-y-lyf' ),
			),
		),
		'description'    => array(
			'label'    => __( 'Business overview', 'settle-y-lyf' ),
			'type'     => 'textarea',
			'section'  => 'about',
			'required' => true,
			'public'   => true,
			'rows'     => 6,
			'help'     => __( 'What the business does, its customers and why it is a good buy. Do not include names, addresses or anything that identifies it.', 'settle-y-lyf' ),
		),
		'highlights'     => array(
			'label'   => __( 'Highlights (one per line)', 'settle-y-lyf' ),
			'type'    => 'textarea',
			'section' => 'about',
			'public'  => true,
			'rows'    => 4,
			'help'    => __( 'For example: 20-year client relationships; ISO 9001 certified; 40% repeat customers.', 'settle-y-lyf' ),
		),
		'revenue_band'   => array(
			'label'    => __( 'Yearly revenue (last financial year)', 'settle-y-lyf' ),
			'type'     => 'select',
			'section'  => 'money',
			'required' => true,
			'public'   => true,
			'options'  => $revenue,
		),
		'profit_band'    => array(
			'label'    => __( 'Yearly profit before tax', 'settle-y-lyf' ),
			'type'     => 'select',
			'section'  => 'money',
			'required' => true,
			'public'   => true,
			'options'  => $profit,
		),
		'price'          => array(
			'label'   => __( 'Asking price (₹)', 'settle-y-lyf' ),
			'type'    => 'money',
			'section' => 'money',
			'public'  => true,
			'help'    => __( 'Leave empty and tick the box below if you need a valuation first.', 'settle-y-lyf' ),
		),
		'need_valuation' => array(
			'label'   => __( 'I need a valuation before I set a price', 'settle-y-lyf' ),
			'type'    => 'checkbox',
			'section' => 'money',
			'public'  => false,
		),
		'stake'          => array(
			'label'    => __( 'Stake on offer (%)', 'settle-y-lyf' ),
			'type'     => 'number',
			'section'  => 'money',
			'required' => true,
			'public'   => true,
			'min'      => 1,
			'max'      => 100,
			'default'  => 100,
		),
		'reason'         => array(
			'label'    => __( 'Reason for sale', 'settle-y-lyf' ),
			'type'     => 'select',
			'section'  => 'money',
			'required' => true,
			'public'   => true,
			'options'  => 'syl_sale_reasons',
		),
		'revenue_exact'  => array(
			'label'   => __( 'Exact revenue last year (₹)', 'settle-y-lyf' ),
			'type'    => 'money',
			'section' => 'money',
			'public'  => false,
			'help'    => __( 'Shown only to buyers whose NDA is signed.', 'settle-y-lyf' ),
		),
		'profit_exact'   => array(
			'label'   => __( 'Exact profit before tax last year (₹)', 'settle-y-lyf' ),
			'type'    => 'money',
			'section' => 'money',
			'public'  => false,
		),
		'assets_value'   => array(
			'label'   => __( 'Value of assets included (₹)', 'settle-y-lyf' ),
			'type'    => 'money',
			'section' => 'money',
			'public'  => false,
		),
		'business_name'  => array(
			'label'    => __( 'Registered business name', 'settle-y-lyf' ),
			'type'     => 'text',
			'section'  => 'private',
			'required' => true,
			'public'   => false,
		),
		'website'        => array(
			'label'   => __( 'Website', 'settle-y-lyf' ),
			'type'    => 'url',
			'section' => 'private',
			'public'  => false,
		),
		'address'        => array(
			'label'   => __( 'Address', 'settle-y-lyf' ),
			'type'    => 'textarea',
			'section' => 'private',
			'public'  => false,
			'rows'    => 2,
		),
		'private_notes'  => array(
			'label'   => __( 'More details for serious buyers', 'settle-y-lyf' ),
			'type'    => 'textarea',
			'section' => 'private',
			'public'  => false,
			'rows'    => 4,
			'help'    => __( 'Customers, contracts, assets, team, growth plans. Shown only after the NDA is signed.', 'settle-y-lyf' ),
		),
	);
	return apply_filters( 'syl_listing_fields', $fields );
}

/**
 * Form sections for the listing form.
 *
 * @return array key => [ title, intro ]
 */
function syl_listing_sections() {
	return array(
		'about'   => array( __( 'About the business', 'settle-y-lyf' ), __( 'Buyers see this before they sign an NDA. Keep it anonymous.', 'settle-y-lyf' ) ),
		'money'   => array( __( 'Financials and price', 'settle-y-lyf' ), __( 'Buyers see bands only. Exact figures are shown after an NDA is signed.', 'settle-y-lyf' ) ),
		'private' => array( __( 'Private details', 'settle-y-lyf' ), __( 'Only our team, and buyers whose NDA you approve, can see these.', 'settle-y-lyf' ) ),
	);
}

/**
 * Resolve a field's options (array or callable name).
 *
 * @param array $def Field definition.
 * @return array
 */
function syl_field_options( $def ) {
	if ( empty( $def['options'] ) ) {
		return array();
	}
	if ( is_string( $def['options'] ) && function_exists( $def['options'] ) ) {
		return call_user_func( $def['options'] );
	}
	return (array) $def['options'];
}

/**
 * Render one field.
 *
 * @param string $key   Field key.
 * @param array  $def   Definition.
 * @param mixed  $value Current value.
 * @param string $group Input name group (inputs are named group[key]).
 * @return string HTML.
 */
function syl_field_html( $key, $def, $value = null, $group = 'syl' ) {
	$id       = 'syl-' . $group . '-' . $key;
	$name     = $group . '[' . $key . ']';
	$type     = isset( $def['type'] ) ? $def['type'] : 'text';
	$required = ! empty( $def['required'] );
	if ( null === $value && isset( $def['default'] ) ) {
		$value = $def['default'];
	}
	$req_attr = $required ? ' required' : '';
	$req_mark = $required ? ' <span class="syl-req" aria-hidden="true">*</span>' : '';
	$help     = ! empty( $def['help'] ) ? '<small class="syl-help" id="' . esc_attr( $id ) . '-help">' . esc_html( $def['help'] ) . '</small>' : '';
	$describe = $help ? ' aria-describedby="' . esc_attr( $id ) . '-help"' : '';
	$classes  = 'syl-field syl-field--' . $type . ' syl-field--' . $key;
	$label    = isset( $def['label'] ) ? $def['label'] : $key;

	switch ( $type ) {
		case 'textarea':
			$input = sprintf(
				'<textarea id="%1$s" name="%2$s" rows="%3$d"%4$s%5$s>%6$s</textarea>',
				esc_attr( $id ),
				esc_attr( $name ),
				isset( $def['rows'] ) ? (int) $def['rows'] : 4,
				$req_attr,
				$describe,
				esc_textarea( (string) $value )
			);
			break;

		case 'select':
			$input = sprintf(
				'<select id="%1$s" name="%2$s"%3$s%4$s>%5$s</select>',
				esc_attr( $id ),
				esc_attr( $name ),
				$req_attr,
				$describe,
				syl_options( syl_field_options( $def ), (string) $value, __( 'Choose…', 'settle-y-lyf' ) )
			);
			break;

		case 'checkboxes':
			$value = (array) $value;
			$input = '<span class="syl-checks">';
			foreach ( syl_field_options( $def ) as $opt => $opt_label ) {
				$input .= sprintf(
					'<label class="syl-check"><input type="checkbox" name="%1$s[]" value="%2$s"%3$s> %4$s</label>',
					esc_attr( $name ),
					esc_attr( $opt ),
					in_array( (string) $opt, array_map( 'strval', $value ), true ) ? ' checked' : '',
					esc_html( $opt_label )
				);
			}
			$input .= '</span>';
			return sprintf( '<fieldset class="%1$s"><legend>%2$s%3$s</legend>%4$s%5$s</fieldset>', esc_attr( $classes ), esc_html( $label ), $req_mark, $input, $help );

		case 'radio':
			$input = '<span class="syl-checks">';
			foreach ( syl_field_options( $def ) as $opt => $opt_label ) {
				$input .= sprintf(
					'<label class="syl-check"><input type="radio" name="%1$s" value="%2$s"%3$s%4$s> %5$s</label>',
					esc_attr( $name ),
					esc_attr( $opt ),
					(string) $opt === (string) $value ? ' checked' : '',
					$req_attr,
					esc_html( $opt_label )
				);
			}
			$input .= '</span>';
			return sprintf( '<fieldset class="%1$s"><legend>%2$s%3$s</legend>%4$s%5$s</fieldset>', esc_attr( $classes ), esc_html( $label ), $req_mark, $input, $help );

		case 'checkbox':
			return sprintf(
				'<div class="%1$s"><label class="syl-check"><input type="checkbox" id="%2$s" name="%3$s" value="1"%4$s%5$s> %6$s%7$s</label>%8$s</div>',
				esc_attr( $classes ),
				esc_attr( $id ),
				esc_attr( $name ),
				$value ? ' checked' : '',
				$req_attr,
				esc_html( $label ),
				$req_mark,
				$help
			);

		case 'file':
			$input = sprintf(
				'<input type="file" id="%1$s" name="%2$s%3$s"%4$s%5$s%6$s>',
				esc_attr( $id ),
				esc_attr( 'syl_file_' . $key ),
				! empty( $def['multiple'] ) ? '[]' : '',
				! empty( $def['multiple'] ) ? ' multiple' : '',
				! empty( $def['accept'] ) ? ' accept="' . esc_attr( $def['accept'] ) . '"' : '',
				$describe
			);
			break;

		default:
			$html_type = in_array( $type, array( 'email', 'tel', 'url', 'number', 'password' ), true ) ? $type : 'text';
			$extra     = '';
			if ( 'money' === $type ) {
				$html_type = 'number';
				$extra    .= ' min="0" step="1" inputmode="numeric"';
				$value     = $value ? (int) $value : '';
			}
			if ( 'number' === $type ) {
				$extra .= isset( $def['min'] ) ? ' min="' . esc_attr( $def['min'] ) . '"' : '';
				$extra .= isset( $def['max'] ) ? ' max="' . esc_attr( $def['max'] ) . '"' : '';
				$extra .= ' inputmode="numeric"';
			} elseif ( isset( $def['max'] ) ) {
				$extra .= ' maxlength="' . (int) $def['max'] . '"';
			}
			if ( ! empty( $def['autocomplete'] ) ) {
				$extra .= ' autocomplete="' . esc_attr( $def['autocomplete'] ) . '"';
			}
			if ( ! empty( $def['placeholder'] ) ) {
				$extra .= ' placeholder="' . esc_attr( $def['placeholder'] ) . '"';
			}
			$input = sprintf(
				'<input type="%1$s" id="%2$s" name="%3$s" value="%4$s"%5$s%6$s%7$s>',
				esc_attr( $html_type ),
				esc_attr( $id ),
				esc_attr( $name ),
				esc_attr( is_array( $value ) ? '' : (string) $value ),
				$extra,
				$req_attr,
				$describe
			);
	}

	return sprintf(
		'<div class="%1$s"><label for="%2$s">%3$s%4$s</label>%5$s%6$s</div>',
		esc_attr( $classes ),
		esc_attr( $id ),
		esc_html( $label ),
		$req_mark,
		$input,
		$help
	);
}

/**
 * Sanitise one value for a field definition.
 *
 * @param array $def   Definition.
 * @param mixed $value Raw (unslashed) value.
 * @return mixed
 */
function syl_sanitize_field( $def, $value ) {
	$type = isset( $def['type'] ) ? $def['type'] : 'text';
	switch ( $type ) {
		case 'textarea':
			$clean = sanitize_textarea_field( (string) $value );
			return isset( $def['max'] ) ? mb_substr( $clean, 0, (int) $def['max'] ) : $clean;
		case 'money':
			return max( 0, (int) preg_replace( '/[^\d]/', '', (string) $value ) );
		case 'number':
			$num = (int) $value;
			if ( isset( $def['min'] ) ) {
				$num = max( (int) $def['min'], $num );
			}
			if ( isset( $def['max'] ) ) {
				$num = min( (int) $def['max'], $num );
			}
			return '' === $value || null === $value ? '' : $num;
		case 'email':
			return sanitize_email( (string) $value );
		case 'url':
			return esc_url_raw( (string) $value );
		case 'tel':
			return syl_normalise_phone( sanitize_text_field( (string) $value ) );
		case 'checkbox':
			return empty( $value ) ? 0 : 1;
		case 'select':
		case 'radio':
			$options = syl_field_options( $def );
			$value   = sanitize_text_field( (string) $value );
			return isset( $options[ $value ] ) ? $value : '';
		case 'checkboxes':
			$options = syl_field_options( $def );
			$out     = array();
			foreach ( (array) $value as $item ) {
				$item = sanitize_text_field( (string) $item );
				if ( isset( $options[ $item ] ) ) {
					$out[] = $item;
				}
			}
			return array_values( array_unique( $out ) );
		default:
			$clean = sanitize_text_field( (string) $value );
			return isset( $def['max'] ) ? mb_substr( $clean, 0, (int) $def['max'] ) : $clean;
	}
}

/**
 * Whether a sanitised value counts as empty for a required field.
 *
 * @param mixed $value Value.
 * @return bool
 */
function syl_value_empty( $value ) {
	return null === $value || '' === $value || array() === $value;
}

/**
 * Read a listing field.
 *
 * @param int    $listing_id Listing ID.
 * @param string $key        Field key.
 * @return mixed
 */
function syl_listing_value( $listing_id, $key ) {
	$post = get_post( $listing_id );
	if ( ! $post ) {
		return '';
	}
	switch ( $key ) {
		case 'title':
			return $post->post_title;
		case 'description':
			return $post->post_content;
		case 'industry':
			$term = syl_primary_term( 'industry', $listing_id );
			return $term ? $term->slug : '';
		case 'city':
			$term = syl_primary_term( 'business_location', $listing_id );
			return $term ? $term->slug : '';
		default:
			return get_post_meta( $listing_id, '_syl_' . $key, true );
	}
}

/**
 * Read and validate the listing fields from a request.
 *
 * @param array $input Raw input (unslashed), keyed by field.
 * @return array [ values, errors ]
 */
function syl_collect_listing_input( $input ) {
	$values = array();
	$errors = array();
	foreach ( syl_listing_fields() as $key => $def ) {
		$raw            = isset( $input[ $key ] ) ? $input[ $key ] : '';
		$values[ $key ] = syl_sanitize_field( $def, $raw );
		if ( ! empty( $def['required'] ) && syl_value_empty( $values[ $key ] ) ) {
			/* translators: %s: field label */
			$errors[ $key ] = sprintf( __( '%s is required.', 'settle-y-lyf' ), $def['label'] );
		}
	}
	if ( empty( $values['price'] ) && empty( $values['need_valuation'] ) ) {
		$errors['price'] = __( 'Enter an asking price, or tick "I need a valuation".', 'settle-y-lyf' );
	}
	return array( $values, $errors );
}

/**
 * Save listing values to a post (meta, taxonomies and the band ranks used for filtering).
 *
 * @param int   $listing_id Listing ID.
 * @param array $values     Sanitised values.
 */
function syl_save_listing_values( $listing_id, $values ) {
	foreach ( syl_listing_fields() as $key => $def ) {
		if ( ! array_key_exists( $key, $values ) || in_array( $key, array( 'title', 'description' ), true ) ) {
			continue;
		}
		if ( 'industry' === $key ) {
			wp_set_object_terms( $listing_id, $values[ $key ] ? array( $values[ $key ] ) : array(), 'industry' );
			continue;
		}
		if ( 'city' === $key ) {
			wp_set_object_terms( $listing_id, $values[ $key ] ? array( $values[ $key ] ) : array(), 'business_location' );
			continue;
		}
		update_post_meta( $listing_id, '_syl_' . $key, $values[ $key ] );
	}
	syl_refresh_listing_index( $listing_id );
}

/**
 * Keep the numeric meta used by search filters and sorting in step.
 *
 * @param int $listing_id Listing ID.
 */
function syl_refresh_listing_index( $listing_id ) {
	update_post_meta( $listing_id, '_syl_price', (int) get_post_meta( $listing_id, '_syl_price', true ) );
	update_post_meta( $listing_id, '_syl_revenue_rank', syl_band_rank( get_post_meta( $listing_id, '_syl_revenue_band', true ) ) );
	update_post_meta( $listing_id, '_syl_profit_rank', syl_band_rank( get_post_meta( $listing_id, '_syl_profit_band', true ) ) );
	if ( '' === get_post_meta( $listing_id, '_syl_sale_status', true ) ) {
		update_post_meta( $listing_id, '_syl_sale_status', 'active' );
	}
	if ( '' === get_post_meta( $listing_id, '_syl_featured', true ) ) {
		update_post_meta( $listing_id, '_syl_featured', 0 );
	}
}

/**
 * Human-readable value of a listing field.
 *
 * @param int    $listing_id Listing ID.
 * @param string $key        Field key.
 * @return string
 */
function syl_listing_display( $listing_id, $key ) {
	$value = syl_listing_value( $listing_id, $key );
	switch ( $key ) {
		case 'industry':
			$term = syl_primary_term( 'industry', $listing_id );
			return $term ? $term->name : '';
		case 'city':
			$term = syl_primary_term( 'business_location', $listing_id );
			return $term ? $term->name : '';
		case 'price':
			if ( (int) $value > 0 ) {
				return syl_money( $value, true );
			}
			return get_post_meta( $listing_id, '_syl_need_valuation', true ) ? __( 'Valuation in progress', 'settle-y-lyf' ) : __( 'On request', 'settle-y-lyf' );
		case 'revenue_band':
			return syl_band_label( $value, 'revenue' );
		case 'profit_band':
			return syl_band_label( $value, 'profit' );
		case 'revenue_exact':
		case 'profit_exact':
		case 'assets_value':
			return $value ? syl_money( $value ) : '';
		case 'stake':
			return $value ? $value . '%' : '';
		case 'years_running':
			/* translators: %d: years */
			return '' !== $value ? sprintf( _n( '%d year', '%d years', (int) $value, 'settle-y-lyf' ), (int) $value ) : '';
		default:
			$fields = syl_listing_fields();
			if ( isset( $fields[ $key ] ) && in_array( $fields[ $key ]['type'], array( 'select', 'radio' ), true ) ) {
				$options = syl_field_options( $fields[ $key ] );
				return isset( $options[ $value ] ) ? $options[ $value ] : '';
			}
			return is_scalar( $value ) ? (string) $value : '';
	}
}

/**
 * Sale status of a listing.
 *
 * @param int $listing_id Listing ID.
 * @return string
 */
function syl_sale_status( $listing_id ) {
	$status = get_post_meta( $listing_id, '_syl_sale_status', true );
	return $status ? $status : 'active';
}

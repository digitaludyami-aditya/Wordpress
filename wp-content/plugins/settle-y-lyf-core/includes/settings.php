<?php
/**
 * Settings: Business Deal Karo → Settings.
 *
 * @package SettleYLyf
 */

defined( 'ABSPATH' ) || exit;

/**
 * Settings fields grouped by tab.
 *
 * @return array tab => [ title, fields ]
 */
function syl_settings_schema() {
	$products = array( 0 => __( '— None —', 'settle-y-lyf' ) );
	if ( syl_wc_active() ) {
		foreach ( wc_get_products( array( 'limit' => 200, 'status' => 'publish', 'orderby' => 'title', 'order' => 'ASC' ) ) as $product ) {
			$products[ $product->get_id() ] = $product->get_name() . ' (' . wp_strip_all_tags( wc_price( $product->get_price() ) ) . ')';
		}
	}
	$staff = array( 0 => __( '— Choose —', 'settle-y-lyf' ) );
	foreach ( get_users( array( 'role__in' => array( 'syl_staff', 'administrator' ), 'orderby' => 'display_name' ) ) as $user ) {
		$staff[ $user->ID ] = $user->display_name;
	}
	return array(
		'company'      => array(
			__( 'Company', 'settle-y-lyf' ),
			array(
				'brand_name'        => array( 'text', __( 'Business name (shown on the site and in emails)', 'settle-y-lyf' ) ),
				'company_name'      => array( 'text', __( 'Registered company name (used in the NDA and company details)', 'settle-y-lyf' ) ),
				'company_cin'       => array( 'text', __( 'CIN', 'settle-y-lyf' ) ),
				'company_gstin'     => array( 'text', __( 'GSTIN', 'settle-y-lyf' ) ),
				'company_address'   => array( 'textarea', __( 'Registered office', 'settle-y-lyf' ) ),
				'company_phone'     => array( 'text', __( 'Phone', 'settle-y-lyf' ) ),
				'company_whatsapp'  => array( 'text', __( 'WhatsApp number', 'settle-y-lyf' ) ),
				'company_email'     => array( 'email', __( 'Public email', 'settle-y-lyf' ) ),
				'grievance_officer' => array( 'text', __( 'Grievance officer (name)', 'settle-y-lyf' ) ),
				'grievance_email'   => array( 'email', __( 'Grievance officer email', 'settle-y-lyf' ) ),
				'stat_deals_closed' => array( 'number', __( 'Deals closed (for [syl_stats]; leave empty to hide)', 'settle-y-lyf' ) ),
				'stat_valued'       => array( 'number', __( 'Businesses valued (for [syl_stats]; leave empty to hide)', 'settle-y-lyf' ) ),
			),
		),
		'marketplace'  => array(
			__( 'Marketplace', 'settle-y-lyf' ),
			array(
				'nda_approver'    => array(
					'select',
					__( 'Who approves NDA requests', 'settle-y-lyf' ),
					array(
						'seller_or_staff' => __( 'The seller or our staff', 'settle-y-lyf' ),
						'staff'           => __( 'Our staff only', 'settle-y-lyf' ),
					),
				),
				'assign_mode'     => array(
					'select',
					__( 'Assign new accounts and leads', 'settle-y-lyf' ),
					array(
						'round_robin' => __( 'In turn to each staff member', 'settle-y-lyf' ),
						'fixed'       => __( 'Always to one person', 'settle-y-lyf' ),
					),
				),
				'assign_user'     => array( 'select', __( 'That person', 'settle-y-lyf' ), $staff ),
				'notify_email'    => array( 'text', __( 'Also email staff notifications to (comma-separated)', 'settle-y-lyf' ) ),
				'per_page'        => array( 'number', __( 'Listings per page', 'settle-y-lyf' ) ),
				'max_upload_mb'   => array( 'number', __( 'Largest document upload (MB)', 'settle-y-lyf' ) ),
				'buyer_downloads' => array( 'checkbox', __( 'Let buyers download deal-room documents (off = view only, with watermark)', 'settle-y-lyf' ) ),
				'number_format'   => array(
					'select',
					__( 'Number format', 'settle-y-lyf' ),
					array(
						'indian'        => __( 'Indian (lakh, crore)', 'settle-y-lyf' ),
						'international' => __( 'International', 'settle-y-lyf' ),
					),
				),
				'currency_symbol' => array( 'text', __( 'Currency symbol', 'settle-y-lyf' ) ),
			),
		),
		'payments'     => array(
			__( 'Payments', 'settle-y-lyf' ),
			array(
				'product_listing'   => array( 'select', __( 'Listing fee product (empty = listing is free)', 'settle-y-lyf' ), $products ),
				'product_featured'  => array( 'select', __( 'Featured listing product', 'settle-y-lyf' ), $products ),
				'featured_days'     => array( 'number', __( 'Days a featured listing stays on top', 'settle-y-lyf' ) ),
				'product_valuation' => array( 'select', __( 'Full valuation report product', 'settle-y-lyf' ), $products ),
			),
		),
		'integrations' => array(
			__( 'Sign-up and integrations', 'settle-y-lyf' ),
			array(
				'social_shortcode' => array( 'text', __( 'Google sign-in button shortcode (shown on sign-up and log-in), e.g. [nextend_social_login]', 'settle-y-lyf' ) ),
				'signup_shortcode' => array( 'text', __( 'OTP sign-up shortcode. If set, it replaces the email-and-password fields; members pick their role right after.', 'settle-y-lyf' ) ),
				'phone_meta_keys'  => array( 'text', __( 'User meta keys where OTP/SMS plugins keep the mobile number (comma-separated)', 'settle-y-lyf' ) ),
				'webhook_url'      => array( 'url', __( 'Webhook URL (every event is POSTed here as JSON)', 'settle-y-lyf' ) ),
				'webhook_secret'   => array( 'text', __( 'Webhook secret (signs the body: X-SYL-Signature: sha256=…)', 'settle-y-lyf' ) ),
				'api_key'          => array( 'text', __( 'API key for POST /wp-json/syl/v1/leads (header X-SYL-Key)', 'settle-y-lyf' ) ),
			),
		),
		'look'         => array(
			__( 'Look', 'settle-y-lyf' ),
			array(
				'color_primary' => array( 'color', __( 'Main colour (deep blue or green)', 'settle-y-lyf' ) ),
				'color_accent'  => array( 'color', __( 'Accent colour', 'settle-y-lyf' ) ),
				'auto_header'   => array( 'checkbox', __( 'Show the plugin’s header on every page (switch off if you built a header in the Elementor Theme Builder)', 'settle-y-lyf' ) ),
				'auto_footer'   => array( 'checkbox', __( 'Show the plugin’s footer on every page (switch off if you built a footer in Elementor)', 'settle-y-lyf' ) ),
			),
		),
		'legal'        => array(
			__( 'NDA and wording', 'settle-y-lyf' ),
			array(
				'nda_template'   => array( 'textarea_large', __( 'NDA text (empty = built-in text). Placeholders: {company} {buyer_name} {buyer_email} {listing_ref} {listing_title} {date}', 'settle-y-lyf' ) ),
				'valuation_note' => array( 'textarea', __( 'Note under the valuation estimate (empty = built-in "indicative only" text)', 'settle-y-lyf' ) ),
			),
		),
	);
}

/**
 * Register the option.
 */
function syl_register_settings() {
	register_setting(
		'syl_settings',
		'syl_settings',
		array(
			'type'              => 'array',
			'sanitize_callback' => 'syl_sanitize_settings',
		)
	);
	register_setting(
		'syl_settings',
		'syl_pages',
		array(
			'type'              => 'array',
			'sanitize_callback' => 'syl_sanitize_pages',
		)
	);
}
add_action( 'admin_init', 'syl_register_settings' );

/**
 * Sanitise settings. Values on other tabs are kept.
 *
 * @param array $input Input.
 * @return array
 */
function syl_sanitize_settings( $input ) {
	if ( ! empty( $GLOBALS['syl_saving_settings'] ) ) {
		return $input; // Saved by syl_save_settings() from trusted code.
	}
	$current = syl_settings();
	$input   = is_array( $input ) ? $input : array();
	$tab     = isset( $input['_tab'] ) ? sanitize_key( $input['_tab'] ) : '';
	$schema  = syl_settings_schema();
	if ( ! isset( $schema[ $tab ] ) ) {
		return $current;
	}
	foreach ( $schema[ $tab ][1] as $key => $def ) {
		$value = isset( $input[ $key ] ) ? $input[ $key ] : '';
		switch ( $def[0] ) {
			case 'checkbox':
				$current[ $key ] = empty( $value ) ? 0 : 1;
				break;
			case 'number':
				$current[ $key ] = '' === $value ? '' : absint( $value );
				break;
			case 'email':
				$current[ $key ] = sanitize_email( $value );
				break;
			case 'url':
				$current[ $key ] = esc_url_raw( $value );
				break;
			case 'color':
				$current[ $key ] = sanitize_hex_color( $value ) ? sanitize_hex_color( $value ) : $current[ $key ];
				break;
			case 'select':
				$current[ $key ] = array_key_exists( $value, $def[2] ) ? ( is_int( key( $def[2] ) ) ? absint( $value ) : sanitize_key( $value ) ) : $current[ $key ];
				break;
			case 'textarea':
			case 'textarea_large':
				$current[ $key ] = sanitize_textarea_field( $value );
				break;
			default:
				$current[ $key ] = sanitize_text_field( $value );
		}
	}
	if ( 'marketplace' === $tab ) {
		$current['per_page']      = max( 1, min( 60, (int) $current['per_page'] ? (int) $current['per_page'] : 12 ) );
		$current['max_upload_mb'] = max( 1, min( 100, (int) $current['max_upload_mb'] ? (int) $current['max_upload_mb'] : 15 ) );
	}
	if ( 'integrations' === $tab && strlen( $current['api_key'] ) < 16 ) {
		$current['api_key'] = wp_generate_password( 32, false );
	}
	if ( 'payments' === $tab ) {
		$current['featured_days'] = max( 1, (int) $current['featured_days'] ? (int) $current['featured_days'] : 30 );
	}
	delete_transient( 'syl_stats' );
	return $current;
}

/**
 * Sanitise page choices.
 *
 * @param array $input Input.
 * @return array
 */
function syl_sanitize_pages( $input ) {
	$out = (array) get_option( 'syl_pages', array() );
	foreach ( array_keys( syl_page_definitions() ) as $key ) {
		if ( isset( $input[ $key ] ) ) {
			$out[ $key ] = absint( $input[ $key ] );
		}
	}
	return $out;
}

/**
 * Forget cached settings after saving.
 */
function syl_settings_saved() {
	syl_settings( true );
}
add_action( 'update_option_syl_settings', 'syl_settings_saved' );
add_action( 'add_option_syl_settings', 'syl_settings_saved' );

/**
 * Settings page.
 */
function syl_render_settings_page() {
	if ( ! current_user_can( 'syl_manage_settings' ) ) {
		wp_die( esc_html__( 'You do not have access to that.', 'settle-y-lyf' ) );
	}
	$schema = syl_settings_schema();
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'company';
	$tab = isset( $schema[ $tab ] ) || in_array( $tab, array( 'pages', 'events' ), true ) ? $tab : 'company';
	?>
	<div class="wrap syl-admin">
		<h1><?php esc_html_e( 'Business Deal Karo settings', 'settle-y-lyf' ); ?></h1>
		<nav class="nav-tab-wrapper">
			<?php foreach ( $schema as $key => $def ) : ?>
				<a class="nav-tab <?php echo $tab === $key ? 'nav-tab-active' : ''; ?>" href="<?php echo esc_url( admin_url( 'admin.php?page=syl-settings&tab=' . $key ) ); ?>"><?php echo esc_html( $def[0] ); ?></a>
			<?php endforeach; ?>
			<a class="nav-tab <?php echo 'pages' === $tab ? 'nav-tab-active' : ''; ?>" href="<?php echo esc_url( admin_url( 'admin.php?page=syl-settings&tab=pages' ) ); ?>"><?php esc_html_e( 'Pages', 'settle-y-lyf' ); ?></a>
			<a class="nav-tab <?php echo 'events' === $tab ? 'nav-tab-active' : ''; ?>" href="<?php echo esc_url( admin_url( 'admin.php?page=syl-settings&tab=events' ) ); ?>"><?php esc_html_e( 'Events for WhatsApp / SMS', 'settle-y-lyf' ); ?></a>
		</nav>
		<?php settings_errors(); ?>

		<?php if ( 'events' === $tab ) : ?>
			<p><?php esc_html_e( 'Your WhatsApp, SMS and automation plugins can act on these events. Each one fires the WordPress action "syl_event" (arguments: event name, data) and "syl_event_{name}" (argument: data), and is POSTed to the webhook URL if you set one.', 'settle-y-lyf' ); ?></p>
			<p><?php esc_html_e( 'Example: in Bit Flows choose the trigger "WP Action Hook", hook name syl_event_account_created, then add a WhatsApp action that sends a template to {user_phone} naming {advisor_name}.', 'settle-y-lyf' ); ?></p>
			<table class="widefat striped">
				<thead><tr><th><?php esc_html_e( 'Event', 'settle-y-lyf' ); ?></th><th><?php esc_html_e( 'Hook', 'settle-y-lyf' ); ?></th><th><?php esc_html_e( 'When', 'settle-y-lyf' ); ?></th></tr></thead>
				<tbody>
				<?php foreach ( syl_event_list() as $event => $desc ) : ?>
					<tr><td><code><?php echo esc_html( $event ); ?></code></td><td><code>syl_event_<?php echo esc_html( $event ); ?></code></td><td><?php echo esc_html( $desc ); ?></td></tr>
				<?php endforeach; ?>
				</tbody>
			</table>
			<h2><?php esc_html_e( 'Leads API', 'settle-y-lyf' ); ?></h2>
			<p><code>POST <?php echo esc_html( rest_url( 'syl/v1/leads' ) ); ?></code></p>
			<p><?php esc_html_e( 'Header X-SYL-Key with the API key. JSON fields: name (or first_name, last_name), email, phone, city, type, source, message, utm_source, utm_medium, utm_campaign. Any other fields are kept with the lead.', 'settle-y-lyf' ); ?></p>
		<?php elseif ( 'pages' === $tab ) : ?>
			<?php syl_render_site_pages_card(); ?>
			<?php syl_render_menu_card(); ?>
			<form method="post" action="options.php">
				<?php settings_fields( 'syl_settings' ); ?>
				<?php $pages = (array) get_option( 'syl_pages', array() ); ?>
				<table class="form-table" role="presentation">
					<?php foreach ( syl_page_definitions() as $key => $def ) : ?>
						<tr>
							<th scope="row"><?php echo esc_html( $def[0] ); ?></th>
							<td>
								<?php
								wp_dropdown_pages(
									array(
										'name'              => 'syl_pages[' . esc_attr( $key ) . ']',
										'selected'          => isset( $pages[ $key ] ) ? (int) $pages[ $key ] : 0,
										'show_option_none'  => __( '— Choose —', 'settle-y-lyf' ),
										'option_none_value' => 0,
									)
								);
								?>
								<p class="description"><?php echo esc_html( sprintf( /* translators: %s: shortcode */ __( 'The page must contain %s.', 'settle-y-lyf' ), $def[1] ) ); ?></p>
							</td>
						</tr>
					<?php endforeach; ?>
				</table>
				<input type="hidden" name="syl_settings[_tab]" value="pages">
				<?php submit_button(); ?>
			</form>
		<?php else : ?>
			<?php if ( 'payments' === $tab ) : ?>
				<p><?php esc_html_e( 'The site charges for three things through WooCommerce (Razorpay or any other gateway): the listing fee, the featured upgrade and the full valuation report. Each is a simple, virtual WooCommerce product. Buyers and sellers pay each other directly for the business itself.', 'settle-y-lyf' ); ?></p>
				<?php
				// phpcs:ignore WordPress.Security.NonceVerification.Recommended
				$created = isset( $_GET['syl_created'] ) ? absint( $_GET['syl_created'] ) : -1;
				?>
				<?php if ( $created > 0 ) : ?>
					<div class="notice notice-success inline"><p><?php echo esc_html( sprintf( /* translators: %d: number of products */ _n( 'Created %d product and chose it below. Check its price and GST tax class in WooCommerce → Products.', 'Created %d products and chose them below. Check their prices and GST tax class in WooCommerce → Products.', $created, 'settle-y-lyf' ), $created ) ); ?></p></div>
				<?php endif; ?>
				<?php if ( ! syl_wc_active() ) : ?>
					<div class="notice notice-warning inline"><p><?php esc_html_e( 'WooCommerce is not active. Listings are free until it is.', 'settle-y-lyf' ); ?></p></div>
				<?php elseif ( syl_wc_missing_products() ) : ?>
					<?php $defs = syl_wc_product_definitions(); ?>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="syl-admin-card">
						<input type="hidden" name="action" value="syl_wc_create_products">
						<?php wp_nonce_field( 'syl_wc_create_products' ); ?>
						<p><strong><?php esc_html_e( 'Quick set-up', 'settle-y-lyf' ); ?></strong> <?php esc_html_e( 'These products are not set up yet:', 'settle-y-lyf' ); ?>
							<?php echo esc_html( implode( ', ', array_map( static function ( $setting ) use ( $defs ) { return $defs[ $setting ][0] . ' (' . wp_strip_all_tags( wc_price( $defs[ $setting ][1] ) ) . ')'; }, syl_wc_missing_products() ) ) ); ?>
						</p>
						<p class="description"><?php esc_html_e( 'The button creates them as virtual products, hidden from the shop, one per order, taxable for GST, and chooses them below. To keep listings free, set "Listing fee product" back to None afterwards.', 'settle-y-lyf' ); ?></p>
						<?php submit_button( __( 'Create the missing products', 'settle-y-lyf' ), 'secondary', 'submit', false ); ?>
					</form>
				<?php endif; ?>
			<?php endif; ?>
			<form method="post" action="options.php">
				<?php settings_fields( 'syl_settings' ); ?>
				<input type="hidden" name="syl_settings[_tab]" value="<?php echo esc_attr( $tab ); ?>">
				<table class="form-table" role="presentation">
					<?php foreach ( $schema[ $tab ][1] as $key => $def ) : ?>
						<?php $value = syl_setting( $key ); ?>
						<tr>
							<th scope="row"><label for="syl-<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $def[1] ); ?></label></th>
							<td>
								<?php
								$name = 'syl_settings[' . $key . ']';
								switch ( $def[0] ) {
									case 'textarea':
										printf( '<textarea id="syl-%1$s" name="%2$s" rows="3" class="large-text">%3$s</textarea>', esc_attr( $key ), esc_attr( $name ), esc_textarea( $value ) );
										break;
									case 'textarea_large':
										printf( '<textarea id="syl-%1$s" name="%2$s" rows="18" class="large-text code" placeholder="%4$s">%3$s</textarea>', esc_attr( $key ), esc_attr( $name ), esc_textarea( $value ), esc_attr( syl_default_nda_template() ) );
										break;
									case 'checkbox':
										printf( '<input type="checkbox" id="syl-%1$s" name="%2$s" value="1" %3$s>', esc_attr( $key ), esc_attr( $name ), checked( $value, 1, false ) );
										break;
									case 'select':
										printf( '<select id="syl-%1$s" name="%2$s">%3$s</select>', esc_attr( $key ), esc_attr( $name ), syl_options( $def[2], (string) $value ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in syl_options.
										break;
									case 'color':
										printf( '<input type="color" id="syl-%1$s" name="%2$s" value="%3$s">', esc_attr( $key ), esc_attr( $name ), esc_attr( $value ) );
										break;
									default:
										$type = in_array( $def[0], array( 'email', 'url', 'number' ), true ) ? $def[0] : 'text';
										printf( '<input type="%4$s" id="syl-%1$s" name="%2$s" value="%3$s" class="regular-text">', esc_attr( $key ), esc_attr( $name ), esc_attr( $value ), esc_attr( $type ) );
								}
								?>
							</td>
						</tr>
					<?php endforeach; ?>
				</table>
				<?php submit_button(); ?>
			</form>
		<?php endif; ?>
	</div>
	<?php
}

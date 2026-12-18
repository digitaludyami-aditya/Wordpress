<?php
/**
 * Settings page: Listings → Marketplace Settings.
 *
 * @package BizMarket
 */

defined( 'ABSPATH' ) || exit;

add_action( 'admin_menu', 'bm_settings_menu' );
add_action( 'admin_init', 'bm_register_settings' );

/**
 * Add the settings submenu.
 */
function bm_settings_menu() {
	add_submenu_page(
		'edit.php?post_type=business_listing',
		__( 'Marketplace Settings', 'bizmarket' ),
		__( 'Settings', 'bizmarket' ),
		'manage_options',
		'bm-settings',
		'bm_render_settings_page'
	);
}

/**
 * Register the settings option.
 */
function bm_register_settings() {
	register_setting(
		'bm_settings_group',
		'bm_settings',
		array(
			'type'              => 'array',
			'sanitize_callback' => 'bm_sanitize_settings',
			'default'           => bm_default_settings(),
		)
	);
}

/**
 * Sanitize settings.
 *
 * @param array $input Raw input.
 * @return array
 */
function bm_sanitize_settings( $input ) {
	$input = is_array( $input ) ? $input : array();
	$email = isset( $input['notify_email'] ) ? sanitize_email( $input['notify_email'] ) : '';
	return array(
		'currency_symbol'  => isset( $input['currency_symbol'] ) ? mb_substr( sanitize_text_field( $input['currency_symbol'] ), 0, 4 ) : '₹',
		'number_format'    => isset( $input['number_format'] ) && 'international' === $input['number_format'] ? 'international' : 'indian',
		'notify_email'     => is_email( $email ) ? $email : '',
		'require_approval' => empty( $input['require_approval'] ) ? 0 : 1,
		'per_page'         => isset( $input['per_page'] ) ? max( 3, min( 60, absint( $input['per_page'] ) ) ) : 12,
	);
}

/**
 * Render the settings page.
 */
function bm_render_settings_page() {
	$s = wp_parse_args( (array) get_option( 'bm_settings', array() ), bm_default_settings() );
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Marketplace Settings', 'bizmarket' ); ?></h1>
		<form method="post" action="options.php">
			<?php settings_fields( 'bm_settings_group' ); ?>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="bm-currency"><?php esc_html_e( 'Currency symbol', 'bizmarket' ); ?></label></th>
					<td><input id="bm-currency" name="bm_settings[currency_symbol]" type="text" class="small-text" value="<?php echo esc_attr( $s['currency_symbol'] ); ?>">
					<p class="description"><?php esc_html_e( 'Shown before every price, e.g. ₹, $, €, £.', 'bizmarket' ); ?></p></td>
				</tr>
				<tr>
					<th scope="row"><label for="bm-format"><?php esc_html_e( 'Number format', 'bizmarket' ); ?></label></th>
					<td><select id="bm-format" name="bm_settings[number_format]">
						<option value="indian" <?php selected( $s['number_format'], 'indian' ); ?>><?php esc_html_e( 'Indian — ₹1,25,00,000 · ₹1.25 Cr · ₹45 L', 'bizmarket' ); ?></option>
						<option value="international" <?php selected( $s['number_format'], 'international' ); ?>><?php esc_html_e( 'International — 12,500,000 · 12.5M · 450K', 'bizmarket' ); ?></option>
					</select></td>
				</tr>
				<tr>
					<th scope="row"><label for="bm-email"><?php esc_html_e( 'Notification email', 'bizmarket' ); ?></label></th>
					<td><input id="bm-email" name="bm_settings[notify_email]" type="email" class="regular-text" value="<?php echo esc_attr( $s['notify_email'] ); ?>" placeholder="<?php echo esc_attr( get_option( 'admin_email' ) ); ?>">
					<p class="description"><?php esc_html_e( 'Receives new listing submissions and a copy of every buyer inquiry. Leave empty to use the site admin email.', 'bizmarket' ); ?></p></td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Moderation', 'bizmarket' ); ?></th>
					<td><label><input name="bm_settings[require_approval]" type="checkbox" value="1" <?php checked( $s['require_approval'], 1 ); ?>> <?php esc_html_e( 'Review new and edited listings before they go live', 'bizmarket' ); ?></label></td>
				</tr>
				<tr>
					<th scope="row"><label for="bm-per-page"><?php esc_html_e( 'Listings per page', 'bizmarket' ); ?></label></th>
					<td><input id="bm-per-page" name="bm_settings[per_page]" type="number" min="3" max="60" class="small-text" value="<?php echo esc_attr( $s['per_page'] ); ?>"></td>
				</tr>
			</table>
			<?php submit_button(); ?>
		</form>
	</div>
	<?php
}

/**
 * Email address for marketplace notifications.
 *
 * @return string
 */
function bm_notify_email() {
	$email = bm_setting( 'notify_email', '' );
	return $email ? $email : get_option( 'admin_email' );
}

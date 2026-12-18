<?php
/**
 * "Post an acquisition request" form for buyers and investors.
 *
 * @package BizMarket
 * @var WP_Post|null $request  Request being edited, or null.
 * @var array        $old      Previously submitted values after a failed submit.
 * @var array        $errors   Validation errors.
 */

defined( 'ABSPATH' ) || exit;

$val = function ( $key, $fallback = '' ) use ( $old ) {
	return isset( $old[ $key ] ) ? $old[ $key ] : $fallback;
};

$industry_term = $request ? bm_primary_term( 'industry', $request->ID ) : null;
$location_term = $request ? bm_primary_term( 'business_location', $request->ID ) : null;

$title       = $val( 'bm_title', $request ? $request->post_title : '' );
$description = $val( 'bm_description', $request ? $request->post_content : '' );
$industry_id = (int) $val( 'bm_industry', $industry_term ? $industry_term->term_id : 0 );
$location    = $val( 'bm_location', $location_term ? $location_term->name : '' );
$field_vals  = isset( $old['bm'] ) ? $old['bm'] : array();
$industries  = get_terms(
	array(
		'taxonomy'   => 'industry',
		'hide_empty' => false,
	)
);
$fields      = bm_buyer_fields();
$value_of    = function ( $key ) use ( $field_vals, $request ) {
	return isset( $field_vals[ $key ] ) ? $field_vals[ $key ] : ( $request ? bm_get( $key, $request->ID ) : '' );
};
?>
<form id="bm-form" class="bm-form bm-submit" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
	<input type="hidden" name="action" value="bm_submit_buyer">
	<?php if ( $request ) : ?>
		<input type="hidden" name="request_id" value="<?php echo (int) $request->ID; ?>">
	<?php endif; ?>
	<?php wp_nonce_field( 'bm_submit_buyer', 'bm_nonce' ); ?>

	<?php if ( $errors ) : ?>
		<div class="bm-notice bm-notice--error" role="alert">
			<strong><?php esc_html_e( 'Please fix the following:', 'bizmarket' ); ?></strong>
			<ul>
				<?php foreach ( $errors as $error ) : ?>
					<li><?php echo esc_html( $error ); ?></li>
				<?php endforeach; ?>
			</ul>
		</div>
	<?php endif; ?>

	<fieldset class="bm-fieldset">
		<legend><span class="bm-step">1</span> <?php esc_html_e( 'What are you looking for?', 'bizmarket' ); ?></legend>
		<p class="bm-fieldset__hint"><?php esc_html_e( 'Business owners browse these requests and contact buyers whose criteria match their business.', 'bizmarket' ); ?></p>

		<div class="bm-field">
			<label for="bm-title"><?php esc_html_e( 'Headline', 'bizmarket' ); ?> <span class="bm-req" aria-hidden="true">*</span></label>
			<input type="text" id="bm-title" name="bm_title" required minlength="5" maxlength="120" value="<?php echo esc_attr( $title ); ?>" placeholder="<?php esc_attr_e( 'e.g. Looking to acquire a profitable D2C food brand', 'bizmarket' ); ?>">
		</div>

		<div class="bm-field-row">
			<div class="bm-field">
				<label for="bm-industry"><?php esc_html_e( 'Industry', 'bizmarket' ); ?></label>
				<select id="bm-industry" name="bm_industry">
					<option value=""><?php esc_html_e( 'Open to any industry', 'bizmarket' ); ?></option>
					<?php if ( ! is_wp_error( $industries ) ) : ?>
						<?php foreach ( $industries as $term ) : ?>
							<option value="<?php echo (int) $term->term_id; ?>" <?php selected( $industry_id, $term->term_id ); ?>><?php echo esc_html( $term->name ); ?></option>
						<?php endforeach; ?>
					<?php endif; ?>
				</select>
			</div>
			<div class="bm-field">
				<label for="bm-location"><?php esc_html_e( 'Preferred city / region', 'bizmarket' ); ?></label>
				<input type="text" id="bm-location" name="bm_location" value="<?php echo esc_attr( $location ); ?>" placeholder="<?php esc_attr_e( 'e.g. Pune, or Pan India', 'bizmarket' ); ?>">
			</div>
		</div>

		<div class="bm-field">
			<label for="bm-description"><?php esc_html_e( 'Details', 'bizmarket' ); ?> <span class="bm-req" aria-hidden="true">*</span></label>
			<textarea id="bm-description" name="bm_description" rows="6" required minlength="30" placeholder="<?php esc_attr_e( 'Your background, the kind of business you want, minimum turnover or profit, timeline…', 'bizmarket' ); ?>"><?php echo esc_textarea( $description ); ?></textarea>
		</div>
	</fieldset>

	<fieldset class="bm-fieldset">
		<legend><span class="bm-step">2</span> <?php esc_html_e( 'Profile & budget', 'bizmarket' ); ?></legend>
		<div class="bm-grid-fields">
			<?php
			foreach ( array( 'buyer_type', 'preferred_deal', 'budget_min', 'budget_max' ) as $key ) {
				bm_render_field( $key, $fields[ $key ], $value_of( $key ) );
			}
			?>
		</div>
	</fieldset>

	<div class="bm-submit__footer">
		<p class="bm-help"><?php esc_html_e( 'Your name and contact details are never shown publicly. Sellers reach you through the site and you reply only if interested.', 'bizmarket' ); ?></p>
		<button type="submit" class="bm-button bm-button--lg"><?php echo $request ? esc_html__( 'Save changes', 'bizmarket' ) : esc_html__( 'Post request', 'bizmarket' ); ?></button>
	</div>
</form>

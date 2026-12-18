<?php
/**
 * "Sell your business" submission form.
 *
 * @package BizMarket
 * @var WP_Post|null $listing  Listing being edited, or null.
 * @var array        $old      Previously submitted values after a failed submit.
 * @var array        $errors   Validation errors.
 */

defined( 'ABSPATH' ) || exit;

$val = function ( $key, $fallback = '' ) use ( $old ) {
	return isset( $old[ $key ] ) ? $old[ $key ] : $fallback;
};

$industry_term = $listing ? bm_primary_term( 'industry', $listing->ID ) : null;
$location_term = $listing ? bm_primary_term( 'business_location', $listing->ID ) : null;

$title       = $val( 'bm_title', $listing ? $listing->post_title : '' );
$summary     = $val( 'bm_summary', $listing ? $listing->post_excerpt : '' );
$description = $val( 'bm_description', $listing ? $listing->post_content : '' );
$industry_id = (int) $val( 'bm_industry', $industry_term ? $industry_term->term_id : 0 );
$location    = $val( 'bm_location', $location_term ? $location_term->name : '' );
$field_vals  = isset( $old['bm'] ) ? $old['bm'] : array();

$industries = get_terms(
	array(
		'taxonomy'   => 'industry',
		'hide_empty' => false,
	)
);
$locations  = get_terms(
	array(
		'taxonomy'   => 'business_location',
		'hide_empty' => false,
		'fields'     => 'names',
	)
);

$fields = bm_fields();
?>
<form id="bm-form" class="bm-form bm-submit" method="post" enctype="multipart/form-data" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
	<input type="hidden" name="action" value="bm_submit_listing">
	<?php if ( $listing ) : ?>
		<input type="hidden" name="listing_id" value="<?php echo (int) $listing->ID; ?>">
	<?php endif; ?>
	<?php wp_nonce_field( 'bm_submit_listing', 'bm_nonce' ); ?>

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
		<legend><span class="bm-step">1</span> <?php esc_html_e( 'The basics', 'bizmarket' ); ?></legend>
		<p class="bm-fieldset__hint"><?php esc_html_e( "Buyers see this first. You don't need to reveal the business name; describe what makes it attractive.", 'bizmarket' ); ?></p>

		<div class="bm-field">
			<label for="bm-title"><?php esc_html_e( 'Listing headline', 'bizmarket' ); ?> <span class="bm-req" aria-hidden="true">*</span></label>
			<input type="text" id="bm-title" name="bm_title" required minlength="5" maxlength="120" value="<?php echo esc_attr( $title ); ?>" placeholder="<?php esc_attr_e( 'e.g. Profitable Bakery & Café Chain with 3 Outlets in Pune', 'bizmarket' ); ?>">
		</div>

		<div class="bm-field-row">
			<div class="bm-field">
				<label for="bm-industry"><?php esc_html_e( 'Industry', 'bizmarket' ); ?> <span class="bm-req" aria-hidden="true">*</span></label>
				<select id="bm-industry" name="bm_industry" required>
					<option value=""><?php esc_html_e( 'Choose an industry', 'bizmarket' ); ?></option>
					<?php if ( ! is_wp_error( $industries ) ) : ?>
						<?php foreach ( $industries as $term ) : ?>
							<option value="<?php echo (int) $term->term_id; ?>" <?php selected( $industry_id, $term->term_id ); ?>><?php echo esc_html( $term->name ); ?></option>
						<?php endforeach; ?>
					<?php endif; ?>
				</select>
			</div>
			<div class="bm-field">
				<label for="bm-location"><?php esc_html_e( 'City / region', 'bizmarket' ); ?> <span class="bm-req" aria-hidden="true">*</span></label>
				<input type="text" id="bm-location" name="bm_location" required list="bm-location-list" value="<?php echo esc_attr( $location ); ?>" placeholder="<?php esc_attr_e( 'e.g. Pune, Maharashtra', 'bizmarket' ); ?>">
				<?php if ( ! is_wp_error( $locations ) && $locations ) : ?>
					<datalist id="bm-location-list">
						<?php foreach ( $locations as $name ) : ?>
							<option value="<?php echo esc_attr( $name ); ?>"></option>
						<?php endforeach; ?>
					</datalist>
				<?php endif; ?>
			</div>
		</div>

		<div class="bm-field-row">
			<?php
			foreach ( wp_list_filter( $fields, array( 'group' => 'deal' ) ) as $key => $field ) {
				$value = isset( $field_vals[ $key ] ) ? $field_vals[ $key ] : ( $listing ? bm_get( $key, $listing->ID ) : '' );
				bm_render_field( $key, $field, $value );
			}
			?>
		</div>

		<div class="bm-field">
			<label for="bm-summary"><?php esc_html_e( 'Short summary', 'bizmarket' ); ?></label>
			<textarea id="bm-summary" name="bm_summary" rows="2" maxlength="300" placeholder="<?php esc_attr_e( 'One or two sentences shown on search results.', 'bizmarket' ); ?>"><?php echo esc_textarea( $summary ); ?></textarea>
		</div>

		<div class="bm-field">
			<label for="bm-description"><?php esc_html_e( 'Full description', 'bizmarket' ); ?> <span class="bm-req" aria-hidden="true">*</span></label>
			<textarea id="bm-description" name="bm_description" rows="8" required minlength="40" placeholder="<?php esc_attr_e( 'History, products & services, customers, competitive advantages, growth opportunities…', 'bizmarket' ); ?>"><?php echo esc_textarea( $description ); ?></textarea>
		</div>
	</fieldset>

	<fieldset class="bm-fieldset">
		<legend><span class="bm-step">2</span> <?php esc_html_e( 'Financials', 'bizmarket' ); ?></legend>
		<p class="bm-fieldset__hint"><?php esc_html_e( 'Use figures from your most recent full year. Leave a field empty to show "Not disclosed".', 'bizmarket' ); ?></p>
		<div class="bm-grid-fields">
			<?php
			foreach ( wp_list_filter( $fields, array( 'group' => 'financials' ) ) as $key => $field ) {
				$value = isset( $field_vals[ $key ] ) ? $field_vals[ $key ] : ( $listing ? bm_get( $key, $listing->ID ) : '' );
				bm_render_field( $key, $field, $value );
			}
			?>
		</div>
	</fieldset>

	<fieldset class="bm-fieldset">
		<legend><span class="bm-step">3</span> <?php esc_html_e( 'Business details', 'bizmarket' ); ?></legend>
		<div class="bm-grid-fields">
			<?php
			$checks = array();
			foreach ( wp_list_filter( $fields, array( 'group' => 'details' ) ) as $key => $field ) {
				$value = isset( $field_vals[ $key ] ) ? $field_vals[ $key ] : ( $listing ? bm_get( $key, $listing->ID ) : '' );
				if ( 'bool' === $field['type'] ) {
					$checks[ $key ] = array( $field, $value );
					continue;
				}
				bm_render_field( $key, $field, $value );
			}
			?>
		</div>
		<div class="bm-checks">
			<?php
			foreach ( $checks as $key => $check ) {
				bm_render_field( $key, $check[0], $check[1] );
			}
			?>
		</div>
	</fieldset>

	<fieldset class="bm-fieldset">
		<legend><span class="bm-step">4</span> <?php esc_html_e( 'Photo', 'bizmarket' ); ?></legend>
		<?php if ( $listing && has_post_thumbnail( $listing ) ) : ?>
			<div class="bm-current-photo"><?php echo get_the_post_thumbnail( $listing, 'medium' ); ?></div>
		<?php endif; ?>
		<div class="bm-field">
			<label for="bm-image"><?php echo $listing && has_post_thumbnail( $listing ) ? esc_html__( 'Replace photo', 'bizmarket' ) : esc_html__( 'Cover photo', 'bizmarket' ); ?></label>
			<input type="file" id="bm-image" name="bm_image" accept="image/jpeg,image/png,image/webp">
			<p class="bm-help"><?php esc_html_e( 'JPG, PNG or WebP up to 5 MB. Avoid photos that reveal the business name if you want to stay confidential.', 'bizmarket' ); ?></p>
		</div>
	</fieldset>

	<div class="bm-submit__footer">
		<p class="bm-help">
			<?php
			echo bm_setting( 'require_approval', 1 ) && ! current_user_can( 'publish_posts' )
				? esc_html__( 'Our team reviews every listing before it goes live, usually within one business day.', 'bizmarket' )
				: esc_html__( 'Your listing will be published immediately.', 'bizmarket' );
			?>
		</p>
		<button type="submit" class="bm-button bm-button--lg"><?php echo $listing ? esc_html__( 'Save changes', 'bizmarket' ) : esc_html__( 'Submit listing', 'bizmarket' ); ?></button>
	</div>
</form>

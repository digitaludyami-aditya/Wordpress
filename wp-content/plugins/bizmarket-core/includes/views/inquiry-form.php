<?php
/**
 * Buyer inquiry form.
 *
 * @package BizMarket
 * @var int     $listing_id
 * @var WP_User $user
 */

defined( 'ABSPATH' ) || exit;

$is_buyer_request = 'buyer_request' === get_post_type( $listing_id );
$capital_options  = array( '' => $is_buyer_request ? __( 'Approximate deal size', 'bizmarket' ) : __( 'Select a range', 'bizmarket' ) );
$steps            = array_keys( bm_amount_steps( 'price' ) );
$prev             = 0;
foreach ( array( $steps[0], $steps[2], $steps[3], $steps[5], $steps[7] ) as $step ) {
	$label                     = $prev ? bm_money( $prev, true ) . ' – ' . bm_money( $step, true ) : sprintf( /* translators: %s: amount */ __( 'Under %s', 'bizmarket' ), bm_money( $step, true ) );
	$capital_options[ $label ] = $label;
	$prev                      = $step;
}
/* translators: %s: amount */
$over                     = sprintf( __( 'Over %s', 'bizmarket' ), bm_money( $prev, true ) );
$capital_options[ $over ] = $over;

$default_message = $is_buyer_request
	? __( 'I own a business that may match what you are looking for. I would be happy to share more details.', 'bizmarket' )
	: __( "I'm interested in this business and would like to learn more. Please share additional details.", 'bizmarket' );
?>
<form class="bm-form bm-inquiry" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
	<input type="hidden" name="action" value="bm_send_inquiry">
	<input type="hidden" name="listing_id" value="<?php echo (int) $listing_id; ?>">
	<?php wp_nonce_field( 'bm_inquiry_' . $listing_id, 'bm_nonce' ); ?>

	<div class="bm-hp" aria-hidden="true">
		<label for="bm-website"><?php esc_html_e( 'Leave this field empty', 'bizmarket' ); ?></label>
		<input type="text" id="bm-website" name="bm_website" tabindex="-1" autocomplete="off">
	</div>

	<div class="bm-field">
		<label for="bm-name"><?php esc_html_e( 'Full name', 'bizmarket' ); ?> <span class="bm-req" aria-hidden="true">*</span></label>
		<input type="text" id="bm-name" name="bm_name" required autocomplete="name" value="<?php echo esc_attr( $user->exists() ? $user->display_name : '' ); ?>">
	</div>
	<div class="bm-field">
		<label for="bm-email"><?php esc_html_e( 'Email', 'bizmarket' ); ?> <span class="bm-req" aria-hidden="true">*</span></label>
		<input type="email" id="bm-email" name="bm_email" required autocomplete="email" value="<?php echo esc_attr( $user->exists() ? $user->user_email : '' ); ?>">
	</div>
	<div class="bm-field-row">
		<div class="bm-field">
			<label for="bm-phone"><?php esc_html_e( 'Phone', 'bizmarket' ); ?></label>
			<input type="tel" id="bm-phone" name="bm_phone" autocomplete="tel">
		</div>
		<div class="bm-field">
			<label for="bm-capital"><?php echo $is_buyer_request ? esc_html__( 'Asking price', 'bizmarket' ) : esc_html__( 'Capital available', 'bizmarket' ); ?></label>
			<select id="bm-capital" name="bm_capital">
				<?php foreach ( $capital_options as $value => $label ) : ?>
					<option value="<?php echo esc_attr( $value ); ?>"><?php echo esc_html( $label ); ?></option>
				<?php endforeach; ?>
			</select>
		</div>
	</div>
	<div class="bm-field">
		<label for="bm-message"><?php esc_html_e( 'Message', 'bizmarket' ); ?> <span class="bm-req" aria-hidden="true">*</span></label>
		<textarea id="bm-message" name="bm_message" rows="4" required minlength="10"><?php echo esc_textarea( $default_message ); ?></textarea>
	</div>
	<label class="bm-check">
		<input type="checkbox" name="bm_confidential" value="1" required>
		<span><?php esc_html_e( 'I agree to keep all information shared with me confidential (NDA).', 'bizmarket' ); ?></span>
	</label>
	<button type="submit" class="bm-button bm-button--block"><?php echo $is_buyer_request ? esc_html__( 'Contact this buyer', 'bizmarket' ) : esc_html__( 'Send expression of interest', 'bizmarket' ); ?></button>
</form>

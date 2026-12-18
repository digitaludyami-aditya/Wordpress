<?php
/**
 * "Talk to an advisor" form.
 *
 * @package BizMarket
 */

defined( 'ABSPATH' ) || exit;

$user = wp_get_current_user();
?>
<form id="advisor" class="bm-form bm-advisor" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
	<?php bm_notice(); ?>
	<input type="hidden" name="action" value="bm_advisor_request">
	<?php wp_nonce_field( 'bm_advisor_request', 'bm_nonce' ); ?>
	<div class="bm-hp" aria-hidden="true">
		<label for="bm-adv-website"><?php esc_html_e( 'Leave this field empty', 'bizmarket' ); ?></label>
		<input type="text" id="bm-adv-website" name="bm_website" tabindex="-1" autocomplete="off">
	</div>
	<div class="bm-field-row">
		<div class="bm-field">
			<label for="bm-adv-name"><?php esc_html_e( 'Full name', 'bizmarket' ); ?> <span class="bm-req" aria-hidden="true">*</span></label>
			<input type="text" id="bm-adv-name" name="bm_name" required autocomplete="name" value="<?php echo esc_attr( $user->exists() ? $user->display_name : '' ); ?>">
		</div>
		<div class="bm-field">
			<label for="bm-adv-phone"><?php esc_html_e( 'Phone / WhatsApp', 'bizmarket' ); ?></label>
			<input type="tel" id="bm-adv-phone" name="bm_phone" autocomplete="tel" placeholder="+91">
		</div>
	</div>
	<div class="bm-field-row">
		<div class="bm-field">
			<label for="bm-adv-email"><?php esc_html_e( 'Email', 'bizmarket' ); ?> <span class="bm-req" aria-hidden="true">*</span></label>
			<input type="email" id="bm-adv-email" name="bm_email" required autocomplete="email" value="<?php echo esc_attr( $user->exists() ? $user->user_email : '' ); ?>">
		</div>
		<div class="bm-field">
			<label for="bm-adv-interest"><?php esc_html_e( 'I need help with', 'bizmarket' ); ?></label>
			<select id="bm-adv-interest" name="bm_interest">
				<?php foreach ( bm_advisor_interests() as $key => $label ) : ?>
					<option value="<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></option>
				<?php endforeach; ?>
			</select>
		</div>
	</div>
	<div class="bm-field">
		<label for="bm-adv-message"><?php esc_html_e( 'Tell us a little about your situation', 'bizmarket' ); ?> <span class="bm-req" aria-hidden="true">*</span></label>
		<textarea id="bm-adv-message" name="bm_message" rows="4" required minlength="10"></textarea>
	</div>
	<button type="submit" class="bm-button bm-button--block"><?php esc_html_e( 'Request a call back', 'bizmarket' ); ?></button>
	<p class="bm-help"><?php esc_html_e( 'Free, confidential and no obligation. We usually respond within one business day.', 'bizmarket' ); ?></p>
</form>

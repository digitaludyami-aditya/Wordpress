<?php
/**
 * Lead / call-back form.
 *
 * @package SettleYLyf
 * @var array $atts type, title, intro, button, listing, fields, redirect, extra.
 */

defined( 'ABSPATH' ) || exit;

static $syl_lead_form_n = 0;
++$syl_lead_form_n;
$uid    = 'syl-lf' . $syl_lead_form_n;
$user   = wp_get_current_user();
$logged = $user->exists();
?>
<div class="syl syl-lead-form">
	<?php echo syl_notice_html(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
	<?php if ( $atts['title'] ) : ?>
		<h3><?php echo esc_html( $atts['title'] ); ?></h3>
	<?php endif; ?>
	<?php if ( $atts['intro'] ) : ?>
		<p><?php echo esc_html( $atts['intro'] ); ?></p>
	<?php endif; ?>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="syl-form">
		<?php echo syl_form_hidden( 'syl_lead' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
		<input type="hidden" name="syl_type" value="<?php echo esc_attr( $atts['type'] ); ?>">
		<?php if ( $atts['listing'] ) : ?>
			<input type="hidden" name="syl_listing" value="<?php echo (int) $atts['listing']; ?>">
		<?php endif; ?>
		<?php if ( $atts['redirect'] ) : ?>
			<input type="hidden" name="syl_redirect" value="<?php echo esc_url( $atts['redirect'] ); ?>">
		<?php endif; ?>
		<?php foreach ( (array) $atts['extra'] as $key => $value ) : ?>
			<input type="hidden" name="syl_extra[<?php echo esc_attr( $key ); ?>]" value="<?php echo esc_attr( $value ); ?>">
		<?php endforeach; ?>
		<?php if ( ! $logged ) : ?>
			<div class="syl-field"><label for="<?php echo esc_attr( $uid ); ?>-name"><?php esc_html_e( 'Your name', 'settle-y-lyf' ); ?> <span class="syl-req">*</span></label><input type="text" id="<?php echo esc_attr( $uid ); ?>-name" name="syl_name" required autocomplete="name" maxlength="100"></div>
			<div class="syl-field"><label for="<?php echo esc_attr( $uid ); ?>-phone"><?php esc_html_e( 'Mobile number', 'settle-y-lyf' ); ?> <span class="syl-req">*</span></label><input id="<?php echo esc_attr( $uid ); ?>-phone" type="tel" name="syl_phone" required autocomplete="tel" inputmode="tel" placeholder="+91"></div>
			<div class="syl-field"><label for="<?php echo esc_attr( $uid ); ?>-email"><?php esc_html_e( 'Email', 'settle-y-lyf' ); ?></label><input id="<?php echo esc_attr( $uid ); ?>-email" type="email" name="syl_email" autocomplete="email"></div>
		<?php endif; ?>
		<?php if ( in_array( 'city', $atts['fields'], true ) && ! $logged ) : ?>
			<div class="syl-field"><label for="<?php echo esc_attr( $uid ); ?>-city"><?php esc_html_e( 'City', 'settle-y-lyf' ); ?></label><input type="text" id="<?php echo esc_attr( $uid ); ?>-city" name="syl_city" autocomplete="address-level2" maxlength="80"></div>
		<?php endif; ?>
		<?php if ( in_array( 'message', $atts['fields'], true ) ) : ?>
			<div class="syl-field"><label for="<?php echo esc_attr( $uid ); ?>-msg"><?php echo 'listing_enquiry' === $atts['type'] ? esc_html__( 'Message (optional)', 'settle-y-lyf' ) : esc_html__( 'How can we help?', 'settle-y-lyf' ); ?></label><textarea id="<?php echo esc_attr( $uid ); ?>-msg" name="syl_message" rows="3" maxlength="2000"></textarea></div>
		<?php endif; ?>
		<?php if ( $logged ) : ?>
			<input type="hidden" name="syl_consent[privacy]" value="1">
			<p class="syl-small"><?php echo esc_html( sprintf( /* translators: 1: name, 2: phone */ __( 'We will contact %1$s on %2$s.', 'settle-y-lyf' ), syl_user_name( $user->ID ), syl_user_phone( $user->ID ) ? syl_user_phone( $user->ID ) : $user->user_email ) ); ?></p>
		<?php else : ?>
			<?php echo syl_consent_fields(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
		<?php endif; ?>
		<button type="submit" class="syl-btn syl-btn--accent"><?php echo esc_html( $atts['button'] ); ?></button>
	</form>
</div>

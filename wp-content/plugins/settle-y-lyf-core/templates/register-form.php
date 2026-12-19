<?php
/**
 * Sign-up: pick a role, enter details, consents. Role fields appear for the chosen role.
 * If an OTP sign-up shortcode is configured, that plugin's form is shown instead of the
 * email-and-password fields, and the role is chosen right after (onboarding).
 *
 * @package SettleYLyf
 * @var string $role Preselected role.
 */

defined( 'ABSPATH' ) || exit;

$old      = syl_old_input();
$account  = isset( $old['name'] ) ? $old : array();
$social   = trim( (string) syl_setting( 'social_shortcode' ) );
$otp      = trim( (string) syl_setting( 'signup_shortcode' ) );
$redirect = syl_redirect_target( '' );
$texts    = array(
	'syl_seller'  => __( 'Sell my business or raise investment', 'settle-y-lyf' ),
	'syl_buyer'   => __( 'Buy a business or invest', 'settle-y-lyf' ),
	'syl_founder' => __( 'Start or run a company (registration, compliance)', 'settle-y-lyf' ),
	'syl_partner' => __( 'Work with you as a CA, CS, lawyer, valuer or broker', 'settle-y-lyf' ),
);
?>
<div class="syl syl-auth syl-auth--wide syl-card">
	<h2><?php esc_html_e( 'Create your free account', 'settle-y-lyf' ); ?></h2>
	<?php echo syl_notice_html(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
	<?php echo syl_form_error_html(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>

	<?php if ( $otp ) : ?>
		<p><?php esc_html_e( 'Sign up with your mobile number. You will choose what you want to do right after.', 'settle-y-lyf' ); ?></p>
		<div class="syl-otp"><?php echo do_shortcode( $otp ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- configured plugin shortcode. ?></div>
		<?php if ( $social ) : ?>
			<p class="syl-or"><span><?php esc_html_e( 'or', 'settle-y-lyf' ); ?></span></p>
			<div class="syl-social"><?php echo do_shortcode( $social ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
		<?php endif; ?>
	<?php else : ?>
		<?php if ( $social ) : ?>
			<div class="syl-social"><?php echo do_shortcode( $social ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
			<p class="syl-or"><span><?php esc_html_e( 'or sign up with email', 'settle-y-lyf' ); ?></span></p>
		<?php endif; ?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="syl-form" enctype="multipart/form-data" data-syl-roles>
			<?php echo syl_form_hidden( 'syl_register' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			<?php if ( $redirect ) : ?>
				<input type="hidden" name="redirect_to" value="<?php echo esc_attr( rawurlencode( $redirect ) ); ?>">
			<?php endif; ?>

			<fieldset class="syl-role-pick">
				<legend><?php esc_html_e( 'I want to…', 'settle-y-lyf' ); ?> <span class="syl-req">*</span></legend>
				<?php foreach ( syl_member_roles() as $key => $label ) : ?>
					<label class="syl-role-option">
						<input type="radio" name="syl_role" value="<?php echo esc_attr( $key ); ?>" required <?php checked( $role, $key ); ?>>
						<span><strong><?php echo esc_html( $label ); ?></strong><small><?php echo esc_html( $texts[ $key ] ); ?></small></span>
					</label>
				<?php endforeach; ?>
			</fieldset>

			<div class="syl-cols">
				<?php foreach ( syl_account_fields() as $key => $def ) : ?>
					<?php echo syl_field_html( $key, $def, 'password' === $key ? '' : ( isset( $account[ $key ] ) ? $account[ $key ] : null ), 'syl_account' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<?php endforeach; ?>
			</div>

			<?php foreach ( array( 'syl_buyer', 'syl_founder', 'syl_partner' ) as $profile_role ) : ?>
				<?php $fields = syl_profile_fields( $profile_role ); ?>
				<fieldset class="syl-role-fields" data-role="<?php echo esc_attr( $profile_role ); ?>">
					<legend><?php echo esc_html( syl_member_roles()[ $profile_role ] ); ?></legend>
					<div class="syl-cols">
						<?php foreach ( $fields as $key => $def ) : ?>
							<?php
							$def['required'] = false; // Checked on the dashboard; keeps sign-up short.
							echo syl_field_html( $key, $def, null, 'syl_profile[' . $profile_role . ']' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
							?>
						<?php endforeach; ?>
					</div>
				</fieldset>
			<?php endforeach; ?>
			<p class="syl-role-note" data-role-note="syl_seller"><?php esc_html_e( 'Next you will describe your business. It stays anonymous until you approve a buyer.', 'settle-y-lyf' ); ?></p>

			<?php echo syl_consent_fields(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			<button type="submit" class="syl-btn syl-btn--accent syl-btn--block"><?php esc_html_e( 'Create account', 'settle-y-lyf' ); ?></button>
		</form>
	<?php endif; ?>
	<p class="syl-small"><?php esc_html_e( 'Already have an account?', 'settle-y-lyf' ); ?> <a href="<?php echo esc_url( syl_login_url( $redirect ? $redirect : syl_dashboard_url() ) ); ?>"><?php esc_html_e( 'Log in', 'settle-y-lyf' ); ?></a></p>
</div>

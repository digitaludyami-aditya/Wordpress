<?php
/**
 * Onboarding for accounts made by an OTP, Google or WooCommerce plugin: pick a role and complete the profile.
 *
 * @package SettleYLyf
 * @var int $user_id
 */

defined( 'ABSPATH' ) || exit;

$user = get_userdata( $user_id );
?>
<div class="syl syl-auth syl-auth--wide syl-card">
	<h2><?php echo esc_html( sprintf( /* translators: %s: name */ __( 'Welcome, %s', 'settle-y-lyf' ), syl_user_name( $user_id ) ) ); ?></h2>
	<p><?php esc_html_e( 'Tell us what you want to do so we can assign the right advisor.', 'settle-y-lyf' ); ?></p>
	<?php echo syl_form_error_html(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="syl-form" enctype="multipart/form-data" data-syl-roles>
		<?php wp_nonce_field( 'syl_profile', '_syl_nonce' ); ?>
		<input type="hidden" name="action" value="syl_profile">
		<fieldset class="syl-role-pick">
			<legend><?php esc_html_e( 'I want to…', 'settle-y-lyf' ); ?> <span class="syl-req">*</span></legend>
			<?php foreach ( syl_member_roles() as $key => $label ) : ?>
				<label class="syl-role-option"><input type="radio" name="syl_role" value="<?php echo esc_attr( $key ); ?>" required> <span><strong><?php echo esc_html( $label ); ?></strong></span></label>
			<?php endforeach; ?>
		</fieldset>
		<div class="syl-cols">
			<?php
			$fields = syl_account_fields();
			echo syl_field_html( 'name', $fields['name'], syl_user_name( $user_id ), 'syl_account' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			echo syl_field_html( 'phone', $fields['phone'], syl_user_phone( $user_id ), 'syl_account' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			echo syl_field_html( 'city', $fields['city'], get_user_meta( $user_id, 'syl_city', true ), 'syl_account' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			?>
		</div>
		<?php foreach ( array( 'syl_buyer', 'syl_founder', 'syl_partner' ) as $profile_role ) : ?>
			<fieldset class="syl-role-fields" data-role="<?php echo esc_attr( $profile_role ); ?>">
				<legend><?php echo esc_html( syl_member_roles()[ $profile_role ] ); ?></legend>
				<div class="syl-cols">
					<?php foreach ( syl_profile_fields( $profile_role ) as $key => $def ) : ?>
						<?php
						$def['required'] = false;
						echo syl_field_html( $key, $def, null, 'syl_profile[' . $profile_role . ']' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
						?>
					<?php endforeach; ?>
				</div>
			</fieldset>
		<?php endforeach; ?>
		<?php echo syl_consent_fields( ! syl_has_consent( $user_id, 'privacy' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
		<button type="submit" class="syl-btn syl-btn--accent syl-btn--block"><?php esc_html_e( 'Continue', 'settle-y-lyf' ); ?></button>
	</form>
</div>

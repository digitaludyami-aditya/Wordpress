<?php
/**
 * Profile: account details, each role's fields, add another profile.
 *
 * @package SettleYLyf
 * @var int $user_id
 */

defined( 'ABSPATH' ) || exit;

$user    = get_userdata( $user_id );
$roles   = syl_user_member_roles( $user_id );
$all     = syl_member_roles();
$missing = array_diff_key( $all, array_flip( $roles ) );
$fields  = syl_account_fields();
$advisor = syl_advisor_details( syl_user_advisor( $user_id ) );
$value   = function ( $key, $def ) use ( $user_id ) {
	$v = syl_profile_value( $user_id, $key );
	return ( '' === $v || false === $v ) && in_array( $def['type'], array( 'checkboxes' ), true ) ? array() : $v;
};
?>
<h2><?php esc_html_e( 'Profile', 'settle-y-lyf' ); ?></h2>
<?php if ( ! syl_is_staff( $user_id ) ) : ?>
	<div class="syl-card syl-advisor">
		<p><?php echo esc_html( sprintf( /* translators: %s: name */ __( 'Your advisor: %s', 'settle-y-lyf' ), $advisor['name'] ) ); ?></p>
		<?php if ( $advisor['whatsapp_link'] ) : ?>
			<a class="syl-btn syl-btn--small" href="<?php echo esc_url( $advisor['whatsapp_link'] ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'WhatsApp', 'settle-y-lyf' ); ?></a>
		<?php endif; ?>
		<?php if ( $advisor['email'] ) : ?>
			<a class="syl-btn syl-btn--small syl-btn--ghost" href="mailto:<?php echo esc_attr( $advisor['email'] ); ?>"><?php esc_html_e( 'Email', 'settle-y-lyf' ); ?></a>
		<?php endif; ?>
	</div>
<?php endif; ?>

<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="syl-form syl-card" enctype="multipart/form-data">
	<?php wp_nonce_field( 'syl_profile', '_syl_nonce' ); ?>
	<input type="hidden" name="action" value="syl_profile">
	<h3><?php esc_html_e( 'Your details', 'settle-y-lyf' ); ?></h3>
	<div class="syl-cols">
		<?php
		echo syl_field_html( 'name', $fields['name'], syl_user_name( $user_id ), 'syl_account' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		echo syl_field_html( 'phone', $fields['phone'], syl_user_phone( $user_id ), 'syl_account' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		echo syl_field_html( 'city', $fields['city'], get_user_meta( $user_id, 'syl_city', true ), 'syl_account' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		?>
		<div class="syl-field"><label for="syl-email-ro"><?php esc_html_e( 'Email', 'settle-y-lyf' ); ?></label><input id="syl-email-ro" type="email" value="<?php echo esc_attr( $user->user_email ); ?>" readonly><small class="syl-help"><?php esc_html_e( 'To change your email, ask your advisor.', 'settle-y-lyf' ); ?></small></div>
	</div>
	<?php foreach ( $roles as $role ) : ?>
		<?php $role_fields = syl_profile_fields( $role ); ?>
		<?php if ( ! $role_fields ) { continue; } ?>
		<fieldset class="syl-role-fields is-open">
			<legend><?php echo esc_html( $all[ $role ] ); ?></legend>
			<div class="syl-cols">
				<?php foreach ( $role_fields as $key => $def ) : ?>
					<?php
					$def['required'] = false;
					echo syl_field_html( $key, $def, 'file' === $def['type'] ? null : $value( $key, $def ), 'syl_profile[' . $role . ']' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
					?>
				<?php endforeach; ?>
			</div>
		</fieldset>
	<?php endforeach; ?>
	<button type="submit" class="syl-btn"><?php esc_html_e( 'Save profile', 'settle-y-lyf' ); ?></button>
	<p class="syl-small"><a href="<?php echo esc_url( wp_lostpassword_url( syl_dashboard_url( 'profile' ) ) ); ?>"><?php esc_html_e( 'Change password', 'settle-y-lyf' ); ?></a></p>
</form>

<?php if ( $missing && ! syl_is_staff( $user_id ) ) : ?>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="syl-form syl-card" id="syl-add-role" enctype="multipart/form-data" data-syl-roles>
		<?php wp_nonce_field( 'syl_profile', '_syl_nonce' ); ?>
		<input type="hidden" name="action" value="syl_profile">
		<h3><?php esc_html_e( 'Add a profile', 'settle-y-lyf' ); ?></h3>
		<p class="syl-small"><?php esc_html_e( 'One account can sell, buy, start a company and partner with us.', 'settle-y-lyf' ); ?></p>
		<fieldset class="syl-role-pick">
			<legend class="screen-reader-text"><?php esc_html_e( 'I also want to…', 'settle-y-lyf' ); ?></legend>
			<?php foreach ( $missing as $key => $label ) : ?>
				<label class="syl-role-option"><input type="radio" name="syl_role" value="<?php echo esc_attr( $key ); ?>" required> <span><strong><?php echo esc_html( $label ); ?></strong></span></label>
			<?php endforeach; ?>
		</fieldset>
		<?php foreach ( array_keys( $missing ) as $role ) : ?>
			<?php $role_fields = syl_profile_fields( $role ); ?>
			<?php if ( ! $role_fields ) { continue; } ?>
			<fieldset class="syl-role-fields" data-role="<?php echo esc_attr( $role ); ?>">
				<legend><?php echo esc_html( $all[ $role ] ); ?></legend>
				<div class="syl-cols">
					<?php foreach ( $role_fields as $key => $def ) : ?>
						<?php
						$def['required'] = false;
						echo syl_field_html( $key, $def, null, 'syl_profile[' . $role . ']' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
						?>
					<?php endforeach; ?>
				</div>
			</fieldset>
		<?php endforeach; ?>
		<button type="submit" class="syl-btn syl-btn--accent"><?php esc_html_e( 'Add profile', 'settle-y-lyf' ); ?></button>
	</form>
<?php endif; ?>

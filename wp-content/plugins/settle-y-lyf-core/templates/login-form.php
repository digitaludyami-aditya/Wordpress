<?php
/**
 * Log-in form.
 *
 * @package SettleYLyf
 * @var string $redirect
 * @var string $intro
 */

defined( 'ABSPATH' ) || exit;

$old    = syl_old_input();
$social = trim( (string) syl_setting( 'social_shortcode' ) );
?>
<div class="syl syl-auth syl-card">
	<h2><?php esc_html_e( 'Log in', 'settle-y-lyf' ); ?></h2>
	<?php if ( ! empty( $intro ) ) : ?>
		<p><?php echo esc_html( $intro ); ?></p>
	<?php endif; ?>
	<?php echo syl_notice_html(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
	<?php echo syl_form_error_html(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
	<?php if ( $social ) : ?>
		<div class="syl-social"><?php echo do_shortcode( $social ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- shortcode output from a configured plugin. ?></div>
		<p class="syl-or"><span><?php esc_html_e( 'or', 'settle-y-lyf' ); ?></span></p>
	<?php endif; ?>
	<?php do_action( 'syl_login_form_before' ); ?>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="syl-form">
		<?php wp_nonce_field( 'syl_login', '_syl_nonce' ); ?>
		<input type="hidden" name="action" value="syl_login">
		<input type="hidden" name="redirect_to" value="<?php echo esc_attr( rawurlencode( $redirect ) ); ?>">
		<div class="syl-field"><label for="syl-log"><?php esc_html_e( 'Email', 'settle-y-lyf' ); ?></label><input id="syl-log" name="log" type="text" autocomplete="username" required value="<?php echo esc_attr( isset( $old['log'] ) ? $old['log'] : '' ); ?>"></div>
		<div class="syl-field"><label for="syl-pwd"><?php esc_html_e( 'Password', 'settle-y-lyf' ); ?></label><input id="syl-pwd" name="pwd" type="password" autocomplete="current-password" required></div>
		<label class="syl-check"><input type="checkbox" name="rememberme" value="1" checked> <?php esc_html_e( 'Keep me logged in', 'settle-y-lyf' ); ?></label>
		<button type="submit" class="syl-btn syl-btn--block"><?php esc_html_e( 'Log in', 'settle-y-lyf' ); ?></button>
	</form>
	<p class="syl-small"><a href="<?php echo esc_url( wp_lostpassword_url( syl_login_url( $redirect ) ) ); ?>"><?php esc_html_e( 'Forgot your password?', 'settle-y-lyf' ); ?></a> · <a href="<?php echo esc_url( syl_register_url( $redirect ) ); ?>"><?php esc_html_e( 'Create an account', 'settle-y-lyf' ); ?></a></p>
</div>

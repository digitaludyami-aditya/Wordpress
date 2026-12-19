<?php
/**
 * Buyer: read and sign the NDA.
 *
 * @package SettleYLyf
 * @var int $user_id
 */

defined( 'ABSPATH' ) || exit;

// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- view routing.
$nda = syl_get_nda( isset( $_GET['nda'] ) ? absint( $_GET['nda'] ) : 0 );
if ( ! $nda || (int) $nda->buyer_id !== (int) $user_id ) {
	echo '<div class="syl-notice syl-notice--error">' . esc_html__( 'You do not have access to that.', 'settle-y-lyf' ) . '</div>';
	return;
}
if ( 'signed' === $nda->status ) {
	echo '<div class="syl-notice syl-notice--success">' . esc_html__( 'You have already signed this NDA.', 'settle-y-lyf' ) . ' <a href="' . esc_url( syl_dashboard_url( 'dealroom', array( 'nda' => $nda->id ) ) ) . '">' . esc_html__( 'Open the deal room', 'settle-y-lyf' ) . '</a></div>';
	return;
}
if ( 'approved' !== $nda->status ) {
	echo '<div class="syl-notice syl-notice--info">' . esc_html( syl_nda_statuses()[ $nda->status ] ) . '</div>';
	return;
}
$text = syl_nda_text( $nda->listing_id, $nda->buyer_id );
?>
<h2><?php esc_html_e( 'Non-disclosure agreement', 'settle-y-lyf' ); ?></h2>
<p><?php echo esc_html( syl_listing_ref( $nda->listing_id ) . ' · ' . get_the_title( $nda->listing_id ) ); ?></p>
<div class="syl-card syl-nda-text" tabindex="0"><?php echo wp_kses_post( wpautop( esc_html( $text ) ) ); ?></div>
<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="syl-form syl-card">
	<?php wp_nonce_field( 'syl_nda_sign', '_syl_nonce' ); ?>
	<input type="hidden" name="action" value="syl_nda_sign">
	<input type="hidden" name="syl_nda_id" value="<?php echo (int) $nda->id; ?>">
	<input type="hidden" name="syl_nda_hash" value="<?php echo esc_attr( hash( 'sha256', $text ) ); ?>">
	<div class="syl-field">
		<label for="syl-signed-name"><?php esc_html_e( 'Type your full name to sign', 'settle-y-lyf' ); ?> <span class="syl-req">*</span></label>
		<input type="text" id="syl-signed-name" name="syl_signed_name" required minlength="3" maxlength="120" autocomplete="name" value="<?php echo esc_attr( syl_user_name( $user_id ) ); ?>">
	</div>
	<label class="syl-check"><input type="checkbox" name="syl_agree" value="1" required> <?php esc_html_e( 'I have read this agreement and I agree to be bound by it.', 'settle-y-lyf' ); ?></label>
	<p class="syl-small"><?php echo esc_html( sprintf( /* translators: %s: IP */ __( 'We record the date, time, your IP address (%s) and browser with your signature. You get a copy by email.', 'settle-y-lyf' ), syl_client_ip() ) ); ?></p>
	<button type="submit" class="syl-btn syl-btn--accent"><?php esc_html_e( 'I agree and sign', 'settle-y-lyf' ); ?></button>
</form>

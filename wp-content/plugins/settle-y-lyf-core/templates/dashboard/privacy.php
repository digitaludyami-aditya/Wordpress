<?php
/**
 * Privacy (DPDP): consents, export, erasure.
 *
 * @package SettleYLyf
 * @var int $user_id
 */

defined( 'ABSPATH' ) || exit;

$consents = (array) get_user_meta( $user_id, 'syl_consents', true );
$officer  = syl_setting( 'grievance_officer' );
?>
<h2><?php esc_html_e( 'Privacy and consent', 'settle-y-lyf' ); ?></h2>

<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="syl-form syl-card">
	<?php wp_nonce_field( 'syl_consents', '_syl_nonce' ); ?>
	<input type="hidden" name="action" value="syl_consents">
	<h3><?php esc_html_e( 'How we may contact you', 'settle-y-lyf' ); ?></h3>
	<?php if ( ! empty( $consents['privacy'] ) ) : ?>
		<p class="syl-small"><?php echo esc_html( sprintf( /* translators: %s: date */ __( 'You accepted the privacy policy on %s.', 'settle-y-lyf' ), wp_date( get_option( 'date_format' ), strtotime( $consents['privacy'] ) ) ) ); ?></p>
	<?php endif; ?>
	<label class="syl-check"><input type="checkbox" name="syl_consent[whatsapp]" value="1" <?php checked( ! empty( $consents['whatsapp'] ) ); ?>> <?php esc_html_e( 'Updates on WhatsApp and SMS', 'settle-y-lyf' ); ?></label>
	<label class="syl-check"><input type="checkbox" name="syl_consent[marketing]" value="1" <?php checked( ! empty( $consents['marketing'] ) ); ?>> <?php esc_html_e( 'Emails about new businesses for sale and offers', 'settle-y-lyf' ); ?></label>
	<p class="syl-small"><?php esc_html_e( 'Messages about your own deals, NDAs and payments are always sent.', 'settle-y-lyf' ); ?></p>
	<button type="submit" class="syl-btn"><?php esc_html_e( 'Save choices', 'settle-y-lyf' ); ?></button>
</form>

<section class="syl-card">
	<h3><?php esc_html_e( 'Your data', 'settle-y-lyf' ); ?></h3>
	<p><?php esc_html_e( 'Get a copy of the personal data we hold about you. We email you a link to confirm, then send the file.', 'settle-y-lyf' ); ?></p>
	<?php echo syl_button_form( 'syl_export_request', array(), __( 'Request my data', 'settle-y-lyf' ), 'syl-btn syl-btn--small syl-btn--ghost' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
	<p><?php esc_html_e( 'Delete your account and personal data. Records we must keep by law (invoices, signed NDAs) are kept for the legal period and then deleted.', 'settle-y-lyf' ); ?></p>
	<?php echo syl_button_form( 'syl_erase_request', array(), __( 'Delete my account', 'settle-y-lyf' ), 'syl-btn syl-btn--small syl-btn--danger', __( 'We will email you a link to confirm. Continue?', 'settle-y-lyf' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
</section>

<?php if ( $officer ) : ?>
	<section class="syl-card">
		<h3><?php esc_html_e( 'Grievance officer', 'settle-y-lyf' ); ?></h3>
		<p><?php echo esc_html( $officer ); ?><?php if ( syl_setting( 'grievance_email' ) ) : ?> · <a href="mailto:<?php echo esc_attr( syl_setting( 'grievance_email' ) ); ?>"><?php echo esc_html( syl_setting( 'grievance_email' ) ); ?></a><?php endif; ?></p>
	</section>
<?php endif; ?>

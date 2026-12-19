<?php
/**
 * Seller: edit a listing.
 *
 * @package SettleYLyf
 * @var int $user_id
 */

defined( 'ABSPATH' ) || exit;

// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- view routing.
$listing_id = isset( $_GET['listing'] ) ? absint( $_GET['listing'] ) : 0;
if ( ! $listing_id || 'business_listing' !== get_post_type( $listing_id ) || ! syl_can_manage_listing( $listing_id ) ) {
	echo '<div class="syl-notice syl-notice--error">' . esc_html__( 'You do not have access to that.', 'settle-y-lyf' ) . '</div>';
	return;
}
?>
<h2><?php echo esc_html( sprintf( /* translators: %s: ref */ __( 'Edit listing %s', 'settle-y-lyf' ), syl_listing_ref( $listing_id ) ) ); ?></h2>
<?php
echo syl_render( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	'sell-form.php',
	array(
		'listing_id' => $listing_id,
		'user_id'    => $user_id,
	)
);

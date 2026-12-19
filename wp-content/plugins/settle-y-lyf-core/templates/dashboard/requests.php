<?php
/**
 * Seller: NDA requests on my listings.
 *
 * @package SettleYLyf
 * @var int $user_id
 */

defined( 'ABSPATH' ) || exit;

$ids      = syl_is_staff( $user_id ) && ! syl_seller_listings( $user_id ) ? array() : wp_list_pluck( syl_seller_listings( $user_id ), 'ID' );
$ndas     = $ids ? syl_query_ndas( array( 'listing_id' => array_map( 'intval', $ids ) ), 500 ) : array();
$statuses = syl_nda_statuses();
$order    = array( 'requested' => 0, 'approved' => 1, 'signed' => 2, 'rejected' => 3, 'revoked' => 4 );
usort(
	$ndas,
	function ( $a, $b ) use ( $order ) {
		return $order[ $a->status ] <=> $order[ $b->status ] ?: $b->id <=> $a->id;
	}
);
?>
<h2><?php esc_html_e( 'NDA requests', 'settle-y-lyf' ); ?></h2>
<?php if ( 'staff' === syl_setting( 'nda_approver' ) ) : ?>
	<p class="syl-help"><?php esc_html_e( 'Our team approves requests for you. You will see buyers here once they sign.', 'settle-y-lyf' ); ?></p>
<?php else : ?>
	<p class="syl-help"><?php esc_html_e( 'Approve a buyer to let them sign the NDA. Your business name stays hidden until they sign.', 'settle-y-lyf' ); ?></p>
<?php endif; ?>
<?php if ( ! $ndas ) : ?>
	<div class="syl-card"><p><?php esc_html_e( 'No requests yet. Buyers who ask for details will appear here.', 'settle-y-lyf' ); ?></p></div>
<?php endif; ?>
<?php foreach ( $ndas as $nda ) : ?>
	<article class="syl-card syl-row-card">
		<div class="syl-row-card__main">
			<p class="syl-meta"><?php echo esc_html( syl_listing_ref( $nda->listing_id ) . ' · ' . get_the_title( $nda->listing_id ) ); ?></p>
			<h3><?php echo esc_html( syl_buyer_summary( $nda->buyer_id ) ); ?></h3>
			<?php if ( $nda->message ) : ?>
				<blockquote class="syl-quote"><?php echo esc_html( $nda->message ); ?></blockquote>
			<?php endif; ?>
			<p class="syl-small"><span class="syl-pill syl-pill--<?php echo esc_attr( $nda->status ); ?>"><?php echo esc_html( $statuses[ $nda->status ] ); ?></span> · <?php echo esc_html( syl_date( $nda->requested_at ) ); ?></p>
		</div>
		<div class="syl-row-card__actions">
			<?php if ( syl_can_decide_nda( $nda->listing_id ) ) : ?>
				<?php if ( in_array( $nda->status, array( 'requested', 'rejected' ), true ) ) : ?>
					<?php echo syl_button_form( 'syl_nda_decision', array( 'syl_nda_id' => $nda->id, 'syl_decision' => 'approve' ), __( 'Approve', 'settle-y-lyf' ), 'syl-btn syl-btn--small' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<?php endif; ?>
				<?php if ( in_array( $nda->status, array( 'requested', 'approved' ), true ) ) : ?>
					<?php echo syl_button_form( 'syl_nda_decision', array( 'syl_nda_id' => $nda->id, 'syl_decision' => 'reject' ), __( 'Decline', 'settle-y-lyf' ), 'syl-btn syl-btn--small syl-btn--ghost' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<?php endif; ?>
				<?php if ( 'signed' === $nda->status ) : ?>
					<?php echo syl_button_form( 'syl_nda_decision', array( 'syl_nda_id' => $nda->id, 'syl_decision' => 'revoke' ), __( 'Withdraw access', 'settle-y-lyf' ), 'syl-btn syl-btn--small syl-btn--ghost', __( 'Withdraw this buyer\'s access to the deal room?', 'settle-y-lyf' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<?php endif; ?>
			<?php endif; ?>
			<?php if ( in_array( $nda->status, array( 'signed', 'revoked' ), true ) ) : ?>
				<a class="syl-btn syl-btn--small" href="<?php echo esc_url( syl_dashboard_url( 'dealroom', array( 'nda' => $nda->id ) ) ); ?>"><?php esc_html_e( 'Deal room', 'settle-y-lyf' ); ?></a>
				<a class="syl-link" href="<?php echo esc_url( syl_nda_record_url( $nda->id ) ); ?>"><?php esc_html_e( 'Signed NDA', 'settle-y-lyf' ); ?></a>
			<?php endif; ?>
		</div>
	</article>
<?php endforeach; ?>

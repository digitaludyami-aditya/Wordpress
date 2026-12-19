<?php
/**
 * Deal room: confidential details link, documents, messages, offers, activity.
 *
 * @package SettleYLyf
 * @var int $user_id
 */

defined( 'ABSPATH' ) || exit;

// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- view routing.
$nda  = syl_get_nda( isset( $_GET['nda'] ) ? absint( $_GET['nda'] ) : 0 );
$role = syl_dealroom_role( $nda );
if ( ! $role ) {
	echo '<div class="syl-notice syl-notice--error">' . esc_html__( 'You do not have access to that deal room.', 'settle-y-lyf' ) . '</div>';
	return;
}
$listing_id = (int) $nda->listing_id;
$open       = 'signed' === $nda->status;
$docs       = syl_listing_documents( $listing_id, 'dealroom', (int) $nda->id );
$messages   = syl_messages( $nda->id );
$offers     = syl_offers( $nda->id );
$open_offer = null;
foreach ( $offers as $offer ) {
	if ( 'open' === $offer->status ) {
		$open_offer = $offer;
		break;
	}
}
$side     = 'buyer' === $role ? 'buyer' : 'seller';
$closed   = syl_offer_accepted( $nda->id ) || 'sold' === syl_sale_status( $listing_id );
$labels   = syl_activity_labels();
$statuses = syl_offer_statuses();
if ( 'buyer' === $role && ! get_transient( 'syl_dr_' . $nda->id . '_' . $user_id ) ) {
	set_transient( 'syl_dr_' . $nda->id . '_' . $user_id, 1, HOUR_IN_SECONDS );
	syl_log_activity( $listing_id, 'dealroom_opened', $nda->id );
}
$who = function ( $id ) use ( $nda, $listing_id ) {
	if ( (int) $id === (int) $nda->buyer_id ) {
		return __( 'Buyer', 'settle-y-lyf' );
	}
	if ( (int) $id === syl_listing_seller( $listing_id ) ) {
		return __( 'Seller', 'settle-y-lyf' );
	}
	return syl_user_name( $id ) . ' (' . syl_setting( 'company_name' ) . ')';
};
?>
<div class="syl-dash-head">
	<div>
		<p class="syl-meta"><?php esc_html_e( 'Deal room', 'settle-y-lyf' ); ?> · <?php echo esc_html( syl_listing_ref( $listing_id ) ); ?></p>
		<h2><?php echo esc_html( get_the_title( $listing_id ) ); ?></h2>
		<?php if ( 'buyer' !== $role ) : ?>
			<p class="syl-small"><?php echo esc_html( sprintf( /* translators: %s: summary */ __( 'Buyer: %s', 'settle-y-lyf' ), syl_buyer_summary( $nda->buyer_id ) ) ); ?></p>
		<?php endif; ?>
	</div>
	<div>
		<a class="syl-btn syl-btn--small syl-btn--ghost" href="<?php echo esc_url( get_permalink( $listing_id ) . '#syl-private' ); ?>"><?php esc_html_e( 'Confidential details', 'settle-y-lyf' ); ?></a>
		<?php if ( $nda->signed_at ) : ?>
			<a class="syl-btn syl-btn--small syl-btn--ghost" href="<?php echo esc_url( syl_nda_record_url( $nda->id ) ); ?>"><?php esc_html_e( 'Signed NDA', 'settle-y-lyf' ); ?></a>
		<?php endif; ?>
	</div>
</div>
<?php if ( ! $open ) : ?>
	<div class="syl-notice syl-notice--info"><?php esc_html_e( 'Access to this deal room was withdrawn. It is read-only.', 'settle-y-lyf' ); ?></div>
<?php endif; ?>

<div class="syl-dealroom">
	<section class="syl-card" id="syl-docs">
		<h3><?php esc_html_e( 'Documents', 'settle-y-lyf' ); ?></h3>
		<?php if ( 'buyer' === $role && ! syl_setting( 'buyer_downloads' ) ) : ?>
			<p class="syl-help"><?php esc_html_e( 'View only. Every page you open is watermarked with your name and logged.', 'settle-y-lyf' ); ?></p>
		<?php endif; ?>
		<?php echo syl_render( 'dashboard/doc-table.php', array( 'docs' => $docs, 'can_delete' => $open ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
		<?php if ( $open ) : ?>
			<form method="post" enctype="multipart/form-data" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="syl-upload">
				<?php wp_nonce_field( 'syl_doc_upload', '_syl_nonce' ); ?>
				<input type="hidden" name="action" value="syl_doc_upload">
				<input type="hidden" name="syl_nda_id" value="<?php echo (int) $nda->id; ?>">
				<label for="syl-dr-files"><?php esc_html_e( 'Add documents', 'settle-y-lyf' ); ?></label>
				<input id="syl-dr-files" type="file" name="syl_files[]" multiple required>
				<?php if ( 'buyer' !== $role ) : ?>
					<label class="syl-check"><input type="checkbox" name="syl_share_all" value="1"> <?php esc_html_e( 'Share with every buyer who signed the NDA for this listing', 'settle-y-lyf' ); ?></label>
				<?php endif; ?>
				<button type="submit" class="syl-btn syl-btn--small"><?php esc_html_e( 'Upload', 'settle-y-lyf' ); ?></button>
			</form>
		<?php endif; ?>
	</section>

	<section class="syl-card" id="syl-offers">
		<h3><?php esc_html_e( 'Offers', 'settle-y-lyf' ); ?></h3>
		<?php if ( $offers ) : ?>
			<ul class="syl-offers">
				<?php foreach ( $offers as $offer ) : ?>
					<li class="syl-offer syl-offer--<?php echo esc_attr( $offer->status ); ?>">
						<strong><?php echo esc_html( syl_money( $offer->amount ) ); ?></strong>
						<span class="syl-pill syl-pill--<?php echo esc_attr( $offer->status ); ?>"><?php echo esc_html( $statuses[ $offer->status ] ); ?></span>
						<small><?php echo esc_html( sprintf( /* translators: 1: who, 2: date */ __( '%1$s · %2$s', 'settle-y-lyf' ), 'buyer' === syl_offer_side( $offer ) ? __( 'Buyer\'s offer', 'settle-y-lyf' ) : __( 'Seller\'s counter-offer', 'settle-y-lyf' ), syl_date( $offer->created_at ) ) ); ?></small>
						<?php if ( $offer->terms ) : ?>
							<p><?php echo nl2br( esc_html( $offer->terms ) ); ?></p>
						<?php endif; ?>
					</li>
				<?php endforeach; ?>
			</ul>
		<?php else : ?>
			<p class="syl-small"><?php esc_html_e( 'No offers yet.', 'settle-y-lyf' ); ?></p>
		<?php endif; ?>

		<?php if ( $closed ) : ?>
			<p class="syl-notice syl-notice--success"><?php esc_html_e( 'An offer has been accepted. Your advisor will help with the agreement, due diligence and transfer. Payment is made directly between buyer and seller.', 'settle-y-lyf' ); ?></p>
		<?php elseif ( $open && $open_offer && syl_offer_side( $open_offer ) !== $side ) : ?>
			<div class="syl-offer-respond">
				<p><strong><?php esc_html_e( 'Respond to this offer', 'settle-y-lyf' ); ?></strong></p>
				<?php echo syl_button_form( 'syl_offer', array( 'syl_nda_id' => $nda->id, 'syl_offer_id' => $open_offer->id, 'syl_offer_action' => 'accept' ), __( 'Accept', 'settle-y-lyf' ), 'syl-btn syl-btn--small', __( 'Accept this offer? The listing will be marked as under offer.', 'settle-y-lyf' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<?php echo syl_button_form( 'syl_offer', array( 'syl_nda_id' => $nda->id, 'syl_offer_id' => $open_offer->id, 'syl_offer_action' => 'reject' ), __( 'Reject', 'settle-y-lyf' ), 'syl-btn syl-btn--small syl-btn--ghost' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="syl-form syl-offer-form">
					<?php wp_nonce_field( 'syl_offer', '_syl_nonce' ); ?>
					<input type="hidden" name="action" value="syl_offer">
					<input type="hidden" name="syl_nda_id" value="<?php echo (int) $nda->id; ?>">
					<input type="hidden" name="syl_offer_id" value="<?php echo (int) $open_offer->id; ?>">
					<input type="hidden" name="syl_offer_action" value="counter">
					<div class="syl-field"><label for="syl-counter-amt"><?php esc_html_e( 'Counter-offer (₹)', 'settle-y-lyf' ); ?></label><input id="syl-counter-amt" type="number" name="syl_amount" min="1" step="1" required inputmode="numeric"></div>
					<div class="syl-field"><label for="syl-counter-terms"><?php esc_html_e( 'Terms', 'settle-y-lyf' ); ?></label><textarea id="syl-counter-terms" name="syl_terms" rows="2"></textarea></div>
					<button type="submit" class="syl-btn syl-btn--small"><?php esc_html_e( 'Send counter-offer', 'settle-y-lyf' ); ?></button>
				</form>
			</div>
		<?php elseif ( $open && $open_offer && syl_offer_side( $open_offer ) === $side ) : ?>
			<p class="syl-small"><?php esc_html_e( 'Waiting for the other side to respond.', 'settle-y-lyf' ); ?></p>
			<?php echo syl_button_form( 'syl_offer', array( 'syl_nda_id' => $nda->id, 'syl_offer_id' => $open_offer->id, 'syl_offer_action' => 'withdraw' ), __( 'Withdraw offer', 'settle-y-lyf' ), 'syl-btn syl-btn--small syl-btn--ghost' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
		<?php endif; ?>

		<?php if ( $open && ! $closed && 'buyer' === $role && ( ! $open_offer || 'seller' === syl_offer_side( $open_offer ) ) ) : ?>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="syl-form syl-offer-form">
				<?php wp_nonce_field( 'syl_offer', '_syl_nonce' ); ?>
				<input type="hidden" name="action" value="syl_offer">
				<input type="hidden" name="syl_nda_id" value="<?php echo (int) $nda->id; ?>">
				<input type="hidden" name="syl_offer_action" value="make">
				<p><strong><?php echo $open_offer ? esc_html__( 'Or make a new offer', 'settle-y-lyf' ) : esc_html__( 'Make an offer', 'settle-y-lyf' ); ?></strong></p>
				<div class="syl-field"><label for="syl-offer-amt"><?php esc_html_e( 'Amount (₹)', 'settle-y-lyf' ); ?></label><input id="syl-offer-amt" type="number" name="syl_amount" min="1" step="1" required inputmode="numeric"></div>
				<div class="syl-field"><label for="syl-offer-terms"><?php esc_html_e( 'Terms (payment schedule, conditions)', 'settle-y-lyf' ); ?></label><textarea id="syl-offer-terms" name="syl_terms" rows="2"></textarea></div>
				<button type="submit" class="syl-btn syl-btn--accent syl-btn--small"><?php esc_html_e( 'Send offer', 'settle-y-lyf' ); ?></button>
				<p class="syl-small"><?php esc_html_e( 'Offers are not binding until a final agreement is signed. Payment for the business is made directly between buyer and seller.', 'settle-y-lyf' ); ?></p>
			</form>
		<?php endif; ?>
	</section>

	<section class="syl-card syl-dealroom__messages" id="syl-messages">
		<h3><?php esc_html_e( 'Messages', 'settle-y-lyf' ); ?></h3>
		<?php if ( ! $messages ) : ?>
			<p class="syl-small"><?php esc_html_e( 'No messages yet. Ask questions here; your advisor sees every message.', 'settle-y-lyf' ); ?></p>
		<?php endif; ?>
		<ol class="syl-messages">
			<?php foreach ( $messages as $message ) : ?>
				<li class="syl-message<?php echo (int) $message->sender_id === (int) $user_id ? ' is-mine' : ''; ?>">
					<p class="syl-message__who"><?php echo esc_html( $who( $message->sender_id ) ); ?> · <time><?php echo esc_html( syl_date( $message->created_at ) ); ?></time></p>
					<div><?php echo nl2br( esc_html( $message->body ) ); ?></div>
				</li>
			<?php endforeach; ?>
		</ol>
		<?php if ( $open ) : ?>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="syl-form">
				<?php wp_nonce_field( 'syl_message', '_syl_nonce' ); ?>
				<input type="hidden" name="action" value="syl_message">
				<input type="hidden" name="syl_nda_id" value="<?php echo (int) $nda->id; ?>">
				<label class="screen-reader-text" for="syl-msg-body"><?php esc_html_e( 'Message', 'settle-y-lyf' ); ?></label>
				<textarea id="syl-msg-body" name="syl_body" rows="3" required maxlength="5000" placeholder="<?php esc_attr_e( 'Write a message…', 'settle-y-lyf' ); ?>"></textarea>
				<button type="submit" class="syl-btn syl-btn--small"><?php esc_html_e( 'Send', 'settle-y-lyf' ); ?></button>
			</form>
		<?php endif; ?>
	</section>

	<?php if ( 'buyer' !== $role ) : ?>
		<section class="syl-card" id="syl-activity">
			<h3><?php esc_html_e( 'Activity', 'settle-y-lyf' ); ?></h3>
			<ul class="syl-activity">
				<?php foreach ( syl_activity( $listing_id, $nda->id, 100 ) as $row ) : ?>
					<li><time><?php echo esc_html( syl_date( $row->created_at, 'j M, H:i' ) ); ?></time> <?php echo esc_html( $who( $row->user_id ) . ' ' . ( isset( $labels[ $row->action ] ) ? $labels[ $row->action ] : $row->action ) . ( $row->detail ? ': ' . $row->detail : '' ) ); ?></li>
				<?php endforeach; ?>
			</ul>
		</section>
	<?php endif; ?>
</div>

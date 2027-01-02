<?php
/**
 * Single listing: public teaser for everyone, full details after the NDA is signed.
 * Copy to yourtheme/settle-y-lyf/single-listing.php to change it. Styles: assets/single.css.
 *
 * @package SettleYLyf
 * @var int    $listing_id
 * @var string $description Formatted overview.
 */

defined( 'ABSPATH' ) || exit;

$user_id    = get_current_user_id();
$is_owner   = $user_id && syl_listing_seller( $listing_id ) === $user_id;
$is_staff   = syl_is_staff();
$can_see    = syl_can_view_private( $listing_id );
$nda        = $user_id ? syl_find_nda( $listing_id, $user_id ) : null;
$sale       = syl_sale_status( $listing_id );
$status     = get_post_status( $listing_id );
$highlights = array_filter( array_map( 'trim', explode( "\n", (string) get_post_meta( $listing_id, '_syl_highlights', true ) ) ) );
$figures    = array(
	'price'        => __( 'Asking price', 'settle-y-lyf' ),
	'revenue_band' => __( 'Yearly revenue', 'settle-y-lyf' ),
	'profit_band'  => __( 'Yearly profit', 'settle-y-lyf' ),
);
$facts      = array(
	'deal_type'     => __( 'Offer', 'settle-y-lyf' ),
	'stake'         => __( 'Stake', 'settle-y-lyf' ),
	'years_running' => __( 'In business', 'settle-y-lyf' ),
	'employees'     => __( 'Employees', 'settle-y-lyf' ),
	'premises'      => __( 'Premises', 'settle-y-lyf' ),
	'reason'        => __( 'Reason for sale', 'settle-y-lyf' ),
	'city'          => __( 'City', 'settle-y-lyf' ),
	'industry'      => __( 'Industry', 'settle-y-lyf' ),
);
$saved      = $user_id && in_array( $listing_id, syl_saved_listing_ids( $user_id ), true );
$industry   = syl_listing_display( $listing_id, 'industry' );
$is_sample  = syl_is_sample( $listing_id );
$is_buyer   = ! $is_owner && ! $is_staff && ! $is_sample && 'sold' !== $sale;

// Where the buyer is on the way to the full details: 0 ask, 1 waiting for the owner, 2 sign, 4 done. -1 hides the steps.
$steps  = array(
	__( 'Ask for the details', 'settle-y-lyf' ),
	__( 'The owner approves you', 'settle-y-lyf' ),
	__( 'Sign the NDA online', 'settle-y-lyf' ),
	__( 'See the name and exact figures', 'settle-y-lyf' ),
);
$places = array(
	'requested' => 1,
	'approved'  => 2,
	'signed'    => 4,
);
$place  = -1;
if ( $is_buyer ) {
	$place = $nda ? ( isset( $places[ $nda->status ] ) ? $places[ $nda->status ] : -1 ) : 0;
}
$similar = syl_similar_listings( $listing_id, 3 );
?>
<div class="syl syl-single">
	<?php echo syl_notice_html(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
	<?php echo syl_form_error_html(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>

	<?php if ( 'publish' !== $status ) : ?>
		<div class="syl-notice syl-notice--info"><?php esc_html_e( 'Preview: this listing is not public yet. It goes live after our team approves it.', 'settle-y-lyf' ); ?></div>
	<?php endif; ?>

	<?php if ( $is_sample ) : ?>
		<div class="syl-notice syl-notice--info"><?php esc_html_e( 'This is a sample to show how a listing looks. The business is invented and not for sale.', 'settle-y-lyf' ); ?></div>
	<?php endif; ?>

	<div class="syl-single__tools">
		<a class="syl-link" href="<?php echo esc_url( syl_page_url( 'listings' ) ); ?>"><?php esc_html_e( 'All businesses', 'settle-y-lyf' ); ?></a>
		<?php if ( 'publish' === $status ) : ?>
			<button type="button" class="syl-single__share" data-syl-share="<?php echo esc_url( get_permalink( $listing_id ) ); ?>" data-syl-done="<?php esc_attr_e( 'Link copied', 'settle-y-lyf' ); ?>" hidden><?php esc_html_e( 'Share', 'settle-y-lyf' ); ?></button>
		<?php endif; ?>
		<?php if ( $user_id && ! $is_owner ) : ?>
			<?php echo syl_button_form( 'syl_toggle_saved', array( 'syl_listing_id' => $listing_id ), $saved ? __( '★ Saved', 'settle-y-lyf' ) : __( '☆ Save', 'settle-y-lyf' ), 'syl-btn syl-btn--ghost syl-btn--small' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
		<?php endif; ?>
	</div>

	<header class="syl-single__banner">
		<div class="syl-single__intro">
			<p class="syl-single__where"><?php echo esc_html( implode( ' · ', array_filter( array( $industry, syl_listing_display( $listing_id, 'city' ) ) ) ) ); ?></p>
			<h1><?php echo esc_html( get_the_title( $listing_id ) ); ?></h1>
			<p class="syl-single__tags">
				<span class="syl-ref"><?php echo esc_html( syl_listing_ref( $listing_id ) ); ?></span>
				<?php if ( syl_is_sample( $listing_id ) ) : ?>
					<span class="syl-badge"><?php esc_html_e( 'Sample', 'settle-y-lyf' ); ?></span>
				<?php endif; ?>
				<?php if ( 'under_offer' === $sale ) : ?>
					<span class="syl-badge"><?php esc_html_e( 'Under offer', 'settle-y-lyf' ); ?></span>
				<?php elseif ( 'sold' === $sale ) : ?>
					<span class="syl-badge syl-badge--muted"><?php esc_html_e( 'Sold', 'settle-y-lyf' ); ?></span>
				<?php endif; ?>
				<?php if ( get_post_meta( $listing_id, '_syl_featured', true ) ) : ?>
					<span class="syl-badge syl-badge--accent"><?php esc_html_e( 'Featured', 'settle-y-lyf' ); ?></span>
				<?php endif; ?>
			</p>
		</div>
		<div class="syl-single__shop<?php echo $can_see ? ' is-open' : ''; ?>">
			<?php if ( has_post_thumbnail( $listing_id ) ) : ?>
				<?php echo get_the_post_thumbnail( $listing_id, 'large', array( 'alt' => '', 'loading' => 'eager' ) ); ?>
			<?php endif; ?>
			<?php if ( $can_see && syl_listing_display( $listing_id, 'business_name' ) ) : ?>
				<p><span><?php esc_html_e( 'Business name', 'settle-y-lyf' ); ?></span><strong><?php echo esc_html( syl_listing_display( $listing_id, 'business_name' ) ); ?></strong></p>
			<?php elseif ( ! has_post_thumbnail( $listing_id ) ) : ?>
				<p><span><?php esc_html_e( 'The name opens when the owner approves you and you sign the NDA.', 'settle-y-lyf' ); ?></span></p>
			<?php endif; ?>
			<?php if ( ! has_post_thumbnail( $listing_id ) ) : ?>
				<?php echo syl_shutter( $industry ? $industry : __( 'Business', 'settle-y-lyf' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in function. ?>
			<?php endif; ?>
		</div>
	</header>

	<dl class="syl-single__figures">
		<?php foreach ( $figures as $key => $label ) : ?>
			<?php $value = syl_listing_display( $listing_id, $key ); ?>
			<?php if ( '' !== $value ) : ?>
				<div><dt><?php echo esc_html( $label ); ?></dt><dd<?php echo 'price' === $key ? ' class="syl-single__price"' : ''; ?>><?php echo esc_html( $value ); ?></dd></div>
			<?php endif; ?>
		<?php endforeach; ?>
	</dl>

	<div class="syl-single__layout">
		<div class="syl-single__main">
			<section class="syl-section">
				<h2><?php esc_html_e( 'Overview', 'settle-y-lyf' ); ?></h2>
				<div class="syl-prose"><?php echo wp_kses_post( $description ); ?></div>
			</section>

			<?php if ( $highlights ) : ?>
				<section class="syl-section">
					<h2><?php esc_html_e( 'Highlights', 'settle-y-lyf' ); ?></h2>
					<ul class="syl-ticks">
						<?php foreach ( $highlights as $line ) : ?>
							<li><?php echo esc_html( $line ); ?></li>
						<?php endforeach; ?>
					</ul>
				</section>
			<?php endif; ?>

			<section class="syl-section">
				<h2><?php esc_html_e( 'At a glance', 'settle-y-lyf' ); ?></h2>
				<dl class="syl-facts">
					<?php foreach ( $facts as $key => $label ) : ?>
						<?php $value = syl_listing_display( $listing_id, $key ); ?>
						<?php if ( '' !== $value ) : ?>
							<div><dt><?php echo esc_html( $label ); ?></dt><dd><?php echo esc_html( $value ); ?></dd></div>
						<?php endif; ?>
					<?php endforeach; ?>
				</dl>
			</section>

			<?php if ( $can_see ) : ?>
				<section class="syl-section syl-private" id="syl-private">
					<h2><?php esc_html_e( 'Confidential details', 'settle-y-lyf' ); ?></h2>
					<p class="syl-help"><?php esc_html_e( 'Shared under NDA. Do not contact the business, its staff or customers directly.', 'settle-y-lyf' ); ?></p>
					<dl class="syl-facts">
						<?php
						foreach ( syl_listing_fields() as $key => $field ) :
							if ( ! empty( $field['public'] ) || in_array( $key, array( 'need_valuation', 'private_notes', 'address' ), true ) ) {
								continue;
							}
							$value = syl_listing_display( $listing_id, $key );
							if ( '' === $value ) {
								continue;
							}
							?>
							<div><dt><?php echo esc_html( $field['label'] ); ?></dt><dd><?php echo 'website' === $key ? '<a href="' . esc_url( $value ) . '" target="_blank" rel="noopener nofollow">' . esc_html( $value ) . '</a>' : esc_html( $value ); ?></dd></div>
						<?php endforeach; ?>
					</dl>
					<?php $address = get_post_meta( $listing_id, '_syl_address', true ); ?>
					<?php if ( $address ) : ?>
						<h3><?php esc_html_e( 'Address', 'settle-y-lyf' ); ?></h3>
						<p><?php echo nl2br( esc_html( $address ) ); ?></p>
					<?php endif; ?>
					<?php $notes = get_post_meta( $listing_id, '_syl_private_notes', true ); ?>
					<?php if ( $notes ) : ?>
						<h3><?php esc_html_e( 'More details', 'settle-y-lyf' ); ?></h3>
						<div class="syl-prose"><?php echo wp_kses_post( wpautop( esc_html( $notes ) ) ); ?></div>
					<?php endif; ?>
				</section>
			<?php elseif ( 'sold' !== $sale ) : ?>
				<section class="syl-section syl-private syl-private--shut">
					<h2><?php esc_html_e( 'What opens after the NDA', 'settle-y-lyf' ); ?></h2>
					<ul>
						<li><?php esc_html_e( 'Business name', 'settle-y-lyf' ); ?><i aria-hidden="true"></i></li>
						<li><?php esc_html_e( 'Address', 'settle-y-lyf' ); ?><i aria-hidden="true"></i></li>
						<li><?php esc_html_e( 'Exact revenue and profit', 'settle-y-lyf' ); ?><i aria-hidden="true"></i></li>
						<li><?php esc_html_e( 'Documents, questions and offers in a private deal room', 'settle-y-lyf' ); ?><i aria-hidden="true"></i></li>
					</ul>
				</section>
			<?php endif; ?>

			<p class="syl-disclaimer"><?php esc_html_e( 'Information is provided by the seller and has not been audited. Buyers should carry out their own checks with professional advisers. Shares of listed companies are not offered on this platform.', 'settle-y-lyf' ); ?></p>
		</div>

		<aside class="syl-single__side">
			<div class="syl-card syl-gate" id="syl-gate">
				<?php if ( $place >= 0 ) : ?>
					<ol class="syl-single__steps">
						<?php foreach ( $steps as $i => $step ) : ?>
							<li<?php echo $i < $place ? ' class="is-done"' : ( $i === $place ? ' class="is-now" aria-current="step"' : '' ); ?>><?php echo esc_html( $step ); ?></li>
						<?php endforeach; ?>
					</ol>
				<?php endif; ?>
				<?php if ( $is_sample && ! $is_staff ) : ?>
					<h3><?php esc_html_e( 'How it works on a real listing', 'settle-y-lyf' ); ?></h3>
					<ol class="syl-single__steps">
						<?php foreach ( $steps as $step ) : ?>
							<li><?php echo esc_html( $step ); ?></li>
						<?php endforeach; ?>
					</ol>
					<a class="syl-btn syl-btn--accent syl-btn--block" href="<?php echo esc_url( syl_page_url( 'sell' ) ); ?>"><?php esc_html_e( 'List your business', 'settle-y-lyf' ); ?></a>
				<?php elseif ( $is_owner ) : ?>
					<h3><?php esc_html_e( 'This is your listing', 'settle-y-lyf' ); ?></h3>
					<p><?php echo esc_html( syl_listing_state( get_post( $listing_id ) )[0] ); ?></p>
					<a class="syl-btn" href="<?php echo esc_url( syl_dashboard_url( 'listings' ) ); ?>"><?php esc_html_e( 'Manage in dashboard', 'settle-y-lyf' ); ?></a>
				<?php elseif ( $is_staff ) : ?>
					<h3><?php esc_html_e( 'Staff view', 'settle-y-lyf' ); ?></h3>
					<p><?php esc_html_e( 'You can see the confidential details.', 'settle-y-lyf' ); ?></p>
					<a class="syl-btn" href="<?php echo esc_url( get_edit_post_link( $listing_id ) ); ?>"><?php esc_html_e( 'Edit listing', 'settle-y-lyf' ); ?></a>
				<?php elseif ( 'sold' === $sale ) : ?>
					<h3><?php esc_html_e( 'This business has been sold', 'settle-y-lyf' ); ?></h3>
					<a class="syl-btn" href="<?php echo esc_url( syl_page_url( 'listings' ) ); ?>"><?php esc_html_e( 'See similar businesses', 'settle-y-lyf' ); ?></a>
				<?php elseif ( ! $user_id ) : ?>
					<h3><?php esc_html_e( 'Want the full details?', 'settle-y-lyf' ); ?></h3>
					<p><?php esc_html_e( 'The business name, exact financials and documents are shared after you sign an NDA and the seller approves.', 'settle-y-lyf' ); ?></p>
					<a class="syl-btn syl-btn--accent syl-btn--block" href="<?php echo esc_url( syl_register_url( get_permalink( $listing_id ), 'buyer' ) ); ?>"><?php esc_html_e( 'Request details (NDA)', 'settle-y-lyf' ); ?></a>
					<p class="syl-small"><?php esc_html_e( 'Already have an account?', 'settle-y-lyf' ); ?> <a href="<?php echo esc_url( syl_login_url( get_permalink( $listing_id ) ) ); ?>"><?php esc_html_e( 'Log in', 'settle-y-lyf' ); ?></a></p>
				<?php elseif ( ! $nda ) : ?>
					<h3><?php esc_html_e( 'Request details (NDA)', 'settle-y-lyf' ); ?></h3>
					<p><?php esc_html_e( 'Tell the seller a little about yourself. Once they approve, you sign the NDA online and see everything.', 'settle-y-lyf' ); ?></p>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
						<?php wp_nonce_field( 'syl_nda_request', '_syl_nonce' ); ?>
						<input type="hidden" name="action" value="syl_nda_request">
						<input type="hidden" name="syl_listing_id" value="<?php echo (int) $listing_id; ?>">
						<label for="syl-nda-msg"><?php esc_html_e( 'Message to the seller (optional)', 'settle-y-lyf' ); ?></label>
						<textarea id="syl-nda-msg" name="syl_message" rows="3" maxlength="1000" placeholder="<?php esc_attr_e( 'Your background, budget and timeline', 'settle-y-lyf' ); ?>"></textarea>
						<button type="submit" class="syl-btn syl-btn--accent syl-btn--block"><?php esc_html_e( 'Request details (NDA)', 'settle-y-lyf' ); ?></button>
					</form>
				<?php elseif ( 'requested' === $nda->status ) : ?>
					<h3><?php esc_html_e( 'Request sent', 'settle-y-lyf' ); ?></h3>
					<p><?php esc_html_e( 'We will email you as soon as the seller approves. Your advisor may call you to speed things up.', 'settle-y-lyf' ); ?></p>
				<?php elseif ( 'approved' === $nda->status ) : ?>
					<h3><?php esc_html_e( 'Approved – sign the NDA', 'settle-y-lyf' ); ?></h3>
					<p><?php esc_html_e( 'One step left: read and sign the NDA to open the full details and deal room.', 'settle-y-lyf' ); ?></p>
					<a class="syl-btn syl-btn--accent syl-btn--block" href="<?php echo esc_url( syl_nda_sign_url( $nda->id ) ); ?>"><?php esc_html_e( 'Read and sign the NDA', 'settle-y-lyf' ); ?></a>
				<?php elseif ( 'signed' === $nda->status ) : ?>
					<h3><?php esc_html_e( 'NDA signed', 'settle-y-lyf' ); ?></h3>
					<p><?php esc_html_e( 'The confidential details are shown on this page. Documents, messages and offers are in the deal room.', 'settle-y-lyf' ); ?></p>
					<a class="syl-btn syl-btn--block" href="<?php echo esc_url( syl_dashboard_url( 'dealroom', array( 'nda' => $nda->id ) ) ); ?>"><?php esc_html_e( 'Open the deal room', 'settle-y-lyf' ); ?></a>
				<?php else : ?>
					<h3><?php esc_html_e( 'Details not available', 'settle-y-lyf' ); ?></h3>
					<p><?php esc_html_e( 'The seller is not sharing details with you at the moment. Your advisor can suggest similar businesses.', 'settle-y-lyf' ); ?></p>
				<?php endif; ?>
			</div>

			<?php if ( $is_buyer ) : ?>
				<div class="syl-card syl-single__call">
					<?php
					echo syl_shortcode_lead_form( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
						array(
							'type'    => 'listing_enquiry',
							'title'   => __( 'Prefer to talk?', 'settle-y-lyf' ),
							'intro'   => __( 'An advisor will call you about this business.', 'settle-y-lyf' ),
							'button'  => __( 'Call me back', 'settle-y-lyf' ),
							'listing' => $listing_id,
							'fields'  => 'message',
						)
					);
					?>
				</div>
			<?php endif; ?>
		</aside>
	</div>

	<?php if ( $similar['posts'] ) : ?>
		<section class="syl-single__more">
			<h2><?php echo esc_html( $similar['title'] ); ?></h2>
			<div class="syl-grid">
				<?php foreach ( $similar['posts'] as $post_id ) : ?>
					<?php echo syl_render( 'listing-card.php', array( 'listing_id' => $post_id ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<?php endforeach; ?>
			</div>
		</section>
	<?php endif; ?>

	<?php if ( $is_buyer && in_array( $place, array( 0, 2 ), true ) ) : ?>
		<p class="syl-single__bar" hidden>
			<strong><?php echo esc_html( syl_listing_display( $listing_id, 'price' ) ); ?></strong>
			<a class="syl-btn syl-btn--accent" href="#syl-gate"><?php echo 2 === $place ? esc_html__( 'Sign the NDA', 'settle-y-lyf' ) : esc_html__( 'Ask for the details', 'settle-y-lyf' ); ?></a>
		</p>
	<?php endif; ?>
</div>

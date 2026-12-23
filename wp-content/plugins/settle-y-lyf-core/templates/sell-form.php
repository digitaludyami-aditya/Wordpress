<?php
/**
 * Sell form: new listing or edit. Guests create their seller account in the same form.
 *
 * @package SettleYLyf
 * @var int $listing_id 0 for a new listing.
 * @var int $user_id
 */

defined( 'ABSPATH' ) || exit;

$old     = syl_old_input();
$account = isset( $old['_account'] ) ? (array) $old['_account'] : array();
$is_edit = $listing_id > 0;
$draft   = ! $is_edit && $user_id && ! $old ? syl_draft() : array();
$old     = $draft ? $draft : $old;
$fee     = ! $is_edit ? syl_wc_product( 'product_listing' ) : null;
$value   = function ( $key ) use ( $old, $listing_id ) {
	if ( isset( $old[ $key ] ) ) {
		return $old[ $key ];
	}
	if ( $listing_id ) {
		$v = syl_listing_value( $listing_id, $key );
		return '' === $v ? null : $v;
	}
	return null;
};
?>
<div class="syl syl-sell">
	<?php echo syl_notice_html(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
	<?php echo syl_form_error_html(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
	<?php if ( $draft ) : ?>
		<div class="syl-notice syl-notice--success" role="status"><?php esc_html_e( 'You are logged in and we kept what you typed. Add your photo and files again if you chose any, tick the confirmations and send it.', 'settle-y-lyf' ); ?></div>
	<?php endif; ?>
	<?php if ( ! $is_edit ) : ?>
		<ol class="syl-steps">
			<li><?php esc_html_e( 'Describe your business without naming it', 'settle-y-lyf' ); ?></li>
			<li><?php esc_html_e( 'Our team reviews it and your advisor calls you', 'settle-y-lyf' ); ?></li>
			<li><?php esc_html_e( 'Buyers request details; you approve who signs the NDA', 'settle-y-lyf' ); ?></li>
		</ol>
	<?php endif; ?>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="syl-form syl-card" enctype="multipart/form-data">
		<?php echo syl_form_hidden( 'syl_listing' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
		<input type="hidden" name="syl_listing_id" value="<?php echo (int) $listing_id; ?>">

		<?php if ( ! $user_id ) : ?>
			<section class="syl-form-section">
				<h3><?php esc_html_e( 'Your account', 'settle-y-lyf' ); ?></h3>
				<p class="syl-help"><?php esc_html_e( 'Private. Buyers never see your name or number.', 'settle-y-lyf' ); ?> <?php esc_html_e( 'Already registered?', 'settle-y-lyf' ); ?> <a href="<?php echo esc_url( syl_login_url( syl_current_url() ) ); ?>"><?php esc_html_e( 'Log in', 'settle-y-lyf' ); ?></a></p>
				<div class="syl-cols">
					<?php foreach ( syl_account_fields() as $key => $def ) : ?>
						<?php echo syl_field_html( $key, $def, 'password' === $key ? '' : ( isset( $account[ $key ] ) ? $account[ $key ] : null ), 'syl_account' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<?php endforeach; ?>
				</div>
			</section>
		<?php endif; ?>

		<?php foreach ( syl_listing_sections() as $section => $def ) : ?>
			<section class="syl-form-section">
				<h3><?php echo esc_html( $def[0] ); ?></h3>
				<p class="syl-help"><?php echo esc_html( $def[1] ); ?></p>
				<div class="syl-cols">
					<?php foreach ( syl_listing_fields() as $key => $field ) : ?>
						<?php if ( $field['section'] === $section ) : ?>
							<?php echo syl_field_html( $key, $field, $value( $key ), 'syl' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
						<?php endif; ?>
					<?php endforeach; ?>
				</div>
				<?php if ( 'about' === $section ) : ?>
					<?php
					echo syl_field_html( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
						'cover',
						array(
							'label'  => __( 'Cover photo (optional)', 'settle-y-lyf' ),
							'type'   => 'file',
							'accept' => 'image/jpeg,image/png,image/webp',
							'help'   => __( 'Public. Avoid signboards, logos or anything that identifies the business. JPG or PNG, up to 5 MB.', 'settle-y-lyf' ),
						)
					);
					?>
				<?php endif; ?>
				<?php if ( 'money' === $section ) : ?>
					<?php
					echo syl_field_html( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
						'financials',
						array(
							'label'    => __( 'Financial statements (optional)', 'settle-y-lyf' ),
							'type'     => 'file',
							'multiple' => true,
							'accept'   => '.pdf,.xls,.xlsx,.csv,.doc,.docx,.jpg,.jpeg,.png',
							'help'     => __( 'Last 2–3 years. Stored encrypted; only our team sees them. You decide later what goes into a deal room.', 'settle-y-lyf' ),
						)
					);
					?>
					<?php if ( $is_edit ) : ?>
						<?php $docs = syl_listing_documents( $listing_id, 'financials' ); ?>
						<?php if ( $docs ) : ?>
							<ul class="syl-doc-list">
								<?php foreach ( $docs as $doc ) : ?>
									<li><a href="<?php echo esc_url( syl_document_url( $doc->id, 'download' ) ); ?>"><?php echo esc_html( $doc->filename ); ?></a> <small><?php echo esc_html( syl_file_size( $doc->size ) ); ?></small></li>
								<?php endforeach; ?>
							</ul>
						<?php endif; ?>
					<?php endif; ?>
				<?php endif; ?>
			</section>
		<?php endforeach; ?>

		<?php if ( ! $is_edit ) : ?>
			<section class="syl-form-section">
				<h3><?php esc_html_e( 'Confirm', 'settle-y-lyf' ); ?></h3>
				<?php foreach ( syl_seller_confirmations() as $key => $text ) : ?>
					<label class="syl-check"><input type="checkbox" name="syl_confirm[<?php echo esc_attr( $key ); ?>]" value="1" required> <?php echo esc_html( $text ); ?></label>
				<?php endforeach; ?>
				<?php if ( ! $user_id ) : ?>
					<?php echo syl_consent_fields(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<?php endif; ?>
			</section>
			<?php if ( $fee ) : ?>
				<p class="syl-fee"><?php echo wp_kses_post( sprintf( /* translators: %s: price */ __( 'Listing fee: %s. You pay on the next step; GST invoice included. Refund policy applies if we cannot list your business.', 'settle-y-lyf' ), $fee->get_price_html() ) ); ?></p>
			<?php endif; ?>
		<?php else : ?>
			<p class="syl-help"><?php esc_html_e( 'Changes to a live listing are checked by our team before they appear.', 'settle-y-lyf' ); ?></p>
		<?php endif; ?>

		<button type="submit" class="syl-btn syl-btn--accent syl-btn--block">
			<?php
			if ( $is_edit ) {
				esc_html_e( 'Save changes', 'settle-y-lyf' );
			} elseif ( $fee ) {
				esc_html_e( 'Continue to payment', 'settle-y-lyf' );
			} else {
				esc_html_e( 'Submit for review', 'settle-y-lyf' );
			}
			?>
		</button>
	</form>
</div>

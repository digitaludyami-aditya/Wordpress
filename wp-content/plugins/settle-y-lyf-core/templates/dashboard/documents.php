<?php
/**
 * My documents: reports and files on my account, financials of my listings.
 *
 * @package SettleYLyf
 * @var int $user_id
 */

defined( 'ABSPATH' ) || exit;

$mine     = syl_user_documents( $user_id );
$listings = syl_seller_listings( $user_id );
$report   = syl_valuation_report_url();
?>
<h2><?php esc_html_e( 'Documents', 'settle-y-lyf' ); ?></h2>
<p class="syl-help"><?php esc_html_e( 'Every file is stored encrypted and is never public.', 'settle-y-lyf' ); ?></p>

<section class="syl-card">
	<h3><?php esc_html_e( 'On my account', 'settle-y-lyf' ); ?></h3>
	<p class="syl-small"><?php esc_html_e( 'Valuation reports from our team, proof of funds and other files you shared with your advisor.', 'settle-y-lyf' ); ?></p>
	<?php echo syl_render( 'dashboard/doc-table.php', array( 'docs' => $mine, 'can_delete' => true ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
	<?php if ( $report ) : ?>
		<p><a class="syl-btn syl-btn--small syl-btn--accent" href="<?php echo esc_url( $report ); ?>"><?php esc_html_e( 'Order a valuation report', 'settle-y-lyf' ); ?></a></p>
	<?php endif; ?>
</section>

<?php foreach ( $listings as $listing ) : ?>
	<section class="syl-card">
		<h3><?php echo esc_html( syl_listing_ref( $listing->ID ) . ' · ' . get_the_title( $listing ) ); ?></h3>
		<h4><?php esc_html_e( 'Financials (seen by our team only)', 'settle-y-lyf' ); ?></h4>
		<?php echo syl_render( 'dashboard/doc-table.php', array( 'docs' => syl_listing_documents( $listing->ID, 'financials' ), 'can_delete' => true ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
		<form method="post" enctype="multipart/form-data" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="syl-upload">
			<?php wp_nonce_field( 'syl_doc_upload', '_syl_nonce' ); ?>
			<input type="hidden" name="action" value="syl_doc_upload">
			<input type="hidden" name="syl_listing_id" value="<?php echo (int) $listing->ID; ?>">
			<input type="hidden" name="syl_kind" value="financials">
			<label for="syl-fin-<?php echo (int) $listing->ID; ?>"><?php esc_html_e( 'Add financials (P&L, balance sheet, GST returns)', 'settle-y-lyf' ); ?></label>
			<input id="syl-fin-<?php echo (int) $listing->ID; ?>" type="file" name="syl_files[]" multiple required>
			<button type="submit" class="syl-btn syl-btn--small"><?php esc_html_e( 'Upload', 'settle-y-lyf' ); ?></button>
		</form>
		<?php if ( 'publish' === $listing->post_status ) : ?>
			<h4><?php esc_html_e( 'Deal room documents (all buyers who signed the NDA)', 'settle-y-lyf' ); ?></h4>
			<?php echo syl_render( 'dashboard/doc-table.php', array( 'docs' => syl_listing_documents( $listing->ID, 'dealroom', 0 ), 'can_delete' => true ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			<form method="post" enctype="multipart/form-data" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="syl-upload">
				<?php wp_nonce_field( 'syl_doc_upload', '_syl_nonce' ); ?>
				<input type="hidden" name="action" value="syl_doc_upload">
				<input type="hidden" name="syl_listing_id" value="<?php echo (int) $listing->ID; ?>">
				<label for="syl-dr-<?php echo (int) $listing->ID; ?>"><?php esc_html_e( 'Share with every buyer who signs the NDA', 'settle-y-lyf' ); ?></label>
				<input id="syl-dr-<?php echo (int) $listing->ID; ?>" type="file" name="syl_files[]" multiple required>
				<button type="submit" class="syl-btn syl-btn--small"><?php esc_html_e( 'Upload', 'settle-y-lyf' ); ?></button>
			</form>
		<?php endif; ?>
	</section>
<?php endforeach; ?>

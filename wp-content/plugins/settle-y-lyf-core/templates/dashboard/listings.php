<?php
/**
 * Seller: my listings.
 *
 * @package SettleYLyf
 * @var int $user_id
 */

defined( 'ABSPATH' ) || exit;

$listings = syl_seller_listings( $user_id );
?>
<div class="syl-dash-head">
	<h2><?php esc_html_e( 'My listings', 'settle-y-lyf' ); ?></h2>
	<a class="syl-btn syl-btn--accent syl-btn--small" href="<?php echo esc_url( syl_page_url( 'sell' ) ); ?>"><?php esc_html_e( 'Add a listing', 'settle-y-lyf' ); ?></a>
</div>
<?php if ( ! $listings ) : ?>
	<div class="syl-card"><p><?php esc_html_e( 'No listings yet.', 'settle-y-lyf' ); ?></p></div>
<?php endif; ?>
<?php foreach ( $listings as $post ) : ?>
	<?php
	$state    = syl_listing_state( $post );
	$ndas     = syl_query_ndas( array( 'listing_id' => $post->ID ), 500 );
	$pending  = count( wp_list_filter( $ndas, array( 'status' => 'requested' ) ) );
	$pay      = get_post_meta( $post->ID, '_syl_payment_due', true ) ? syl_checkout_url( 'product_listing', $post->ID ) : '';
	$feature  = 'publish' === $post->post_status && ! get_post_meta( $post->ID, '_syl_featured', true ) ? syl_checkout_url( 'product_featured', $post->ID ) : '';
	?>
	<article class="syl-card syl-row-card">
		<div class="syl-row-card__main">
			<p class="syl-meta"><?php echo esc_html( syl_listing_ref( $post->ID ) ); ?> · <span class="syl-pill syl-pill--<?php echo esc_attr( $state[1] ); ?>"><?php echo esc_html( $state[0] ); ?></span>
				<?php if ( get_post_meta( $post->ID, '_syl_featured', true ) ) : ?>
					<span class="syl-pill syl-pill--info"><?php esc_html_e( 'Featured', 'settle-y-lyf' ); ?></span>
				<?php endif; ?>
			</p>
			<h3><a href="<?php echo esc_url( syl_listing_preview_url( $post->ID ) ); ?>"><?php echo esc_html( get_the_title( $post ) ); ?></a></h3>
			<p class="syl-small">
				<?php
				echo esc_html(
					sprintf(
						/* translators: 1: price, 2: views, 3: requests, 4: waiting, 5: interested people */
						__( 'Asking %1$s · %2$d views · %5$d people interested · %3$d NDA requests (%4$d waiting for you)', 'settle-y-lyf' ),
						syl_listing_display( $post->ID, 'price' ),
						(int) get_post_meta( $post->ID, '_syl_views', true ),
						count( $ndas ),
						$pending,
						syl_interest_count( $post->ID )
					)
				);
				?>
			</p>
		</div>
		<div class="syl-row-card__actions">
			<?php if ( $pay ) : ?>
				<a class="syl-btn syl-btn--accent syl-btn--small" href="<?php echo esc_url( $pay ); ?>"><?php esc_html_e( 'Pay listing fee', 'settle-y-lyf' ); ?></a>
			<?php endif; ?>
			<a class="syl-btn syl-btn--small syl-btn--ghost" href="<?php echo esc_url( syl_dashboard_url( 'edit', array( 'listing' => $post->ID ) ) ); ?>"><?php esc_html_e( 'Edit', 'settle-y-lyf' ); ?></a>
			<?php if ( $pending ) : ?>
				<a class="syl-btn syl-btn--small" href="<?php echo esc_url( syl_dashboard_url( 'requests' ) ); ?>"><?php esc_html_e( 'Review requests', 'settle-y-lyf' ); ?></a>
			<?php endif; ?>
			<?php if ( $feature ) : ?>
				<a class="syl-btn syl-btn--small syl-btn--ghost" href="<?php echo esc_url( $feature ); ?>"><?php esc_html_e( 'Feature it', 'settle-y-lyf' ); ?></a>
			<?php endif; ?>
			<?php if ( 'publish' === $post->post_status ) : ?>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="syl-inline-form">
					<?php wp_nonce_field( 'syl_sale_status', '_syl_nonce' ); ?>
					<input type="hidden" name="action" value="syl_sale_status">
					<input type="hidden" name="syl_listing_id" value="<?php echo (int) $post->ID; ?>">
					<label class="screen-reader-text" for="syl-ss-<?php echo (int) $post->ID; ?>"><?php esc_html_e( 'Sale status', 'settle-y-lyf' ); ?></label>
					<select id="syl-ss-<?php echo (int) $post->ID; ?>" name="syl_status" data-syl-autosubmit><?php echo syl_options( syl_sale_statuses(), syl_sale_status( $post->ID ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></select>
					<noscript><button type="submit" class="syl-btn syl-btn--small"><?php esc_html_e( 'Update', 'settle-y-lyf' ); ?></button></noscript>
				</form>
			<?php endif; ?>
		</div>
		<?php $docs_shared = syl_listing_documents( $post->ID, 'dealroom', 0 ); ?>
		<details class="syl-row-card__more">
			<summary><?php esc_html_e( 'Documents for all signed buyers', 'settle-y-lyf' ); ?> (<?php echo (int) count( wp_list_filter( $docs_shared, array( 'nda_id' => '0' ) ) ); ?>)</summary>
			<?php echo syl_render( 'dashboard/doc-table.php', array( 'docs' => wp_list_filter( $docs_shared, array( 'nda_id' => '0' ) ), 'can_delete' => true ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			<form method="post" enctype="multipart/form-data" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="syl-upload">
				<?php wp_nonce_field( 'syl_doc_upload', '_syl_nonce' ); ?>
				<input type="hidden" name="action" value="syl_doc_upload">
				<input type="hidden" name="syl_listing_id" value="<?php echo (int) $post->ID; ?>">
				<label class="screen-reader-text" for="syl-up-<?php echo (int) $post->ID; ?>"><?php esc_html_e( 'Files', 'settle-y-lyf' ); ?></label>
				<input id="syl-up-<?php echo (int) $post->ID; ?>" type="file" name="syl_files[]" multiple required>
				<button type="submit" class="syl-btn syl-btn--small"><?php esc_html_e( 'Upload', 'settle-y-lyf' ); ?></button>
				<small class="syl-help"><?php esc_html_e( 'Every buyer with a signed NDA for this listing can view these. Upload PDFs for view-only access.', 'settle-y-lyf' ); ?></small>
			</form>
		</details>
	</article>
<?php endforeach; ?>

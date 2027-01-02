<?php
/**
 * Listing card. Copy to yourtheme/settle-y-lyf/listing-card.php to change it.
 *
 * @package SettleYLyf
 * @var int $listing_id
 */

defined( 'ABSPATH' ) || exit;

$sale     = syl_sale_status( $listing_id );
$featured = (int) get_post_meta( $listing_id, '_syl_featured', true );

// Only show the figures the seller gave, so a card never shows an empty label.
$facts = array_filter(
	array(
		__( 'Revenue', 'settle-y-lyf' ) => syl_listing_display( $listing_id, 'revenue_band' ),
		__( 'Profit', 'settle-y-lyf' )  => syl_listing_display( $listing_id, 'profit_band' ),
	)
);
$deal_type = syl_listing_display( $listing_id, 'deal_type' );
?>
<article class="syl-card syl-listing-card<?php echo $featured ? ' is-featured' : ''; ?>">
	<a class="syl-cover" href="<?php echo esc_url( get_permalink( $listing_id ) ); ?>" tabindex="-1" aria-hidden="true">
		<?php echo syl_listing_cover( $listing_id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in function. ?>
		<span class="syl-badges">
			<?php if ( syl_is_sample( $listing_id ) ) : ?>
				<span class="syl-badge"><?php esc_html_e( 'Sample', 'settle-y-lyf' ); ?></span>
			<?php endif; ?>
			<?php if ( $featured ) : ?>
				<span class="syl-badge syl-badge--accent"><?php esc_html_e( 'Featured', 'settle-y-lyf' ); ?></span>
			<?php endif; ?>
			<?php if ( 'under_offer' === $sale ) : ?>
				<span class="syl-badge"><?php esc_html_e( 'Under offer', 'settle-y-lyf' ); ?></span>
			<?php endif; ?>
		</span>
	</a>
	<div class="syl-listing-card__body">
		<p class="syl-meta"><?php echo esc_html( implode( ' · ', array_filter( array( syl_listing_display( $listing_id, 'industry' ), syl_listing_display( $listing_id, 'city' ) ) ) ) ); ?></p>
		<h3 class="syl-listing-card__title"><a href="<?php echo esc_url( get_permalink( $listing_id ) ); ?>"><?php echo esc_html( get_the_title( $listing_id ) ); ?></a></h3>
		<dl class="syl-facts syl-facts--compact">
			<div><dt><?php esc_html_e( 'Asking', 'settle-y-lyf' ); ?></dt><dd class="syl-price"><?php echo esc_html( syl_listing_display( $listing_id, 'price' ) ); ?></dd></div>
			<?php foreach ( $facts as $label => $value ) : ?>
				<div><dt><?php echo esc_html( $label ); ?></dt><dd><?php echo esc_html( $value ); ?></dd></div>
			<?php endforeach; ?>
		</dl>
		<p class="syl-small syl-listing-card__foot"><span class="syl-ref"><?php echo esc_html( syl_listing_ref( $listing_id ) ); ?></span><?php echo $deal_type ? ' · ' . esc_html( $deal_type ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped. ?></p>
		<?php if ( 'sold' !== $sale ) : ?>
			<a class="syl-btn syl-btn--accent syl-btn--block syl-listing-card__go" href="<?php echo esc_url( get_permalink( $listing_id ) . '#interest' ); ?>"><?php esc_html_e( 'I’m interested', 'settle-y-lyf' ); ?></a>
		<?php endif; ?>
	</div>
</article>

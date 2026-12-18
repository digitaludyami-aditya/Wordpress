<?php
/**
 * Buyer / investor request card. Expects the global $post to be a buyer_request.
 *
 * @package DealHarbor
 */

$dh_id       = get_the_ID();
$dh_types    = bm_buyer_types();
$dh_type     = bm_get( 'buyer_type', $dh_id );
$dh_industry = bm_primary_term( 'industry', $dh_id );
$dh_location = bm_primary_term( 'business_location', $dh_id );
?>
<article <?php post_class( 'buyer-card' ); ?>>
	<div class="buyer-card__top">
		<span class="buyer-card__type"><?php echo esc_html( isset( $dh_types[ $dh_type ] ) ? $dh_types[ $dh_type ] : '' ); ?></span>
		<?php if ( bm_get( 'verified', $dh_id ) ) : ?>
			<span class="badge badge--verified"><?php echo dh_check_icon(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php esc_html_e( 'Verified buyer', 'dealharbor' ); ?></span>
		<?php endif; ?>
	</div>
	<h3 class="buyer-card__title"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h3>
	<p class="buyer-card__summary"><?php echo esc_html( wp_trim_words( get_the_content( null, false, $dh_id ), 22 ) ); ?></p>
	<dl class="buyer-card__facts">
		<div>
			<dt><?php esc_html_e( 'Budget', 'dealharbor' ); ?></dt>
			<dd class="is-price"><?php echo esc_html( dh_budget_label( $dh_id ) ); ?></dd>
		</div>
		<div>
			<dt><?php esc_html_e( 'Industry', 'dealharbor' ); ?></dt>
			<dd><?php echo esc_html( $dh_industry ? $dh_industry->name : __( 'Any', 'dealharbor' ) ); ?></dd>
		</div>
		<div>
			<dt><?php esc_html_e( 'Location', 'dealharbor' ); ?></dt>
			<dd><?php echo esc_html( $dh_location ? $dh_location->name : __( 'Pan India', 'dealharbor' ) ); ?></dd>
		</div>
	</dl>
</article>

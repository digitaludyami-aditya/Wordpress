<?php
/**
 * Business listing card. Expects the global $post to be a listing.
 *
 * @package DealHarbor
 */

$dh_id       = get_the_ID();
$dh_status   = bm_get( 'listing_status', $dh_id );
$dh_location = bm_primary_term( 'business_location', $dh_id );
$dh_industry = bm_primary_term( 'industry', $dh_id );
$dh_summary  = has_excerpt( $dh_id ) ? get_the_excerpt( $dh_id ) : wp_trim_words( get_the_content( null, false, $dh_id ), 24 );
$dh_deal     = dh_deal_label( $dh_id );
?>
<article <?php post_class( 'listing-card is-' . sanitize_html_class( $dh_status ) ); ?>>
	<div class="listing-card__media">
		<a href="<?php the_permalink(); ?>" tabindex="-1" aria-hidden="true"><?php dh_listing_media( $dh_id ); ?></a>
		<div class="listing-card__badges">
			<?php if ( bm_get( 'featured', $dh_id ) ) : ?>
				<span class="badge badge--featured"><?php esc_html_e( 'Featured', 'dealharbor' ); ?></span>
			<?php endif; ?>
			<?php if ( bm_get( 'verified', $dh_id ) ) : ?>
				<span class="badge badge--verified"><?php echo dh_check_icon(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php esc_html_e( 'Verified', 'dealharbor' ); ?></span>
			<?php endif; ?>
			<?php if ( 'active' !== $dh_status ) : ?>
				<span class="badge badge--<?php echo esc_attr( $dh_status ); ?>"><?php echo esc_html( bm_status_label( $dh_status ) ); ?></span>
			<?php endif; ?>
		</div>
		<?php bm_save_button( $dh_id, 'icon' ); ?>
	</div>

	<div class="listing-card__body">
		<p class="listing-card__meta">
			<?php if ( $dh_location ) : ?>
				<span class="listing-card__loc">
					<svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 21s-7-6.2-7-11.5A7 7 0 0 1 19 9.5C19 14.8 12 21 12 21z"/><circle cx="12" cy="9.5" r="2.5"/></svg>
					<?php echo esc_html( $dh_location->name ); ?>
				</span>
			<?php endif; ?>
			<?php if ( $dh_industry ) : ?>
				<span class="listing-card__ind"><?php echo esc_html( $dh_industry->name ); ?></span>
			<?php endif; ?>
		</p>

		<?php if ( $dh_deal ) : ?>
			<p class="listing-card__deal"><?php echo esc_html( $dh_deal ); ?></p>
		<?php endif; ?>
		<h3 class="listing-card__title"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h3>
		<p class="listing-card__summary"><?php echo esc_html( $dh_summary ); ?></p>

		<dl class="listing-card__figures">
			<div>
				<dt><?php esc_html_e( 'Asking', 'dealharbor' ); ?></dt>
				<dd class="is-price"><?php echo esc_html( bm_money( bm_get( 'asking_price', $dh_id ), true ) ); ?></dd>
			</div>
			<div>
				<dt><?php esc_html_e( 'Net profit', 'dealharbor' ); ?></dt>
				<dd><?php echo esc_html( bm_money( bm_get( 'cash_flow', $dh_id ), true ) ); ?></dd>
			</div>
			<div>
				<dt><?php esc_html_e( 'Turnover', 'dealharbor' ); ?></dt>
				<dd><?php echo esc_html( bm_money( bm_get( 'gross_revenue', $dh_id ), true ) ); ?></dd>
			</div>
		</dl>
	</div>
</article>

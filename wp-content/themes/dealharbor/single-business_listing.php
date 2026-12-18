<?php
/**
 * Single business listing.
 *
 * @package DealHarbor
 */

get_header();

while ( have_posts() ) :
	the_post();
	$dh_id       = get_the_ID();
	$dh_status   = bm_get( 'listing_status' );
	$dh_location = bm_primary_term( 'business_location' );
	$dh_industry = bm_primary_term( 'industry' );
	$dh_multiple = bm_multiple();
	$dh_year     = bm_get( 'year_established' );
	$dh_staff    = bm_get( 'employees' );
	$dh_seller   = get_userdata( (int) get_post_field( 'post_author', $dh_id ) );

	$dh_figures = array(
		array( __( 'Asking price', 'dealharbor' ), bm_money( bm_get( 'asking_price' ) ), 'is-primary' ),
		array( __( 'Annual turnover', 'dealharbor' ), bm_money( bm_get( 'gross_revenue' ) ), '' ),
		array( __( 'Net profit / owner earnings', 'dealharbor' ), bm_money( bm_get( 'cash_flow' ) ), '' ),
		array( __( 'EBITDA', 'dealharbor' ), bm_money( bm_get( 'ebitda' ) ), '' ),
		array( __( 'Inventory', 'dealharbor' ), bm_money( bm_get( 'inventory_value' ) ), '' ),
		array( __( 'Plant & equipment', 'dealharbor' ), bm_money( bm_get( 'ffe_value' ) ), '' ),
	);

	$dh_yes_no = array(
		'seller_financing'     => __( 'Deferred payment possible', 'dealharbor' ),
		'real_estate_included' => __( 'Land / building included', 'dealharbor' ),
		'relocatable'          => __( 'Relocatable', 'dealharbor' ),
		'home_based'           => __( 'Can be run remotely', 'dealharbor' ),
	);
	$dh_deal   = dh_deal_label( $dh_id );
	?>

	<article <?php post_class( 'listing-single' ); ?>>
		<section class="page-hero page-hero--listing">
			<div class="container">
				<nav class="breadcrumbs" aria-label="<?php esc_attr_e( 'Breadcrumb', 'dealharbor' ); ?>">
					<a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Home', 'dealharbor' ); ?></a>
					<span aria-hidden="true">/</span>
					<a href="<?php echo esc_url( bm_archive_url() ); ?>"><?php esc_html_e( 'Businesses for sale', 'dealharbor' ); ?></a>
					<?php if ( $dh_industry ) : ?>
						<span aria-hidden="true">/</span>
						<a href="<?php echo esc_url( get_term_link( $dh_industry ) ); ?>"><?php echo esc_html( $dh_industry->name ); ?></a>
					<?php endif; ?>
				</nav>

				<div class="listing-head">
					<div>
						<div class="listing-head__badges">
							<span class="badge badge--<?php echo esc_attr( $dh_status ); ?> badge--status"><?php echo esc_html( bm_status_label( $dh_status ) ); ?></span>
							<?php if ( $dh_deal ) : ?>
								<span class="badge badge--deal"><?php echo esc_html( $dh_deal ); ?></span>
							<?php endif; ?>
							<?php if ( bm_get( 'verified' ) ) : ?>
								<span class="badge badge--verified"><?php echo dh_check_icon(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php esc_html_e( 'Verified', 'dealharbor' ); ?></span>
							<?php endif; ?>
							<?php if ( bm_get( 'featured' ) ) : ?>
								<span class="badge badge--featured"><?php esc_html_e( 'Featured', 'dealharbor' ); ?></span>
							<?php endif; ?>
						</div>
						<h1 class="page-title"><?php the_title(); ?></h1>
						<p class="listing-head__meta">
							<?php if ( $dh_location ) : ?>
								<a href="<?php echo esc_url( get_term_link( $dh_location ) ); ?>">
									<svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 21s-7-6.2-7-11.5A7 7 0 0 1 19 9.5C19 14.8 12 21 12 21z"/><circle cx="12" cy="9.5" r="2.5"/></svg>
									<?php echo esc_html( $dh_location->name ); ?>
								</a>
							<?php endif; ?>
							<?php if ( $dh_industry ) : ?>
								<span><?php echo esc_html( $dh_industry->name ); ?></span>
							<?php endif; ?>
							<span>
								<?php
								/* translators: %s: listing ID */
								printf( esc_html__( 'Listing #%s', 'dealharbor' ), esc_html( (string) $dh_id ) );
								?>
							</span>
						</p>
					</div>
					<?php bm_save_button( $dh_id, 'full' ); ?>
				</div>
			</div>
		</section>

		<div class="container listing-layout">
			<div class="listing-layout__main">
				<?php bm_notice(); ?>

				<div class="listing-media">
					<?php dh_listing_media( $dh_id, 'dh-hero' ); ?>
				</div>

				<section class="panel" aria-labelledby="financials-title">
					<h2 id="financials-title" class="panel__title"><?php esc_html_e( 'Financial overview', 'dealharbor' ); ?></h2>
					<dl class="figure-grid">
						<?php foreach ( $dh_figures as $figure ) : ?>
							<div class="figure <?php echo esc_attr( $figure[2] ); ?>">
								<dt><?php echo esc_html( $figure[0] ); ?></dt>
								<dd><?php echo esc_html( $figure[1] ); ?></dd>
							</div>
						<?php endforeach; ?>
					</dl>
					<?php if ( $dh_multiple ) : ?>
						<p class="panel__note">
							<?php
							/* translators: %s: multiple, e.g. 2.7x */
							printf( esc_html__( 'Asking price is %s annual net profit.', 'dealharbor' ), '<strong>' . esc_html( $dh_multiple ) . '</strong>' );
							?>
						</p>
					<?php endif; ?>
				</section>

				<section class="panel" aria-labelledby="overview-title">
					<h2 id="overview-title" class="panel__title"><?php esc_html_e( 'Business overview', 'dealharbor' ); ?></h2>
					<div class="entry-content">
						<?php the_content(); ?>
					</div>
				</section>

				<section class="panel" aria-labelledby="details-title">
					<h2 id="details-title" class="panel__title"><?php esc_html_e( 'Details', 'dealharbor' ); ?></h2>
					<dl class="detail-list">
						<?php if ( $dh_year ) : ?>
							<div><dt><?php esc_html_e( 'Established', 'dealharbor' ); ?></dt><dd><?php echo esc_html( $dh_year ); ?> <span class="muted">(<?php echo esc_html( sprintf( /* translators: %d: years */ _n( '%d year', '%d years', max( 1, (int) gmdate( 'Y' ) - (int) $dh_year ), 'dealharbor' ), max( 1, (int) gmdate( 'Y' ) - (int) $dh_year ) ) ); ?>)</span></dd></div>
						<?php endif; ?>
						<?php if ( '' !== $dh_staff ) : ?>
							<div><dt><?php esc_html_e( 'Employees', 'dealharbor' ); ?></dt><dd><?php echo esc_html( number_format_i18n( (int) $dh_staff ) ); ?></dd></div>
						<?php endif; ?>
						<?php if ( bm_get( 'reason_for_selling' ) ) : ?>
							<div><dt><?php esc_html_e( 'Reason for selling', 'dealharbor' ); ?></dt><dd><?php echo esc_html( bm_get( 'reason_for_selling' ) ); ?></dd></div>
						<?php endif; ?>
						<?php if ( bm_get( 'facilities' ) ) : ?>
							<div><dt><?php esc_html_e( 'Facilities', 'dealharbor' ); ?></dt><dd><?php echo esc_html( bm_get( 'facilities' ) ); ?></dd></div>
						<?php endif; ?>
						<?php if ( bm_get( 'support_training' ) ) : ?>
							<div><dt><?php esc_html_e( 'Support & training', 'dealharbor' ); ?></dt><dd><?php echo esc_html( bm_get( 'support_training' ) ); ?></dd></div>
						<?php endif; ?>
					</dl>
					<ul class="feature-chips">
						<?php foreach ( $dh_yes_no as $key => $label ) : ?>
							<?php $dh_on = (bool) bm_get( $key ); ?>
							<li class="<?php echo $dh_on ? 'is-yes' : 'is-no'; ?>">
								<?php if ( $dh_on ) : ?>
									<svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true"><path d="M5 12.5l4.2 4.2L19 7"/></svg>
								<?php else : ?>
									<svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true"><path d="M7 7l10 10M17 7L7 17"/></svg>
								<?php endif; ?>
								<?php echo esc_html( $label ); ?>
								<span class="screen-reader-text"><?php echo $dh_on ? esc_html__( 'Yes', 'dealharbor' ) : esc_html__( 'No', 'dealharbor' ); ?></span>
							</li>
						<?php endforeach; ?>
					</ul>
				</section>
			</div>

			<aside class="listing-layout__side">
				<div class="contact-card" id="contact">
					<p class="contact-card__label">
						<?php
						$dh_stake = (int) bm_get( 'stake_percent' );
						if ( $dh_stake && $dh_stake < 100 && in_array( bm_get( 'deal_type' ), array( 'majority', 'minority' ), true ) ) {
							/* translators: %d: stake percentage */
							printf( esc_html__( 'Asking price for %d%% stake', 'dealharbor' ), (int) $dh_stake );
						} else {
							esc_html_e( 'Asking price', 'dealharbor' );
						}
						?>
					</p>
					<p class="contact-card__price"><?php echo esc_html( bm_money( bm_get( 'asking_price' ), true ) ); ?></p>
					<p class="contact-card__full muted"><?php echo esc_html( bm_money( bm_get( 'asking_price' ) ) ); ?></p>
					<?php if ( 'sold' === $dh_status ) : ?>
						<div class="bm-notice bm-notice--info"><?php esc_html_e( 'This business has been sold. Browse similar opportunities below.', 'dealharbor' ); ?></div>
						<a class="btn btn--primary btn--block" href="<?php echo esc_url( $dh_industry ? get_term_link( $dh_industry ) : bm_archive_url() ); ?>"><?php esc_html_e( 'See similar businesses', 'dealharbor' ); ?></a>
					<?php else : ?>
						<h2 class="contact-card__title"><?php esc_html_e( 'Interested? Contact the seller', 'dealharbor' ); ?></h2>
						<p class="contact-card__hint"><?php esc_html_e( 'Your expression of interest goes straight to the seller under NDA. Most sellers reply within 2 business days.', 'dealharbor' ); ?></p>
						<?php bm_inquiry_form( $dh_id ); ?>
					<?php endif; ?>
				</div>

				<div class="side-card">
					<p class="side-card__title"><?php esc_html_e( 'Listed by', 'dealharbor' ); ?></p>
					<div class="seller">
						<?php echo get_avatar( $dh_seller ? $dh_seller->ID : 0, 44, '', '', array( 'class' => 'seller__avatar' ) ); ?>
						<div>
							<strong><?php echo esc_html( $dh_seller ? $dh_seller->display_name : __( 'Private seller', 'dealharbor' ) ); ?></strong>
							<span class="muted">
								<?php
								/* translators: %s: date */
								printf( esc_html__( 'Listed %s', 'dealharbor' ), esc_html( get_the_date() ) );
								?>
							</span>
						</div>
					</div>
				</div>

				<div class="side-card side-card--tips">
					<p class="side-card__title"><?php esc_html_e( 'Buying checklist', 'dealharbor' ); ?></p>
					<ol>
						<li><?php esc_html_e( 'Sign an NDA and request the full information pack.', 'dealharbor' ); ?></li>
						<li><?php esc_html_e( 'Review 3 years of ITRs, audited financials and GST returns.', 'dealharbor' ); ?></li>
						<li><?php esc_html_e( 'Meet the owner and visit the premises.', 'dealharbor' ); ?></li>
						<li><?php esc_html_e( 'Sign a term sheet, complete legal & financial due diligence, then close.', 'dealharbor' ); ?></li>
					</ol>
				</div>
			</aside>
		</div>

		<?php
		$dh_related = $dh_industry ? new WP_Query(
			array(
				'post_type'      => 'business_listing',
				'posts_per_page' => 3,
				'post__not_in'   => array( $dh_id ),
				'tax_query'      => array( // phpcs:ignore WordPress.DB.SlowDBQuery
					array(
						'taxonomy' => 'industry',
						'terms'    => $dh_industry->term_id,
					),
				),
				'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery
					array(
						'key'     => '_bm_listing_status',
						'value'   => 'sold',
						'compare' => '!=',
					),
				),
			)
		) : null;

		if ( ! $dh_related || ! $dh_related->have_posts() ) {
			$dh_related = new WP_Query(
				array(
					'post_type'      => 'business_listing',
					'posts_per_page' => 3,
					'post__not_in'   => array( $dh_id ),
					'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery
						array(
							'key'     => '_bm_listing_status',
							'value'   => 'sold',
							'compare' => '!=',
						),
					),
				)
			);
		}
		?>
		<?php if ( $dh_related->have_posts() ) : ?>
			<section class="section section--tint">
				<div class="container">
					<div class="section-head">
						<h2 class="section-title"><?php esc_html_e( 'Similar opportunities', 'dealharbor' ); ?></h2>
						<a class="link-arrow" href="<?php echo esc_url( bm_archive_url() ); ?>"><?php esc_html_e( 'View all businesses', 'dealharbor' ); ?></a>
					</div>
					<div class="listing-grid listing-grid--3">
						<?php
						while ( $dh_related->have_posts() ) :
							$dh_related->the_post();
							get_template_part( 'template-parts/listing-card' );
						endwhile;
						wp_reset_postdata();
						?>
					</div>
				</div>
			</section>
		<?php endif; ?>
	</article>
	<?php
endwhile;

get_footer();

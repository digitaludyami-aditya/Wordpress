<?php
/**
 * Single buyer / investor request.
 *
 * @package DealHarbor
 */

get_header();

while ( have_posts() ) :
	the_post();
	$dh_id       = get_the_ID();
	$dh_types    = bm_buyer_types();
	$dh_type     = bm_get( 'buyer_type' );
	$dh_deals    = array( 'any' => __( 'Open to any structure', 'dealharbor' ) ) + bm_deal_types();
	$dh_deal     = bm_get( 'preferred_deal' );
	$dh_industry = bm_primary_term( 'industry' );
	$dh_location = bm_primary_term( 'business_location' );
	$dh_closed   = 'sold' === bm_get( 'listing_status' );
	?>
	<article <?php post_class( 'listing-single' ); ?>>
		<section class="page-hero page-hero--listing">
			<div class="container">
				<nav class="breadcrumbs" aria-label="<?php esc_attr_e( 'Breadcrumb', 'dealharbor' ); ?>">
					<a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Home', 'dealharbor' ); ?></a>
					<span aria-hidden="true">/</span>
					<a href="<?php echo esc_url( get_post_type_archive_link( 'buyer_request' ) ); ?>"><?php esc_html_e( 'Buyers & investors', 'dealharbor' ); ?></a>
				</nav>
				<div class="listing-head__badges">
					<span class="badge badge--deal"><?php echo esc_html( isset( $dh_types[ $dh_type ] ) ? $dh_types[ $dh_type ] : '' ); ?></span>
					<?php if ( bm_get( 'verified' ) ) : ?>
						<span class="badge badge--verified"><?php echo dh_check_icon(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php esc_html_e( 'Verified buyer', 'dealharbor' ); ?></span>
					<?php endif; ?>
					<?php if ( $dh_closed ) : ?>
						<span class="badge badge--sold"><?php esc_html_e( 'Closed', 'dealharbor' ); ?></span>
					<?php endif; ?>
				</div>
				<h1 class="page-title"><?php the_title(); ?></h1>
				<p class="listing-head__meta">
					<span>
						<?php
						/* translators: %s: date */
						printf( esc_html__( 'Posted %s', 'dealharbor' ), esc_html( get_the_date() ) );
						?>
					</span>
					<span>
						<?php
						/* translators: %s: request ID */
						printf( esc_html__( 'Request #%s', 'dealharbor' ), esc_html( (string) $dh_id ) );
						?>
					</span>
				</p>
			</div>
		</section>

		<div class="container listing-layout">
			<div class="listing-layout__main">
				<?php bm_notice(); ?>
				<section class="panel">
					<h2 class="panel__title"><?php esc_html_e( 'Acquisition criteria', 'dealharbor' ); ?></h2>
					<dl class="figure-grid">
						<div class="figure is-primary"><dt><?php esc_html_e( 'Budget', 'dealharbor' ); ?></dt><dd><?php echo esc_html( dh_budget_label( $dh_id ) ); ?></dd></div>
						<div class="figure"><dt><?php esc_html_e( 'Industry', 'dealharbor' ); ?></dt><dd class="is-text"><?php echo esc_html( $dh_industry ? $dh_industry->name : __( 'Any', 'dealharbor' ) ); ?></dd></div>
						<div class="figure"><dt><?php esc_html_e( 'Location', 'dealharbor' ); ?></dt><dd class="is-text"><?php echo esc_html( $dh_location ? $dh_location->name : __( 'Pan India', 'dealharbor' ) ); ?></dd></div>
					</dl>
					<p class="panel__note">
						<?php esc_html_e( 'Preferred deal:', 'dealharbor' ); ?>
						<strong><?php echo esc_html( isset( $dh_deals[ $dh_deal ] ) ? $dh_deals[ $dh_deal ] : $dh_deals['any'] ); ?></strong>
					</p>
				</section>
				<section class="panel">
					<h2 class="panel__title"><?php esc_html_e( 'About this buyer', 'dealharbor' ); ?></h2>
					<div class="entry-content"><?php echo wp_kses_post( wpautop( get_the_content() ) ); ?></div>
				</section>
			</div>

			<aside class="listing-layout__side">
				<div class="contact-card" id="contact">
					<?php if ( $dh_closed ) : ?>
						<div class="bm-notice bm-notice--info"><?php esc_html_e( 'This buyer is no longer looking.', 'dealharbor' ); ?></div>
					<?php else : ?>
						<h2 class="contact-card__title contact-card__title--first"><?php esc_html_e( 'Own a matching business?', 'dealharbor' ); ?></h2>
						<p class="contact-card__hint"><?php esc_html_e( 'Introduce your business to this buyer. Your message is private and only shared with them.', 'dealharbor' ); ?></p>
						<?php bm_inquiry_form( $dh_id ); ?>
					<?php endif; ?>
				</div>
				<div class="side-card">
					<p class="side-card__title"><?php esc_html_e( 'Selling your business?', 'dealharbor' ); ?></p>
					<p class="muted"><?php esc_html_e( 'List it once and let every active buyer find you.', 'dealharbor' ); ?></p>
					<a class="btn btn--ghost btn--block" href="<?php echo esc_url( bm_page_url( 'submit' ) ); ?>"><?php esc_html_e( 'List your business', 'dealharbor' ); ?></a>
				</div>
			</aside>
		</div>
	</article>
	<?php
endwhile;

get_footer();

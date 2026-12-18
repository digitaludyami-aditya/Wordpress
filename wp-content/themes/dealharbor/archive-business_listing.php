<?php
/**
 * Businesses for sale: archive with filters (also used for industry/location archives).
 *
 * @package DealHarbor
 */

get_header();

global $wp_query;
$dh_f     = dh_filters();
$dh_total = (int) $wp_query->found_posts;

if ( is_tax() ) {
	$dh_term  = get_queried_object();
	$dh_title = is_tax( 'industry' )
		/* translators: %s: industry name */
		? sprintf( __( '%s businesses for sale', 'dealharbor' ), $dh_term->name )
		/* translators: %s: location name */
		: sprintf( __( 'Businesses for sale in %s', 'dealharbor' ), $dh_term->name );
	$dh_intro = term_description();
} else {
	$dh_title = 'sold' === $dh_f['status'] ? __( 'Recently sold businesses', 'dealharbor' ) : __( 'Businesses for sale', 'dealharbor' );
	$dh_intro = '';
}

// Map filters to their URL parameter names (used to keep filters when sorting).
$dh_params = array(
	'keyword'      => 'keyword',
	'industry'     => 'bm_industry',
	'location'     => 'bm_location',
	'min_price'    => 'min_price',
	'max_price'    => 'max_price',
	'min_cashflow' => 'min_cashflow',
	'status'       => 'bm_status',
	'financing'    => 'financing',
	'deal'         => 'deal',
);
$dh_sorts  = array(
	'newest'        => __( 'Newest first', 'dealharbor' ),
	'price_asc'     => __( 'Price: low to high', 'dealharbor' ),
	'price_desc'    => __( 'Price: high to low', 'dealharbor' ),
	'cashflow_desc' => __( 'Highest net profit', 'dealharbor' ),
	'revenue_desc'  => __( 'Highest turnover', 'dealharbor' ),
);
?>

<section class="page-hero page-hero--compact">
	<div class="container">
		<nav class="breadcrumbs" aria-label="<?php esc_attr_e( 'Breadcrumb', 'dealharbor' ); ?>">
			<a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Home', 'dealharbor' ); ?></a>
			<span aria-hidden="true">/</span>
			<?php if ( is_tax() ) : ?>
				<a href="<?php echo esc_url( bm_archive_url() ); ?>"><?php esc_html_e( 'Businesses for sale', 'dealharbor' ); ?></a>
				<span aria-hidden="true">/</span>
				<span aria-current="page"><?php echo esc_html( get_queried_object()->name ); ?></span>
			<?php else : ?>
				<span aria-current="page"><?php esc_html_e( 'Businesses for sale', 'dealharbor' ); ?></span>
			<?php endif; ?>
		</nav>
		<h1 class="page-title"><?php echo esc_html( $dh_title ); ?></h1>
		<?php if ( $dh_intro ) : ?>
			<div class="page-intro"><?php echo wp_kses_post( $dh_intro ); ?></div>
		<?php else : ?>
			<p class="page-intro"><?php esc_html_e( 'Running businesses, stake sales and franchise resales from owners across India. Filter by industry, city, deal type, price and profit.', 'dealharbor' ); ?></p>
		<?php endif; ?>
	</div>
</section>

<div class="container archive-layout">
	<aside class="archive-layout__sidebar" id="filters">
		<?php get_template_part( 'template-parts/listing-filters' ); ?>
	</aside>

	<div class="archive-layout__results">
		<?php bm_notice(); ?>

		<div class="results-bar">
			<p class="results-bar__count">
				<?php
				printf(
					/* translators: %s: number of businesses */
					esc_html( _n( '%s business', '%s businesses', $dh_total, 'dealharbor' ) ),
					'<strong>' . esc_html( number_format_i18n( $dh_total ) ) . '</strong>'
				);
				?>
			</p>
			<a class="btn btn--ghost btn--sm results-bar__filters" href="#filters"><?php esc_html_e( 'Filters', 'dealharbor' ); ?></a>
			<form class="results-bar__sort" method="get" action="<?php echo esc_url( bm_archive_url() ); ?>">
				<?php foreach ( $dh_params as $key => $param ) : ?>
					<?php if ( ! empty( $dh_f[ $key ] ) && ! ( 'status' === $key && 'available' === $dh_f[ $key ] ) ) : ?>
						<input type="hidden" name="<?php echo esc_attr( $param ); ?>" value="<?php echo esc_attr( $dh_f[ $key ] ); ?>">
					<?php endif; ?>
				<?php endforeach; ?>
				<label for="sort"><?php esc_html_e( 'Sort by', 'dealharbor' ); ?></label>
				<select id="sort" name="sort" data-autosubmit>
					<?php foreach ( $dh_sorts as $value => $label ) : ?>
						<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $dh_f['sort'], $value ); ?>><?php echo esc_html( $label ); ?></option>
					<?php endforeach; ?>
				</select>
				<noscript><button type="submit" class="btn btn--sm"><?php esc_html_e( 'Sort', 'dealharbor' ); ?></button></noscript>
			</form>
		</div>

		<?php if ( have_posts() ) : ?>
			<div class="listing-grid">
				<?php
				while ( have_posts() ) :
					the_post();
					get_template_part( 'template-parts/listing-card' );
				endwhile;
				?>
			</div>

			<?php
			the_posts_pagination(
				array(
					'mid_size'  => 1,
					'prev_text' => __( '← Previous', 'dealharbor' ),
					'next_text' => __( 'Next →', 'dealharbor' ),
				)
			);
			?>
		<?php else : ?>
			<div class="empty-state">
				<?php echo dh_industry_icon( 'search', 40 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<h2><?php esc_html_e( 'No businesses match those filters', 'dealharbor' ); ?></h2>
				<p><?php esc_html_e( 'Try widening your price range or choosing a different location. New businesses are listed every week.', 'dealharbor' ); ?></p>
				<a class="btn btn--primary" href="<?php echo esc_url( bm_archive_url() ); ?>"><?php esc_html_e( 'Clear all filters', 'dealharbor' ); ?></a>
			</div>
		<?php endif; ?>
	</div>
</div>

<?php
get_footer();

<?php
/**
 * Buyers & investors: acquisition requests archive.
 *
 * @package DealHarbor
 */

get_header();

global $wp_query;
$dh_f     = dh_filters();
$dh_total = (int) $wp_query->found_posts;
$dh_url   = get_post_type_archive_link( 'buyer_request' );
?>

<section class="page-hero page-hero--compact">
	<div class="container">
		<nav class="breadcrumbs" aria-label="<?php esc_attr_e( 'Breadcrumb', 'dealharbor' ); ?>">
			<a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Home', 'dealharbor' ); ?></a>
			<span aria-hidden="true">/</span>
			<span aria-current="page"><?php esc_html_e( 'Buyers & investors', 'dealharbor' ); ?></span>
		</nav>
		<div class="page-hero__split">
			<div>
				<h1 class="page-title"><?php esc_html_e( 'Buyers & investors looking to acquire', 'dealharbor' ); ?></h1>
				<p class="page-intro"><?php esc_html_e( 'Business owners: browse what buyers want and contact the ones that match your business, confidentially.', 'dealharbor' ); ?></p>
			</div>
			<a class="btn btn--primary" href="<?php echo esc_url( bm_page_url( 'buyer_submit' ) ); ?>"><?php esc_html_e( 'Post what you want to buy', 'dealharbor' ); ?></a>
		</div>
	</div>
</section>

<div class="container archive-layout">
	<aside class="archive-layout__sidebar" id="filters">
		<form class="filters" method="get" action="<?php echo esc_url( $dh_url ); ?>" role="search" aria-label="<?php esc_attr_e( 'Filter buyers', 'dealharbor' ); ?>">
			<div class="filters__head">
				<h2 class="filters__title"><?php esc_html_e( 'Filters', 'dealharbor' ); ?></h2>
				<a class="filters__reset" href="<?php echo esc_url( $dh_url ); ?>"><?php esc_html_e( 'Reset', 'dealharbor' ); ?></a>
			</div>
			<div class="field">
				<label for="b-keyword"><?php esc_html_e( 'Keyword', 'dealharbor' ); ?></label>
				<input id="b-keyword" type="search" name="keyword" value="<?php echo esc_attr( $dh_f['keyword'] ); ?>">
			</div>
			<div class="field">
				<label for="b-industry"><?php esc_html_e( 'Industry', 'dealharbor' ); ?></label>
				<select id="b-industry" name="bm_industry">
					<option value=""><?php esc_html_e( 'All industries', 'dealharbor' ); ?></option>
					<?php foreach ( dh_terms( 'industry' ) as $term ) : ?>
						<option value="<?php echo esc_attr( $term->slug ); ?>" <?php selected( $dh_f['industry'], $term->slug ); ?>><?php echo esc_html( $term->name ); ?></option>
					<?php endforeach; ?>
				</select>
			</div>
			<div class="field">
				<label for="b-location"><?php esc_html_e( 'Location', 'dealharbor' ); ?></label>
				<select id="b-location" name="bm_location">
					<option value=""><?php esc_html_e( 'Anywhere', 'dealharbor' ); ?></option>
					<?php foreach ( dh_terms( 'business_location', array( 'hide_empty' => true ) ) as $term ) : ?>
						<option value="<?php echo esc_attr( $term->slug ); ?>" <?php selected( $dh_f['location'], $term->slug ); ?>><?php echo esc_html( $term->name ); ?></option>
					<?php endforeach; ?>
				</select>
			</div>
			<div class="field">
				<label for="b-type"><?php esc_html_e( 'Buyer type', 'dealharbor' ); ?></label>
				<select id="b-type" name="buyer_type">
					<option value=""><?php esc_html_e( 'All buyers', 'dealharbor' ); ?></option>
					<?php foreach ( bm_buyer_types() as $value => $label ) : ?>
						<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $dh_f['buyer_type'], $value ); ?>><?php echo esc_html( $label ); ?></option>
					<?php endforeach; ?>
				</select>
			</div>
			<div class="field">
				<label for="b-budget"><?php esc_html_e( 'Can spend at least', 'dealharbor' ); ?></label>
				<select id="b-budget" name="budget">
					<option value=""><?php esc_html_e( 'Any budget', 'dealharbor' ); ?></option>
					<?php foreach ( bm_price_options() as $value => $label ) : ?>
						<option value="<?php echo (int) $value; ?>" <?php selected( $dh_f['budget'], $value ); ?>><?php echo esc_html( $label ); ?></option>
					<?php endforeach; ?>
				</select>
			</div>
			<button class="btn btn--primary btn--block" type="submit"><?php esc_html_e( 'Show buyers', 'dealharbor' ); ?></button>
		</form>
	</aside>

	<div class="archive-layout__results">
		<div class="results-bar">
			<p class="results-bar__count">
				<?php
				printf(
					/* translators: %s: number of buyers */
					esc_html( _n( '%s active buyer', '%s active buyers', $dh_total, 'dealharbor' ) ),
					'<strong>' . esc_html( number_format_i18n( $dh_total ) ) . '</strong>'
				);
				?>
			</p>
			<a class="btn btn--ghost btn--sm results-bar__filters" href="#filters"><?php esc_html_e( 'Filters', 'dealharbor' ); ?></a>
		</div>

		<?php if ( have_posts() ) : ?>
			<div class="buyer-grid">
				<?php
				while ( have_posts() ) :
					the_post();
					get_template_part( 'template-parts/buyer-card' );
				endwhile;
				?>
			</div>
			<?php the_posts_pagination( array( 'mid_size' => 1 ) ); ?>
		<?php else : ?>
			<div class="empty-state">
				<h2><?php esc_html_e( 'No buyers match those filters yet', 'dealharbor' ); ?></h2>
				<p><?php esc_html_e( 'List your business and buyers will find you, or try different filters.', 'dealharbor' ); ?></p>
				<a class="btn btn--primary" href="<?php echo esc_url( bm_page_url( 'submit' ) ); ?>"><?php esc_html_e( 'List your business', 'dealharbor' ); ?></a>
			</div>
		<?php endif; ?>
	</div>
</div>

<?php
get_footer();

<?php
/**
 * Homepage.
 *
 * @package DealHarbor
 */

get_header();

$dh_market     = dh_has_market();
$dh_stats      = dh_market_stats();
$dh_industries = dh_terms(
	'industry',
	array(
		'hide_empty' => false,
		'orderby'    => 'count',
		'order'      => 'DESC',
		'number'     => 8,
	)
);
$dh_locations  = dh_terms( 'business_location', array( 'hide_empty' => true ) );

$dh_featured = null;
$dh_latest   = null;
$dh_buyers   = null;
if ( $dh_market ) {
	$dh_available = array(
		'key'     => '_bm_listing_status',
		'value'   => array( 'active', 'under_offer' ),
		'compare' => 'IN',
	);
	$dh_featured  = new WP_Query(
		array(
			'post_type'      => 'business_listing',
			'posts_per_page' => 3,
			'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery
				$dh_available,
				array(
					'key'   => '_bm_featured',
					'value' => '1',
				),
			),
		)
	);
	$dh_exclude   = wp_list_pluck( $dh_featured->posts, 'ID' );
	$dh_latest    = new WP_Query(
		array(
			'post_type'      => 'business_listing',
			'posts_per_page' => 6,
			'post__not_in'   => $dh_exclude,
			'meta_query'     => array( $dh_available ), // phpcs:ignore WordPress.DB.SlowDBQuery
		)
	);
	$dh_buyers    = new WP_Query(
		array(
			'post_type'      => 'buyer_request',
			'posts_per_page' => 4,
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

<section class="hero">
	<div class="hero__bg" aria-hidden="true"></div>
	<div class="container hero__inner">
		<p class="eyebrow eyebrow--light"><?php esc_html_e( "India's marketplace for buying, selling & investing in businesses", 'dealharbor' ); ?></p>
		<h1 class="hero__title"><?php esc_html_e( 'Buy a business you believe in. Sell the one you built.', 'dealharbor' ); ?></h1>
		<p class="hero__lead"><?php esc_html_e( 'Explore running businesses, stake sales and franchise resales with real financials, or list yours confidentially and meet serious buyers and investors.', 'dealharbor' ); ?></p>

		<?php if ( $dh_market ) : ?>
			<form class="hero-search" method="get" action="<?php echo esc_url( bm_archive_url() ); ?>" role="search">
				<div class="hero-search__field hero-search__field--grow">
					<label for="hs-keyword"><?php esc_html_e( 'What are you looking for?', 'dealharbor' ); ?></label>
					<input id="hs-keyword" type="search" name="keyword" placeholder="<?php esc_attr_e( 'Café, school, SaaS, factory…', 'dealharbor' ); ?>">
				</div>
				<div class="hero-search__field">
					<label for="hs-industry"><?php esc_html_e( 'Industry', 'dealharbor' ); ?></label>
					<select id="hs-industry" name="bm_industry">
						<option value=""><?php esc_html_e( 'All industries', 'dealharbor' ); ?></option>
						<?php foreach ( dh_terms( 'industry' ) as $term ) : ?>
							<option value="<?php echo esc_attr( $term->slug ); ?>"><?php echo esc_html( $term->name ); ?></option>
						<?php endforeach; ?>
					</select>
				</div>
				<div class="hero-search__field">
					<label for="hs-location"><?php esc_html_e( 'City', 'dealharbor' ); ?></label>
					<select id="hs-location" name="bm_location">
						<option value=""><?php esc_html_e( 'All of India', 'dealharbor' ); ?></option>
						<?php foreach ( $dh_locations as $term ) : ?>
							<option value="<?php echo esc_attr( $term->slug ); ?>"><?php echo esc_html( $term->name ); ?></option>
						<?php endforeach; ?>
					</select>
				</div>
				<div class="hero-search__field">
					<label for="hs-price"><?php esc_html_e( 'Max price', 'dealharbor' ); ?></label>
					<select id="hs-price" name="max_price">
						<option value=""><?php esc_html_e( 'Any price', 'dealharbor' ); ?></option>
						<?php foreach ( bm_price_options() as $value => $label ) : ?>
							<option value="<?php echo (int) $value; ?>"><?php echo esc_html( $label ); ?></option>
						<?php endforeach; ?>
					</select>
				</div>
				<button class="btn btn--accent hero-search__submit" type="submit">
					<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/></svg>
					<?php esc_html_e( 'Search', 'dealharbor' ); ?>
				</button>
			</form>

			<dl class="hero-stats">
				<div>
					<dt><?php esc_html_e( 'Businesses for sale', 'dealharbor' ); ?></dt>
					<dd><?php echo esc_html( number_format_i18n( $dh_stats['count'] ) ); ?></dd>
				</div>
				<div>
					<dt><?php esc_html_e( 'Combined asking value', 'dealharbor' ); ?></dt>
					<dd><?php echo esc_html( $dh_stats['value'] > 0 ? bm_money( $dh_stats['value'], true ) : '—' ); ?></dd>
				</div>
				<div>
					<dt><?php esc_html_e( 'Industries', 'dealharbor' ); ?></dt>
					<dd><?php echo esc_html( number_format_i18n( $dh_stats['industries'] ) ); ?></dd>
				</div>
				<div>
					<dt><?php esc_html_e( 'Active buyers & investors', 'dealharbor' ); ?></dt>
					<dd><?php echo esc_html( number_format_i18n( $dh_buyers ? (int) $dh_buyers->found_posts : 0 ) ); ?></dd>
				</div>
			</dl>
		<?php endif; ?>
	</div>
</section>

<?php if ( $dh_market ) : ?>

	<?php if ( $dh_featured && $dh_featured->have_posts() ) : ?>
		<section class="section">
			<div class="container">
				<div class="section-head">
					<div>
						<p class="eyebrow"><?php esc_html_e( 'Hand-picked', 'dealharbor' ); ?></p>
						<h2 class="section-title"><?php esc_html_e( 'Featured opportunities', 'dealharbor' ); ?></h2>
					</div>
					<a class="link-arrow" href="<?php echo esc_url( bm_archive_url() ); ?>"><?php esc_html_e( 'Browse all businesses', 'dealharbor' ); ?></a>
				</div>
				<div class="listing-grid listing-grid--3">
					<?php
					while ( $dh_featured->have_posts() ) :
						$dh_featured->the_post();
						get_template_part( 'template-parts/listing-card' );
					endwhile;
					wp_reset_postdata();
					?>
				</div>
			</div>
		</section>
	<?php endif; ?>

	<?php if ( $dh_industries ) : ?>
		<section class="section section--tint">
			<div class="container">
				<div class="section-head">
					<div>
						<p class="eyebrow"><?php esc_html_e( 'Explore', 'dealharbor' ); ?></p>
						<h2 class="section-title"><?php esc_html_e( 'Browse by industry', 'dealharbor' ); ?></h2>
					</div>
				</div>
				<div class="industry-grid">
					<?php foreach ( $dh_industries as $term ) : ?>
						<a class="industry-tile" href="<?php echo esc_url( get_term_link( $term ) ); ?>" style="--h:<?php echo (int) dh_hue( $term->slug ); ?>">
							<span class="industry-tile__icon"><?php echo dh_industry_icon( $term->slug, 26 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
							<span class="industry-tile__name"><?php echo esc_html( $term->name ); ?></span>
							<span class="industry-tile__count">
								<?php
								/* translators: %s: number of listings */
								echo esc_html( sprintf( _n( '%s listing', '%s listings', $term->count, 'dealharbor' ), number_format_i18n( $term->count ) ) );
								?>
							</span>
						</a>
					<?php endforeach; ?>
				</div>
			</div>
		</section>
	<?php endif; ?>

	<?php if ( $dh_latest && $dh_latest->have_posts() ) : ?>
		<section class="section">
			<div class="container">
				<div class="section-head">
					<div>
						<p class="eyebrow"><?php esc_html_e( 'Just listed', 'dealharbor' ); ?></p>
						<h2 class="section-title"><?php esc_html_e( 'New on the market', 'dealharbor' ); ?></h2>
					</div>
					<a class="link-arrow" href="<?php echo esc_url( bm_archive_url() ); ?>"><?php esc_html_e( 'See every listing', 'dealharbor' ); ?></a>
				</div>
				<div class="listing-grid listing-grid--3">
					<?php
					while ( $dh_latest->have_posts() ) :
						$dh_latest->the_post();
						get_template_part( 'template-parts/listing-card' );
					endwhile;
					wp_reset_postdata();
					?>
				</div>
			</div>
		</section>
	<?php endif; ?>

	<?php if ( $dh_buyers && $dh_buyers->have_posts() ) : ?>
		<section class="section section--tint">
			<div class="container">
				<div class="section-head">
					<div>
						<p class="eyebrow"><?php esc_html_e( 'Buyers & investors', 'dealharbor' ); ?></p>
						<h2 class="section-title"><?php esc_html_e( 'Looking to acquire right now', 'dealharbor' ); ?></h2>
					</div>
					<a class="link-arrow" href="<?php echo esc_url( get_post_type_archive_link( 'buyer_request' ) ); ?>"><?php esc_html_e( 'See all buyer requests', 'dealharbor' ); ?></a>
				</div>
				<div class="buyer-grid buyer-grid--4">
					<?php
					while ( $dh_buyers->have_posts() ) :
						$dh_buyers->the_post();
						get_template_part( 'template-parts/buyer-card' );
					endwhile;
					wp_reset_postdata();
					?>
				</div>
			</div>
		</section>
	<?php endif; ?>

<?php endif; ?>

<section class="section section--dark" id="how-it-works">
	<div class="container">
		<div class="section-head section-head--center">
			<p class="eyebrow eyebrow--light"><?php esc_html_e( 'How it works', 'dealharbor' ); ?></p>
			<h2 class="section-title"><?php esc_html_e( 'A simpler way to change hands', 'dealharbor' ); ?></h2>
		</div>
		<div class="how-grid">
			<div class="how-col">
				<h3 class="how-col__title"><?php esc_html_e( 'For buyers', 'dealharbor' ); ?></h3>
				<ol class="steps">
					<li><strong><?php esc_html_e( 'Search with real numbers', 'dealharbor' ); ?></strong><span><?php esc_html_e( 'Filter by industry, city, deal type, asking price and profit. Every listing shows turnover and net profit up front.', 'dealharbor' ); ?></span></li>
					<li><strong><?php esc_html_e( 'Post what you want', 'dealharbor' ); ?></strong><span><?php esc_html_e( 'Publish an acquisition request with your budget and let matching sellers come to you.', 'dealharbor' ); ?></span></li>
					<li><strong><?php esc_html_e( 'Send an expression of interest', 'dealharbor' ); ?></strong><span><?php esc_html_e( 'Contact owners under NDA, then move to due diligence and a term sheet.', 'dealharbor' ); ?></span></li>
				</ol>
				<?php if ( $dh_market ) : ?>
					<a class="btn btn--light" href="<?php echo esc_url( bm_archive_url() ); ?>"><?php esc_html_e( 'Start browsing', 'dealharbor' ); ?></a>
				<?php endif; ?>
			</div>
			<div class="how-col">
				<h3 class="how-col__title"><?php esc_html_e( 'For sellers', 'dealharbor' ); ?></h3>
				<ol class="steps">
					<li><strong><?php esc_html_e( 'Create a confidential listing', 'dealharbor' ); ?></strong><span><?php esc_html_e( 'Describe your business without revealing its name. It takes about 10 minutes.', 'dealharbor' ); ?></span></li>
					<li><strong><?php esc_html_e( 'Get reviewed and go live', 'dealharbor' ); ?></strong><span><?php esc_html_e( 'Our team checks every listing for quality before it is published to buyers.', 'dealharbor' ); ?></span></li>
					<li><strong><?php esc_html_e( 'Talk to qualified buyers', 'dealharbor' ); ?></strong><span><?php esc_html_e( 'Sell outright, sell a stake or raise investment. Enquiries arrive in your inbox and dashboard with each buyer’s budget.', 'dealharbor' ); ?></span></li>
				</ol>
				<?php if ( $dh_market ) : ?>
					<a class="btn btn--accent" href="<?php echo esc_url( bm_page_url( 'submit' ) ); ?>"><?php esc_html_e( 'List your business', 'dealharbor' ); ?></a>
				<?php endif; ?>
			</div>
		</div>
	</div>
</section>

<section class="section" id="valuation">
	<div class="container valuation">
		<div class="valuation__copy">
			<p class="eyebrow"><?php esc_html_e( 'Free valuation estimate', 'dealharbor' ); ?></p>
			<h2 class="section-title"><?php esc_html_e( 'What could your business sell for?', 'dealharbor' ); ?></h2>
			<p><?php esc_html_e( 'Most small and mid-sized businesses sell for a multiple of their annual owner earnings: the net profit plus the owner’s salary and personal expenses run through the business.', 'dealharbor' ); ?></p>
			<p class="muted"><?php esc_html_e( 'This quick estimate uses typical market multiples. It is a starting point, not a formal valuation.', 'dealharbor' ); ?></p>
		</div>
		<form class="valuation__tool" id="valuation-tool" onsubmit="return false">
			<div class="field">
				<label for="v-sde"><?php esc_html_e( 'Annual net profit / owner earnings', 'dealharbor' ); ?></label>
				<div class="input-prefix">
					<span class="js-currency"><?php echo esc_html( function_exists( 'bm_setting' ) ? bm_setting( 'currency_symbol', '₹' ) : '₹' ); ?></span>
					<input id="v-sde" type="text" inputmode="numeric" value="50,00,000" autocomplete="off">
				</div>
			</div>
			<div class="field">
				<label for="v-sector"><?php esc_html_e( 'Type of business', 'dealharbor' ); ?></label>
				<select id="v-sector">
					<option value="1.8,2.8"><?php esc_html_e( 'Restaurant, café or retail store', 'dealharbor' ); ?></option>
					<option value="2.0,3.2"><?php esc_html_e( 'Trading or distribution', 'dealharbor' ); ?></option>
					<option value="2.2,3.5" selected><?php esc_html_e( 'Services business', 'dealharbor' ); ?></option>
					<option value="3.0,5.0"><?php esc_html_e( 'School, clinic or diagnostics', 'dealharbor' ); ?></option>
					<option value="3.0,5.0"><?php esc_html_e( 'Manufacturing', 'dealharbor' ); ?></option>
					<option value="3.5,6.0"><?php esc_html_e( 'D2C / FMCG brand', 'dealharbor' ); ?></option>
					<option value="4.0,8.0"><?php esc_html_e( 'Software / SaaS', 'dealharbor' ); ?></option>
				</select>
			</div>
			<div class="field">
				<label for="v-trend"><?php esc_html_e( 'Revenue trend (last 3 years)', 'dealharbor' ); ?></label>
				<select id="v-trend">
					<option value="0.85"><?php esc_html_e( 'Declining', 'dealharbor' ); ?></option>
					<option value="1" selected><?php esc_html_e( 'Stable', 'dealharbor' ); ?></option>
					<option value="1.12"><?php esc_html_e( 'Growing', 'dealharbor' ); ?></option>
					<option value="1.25"><?php esc_html_e( 'Growing fast (20%+ a year)', 'dealharbor' ); ?></option>
				</select>
			</div>
			<div class="field">
				<label for="v-owner"><?php esc_html_e( 'How involved is the owner?', 'dealharbor' ); ?></label>
				<select id="v-owner">
					<option value="0.9"><?php esc_html_e( 'Runs everything day to day', 'dealharbor' ); ?></option>
					<option value="1" selected><?php esc_html_e( 'Involved, with some staff support', 'dealharbor' ); ?></option>
					<option value="1.1"><?php esc_html_e( 'Manager in place — semi-absentee', 'dealharbor' ); ?></option>
				</select>
			</div>
			<div class="valuation__result" aria-live="polite">
				<p class="valuation__label"><?php esc_html_e( 'Estimated value range', 'dealharbor' ); ?></p>
				<p class="valuation__range" id="v-range">—</p>
				<p class="valuation__multiple muted" id="v-multiple"></p>
			</div>
			<?php if ( $dh_market ) : ?>
				<a class="btn btn--primary btn--block" href="<?php echo esc_url( bm_page_url( 'submit' ) ); ?>"><?php esc_html_e( 'List your business for free', 'dealharbor' ); ?></a>
				<a class="valuation__advisor" href="<?php echo esc_url( bm_page_url( 'advisor' ) ); ?>"><?php esc_html_e( 'Want a detailed valuation? Talk to an advisor', 'dealharbor' ); ?></a>
			<?php endif; ?>
		</form>
	</div>
</section>

<section class="section section--tint">
	<div class="container trust">
		<div class="trust__item">
			<span class="trust__icon"><svg viewBox="0 0 24 24" width="26" height="26" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M12 3l8 3v6c0 4.6-3.4 8.4-8 9-4.6-.6-8-4.4-8-9V6l8-3z"/><path d="M8.5 12l2.5 2.5 4.5-5"/></svg></span>
			<h3><?php esc_html_e( 'Confidential by design', 'dealharbor' ); ?></h3>
			<p><?php esc_html_e( 'List without revealing your name. Buyers agree to confidentiality before contacting you.', 'dealharbor' ); ?></p>
		</div>
		<div class="trust__item">
			<span class="trust__icon"><svg viewBox="0 0 24 24" width="26" height="26" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M4 19V5M4 19h16M8 15l3-4 3 2 5-6"/></svg></span>
			<h3><?php esc_html_e( 'Financials up front', 'dealharbor' ); ?></h3>
			<p><?php esc_html_e( 'Asking price, turnover, net profit and valuation multiples are shown on every listing.', 'dealharbor' ); ?></p>
		</div>
		<div class="trust__item">
			<span class="trust__icon"><svg viewBox="0 0 24 24" width="26" height="26" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21c1.2-4 4.3-6 8-6s6.8 2 8 6"/></svg></span>
			<h3><?php esc_html_e( 'Reviewed listings', 'dealharbor' ); ?></h3>
			<p><?php esc_html_e( 'Every listing is reviewed before it goes live, and “Verified” badges mark sellers whose documents we have checked.', 'dealharbor' ); ?></p>
		</div>
	</div>
</section>

<section class="cta-band">
	<div class="container cta-band__inner">
		<div>
			<h2><?php esc_html_e( 'Need help buying or selling?', 'dealharbor' ); ?></h2>
			<p><?php esc_html_e( 'Our advisors help with valuation, finding buyers, NDAs, due diligence and deal structuring.', 'dealharbor' ); ?></p>
		</div>
		<div class="cta-band__actions">
			<?php if ( $dh_market ) : ?>
				<a class="btn btn--accent" href="<?php echo esc_url( bm_page_url( 'advisor' ) ); ?>"><?php esc_html_e( 'Talk to an advisor', 'dealharbor' ); ?></a>
				<a class="btn btn--light" href="<?php echo esc_url( bm_page_url( 'submit' ) ); ?>"><?php esc_html_e( 'List your business', 'dealharbor' ); ?></a>
			<?php endif; ?>
		</div>
	</div>
</section>

<?php
get_footer();

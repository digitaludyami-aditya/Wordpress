<?php
/**
 * Not found.
 *
 * @package DealHarbor
 */

get_header();
?>
<section class="section">
	<div class="container container--narrow empty-state">
		<p class="eyebrow"><?php esc_html_e( 'Error 404', 'dealharbor' ); ?></p>
		<h1 class="section-title"><?php esc_html_e( 'This page has moved on', 'dealharbor' ); ?></h1>
		<p><?php esc_html_e( 'The page you were looking for does not exist, or the listing is no longer available.', 'dealharbor' ); ?></p>
		<p>
			<a class="btn btn--primary" href="<?php echo esc_url( dh_has_market() ? bm_archive_url() : home_url( '/' ) ); ?>"><?php esc_html_e( 'Browse businesses for sale', 'dealharbor' ); ?></a>
		</p>
	</div>
</section>
<?php
get_footer();

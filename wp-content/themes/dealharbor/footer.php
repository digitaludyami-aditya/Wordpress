<?php
/**
 * Site footer.
 *
 * @package DealHarbor
 */

$footer_industries = dh_terms(
	'industry',
	array(
		'hide_empty' => true,
		'number'     => 6,
		'orderby'    => 'count',
		'order'      => 'DESC',
	)
);
?>
</main>

<footer class="site-footer">
	<div class="container site-footer__grid">
		<div class="site-footer__about">
			<a class="brand-link brand-link--light" href="<?php echo esc_url( home_url( '/' ) ); ?>">
				<span class="brand-mark" aria-hidden="true">
					<svg viewBox="0 0 32 32" width="32" height="32"><rect width="32" height="32" rx="9" fill="currentColor"/><path d="M8 20.5c2.6 2.2 5.2 3.2 8 3.2s5.4-1 8-3.2M16 7v14M11.5 11.5h9" stroke="#fff" stroke-width="2.4" stroke-linecap="round" fill="none"/><circle cx="16" cy="7.5" r="2" fill="#fff"/></svg>
				</span>
				<span class="brand-name"><?php bloginfo( 'name' ); ?></span>
			</a>
			<p><?php echo esc_html( get_bloginfo( 'description' ) ? get_bloginfo( 'description' ) : __( 'The marketplace where Indian business owners, buyers and investors meet.', 'dealharbor' ) ); ?></p>
		</div>

		<?php if ( dh_has_market() ) : ?>
			<div>
				<h2 class="site-footer__title"><?php esc_html_e( 'Buyers', 'dealharbor' ); ?></h2>
				<ul>
					<li><a href="<?php echo esc_url( bm_archive_url() ); ?>"><?php esc_html_e( 'Businesses for sale', 'dealharbor' ); ?></a></li>
					<li><a href="<?php echo esc_url( add_query_arg( 'deal', 'minority', bm_archive_url() ) ); ?>"><?php esc_html_e( 'Investment opportunities', 'dealharbor' ); ?></a></li>
					<li><a href="<?php echo esc_url( add_query_arg( 'deal', 'franchise', bm_archive_url() ) ); ?>"><?php esc_html_e( 'Franchise resales', 'dealharbor' ); ?></a></li>
					<li><a href="<?php echo esc_url( bm_page_url( 'buyer_submit' ) ); ?>"><?php esc_html_e( 'Post an acquisition request', 'dealharbor' ); ?></a></li>
					<li><a href="<?php echo esc_url( add_query_arg( 'bm_status', 'sold', bm_archive_url() ) ); ?>"><?php esc_html_e( 'Recently sold', 'dealharbor' ); ?></a></li>
					<li><a href="<?php echo esc_url( bm_page_url( 'dashboard' ) . '#saved' ); ?>"><?php esc_html_e( 'Saved businesses', 'dealharbor' ); ?></a></li>
				</ul>
			</div>
			<div>
				<h2 class="site-footer__title"><?php esc_html_e( 'Sellers', 'dealharbor' ); ?></h2>
				<ul>
					<li><a href="<?php echo esc_url( bm_page_url( 'submit' ) ); ?>"><?php esc_html_e( 'List your business', 'dealharbor' ); ?></a></li>
					<li><a href="<?php echo esc_url( get_post_type_archive_link( 'buyer_request' ) ); ?>"><?php esc_html_e( 'Browse active buyers', 'dealharbor' ); ?></a></li>
					<li><a href="<?php echo esc_url( home_url( '/#valuation' ) ); ?>"><?php esc_html_e( 'Valuation estimate', 'dealharbor' ); ?></a></li>
					<li><a href="<?php echo esc_url( bm_page_url( 'advisor' ) ); ?>"><?php esc_html_e( 'Talk to an advisor', 'dealharbor' ); ?></a></li>
					<li><a href="<?php echo esc_url( bm_page_url( 'dashboard' ) ); ?>"><?php esc_html_e( 'Seller dashboard', 'dealharbor' ); ?></a></li>
				</ul>
			</div>
			<?php if ( $footer_industries ) : ?>
				<div>
					<h2 class="site-footer__title"><?php esc_html_e( 'Industries', 'dealharbor' ); ?></h2>
					<ul>
						<?php foreach ( $footer_industries as $term ) : ?>
							<li><a href="<?php echo esc_url( get_term_link( $term ) ); ?>"><?php echo esc_html( $term->name ); ?></a></li>
						<?php endforeach; ?>
					</ul>
				</div>
			<?php endif; ?>
		<?php endif; ?>
	</div>

	<div class="container site-footer__bottom">
		<p>&copy; <?php echo esc_html( gmdate( 'Y' ) ); ?> <?php bloginfo( 'name' ); ?>. <?php esc_html_e( 'All rights reserved.', 'dealharbor' ); ?></p>
		<p class="site-footer__disclaimer"><?php esc_html_e( 'Listings are provided by sellers. Unless marked “Verified”, details have not been independently checked. Buyers should complete their own legal and financial due diligence with qualified advisors.', 'dealharbor' ); ?></p>
		<?php
		wp_nav_menu(
			array(
				'theme_location' => 'footer',
				'container'      => false,
				'menu_class'     => 'footer-menu',
				'depth'          => 1,
				'fallback_cb'    => false,
			)
		);
		?>
	</div>
</footer>

<?php wp_footer(); ?>
</body>
</html>

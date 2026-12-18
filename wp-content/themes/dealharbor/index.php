<?php
/**
 * Fallback template for posts, archives and search results.
 *
 * @package DealHarbor
 */

get_header();
?>
<section class="page-hero page-hero--compact">
	<div class="container container--narrow">
		<h1 class="page-title">
			<?php
			if ( is_search() ) {
				/* translators: %s: search query */
				printf( esc_html__( 'Search results for “%s”', 'dealharbor' ), esc_html( get_search_query() ) );
			} elseif ( is_archive() ) {
				echo esc_html( wp_strip_all_tags( get_the_archive_title() ) );
			} elseif ( is_singular() ) {
				single_post_title();
			} else {
				esc_html_e( 'Insights & news', 'dealharbor' );
			}
			?>
		</h1>
	</div>
</section>

<div class="container container--narrow page-body">
	<?php if ( have_posts() ) : ?>
		<?php
		while ( have_posts() ) :
			the_post();
			?>
			<article <?php post_class( is_singular() ? 'entry' : 'entry entry--summary' ); ?>>
				<?php if ( ! is_singular() ) : ?>
					<h2 class="entry__title"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
					<p class="muted"><?php echo esc_html( get_the_date() ); ?></p>
					<div class="entry-content"><?php the_excerpt(); ?></div>
				<?php else : ?>
					<p class="muted"><?php echo esc_html( get_the_date() ); ?></p>
					<div class="entry-content"><?php the_content(); ?></div>
					<?php
					if ( comments_open() || get_comments_number() ) {
						comments_template();
					}
					?>
				<?php endif; ?>
			</article>
		<?php endwhile; ?>
		<?php the_posts_pagination(); ?>
	<?php else : ?>
		<p><?php esc_html_e( 'Nothing found.', 'dealharbor' ); ?></p>
		<?php get_search_form(); ?>
	<?php endif; ?>
</div>
<?php
get_footer();

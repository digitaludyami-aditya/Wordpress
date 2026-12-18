<?php
/**
 * Default page template.
 *
 * @package DealHarbor
 */

get_header();

while ( have_posts() ) :
	the_post();
	// The member dashboard has wide tables; give it more room.
	$dh_width = has_shortcode( get_post_field( 'post_content' ), 'bizmarket_dashboard' ) ? 'container--wide' : 'container--narrow';
	?>
	<section class="page-hero page-hero--compact">
		<div class="container <?php echo esc_attr( $dh_width ); ?>">
			<h1 class="page-title"><?php the_title(); ?></h1>
		</div>
	</section>
	<div class="container <?php echo esc_attr( $dh_width ); ?> page-body">
		<div class="entry-content">
			<?php the_content(); ?>
		</div>
	</div>
	<?php
endwhile;

get_footer();

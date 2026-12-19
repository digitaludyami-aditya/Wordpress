<?php
/**
 * City and industry pages ("Businesses for sale in Pune") for classic themes such as Hello Elementor.
 * Copy to yourtheme/settle-y-lyf/archive-listing.php to change it, or build an Elementor archive template.
 *
 * @package SettleYLyf
 */

defined( 'ABSPATH' ) || exit;

get_header();
$syl_term = get_queried_object();
?>
<main id="content" class="site-main syl-archive">
	<div class="syl syl-container">
		<header class="syl-archive__head">
			<h1><?php echo esc_html( syl_archive_title() ); ?></h1>
			<?php if ( $syl_term && $syl_term->description ) : ?>
				<div class="syl-archive__intro"><?php echo wp_kses_post( wpautop( $syl_term->description ) ); ?></div>
			<?php endif; ?>
		</header>
		<?php echo syl_archive_listings_html(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
	</div>
</main>
<?php
get_footer();

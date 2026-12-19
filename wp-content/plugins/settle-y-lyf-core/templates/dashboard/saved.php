<?php
/**
 * Buyer: saved listings and listings matching the buyer profile.
 *
 * @package SettleYLyf
 * @var int $user_id
 */

defined( 'ABSPATH' ) || exit;

$saved_ids = syl_saved_listing_ids( $user_id );
$saved     = $saved_ids ? get_posts(
	array(
		'post_type'      => 'business_listing',
		'post_status'    => 'publish',
		'post__in'       => $saved_ids,
		'orderby'        => 'post__in',
		'posts_per_page' => 100,
	)
) : array();
$matched   = syl_matched_listings( $user_id, 6 );
?>
<h2><?php esc_html_e( 'Saved businesses', 'settle-y-lyf' ); ?></h2>
<?php if ( $saved ) : ?>
	<div class="syl-grid">
		<?php foreach ( $saved as $post ) : ?>
			<?php echo syl_render( 'listing-card.php', array( 'listing_id' => $post->ID ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
		<?php endforeach; ?>
	</div>
<?php else : ?>
	<div class="syl-card"><p><?php esc_html_e( 'Tap "Save" on any business to keep it here.', 'settle-y-lyf' ); ?></p></div>
<?php endif; ?>

<h2><?php esc_html_e( 'Matches for your profile', 'settle-y-lyf' ); ?></h2>
<p class="syl-help"><?php esc_html_e( 'Based on the industries, cities and budget in your profile.', 'settle-y-lyf' ); ?> <a href="<?php echo esc_url( syl_dashboard_url( 'profile' ) ); ?>"><?php esc_html_e( 'Change them', 'settle-y-lyf' ); ?></a></p>
<?php if ( $matched ) : ?>
	<div class="syl-grid">
		<?php foreach ( $matched as $post ) : ?>
			<?php echo syl_render( 'listing-card.php', array( 'listing_id' => $post->ID ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
		<?php endforeach; ?>
	</div>
<?php else : ?>
	<div class="syl-card"><p><?php esc_html_e( 'No matching businesses right now. Save a search to get an email when one is listed.', 'settle-y-lyf' ); ?></p></div>
<?php endif; ?>

<?php
/**
 * Dashboard overview.
 *
 * @package SettleYLyf
 * @var int $user_id
 */

defined( 'ABSPATH' ) || exit;

$roles   = syl_user_member_roles( $user_id );
$adv     = syl_advisor_details( syl_user_advisor( $user_id ) );
$staff   = syl_is_staff( $user_id );
$seller  = in_array( 'syl_seller', $roles, true );
$buyer   = in_array( 'syl_buyer', $roles, true );
$my_ndas = syl_query_ndas( array( 'buyer_id' => $user_id ), 100 );
?>
<h2><?php echo esc_html( sprintf( /* translators: %s: first name */ __( 'Hello, %s', 'settle-y-lyf' ), get_userdata( $user_id )->first_name ? get_userdata( $user_id )->first_name : syl_user_name( $user_id ) ) ); ?></h2>

<div class="syl-card syl-advisor">
	<div>
		<p class="syl-meta"><?php esc_html_e( 'Your advisor', 'settle-y-lyf' ); ?></p>
		<p class="syl-advisor__name"><?php echo esc_html( $adv['name'] ); ?></p>
		<p><?php echo esc_html( implode( ' · ', array_filter( array( $adv['phone'], $adv['email'] ) ) ) ); ?></p>
	</div>
	<div class="syl-advisor__actions">
		<?php if ( $adv['phone'] ) : ?>
			<a class="syl-btn syl-btn--small" href="tel:<?php echo esc_attr( preg_replace( '/[^\d+]/', '', $adv['phone'] ) ); ?>"><?php esc_html_e( 'Call', 'settle-y-lyf' ); ?></a>
		<?php endif; ?>
		<?php if ( $adv['whatsapp_link'] ) : ?>
			<a class="syl-btn syl-btn--small syl-btn--ghost" href="<?php echo esc_url( $adv['whatsapp_link'] ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'WhatsApp', 'settle-y-lyf' ); ?></a>
		<?php endif; ?>
	</div>
</div>

<?php if ( $seller || $staff ) : ?>
	<?php $s = syl_seller_stats( $user_id ); ?>
	<h3><?php esc_html_e( 'Selling', 'settle-y-lyf' ); ?></h3>
	<?php if ( ! $s['listings'] ) : ?>
		<div class="syl-card"><p><?php esc_html_e( 'You have not listed a business yet.', 'settle-y-lyf' ); ?></p><a class="syl-btn syl-btn--accent" href="<?php echo esc_url( syl_page_url( 'sell' ) ); ?>"><?php esc_html_e( 'List your business', 'settle-y-lyf' ); ?></a></div>
	<?php else : ?>
		<dl class="syl-stats syl-stats--small">
			<div class="syl-stat"><dt><?php esc_html_e( 'Live listings', 'settle-y-lyf' ); ?></dt><dd><?php echo (int) $s['live']; ?> / <?php echo (int) $s['listings']; ?></dd></div>
			<div class="syl-stat"><dt><?php esc_html_e( 'Views', 'settle-y-lyf' ); ?></dt><dd><?php echo (int) $s['views']; ?></dd></div>
			<div class="syl-stat"><dt><?php esc_html_e( 'Buyer interest', 'settle-y-lyf' ); ?></dt><dd><?php echo (int) $s['requests']; ?></dd></div>
			<div class="syl-stat"><dt><?php esc_html_e( 'NDAs to approve', 'settle-y-lyf' ); ?></dt><dd><a href="<?php echo esc_url( syl_dashboard_url( 'requests' ) ); ?>"><?php echo (int) $s['pending']; ?></a></dd></div>
			<div class="syl-stat"><dt><?php esc_html_e( 'NDAs signed', 'settle-y-lyf' ); ?></dt><dd><?php echo (int) $s['signed']; ?></dd></div>
			<div class="syl-stat"><dt><?php esc_html_e( 'Open offers', 'settle-y-lyf' ); ?></dt><dd><?php echo (int) $s['offers']; ?></dd></div>
		</dl>
		<p><a class="syl-btn syl-btn--small" href="<?php echo esc_url( syl_dashboard_url( 'listings' ) ); ?>"><?php esc_html_e( 'Manage listings', 'settle-y-lyf' ); ?></a></p>
	<?php endif; ?>
	<?php $reports = syl_user_documents( $user_id, 'valuation_report' ); ?>
	<?php if ( $reports ) : ?>
		<p><?php esc_html_e( 'Your valuation report is ready:', 'settle-y-lyf' ); ?> <a href="<?php echo esc_url( syl_dashboard_url( 'documents' ) ); ?>"><?php esc_html_e( 'open documents', 'settle-y-lyf' ); ?></a></p>
	<?php endif; ?>
<?php endif; ?>

<?php if ( $buyer || $my_ndas ) : ?>
	<h3><?php esc_html_e( 'Buying', 'settle-y-lyf' ); ?></h3>
	<?php
	$counts = array_count_values( wp_list_pluck( $my_ndas, 'status' ) );
	$offers = 0;
	foreach ( $my_ndas as $nda ) {
		foreach ( syl_offers( $nda->id ) as $offer ) {
			$offers += 'open' === $offer->status ? 1 : 0;
		}
	}
	?>
	<dl class="syl-stats syl-stats--small">
		<div class="syl-stat"><dt><?php esc_html_e( 'Requests waiting', 'settle-y-lyf' ); ?></dt><dd><?php echo (int) ( isset( $counts['requested'] ) ? $counts['requested'] : 0 ); ?></dd></div>
		<div class="syl-stat"><dt><?php esc_html_e( 'NDAs to sign', 'settle-y-lyf' ); ?></dt><dd><a href="<?php echo esc_url( syl_dashboard_url( 'dealrooms' ) ); ?>"><?php echo (int) ( isset( $counts['approved'] ) ? $counts['approved'] : 0 ); ?></a></dd></div>
		<div class="syl-stat"><dt><?php esc_html_e( 'Deal rooms', 'settle-y-lyf' ); ?></dt><dd><?php echo (int) ( isset( $counts['signed'] ) ? $counts['signed'] : 0 ); ?></dd></div>
		<div class="syl-stat"><dt><?php esc_html_e( 'Open offers', 'settle-y-lyf' ); ?></dt><dd><?php echo (int) $offers; ?></dd></div>
		<div class="syl-stat"><dt><?php esc_html_e( 'Saved searches', 'settle-y-lyf' ); ?></dt><dd><a href="<?php echo esc_url( syl_dashboard_url( 'searches' ) ); ?>"><?php echo (int) count( syl_user_searches( $user_id ) ); ?></a></dd></div>
	</dl>
	<?php $matched = syl_matched_listings( $user_id, 3 ); ?>
	<?php if ( $matched ) : ?>
		<h4><?php esc_html_e( 'Matched to your profile', 'settle-y-lyf' ); ?></h4>
		<div class="syl-grid">
			<?php foreach ( $matched as $post ) : ?>
				<?php echo syl_render( 'listing-card.php', array( 'listing_id' => $post->ID ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			<?php endforeach; ?>
		</div>
		<p><a href="<?php echo esc_url( syl_dashboard_url( 'saved' ) ); ?>"><?php esc_html_e( 'See all matches', 'settle-y-lyf' ); ?></a></p>
	<?php endif; ?>
<?php endif; ?>

<?php if ( array_intersect( array( 'syl_founder', 'syl_partner' ), $roles ) ) : ?>
	<div class="syl-card">
		<?php if ( in_array( 'syl_founder', $roles, true ) ) : ?>
			<h3><?php esc_html_e( 'Company services', 'settle-y-lyf' ); ?></h3>
			<p><?php esc_html_e( 'Your advisor will contact you about the services you chose. Need something else? Tell us here.', 'settle-y-lyf' ); ?></p>
		<?php else : ?>
			<h3><?php esc_html_e( 'Partner programme', 'settle-y-lyf' ); ?></h3>
			<p><?php esc_html_e( 'Thank you for registering. Our team verifies your membership number and contacts you about referrals and assignments.', 'settle-y-lyf' ); ?></p>
		<?php endif; ?>
		<?php
		echo syl_shortcode_lead_form( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			array(
				'type'   => in_array( 'syl_founder', $roles, true ) ? 'startup' : 'partner',
				'button' => __( 'Send', 'settle-y-lyf' ),
				'fields' => 'message',
			)
		);
		?>
	</div>
<?php endif; ?>

<?php if ( count( $roles ) < count( syl_member_roles() ) && ! $staff ) : ?>
	<p class="syl-small"><a href="<?php echo esc_url( syl_dashboard_url( 'profile' ) . '#syl-add-role' ); ?>"><?php esc_html_e( 'Also want to buy, sell or use our company services? Add a profile.', 'settle-y-lyf' ); ?></a></p>
<?php endif; ?>

<?php
/**
 * Deal rooms: buyer's NDAs and seller's signed buyers.
 *
 * @package SettleYLyf
 * @var int $user_id
 */

defined( 'ABSPATH' ) || exit;

$statuses = syl_nda_statuses();
$mine     = syl_query_ndas( array( 'buyer_id' => $user_id ), 200 );
$ids      = wp_list_pluck( syl_seller_listings( $user_id ), 'ID' );
$selling  = $ids ? syl_query_ndas( array( 'listing_id' => array_map( 'intval', $ids ), 'status' => array( 'signed', 'revoked' ) ), 500 ) : array();
?>
<h2><?php esc_html_e( 'Deal rooms', 'settle-y-lyf' ); ?></h2>

<?php if ( $mine ) : ?>
	<h3><?php esc_html_e( 'Businesses I asked about', 'settle-y-lyf' ); ?></h3>
	<?php foreach ( $mine as $nda ) : ?>
		<article class="syl-card syl-row-card">
			<div class="syl-row-card__main">
				<p class="syl-meta"><?php echo esc_html( syl_listing_ref( $nda->listing_id ) ); ?> · <span class="syl-pill syl-pill--<?php echo esc_attr( $nda->status ); ?>"><?php echo esc_html( $statuses[ $nda->status ] ); ?></span></p>
				<h3><a href="<?php echo esc_url( get_permalink( $nda->listing_id ) ); ?>"><?php echo esc_html( get_the_title( $nda->listing_id ) ); ?></a></h3>
			</div>
			<div class="syl-row-card__actions">
				<?php if ( 'approved' === $nda->status ) : ?>
					<a class="syl-btn syl-btn--accent syl-btn--small" href="<?php echo esc_url( syl_nda_sign_url( $nda->id ) ); ?>"><?php esc_html_e( 'Sign the NDA', 'settle-y-lyf' ); ?></a>
				<?php elseif ( 'signed' === $nda->status ) : ?>
					<a class="syl-btn syl-btn--small" href="<?php echo esc_url( syl_dashboard_url( 'dealroom', array( 'nda' => $nda->id ) ) ); ?>"><?php esc_html_e( 'Open deal room', 'settle-y-lyf' ); ?></a>
				<?php endif; ?>
			</div>
		</article>
	<?php endforeach; ?>
<?php endif; ?>

<?php if ( $selling ) : ?>
	<h3><?php esc_html_e( 'Buyers on my listings', 'settle-y-lyf' ); ?></h3>
	<?php foreach ( $selling as $nda ) : ?>
		<article class="syl-card syl-row-card">
			<div class="syl-row-card__main">
				<p class="syl-meta"><?php echo esc_html( syl_listing_ref( $nda->listing_id ) . ' · ' . get_the_title( $nda->listing_id ) ); ?></p>
				<h3><?php echo esc_html( syl_buyer_summary( $nda->buyer_id ) ); ?></h3>
				<p class="syl-small"><?php echo esc_html( sprintf( /* translators: %s: date */ __( 'NDA signed %s', 'settle-y-lyf' ), syl_date( $nda->signed_at ) ) ); ?></p>
			</div>
			<div class="syl-row-card__actions">
				<a class="syl-btn syl-btn--small" href="<?php echo esc_url( syl_dashboard_url( 'dealroom', array( 'nda' => $nda->id ) ) ); ?>"><?php esc_html_e( 'Open deal room', 'settle-y-lyf' ); ?></a>
			</div>
		</article>
	<?php endforeach; ?>
<?php endif; ?>

<?php if ( ! $mine && ! $selling ) : ?>
	<div class="syl-card"><p><?php esc_html_e( 'No deal rooms yet. A deal room opens when an NDA is signed.', 'settle-y-lyf' ); ?></p>
	<a class="syl-btn" href="<?php echo esc_url( syl_page_url( 'listings' ) ); ?>"><?php esc_html_e( 'Browse businesses', 'settle-y-lyf' ); ?></a></div>
<?php endif; ?>

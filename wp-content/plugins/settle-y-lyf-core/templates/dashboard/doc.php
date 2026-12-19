<?php
/**
 * Document viewer (view-only, watermarked).
 *
 * @package SettleYLyf
 * @var int $user_id
 */

defined( 'ABSPATH' ) || exit;

// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- view routing.
$doc    = syl_get_document( isset( $_GET['doc'] ) ? absint( $_GET['doc'] ) : 0 );
$access = syl_document_access( $doc );
if ( ! $access || ! syl_document_viewable( $doc->mime ) ) {
	echo '<div class="syl-notice syl-notice--error">' . esc_html__( 'You do not have access to that document.', 'settle-y-lyf' ) . '</div>';
	return;
}
$back = '';
if ( $doc->listing_id ) {
	$nda_id = $doc->nda_id ? (int) $doc->nda_id : syl_viewer_nda_id( $doc->listing_id, $user_id );
	$back   = $nda_id ? syl_dashboard_url( 'dealroom', array( 'nda' => $nda_id ) ) : syl_dashboard_url( 'listings' );
} else {
	$back = syl_dashboard_url( 'documents' );
}
$src  = syl_document_url( $doc->id, 'inline' );
$mark = syl_watermark_text( $user_id );
?>
<div class="syl-dash-head">
	<div>
		<p class="syl-meta"><a href="<?php echo esc_url( $back ); ?>">&larr; <?php esc_html_e( 'Back', 'settle-y-lyf' ); ?></a></p>
		<h2><?php echo esc_html( $doc->title ? $doc->title : $doc->filename ); ?></h2>
	</div>
	<?php if ( 'full' === $access ) : ?>
		<a class="syl-btn syl-btn--small" href="<?php echo esc_url( syl_document_url( $doc->id, 'download' ) ); ?>"><?php esc_html_e( 'Download', 'settle-y-lyf' ); ?></a>
	<?php endif; ?>
</div>
<div class="syl-viewer" data-syl-viewer>
	<?php if ( 'application/pdf' === $doc->mime ) : ?>
		<iframe src="<?php echo esc_url( $src ); ?>#toolbar=0&amp;navpanes=0" title="<?php echo esc_attr( $doc->filename ); ?>" loading="lazy"></iframe>
	<?php else : ?>
		<img src="<?php echo esc_url( $src ); ?>" alt="<?php echo esc_attr( $doc->title ? $doc->title : $doc->filename ); ?>">
	<?php endif; ?>
	<div class="syl-viewer__mark" aria-hidden="true">
		<?php for ( $i = 0; $i < 24; $i++ ) : ?>
			<span><?php echo esc_html( $mark ); ?></span>
		<?php endfor; ?>
	</div>
</div>
<p class="syl-small"><?php esc_html_e( 'Confidential. Shared under NDA. Your views are logged.', 'settle-y-lyf' ); ?></p>

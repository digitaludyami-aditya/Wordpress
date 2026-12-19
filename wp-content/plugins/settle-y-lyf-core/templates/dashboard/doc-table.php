<?php
/**
 * Document list.
 *
 * @package SettleYLyf
 * @var array $docs
 * @var bool  $can_delete
 */

defined( 'ABSPATH' ) || exit;

if ( ! $docs ) {
	echo '<p class="syl-small">' . esc_html__( 'No documents yet.', 'settle-y-lyf' ) . '</p>';
	return;
}
?>
<ul class="syl-doc-list">
	<?php foreach ( $docs as $doc ) : ?>
		<?php $access = syl_document_access( $doc ); ?>
		<?php if ( ! $access ) { continue; } ?>
		<li>
			<span class="syl-doc-list__name"><?php echo esc_html( $doc->title ? $doc->title : $doc->filename ); ?></span>
			<small><?php echo esc_html( syl_file_size( $doc->size ) . ' · ' . syl_date( $doc->created_at, get_option( 'date_format' ) ) ); ?></small>
			<span class="syl-doc-list__actions">
				<?php if ( syl_document_viewable( $doc->mime ) ) : ?>
					<a href="<?php echo esc_url( syl_dashboard_url( 'doc', array( 'doc' => $doc->id ) ) ); ?>"><?php esc_html_e( 'View', 'settle-y-lyf' ); ?></a>
				<?php endif; ?>
				<?php if ( 'full' === $access ) : ?>
					<a href="<?php echo esc_url( syl_document_url( $doc->id, 'download' ) ); ?>"><?php esc_html_e( 'Download', 'settle-y-lyf' ); ?></a>
				<?php elseif ( ! syl_document_viewable( $doc->mime ) ) : ?>
					<em><?php esc_html_e( 'Ask for a PDF to view this', 'settle-y-lyf' ); ?></em>
				<?php endif; ?>
				<?php if ( ! empty( $can_delete ) && ( (int) $doc->uploaded_by === get_current_user_id() || syl_is_staff() || ( $doc->listing_id && syl_can_manage_listing( $doc->listing_id ) ) ) ) : ?>
					<?php echo syl_button_form( 'syl_doc_delete', array( 'syl_doc_id' => $doc->id ), __( 'Delete', 'settle-y-lyf' ), 'syl-link-button', __( 'Delete this document?', 'settle-y-lyf' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<?php endif; ?>
			</span>
		</li>
	<?php endforeach; ?>
</ul>

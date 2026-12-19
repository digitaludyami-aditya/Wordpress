<?php
/**
 * NDA requests screen for staff.
 *
 * @package SettleYLyf
 */

defined( 'ABSPATH' ) || exit;

/**
 * Staff decision from the admin screen.
 */
function syl_handle_nda_admin() {
	if ( ! current_user_can( 'syl_manage_leads' ) ) {
		wp_die( esc_html__( 'You do not have access to that.', 'settle-y-lyf' ), 403 );
	}
	check_admin_referer( 'syl_nda_admin' );
	$nda      = syl_get_nda( isset( $_POST['nda_id'] ) ? absint( $_POST['nda_id'] ) : 0 );
	$decision = isset( $_POST['decision'] ) ? sanitize_key( wp_unslash( $_POST['decision'] ) ) : '';
	$result   = 'denied';
	if ( $nda && in_array( $decision, array( 'approve', 'reject', 'revoke', 'restore' ), true ) ) {
		$result = syl_decide_nda( $nda, $decision );
	}
	wp_safe_redirect( add_query_arg( 'done', $result, wp_get_referer() ? wp_get_referer() : admin_url( 'admin.php?page=syl-ndas' ) ) );
	exit;
}
add_action( 'admin_post_syl_nda_admin', 'syl_handle_nda_admin' );

/**
 * NDA requests page.
 */
function syl_render_ndas_page() {
	// phpcs:disable WordPress.Security.NonceVerification.Recommended
	$status = isset( $_GET['status'] ) ? sanitize_key( wp_unslash( $_GET['status'] ) ) : '';
	$done   = isset( $_GET['done'] ) ? sanitize_key( wp_unslash( $_GET['done'] ) ) : '';
	// phpcs:enable
	$statuses = syl_nda_statuses();
	$where    = array_key_exists( $status, $statuses ) ? array( 'status' => $status ) : array();
	$rows     = syl_query_ndas( $where, 300 );
	$messages = syl_notice_messages();
	?>
	<div class="wrap syl-admin">
		<h1><?php esc_html_e( 'NDA requests', 'settle-y-lyf' ); ?></h1>
		<?php if ( $done && isset( $messages[ $done ] ) ) : ?>
			<div class="notice notice-<?php echo 'error' === $messages[ $done ][0] ? 'error' : 'success'; ?> is-dismissible"><p><?php echo esc_html( $messages[ $done ][1] ); ?></p></div>
		<?php endif; ?>
		<ul class="subsubsub">
			<li><a href="<?php echo esc_url( admin_url( 'admin.php?page=syl-ndas' ) ); ?>" <?php echo '' === $status ? 'class="current"' : ''; ?>><?php esc_html_e( 'All', 'settle-y-lyf' ); ?></a> |</li>
			<?php foreach ( $statuses as $key => $label ) : ?>
				<li><a href="<?php echo esc_url( admin_url( 'admin.php?page=syl-ndas&status=' . $key ) ); ?>" <?php echo $key === $status ? 'class="current"' : ''; ?>><?php echo esc_html( $label ); ?></a> <?php echo array_key_last( $statuses ) === $key ? '' : '|'; ?></li>
			<?php endforeach; ?>
		</ul>
		<table class="widefat striped">
			<thead>
				<tr>
					<th><?php esc_html_e( 'Listing', 'settle-y-lyf' ); ?></th>
					<th><?php esc_html_e( 'Buyer', 'settle-y-lyf' ); ?></th>
					<th><?php esc_html_e( 'Status', 'settle-y-lyf' ); ?></th>
					<th><?php esc_html_e( 'Dates', 'settle-y-lyf' ); ?></th>
					<th><?php esc_html_e( 'Actions', 'settle-y-lyf' ); ?></th>
				</tr>
			</thead>
			<tbody>
			<?php if ( ! $rows ) : ?>
				<tr><td colspan="5"><?php esc_html_e( 'No requests.', 'settle-y-lyf' ); ?></td></tr>
			<?php endif; ?>
			<?php foreach ( $rows as $nda ) : ?>
				<?php $buyer = get_userdata( $nda->buyer_id ); ?>
				<tr>
					<td><a href="<?php echo esc_url( get_edit_post_link( $nda->listing_id ) ); ?>"><?php echo esc_html( syl_listing_ref( $nda->listing_id ) ); ?></a><br><small><?php echo esc_html( get_the_title( $nda->listing_id ) ); ?></small><br><small><?php echo esc_html( sprintf( /* translators: %s: seller */ __( 'Seller: %s', 'settle-y-lyf' ), syl_user_name( $nda->seller_id ) ) ); ?></small></td>
					<td>
						<?php if ( $buyer ) : ?>
							<a href="<?php echo esc_url( get_edit_user_link( $buyer->ID ) ); ?>"><?php echo esc_html( syl_user_name( $buyer->ID ) ); ?></a><br>
							<small><?php echo esc_html( $buyer->user_email . ' · ' . syl_user_phone( $buyer->ID ) ); ?></small><br>
							<small><?php echo esc_html( syl_buyer_summary( $buyer->ID ) ); ?></small>
						<?php endif; ?>
						<?php if ( $nda->message ) : ?>
							<blockquote class="syl-quote"><?php echo esc_html( $nda->message ); ?></blockquote>
						<?php endif; ?>
					</td>
					<td><span class="syl-pill syl-pill--<?php echo esc_attr( $nda->status ); ?>"><?php echo esc_html( $statuses[ $nda->status ] ); ?></span></td>
					<td><small>
						<?php echo esc_html( sprintf( /* translators: %s: date */ __( 'Requested %s', 'settle-y-lyf' ), syl_date( $nda->requested_at ) ) ); ?>
						<?php if ( $nda->signed_at ) : ?>
							<br><?php echo esc_html( sprintf( /* translators: 1: date, 2: name, 3: IP */ __( 'Signed %1$s by "%2$s" from %3$s', 'settle-y-lyf' ), syl_date( $nda->signed_at ), $nda->signed_name, $nda->signed_ip ) ); ?>
						<?php endif; ?>
					</small></td>
					<td class="syl-actions">
						<?php
						$buttons = array(
							'approve' => array( array( 'requested', 'rejected' ), __( 'Approve', 'settle-y-lyf' ), 'button-primary' ),
							'reject'  => array( array( 'requested', 'approved' ), __( 'Decline', 'settle-y-lyf' ), '' ),
							'revoke'  => array( array( 'signed', 'approved' ), __( 'Withdraw access', 'settle-y-lyf' ), '' ),
							'restore' => array( array( 'revoked' ), __( 'Restore access', 'settle-y-lyf' ), '' ),
						);
						foreach ( $buttons as $decision => $button ) :
							if ( ! in_array( $nda->status, $button[0], true ) ) {
								continue;
							}
							?>
							<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:inline">
								<?php wp_nonce_field( 'syl_nda_admin' ); ?>
								<input type="hidden" name="action" value="syl_nda_admin">
								<input type="hidden" name="nda_id" value="<?php echo (int) $nda->id; ?>">
								<input type="hidden" name="decision" value="<?php echo esc_attr( $decision ); ?>">
								<button type="submit" class="button <?php echo esc_attr( $button[2] ); ?>"><?php echo esc_html( $button[1] ); ?></button>
							</form>
						<?php endforeach; ?>
						<?php if ( $nda->signed_at ) : ?>
							<a class="button" href="<?php echo esc_url( syl_nda_record_url( $nda->id ) ); ?>"><?php esc_html_e( 'Signed NDA', 'settle-y-lyf' ); ?></a>
							<a class="button" href="<?php echo esc_url( syl_dashboard_url( 'dealroom', array( 'nda' => $nda->id ) ) ); ?>"><?php esc_html_e( 'Deal room', 'settle-y-lyf' ); ?></a>
						<?php endif; ?>
					</td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
	</div>
	<?php
}

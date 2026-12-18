<?php
/**
 * Member dashboard: my listings, buyer inquiries, saved listings.
 *
 * @package BizMarket
 * @var WP_User $user
 */

defined( 'ABSPATH' ) || exit;

$my_listings = get_posts(
	array(
		'post_type'      => 'business_listing',
		'post_status'    => array( 'publish', 'pending', 'draft' ),
		'author'         => $user->ID,
		'posts_per_page' => 50,
	)
);

$my_requests = get_posts(
	array(
		'post_type'      => 'buyer_request',
		'post_status'    => array( 'publish', 'pending', 'draft' ),
		'author'         => $user->ID,
		'posts_per_page' => 50,
	)
);

$inquiries = get_posts(
	array(
		'post_type'      => 'bm_inquiry',
		'post_status'    => 'publish',
		'posts_per_page' => 30,
		'meta_key'       => '_bm_seller_id', // phpcs:ignore WordPress.DB.SlowDBQuery
		'meta_value'     => $user->ID, // phpcs:ignore WordPress.DB.SlowDBQuery
	)
);

$saved_ids = bm_saved_ids( $user->ID );
$saved     = $saved_ids ? get_posts(
	array(
		'post_type'      => 'business_listing',
		'post__in'       => $saved_ids,
		'posts_per_page' => 50,
		'orderby'        => 'post__in',
	)
) : array();

$post_status_labels = array(
	'publish' => __( 'Live', 'bizmarket' ),
	'pending' => __( 'In review', 'bizmarket' ),
	'draft'   => __( 'Draft', 'bizmarket' ),
);

$card_template = locate_template( 'template-parts/listing-card.php' );
?>
<div class="bm-dashboard">
	<?php bm_notice(); ?>

	<div class="bm-dashboard__head">
		<div>
			<p class="bm-eyebrow"><?php esc_html_e( 'Dashboard', 'bizmarket' ); ?></p>
			<h2>
				<?php
				/* translators: %s: user display name */
				printf( esc_html__( 'Welcome back, %s', 'bizmarket' ), esc_html( $user->display_name ) );
				?>
			</h2>
		</div>
		<div class="bm-dashboard__actions">
			<a class="bm-button bm-button--ghost" href="<?php echo esc_url( bm_archive_url() ); ?>"><?php esc_html_e( 'Browse businesses', 'bizmarket' ); ?></a>
			<a class="bm-button" href="<?php echo esc_url( bm_page_url( 'submit' ) ); ?>"><?php esc_html_e( 'List a business', 'bizmarket' ); ?></a>
		</div>
	</div>

	<div class="bm-stats">
		<div class="bm-stat"><span class="bm-stat__value"><?php echo (int) count( $my_listings ); ?></span><span class="bm-stat__label"><?php esc_html_e( 'My listings', 'bizmarket' ); ?></span></div>
		<div class="bm-stat"><span class="bm-stat__value"><?php echo (int) count( $inquiries ); ?></span><span class="bm-stat__label"><?php esc_html_e( 'Messages received', 'bizmarket' ); ?></span></div>
		<div class="bm-stat"><span class="bm-stat__value"><?php echo (int) count( $saved ); ?></span><span class="bm-stat__label"><?php esc_html_e( 'Saved businesses', 'bizmarket' ); ?></span></div>
	</div>

	<section class="bm-panel" id="my-listings">
		<h3><?php esc_html_e( 'My listings', 'bizmarket' ); ?></h3>
		<?php if ( $my_listings ) : ?>
			<div class="bm-table-wrap">
				<table class="bm-table">
					<thead>
						<tr>
							<th><?php esc_html_e( 'Business', 'bizmarket' ); ?></th>
							<th><?php esc_html_e( 'Asking price', 'bizmarket' ); ?></th>
							<th><?php esc_html_e( 'Visibility', 'bizmarket' ); ?></th>
							<th><?php esc_html_e( 'Sale status', 'bizmarket' ); ?></th>
							<th><?php esc_html_e( 'Inquiries', 'bizmarket' ); ?></th>
							<th><span class="screen-reader-text"><?php esc_html_e( 'Actions', 'bizmarket' ); ?></span></th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( $my_listings as $item ) : ?>
							<tr>
								<td class="bm-table__title">
									<?php if ( 'publish' === $item->post_status ) : ?>
										<a href="<?php echo esc_url( get_permalink( $item ) ); ?>"><?php echo esc_html( get_the_title( $item ) ); ?></a>
									<?php else : ?>
										<?php echo esc_html( get_the_title( $item ) ); ?>
									<?php endif; ?>
								</td>
								<td><?php echo esc_html( bm_money( bm_get( 'asking_price', $item->ID ) ) ); ?></td>
								<td><span class="bm-pill bm-pill--<?php echo esc_attr( $item->post_status ); ?>"><?php echo esc_html( isset( $post_status_labels[ $item->post_status ] ) ? $post_status_labels[ $item->post_status ] : $item->post_status ); ?></span></td>
								<td>
									<form class="bm-inline-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
										<input type="hidden" name="action" value="bm_set_status">
										<input type="hidden" name="listing_id" value="<?php echo (int) $item->ID; ?>">
										<?php wp_nonce_field( 'bm_set_status_' . $item->ID, 'bm_nonce' ); ?>
										<label class="screen-reader-text" for="bm-status-<?php echo (int) $item->ID; ?>"><?php esc_html_e( 'Sale status', 'bizmarket' ); ?></label>
										<select id="bm-status-<?php echo (int) $item->ID; ?>" name="bm_status" data-autosubmit>
											<?php foreach ( bm_statuses() as $key => $label ) : ?>
												<option value="<?php echo esc_attr( $key ); ?>" <?php selected( bm_get( 'listing_status', $item->ID ), $key ); ?>><?php echo esc_html( $label ); ?></option>
											<?php endforeach; ?>
										</select>
										<noscript><button type="submit"><?php esc_html_e( 'Update', 'bizmarket' ); ?></button></noscript>
									</form>
								</td>
								<td><?php echo (int) bm_inquiry_count( $item->ID ); ?></td>
								<td class="bm-table__actions"><a href="<?php echo esc_url( bm_page_url( 'submit', array( 'edit' => $item->ID ) ) ); ?>"><?php esc_html_e( 'Edit', 'bizmarket' ); ?></a></td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		<?php else : ?>
			<div class="bm-empty">
				<p><?php esc_html_e( "You haven't listed a business yet. It takes about 10 minutes and it's free.", 'bizmarket' ); ?></p>
				<a class="bm-button" href="<?php echo esc_url( bm_page_url( 'submit' ) ); ?>"><?php esc_html_e( 'List your business', 'bizmarket' ); ?></a>
			</div>
		<?php endif; ?>
	</section>

	<section class="bm-panel" id="requests">
		<div class="bm-panel__head">
			<h3><?php esc_html_e( 'My acquisition requests', 'bizmarket' ); ?></h3>
			<a class="bm-panel__link" href="<?php echo esc_url( bm_page_url( 'buyer_submit' ) ); ?>"><?php esc_html_e( '+ Post a request', 'bizmarket' ); ?></a>
		</div>
		<?php if ( $my_requests ) : ?>
			<div class="bm-table-wrap">
				<table class="bm-table">
					<thead>
						<tr>
							<th><?php esc_html_e( 'Request', 'bizmarket' ); ?></th>
							<th><?php esc_html_e( 'Budget', 'bizmarket' ); ?></th>
							<th><?php esc_html_e( 'Visibility', 'bizmarket' ); ?></th>
							<th><?php esc_html_e( 'Responses', 'bizmarket' ); ?></th>
							<th><span class="screen-reader-text"><?php esc_html_e( 'Actions', 'bizmarket' ); ?></span></th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( $my_requests as $item ) : ?>
							<tr>
								<td class="bm-table__title">
									<?php if ( 'publish' === $item->post_status ) : ?>
										<a href="<?php echo esc_url( get_permalink( $item ) ); ?>"><?php echo esc_html( get_the_title( $item ) ); ?></a>
									<?php else : ?>
										<?php echo esc_html( get_the_title( $item ) ); ?>
									<?php endif; ?>
								</td>
								<td><?php echo esc_html( bm_money( bm_get( 'budget_max', $item->ID ), true ) ); ?></td>
								<td><span class="bm-pill bm-pill--<?php echo esc_attr( $item->post_status ); ?>"><?php echo esc_html( isset( $post_status_labels[ $item->post_status ] ) ? $post_status_labels[ $item->post_status ] : $item->post_status ); ?></span></td>
								<td><?php echo (int) bm_inquiry_count( $item->ID ); ?></td>
								<td class="bm-table__actions"><a href="<?php echo esc_url( bm_page_url( 'buyer_submit', array( 'edit' => $item->ID ) ) ); ?>"><?php esc_html_e( 'Edit', 'bizmarket' ); ?></a></td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		<?php else : ?>
			<p class="bm-empty"><?php esc_html_e( 'Looking to acquire or invest? Post what you want and let sellers come to you.', 'bizmarket' ); ?></p>
		<?php endif; ?>
	</section>

	<section class="bm-panel" id="inquiries">
		<h3><?php esc_html_e( 'Messages received', 'bizmarket' ); ?></h3>
		<?php if ( $inquiries ) : ?>
			<ul class="bm-inquiries">
				<?php foreach ( $inquiries as $inquiry ) : ?>
					<?php
					$listing_id = (int) get_post_meta( $inquiry->ID, '_bm_listing_id', true );
					$email      = get_post_meta( $inquiry->ID, '_bm_email', true );
					$phone      = get_post_meta( $inquiry->ID, '_bm_phone', true );
					$capital    = get_post_meta( $inquiry->ID, '_bm_capital', true );
					?>
					<li class="bm-inquiry-item">
						<div class="bm-inquiry-item__head">
							<strong><?php echo esc_html( get_post_meta( $inquiry->ID, '_bm_name', true ) ); ?></strong>
							<span class="bm-muted"><?php echo esc_html( sprintf( /* translators: %s: time ago */ __( '%s ago', 'bizmarket' ), human_time_diff( get_post_time( 'U', true, $inquiry ) ) ) ); ?></span>
						</div>
						<p class="bm-muted">
							<?php esc_html_e( 'About', 'bizmarket' ); ?>
							<a href="<?php echo esc_url( get_permalink( $listing_id ) ); ?>"><?php echo esc_html( get_the_title( $listing_id ) ); ?></a>
							<?php if ( $capital ) : ?>
								&middot; <?php echo esc_html( sprintf( /* translators: %s: capital range */ __( 'Capital: %s', 'bizmarket' ), $capital ) ); ?>
							<?php endif; ?>
						</p>
						<p class="bm-inquiry-item__msg"><?php echo nl2br( esc_html( $inquiry->post_content ) ); ?></p>
						<p class="bm-inquiry-item__contact">
							<a href="mailto:<?php echo esc_attr( $email ); ?>"><?php echo esc_html( $email ); ?></a>
							<?php if ( $phone ) : ?>
								&middot; <a href="tel:<?php echo esc_attr( preg_replace( '/[^0-9+]/', '', $phone ) ); ?>"><?php echo esc_html( $phone ); ?></a>
							<?php endif; ?>
						</p>
					</li>
				<?php endforeach; ?>
			</ul>
		<?php else : ?>
			<p class="bm-empty"><?php esc_html_e( 'Messages from buyers about your listings, and from sellers about your requests, will appear here.', 'bizmarket' ); ?></p>
		<?php endif; ?>
	</section>

	<section class="bm-panel" id="saved">
		<h3><?php esc_html_e( 'Saved businesses', 'bizmarket' ); ?></h3>
		<?php if ( $saved ) : ?>
			<div class="listing-grid listing-grid--compact">
				<?php
				global $post;
				foreach ( $saved as $post ) : // phpcs:ignore WordPress.WP.GlobalVariablesOverride
					setup_postdata( $post );
					if ( $card_template ) {
						include $card_template;
					} else {
						printf( '<p><a href="%s">%s</a> — %s</p>', esc_url( get_permalink() ), esc_html( get_the_title() ), esc_html( bm_money( bm_get( 'asking_price' ) ) ) );
					}
				endforeach;
				wp_reset_postdata();
				?>
			</div>
		<?php else : ?>
			<p class="bm-empty"><?php esc_html_e( 'Tap the heart on any listing to keep it here for later.', 'bizmarket' ); ?></p>
		<?php endif; ?>
	</section>
</div>

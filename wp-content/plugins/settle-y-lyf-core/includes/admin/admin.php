<?php
/**
 * Admin: menu, overview, listing review screen, list columns, industry multiples.
 *
 * @package SettleYLyf
 */

defined( 'ABSPATH' ) || exit;

/**
 * Admin menu.
 */
function syl_admin_menu() {
	$pending = (int) wp_count_posts( 'business_listing' )->pending;
	$ndas    = count( syl_query_ndas( array( 'status' => 'requested' ), 100 ) );
	$bubble  = function ( $count ) {
		return $count ? ' <span class="awaiting-mod">' . (int) $count . '</span>' : '';
	};
	add_menu_page( __( 'Business Deal Karo', 'settle-y-lyf' ), __( 'Business Deal Karo', 'settle-y-lyf' ) . $bubble( $pending + $ndas ), 'syl_manage_leads', 'syl', 'syl_render_overview', 'dashicons-businessperson', 26 );
	add_submenu_page( 'syl', __( 'Overview', 'settle-y-lyf' ), __( 'Overview', 'settle-y-lyf' ), 'syl_manage_leads', 'syl', 'syl_render_overview' );
	add_submenu_page( 'syl', __( 'Leads', 'settle-y-lyf' ), __( 'Leads', 'settle-y-lyf' ), 'syl_manage_leads', 'syl-leads', 'syl_render_leads_page' );
	add_submenu_page( 'syl', __( 'NDA requests', 'settle-y-lyf' ), __( 'NDA requests', 'settle-y-lyf' ) . $bubble( $ndas ), 'syl_manage_leads', 'syl-ndas', 'syl_render_ndas_page' );
	add_submenu_page( 'syl', __( 'Industries', 'settle-y-lyf' ), __( 'Industries', 'settle-y-lyf' ), 'syl_manage_leads', 'edit-tags.php?taxonomy=industry&post_type=business_listing' );
	add_submenu_page( 'syl', __( 'Cities', 'settle-y-lyf' ), __( 'Cities', 'settle-y-lyf' ), 'syl_manage_leads', 'edit-tags.php?taxonomy=business_location&post_type=business_listing' );
	add_submenu_page( 'syl', __( 'Settings', 'settle-y-lyf' ), __( 'Settings', 'settle-y-lyf' ), 'syl_manage_settings', 'syl-settings', 'syl_render_settings_page' );
}
add_action( 'admin_menu', 'syl_admin_menu' );

/**
 * Keep the Business Deal Karo menu open on taxonomy screens.
 *
 * @param string $parent Parent file.
 * @return string
 */
function syl_admin_parent_file( $parent ) {
	global $current_screen;
	if ( $current_screen && in_array( $current_screen->taxonomy, array( 'industry', 'business_location' ), true ) ) {
		return 'syl';
	}
	return $parent;
}
add_filter( 'parent_file', 'syl_admin_parent_file' );

/**
 * Admin styles.
 *
 * @param string $hook Hook.
 */
function syl_admin_assets( $hook ) {
	$screen = get_current_screen();
	if ( false !== strpos( $hook, 'syl' ) || ( $screen && 'business_listing' === $screen->post_type ) ) {
		wp_enqueue_style( 'syl-admin', SYL_URL . 'assets/admin.css', array(), SYL_VERSION );
	}
}
add_action( 'admin_enqueue_scripts', 'syl_admin_assets' );

/**
 * Overview page.
 */
function syl_render_overview() {
	global $wpdb;
	$counts   = wp_count_posts( 'business_listing' );
	$leads    = syl_table( 'leads' );
	$today    = gmdate( 'Y-m-d 00:00:00', time() - DAY_IN_SECONDS * 30 );
	$user_id  = get_current_user_id();
	// phpcs:disable WordPress.DB.DirectDatabaseQuery
	$new      = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$leads} WHERE status = 'new'" );
	$month    = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$leads} WHERE created_at >= %s", $today ) );
	$due      = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$leads} WHERE assigned_to = %d AND follow_up IS NOT NULL AND follow_up <= %s AND status NOT IN ('closed','not_qualified')", $user_id, gmdate( 'Y-m-d 23:59:59' ) ) );
	$by_src   = $wpdb->get_results( $wpdb->prepare( "SELECT IF(utm_source = '', source, utm_source) AS src, COUNT(*) AS n FROM {$leads} WHERE created_at >= %s GROUP BY src ORDER BY n DESC LIMIT 8", $today ) );
	// phpcs:enable
	$requested = count( syl_query_ndas( array( 'status' => 'requested' ), 500 ) );
	$cards     = array(
		array( $counts->pending, __( 'Listings to review', 'settle-y-lyf' ), admin_url( 'edit.php?post_status=pending&post_type=business_listing' ) ),
		array( $requested, __( 'NDA requests waiting', 'settle-y-lyf' ), admin_url( 'admin.php?page=syl-ndas&status=requested' ) ),
		array( $new, __( 'New leads', 'settle-y-lyf' ), admin_url( 'admin.php?page=syl-leads&status=new' ) ),
		array( $due, __( 'My follow-ups due', 'settle-y-lyf' ), admin_url( 'admin.php?page=syl-leads&view=due' ) ),
		array( $counts->publish, __( 'Live listings', 'settle-y-lyf' ), admin_url( 'edit.php?post_status=publish&post_type=business_listing' ) ),
		array( $month, __( 'Leads in the last 30 days', 'settle-y-lyf' ), admin_url( 'admin.php?page=syl-leads' ) ),
	);
	?>
	<div class="wrap syl-admin">
		<h1><?php esc_html_e( 'Business Deal Karo', 'settle-y-lyf' ); ?></h1>
		<div class="syl-admin-cards">
			<?php foreach ( $cards as $card ) : ?>
				<a class="syl-admin-card" href="<?php echo esc_url( $card[2] ); ?>"><strong><?php echo esc_html( number_format_i18n( $card[0] ) ); ?></strong><span><?php echo esc_html( $card[1] ); ?></span></a>
			<?php endforeach; ?>
		</div>
		<h2><?php esc_html_e( 'Leads by source (last 30 days)', 'settle-y-lyf' ); ?></h2>
		<?php if ( $by_src ) : ?>
			<table class="widefat striped syl-narrow">
				<thead><tr><th><?php esc_html_e( 'Source', 'settle-y-lyf' ); ?></th><th><?php esc_html_e( 'Leads', 'settle-y-lyf' ); ?></th></tr></thead>
				<tbody>
				<?php foreach ( $by_src as $row ) : ?>
					<tr><td><?php echo esc_html( $row->src ? $row->src : __( 'Direct', 'settle-y-lyf' ) ); ?></td><td><?php echo (int) $row->n; ?></td></tr>
				<?php endforeach; ?>
				</tbody>
			</table>
		<?php else : ?>
			<p><?php esc_html_e( 'No leads yet.', 'settle-y-lyf' ); ?></p>
		<?php endif; ?>
		<h2><?php esc_html_e( 'Shortcodes', 'settle-y-lyf' ); ?></h2>
		<p><?php esc_html_e( 'Place these with Elementor\'s Shortcode widget.', 'settle-y-lyf' ); ?></p>
		<table class="widefat striped">
			<tbody>
			<?php
			$codes = array(
				'[syl_search_bar]'                    => __( 'Hero search box', 'settle-y-lyf' ),
				'[syl_listing_grid count="6"]'        => __( 'Latest listings (add featured="yes" for featured only)', 'settle-y-lyf' ),
				'[syl_listings]'                      => __( 'Full search with filters, results and alerts', 'settle-y-lyf' ),
				'[syl_industries] / [syl_cities]'     => __( 'Tiles linking to industry and city pages', 'settle-y-lyf' ),
				'[syl_stats]'                         => __( 'Real numbers from the site', 'settle-y-lyf' ),
				'[syl_sell]'                          => __( 'Seller form (creates the account too)', 'settle-y-lyf' ),
				'[syl_valuation_estimator]'           => __( 'Quick valuation estimate', 'settle-y-lyf' ),
				'[syl_register] / [syl_login]'        => __( 'Sign-up with role pick / log-in', 'settle-y-lyf' ),
				'[syl_dashboard]'                     => __( 'Member dashboard', 'settle-y-lyf' ),
				'[syl_lead_form type="mediation"]'    => __( 'Call-back form for any service page (types: enquiry, seller, buyer, startup, partner, mediation, compliance, valuation_report, callback)', 'settle-y-lyf' ),
				'[syl_pricing]'                       => __( 'Prices from WooCommerce', 'settle-y-lyf' ),
				'[syl_company_details]'               => __( 'Footer: name, CIN, office, phone, email, GSTIN, grievance officer', 'settle-y-lyf' ),
				'[syl_account_links]'                 => __( 'Header: log in / sign up or my account', 'settle-y-lyf' ),
			);
			foreach ( $codes as $code => $desc ) :
				?>
				<tr><td><code><?php echo esc_html( $code ); ?></code></td><td><?php echo esc_html( $desc ); ?></td></tr>
			<?php endforeach; ?>
			</tbody>
		</table>
	</div>
	<?php
}

/* -------------------------------------------------------------------------
 * Listing edit screen
 * ---------------------------------------------------------------------- */

/**
 * Meta boxes.
 */
function syl_listing_meta_boxes() {
	add_meta_box( 'syl-review', __( 'Review', 'settle-y-lyf' ), 'syl_meta_review', 'business_listing', 'side', 'high' );
	add_meta_box( 'syl-fields', __( 'Listing details', 'settle-y-lyf' ), 'syl_meta_fields', 'business_listing', 'normal', 'high' );
	add_meta_box( 'syl-docs', __( 'Financial documents (staff and seller only)', 'settle-y-lyf' ), 'syl_meta_docs', 'business_listing', 'normal', 'default' );
	add_meta_box( 'syl-interest', __( 'Buyer interest', 'settle-y-lyf' ), 'syl_meta_interest', 'business_listing', 'normal', 'default' );
	remove_meta_box( 'postexcerpt', 'business_listing', 'normal' );
}
add_action( 'add_meta_boxes_business_listing', 'syl_listing_meta_boxes' );

/**
 * Review box: seller, confirmations, payment, sale status, featured.
 *
 * @param WP_Post $post Post.
 */
function syl_meta_review( $post ) {
	wp_nonce_field( 'syl_listing_admin', '_syl_admin_nonce' );
	$seller  = (int) $post->post_author;
	$confirm = get_post_meta( $post->ID, '_syl_confirmations', true );
	$until   = (int) get_post_meta( $post->ID, '_syl_featured_until', true );
	?>
	<p><strong><?php echo esc_html( syl_listing_ref( $post->ID ) ); ?></strong></p>
	<?php if ( $seller && get_userdata( $seller ) ) : ?>
		<p><?php esc_html_e( 'Seller:', 'settle-y-lyf' ); ?> <a href="<?php echo esc_url( get_edit_user_link( $seller ) ); ?>"><?php echo esc_html( syl_user_name( $seller ) ); ?></a><br>
		<?php echo esc_html( get_userdata( $seller )->user_email ); ?> · <?php echo esc_html( syl_user_phone( $seller ) ); ?></p>
	<?php endif; ?>
	<?php if ( is_array( $confirm ) ) : ?>
		<p class="syl-ok">✔ <?php echo esc_html( sprintf( /* translators: %s: date */ __( 'Seller confirmed ownership, not listed, accuracy (%s)', 'settle-y-lyf' ), $confirm['time'] ) ); ?></p>
	<?php endif; ?>
	<?php if ( get_post_meta( $post->ID, '_syl_payment_due', true ) ) : ?>
		<p class="syl-warn"><?php esc_html_e( 'Listing fee not paid yet.', 'settle-y-lyf' ); ?></p>
		<label><input type="checkbox" name="syl_admin[payment_received]" value="1"> <?php esc_html_e( 'Mark as paid (offline payment)', 'settle-y-lyf' ); ?></label>
	<?php endif; ?>
	<p>
		<label for="syl-sale-status"><?php esc_html_e( 'Sale status', 'settle-y-lyf' ); ?></label><br>
		<select id="syl-sale-status" name="syl_admin[sale_status]"><?php echo syl_options( syl_sale_statuses(), syl_sale_status( $post->ID ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></select>
	</p>
	<p>
		<label><input type="checkbox" name="syl_admin[featured]" value="1" <?php checked( (int) get_post_meta( $post->ID, '_syl_featured', true ), 1 ); ?>> <?php esc_html_e( 'Featured', 'settle-y-lyf' ); ?></label>
		<?php if ( $until ) : ?>
			<br><small><?php echo esc_html( sprintf( /* translators: %s: date */ __( 'Until %s', 'settle-y-lyf' ), wp_date( get_option( 'date_format' ), $until ) ) ); ?></small>
		<?php endif; ?>
	</p>
	<p><?php echo esc_html( sprintf( /* translators: %d: views */ __( 'Views: %d', 'settle-y-lyf' ), (int) get_post_meta( $post->ID, '_syl_views', true ) ) ); ?></p>
	<?php if ( syl_is_sample( $post->ID ) ) : ?>
		<input type="hidden" name="syl_admin[sample_shown]" value="1">
		<p><label><input type="checkbox" name="syl_admin[sample]" value="1" checked> <strong><?php esc_html_e( 'Sample (invented business)', 'settle-y-lyf' ); ?></strong></label><br>
		<small><?php esc_html_e( 'To make it a real listing: replace the headline, text, figures and photo with a real business, then untick this and update. It stays a sample while it has its first headline.', 'settle-y-lyf' ); ?></small></p>
	<?php endif; ?>
	<p class="description"><?php esc_html_e( 'Check the headline, overview and photo do not reveal the business. Publish to approve.', 'settle-y-lyf' ); ?></p>
	<?php
}

/**
 * All listing fields except title, description, industry and city (native boxes).
 *
 * @param WP_Post $post Post.
 */
function syl_meta_fields( $post ) {
	echo '<div class="syl-admin-fields">';
	foreach ( syl_listing_sections() as $section => $def ) {
		echo '<h3>' . esc_html( $def[0] ) . '</h3>';
		foreach ( syl_listing_fields() as $key => $field ) {
			if ( $field['section'] !== $section || in_array( $key, array( 'title', 'description', 'industry', 'city' ), true ) ) {
				continue;
			}
			$field['required'] = false;
			$value             = syl_listing_value( $post->ID, $key );
			echo syl_field_html( $key, $field, '' === $value ? null : $value, 'syl' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside.
		}
	}
	echo '</div>';
}

/**
 * Financial documents.
 *
 * @param WP_Post $post Post.
 */
function syl_meta_docs( $post ) {
	$docs = array_merge( syl_listing_documents( $post->ID, 'financials' ), syl_listing_documents( $post->ID, 'dealroom' ) );
	if ( ! $docs ) {
		echo '<p>' . esc_html__( 'No documents yet.', 'settle-y-lyf' ) . '</p>';
		return;
	}
	echo '<table class="widefat striped"><thead><tr><th>' . esc_html__( 'File', 'settle-y-lyf' ) . '</th><th>' . esc_html__( 'Kind', 'settle-y-lyf' ) . '</th><th>' . esc_html__( 'Size', 'settle-y-lyf' ) . '</th><th>' . esc_html__( 'Added', 'settle-y-lyf' ) . '</th></tr></thead><tbody>';
	foreach ( $docs as $doc ) {
		printf(
			'<tr><td><a href="%1$s">%2$s</a></td><td>%3$s</td><td>%4$s</td><td>%5$s</td></tr>',
			esc_url( syl_document_url( $doc->id, 'download' ) ),
			esc_html( $doc->filename ),
			esc_html( 'financials' === $doc->kind ? __( 'Financials (private)', 'settle-y-lyf' ) : ( $doc->nda_id ? __( 'Deal room (one buyer)', 'settle-y-lyf' ) : __( 'Deal room (all signed buyers)', 'settle-y-lyf' ) ) ),
			esc_html( syl_file_size( $doc->size ) ),
			esc_html( syl_date( $doc->created_at ) )
		);
	}
	echo '</tbody></table>';
}

/**
 * NDA requests and offers for this listing.
 *
 * @param WP_Post $post Post.
 */
function syl_meta_interest( $post ) {
	$ndas  = syl_query_ndas( array( 'listing_id' => $post->ID ) );
	$leads = syl_listing_leads( $post->ID );
	if ( ! $ndas && ! $leads ) {
		echo '<p>' . esc_html__( 'No requests yet.', 'settle-y-lyf' ) . '</p>';
		return;
	}
	if ( $leads ) {
		$lead_statuses = syl_lead_statuses();
		echo '<table class="widefat striped"><thead><tr><th>' . esc_html__( 'Interested', 'settle-y-lyf' ) . '</th><th>' . esc_html__( 'Contact', 'settle-y-lyf' ) . '</th><th>' . esc_html__( 'Status', 'settle-y-lyf' ) . '</th><th>' . esc_html__( 'Date', 'settle-y-lyf' ) . '</th></tr></thead><tbody>';
		foreach ( $leads as $lead ) {
			printf(
				'<tr><td><a href="%1$s">%2$s</a><br><small>%3$s</small></td><td>%4$s</td><td>%5$s</td><td>%6$s</td></tr>',
				esc_url( admin_url( 'admin.php?page=syl-leads&lead=' . $lead->id ) ),
				esc_html( $lead->name ),
				esc_html( wp_trim_words( $lead->message, 20 ) ),
				esc_html( implode( ' · ', array_filter( array( $lead->phone, $lead->email ) ) ) ),
				esc_html( isset( $lead_statuses[ $lead->status ] ) ? $lead_statuses[ $lead->status ] : $lead->status ),
				esc_html( syl_date( $lead->created_at ) )
			);
		}
		echo '</tbody></table>';
	}
	if ( ! $ndas ) {
		return;
	}
	$statuses = syl_nda_statuses();
	echo '<table class="widefat striped"><thead><tr><th>' . esc_html__( 'Buyer', 'settle-y-lyf' ) . '</th><th>' . esc_html__( 'Status', 'settle-y-lyf' ) . '</th><th>' . esc_html__( 'Requested', 'settle-y-lyf' ) . '</th><th></th></tr></thead><tbody>';
	foreach ( $ndas as $nda ) {
		printf(
			'<tr><td>%1$s<br><small>%2$s</small></td><td>%3$s</td><td>%4$s</td><td><a href="%5$s">%6$s</a></td></tr>',
			esc_html( syl_user_name( $nda->buyer_id ) ),
			esc_html( syl_buyer_summary( $nda->buyer_id ) ),
			esc_html( $statuses[ $nda->status ] ),
			esc_html( syl_date( $nda->requested_at ) ),
			esc_url( syl_dashboard_url( 'dealroom', array( 'nda' => $nda->id ) ) ),
			esc_html__( 'Deal room', 'settle-y-lyf' )
		);
	}
	echo '</tbody></table>';
}

/**
 * Save the admin listing screen.
 *
 * @param int     $post_id Post ID.
 * @param WP_Post $post    Post.
 */
function syl_save_listing_admin( $post_id, $post ) {
	if ( ! isset( $_POST['_syl_admin_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_syl_admin_nonce'] ) ), 'syl_listing_admin' ) ) {
		return;
	}
	if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}
	$input  = isset( $_POST['syl'] ) ? (array) wp_unslash( $_POST['syl'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitised per field.
	$values = array();
	foreach ( syl_listing_fields() as $key => $def ) {
		if ( in_array( $key, array( 'title', 'description', 'industry', 'city' ), true ) ) {
			continue;
		}
		$values[ $key ] = syl_sanitize_field( $def, isset( $input[ $key ] ) ? $input[ $key ] : '' );
	}
	syl_save_listing_values( $post_id, $values );

	$admin = isset( $_POST['syl_admin'] ) ? (array) wp_unslash( $_POST['syl_admin'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- checked below.
	if ( ! empty( $admin['sale_status'] ) && array_key_exists( $admin['sale_status'], syl_sale_statuses() ) ) {
		syl_set_sale_status( $post_id, sanitize_key( $admin['sale_status'] ) );
	}
	if ( ! empty( $admin['sample_shown'] ) && empty( $admin['sample'] ) ) {
		syl_sample_to_real( $post_id );
	}
	$featured = ! empty( $admin['featured'] );
	$was      = (int) get_post_meta( $post_id, '_syl_featured', true );
	if ( $featured && ! $was ) {
		syl_make_featured( $post_id, (int) syl_setting( 'featured_days', 30 ) );
	} elseif ( ! $featured && $was ) {
		update_post_meta( $post_id, '_syl_featured', 0 );
		delete_post_meta( $post_id, '_syl_featured_until' );
	}
	if ( ! empty( $admin['payment_received'] ) ) {
		delete_post_meta( $post_id, '_syl_payment_due' );
		update_post_meta( $post_id, '_syl_listing_order', 'offline:' . get_current_user_id() );
	}
}
add_action( 'save_post_business_listing', 'syl_save_listing_admin', 10, 2 );

/**
 * Listing columns.
 *
 * @param array $columns Columns.
 * @return array
 */
function syl_listing_columns( $columns ) {
	$new = array();
	foreach ( $columns as $key => $label ) {
		if ( 'title' === $key ) {
			$new['syl_ref'] = __( 'Ref', 'settle-y-lyf' );
		}
		$new[ $key ] = $label;
		if ( 'title' === $key ) {
			$new['syl_price']  = __( 'Asking', 'settle-y-lyf' );
			$new['syl_state']  = __( 'Status', 'settle-y-lyf' );
			$new['syl_seller'] = __( 'Seller', 'settle-y-lyf' );
			$new['syl_ndas']   = __( 'Requests', 'settle-y-lyf' );
		}
	}
	unset( $new['author'] );
	return $new;
}
add_filter( 'manage_business_listing_posts_columns', 'syl_listing_columns' );

/**
 * Column values.
 *
 * @param string $column  Column.
 * @param int    $post_id Post ID.
 */
function syl_listing_column( $column, $post_id ) {
	switch ( $column ) {
		case 'syl_ref':
			echo esc_html( syl_listing_ref( $post_id ) );
			break;
		case 'syl_price':
			echo esc_html( syl_listing_display( $post_id, 'price' ) );
			break;
		case 'syl_state':
			$state = syl_listing_state( get_post( $post_id ) );
			echo '<span class="syl-pill syl-pill--' . esc_attr( $state[1] ) . '">' . esc_html( $state[0] ) . '</span>';
			if ( get_post_meta( $post_id, '_syl_featured', true ) ) {
				echo ' <span class="syl-pill syl-pill--info">' . esc_html__( 'Featured', 'settle-y-lyf' ) . '</span>';
			}
			break;
		case 'syl_seller':
			$seller = syl_listing_seller( $post_id );
			echo $seller ? esc_html( syl_user_name( $seller ) ) : '—';
			break;
		case 'syl_ndas':
			echo (int) syl_interest_count( $post_id );
			break;
	}
}
add_action( 'manage_business_listing_posts_custom_column', 'syl_listing_column', 10, 2 );

/* -------------------------------------------------------------------------
 * Industry multiples
 * ---------------------------------------------------------------------- */

/**
 * Fields on the add-industry form.
 */
function syl_industry_add_fields() {
	?>
	<div class="form-field">
		<label><?php esc_html_e( 'Valuation: profit multiple (low – high)', 'settle-y-lyf' ); ?></label>
		<input type="number" step="0.1" min="0" name="syl_multiple_low" value="2" style="width:6em"> – <input type="number" step="0.1" min="0" name="syl_multiple_high" value="4" style="width:6em">
	</div>
	<div class="form-field">
		<label><?php esc_html_e( 'Valuation: revenue multiple (used when not profitable)', 'settle-y-lyf' ); ?></label>
		<input type="number" step="0.1" min="0" name="syl_revenue_multiple" value="0.5" style="width:6em">
	</div>
	<?php
	wp_nonce_field( 'syl_industry', '_syl_industry_nonce' );
}
add_action( 'industry_add_form_fields', 'syl_industry_add_fields' );

/**
 * Fields on the edit-industry form.
 *
 * @param WP_Term $term Term.
 */
function syl_industry_edit_fields( $term ) {
	$m = syl_industry_multiples( $term->slug );
	?>
	<tr class="form-field">
		<th scope="row"><?php esc_html_e( 'Valuation: profit multiple', 'settle-y-lyf' ); ?></th>
		<td><input type="number" step="0.1" min="0" name="syl_multiple_low" value="<?php echo esc_attr( $m['low'] ); ?>" style="width:6em"> – <input type="number" step="0.1" min="0" name="syl_multiple_high" value="<?php echo esc_attr( $m['high'] ); ?>" style="width:6em">
		<p class="description"><?php esc_html_e( 'Used by the valuation estimator: yearly profit × multiple.', 'settle-y-lyf' ); ?></p></td>
	</tr>
	<tr class="form-field">
		<th scope="row"><?php esc_html_e( 'Valuation: revenue multiple', 'settle-y-lyf' ); ?></th>
		<td><input type="number" step="0.1" min="0" name="syl_revenue_multiple" value="<?php echo esc_attr( $m['revenue'] ); ?>" style="width:6em">
		<?php wp_nonce_field( 'syl_industry', '_syl_industry_nonce' ); ?></td>
	</tr>
	<?php
}
add_action( 'industry_edit_form_fields', 'syl_industry_edit_fields' );

/**
 * Save industry multiples.
 *
 * @param int $term_id Term ID.
 */
function syl_save_industry( $term_id ) {
	if ( ! isset( $_POST['_syl_industry_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_syl_industry_nonce'] ) ), 'syl_industry' ) || ! current_user_can( 'syl_manage_leads' ) ) {
		return;
	}
	foreach ( array( 'syl_multiple_low', 'syl_multiple_high', 'syl_revenue_multiple' ) as $key ) {
		if ( isset( $_POST[ $key ] ) ) {
			update_term_meta( $term_id, $key, max( 0, (float) $_POST[ $key ] ) );
		}
	}
}
add_action( 'created_industry', 'syl_save_industry' );
add_action( 'edited_industry', 'syl_save_industry' );

/**
 * Plugin action links.
 *
 * @param array $links Links.
 * @return array
 */
function syl_plugin_links( $links ) {
	array_unshift( $links, '<a href="' . esc_url( admin_url( 'admin.php?page=syl-settings' ) ) . '">' . esc_html__( 'Settings', 'settle-y-lyf' ) . '</a>' );
	return $links;
}
add_filter( 'plugin_action_links_' . plugin_basename( SYL_FILE ), 'syl_plugin_links' );

/**
 * Set-up warnings: missing sodium, WooCommerce still in "Coming soon" mode, Nginx and the private folder.
 */
function syl_admin_notices() {
	if ( ! current_user_can( 'syl_manage_settings' ) ) {
		return;
	}
	if ( ! function_exists( 'sodium_crypto_secretbox' ) ) {
		echo '<div class="notice notice-error"><p>' . esc_html__( 'Business Deal Karo: the PHP sodium extension is missing, so documents cannot be encrypted. Ask your host to enable it.', 'settle-y-lyf' ) . '</p></div>';
	}
	$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
	$ours   = $screen && ( false !== strpos( $screen->id, 'syl' ) || 'dashboard' === $screen->id );
	if ( $ours && syl_wc_active() && 'yes' === get_option( 'woocommerce_coming_soon' ) && count( syl_wc_missing_products() ) < 3 ) {
		echo '<div class="notice notice-warning"><p>' . esc_html__( 'Business Deal Karo: WooCommerce is in "Coming soon" mode, so visitors cannot reach the checkout to pay the listing fee or buy a valuation report.', 'settle-y-lyf' ) . ' <a href="' . esc_url( admin_url( 'admin.php?page=wc-settings&tab=site-visibility' ) ) . '">' . esc_html__( 'When you are ready, set Site visibility to Live.', 'settle-y-lyf' ) . '</a></p></div>';
	}
	$server = isset( $_SERVER['SERVER_SOFTWARE'] ) ? strtolower( sanitize_text_field( wp_unslash( $_SERVER['SERVER_SOFTWARE'] ) ) ) : '';
	if ( false !== strpos( $server, 'nginx' ) && ! defined( 'SYL_PRIVATE_DIR' ) && ! get_option( 'syl_nginx_notice_dismissed' ) ) {
		echo '<div class="notice notice-warning"><p>' . esc_html__( 'Business Deal Karo: your server runs Nginx, which ignores .htaccess. Documents are encrypted, but also add "location ~* /wp-content/uploads/syl-private/ { deny all; }" or define SYL_PRIVATE_DIR outside the web root in wp-config.php.', 'settle-y-lyf' ) . '</p></div>';
	}
}
add_action( 'admin_notices', 'syl_admin_notices' );

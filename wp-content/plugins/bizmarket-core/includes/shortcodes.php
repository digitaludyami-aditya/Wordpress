<?php
/**
 * Shortcodes: [bizmarket_submit_listing], [bizmarket_dashboard],
 * [bizmarket_submit_buyer], [bizmarket_advisor_form].
 *
 * @package BizMarket
 */

defined( 'ABSPATH' ) || exit;

add_shortcode( 'bizmarket_submit_listing', 'bm_shortcode_submit_listing' );
add_shortcode( 'bizmarket_dashboard', 'bm_shortcode_dashboard' );
add_shortcode( 'bizmarket_submit_buyer', 'bm_shortcode_submit_buyer' );
add_shortcode( 'bizmarket_advisor_form', 'bm_shortcode_advisor_form' );

/**
 * Login / register prompt for members-only screens.
 *
 * @param string $message Intro text.
 * @return string
 */
function bm_login_prompt( $message ) {
	$redirect = get_permalink();
	ob_start();
	?>
	<div class="bm-auth">
		<p class="bm-auth__intro"><?php echo esc_html( $message ); ?></p>
		<?php
		wp_login_form(
			array(
				'redirect'       => $redirect,
				'label_username' => __( 'Email or username', 'bizmarket' ),
			)
		);
		?>
		<p class="bm-auth__links">
			<?php if ( get_option( 'users_can_register' ) ) : ?>
				<?php esc_html_e( 'New here?', 'bizmarket' ); ?>
				<a href="<?php echo esc_url( wp_registration_url() ); ?>"><?php esc_html_e( 'Create a free account', 'bizmarket' ); ?></a> &middot;
			<?php endif; ?>
			<a href="<?php echo esc_url( wp_lostpassword_url( $redirect ) ); ?>"><?php esc_html_e( 'Forgot password?', 'bizmarket' ); ?></a>
		</p>
	</div>
	<?php
	return ob_get_clean();
}

/**
 * Seller submission form.
 *
 * @return string
 */
function bm_shortcode_submit_listing() {
	if ( ! is_user_logged_in() ) {
		return bm_login_prompt( __( 'Log in or create a free account to list your business. You can save and edit your listing at any time.', 'bizmarket' ) );
	}

	$listing = null;
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only lookup, ownership checked below.
	$edit_id = isset( $_GET['edit'] ) ? absint( $_GET['edit'] ) : 0;
	if ( $edit_id ) {
		$candidate = get_post( $edit_id );
		if ( $candidate && 'business_listing' === $candidate->post_type
			&& ( (int) $candidate->post_author === get_current_user_id() || current_user_can( 'edit_post', $edit_id ) ) ) {
			$listing = $candidate;
		} else {
			return '<div class="bm-notice bm-notice--error">' . esc_html__( 'You cannot edit this listing.', 'bizmarket' ) . '</div>';
		}
	}

	$state  = get_transient( bm_form_state_key() );
	$errors = array();
	$old    = array();
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended
	if ( is_array( $state ) && isset( $_GET['bm_error'] ) ) {
		$errors = (array) $state['errors'];
		$old    = (array) $state['old'];
	}

	ob_start();
	include BM_PATH . 'includes/views/submit-form.php';
	return ob_get_clean();
}

/**
 * Member dashboard.
 *
 * @return string
 */
function bm_shortcode_dashboard() {
	if ( ! is_user_logged_in() ) {
		return bm_login_prompt( __( 'Log in to manage your listings, read buyer inquiries and see the businesses you saved.', 'bizmarket' ) );
	}
	$user = wp_get_current_user();
	ob_start();
	include BM_PATH . 'includes/views/dashboard.php';
	return ob_get_clean();
}

/**
 * Buyer / investor acquisition request form.
 *
 * @return string
 */
function bm_shortcode_submit_buyer() {
	if ( ! is_user_logged_in() ) {
		return bm_login_prompt( __( 'Log in or create a free account to post what you want to acquire. Sellers with matching businesses will contact you.', 'bizmarket' ) );
	}

	$request = null;
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only lookup, ownership checked below.
	$edit_id = isset( $_GET['edit'] ) ? absint( $_GET['edit'] ) : 0;
	if ( $edit_id ) {
		$candidate = get_post( $edit_id );
		if ( $candidate && 'buyer_request' === $candidate->post_type
			&& ( (int) $candidate->post_author === get_current_user_id() || current_user_can( 'edit_post', $edit_id ) ) ) {
			$request = $candidate;
		} else {
			return '<div class="bm-notice bm-notice--error">' . esc_html__( 'You cannot edit this request.', 'bizmarket' ) . '</div>';
		}
	}

	$state  = get_transient( bm_form_state_key() );
	$errors = array();
	$old    = array();
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended
	if ( is_array( $state ) && isset( $_GET['bm_error'] ) ) {
		$errors = (array) $state['errors'];
		$old    = (array) $state['old'];
	}

	ob_start();
	include BM_PATH . 'includes/views/buyer-form.php';
	return ob_get_clean();
}

/**
 * "Talk to an advisor" form.
 *
 * @return string
 */
function bm_shortcode_advisor_form() {
	ob_start();
	include BM_PATH . 'includes/views/advisor-form.php';
	return ob_get_clean();
}

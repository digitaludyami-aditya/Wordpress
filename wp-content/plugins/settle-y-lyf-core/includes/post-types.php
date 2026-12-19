<?php
/**
 * Listing post type and taxonomies, plus the protections that keep sellers anonymous.
 *
 * @package SettleYLyf
 */

defined( 'ABSPATH' ) || exit;

/**
 * Register the business_listing post type and its taxonomies.
 */
function syl_register_post_types() {
	register_post_type(
		'business_listing',
		array(
			'labels'          => array(
				'name'               => __( 'Listings', 'settle-y-lyf' ),
				'singular_name'      => __( 'Listing', 'settle-y-lyf' ),
				'add_new'            => __( 'Add listing', 'settle-y-lyf' ),
				'add_new_item'       => __( 'Add listing', 'settle-y-lyf' ),
				'edit_item'          => __( 'Edit listing', 'settle-y-lyf' ),
				'view_item'          => __( 'View listing', 'settle-y-lyf' ),
				'search_items'       => __( 'Search listings', 'settle-y-lyf' ),
				'not_found'          => __( 'No listings found.', 'settle-y-lyf' ),
				'not_found_in_trash' => __( 'No listings in the bin.', 'settle-y-lyf' ),
				'all_items'          => __( 'Listings', 'settle-y-lyf' ),
				'menu_name'          => __( 'Listings', 'settle-y-lyf' ),
			),
			'public'          => true,
			'has_archive'     => false,
			'show_in_menu'    => 'syl',
			// Kept off the REST API so the seller (post author) is never exposed through /wp/v2/users.
			'show_in_rest'    => false,
			'rewrite'         => array(
				'slug'       => apply_filters( 'syl_listing_slug', 'business' ),
				'with_front' => false,
			),
			'supports'        => array( 'title', 'editor', 'thumbnail', 'excerpt', 'revisions' ),
			'capability_type' => array( 'business_listing', 'business_listings' ),
			'map_meta_cap'    => true,
			'menu_icon'       => 'dashicons-store',
		)
	);

	$tax_caps = array(
		'manage_terms' => 'syl_manage_leads',
		'edit_terms'   => 'syl_manage_leads',
		'delete_terms' => 'syl_manage_leads',
		'assign_terms' => 'edit_business_listings',
	);

	register_taxonomy(
		'industry',
		'business_listing',
		array(
			'labels'            => array(
				'name'          => __( 'Industries', 'settle-y-lyf' ),
				'singular_name' => __( 'Industry', 'settle-y-lyf' ),
				'add_new_item'  => __( 'Add industry', 'settle-y-lyf' ),
				'edit_item'     => __( 'Edit industry', 'settle-y-lyf' ),
				'search_items'  => __( 'Search industries', 'settle-y-lyf' ),
			),
			'hierarchical'      => true,
			'public'            => true,
			'show_in_rest'      => true,
			'show_admin_column' => true,
			'capabilities'      => $tax_caps,
			'rewrite'           => array(
				'slug'       => apply_filters( 'syl_industry_slug', 'businesses-for-sale/industry' ),
				'with_front' => false,
			),
		)
	);

	register_taxonomy(
		'business_location',
		'business_listing',
		array(
			'labels'            => array(
				'name'          => __( 'Cities', 'settle-y-lyf' ),
				'singular_name' => __( 'City', 'settle-y-lyf' ),
				'add_new_item'  => __( 'Add city', 'settle-y-lyf' ),
				'edit_item'     => __( 'Edit city', 'settle-y-lyf' ),
				'search_items'  => __( 'Search cities', 'settle-y-lyf' ),
			),
			'hierarchical'      => true,
			'public'            => true,
			'show_in_rest'      => true,
			'show_admin_column' => true,
			'capabilities'      => $tax_caps,
			'rewrite'           => array(
				'slug'       => apply_filters( 'syl_location_slug', 'businesses-for-sale-in' ),
				'with_front' => false,
			),
		)
	);
}
add_action( 'init', 'syl_register_post_types', 5 );

/**
 * Whether we are rendering a listing on the front end.
 *
 * @return bool
 */
function syl_is_listing_context() {
	return ! is_admin() && 'business_listing' === get_post_type();
}

/**
 * Hide the seller's name wherever a theme or plugin prints the post author of a listing.
 *
 * @param string $name Author name.
 * @return string
 */
function syl_mask_author( $name ) {
	return syl_is_listing_context() ? syl_setting( 'company_name' ) : $name;
}
add_filter( 'the_author', 'syl_mask_author', 99 );
add_filter( 'get_the_author_display_name', 'syl_mask_author', 99 );

/**
 * Point listing author links to the listings page instead of the seller's author archive.
 *
 * @param string $link Link.
 * @return string
 */
function syl_mask_author_link( $link ) {
	return syl_is_listing_context() ? syl_page_url( 'listings' ) : $link;
}
add_filter( 'author_link', 'syl_mask_author_link', 99 );

/**
 * Strip the author from oEmbed data of listings.
 *
 * @param array   $data Data.
 * @param WP_Post $post Post.
 * @return array
 */
function syl_mask_oembed( $data, $post ) {
	if ( $post && 'business_listing' === $post->post_type ) {
		$data['author_name'] = syl_setting( 'company_name' );
		$data['author_url']  = home_url( '/' );
	}
	return $data;
}
add_filter( 'oembed_response_data', 'syl_mask_oembed', 99, 2 );

/**
 * Keep sellers out of the users sitemap (only authors of normal posts are listed).
 *
 * @param array $args Query args.
 * @return array
 */
function syl_sitemap_users( $args ) {
	$args['has_published_posts'] = array( 'post' );
	return $args;
}
add_filter( 'wp_sitemaps_users_query_args', 'syl_sitemap_users' );

/**
 * Author archives never list business listings.
 *
 * @param WP_Query $query Query.
 */
function syl_author_archive_guard( $query ) {
	if ( ! is_admin() && $query->is_main_query() && $query->is_author() ) {
		$types = (array) $query->get( 'post_type' );
		if ( in_array( 'business_listing', $types, true ) ) {
			$query->set( 'post_type', array_values( array_diff( $types, array( 'business_listing' ) ) ) ?: 'post' );
		}
	}
}
add_action( 'pre_get_posts', 'syl_author_archive_guard' );

/**
 * Members (sellers, buyers, founders, partners) have no public author page: /?author=ID and
 * /author/name/ return 404, so names cannot be listed by counting user IDs.
 */
function syl_block_member_author_pages() {
	if ( ! is_author() ) {
		return;
	}
	$author = get_queried_object();
	if ( ! $author instanceof WP_User ) {
		$author = get_userdata( (int) get_query_var( 'author' ) );
	}
	if ( $author && ( syl_user_member_roles( $author->ID ) || ! user_can( $author, 'edit_posts' ) ) ) {
		global $wp_query;
		$wp_query->set_404();
		status_header( 404 );
		nocache_headers();
	}
}
add_action( 'template_redirect', 'syl_block_member_author_pages', 0 );

/**
 * Stop the ?author=ID → /author/username/ redirect for members (it reveals the login name).
 *
 * @param string $redirect Redirect URL.
 * @return string|false
 */
function syl_no_member_author_redirect( $redirect ) {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only check.
	if ( $redirect && isset( $_GET['author'] ) ) {
		$author = get_userdata( absint( $_GET['author'] ) );
		if ( ! $author || syl_user_member_roles( $author->ID ) || ! user_can( $author, 'edit_posts' ) ) {
			return false;
		}
	}
	return $redirect;
}
add_filter( 'redirect_canonical', 'syl_no_member_author_redirect', 10 );

/**
 * Only published listings are public. Pending listings can be previewed by their seller and staff.
 */
function syl_listing_previews() {
	if ( is_admin() || ! is_singular( 'business_listing' ) ) {
		return;
	}
	$post = get_queried_object();
	if ( $post && 'publish' !== $post->post_status && ! syl_can_manage_listing( $post->ID ) ) {
		global $wp_query;
		$wp_query->set_404();
		status_header( 404 );
	}
}
add_action( 'template_redirect', 'syl_listing_previews', 1 );

/**
 * Let sellers preview their own pending listing on the front end via ?syl_preview=1.
 *
 * @param array $posts Posts.
 * @param WP_Query $query Query.
 * @return array
 */
function syl_allow_owner_preview( $posts, $query ) {
	if ( is_admin() || ! $query->is_main_query() || ! empty( $posts ) || ! is_user_logged_in() ) {
		return $posts;
	}
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only preview for the owner.
	if ( empty( $_GET['syl_preview'] ) || 'business_listing' !== $query->get( 'post_type' ) ) {
		return $posts;
	}
	$id    = (int) $query->get( 'p' );
	$name  = $query->get( 'name' );
	$found = array();
	if ( $id ) {
		$post  = get_post( $id );
		$found = ( $post && 'business_listing' === $post->post_type ) ? array( $post ) : array();
	} elseif ( $name ) {
		$found = get_posts(
			array(
				'post_type'   => 'business_listing',
				'name'        => $name,
				'post_status' => array( 'pending', 'draft', 'private' ),
				'numberposts' => 1,
			)
		);
	}
	if ( $found && syl_can_manage_listing( $found[0]->ID ) ) {
		$query->is_404      = false;
		$query->is_single   = true;
		$query->is_singular = true;
		return $found;
	}
	return $posts;
}
add_filter( 'the_posts', 'syl_allow_owner_preview', 10, 2 );

/**
 * Front-end preview link for a listing in any status.
 *
 * @param int $listing_id Listing ID.
 * @return string
 */
function syl_listing_preview_url( $listing_id ) {
	if ( 'publish' === get_post_status( $listing_id ) ) {
		return get_permalink( $listing_id );
	}
	return add_query_arg(
		array(
			'post_type'   => 'business_listing',
			'p'           => (int) $listing_id,
			'syl_preview' => 1,
		),
		home_url( '/' )
	);
}

/**
 * Whether the current user owns a listing or is staff.
 *
 * @param int $listing_id Listing ID.
 * @param int $user_id    User ID (current by default).
 * @return bool
 */
function syl_can_manage_listing( $listing_id, $user_id = 0 ) {
	$user_id = $user_id ? $user_id : get_current_user_id();
	if ( ! $user_id ) {
		return false;
	}
	if ( syl_is_staff( $user_id ) ) {
		return true;
	}
	$post = get_post( $listing_id );
	return $post && 'business_listing' === $post->post_type && (int) $post->post_author === (int) $user_id;
}

/**
 * Seller (author) of a listing.
 *
 * @param int $listing_id Listing ID.
 * @return int
 */
function syl_listing_seller( $listing_id ) {
	$post = get_post( $listing_id );
	return $post ? (int) $post->post_author : 0;
}

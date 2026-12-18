<?php
/**
 * Post types and taxonomies.
 *
 * @package BizMarket
 */

defined( 'ABSPATH' ) || exit;

add_action( 'init', 'bm_register_post_types' );
add_action( 'init', 'bm_register_taxonomies' );

/**
 * Register the business listing and inquiry post types.
 */
function bm_register_post_types() {
	register_post_type(
		'business_listing',
		array(
			'labels'        => array(
				'name'               => __( 'Business Listings', 'bizmarket' ),
				'singular_name'      => __( 'Business Listing', 'bizmarket' ),
				'menu_name'          => __( 'Listings', 'bizmarket' ),
				'add_new'            => __( 'Add Listing', 'bizmarket' ),
				'add_new_item'       => __( 'Add New Business Listing', 'bizmarket' ),
				'edit_item'          => __( 'Edit Business Listing', 'bizmarket' ),
				'new_item'           => __( 'New Business Listing', 'bizmarket' ),
				'view_item'          => __( 'View Listing', 'bizmarket' ),
				'search_items'       => __( 'Search Listings', 'bizmarket' ),
				'not_found'          => __( 'No listings found', 'bizmarket' ),
				'not_found_in_trash' => __( 'No listings found in Trash', 'bizmarket' ),
				'all_items'          => __( 'All Listings', 'bizmarket' ),
				'archives'           => __( 'Businesses for Sale', 'bizmarket' ),
			),
			'public'        => true,
			'has_archive'   => 'businesses',
			'rewrite'       => array(
				'slug'       => 'business',
				'with_front' => false,
			),
			'menu_icon'     => 'dashicons-store',
			'menu_position' => 5,
			'supports'      => array( 'title', 'editor', 'excerpt', 'thumbnail', 'author' ),
			'show_in_rest'  => true,
		)
	);

	register_post_type(
		'buyer_request',
		array(
			'labels'        => array(
				'name'               => __( 'Buyer Requests', 'bizmarket' ),
				'singular_name'      => __( 'Buyer Request', 'bizmarket' ),
				'menu_name'          => __( 'Buyer Requests', 'bizmarket' ),
				'add_new'            => __( 'Add Request', 'bizmarket' ),
				'add_new_item'       => __( 'Add New Buyer Request', 'bizmarket' ),
				'edit_item'          => __( 'Edit Buyer Request', 'bizmarket' ),
				'view_item'          => __( 'View Request', 'bizmarket' ),
				'search_items'       => __( 'Search Requests', 'bizmarket' ),
				'not_found'          => __( 'No buyer requests found', 'bizmarket' ),
				'all_items'          => __( 'All Buyer Requests', 'bizmarket' ),
				'archives'           => __( 'Buyers & Investors', 'bizmarket' ),
			),
			'public'        => true,
			'has_archive'   => 'buyers',
			'rewrite'       => array(
				'slug'       => 'buyer',
				'with_front' => false,
			),
			'menu_icon'     => 'dashicons-groups',
			'menu_position' => 6,
			'supports'      => array( 'title', 'editor', 'author' ),
			'show_in_rest'  => true,
		)
	);

	register_post_type(
		'bm_inquiry',
		array(
			'labels'          => array(
				'name'          => __( 'Buyer Inquiries', 'bizmarket' ),
				'singular_name' => __( 'Buyer Inquiry', 'bizmarket' ),
				'menu_name'     => __( 'Inquiries', 'bizmarket' ),
				'edit_item'     => __( 'View Inquiry', 'bizmarket' ),
				'not_found'     => __( 'No inquiries yet', 'bizmarket' ),
			),
			'public'          => false,
			'show_ui'         => true,
			'show_in_menu'    => 'edit.php?post_type=business_listing',
			'supports'        => array( 'title', 'editor' ),
			'capability_type' => 'post',
			'capabilities'    => array( 'create_posts' => 'do_not_allow' ),
			'map_meta_cap'    => true,
		)
	);
}

/**
 * Register industry and location taxonomies.
 */
function bm_register_taxonomies() {
	register_taxonomy(
		'industry',
		array( 'business_listing', 'buyer_request' ),
		array(
			'labels'            => array(
				'name'          => __( 'Industries', 'bizmarket' ),
				'singular_name' => __( 'Industry', 'bizmarket' ),
				'all_items'     => __( 'All Industries', 'bizmarket' ),
				'add_new_item'  => __( 'Add New Industry', 'bizmarket' ),
				'edit_item'     => __( 'Edit Industry', 'bizmarket' ),
			),
			'hierarchical'      => true,
			'show_admin_column' => true,
			'show_in_rest'      => true,
			'rewrite'           => array(
				'slug'       => 'industry',
				'with_front' => false,
			),
		)
	);

	register_taxonomy(
		'business_location',
		array( 'business_listing', 'buyer_request' ),
		array(
			'labels'            => array(
				'name'          => __( 'Locations', 'bizmarket' ),
				'singular_name' => __( 'Location', 'bizmarket' ),
				'all_items'     => __( 'All Locations', 'bizmarket' ),
				'add_new_item'  => __( 'Add New Location', 'bizmarket' ),
				'edit_item'     => __( 'Edit Location', 'bizmarket' ),
			),
			'hierarchical'      => true,
			'show_admin_column' => true,
			'show_in_rest'      => true,
			'rewrite'           => array(
				'slug'       => 'location',
				'with_front' => false,
			),
		)
	);
}

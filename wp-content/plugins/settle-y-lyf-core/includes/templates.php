<?php
/**
 * Front-end output that works with any theme (Hello Elementor, Astra, Kadence, block themes):
 * assets, the single listing (through the_content, so Elementor's Post Content widget shows it),
 * city and industry archive pages, noindex on private pages.
 *
 * @package SettleYLyf
 */

defined( 'ABSPATH' ) || exit;

/**
 * Register styles and scripts; enqueue on pages that need them.
 */
function syl_enqueue_assets() {
	wp_register_style( 'syl', SYL_URL . 'assets/syl.css', array(), SYL_VERSION );
	wp_register_script( 'syl', SYL_URL . 'assets/syl.js', array(), SYL_VERSION, true );

	$primary = sanitize_hex_color( syl_setting( 'color_primary' ) );
	$accent  = sanitize_hex_color( syl_setting( 'color_accent' ) );
	$css     = ':root{' . ( $primary ? '--syl-primary:' . $primary . ';' : '' ) . ( $accent ? '--syl-accent:' . $accent . ';' : '' ) . '}';
	wp_add_inline_style( 'syl', $css );

	// The UTM script is tiny and runs on every page so first-visit campaign tags are kept.
	wp_enqueue_script( 'syl' );
	if ( syl_page_needs_assets() ) {
		wp_enqueue_style( 'syl' );
	}
	if ( is_singular( 'business_listing' ) ) {
		wp_enqueue_style( 'syl-font', 'https://fonts.googleapis.com/css2?family=Anek+Latin:wdth,wght@75..125,400..800&display=swap', array(), null ); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion -- Google Fonts.
		wp_enqueue_style( 'syl-single', SYL_URL . 'assets/single.css', array( 'syl' ), SYL_VERSION );
	}
}
add_action( 'wp_enqueue_scripts', 'syl_enqueue_assets', 20 ); // After the theme, so plugin styles win.

/**
 * Whether the current page shows plugin output.
 *
 * @return bool
 */
function syl_page_needs_assets() {
	if ( is_singular( 'business_listing' ) || is_post_type_archive( 'business_listing' ) || is_tax( array( 'industry', 'business_location' ) ) ) {
		return true;
	}
	$post = get_post();
	if ( $post && is_singular() ) {
		if ( false !== strpos( $post->post_content, '[syl_' ) ) {
			return true;
		}
		// Elementor stores shortcodes in its own data.
		$data = get_post_meta( $post->ID, '_elementor_data', true );
		if ( is_string( $data ) && false !== strpos( $data, 'syl_' ) ) {
			return true;
		}
	}
	return (bool) apply_filters( 'syl_load_assets', false );
}

/**
 * Shortcodes enqueue the stylesheet themselves too (for widgets, templates and page builders).
 */
function syl_use_assets() {
	wp_enqueue_style( 'syl' );
}

/**
 * Single listing: replace the content with the listing layout.
 *
 * @param string $content Content.
 * @return string
 */
function syl_single_listing_content( $content ) {
	if ( ! is_singular( 'business_listing' ) || ! in_the_loop() || ! is_main_query() ) {
		return $content;
	}
	static $running = false;
	if ( $running ) {
		return $content;
	}
	$running = true;
	syl_use_assets();
	$post_id = get_the_ID();
	syl_count_view( $post_id );
	if ( is_user_logged_in() ) {
		syl_no_cache();
	}
	$html    = syl_render(
		'single-listing.php',
		array(
			'listing_id'  => $post_id,
			'description' => $content,
		)
	);
	$running = false;
	return $html;
}
add_filter( 'the_content', 'syl_single_listing_content', 20 );

/**
 * City and industry archives use the plugin's template unless the theme or Elementor provides one.
 *
 * @param string $template Template.
 * @return string
 */
function syl_archive_template( $template ) {
	if ( ! is_tax( array( 'industry', 'business_location' ) ) ) {
		return $template;
	}
	$term  = get_queried_object();
	$theme = locate_template( array( 'taxonomy-' . $term->taxonomy . '-' . $term->slug . '.php', 'taxonomy-' . $term->taxonomy . '.php', 'settle-y-lyf/archive-listing.php' ) );
	if ( $theme ) {
		return $theme;
	}
	if ( wp_is_block_theme() ) {
		return $template;
	}
	return SYL_PATH . 'templates/archive-listing.php';
}
add_filter( 'template_include', 'syl_archive_template', 9 );

/**
 * Block themes: render the listings grid in place of the archive's post loop.
 *
 * @param string $block_content Block HTML.
 * @param array  $block         Block.
 * @return string
 */
function syl_block_archive( $block_content, $block ) {
	static $done = false;
	if ( $done || 'core/query' !== $block['blockName'] || ! is_tax( array( 'industry', 'business_location' ) ) ) {
		return $block_content;
	}
	$done = true;
	return syl_archive_listings_html();
}
add_filter( 'render_block', 'syl_block_archive', 10, 2 );

/**
 * Listings grid for the current city or industry archive.
 *
 * @return string
 */
function syl_archive_listings_html() {
	$term  = get_queried_object();
	$fixed = array( 'industry' === $term->taxonomy ? 'industry' : 'city' => $term->slug );
	return syl_shortcode_listings(
		array(
			'industry' => isset( $fixed['industry'] ) ? $fixed['industry'] : '',
			'city'     => isset( $fixed['city'] ) ? $fixed['city'] : '',
		)
	);
}

/**
 * Archive heading text, e.g. "Businesses for sale in Pune".
 *
 * @return string
 */
function syl_archive_title() {
	$term = get_queried_object();
	if ( ! $term instanceof WP_Term ) {
		return '';
	}
	/* translators: %s: city */
	return 'business_location' === $term->taxonomy ? sprintf( __( 'Businesses for sale in %s', 'settle-y-lyf' ), $term->name ) : sprintf( /* translators: %s: industry */ __( '%s businesses for sale', 'settle-y-lyf' ), $term->name );
}

/**
 * Nicer archive titles in themes that print them.
 *
 * @param string $title Title.
 * @return string
 */
function syl_filter_archive_title( $title ) {
	return is_tax( array( 'industry', 'business_location' ) ) ? syl_archive_title() : $title;
}
add_filter( 'get_the_archive_title', 'syl_filter_archive_title' );

/**
 * Keep private pages out of search engines and page caches.
 */
function syl_private_pages() {
	$pages = (array) get_option( 'syl_pages', array() );
	$ids   = array_filter( array( isset( $pages['dashboard'] ) ? $pages['dashboard'] : 0, isset( $pages['login'] ) ? $pages['login'] : 0, isset( $pages['register'] ) ? $pages['register'] : 0 ) );
	if ( $ids && is_page( $ids ) ) {
		syl_no_cache();
		add_filter( 'wp_robots', 'wp_robots_no_robots' );
	}
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended
	if ( is_singular( 'business_listing' ) && ! empty( $_GET['syl_preview'] ) ) {
		add_filter( 'wp_robots', 'wp_robots_no_robots' );
	}
}
add_action( 'template_redirect', 'syl_private_pages' );

/**
 * Body classes.
 *
 * @param array $classes Classes.
 * @return array
 */
function syl_body_class( $classes ) {
	if ( is_singular( 'business_listing' ) ) {
		$classes[] = 'syl-single-listing';
	}
	if ( is_tax( array( 'industry', 'business_location' ) ) ) {
		$classes[] = 'syl-listing-archive';
	}
	return $classes;
}
add_filter( 'body_class', 'syl_body_class' );

/**
 * Structured data for a listing (schema.org Product with an Offer; no seller identity).
 */
function syl_listing_schema() {
	if ( ! is_singular( 'business_listing' ) ) {
		return;
	}
	$id    = get_queried_object_id();
	$price = (int) get_post_meta( $id, '_syl_price', true );
	$data  = array(
		'@context'    => 'https://schema.org',
		'@type'       => 'Product',
		'name'        => get_the_title( $id ),
		'description' => wp_trim_words( wp_strip_all_tags( get_post_field( 'post_content', $id ) ), 50 ),
		'sku'         => syl_listing_ref( $id ),
		'category'    => syl_listing_display( $id, 'industry' ),
		'url'         => get_permalink( $id ),
	);
	if ( $price > 0 ) {
		$data['offers'] = array(
			'@type'         => 'Offer',
			'price'         => $price,
			'priceCurrency' => 'INR',
			'availability'  => 'sold' === syl_sale_status( $id ) ? 'https://schema.org/SoldOut' : 'https://schema.org/InStock',
		);
	}
	if ( has_post_thumbnail( $id ) ) {
		$data['image'] = get_the_post_thumbnail_url( $id, 'large' );
	}
	echo '<script type="application/ld+json">' . wp_json_encode( $data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . '</script>' . "\n";
}
add_action( 'wp_head', 'syl_listing_schema' );

/**
 * Placeholder "cover" for listings without a photo: industry initials on brand colour.
 *
 * @param int    $listing_id Listing ID.
 * @param string $size       Image size.
 * @return string HTML.
 */
function syl_listing_cover( $listing_id, $size = 'medium_large' ) {
	if ( has_post_thumbnail( $listing_id ) ) {
		return get_the_post_thumbnail(
			$listing_id,
			$size,
			array(
				'class'   => 'syl-cover__img',
				'loading' => 'lazy',
				'alt'     => '',
			)
		);
	}
	$industry = syl_listing_display( $listing_id, 'industry' );
	return '<span class="syl-cover__ph" aria-hidden="true">' . syl_shutter( $industry ? $industry : __( 'Business', 'settle-y-lyf' ) ) . '</span>';
}

/**
 * A closed shop shutter painted with the industry. Shown when a listing has no photo.
 *
 * @param string $words Industry name.
 * @return string HTML.
 */
function syl_shutter( $words ) {
	static $order = null;
	if ( null === $order ) {
		$order = array_flip( array_values( syl_industry_options() ) );
	}
	$tone = isset( $order[ $words ] ) ? ( $order[ $words ] + 1 ) % 5 : 0; // Each industry keeps its colour on every page.
	return '<span class="syl-shutter syl-shutter--' . $tone . '" aria-hidden="true"><b>' . esc_html( $words ) . '</b></span>';
}

/**
 * Other businesses to show under a listing: the same industry first, then the newest.
 *
 * @param int $listing_id Listing.
 * @param int $count      How many.
 * @return array title, posts (IDs)
 */
function syl_similar_listings( $listing_id, $count = 3 ) {
	$term = syl_primary_term( 'industry', $listing_id );
	$find = function ( $filters, $skip, $number ) {
		$args                  = syl_listing_query_args( $filters, 1, $number );
		$args['post__not_in']  = $skip; // phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_post__not_in -- at most a few IDs.
		$args['fields']        = 'ids';
		$args['no_found_rows'] = true;
		return get_posts( array_merge( $args, array( 'suppress_filters' => false ) ) );
	};
	$same = $term ? $find( array( 'industry' => $term->slug ), array( $listing_id ), $count ) : array();
	$rest = count( $same ) < $count ? $find( array(), array_merge( array( $listing_id ), $same ), $count - count( $same ) ) : array();
	/* translators: %s: industry */
	$title = count( $same ) === $count ? sprintf( __( 'More in %s', 'settle-y-lyf' ), $term->name ) : __( 'More businesses for sale', 'settle-y-lyf' );
	return apply_filters(
		'syl_similar_listings',
		array(
			'title' => $title,
			'posts' => array_merge( $same, $rest ),
		),
		$listing_id
	);
}

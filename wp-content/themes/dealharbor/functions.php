<?php
/**
 * DealHarbor theme setup.
 *
 * @package DealHarbor
 */

defined( 'ABSPATH' ) || exit;

define( 'DH_VERSION', '1.0.0' );

add_action( 'after_setup_theme', 'dh_setup' );

/**
 * Theme supports, menus and image sizes.
 */
function dh_setup() {
	load_theme_textdomain( 'dealharbor', get_template_directory() . '/languages' );
	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'automatic-feed-links' );
	add_theme_support( 'html5', array( 'search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script' ) );
	add_theme_support( 'custom-logo', array( 'height' => 48, 'width' => 200, 'flex-width' => true, 'flex-height' => true ) );
	add_theme_support( 'responsive-embeds' );
	add_theme_support( 'align-wide' );

	add_image_size( 'dh-card', 720, 460, true );
	add_image_size( 'dh-hero', 1400, 780, true );

	register_nav_menus(
		array(
			'primary' => __( 'Primary menu', 'dealharbor' ),
			'footer'  => __( 'Footer menu', 'dealharbor' ),
		)
	);
}

add_action( 'wp_enqueue_scripts', 'dh_assets' );

/**
 * Styles and scripts.
 */
function dh_assets() {
	wp_enqueue_style( 'dh-fonts', 'https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,500;9..144,600;9..144,700&family=Inter:wght@400;500;600;700&display=swap', array(), null ); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion
	wp_enqueue_style( 'dh-style', get_stylesheet_uri(), array(), DH_VERSION );
	wp_enqueue_script( 'dh-main', get_template_directory_uri() . '/assets/js/main.js', array(), DH_VERSION, array( 'strategy' => 'defer', 'in_footer' => true ) );
	wp_localize_script(
		'dh-main',
		'DH',
		array(
			'currency' => function_exists( 'bm_setting' ) ? bm_setting( 'currency_symbol', '₹' ) : '₹',
			'indian'   => function_exists( 'bm_setting' ) ? 'indian' === bm_setting( 'number_format', 'indian' ) : true,
		)
	);
}

add_filter( 'wp_resource_hints', 'dh_resource_hints', 10, 2 );

/**
 * Preconnect to the font host.
 *
 * @param array  $urls          URLs.
 * @param string $relation_type Relation.
 * @return array
 */
function dh_resource_hints( $urls, $relation_type ) {
	if ( 'preconnect' === $relation_type ) {
		$urls[] = array( 'href' => 'https://fonts.gstatic.com', 'crossorigin' );
	}
	return $urls;
}

add_action( 'admin_notices', 'dh_require_plugin_notice' );

/**
 * Warn when the marketplace plugin is not active.
 */
function dh_require_plugin_notice() {
	if ( function_exists( 'bm_get' ) || ! current_user_can( 'activate_plugins' ) ) {
		return;
	}
	echo '<div class="notice notice-warning"><p>' . esc_html__( 'The DealHarbor theme needs the "BizMarket Core" plugin for business listings. Please activate it under Plugins.', 'dealharbor' ) . '</p></div>';
}

/**
 * Whether the marketplace plugin is available.
 *
 * @return bool
 */
function dh_has_market() {
	return function_exists( 'bm_get' ) && post_type_exists( 'business_listing' );
}

/**
 * Hue (0-359) derived from a string, used for listing placeholders.
 *
 * @param string $seed Seed.
 * @return int
 */
function dh_hue( $seed ) {
	return absint( crc32( (string) $seed ) ) % 360;
}

/**
 * Inline SVG icon for an industry (by slug keywords).
 *
 * @param string $slug Industry slug.
 * @param int    $size Pixel size.
 * @return string SVG markup.
 */
function dh_industry_icon( $slug, $size = 28 ) {
	$paths = array(
		'food'          => '<path d="M7 3v8a2 2 0 0 0 2 2v8M11 3v8a2 2 0 0 1-2 2M9 3v6"/><path d="M17 21V3c-2.2 1-3.5 3.5-3.5 7 0 2 1 3 3.5 3"/>',
		'retail'        => '<path d="M5 8h14l-1.2 12.2a1 1 0 0 1-1 .8H7.2a1 1 0 0 1-1-.8L5 8z"/><path d="M9 10V6a3 3 0 0 1 6 0v4"/>',
		'commerce'      => '<circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3c2.5 2.6 3.8 5.6 3.8 9s-1.3 6.4-3.8 9c-2.5-2.6-3.8-5.6-3.8-9S9.5 5.6 12 3z"/>',
		'technology'    => '<rect x="3" y="4" width="18" height="12" rx="2"/><path d="M8 20h8M12 16v4M8 9l-2 1.5L8 12M16 9l2 1.5-2 1.5"/>',
		'professional'  => '<rect x="3" y="7" width="18" height="13" rx="2"/><path d="M9 7V5a2 2 0 0 1 2-2h2a2 2 0 0 1 2 2v2M3 13h18"/>',
		'health'        => '<path d="M12 20s-7-4.3-8.8-8.6C1.8 8.2 3.8 4.8 7.2 4.8c2 0 3.6 1.1 4.8 2.7 1.2-1.6 2.8-2.7 4.8-2.7 3.4 0 5.4 3.4 4 6.6C19 15.7 12 20 12 20z"/><path d="M8 12h2.5l1.2-2.5 1.6 5 1.2-2.5H16"/>',
		'manufacturing' => '<path d="M3 21V10l6 3.5V10l6 3.5V5h6v16H3z"/><path d="M7 17h2M12 17h2M17 17h1"/>',
		'automotive'    => '<path d="M5 16V12l2-5h10l2 5v4"/><path d="M3 16h18v2H3z"/><circle cx="7.5" cy="18.5" r="1.5"/><circle cx="16.5" cy="18.5" r="1.5"/><path d="M5 12h14"/>',
		'construction'  => '<path d="M4 18h16M6 18v-3a6 6 0 0 1 12 0v3"/><path d="M10 9V6h4v3"/>',
		'education'     => '<path d="M2 9l10-5 10 5-10 5-10-5z"/><path d="M6 11v5c0 1.5 2.7 3 6 3s6-1.5 6-3v-5M22 9v6"/>',
		'travel'        => '<path d="M3 21h18M5 21V8l7-5 7 5v13"/><rect x="9" y="13" width="6" height="8"/><path d="M9 9h.01M15 9h.01"/>',
		'franchise'     => '<path d="M4 4h16v5H4z"/><path d="M6 9v11h12V9M10 20v-6h4v6"/>',
	);
	$aliases = array(
		'restaurant' => 'food',
		'cafe'       => 'food',
		'fmcg'       => 'retail',
		'd2c'        => 'retail',
		'saas'       => 'technology',
		'it-'        => 'technology',
		'healthcare' => 'health',
		'pharma'     => 'health',
		'school'     => 'education',
		'hotel'      => 'travel',
		'hospitality' => 'travel',
		'trading'    => 'franchise',
		'services'   => 'professional',
		'logistics'  => 'automotive',
		'textile'    => 'manufacturing',
	);
	$path    = '<path d="M4 21V9l8-6 8 6v12"/><path d="M9 21v-7h6v7"/>';
	$slug    = (string) $slug;
	foreach ( $paths + $aliases as $needle => $markup ) {
		if ( false !== strpos( $slug, $needle ) ) {
			$path = isset( $aliases[ $needle ] ) ? $paths[ $aliases[ $needle ] ] : $markup;
			break;
		}
	}
	return sprintf(
		'<svg class="dh-icon" width="%1$d" height="%1$d" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">%2$s</svg>',
		(int) $size,
		$path
	);
}

/**
 * Listing image, or a generated placeholder when no photo exists.
 *
 * @param int    $post_id Listing ID.
 * @param string $size    Image size.
 */
function dh_listing_media( $post_id, $size = 'dh-card' ) {
	if ( has_post_thumbnail( $post_id ) ) {
		echo get_the_post_thumbnail( $post_id, $size, array( 'loading' => 'lazy' ) );
		return;
	}
	$term = function_exists( 'bm_primary_term' ) ? bm_primary_term( 'industry', $post_id ) : null;
	$slug = $term ? $term->slug : 'business';
	$hue  = dh_hue( $slug );
	printf(
		'<div class="listing-placeholder" style="--h:%1$d" role="img" aria-label="%2$s">%3$s<span>%4$s</span></div>',
		(int) $hue,
		esc_attr( $term ? $term->name : __( 'Business', 'dealharbor' ) ),
		dh_industry_icon( $slug, 44 ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG.
		esc_html( $term ? $term->name : '' )
	);
}

/**
 * Industry terms with listing counts.
 *
 * @param array $args Extra get_terms args.
 * @return WP_Term[]
 */
function dh_terms( $taxonomy, $args = array() ) {
	if ( ! taxonomy_exists( $taxonomy ) ) {
		return array();
	}
	$terms = get_terms(
		wp_parse_args(
			$args,
			array(
				'taxonomy'   => $taxonomy,
				'hide_empty' => false,
			)
		)
	);
	return is_wp_error( $terms ) ? array() : $terms;
}

/**
 * Marketplace stats for the homepage hero (cached for an hour).
 *
 * @return array{count:int,value:float,industries:int}
 */
function dh_market_stats() {
	$stats = get_transient( 'dh_market_stats' );
	if ( is_array( $stats ) ) {
		return $stats;
	}
	$stats = array(
		'count'      => 0,
		'value'      => 0,
		'industries' => 0,
	);
	if ( dh_has_market() ) {
		$ids = get_posts(
			array(
				'post_type'      => 'business_listing',
				'post_status'    => 'publish',
				'fields'         => 'ids',
				'posts_per_page' => -1,
				'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery
					array(
						'key'     => '_bm_listing_status',
						'value'   => array( 'active', 'under_offer' ),
						'compare' => 'IN',
					),
				),
			)
		);
		$stats['count'] = count( $ids );
		foreach ( $ids as $id ) {
			$stats['value'] += (float) get_post_meta( $id, '_bm_asking_price', true );
		}
		$stats['industries'] = count( dh_terms( 'industry', array( 'hide_empty' => true ) ) );
	}
	set_transient( 'dh_market_stats', $stats, HOUR_IN_SECONDS );
	return $stats;
}

add_action( 'save_post_business_listing', 'dh_flush_stats' );
add_action( 'deleted_post', 'dh_flush_stats' );
add_action( 'updated_post_meta', 'dh_flush_stats_on_meta', 10, 3 );
add_action( 'added_post_meta', 'dh_flush_stats_on_meta', 10, 3 );

/**
 * Clear cached stats when listings change.
 */
function dh_flush_stats() {
	delete_transient( 'dh_market_stats' );
}

/**
 * Clear cached stats when a listing price or status changes.
 *
 * @param int    $meta_id   Meta ID.
 * @param int    $object_id Post ID.
 * @param string $meta_key  Meta key.
 */
function dh_flush_stats_on_meta( $meta_id, $object_id, $meta_key ) {
	if ( in_array( $meta_key, array( '_bm_asking_price', '_bm_listing_status' ), true ) ) {
		dh_flush_stats();
	}
}

/**
 * Fallback primary menu when none is assigned.
 */
function dh_fallback_menu() {
	$items = array();
	if ( dh_has_market() ) {
		$items[] = array( bm_archive_url(), __( 'Buy a Business', 'dealharbor' ) );
		$items[] = array( bm_page_url( 'submit' ), __( 'Sell a Business', 'dealharbor' ) );
		$items[] = array( get_post_type_archive_link( 'buyer_request' ), __( 'Buyers & Investors', 'dealharbor' ) );
	}
	$items[] = array( home_url( '/#valuation' ), __( 'Valuation', 'dealharbor' ) );
	if ( dh_has_market() ) {
		$items[] = array( bm_page_url( 'advisor' ), __( 'Advisory', 'dealharbor' ) );
	}

	echo '<ul class="nav-menu">';
	foreach ( $items as $item ) {
		printf( '<li><a href="%1$s">%2$s</a></li>', esc_url( $item[0] ), esc_html( $item[1] ) );
	}
	echo '</ul>';
}

add_filter( 'body_class', 'dh_body_class' );

/**
 * Extra body classes.
 *
 * @param array $classes Classes.
 * @return array
 */
function dh_body_class( $classes ) {
	if ( is_front_page() ) {
		$classes[] = 'is-home';
	}
	return $classes;
}

add_filter( 'excerpt_length', static function () {
	return 26;
} );
add_filter( 'excerpt_more', static function () {
	return '…';
} );

/**
 * Get the current filter values, safe when the plugin is missing.
 *
 * @return array
 */
function dh_filters() {
	return function_exists( 'bm_current_filters' ) ? bm_current_filters() : array(
		'keyword'      => '',
		'industry'     => '',
		'location'     => '',
		'min_price'    => 0,
		'max_price'    => 0,
		'min_cashflow' => 0,
		'status'       => 'available',
		'financing'    => 0,
		'sort'         => 'newest',
	);
}

/**
 * Deal structure label for a listing, e.g. "Majority stake · 51%".
 *
 * @param int $post_id Listing ID.
 * @return string
 */
function dh_deal_label( $post_id ) {
	if ( ! function_exists( 'bm_deal_types' ) ) {
		return '';
	}
	$types = bm_deal_types();
	$deal  = bm_get( 'deal_type', $post_id );
	if ( ! isset( $types[ $deal ] ) ) {
		return '';
	}
	$stake = (int) bm_get( 'stake_percent', $post_id );
	if ( $stake && $stake < 100 && in_array( $deal, array( 'majority', 'minority' ), true ) ) {
		return $types[ $deal ] . ' · ' . $stake . '%';
	}
	return $types[ $deal ];
}

/**
 * Small check-mark icon for "Verified" badges.
 *
 * @return string SVG markup.
 */
function dh_check_icon() {
	return '<svg viewBox="0 0 24 24" width="13" height="13" fill="none" stroke="currentColor" stroke-width="3" aria-hidden="true"><path d="M5 12.5l4.2 4.2L19 7"/></svg>';
}

/**
 * Budget range label for a buyer request.
 *
 * @param int $post_id Request ID.
 * @return string
 */
function dh_budget_label( $post_id ) {
	$min = (float) bm_get( 'budget_min', $post_id );
	$max = (float) bm_get( 'budget_max', $post_id );
	if ( $min > 0 && $max > 0 ) {
		return bm_money( $min, true ) . ' – ' . bm_money( $max, true );
	}
	if ( $max > 0 ) {
		/* translators: %s: amount */
		return sprintf( __( 'Up to %s', 'dealharbor' ), bm_money( $max, true ) );
	}
	return __( 'Not disclosed', 'dealharbor' );
}

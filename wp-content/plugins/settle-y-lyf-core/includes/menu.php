<?php
/**
 * Header menu: gives visitors a way in (List your business, Log in, Sign up) and members a way back
 * (My dashboard, Log out). The menu is a normal WordPress menu, so it can be edited under
 * Appearance → Menus and used in Elementor's Nav Menu widget.
 *
 * @package SettleYLyf
 */

defined( 'ABSPATH' ) || exit;

define( 'SYL_LOGOUT_ITEM', '#syl-logout' );

/**
 * Menu items, in order. "account" items are the ones a menu needs for sign-up and listing to work.
 *
 * @return array key => [ label, account item, CSS class ]
 */
function syl_menu_definitions() {
	return array(
		'listings'  => array( __( 'Buy a business', 'settle-y-lyf' ), false, '' ),
		'valuation' => array( __( 'Valuation', 'settle-y-lyf' ), false, '' ),
		'contact'   => array( __( 'Contact', 'settle-y-lyf' ), false, '' ),
		'login'     => array( __( 'Log in', 'settle-y-lyf' ), true, '' ),
		'register'  => array( __( 'Sign up', 'settle-y-lyf' ), true, '' ),
		'dashboard' => array( __( 'My dashboard', 'settle-y-lyf' ), true, '' ),
		'logout'    => array( __( 'Log out', 'settle-y-lyf' ), true, '' ),
		'sell'      => array( __( 'List your business', 'settle-y-lyf' ), true, 'syl-menu-cta' ),
	);
}

/**
 * The theme's header menu location, if it has one.
 *
 * @return string Location slug or ''.
 */
function syl_header_location() {
	$found = '';
	foreach ( get_registered_nav_menus() as $slug => $label ) {
		$text = $slug . ' ' . $label;
		if ( preg_match( '/footer|social|mobile|handheld/i', $text ) ) {
			continue;
		}
		if ( preg_match( '/primary|main|header|top/i', $text ) ) {
			$found = $slug;
			break;
		}
	}
	return (string) apply_filters( 'syl_header_menu_location', $found );
}

/**
 * The menu currently shown in the theme's header.
 *
 * @return WP_Term|null
 */
function syl_header_menu() {
	$location  = syl_header_location();
	$locations = get_nav_menu_locations();
	$menu      = $location && ! empty( $locations[ $location ] ) ? wp_get_nav_menu_object( $locations[ $location ] ) : null;
	return $menu ? $menu : null;
}

/**
 * Item keys a menu does not have yet.
 *
 * @param int  $menu_id      Menu ID.
 * @param bool $account_only Only the items needed for sign-up and listing.
 * @return string[]
 */
function syl_menu_missing( $menu_id, $account_only = true ) {
	$pages = (array) get_option( 'syl_pages', array() );
	$have  = array();
	foreach ( (array) wp_get_nav_menu_items( $menu_id ) as $item ) {
		$have[] = 'post_type' === $item->type ? (int) $item->object_id : (string) $item->url;
	}
	$missing = array();
	foreach ( syl_menu_definitions() as $key => $def ) {
		if ( $account_only && ! $def[1] ) {
			continue;
		}
		if ( 'logout' === $key ) {
			$there = in_array( SYL_LOGOUT_ITEM, $have, true );
		} elseif ( empty( $pages[ $key ] ) || 'publish' !== get_post_status( $pages[ $key ] ) ) {
			continue;
		} else {
			$there = in_array( (int) $pages[ $key ], $have, true ) || in_array( get_permalink( $pages[ $key ] ), $have, true );
		}
		if ( ! $there ) {
			$missing[] = $key;
		}
	}
	return $missing;
}

/**
 * Add items to the end of a menu.
 *
 * @param int      $menu_id Menu ID.
 * @param string[] $keys    Item keys.
 */
function syl_menu_add( $menu_id, $keys ) {
	$pages = (array) get_option( 'syl_pages', array() );
	$defs  = syl_menu_definitions();
	foreach ( $keys as $key ) {
		$item = array(
			'menu-item-title'   => $defs[ $key ][0],
			'menu-item-classes' => $defs[ $key ][2],
			'menu-item-status'  => 'publish',
		);
		if ( 'logout' === $key ) {
			$item += array(
				'menu-item-type' => 'custom',
				'menu-item-url'  => SYL_LOGOUT_ITEM,
			);
		} else {
			$item += array(
				'menu-item-type'      => 'post_type',
				'menu-item-object'    => 'page',
				'menu-item-object-id' => (int) $pages[ $key ],
			);
		}
		wp_update_nav_menu_item( $menu_id, 0, $item );
	}
}

/**
 * Create the plugin's menu if needed and show it in the header when the header has no menu.
 * A menu the site owner already chose for the header is never replaced.
 *
 * @return int Menu ID, 0 if it could not be created.
 */
function syl_install_menu() {
	$menu = wp_get_nav_menu_object( (int) get_option( 'syl_menu_id' ) );
	$name = __( 'Business Deal Karo menu', 'settle-y-lyf' );
	$menu = $menu ? $menu : wp_get_nav_menu_object( $name );
	if ( $menu ) {
		$menu_id = (int) $menu->term_id;
	} else {
		$menu_id = wp_create_nav_menu( $name );
		if ( is_wp_error( $menu_id ) ) {
			return 0;
		}
		syl_menu_add( $menu_id, syl_menu_missing( $menu_id, false ) );
	}
	update_option( 'syl_menu_id', $menu_id );
	syl_assign_menu();
	return $menu_id;
}

/**
 * Show the plugin's menu in the theme's header if that place is empty.
 */
function syl_assign_menu() {
	$menu     = wp_get_nav_menu_object( (int) get_option( 'syl_menu_id' ) );
	$location = syl_header_location();
	if ( ! $menu || ! $location || syl_header_menu() ) {
		return;
	}
	$locations              = (array) get_theme_mod( 'nav_menu_locations', array() );
	$locations[ $location ] = (int) $menu->term_id;
	set_theme_mod( 'nav_menu_locations', $locations );
}

/**
 * The theme may be installed or changed after the plugin. WordPress handles a theme switch on the next
 * visit, and two visits at that moment can overwrite each other's theme settings, so look again a
 * few seconds later.
 */
function syl_menu_after_switch() {
	syl_assign_menu();
	update_option( 'syl_menu_check', time() );
}
add_action( 'after_switch_theme', 'syl_menu_after_switch', 20 );

/**
 * The second look after a theme switch.
 */
function syl_menu_recheck() {
	$since = (int) get_option( 'syl_menu_check' );
	if ( $since && time() - $since >= 5 && ! wp_installing() ) {
		delete_option( 'syl_menu_check' );
		syl_assign_menu();
	}
}
add_action( 'init', 'syl_menu_recheck', 100 );

/**
 * Sites updated from a version without the menu get it once. add_option() is the lock, so two
 * visits at the same moment cannot create it twice. If the owner deletes the menu, it stays deleted.
 */
function syl_menu_first_run() {
	if ( false !== get_option( 'syl_menu_id' ) || wp_doing_ajax() || wp_installing() || ! get_option( 'syl_pages' ) ) {
		return;
	}
	if ( add_option( 'syl_menu_id', 0 ) ) {
		syl_install_menu();
	}
}
add_action( 'init', 'syl_menu_first_run', 20 );

/**
 * Show the right items: guests see Log in and Sign up, members see My dashboard and Log out.
 * Works for any menu that contains these pages.
 *
 * @param WP_Post[] $items Menu items.
 * @return WP_Post[]
 */
function syl_menu_items( $items ) {
	$pages  = (array) get_option( 'syl_pages', array() );
	$id     = static function ( $key ) use ( $pages ) {
		return empty( $pages[ $key ] ) ? -1 : (int) $pages[ $key ];
	};
	$member = is_user_logged_in();
	$guest  = false;
	foreach ( $items as $item ) {
		if ( 'post_type' === $item->type && in_array( (int) $item->object_id, array( $id( 'login' ), $id( 'register' ) ), true ) ) {
			$guest = true; // The menu has its own way in, so "My dashboard" can wait until log-in.
		}
	}
	foreach ( $items as $key => $item ) {
		$page = 'post_type' === $item->type ? (int) $item->object_id : 0;
		if ( SYL_LOGOUT_ITEM === $item->url ) {
			if ( $member ) {
				$item->url = html_entity_decode( wp_logout_url( home_url( '/' ) ) );
			} else {
				unset( $items[ $key ] );
			}
		} elseif ( $member && $page && in_array( $page, array( $id( 'login' ), $id( 'register' ) ), true ) ) {
			unset( $items[ $key ] );
		} elseif ( ! $member && $guest && $page === $id( 'dashboard' ) ) {
			unset( $items[ $key ] );
		}
	}
	return $items;
}
add_filter( 'wp_nav_menu_objects', 'syl_menu_items', 5 );

/**
 * "List your business" stands out as a button in any theme's header.
 */
function syl_menu_css() {
	wp_register_style( 'syl-menu', false, array(), SYL_VERSION );
	wp_enqueue_style( 'syl-menu' );
	$accent = sanitize_hex_color( syl_setting( 'color_accent' ) );
	$accent = $accent ? $accent : '#f2a541';
	wp_add_inline_style( 'syl-menu', 'li.syl-menu-cta>a,li.syl-menu-cta>a:hover,li.syl-menu-cta>a:focus{background:' . $accent . '!important;color:' . syl_text_on( $accent ) . '!important;border-radius:6px;font-weight:600}li.syl-menu-cta>a:hover{filter:brightness(.95)}' );
}
add_action( 'wp_enqueue_scripts', 'syl_menu_css', 21 );

/**
 * Dark or light text, whichever reads better on a colour.
 *
 * @param string $hex Colour.
 * @return string
 */
function syl_text_on( $hex ) {
	$hex = ltrim( $hex, '#' );
	$hex = 3 === strlen( $hex ) ? $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2] : $hex;
	$lum = 0;
	foreach ( array( 0.2126, 0.7152, 0.0722 ) as $i => $weight ) {
		$c    = hexdec( substr( $hex, 2 * $i, 2 ) ) / 255;
		$lum += $weight * ( $c <= 0.03928 ? $c / 12.92 : pow( ( $c + 0.055 ) / 1.055, 2.4 ) );
	}
	return $lum > 0.179 ? '#111111' : '#ffffff';
}

/**
 * Settings → Pages: what the header shows now, and one button to fix it.
 */
function syl_render_menu_card() {
	$menu    = syl_header_menu();
	$missing = $menu ? syl_menu_missing( $menu->term_id ) : array();
	$ours    = wp_get_nav_menu_object( (int) get_option( 'syl_menu_id' ) );
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$done = ! empty( $_GET['syl_menu'] );
	?>
	<div class="syl-admin-card">
		<h2><?php esc_html_e( 'Sign-up links in your header', 'settle-y-lyf' ); ?></h2>
		<?php if ( $done && ( ! $menu || $missing ) && ! $ours ) : ?>
			<div class="notice notice-error inline"><p><?php esc_html_e( 'The menu could not be created. Please make one under Appearance → Menus.', 'settle-y-lyf' ); ?></p></div>
		<?php elseif ( $done ) : ?>
			<div class="notice notice-success inline"><p><?php esc_html_e( 'Done. Open your site in a private window to see what visitors see.', 'settle-y-lyf' ); ?></p></div>
		<?php endif; ?>
		<?php if ( $menu && ! $missing ) : ?>
			<p><?php echo esc_html( sprintf( /* translators: %s: menu name */ __( 'Your header shows the menu "%s". Visitors see List your business, Log in and Sign up. Members see My dashboard and Log out.', 'settle-y-lyf' ), $menu->name ) ); ?></p>
		<?php elseif ( $menu ) : ?>
			<?php $labels = wp_list_pluck( array_intersect_key( syl_menu_definitions(), array_flip( $missing ) ), 0 ); ?>
			<p><?php echo esc_html( sprintf( /* translators: 1: menu name, 2: list of links */ __( 'Your header shows the menu "%1$s", but it does not have: %2$s.', 'settle-y-lyf' ), $menu->name, implode( ', ', $labels ) ) ); ?></p>
		<?php elseif ( syl_header_location() ) : ?>
			<p><?php esc_html_e( 'Your header has no menu, so visitors cannot find the sign-up or listing pages.', 'settle-y-lyf' ); ?></p>
		<?php else : ?>
			<p><?php esc_html_e( 'Your theme has no menu place in its header. Use the menu "Business Deal Karo menu" in your header builder.', 'settle-y-lyf' ); ?></p>
		<?php endif; ?>
		<?php if ( ( $menu && $missing ) || ( ! $menu && ( syl_header_location() || ! $ours ) ) ) : ?>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="syl_menu">
				<?php wp_nonce_field( 'syl_menu' ); ?>
				<?php submit_button( $menu ? __( 'Add these links to my menu', 'settle-y-lyf' ) : __( 'Add the menu', 'settle-y-lyf' ), 'primary', 'submit', false ); ?>
			</form>
		<?php endif; ?>
		<p class="description"><?php esc_html_e( 'If you built your header in Elementor, add the Nav Menu widget to it and choose "Business Deal Karo menu". You can edit the menu under Appearance → Menus.', 'settle-y-lyf' ); ?></p>
	</div>
	<?php
}

/**
 * The button on Settings → Pages.
 */
function syl_handle_menu() {
	if ( ! current_user_can( 'syl_manage_settings' ) || ! current_user_can( 'edit_theme_options' ) ) {
		wp_die( esc_html__( 'You do not have access to that.', 'settle-y-lyf' ), 403 );
	}
	check_admin_referer( 'syl_menu' );
	$menu = syl_header_menu();
	if ( $menu ) {
		syl_menu_add( $menu->term_id, syl_menu_missing( $menu->term_id ) );
	} else {
		syl_install_menu();
	}
	wp_safe_redirect( admin_url( 'admin.php?page=syl-settings&tab=pages&syl_menu=1' ) );
	exit;
}
add_action( 'admin_post_syl_menu', 'syl_handle_menu' );

/**
 * Once, after the change of business name: rename the plugin's menu and the staff role.
 */
function syl_rename_brand() {
	if ( 'Business Deal Karo' === get_option( 'syl_brand_applied' ) ) {
		return;
	}
	$menu = wp_get_nav_menu_object( (int) get_option( 'syl_menu_id' ) );
	if ( $menu && 'Settle Y Lyf menu' === $menu->name ) {
		wp_update_term( $menu->term_id, 'nav_menu', array( 'name' => __( 'Business Deal Karo menu', 'settle-y-lyf' ) ) );
	}
	syl_install_roles();
	update_option( 'syl_brand_applied', 'Business Deal Karo' );
}
add_action( 'admin_init', 'syl_rename_brand' );

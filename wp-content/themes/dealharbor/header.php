<?php
/**
 * Site header.
 *
 * @package DealHarbor
 */

?><!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="skip-link screen-reader-text" href="#main"><?php esc_html_e( 'Skip to content', 'dealharbor' ); ?></a>

<header class="site-header">
	<div class="container site-header__inner">
		<div class="site-brand">
			<?php if ( has_custom_logo() ) : ?>
				<?php the_custom_logo(); ?>
			<?php else : ?>
				<a class="brand-link" href="<?php echo esc_url( home_url( '/' ) ); ?>" rel="home">
					<span class="brand-mark" aria-hidden="true">
						<svg viewBox="0 0 32 32" width="32" height="32"><rect width="32" height="32" rx="9" fill="currentColor"/><path d="M8 20.5c2.6 2.2 5.2 3.2 8 3.2s5.4-1 8-3.2M16 7v14M11.5 11.5h9" stroke="#fff" stroke-width="2.4" stroke-linecap="round" fill="none"/><circle cx="16" cy="7.5" r="2" fill="#fff"/></svg>
					</span>
					<span class="brand-name"><?php bloginfo( 'name' ); ?></span>
				</a>
			<?php endif; ?>
		</div>

		<button class="nav-toggle" aria-controls="site-nav" aria-expanded="false">
			<span class="screen-reader-text"><?php esc_html_e( 'Menu', 'dealharbor' ); ?></span>
			<span class="nav-toggle__bar"></span>
		</button>

		<nav id="site-nav" class="site-nav" aria-label="<?php esc_attr_e( 'Primary', 'dealharbor' ); ?>">
			<?php
			wp_nav_menu(
				array(
					'theme_location' => 'primary',
					'container'      => false,
					'menu_class'     => 'nav-menu',
					'fallback_cb'    => 'dh_fallback_menu',
					'depth'          => 2,
				)
			);
			?>
			<div class="site-nav__actions">
				<?php if ( is_user_logged_in() ) : ?>
					<?php if ( dh_has_market() ) : ?>
						<a class="nav-link" href="<?php echo esc_url( bm_page_url( 'dashboard' ) ); ?>"><?php esc_html_e( 'Dashboard', 'dealharbor' ); ?></a>
					<?php endif; ?>
					<a class="nav-link" href="<?php echo esc_url( wp_logout_url( home_url( '/' ) ) ); ?>"><?php esc_html_e( 'Log out', 'dealharbor' ); ?></a>
				<?php else : ?>
					<a class="nav-link" href="<?php echo esc_url( wp_login_url( dh_has_market() ? bm_page_url( 'dashboard' ) : home_url( '/' ) ) ); ?>"><?php esc_html_e( 'Log in', 'dealharbor' ); ?></a>
				<?php endif; ?>
				<?php if ( dh_has_market() ) : ?>
					<a class="btn btn--primary btn--sm" href="<?php echo esc_url( bm_page_url( 'submit' ) ); ?>"><?php esc_html_e( 'List your business', 'dealharbor' ); ?></a>
				<?php endif; ?>
			</div>
		</nav>
	</div>
</header>

<main id="main" class="site-main">

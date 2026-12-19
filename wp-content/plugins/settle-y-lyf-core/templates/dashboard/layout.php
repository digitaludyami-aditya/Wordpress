<?php
/**
 * Dashboard layout.
 *
 * @package SettleYLyf
 * @var int    $user_id
 * @var array  $views
 * @var string $current
 * @var string $content
 */

defined( 'ABSPATH' ) || exit;
?>
<div class="syl syl-dashboard">
	<nav class="syl-dash-nav" aria-label="<?php esc_attr_e( 'Dashboard', 'settle-y-lyf' ); ?>">
		<p class="syl-dash-nav__user"><strong><?php echo esc_html( syl_user_name( $user_id ) ); ?></strong><br><small><?php echo esc_html( implode( ', ', array_intersect_key( syl_member_roles(), array_flip( syl_user_member_roles( $user_id ) ) ) ) ); ?></small></p>
		<ul>
			<?php foreach ( $views as $key => $view ) : ?>
				<?php if ( $view[1] ) : ?>
					<li><a href="<?php echo esc_url( syl_dashboard_url( 'overview' === $key ? '' : $key ) ); ?>"<?php echo $key === $current ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $view[0] ); ?></a></li>
				<?php endif; ?>
			<?php endforeach; ?>
			<?php if ( syl_orders_url() ) : ?>
				<li><a href="<?php echo esc_url( syl_orders_url() ); ?>"><?php esc_html_e( 'Payments and invoices', 'settle-y-lyf' ); ?></a></li>
			<?php endif; ?>
			<?php if ( syl_is_staff( $user_id ) ) : ?>
				<li><a href="<?php echo esc_url( admin_url( 'admin.php?page=syl' ) ); ?>"><?php esc_html_e( 'Staff admin', 'settle-y-lyf' ); ?></a></li>
			<?php endif; ?>
			<li><a href="<?php echo esc_url( wp_logout_url( home_url( '/' ) ) ); ?>"><?php esc_html_e( 'Log out', 'settle-y-lyf' ); ?></a></li>
		</ul>
	</nav>
	<div class="syl-dash-main">
		<?php echo syl_notice_html(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
		<?php echo syl_form_error_html(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
		<?php echo $content; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- rendered templates. ?>
	</div>
</div>

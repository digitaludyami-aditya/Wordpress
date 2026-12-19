<?php
/**
 * Hero search bar.
 *
 * @package SettleYLyf
 */

defined( 'ABSPATH' ) || exit;
?>
<form class="syl syl-search-bar" method="get" action="<?php echo esc_url( syl_page_url( 'listings' ) ); ?>" role="search">
	<label class="screen-reader-text" for="syl-sb-q"><?php esc_html_e( 'Keyword', 'settle-y-lyf' ); ?></label>
	<input id="syl-sb-q" type="search" name="q" placeholder="<?php esc_attr_e( 'Business type or keyword', 'settle-y-lyf' ); ?>">
	<label class="screen-reader-text" for="syl-sb-industry"><?php esc_html_e( 'Industry', 'settle-y-lyf' ); ?></label>
	<select id="syl-sb-industry" name="industry"><?php echo syl_options( syl_industry_options(), '', __( 'Any industry', 'settle-y-lyf' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></select>
	<label class="screen-reader-text" for="syl-sb-city"><?php esc_html_e( 'City', 'settle-y-lyf' ); ?></label>
	<select id="syl-sb-city" name="city"><?php echo syl_options( syl_location_options(), '', __( 'Any city', 'settle-y-lyf' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></select>
	<label class="screen-reader-text" for="syl-sb-price"><?php esc_html_e( 'Budget', 'settle-y-lyf' ); ?></label>
	<select id="syl-sb-price" name="price_max"><?php echo syl_options( syl_price_steps(), '', __( 'Any budget', 'settle-y-lyf' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></select>
	<button type="submit" class="syl-btn syl-btn--accent"><?php esc_html_e( 'Find businesses', 'settle-y-lyf' ); ?></button>
</form>

<?php
/**
 * Plugin Name:       Settle Y Lyf Core
 * Description:       Business-for-sale marketplace for Settle Y Lyf: anonymised listings, NDA-gated details, deal rooms with documents, messages and offers, buyer alerts, role-based sign-up and dashboards, valuation estimator and a leads CRM. Payments run through WooCommerce; SMS, OTP and WhatsApp through the plugins you choose.
 * Version:           2.0.2
 * Requires at least: 6.2
 * Requires PHP:      7.4
 * Author:            Settle Y Lyf Financial Services Pvt Ltd
 * License:           GPL-2.0-or-later
 * Text Domain:       settle-y-lyf
 *
 * @package SettleYLyf
 */

defined( 'ABSPATH' ) || exit;

define( 'SYL_VERSION', '2.0.2' );
define( 'SYL_DB_VERSION', '2' );
define( 'SYL_FILE', __FILE__ );
define( 'SYL_PATH', plugin_dir_path( __FILE__ ) );
define( 'SYL_URL', plugin_dir_url( __FILE__ ) );

$syl_includes = array(
	'helpers',
	'install',
	'menu',
	'post-types',
	'listing-fields',
	'notify',
	'leads',
	'accounts',
	'listings',
	'search',
	'nda',
	'dealroom',
	'dashboard',
	'valuation',
	'woocommerce',
	'privacy',
	'templates',
	'shortcodes',
	'settings',
);
foreach ( $syl_includes as $syl_file ) {
	require_once SYL_PATH . 'includes/' . $syl_file . '.php';
}
unset( $syl_includes, $syl_file );

if ( is_admin() ) {
	require_once SYL_PATH . 'includes/admin/admin.php';
	require_once SYL_PATH . 'includes/admin/leads-admin.php';
	require_once SYL_PATH . 'includes/admin/nda-admin.php';
}

if ( defined( 'WP_CLI' ) && WP_CLI ) {
	require_once SYL_PATH . 'includes/cli.php';
}

register_activation_hook( __FILE__, 'syl_activate' );
register_deactivation_hook( __FILE__, 'syl_deactivate' );

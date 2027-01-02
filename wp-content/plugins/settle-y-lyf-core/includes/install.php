<?php
/**
 * Activation: tables, roles, pages, terms, private folder, cron.
 *
 * @package SettleYLyf
 */

defined( 'ABSPATH' ) || exit;

/**
 * Table name helper.
 *
 * @param string $name Short name (leads, notes, ndas, docs, activity, messages, offers, searches).
 * @return string
 */
function syl_table( $name ) {
	global $wpdb;
	return $wpdb->prefix . 'syl_' . $name;
}

/**
 * Plugin activation.
 */
function syl_activate() {
	syl_install_tables();
	syl_install_roles();
	syl_register_post_types();
	syl_install_terms();
	syl_install_pages();
	if ( add_option( 'syl_menu_id', 0 ) ) {
		syl_install_menu();
	}
	syl_private_dir();
	syl_secret_key();
	if ( ! wp_next_scheduled( 'syl_daily' ) ) {
		wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', 'syl_daily' );
	}
	if ( false === get_option( 'syl_settings', false ) ) {
		$defaults            = syl_default_settings();
		$defaults['api_key'] = wp_generate_password( 32, false );
		add_option( 'syl_settings', $defaults );
		syl_settings( true );
	}
	flush_rewrite_rules();
}

/**
 * Plugin deactivation. Data stays; only scheduled jobs and rewrite rules are cleared.
 */
function syl_deactivate() {
	wp_clear_scheduled_hook( 'syl_daily' );
	wp_clear_scheduled_hook( 'syl_search_alerts' );
	flush_rewrite_rules();
}

/**
 * Upgrade tables and roles when the plugin is updated without re-activation.
 */
function syl_maybe_upgrade() {
	if ( get_option( 'syl_db_version' ) !== SYL_DB_VERSION ) {
		syl_install_tables();
		syl_install_roles();
	}
}
add_action( 'plugins_loaded', 'syl_maybe_upgrade', 5 );

/**
 * Create or update the custom tables.
 */
function syl_install_tables() {
	global $wpdb;
	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	$charset = $wpdb->get_charset_collate();

	$sql = array();

	$sql[] = 'CREATE TABLE ' . syl_table( 'leads' ) . " (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		created_at datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
		updated_at datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
		type varchar(30) NOT NULL DEFAULT 'enquiry',
		status varchar(20) NOT NULL DEFAULT 'new',
		name varchar(190) NOT NULL DEFAULT '',
		email varchar(190) NOT NULL DEFAULT '',
		phone varchar(40) NOT NULL DEFAULT '',
		city varchar(120) NOT NULL DEFAULT '',
		user_id bigint(20) unsigned NOT NULL DEFAULT 0,
		listing_id bigint(20) unsigned NOT NULL DEFAULT 0,
		assigned_to bigint(20) unsigned NOT NULL DEFAULT 0,
		follow_up datetime DEFAULT NULL,
		source varchar(60) NOT NULL DEFAULT '',
		page_url varchar(500) NOT NULL DEFAULT '',
		utm_source varchar(190) NOT NULL DEFAULT '',
		utm_medium varchar(190) NOT NULL DEFAULT '',
		utm_campaign varchar(190) NOT NULL DEFAULT '',
		utm_term varchar(190) NOT NULL DEFAULT '',
		utm_content varchar(190) NOT NULL DEFAULT '',
		referrer varchar(500) NOT NULL DEFAULT '',
		message text,
		data longtext,
		consent text,
		PRIMARY KEY  (id),
		KEY status (status),
		KEY assigned_to (assigned_to),
		KEY user_id (user_id),
		KEY email (email),
		KEY follow_up (follow_up)
	) $charset;";

	$sql[] = 'CREATE TABLE ' . syl_table( 'notes' ) . " (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		lead_id bigint(20) unsigned NOT NULL DEFAULT 0,
		user_id bigint(20) unsigned NOT NULL DEFAULT 0,
		note text,
		created_at datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
		PRIMARY KEY  (id),
		KEY lead_id (lead_id)
	) $charset;";

	$sql[] = 'CREATE TABLE ' . syl_table( 'ndas' ) . " (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		listing_id bigint(20) unsigned NOT NULL DEFAULT 0,
		buyer_id bigint(20) unsigned NOT NULL DEFAULT 0,
		seller_id bigint(20) unsigned NOT NULL DEFAULT 0,
		status varchar(20) NOT NULL DEFAULT 'requested',
		message text,
		requested_at datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
		decided_at datetime DEFAULT NULL,
		decided_by bigint(20) unsigned NOT NULL DEFAULT 0,
		signed_at datetime DEFAULT NULL,
		signed_name varchar(190) NOT NULL DEFAULT '',
		signed_ip varchar(64) NOT NULL DEFAULT '',
		signed_ua varchar(255) NOT NULL DEFAULT '',
		nda_hash char(64) NOT NULL DEFAULT '',
		nda_text longtext,
		external_ref varchar(190) NOT NULL DEFAULT '',
		PRIMARY KEY  (id),
		UNIQUE KEY listing_buyer (listing_id,buyer_id),
		KEY buyer_id (buyer_id),
		KEY seller_id (seller_id),
		KEY status (status)
	) $charset;";

	$sql[] = 'CREATE TABLE ' . syl_table( 'docs' ) . " (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		listing_id bigint(20) unsigned NOT NULL DEFAULT 0,
		nda_id bigint(20) unsigned NOT NULL DEFAULT 0,
		user_id bigint(20) unsigned NOT NULL DEFAULT 0,
		uploaded_by bigint(20) unsigned NOT NULL DEFAULT 0,
		kind varchar(30) NOT NULL DEFAULT 'dealroom',
		title varchar(190) NOT NULL DEFAULT '',
		filename varchar(190) NOT NULL DEFAULT '',
		mime varchar(100) NOT NULL DEFAULT '',
		size bigint(20) unsigned NOT NULL DEFAULT 0,
		stored_name varchar(100) NOT NULL DEFAULT '',
		created_at datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
		PRIMARY KEY  (id),
		KEY listing_id (listing_id),
		KEY user_id (user_id),
		KEY kind (kind)
	) $charset;";

	$sql[] = 'CREATE TABLE ' . syl_table( 'activity' ) . " (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		listing_id bigint(20) unsigned NOT NULL DEFAULT 0,
		nda_id bigint(20) unsigned NOT NULL DEFAULT 0,
		user_id bigint(20) unsigned NOT NULL DEFAULT 0,
		action varchar(40) NOT NULL DEFAULT '',
		object_id bigint(20) unsigned NOT NULL DEFAULT 0,
		detail varchar(255) NOT NULL DEFAULT '',
		ip varchar(64) NOT NULL DEFAULT '',
		created_at datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
		PRIMARY KEY  (id),
		KEY listing_id (listing_id),
		KEY user_id (user_id)
	) $charset;";

	$sql[] = 'CREATE TABLE ' . syl_table( 'messages' ) . " (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		nda_id bigint(20) unsigned NOT NULL DEFAULT 0,
		listing_id bigint(20) unsigned NOT NULL DEFAULT 0,
		sender_id bigint(20) unsigned NOT NULL DEFAULT 0,
		body text,
		created_at datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
		PRIMARY KEY  (id),
		KEY nda_id (nda_id)
	) $charset;";

	$sql[] = 'CREATE TABLE ' . syl_table( 'offers' ) . " (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		nda_id bigint(20) unsigned NOT NULL DEFAULT 0,
		listing_id bigint(20) unsigned NOT NULL DEFAULT 0,
		buyer_id bigint(20) unsigned NOT NULL DEFAULT 0,
		created_by bigint(20) unsigned NOT NULL DEFAULT 0,
		amount bigint(20) unsigned NOT NULL DEFAULT 0,
		terms text,
		status varchar(20) NOT NULL DEFAULT 'open',
		parent_id bigint(20) unsigned NOT NULL DEFAULT 0,
		created_at datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
		responded_at datetime DEFAULT NULL,
		PRIMARY KEY  (id),
		KEY nda_id (nda_id),
		KEY listing_id (listing_id)
	) $charset;";

	$sql[] = 'CREATE TABLE ' . syl_table( 'searches' ) . " (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		user_id bigint(20) unsigned NOT NULL DEFAULT 0,
		name varchar(190) NOT NULL DEFAULT '',
		query text,
		created_at datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
		last_sent datetime DEFAULT NULL,
		PRIMARY KEY  (id),
		KEY user_id (user_id)
	) $charset;";

	foreach ( $sql as $statement ) {
		dbDelta( $statement );
	}
	update_option( 'syl_db_version', SYL_DB_VERSION );
}

/**
 * Listing capabilities (capability_type business_listing).
 *
 * @return string[]
 */
function syl_listing_caps() {
	return array(
		'edit_business_listings',
		'edit_others_business_listings',
		'edit_private_business_listings',
		'edit_published_business_listings',
		'publish_business_listings',
		'read_private_business_listings',
		'delete_business_listings',
		'delete_others_business_listings',
		'delete_private_business_listings',
		'delete_published_business_listings',
	);
}

/**
 * Create roles and give staff and administrators their capabilities.
 */
function syl_install_roles() {
	$member = array( 'read' => true );
	foreach ( syl_member_roles() as $role => $label ) {
		remove_role( $role );
		add_role( $role, $label, $member );
	}

	$staff = array(
		'read'             => true,
		'upload_files'     => true,
		'syl_manage_leads' => true,
		'list_users'       => true,
	);
	foreach ( syl_listing_caps() as $cap ) {
		$staff[ $cap ] = true;
	}
	remove_role( 'syl_staff' );
	add_role( 'syl_staff', __( 'Business Deal Karo staff', 'settle-y-lyf' ), $staff );

	$admin = get_role( 'administrator' );
	if ( $admin ) {
		foreach ( array_merge( syl_listing_caps(), array( 'syl_manage_leads', 'syl_manage_settings' ) ) as $cap ) {
			$admin->add_cap( $cap );
		}
	}
}

/**
 * Default industries (with indicative profit multiples) and cities.
 */
function syl_install_terms() {
	$industries = array(
		// name => [ profit multiple low, high, revenue multiple ].
		'Manufacturing'              => array( 3, 5, 0.6 ),
		'Retail'                     => array( 2, 3.5, 0.3 ),
		'Food and restaurants'       => array( 1.5, 3, 0.4 ),
		'IT and software'            => array( 4, 8, 1.5 ),
		'Healthcare and pharma'      => array( 4, 7, 1 ),
		'Education and training'     => array( 3, 5, 0.8 ),
		'Logistics and transport'    => array( 2.5, 4, 0.4 ),
		'Hospitality and travel'     => array( 2.5, 4.5, 0.7 ),
		'Professional services'      => array( 2, 4, 0.6 ),
		'E-commerce and D2C'         => array( 2.5, 5, 0.8 ),
		'Construction and real estate' => array( 2, 4, 0.5 ),
		'Agriculture and food processing' => array( 2.5, 4, 0.5 ),
		'Financial services'         => array( 3, 6, 1.2 ),
		'Media and marketing'        => array( 2, 4, 0.6 ),
		'Other'                      => array( 2, 4, 0.5 ),
	);
	foreach ( $industries as $name => $multiples ) {
		if ( term_exists( $name, 'industry' ) ) {
			continue;
		}
		$term = wp_insert_term( $name, 'industry' );
		if ( ! is_wp_error( $term ) ) {
			update_term_meta( $term['term_id'], 'syl_multiple_low', $multiples[0] );
			update_term_meta( $term['term_id'], 'syl_multiple_high', $multiples[1] );
			update_term_meta( $term['term_id'], 'syl_revenue_multiple', $multiples[2] );
		}
	}

	$cities = array( 'Mumbai', 'Delhi NCR', 'Bengaluru', 'Hyderabad', 'Chennai', 'Pune', 'Kolkata', 'Ahmedabad', 'Jaipur', 'Surat', 'Lucknow', 'Chandigarh', 'Kochi', 'Indore', 'Nagpur', 'Coimbatore' );
	foreach ( $cities as $city ) {
		if ( ! term_exists( $city, 'business_location' ) ) {
			wp_insert_term( $city, 'business_location' );
		}
	}
}

/**
 * The working pages the plugin needs.
 *
 * @return array key => [ title, content, slug ]
 */
function syl_page_definitions() {
	return array(
		'listings'  => array( __( 'Buy a business', 'settle-y-lyf' ), '[syl_listings]', 'buy-a-business' ),
		'sell'      => array( __( 'Sell your business', 'settle-y-lyf' ), '[syl_sell]', 'sell-your-business' ),
		'valuation' => array( __( 'Business valuation', 'settle-y-lyf' ), '[syl_valuation_estimator]', 'business-valuation' ),
		// "dashboard", not "my-account": WooCommerce uses /my-account/ for orders and invoices.
		'dashboard' => array( __( 'My dashboard', 'settle-y-lyf' ), '[syl_dashboard]', 'dashboard' ),
		'register'  => array( __( 'Sign up', 'settle-y-lyf' ), '[syl_register]', 'sign-up' ),
		'login'     => array( __( 'Log in', 'settle-y-lyf' ), '[syl_login]', 'log-in' ),
		'contact'   => array( __( 'Contact', 'settle-y-lyf' ), '[syl_lead_form type="enquiry" title="Talk to an advisor"]', 'contact' ),
	);
}

/**
 * Create the working pages once. Existing pages chosen in the settings are kept.
 */
function syl_install_pages() {
	$pages = (array) get_option( 'syl_pages', array() );
	foreach ( syl_page_definitions() as $key => $def ) {
		if ( 'valuation' === $key ) {
			continue; // Optional: make a page with the shortcode and choose it in Settings → Pages.
		}
		if ( ! empty( $pages[ $key ] ) && get_post( $pages[ $key ] ) && 'trash' !== get_post_status( $pages[ $key ] ) ) {
			continue;
		}
		$id = wp_insert_post(
			array(
				'post_type'    => 'page',
				'post_status'  => 'publish',
				'post_title'   => $def[0],
				'post_name'    => $def[2],
				'post_content' => $def[1],
			)
		);
		if ( $id && ! is_wp_error( $id ) ) {
			$pages[ $key ] = $id;
		}
	}
	update_option( 'syl_pages', $pages );
}

/**
 * Private folder for financial documents. Never web-readable.
 *
 * @return string Path with trailing slash.
 */
function syl_private_dir() {
	if ( defined( 'SYL_PRIVATE_DIR' ) ) {
		$dir = trailingslashit( SYL_PRIVATE_DIR );
	} else {
		$uploads = wp_upload_dir( null, false );
		$dir     = trailingslashit( $uploads['basedir'] ) . 'syl-private/';
	}
	if ( ! is_dir( $dir ) ) {
		wp_mkdir_p( $dir );
	}
	if ( ! file_exists( $dir . '.htaccess' ) ) {
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
		@file_put_contents( $dir . '.htaccess', "Require all denied\n<IfModule !mod_authz_core.c>\nOrder deny,allow\nDeny from all\n</IfModule>\n" );
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
		@file_put_contents( $dir . 'index.php', "<?php\n// Silence.\n" );
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
		@file_put_contents( $dir . 'web.config', '<?xml version="1.0"?><configuration><system.webServer><authorization><deny users="*" /></authorization></system.webServer></configuration>' );
	}
	return $dir;
}

/**
 * Encryption key for stored documents (32 bytes). Define SYL_ENCRYPTION_KEY
 * in wp-config.php (base64 of 32 random bytes) to keep it out of the database.
 *
 * @return string Raw key.
 */
function syl_secret_key() {
	if ( defined( 'SYL_ENCRYPTION_KEY' ) ) {
		$key = base64_decode( SYL_ENCRYPTION_KEY, true ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode
		if ( $key && 32 === strlen( $key ) ) {
			return $key;
		}
		return hash( 'sha256', SYL_ENCRYPTION_KEY, true );
	}
	$stored = get_option( 'syl_secret_key' );
	if ( ! $stored ) {
		$stored = base64_encode( random_bytes( 32 ) ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode
		add_option( 'syl_secret_key', $stored, '', 'no' );
	}
	return base64_decode( $stored ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode
}

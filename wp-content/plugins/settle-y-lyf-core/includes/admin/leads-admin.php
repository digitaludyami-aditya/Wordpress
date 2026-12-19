<?php
/**
 * Leads CRM: list with filters, lead screen with notes and follow-ups, manual entry,
 * bulk status/assignment, CSV export (opens in Excel) and CSV import.
 *
 * @package SettleYLyf
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'WP_List_Table' ) ) {
	require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';
}

/**
 * Current lead filters from the request.
 *
 * @return array
 */
function syl_lead_filters() {
	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- list filters.
	$f = array(
		'status'      => isset( $_REQUEST['status'] ) ? sanitize_key( wp_unslash( $_REQUEST['status'] ) ) : '',
		'type'        => isset( $_REQUEST['type'] ) ? sanitize_key( wp_unslash( $_REQUEST['type'] ) ) : '',
		'assigned_to' => isset( $_REQUEST['assigned_to'] ) ? absint( $_REQUEST['assigned_to'] ) : 0,
		'view'        => isset( $_REQUEST['view'] ) ? sanitize_key( wp_unslash( $_REQUEST['view'] ) ) : '',
		's'           => isset( $_REQUEST['s'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['s'] ) ) : '',
		'from'        => isset( $_REQUEST['from'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['from'] ) ) : '',
		'to'          => isset( $_REQUEST['to'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['to'] ) ) : '',
	);
	// phpcs:enable
	if ( ! array_key_exists( $f['status'], syl_lead_statuses() ) ) {
		$f['status'] = '';
	}
	if ( ! array_key_exists( $f['type'], syl_lead_types() ) ) {
		$f['type'] = '';
	}
	foreach ( array( 'from', 'to' ) as $key ) {
		if ( $f[ $key ] && ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $f[ $key ] ) ) {
			$f[ $key ] = '';
		}
	}
	return $f;
}

/**
 * WHERE clause and arguments for lead filters.
 *
 * @param array $f Filters.
 * @return array [ sql, args ]
 */
function syl_lead_where( $f ) {
	global $wpdb;
	$sql  = ' WHERE 1=1';
	$args = array();
	if ( $f['status'] ) {
		$sql   .= ' AND status = %s';
		$args[] = $f['status'];
	}
	if ( $f['type'] ) {
		$sql   .= ' AND type = %s';
		$args[] = $f['type'];
	}
	if ( $f['assigned_to'] ) {
		$sql   .= ' AND assigned_to = %d';
		$args[] = $f['assigned_to'];
	}
	if ( 'mine' === $f['view'] ) {
		$sql   .= ' AND assigned_to = %d';
		$args[] = get_current_user_id();
	}
	if ( 'due' === $f['view'] ) {
		$sql   .= " AND assigned_to = %d AND follow_up IS NOT NULL AND follow_up <= %s AND status NOT IN ('closed','not_qualified')";
		$args[] = get_current_user_id();
		$args[] = gmdate( 'Y-m-d 23:59:59' );
	}
	if ( $f['s'] ) {
		$like   = '%' . $wpdb->esc_like( $f['s'] ) . '%';
		$sql   .= ' AND (name LIKE %s OR email LIKE %s OR phone LIKE %s OR city LIKE %s OR utm_campaign LIKE %s OR source LIKE %s)';
		$args   = array_merge( $args, array( $like, $like, $like, $like, $like, $like ) );
	}
	if ( $f['from'] ) {
		$sql   .= ' AND created_at >= %s';
		$args[] = $f['from'] . ' 00:00:00';
	}
	if ( $f['to'] ) {
		$sql   .= ' AND created_at <= %s';
		$args[] = $f['to'] . ' 23:59:59';
	}
	return array( $sql, $args );
}

/**
 * Leads list table.
 */
class SYL_Leads_Table extends WP_List_Table {

	/**
	 * Staff names cache.
	 *
	 * @var array
	 */
	protected $names = array();

	/**
	 * Constructor.
	 */
	public function __construct() {
		parent::__construct(
			array(
				'singular' => 'lead',
				'plural'   => 'leads',
				'ajax'     => false,
			)
		);
	}

	/**
	 * Columns.
	 *
	 * @return array
	 */
	public function get_columns() {
		return array(
			'cb'          => '<input type="checkbox">',
			'name'        => __( 'Lead', 'settle-y-lyf' ),
			'type'        => __( 'Type', 'settle-y-lyf' ),
			'status'      => __( 'Status', 'settle-y-lyf' ),
			'assigned_to' => __( 'Advisor', 'settle-y-lyf' ),
			'source'      => __( 'Source', 'settle-y-lyf' ),
			'follow_up'   => __( 'Follow-up', 'settle-y-lyf' ),
			'created_at'  => __( 'Received', 'settle-y-lyf' ),
		);
	}

	/**
	 * Sortable columns.
	 *
	 * @return array
	 */
	protected function get_sortable_columns() {
		return array(
			'created_at' => array( 'created_at', true ),
			'follow_up'  => array( 'follow_up', false ),
			'status'     => array( 'status', false ),
			'name'       => array( 'name', false ),
		);
	}

	/**
	 * Bulk actions.
	 *
	 * @return array
	 */
	protected function get_bulk_actions() {
		$actions = array();
		foreach ( syl_lead_statuses() as $key => $label ) {
			/* translators: %s: status */
			$actions[ 'status_' . $key ] = sprintf( __( 'Mark: %s', 'settle-y-lyf' ), $label );
		}
		foreach ( syl_staff_users() as $user ) {
			/* translators: %s: staff name */
			$actions[ 'assign_' . $user->ID ] = sprintf( __( 'Assign to %s', 'settle-y-lyf' ), $user->display_name );
		}
		$actions['export'] = __( 'Export selected (CSV)', 'settle-y-lyf' );
		if ( current_user_can( 'syl_manage_settings' ) ) {
			$actions['delete'] = __( 'Delete', 'settle-y-lyf' );
		}
		return $actions;
	}

	/**
	 * Load rows.
	 */
	public function prepare_items() {
		global $wpdb;
		$per_page = 30;
		$paged    = $this->get_pagenum();
		$f        = syl_lead_filters();
		list( $where, $args ) = syl_lead_where( $f );
		// phpcs:disable WordPress.Security.NonceVerification.Recommended
		$orderby = isset( $_GET['orderby'] ) && in_array( $_GET['orderby'], array( 'created_at', 'follow_up', 'status', 'name' ), true ) ? sanitize_key( $_GET['orderby'] ) : 'created_at';
		$order   = isset( $_GET['order'] ) && 'asc' === strtolower( sanitize_key( $_GET['order'] ) ) ? 'ASC' : 'DESC';
		// phpcs:enable
		$table = syl_table( 'leads' );
		// phpcs:disable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.NotPrepared -- placeholders built in syl_lead_where().
		$total = (int) ( $args ? $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$table}{$where}", $args ) ) : $wpdb->get_var( "SELECT COUNT(*) FROM {$table}{$where}" ) );
		$query = "SELECT * FROM {$table}{$where} ORDER BY {$orderby} {$order}, id DESC LIMIT %d OFFSET %d";
		$this->items = $wpdb->get_results( $wpdb->prepare( $query, array_merge( $args, array( $per_page, ( $paged - 1 ) * $per_page ) ) ) );
		// phpcs:enable
		$this->set_pagination_args(
			array(
				'total_items' => $total,
				'per_page'    => $per_page,
			)
		);
		$this->_column_headers = array( $this->get_columns(), array(), $this->get_sortable_columns() );
	}

	/**
	 * Checkbox.
	 *
	 * @param object $item Row.
	 * @return string
	 */
	protected function column_cb( $item ) {
		return '<input type="checkbox" name="lead[]" value="' . (int) $item->id . '">';
	}

	/**
	 * Name column.
	 *
	 * @param object $item Row.
	 * @return string
	 */
	protected function column_name( $item ) {
		$url  = admin_url( 'admin.php?page=syl-leads&lead=' . (int) $item->id );
		$html = '<strong><a href="' . esc_url( $url ) . '">' . esc_html( $item->name ? $item->name : __( '(no name)', 'settle-y-lyf' ) ) . '</a></strong>';
		$bits = array_filter( array( $item->phone, $item->email, $item->city ) );
		$html .= '<br><small>' . esc_html( implode( ' · ', $bits ) ) . '</small>';
		$actions = array( 'edit' => '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Open', 'settle-y-lyf' ) . '</a>' );
		if ( $item->phone ) {
			$actions['call'] = '<a href="tel:' . esc_attr( $item->phone ) . '">' . esc_html__( 'Call', 'settle-y-lyf' ) . '</a>';
			$actions['wa']   = '<a href="' . esc_url( syl_whatsapp_link( $item->phone ) ) . '" target="_blank" rel="noopener">' . esc_html__( 'WhatsApp', 'settle-y-lyf' ) . '</a>';
		}
		return $html . $this->row_actions( $actions );
	}

	/**
	 * Default column.
	 *
	 * @param object $item        Row.
	 * @param string $column_name Column.
	 * @return string
	 */
	protected function column_default( $item, $column_name ) {
		switch ( $column_name ) {
			case 'type':
				$types = syl_lead_types();
				$out   = isset( $types[ $item->type ] ) ? $types[ $item->type ] : $item->type;
				if ( $item->listing_id ) {
					$out .= ' · ' . syl_listing_ref( $item->listing_id );
				}
				return esc_html( $out );
			case 'status':
				$statuses = syl_lead_statuses();
				return '<span class="syl-pill syl-pill--' . esc_attr( $item->status ) . '">' . esc_html( isset( $statuses[ $item->status ] ) ? $statuses[ $item->status ] : $item->status ) . '</span>';
			case 'assigned_to':
				if ( ! $item->assigned_to ) {
					return '—';
				}
				if ( ! isset( $this->names[ $item->assigned_to ] ) ) {
					$this->names[ $item->assigned_to ] = syl_user_name( $item->assigned_to );
				}
				return esc_html( $this->names[ $item->assigned_to ] );
			case 'source':
				$parts = array_filter( array( $item->utm_source, $item->utm_medium, $item->utm_campaign ) );
				return esc_html( $item->source ) . ( $parts ? '<br><small>' . esc_html( implode( ' / ', $parts ) ) . '</small>' : '' );
			case 'follow_up':
				if ( ! $item->follow_up ) {
					return '—';
				}
				$late = strtotime( $item->follow_up ) < time() && ! in_array( $item->status, array( 'closed', 'not_qualified' ), true );
				return '<span class="' . ( $late ? 'syl-late' : '' ) . '">' . esc_html( syl_date( $item->follow_up, 'j M, H:i' ) ) . '</span>';
			case 'created_at':
				return esc_html( syl_date( $item->created_at, 'j M Y, H:i' ) );
		}
		return '';
	}

	/**
	 * Filters above the table.
	 *
	 * @param string $which top|bottom.
	 */
	protected function extra_tablenav( $which ) {
		if ( 'top' !== $which ) {
			return;
		}
		$f = syl_lead_filters();
		echo '<div class="alignleft actions">';
		echo '<select name="status">' . syl_options( syl_lead_statuses(), $f['status'], __( 'All statuses', 'settle-y-lyf' ) ) . '</select>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		echo '<select name="type">' . syl_options( syl_lead_types(), $f['type'], __( 'All types', 'settle-y-lyf' ) ) . '</select>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		$staff = array();
		foreach ( syl_staff_users() as $user ) {
			$staff[ $user->ID ] = $user->display_name;
		}
		echo '<select name="assigned_to">' . syl_options( $staff, (string) $f['assigned_to'], __( 'All advisors', 'settle-y-lyf' ) ) . '</select>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		echo '<input type="date" name="from" value="' . esc_attr( $f['from'] ) . '" aria-label="' . esc_attr__( 'From', 'settle-y-lyf' ) . '">';
		echo '<input type="date" name="to" value="' . esc_attr( $f['to'] ) . '" aria-label="' . esc_attr__( 'To', 'settle-y-lyf' ) . '">';
		submit_button( __( 'Filter', 'settle-y-lyf' ), '', 'filter_action', false );
		echo '</div>';
	}

	/**
	 * Views (All / Mine / Due today).
	 *
	 * @return array
	 */
	protected function get_views() {
		$f    = syl_lead_filters();
		$base = admin_url( 'admin.php?page=syl-leads' );
		return array(
			'all'  => '<a href="' . esc_url( $base ) . '"' . ( '' === $f['view'] ? ' class="current"' : '' ) . '>' . esc_html__( 'All', 'settle-y-lyf' ) . '</a>',
			'mine' => '<a href="' . esc_url( add_query_arg( 'view', 'mine', $base ) ) . '"' . ( 'mine' === $f['view'] ? ' class="current"' : '' ) . '>' . esc_html__( 'Assigned to me', 'settle-y-lyf' ) . '</a>',
			'due'  => '<a href="' . esc_url( add_query_arg( 'view', 'due', $base ) ) . '"' . ( 'due' === $f['view'] ? ' class="current"' : '' ) . '>' . esc_html__( 'My follow-ups due', 'settle-y-lyf' ) . '</a>',
		);
	}

	/**
	 * Empty message.
	 */
	public function no_items() {
		esc_html_e( 'No leads match.', 'settle-y-lyf' );
	}
}

/**
 * Staff who can be assigned leads.
 *
 * @return WP_User[]
 */
function syl_staff_users() {
	static $users = null;
	if ( null === $users ) {
		$users = get_users(
			array(
				'role__in' => array( 'syl_staff', 'administrator' ),
				'orderby'  => 'display_name',
			)
		);
	}
	return $users;
}

/**
 * Handle bulk actions, export, import and the lead form before output.
 */
function syl_leads_actions() {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended
	if ( ! isset( $_REQUEST['page'] ) || 'syl-leads' !== $_REQUEST['page'] || ! current_user_can( 'syl_manage_leads' ) ) {
		return;
	}
	global $wpdb;

	// Export all filtered leads.
	if ( isset( $_GET['syl_export'] ) ) {
		check_admin_referer( 'syl_export_leads' );
		list( $where, $args ) = syl_lead_where( syl_lead_filters() );
		$table = syl_table( 'leads' );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.NotPrepared
		$rows = $args ? $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$table}{$where} ORDER BY id DESC", $args ) ) : $wpdb->get_results( "SELECT * FROM {$table}{$where} ORDER BY id DESC" );
		syl_send_leads_csv( $rows );
	}

	// Bulk actions.
	$action = '';
	if ( isset( $_REQUEST['action'] ) && '-1' !== $_REQUEST['action'] ) {
		$action = sanitize_key( wp_unslash( $_REQUEST['action'] ) );
	} elseif ( isset( $_REQUEST['action2'] ) && '-1' !== $_REQUEST['action2'] ) {
		$action = sanitize_key( wp_unslash( $_REQUEST['action2'] ) );
	}
	if ( $action && ! empty( $_REQUEST['lead'] ) && is_array( $_REQUEST['lead'] ) ) {
		check_admin_referer( 'bulk-leads' );
		$ids = array_map( 'absint', wp_unslash( $_REQUEST['lead'] ) );
		if ( 'export' === $action ) {
			$in = implode( ',', array_fill( 0, count( $ids ), '%d' ) );
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.NotPrepared
			syl_send_leads_csv( $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . syl_table( 'leads' ) . " WHERE id IN ($in) ORDER BY id DESC", $ids ) ) );
		}
		foreach ( $ids as $id ) {
			if ( 0 === strpos( $action, 'status_' ) && array_key_exists( substr( $action, 7 ), syl_lead_statuses() ) ) {
				syl_update_lead( $id, array( 'status' => substr( $action, 7 ) ) );
			} elseif ( 0 === strpos( $action, 'assign_' ) ) {
				syl_assign_lead( $id, absint( substr( $action, 7 ) ) );
			} elseif ( 'delete' === $action && current_user_can( 'syl_manage_settings' ) ) {
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery
				$wpdb->delete( syl_table( 'leads' ), array( 'id' => $id ) );
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery
				$wpdb->delete( syl_table( 'notes' ), array( 'lead_id' => $id ) );
			}
		}
		wp_safe_redirect( remove_query_arg( array( 'action', 'action2', 'lead', '_wpnonce', '_wp_http_referer' ), wp_get_referer() ? wp_get_referer() : admin_url( 'admin.php?page=syl-leads' ) ) );
		exit;
	}
}
add_action( 'admin_init', 'syl_leads_actions' );

/**
 * Reassign a lead (and the member's advisor when the lead belongs to an account).
 *
 * @param int $lead_id  Lead.
 * @param int $staff_id Staff user.
 */
function syl_assign_lead( $lead_id, $staff_id ) {
	if ( ! get_userdata( $staff_id ) ) {
		return;
	}
	$lead = syl_get_lead( $lead_id );
	if ( ! $lead ) {
		return;
	}
	syl_update_lead( $lead_id, array( 'assigned_to' => $staff_id ) );
	if ( $lead->user_id ) {
		update_user_meta( $lead->user_id, 'syl_advisor', $staff_id );
	}
	if ( (int) $lead->assigned_to !== $staff_id ) {
		syl_add_lead_note( $lead_id, sprintf( /* translators: %s: staff name */ __( 'Assigned to %s.', 'settle-y-lyf' ), syl_user_name( $staff_id ) ) );
		$user = get_userdata( $staff_id );
		if ( $user && get_current_user_id() !== $staff_id ) {
			syl_mail(
				$user->user_email,
				/* translators: %s: lead name */
				sprintf( __( 'Lead assigned to you: %s', 'settle-y-lyf' ), $lead->name ),
				esc_html( $lead->name . ' · ' . $lead->phone . ' · ' . $lead->email ) . "\n\n" . admin_url( 'admin.php?page=syl-leads&lead=' . $lead_id )
			);
		}
	}
}

/**
 * Stream leads as CSV (UTF-8 with BOM so Excel shows ₹ and Hindi correctly).
 *
 * @param array $rows Rows.
 */
function syl_send_leads_csv( $rows ) {
	$statuses = syl_lead_statuses();
	$types    = syl_lead_types();
	nocache_headers();
	header( 'Content-Type: text/csv; charset=utf-8' );
	header( 'Content-Disposition: attachment; filename="leads-' . gmdate( 'Y-m-d' ) . '.csv"' );
	$out = fopen( 'php://output', 'w' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen
	fwrite( $out, "\xEF\xBB\xBF" ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite
	fputcsv( $out, array( 'ID', 'Received', 'Name', 'Mobile', 'Email', 'City', 'Type', 'Status', 'Advisor', 'Follow-up', 'Listing', 'Source', 'UTM source', 'UTM medium', 'UTM campaign', 'UTM term', 'UTM content', 'Page', 'Referrer', 'Message', 'Last note', 'WhatsApp consent', 'Marketing consent' ) );
	foreach ( $rows as $row ) {
		$consent = json_decode( (string) $row->consent, true );
		$note    = syl_lead_notes( $row->id, 1 );
		fputcsv(
			$out,
			array_map(
				'syl_csv_safe',
				array(
					$row->id,
					syl_date( $row->created_at, 'Y-m-d H:i' ),
					$row->name,
					$row->phone,
					$row->email,
					$row->city,
					isset( $types[ $row->type ] ) ? $types[ $row->type ] : $row->type,
					isset( $statuses[ $row->status ] ) ? $statuses[ $row->status ] : $row->status,
					$row->assigned_to ? syl_user_name( $row->assigned_to ) : '',
					$row->follow_up ? syl_date( $row->follow_up, 'Y-m-d H:i' ) : '',
					$row->listing_id ? syl_listing_ref( $row->listing_id ) : '',
					$row->source,
					$row->utm_source,
					$row->utm_medium,
					$row->utm_campaign,
					$row->utm_term,
					$row->utm_content,
					$row->page_url,
					$row->referrer,
					$row->message,
					$note ? $note[0]->note : '',
					! empty( $consent['whatsapp'] ) ? 'yes' : 'no',
					! empty( $consent['marketing'] ) ? 'yes' : 'no',
				)
			)
		);
	}
	fclose( $out ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
	exit;
}

/**
 * Stop spreadsheet formula injection: prefix cells starting with = + - @ with an apostrophe.
 *
 * @param mixed $value Value.
 * @return string
 */
function syl_csv_safe( $value ) {
	$value = (string) $value;
	if ( '' !== $value && in_array( $value[0], array( '=', '+', '-', '@', "\t", "\r" ), true ) && ! preg_match( '/^[+-]?\d[\d\s.]*$/', $value ) ) {
		return "'" . $value;
	}
	return $value;
}

/**
 * Notes of a lead.
 *
 * @param int $lead_id Lead.
 * @param int $limit   Limit.
 * @return array
 */
function syl_lead_notes( $lead_id, $limit = 100 ) {
	global $wpdb;
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery
	return $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . syl_table( 'notes' ) . ' WHERE lead_id = %d ORDER BY id DESC LIMIT %d', $lead_id, $limit ) );
}

/**
 * Save the lead screen (status, advisor, follow-up, note, document) or create a lead by hand.
 */
function syl_handle_lead_admin() {
	if ( ! current_user_can( 'syl_manage_leads' ) ) {
		wp_die( esc_html__( 'You do not have access to that.', 'settle-y-lyf' ), 403 );
	}
	check_admin_referer( 'syl_lead_admin' );
	$lead_id = isset( $_POST['lead_id'] ) ? absint( $_POST['lead_id'] ) : 0;

	if ( ! $lead_id ) {
		$lead_id = syl_create_lead(
			array(
				'type'        => isset( $_POST['type'] ) ? sanitize_key( wp_unslash( $_POST['type'] ) ) : 'enquiry',
				'status'      => isset( $_POST['status'] ) ? sanitize_key( wp_unslash( $_POST['status'] ) ) : 'new',
				'name'        => isset( $_POST['name'] ) ? sanitize_text_field( wp_unslash( $_POST['name'] ) ) : '',
				'email'       => isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '',
				'phone'       => isset( $_POST['phone'] ) ? sanitize_text_field( wp_unslash( $_POST['phone'] ) ) : '',
				'city'        => isset( $_POST['city'] ) ? sanitize_text_field( wp_unslash( $_POST['city'] ) ) : '',
				'message'     => isset( $_POST['message'] ) ? sanitize_textarea_field( wp_unslash( $_POST['message'] ) ) : '',
				'source'      => isset( $_POST['source'] ) && '' !== $_POST['source'] ? sanitize_text_field( wp_unslash( $_POST['source'] ) ) : 'manual',
				'assigned_to' => isset( $_POST['assigned_to'] ) ? absint( $_POST['assigned_to'] ) : get_current_user_id(),
				'page_url'    => '',
				'referrer'    => '',
				'utm_source'  => isset( $_POST['utm_source'] ) ? sanitize_text_field( wp_unslash( $_POST['utm_source'] ) ) : '',
				'consent'     => array(
					'privacy' => gmdate( 'c' ),
					'note'    => 'Entered by staff',
				),
			)
		);
		wp_safe_redirect( admin_url( 'admin.php?page=syl-leads&lead=' . $lead_id . '&saved=1' ) );
		exit;
	}

	$lead = syl_get_lead( $lead_id );
	if ( ! $lead ) {
		wp_die( esc_html__( 'Lead not found.', 'settle-y-lyf' ), 404 );
	}
	$fields = array();
	if ( isset( $_POST['status'] ) && array_key_exists( sanitize_key( $_POST['status'] ), syl_lead_statuses() ) ) {
		$fields['status'] = sanitize_key( $_POST['status'] );
	}
	if ( isset( $_POST['type'] ) && array_key_exists( sanitize_key( $_POST['type'] ), syl_lead_types() ) ) {
		$fields['type'] = sanitize_key( $_POST['type'] );
	}
	foreach ( array( 'name', 'city' ) as $key ) {
		if ( isset( $_POST[ $key ] ) ) {
			$fields[ $key ] = sanitize_text_field( wp_unslash( $_POST[ $key ] ) );
		}
	}
	if ( isset( $_POST['email'] ) ) {
		$fields['email'] = sanitize_email( wp_unslash( $_POST['email'] ) );
	}
	if ( isset( $_POST['phone'] ) ) {
		$fields['phone'] = syl_normalise_phone( sanitize_text_field( wp_unslash( $_POST['phone'] ) ) );
	}
	if ( isset( $_POST['follow_up'] ) ) {
		$raw                 = sanitize_text_field( wp_unslash( $_POST['follow_up'] ) );
		$fields['follow_up'] = $raw ? get_gmt_from_date( str_replace( 'T', ' ', $raw ) . ( 16 === strlen( $raw ) ? ':00' : '' ) ) : null;
	}
	syl_update_lead( $lead_id, $fields );
	if ( isset( $_POST['assigned_to'] ) && absint( $_POST['assigned_to'] ) !== (int) $lead->assigned_to ) {
		syl_assign_lead( $lead_id, absint( $_POST['assigned_to'] ) );
	}
	if ( isset( $fields['status'] ) && $fields['status'] !== $lead->status ) {
		$statuses = syl_lead_statuses();
		syl_add_lead_note( $lead_id, sprintf( /* translators: 1: old, 2: new */ __( 'Status: %1$s → %2$s', 'settle-y-lyf' ), $statuses[ $lead->status ], $statuses[ $fields['status'] ] ) );
	}
	$note = isset( $_POST['note'] ) ? trim( sanitize_textarea_field( wp_unslash( $_POST['note'] ) ) ) : '';
	if ( $note ) {
		syl_add_lead_note( $lead_id, $note );
	}

	// Document for the client (e.g. a valuation report).
	if ( $lead->user_id && ! empty( $_FILES['syl_files']['name'] ) ) {
		$kind = isset( $_POST['doc_kind'] ) && 'valuation_report' === $_POST['doc_kind'] ? 'valuation_report' : 'client_document';
		foreach ( syl_uploaded_files( 'syl_files' ) as $file ) {
			$doc = syl_store_document(
				$file,
				array(
					'kind'    => $kind,
					'user_id' => (int) $lead->user_id,
					'title'   => isset( $_POST['doc_title'] ) ? sanitize_text_field( wp_unslash( $_POST['doc_title'] ) ) : '',
				)
			);
			if ( is_wp_error( $doc ) ) {
				wp_die( esc_html( $doc->get_error_message() ) );
			}
		}
		$user = get_userdata( $lead->user_id );
		if ( $user ) {
			syl_event(
				'document_uploaded',
				syl_user_payload( $user->ID ) + array( 'kind' => $kind ),
				array(
					array(
						$user->user_email,
						'valuation_report' === $kind ? __( 'Your valuation report is ready', 'settle-y-lyf' ) : __( 'A new document is in your account', 'settle-y-lyf' ),
						sprintf(
							/* translators: 1: name, 2: link */
							__( "Hello %1\$s,\n\nWe added a document to your account. Open it here: %2\$s", 'settle-y-lyf' ),
							esc_html( syl_user_name( $user->ID ) ),
							esc_url( syl_dashboard_url( 'documents' ) )
						),
					),
				)
			);
		}
		syl_add_lead_note( $lead_id, __( 'Document uploaded to the client\'s account.', 'settle-y-lyf' ) );
	}

	wp_safe_redirect( admin_url( 'admin.php?page=syl-leads&lead=' . $lead_id . '&saved=1' ) );
	exit;
}
add_action( 'admin_post_syl_lead_admin', 'syl_handle_lead_admin' );

/**
 * Import leads from CSV (columns: name, email, phone, city, type, source, message, utm_source, utm_medium, utm_campaign).
 */
function syl_handle_leads_import() {
	if ( ! current_user_can( 'syl_manage_leads' ) ) {
		wp_die( esc_html__( 'You do not have access to that.', 'settle-y-lyf' ), 403 );
	}
	check_admin_referer( 'syl_leads_import' );
	if ( empty( $_FILES['syl_csv']['tmp_name'] ) || ! is_uploaded_file( $_FILES['syl_csv']['tmp_name'] ) ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		wp_safe_redirect( admin_url( 'admin.php?page=syl-leads&imported=0' ) );
		exit;
	}
	$handle = fopen( $_FILES['syl_csv']['tmp_name'], 'r' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
	$header = $handle ? fgetcsv( $handle ) : false;
	$count  = 0;
	if ( $header ) {
		$header = array_map(
			function ( $h ) {
				$h = strtolower( trim( preg_replace( '/^\xEF\xBB\xBF/', '', (string) $h ) ) );
				$h = str_replace( array( ' ', '-' ), '_', $h );
				$aliases = array(
					'mobile'       => 'phone',
					'phone_number' => 'phone',
					'full_name'    => 'name',
					'email_address' => 'email',
				);
				return isset( $aliases[ $h ] ) ? $aliases[ $h ] : $h;
			},
			$header
		);
		$advisor = isset( $_POST['assigned_to'] ) ? absint( $_POST['assigned_to'] ) : 0;
		while ( ( $row = fgetcsv( $handle ) ) !== false && $count < 5000 ) { // phpcs:ignore WordPress.CodeAnalysis.AssignmentInCondition.FoundInWhileCondition
			$data = array();
			foreach ( $header as $i => $key ) {
				$data[ $key ] = isset( $row[ $i ] ) ? $row[ $i ] : '';
			}
			if ( empty( $data['email'] ) && empty( $data['phone'] ) ) {
				continue;
			}
			$known = array( 'name', 'email', 'phone', 'city', 'type', 'source', 'message', 'utm_source', 'utm_medium', 'utm_campaign' );
			syl_create_lead(
				array(
					'type'         => ! empty( $data['type'] ) ? sanitize_key( $data['type'] ) : 'enquiry',
					'name'         => isset( $data['name'] ) ? $data['name'] : '',
					'email'        => isset( $data['email'] ) ? $data['email'] : '',
					'phone'        => isset( $data['phone'] ) ? $data['phone'] : '',
					'city'         => isset( $data['city'] ) ? $data['city'] : '',
					'source'       => ! empty( $data['source'] ) ? $data['source'] : 'import',
					'message'      => isset( $data['message'] ) ? $data['message'] : '',
					'utm_source'   => isset( $data['utm_source'] ) ? $data['utm_source'] : '',
					'utm_medium'   => isset( $data['utm_medium'] ) ? $data['utm_medium'] : '',
					'utm_campaign' => isset( $data['utm_campaign'] ) ? $data['utm_campaign'] : '',
					'assigned_to'  => $advisor,
					'page_url'     => '',
					'referrer'     => '',
					'data'         => array_diff_key( $data, array_flip( $known ) ),
				)
			);
			++$count;
		}
	}
	if ( $handle ) {
		fclose( $handle ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
	}
	wp_safe_redirect( admin_url( 'admin.php?page=syl-leads&imported=' . $count ) );
	exit;
}
add_action( 'admin_post_syl_leads_import', 'syl_handle_leads_import' );

/**
 * Leads page: list, single lead, or new lead.
 */
function syl_render_leads_page() {
	// phpcs:disable WordPress.Security.NonceVerification.Recommended
	$lead_id = isset( $_GET['lead'] ) && ! is_array( $_GET['lead'] ) ? absint( $_GET['lead'] ) : 0;
	$new     = isset( $_GET['new'] );
	// phpcs:enable
	if ( $lead_id || $new ) {
		syl_render_lead_screen( $lead_id );
		return;
	}
	$table = new SYL_Leads_Table();
	$table->prepare_items();
	$export = wp_nonce_url( add_query_arg( array_merge( array_filter( syl_lead_filters() ), array( 'syl_export' => 1 ) ), admin_url( 'admin.php?page=syl-leads' ) ), 'syl_export_leads' );
	?>
	<div class="wrap syl-admin">
		<h1 class="wp-heading-inline"><?php esc_html_e( 'Leads', 'settle-y-lyf' ); ?></h1>
		<a class="page-title-action" href="<?php echo esc_url( admin_url( 'admin.php?page=syl-leads&new=1' ) ); ?>"><?php esc_html_e( 'Add lead', 'settle-y-lyf' ); ?></a>
		<a class="page-title-action" href="<?php echo esc_url( $export ); ?>"><?php esc_html_e( 'Export to Excel (CSV)', 'settle-y-lyf' ); ?></a>
		<hr class="wp-header-end">
		<?php // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( isset( $_GET['imported'] ) ) :
			?>
			<div class="notice notice-success"><p><?php echo esc_html( sprintf( /* translators: %d: count */ __( '%d leads imported.', 'settle-y-lyf' ), absint( $_GET['imported'] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?></p></div>
		<?php endif; ?>
		<?php $table->views(); ?>
		<form method="get">
			<input type="hidden" name="page" value="syl-leads">
			<?php $table->search_box( __( 'Search leads', 'settle-y-lyf' ), 'syl-lead' ); ?>
			<?php $table->display(); ?>
		</form>
		<details class="syl-import">
			<summary><?php esc_html_e( 'Import leads from a CSV file (for example your old Google Sheet)', 'settle-y-lyf' ); ?></summary>
			<form method="post" enctype="multipart/form-data" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<?php wp_nonce_field( 'syl_leads_import' ); ?>
				<input type="hidden" name="action" value="syl_leads_import">
				<p><?php esc_html_e( 'First row = column names: name, email, phone (or mobile), city, type, source, message, utm_source, utm_medium, utm_campaign. Other columns are kept with the lead.', 'settle-y-lyf' ); ?></p>
				<p><input type="file" name="syl_csv" accept=".csv,text/csv" required>
				<select name="assigned_to"><option value="0"><?php esc_html_e( 'Assign in turn', 'settle-y-lyf' ); ?></option>
				<?php foreach ( syl_staff_users() as $user ) : ?>
					<option value="<?php echo (int) $user->ID; ?>"><?php echo esc_html( $user->display_name ); ?></option>
				<?php endforeach; ?>
				</select>
				<?php submit_button( __( 'Import', 'settle-y-lyf' ), 'secondary', 'submit', false ); ?></p>
			</form>
		</details>
	</div>
	<?php
}

/**
 * One lead (or the add-lead form).
 *
 * @param int $lead_id Lead ID (0 = new).
 */
function syl_render_lead_screen( $lead_id ) {
	$lead = $lead_id ? syl_get_lead( $lead_id ) : null;
	if ( $lead_id && ! $lead ) {
		echo '<div class="wrap"><p>' . esc_html__( 'Lead not found.', 'settle-y-lyf' ) . '</p></div>';
		return;
	}
	$staff = array();
	foreach ( syl_staff_users() as $user ) {
		$staff[ $user->ID ] = $user->display_name;
	}
	$v = function ( $key ) use ( $lead ) {
		return $lead ? $lead->$key : '';
	};
	$follow = $lead && $lead->follow_up ? get_date_from_gmt( $lead->follow_up, 'Y-m-d\TH:i' ) : '';
	?>
	<div class="wrap syl-admin">
		<h1><?php echo $lead ? esc_html( $lead->name ? $lead->name : __( 'Lead', 'settle-y-lyf' ) ) : esc_html__( 'Add lead', 'settle-y-lyf' ); ?></h1>
		<p><a href="<?php echo esc_url( admin_url( 'admin.php?page=syl-leads' ) ); ?>">← <?php esc_html_e( 'All leads', 'settle-y-lyf' ); ?></a></p>
		<?php // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( isset( $_GET['saved'] ) ) :
			?>
			<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Saved.', 'settle-y-lyf' ); ?></p></div>
		<?php endif; ?>
		<div class="syl-lead-grid">
			<form method="post" enctype="multipart/form-data" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="syl-card-admin">
				<?php wp_nonce_field( 'syl_lead_admin' ); ?>
				<input type="hidden" name="action" value="syl_lead_admin">
				<input type="hidden" name="lead_id" value="<?php echo (int) $lead_id; ?>">
				<table class="form-table" role="presentation">
					<tr><th><label for="syl-l-name"><?php esc_html_e( 'Name', 'settle-y-lyf' ); ?></label></th><td><input id="syl-l-name" class="regular-text" name="name" value="<?php echo esc_attr( $v( 'name' ) ); ?>"></td></tr>
					<tr><th><label for="syl-l-phone"><?php esc_html_e( 'Mobile', 'settle-y-lyf' ); ?></label></th><td><input id="syl-l-phone" class="regular-text" name="phone" value="<?php echo esc_attr( $v( 'phone' ) ); ?>">
						<?php if ( $lead && $lead->phone ) : ?>
							<a class="button" href="tel:<?php echo esc_attr( $lead->phone ); ?>"><?php esc_html_e( 'Call', 'settle-y-lyf' ); ?></a>
							<a class="button" target="_blank" rel="noopener" href="<?php echo esc_url( syl_whatsapp_link( $lead->phone ) ); ?>"><?php esc_html_e( 'WhatsApp', 'settle-y-lyf' ); ?></a>
						<?php endif; ?></td></tr>
					<tr><th><label for="syl-l-email"><?php esc_html_e( 'Email', 'settle-y-lyf' ); ?></label></th><td><input id="syl-l-email" type="email" class="regular-text" name="email" value="<?php echo esc_attr( $v( 'email' ) ); ?>"></td></tr>
					<tr><th><label for="syl-l-city"><?php esc_html_e( 'City', 'settle-y-lyf' ); ?></label></th><td><input id="syl-l-city" class="regular-text" name="city" value="<?php echo esc_attr( $v( 'city' ) ); ?>"></td></tr>
					<tr><th><label for="syl-l-type"><?php esc_html_e( 'Type', 'settle-y-lyf' ); ?></label></th><td><select id="syl-l-type" name="type"><?php echo syl_options( syl_lead_types(), $lead ? $lead->type : 'enquiry' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></select></td></tr>
					<tr><th><label for="syl-l-status"><?php esc_html_e( 'Status', 'settle-y-lyf' ); ?></label></th><td><select id="syl-l-status" name="status"><?php echo syl_options( syl_lead_statuses(), $lead ? $lead->status : 'new' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></select></td></tr>
					<tr><th><label for="syl-l-adv"><?php esc_html_e( 'Advisor (caller)', 'settle-y-lyf' ); ?></label></th><td><select id="syl-l-adv" name="assigned_to"><?php echo syl_options( $staff, (string) ( $lead ? $lead->assigned_to : get_current_user_id() ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></select></td></tr>
					<tr><th><label for="syl-l-follow"><?php esc_html_e( 'Follow-up', 'settle-y-lyf' ); ?></label></th><td><input id="syl-l-follow" type="datetime-local" name="follow_up" value="<?php echo esc_attr( $follow ); ?>"></td></tr>
					<?php if ( ! $lead ) : ?>
						<tr><th><label for="syl-l-src"><?php esc_html_e( 'Source', 'settle-y-lyf' ); ?></label></th><td><input id="syl-l-src" class="regular-text" name="source" placeholder="phone, walk-in, referral…"></td></tr>
						<tr><th><label for="syl-l-msg"><?php esc_html_e( 'Requirement', 'settle-y-lyf' ); ?></label></th><td><textarea id="syl-l-msg" class="large-text" rows="3" name="message"></textarea></td></tr>
					<?php else : ?>
						<tr><th><label for="syl-l-note"><?php esc_html_e( 'Add a note', 'settle-y-lyf' ); ?></label></th><td><textarea id="syl-l-note" class="large-text" rows="3" name="note" placeholder="<?php esc_attr_e( 'What was discussed on the call?', 'settle-y-lyf' ); ?>"></textarea></td></tr>
						<?php if ( $lead->user_id ) : ?>
							<tr><th><?php esc_html_e( 'Upload for the client', 'settle-y-lyf' ); ?></th><td>
								<select name="doc_kind"><option value="valuation_report"><?php esc_html_e( 'Valuation report', 'settle-y-lyf' ); ?></option><option value="client_document"><?php esc_html_e( 'Other document', 'settle-y-lyf' ); ?></option></select>
								<input name="doc_title" placeholder="<?php esc_attr_e( 'Title', 'settle-y-lyf' ); ?>">
								<input type="file" name="syl_files[]" multiple>
								<p class="description"><?php esc_html_e( 'Encrypted. The client sees it under Documents in their dashboard.', 'settle-y-lyf' ); ?></p>
							</td></tr>
						<?php endif; ?>
					<?php endif; ?>
				</table>
				<?php submit_button( $lead ? __( 'Save', 'settle-y-lyf' ) : __( 'Add lead', 'settle-y-lyf' ) ); ?>
			</form>

			<?php if ( $lead ) : ?>
				<div class="syl-card-admin">
					<h2><?php esc_html_e( 'Details', 'settle-y-lyf' ); ?></h2>
					<table class="widefat striped">
						<tbody>
							<tr><th><?php esc_html_e( 'Received', 'settle-y-lyf' ); ?></th><td><?php echo esc_html( syl_date( $lead->created_at ) ); ?></td></tr>
							<tr><th><?php esc_html_e( 'Source', 'settle-y-lyf' ); ?></th><td><?php echo esc_html( $lead->source ); ?></td></tr>
							<tr><th><?php esc_html_e( 'Page', 'settle-y-lyf' ); ?></th><td><?php echo $lead->page_url ? '<a href="' . esc_url( $lead->page_url ) . '" target="_blank" rel="noopener">' . esc_html( $lead->page_url ) . '</a>' : '—'; ?></td></tr>
							<tr><th>UTM</th><td><?php echo esc_html( implode( ' / ', array_filter( array( $lead->utm_source, $lead->utm_medium, $lead->utm_campaign, $lead->utm_term, $lead->utm_content ) ) ) ); ?></td></tr>
							<tr><th><?php esc_html_e( 'Referrer', 'settle-y-lyf' ); ?></th><td><?php echo esc_html( $lead->referrer ); ?></td></tr>
							<?php if ( $lead->listing_id ) : ?>
								<tr><th><?php esc_html_e( 'Listing', 'settle-y-lyf' ); ?></th><td><a href="<?php echo esc_url( get_edit_post_link( $lead->listing_id ) ); ?>"><?php echo esc_html( syl_listing_ref( $lead->listing_id ) . ' – ' . get_the_title( $lead->listing_id ) ); ?></a></td></tr>
							<?php endif; ?>
							<?php if ( $lead->user_id && get_userdata( $lead->user_id ) ) : ?>
								<tr><th><?php esc_html_e( 'Account', 'settle-y-lyf' ); ?></th><td><a href="<?php echo esc_url( get_edit_user_link( $lead->user_id ) ); ?>"><?php echo esc_html( syl_user_name( $lead->user_id ) ); ?></a> (<?php echo esc_html( implode( ', ', array_intersect_key( syl_member_roles(), array_flip( syl_user_member_roles( $lead->user_id ) ) ) ) ); ?>)</td></tr>
								<?php foreach ( syl_user_member_roles( $lead->user_id ) as $role ) : ?>
									<?php
									foreach ( syl_profile_fields( $role ) as $key => $def ) :
										if ( 'file' === $def['type'] ) {
											continue;
										}
										$value = syl_profile_value( $lead->user_id, $key );
										if ( '' === $value || array() === $value ) {
											continue;
										}
										$options = syl_field_options( $def );
										if ( is_array( $value ) ) {
											$value = implode( ', ', array_map( function ( $x ) use ( $options ) { return isset( $options[ $x ] ) ? $options[ $x ] : $x; }, $value ) );
										} elseif ( isset( $options[ $value ] ) ) {
											$value = $options[ $value ];
										}
										?>
										<tr><th><?php echo esc_html( $def['label'] ); ?></th><td><?php echo esc_html( $value ); ?></td></tr>
									<?php endforeach; ?>
								<?php endforeach; ?>
								<?php foreach ( syl_user_documents( $lead->user_id ) as $doc ) : ?>
									<tr><th><?php echo esc_html( ucwords( str_replace( '_', ' ', $doc->kind ) ) ); ?></th><td><a href="<?php echo esc_url( syl_document_url( $doc->id, 'download' ) ); ?>"><?php echo esc_html( $doc->filename ); ?></a></td></tr>
								<?php endforeach; ?>
							<?php endif; ?>
							<?php if ( $lead->message ) : ?>
								<tr><th><?php esc_html_e( 'Message', 'settle-y-lyf' ); ?></th><td><?php echo nl2br( esc_html( $lead->message ) ); ?></td></tr>
							<?php endif; ?>
							<?php
							$data = json_decode( (string) $lead->data, true );
							if ( is_array( $data ) ) :
								foreach ( $data as $key => $value ) :
									?>
									<tr><th><?php echo esc_html( ucfirst( str_replace( '_', ' ', (string) $key ) ) ); ?></th><td><?php echo esc_html( is_array( $value ) ? wp_json_encode( $value ) : (string) $value ); ?></td></tr>
									<?php
								endforeach;
							endif;
							$consent = json_decode( (string) $lead->consent, true );
							?>
							<tr><th><?php esc_html_e( 'Consent', 'settle-y-lyf' ); ?></th><td>
								<?php
								if ( is_array( $consent ) ) {
									foreach ( array( 'privacy', 'whatsapp', 'marketing' ) as $c ) {
										echo esc_html( ucfirst( $c ) . ': ' . ( ! empty( $consent[ $c ] ) ? $consent[ $c ] : __( 'no', 'settle-y-lyf' ) ) ) . '<br>';
									}
									if ( ! empty( $consent['ip'] ) ) {
										echo esc_html( 'IP: ' . $consent['ip'] );
									}
								}
								?>
							</td></tr>
						</tbody>
					</table>
					<h2><?php esc_html_e( 'Notes', 'settle-y-lyf' ); ?></h2>
					<?php $notes = syl_lead_notes( $lead->id ); ?>
					<?php if ( ! $notes ) : ?>
						<p><?php esc_html_e( 'No notes yet.', 'settle-y-lyf' ); ?></p>
					<?php endif; ?>
					<ul class="syl-notes">
						<?php foreach ( $notes as $note ) : ?>
							<li><div><?php echo nl2br( esc_html( $note->note ) ); ?></div><small><?php echo esc_html( ( $note->user_id ? syl_user_name( $note->user_id ) : __( 'System', 'settle-y-lyf' ) ) . ' · ' . syl_date( $note->created_at ) ); ?></small></li>
						<?php endforeach; ?>
					</ul>
				</div>
			<?php endif; ?>
		</div>
	</div>
	<?php
}

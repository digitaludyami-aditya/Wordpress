<?php
/**
 * Deal room: encrypted documents (view-only with watermark for buyers), messages,
 * offers and counter-offers, and the activity log.
 *
 * @package SettleYLyf
 */

defined( 'ABSPATH' ) || exit;

/**
 * Who the user is in a deal room: buyer, seller, staff, or false.
 *
 * @param object $nda     NDA row.
 * @param int    $user_id User ID.
 * @return string|false
 */
function syl_dealroom_role( $nda, $user_id = 0 ) {
	$user_id = $user_id ? $user_id : get_current_user_id();
	if ( ! $nda || ! $user_id ) {
		return false;
	}
	if ( syl_is_staff( $user_id ) ) {
		return 'staff';
	}
	if ( ! in_array( $nda->status, array( 'signed', 'revoked' ), true ) ) {
		return false;
	}
	if ( syl_listing_seller( $nda->listing_id ) === (int) $user_id ) {
		return 'seller';
	}
	if ( (int) $nda->buyer_id === (int) $user_id && 'signed' === $nda->status ) {
		return 'buyer';
	}
	return false;
}

/**
 * Write to the activity log.
 *
 * @param int    $listing_id Listing ID.
 * @param string $action     Action key.
 * @param int    $nda_id     NDA / deal room ID.
 * @param string $detail     Detail.
 * @param int    $object_id  Related object (document, offer…).
 * @param int    $user_id    Acting user (current by default).
 */
function syl_log_activity( $listing_id, $action, $nda_id = 0, $detail = '', $object_id = 0, $user_id = 0 ) {
	global $wpdb;
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery
	$wpdb->insert(
		syl_table( 'activity' ),
		array(
			'listing_id' => (int) $listing_id,
			'nda_id'     => (int) $nda_id,
			'user_id'    => $user_id ? (int) $user_id : get_current_user_id(),
			'action'     => sanitize_key( $action ),
			'object_id'  => (int) $object_id,
			'detail'     => mb_substr( (string) $detail, 0, 255 ),
			'ip'         => syl_client_ip(),
			'created_at' => syl_now(),
		)
	);
}

/**
 * Activity rows.
 *
 * @param int $listing_id Listing ID.
 * @param int $nda_id     Limit to one deal room (0 = whole listing).
 * @param int $limit      Limit.
 * @return array
 */
function syl_activity( $listing_id, $nda_id = 0, $limit = 100 ) {
	global $wpdb;
	if ( $nda_id ) {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		return $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . syl_table( 'activity' ) . ' WHERE listing_id = %d AND (nda_id = %d OR nda_id = 0) ORDER BY id DESC LIMIT %d', $listing_id, $nda_id, $limit ) );
	}
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery
	return $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . syl_table( 'activity' ) . ' WHERE listing_id = %d ORDER BY id DESC LIMIT %d', $listing_id, $limit ) );
}

/**
 * Activity labels.
 *
 * @return array
 */
function syl_activity_labels() {
	return array(
		'nda_requested'   => __( 'requested details', 'settle-y-lyf' ),
		'nda_approve'     => __( 'approved the NDA request', 'settle-y-lyf' ),
		'nda_reject'      => __( 'declined the NDA request', 'settle-y-lyf' ),
		'nda_revoke'      => __( 'withdrew access', 'settle-y-lyf' ),
		'nda_restore'     => __( 'restored access', 'settle-y-lyf' ),
		'nda_signed'      => __( 'signed the NDA', 'settle-y-lyf' ),
		'doc_uploaded'    => __( 'uploaded', 'settle-y-lyf' ),
		'doc_viewed'      => __( 'viewed', 'settle-y-lyf' ),
		'doc_downloaded'  => __( 'downloaded', 'settle-y-lyf' ),
		'doc_deleted'     => __( 'deleted', 'settle-y-lyf' ),
		'message'         => __( 'sent a message', 'settle-y-lyf' ),
		'offer_made'      => __( 'made an offer', 'settle-y-lyf' ),
		'offer_countered' => __( 'made a counter-offer', 'settle-y-lyf' ),
		'offer_accepted'  => __( 'accepted an offer', 'settle-y-lyf' ),
		'offer_rejected'  => __( 'rejected an offer', 'settle-y-lyf' ),
		'offer_withdrawn' => __( 'withdrew an offer', 'settle-y-lyf' ),
		'dealroom_opened' => __( 'opened the deal room', 'settle-y-lyf' ),
	);
}

/* -------------------------------------------------------------------------
 * Documents
 * ---------------------------------------------------------------------- */

/**
 * Allowed document types.
 *
 * @return array ext => mime
 */
function syl_document_types() {
	return apply_filters(
		'syl_document_types',
		array(
			'pdf'  => 'application/pdf',
			'jpg'  => 'image/jpeg',
			'jpeg' => 'image/jpeg',
			'png'  => 'image/png',
			'doc'  => 'application/msword',
			'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
			'xls'  => 'application/vnd.ms-excel',
			'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
			'csv'  => 'text/csv',
			'ppt'  => 'application/vnd.ms-powerpoint',
			'pptx' => 'application/vnd.openxmlformats-officedocument.presentationml.presentation',
		)
	);
}

/**
 * Normalise $_FILES[ $field ] (single or multiple) into a list.
 *
 * @param string $field Field name.
 * @return array[]
 */
function syl_uploaded_files( $field ) {
	// phpcs:ignore WordPress.Security.NonceVerification.Missing -- callers verify nonces.
	if ( empty( $_FILES[ $field ] ) || empty( $_FILES[ $field ]['name'] ) ) {
		return array();
	}
	$raw   = $_FILES[ $field ]; // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
	$files = array();
	if ( is_array( $raw['name'] ) ) {
		foreach ( $raw['name'] as $i => $name ) {
			if ( '' === $name ) {
				continue;
			}
			$files[] = array(
				'name'     => $name,
				'type'     => $raw['type'][ $i ],
				'tmp_name' => $raw['tmp_name'][ $i ],
				'error'    => $raw['error'][ $i ],
				'size'     => $raw['size'][ $i ],
			);
		}
	} else {
		$files[] = $raw;
	}
	return array_slice( $files, 0, 10 );
}

/**
 * Encrypt and store an uploaded file.
 *
 * @param array $file Single $_FILES entry.
 * @param array $args kind, listing_id, nda_id, user_id, title.
 * @return int|WP_Error Document ID.
 */
function syl_store_document( $file, $args ) {
	global $wpdb;
	if ( ! empty( $file['error'] ) || empty( $file['tmp_name'] ) || ! is_uploaded_file( $file['tmp_name'] ) ) {
		return new WP_Error( 'syl_upload', __( 'The file could not be uploaded.', 'settle-y-lyf' ) );
	}
	$max = max( 1, (int) syl_setting( 'max_upload_mb', 15 ) ) * MB_IN_BYTES;
	if ( (int) $file['size'] > $max ) {
		/* translators: %d: MB */
		return new WP_Error( 'syl_size', sprintf( __( 'Files must be under %d MB.', 'settle-y-lyf' ), (int) syl_setting( 'max_upload_mb', 15 ) ) );
	}
	$types = syl_document_types();
	$check = wp_check_filetype_and_ext( $file['tmp_name'], $file['name'], $types );
	if ( empty( $check['ext'] ) || empty( $check['type'] ) ) {
		return new WP_Error( 'syl_type', __( 'This file type is not allowed. Use PDF, Word, Excel, PowerPoint, CSV, JPG or PNG.', 'settle-y-lyf' ) );
	}
	// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
	$plain = file_get_contents( $file['tmp_name'] );
	if ( false === $plain ) {
		return new WP_Error( 'syl_read', __( 'The file could not be read.', 'settle-y-lyf' ) );
	}
	$stored = bin2hex( random_bytes( 16 ) ) . '.bin';
	$nonce  = random_bytes( SODIUM_CRYPTO_SECRETBOX_NONCEBYTES );
	$cipher = 'SYL1' . $nonce . sodium_crypto_secretbox( $plain, $nonce, syl_secret_key() );
	// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
	if ( false === file_put_contents( syl_private_dir() . $stored, $cipher ) ) {
		return new WP_Error( 'syl_write', __( 'The file could not be saved.', 'settle-y-lyf' ) );
	}
	$filename = sanitize_file_name( wp_basename( $file['name'] ) );
	$title    = ! empty( $args['title'] ) ? $args['title'] : preg_replace( '/\.[^.]+$/', '', $filename );
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery
	$wpdb->insert(
		syl_table( 'docs' ),
		array(
			'listing_id'  => isset( $args['listing_id'] ) ? (int) $args['listing_id'] : 0,
			'nda_id'      => isset( $args['nda_id'] ) ? (int) $args['nda_id'] : 0,
			'user_id'     => isset( $args['user_id'] ) ? (int) $args['user_id'] : 0,
			'uploaded_by' => get_current_user_id(),
			'kind'        => sanitize_key( isset( $args['kind'] ) ? $args['kind'] : 'dealroom' ),
			'title'       => mb_substr( sanitize_text_field( $title ), 0, 190 ),
			'filename'    => mb_substr( $filename, 0, 190 ),
			'mime'        => $check['type'],
			'size'        => (int) $file['size'],
			'stored_name' => $stored,
			'created_at'  => syl_now(),
		)
	);
	$doc_id = (int) $wpdb->insert_id;
	if ( ! empty( $args['listing_id'] ) ) {
		syl_log_activity( (int) $args['listing_id'], 'doc_uploaded', isset( $args['nda_id'] ) ? (int) $args['nda_id'] : 0, $filename, $doc_id );
	}
	return $doc_id;
}

/**
 * Document row.
 *
 * @param int $doc_id Document ID.
 * @return object|null
 */
function syl_get_document( $doc_id ) {
	global $wpdb;
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery
	return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . syl_table( 'docs' ) . ' WHERE id = %d', $doc_id ) );
}

/**
 * Documents of a listing.
 *
 * @param int    $listing_id Listing ID.
 * @param string $kind       Kind (dealroom, financials).
 * @param int    $nda_id     Deal room: listing-wide documents plus this room's own (null = all).
 * @return array
 */
function syl_listing_documents( $listing_id, $kind = 'dealroom', $nda_id = null ) {
	global $wpdb;
	if ( null === $nda_id ) {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		return $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . syl_table( 'docs' ) . ' WHERE listing_id = %d AND kind = %s ORDER BY id DESC', $listing_id, $kind ) );
	}
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery
	return $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . syl_table( 'docs' ) . ' WHERE listing_id = %d AND kind = %s AND (nda_id = 0 OR nda_id = %d) ORDER BY id DESC', $listing_id, $kind, $nda_id ) );
}

/**
 * Documents attached to a user's account (proof of funds, valuation reports).
 *
 * @param int    $user_id User ID.
 * @param string $kind    Kind (empty = all).
 * @return array
 */
function syl_user_documents( $user_id, $kind = '' ) {
	global $wpdb;
	if ( $kind ) {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		return $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . syl_table( 'docs' ) . ' WHERE user_id = %d AND listing_id = 0 AND kind = %s ORDER BY id DESC', $user_id, $kind ) );
	}
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery
	return $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . syl_table( 'docs' ) . ' WHERE user_id = %d AND listing_id = 0 ORDER BY id DESC', $user_id ) );
}

/**
 * Access level for a document: 'full' (view and download), 'view' (view only), or false.
 *
 * @param object $doc     Document.
 * @param int    $user_id User ID.
 * @return string|false
 */
function syl_document_access( $doc, $user_id = 0 ) {
	$user_id = $user_id ? $user_id : get_current_user_id();
	if ( ! $doc || ! $user_id ) {
		return false;
	}
	if ( syl_is_staff( $user_id ) ) {
		return 'full';
	}
	if ( ! $doc->listing_id ) {
		return (int) $doc->user_id === (int) $user_id ? 'full' : false;
	}
	if ( syl_listing_seller( $doc->listing_id ) === (int) $user_id ) {
		return 'full';
	}
	if ( 'dealroom' !== $doc->kind ) {
		return false;
	}
	$nda = syl_find_nda( $doc->listing_id, $user_id );
	if ( ! $nda || 'signed' !== $nda->status ) {
		return false;
	}
	if ( $doc->nda_id && (int) $doc->nda_id !== (int) $nda->id ) {
		return false;
	}
	if ( (int) $doc->uploaded_by === (int) $user_id ) {
		return 'full';
	}
	return syl_setting( 'buyer_downloads' ) ? 'full' : 'view';
}

/**
 * Whether a document type can be shown in the browser.
 *
 * @param string $mime Mime.
 * @return bool
 */
function syl_document_viewable( $mime ) {
	return in_array( $mime, array( 'application/pdf', 'image/jpeg', 'image/png' ), true );
}

/**
 * Signed URL that streams a document.
 *
 * @param int    $doc_id Document ID.
 * @param string $mode   inline|download.
 * @return string
 */
function syl_document_url( $doc_id, $mode = 'inline' ) {
	return wp_nonce_url(
		add_query_arg(
			array(
				'syl_doc' => (int) $doc_id,
				'mode'    => 'download' === $mode ? 'download' : 'inline',
			),
			home_url( '/' )
		),
		'syl_doc_' . (int) $doc_id
	);
}

/**
 * Stream a document after checking access. Images are watermarked with the viewer's name.
 */
function syl_serve_document() {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- nonce checked below.
	if ( empty( $_GET['syl_doc'] ) ) {
		return;
	}
	$doc_id = absint( $_GET['syl_doc'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$nonce  = isset( $_GET['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ) : '';
	if ( ! wp_verify_nonce( $nonce, 'syl_doc_' . $doc_id ) ) {
		wp_die( esc_html__( 'This link has expired. Go back and open the document again.', 'settle-y-lyf' ), 403 );
	}
	$doc    = syl_get_document( $doc_id );
	$access = syl_document_access( $doc );
	if ( ! $access ) {
		wp_die( esc_html__( 'You do not have access to that.', 'settle-y-lyf' ), 403 );
	}
	$mode = ( isset( $_GET['mode'] ) && 'download' === $_GET['mode'] && 'full' === $access ) ? 'download' : 'inline'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	if ( 'inline' === $mode && ! syl_document_viewable( $doc->mime ) && 'full' !== $access ) {
		wp_die( esc_html__( 'This file can only be viewed as a PDF. Ask the seller to upload a PDF version.', 'settle-y-lyf' ), 403 );
	}
	if ( ! syl_document_viewable( $doc->mime ) ) {
		$mode = 'download';
	}
	$data = syl_read_document( $doc );
	if ( false === $data ) {
		wp_die( esc_html__( 'The file could not be opened.', 'settle-y-lyf' ), 500 );
	}
	$user = wp_get_current_user();
	if ( 'view' === $access && in_array( $doc->mime, array( 'image/jpeg', 'image/png' ), true ) ) {
		$data = syl_watermark_image( $data, $doc->mime, syl_watermark_text( $user->ID ) );
	}
	if ( $doc->listing_id ) {
		syl_log_activity( $doc->listing_id, 'download' === $mode ? 'doc_downloaded' : 'doc_viewed', $doc->nda_id ? $doc->nda_id : syl_viewer_nda_id( $doc->listing_id, $user->ID ), $doc->filename, $doc->id );
	}
	syl_no_cache();
	header( 'Content-Type: ' . $doc->mime );
	header( 'Content-Length: ' . strlen( $data ) );
	header( 'X-Content-Type-Options: nosniff' );
	header( 'X-Frame-Options: SAMEORIGIN' );
	header( 'Cache-Control: private, no-store, max-age=0' );
	header( 'X-Robots-Tag: noindex, nofollow' );
	header( 'Content-Disposition: ' . ( 'download' === $mode ? 'attachment' : 'inline' ) . '; filename="' . rawurlencode( $doc->filename ) . '"' );
	echo $data; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- binary file.
	exit;
}
add_action( 'template_redirect', 'syl_serve_document', 0 );
add_action( 'admin_init', 'syl_serve_document', 0 );

/**
 * NDA id of a viewer for a listing (for the activity log).
 *
 * @param int $listing_id Listing.
 * @param int $user_id    User.
 * @return int
 */
function syl_viewer_nda_id( $listing_id, $user_id ) {
	$nda = syl_find_nda( $listing_id, $user_id );
	return $nda ? (int) $nda->id : 0;
}

/**
 * Decrypt a stored document.
 *
 * @param object $doc Document.
 * @return string|false
 */
function syl_read_document( $doc ) {
	$path = syl_private_dir() . basename( $doc->stored_name );
	if ( ! is_readable( $path ) ) {
		return false;
	}
	// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
	$raw = file_get_contents( $path );
	if ( ! $raw || 0 !== strpos( $raw, 'SYL1' ) ) {
		return false;
	}
	$nonce  = substr( $raw, 4, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES );
	$cipher = substr( $raw, 4 + SODIUM_CRYPTO_SECRETBOX_NONCEBYTES );
	return sodium_crypto_secretbox_open( $cipher, $nonce, syl_secret_key() );
}

/**
 * Watermark text for a viewer.
 *
 * @param int $user_id User ID.
 * @return string
 */
function syl_watermark_text( $user_id ) {
	$user = get_userdata( $user_id );
	return sprintf(
		'%s · %s · %s · %s',
		__( 'CONFIDENTIAL', 'settle-y-lyf' ),
		syl_user_name( $user_id ),
		$user ? $user->user_email : '',
		wp_date( 'd M Y H:i' )
	);
}

/**
 * Tile a watermark over an image (GD). Returns the original data if GD is missing.
 *
 * @param string $data Image bytes.
 * @param string $mime Mime.
 * @param string $text Text.
 * @return string
 */
function syl_watermark_image( $data, $mime, $text ) {
	if ( ! function_exists( 'imagecreatefromstring' ) ) {
		return $data;
	}
	$img = @imagecreatefromstring( $data ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
	if ( ! $img ) {
		return $data;
	}
	$width  = imagesx( $img );
	$height = imagesy( $img );
	imagealphablending( $img, true );
	$color = imagecolorallocatealpha( $img, 200, 30, 30, 85 );
	$font  = 5;
	$text  = remove_accents( $text );
	$tw    = imagefontwidth( $font ) * strlen( $text );
	$th    = imagefontheight( $font );
	for ( $y = 10, $row = 0; $y < $height; $y += $th * 6, $row++ ) {
		for ( $x = ( $row % 2 ) ? -( $tw / 2 ) : 0; $x < $width; $x += $tw + 40 ) {
			imagestring( $img, $font, (int) $x, (int) $y, $text, $color );
		}
	}
	ob_start();
	if ( 'image/png' === $mime ) {
		imagepng( $img );
	} else {
		imagejpeg( $img, null, 85 );
	}
	imagedestroy( $img );
	return (string) ob_get_clean();
}

/**
 * Upload documents to a deal room (seller, staff or buyer) or to the listing (all signed buyers).
 */
function syl_handle_doc_upload() {
	syl_verify_nonce( 'syl_doc_upload' );
	$listing_id = isset( $_POST['syl_listing_id'] ) ? absint( $_POST['syl_listing_id'] ) : 0;
	$nda_id     = isset( $_POST['syl_nda_id'] ) ? absint( $_POST['syl_nda_id'] ) : 0;
	$kind       = isset( $_POST['syl_kind'] ) && 'financials' === $_POST['syl_kind'] ? 'financials' : 'dealroom';
	$title      = isset( $_POST['syl_title'] ) ? sanitize_text_field( wp_unslash( $_POST['syl_title'] ) ) : '';
	$back       = syl_back_url();
	$user_id    = get_current_user_id();

	if ( $nda_id ) {
		$nda  = syl_get_nda( $nda_id );
		$role = syl_dealroom_role( $nda );
		if ( ! $role || 'revoked' === $nda->status ) {
			syl_redirect( $back, 'denied' );
		}
		$listing_id = (int) $nda->listing_id;
		// "Share with all signed buyers" is for the seller and staff only.
		if ( 'buyer' !== $role && ! empty( $_POST['syl_share_all'] ) ) {
			$nda_id = 0;
		}
	} elseif ( ! $listing_id || ! syl_can_manage_listing( $listing_id ) ) {
		syl_redirect( $back, 'denied' );
	}

	$files = syl_uploaded_files( 'syl_files' );
	if ( ! $files ) {
		syl_redirect( $back, 'doc_error' );
	}
	$ids = array();
	foreach ( $files as $file ) {
		$doc = syl_store_document(
			$file,
			array(
				'kind'       => $kind,
				'listing_id' => $listing_id,
				'nda_id'     => $nda_id,
				'user_id'    => $user_id,
				'title'      => 1 === count( $files ) ? $title : '',
			)
		);
		if ( is_wp_error( $doc ) ) {
			syl_form_error( $doc->get_error_message() );
			syl_redirect( $back );
		}
		$ids[] = $doc;
	}

	if ( 'dealroom' === $kind ) {
		$recipients = syl_dealroom_recipients( $listing_id, $nda_id, $user_id );
		syl_event(
			'document_uploaded',
			syl_listing_payload( $listing_id ) + array(
				'nda_id'      => $nda_id,
				'uploaded_by' => syl_user_name( $user_id ),
				'count'       => count( $ids ),
			),
			$recipients ? array(
				array(
					$recipients,
					/* translators: %s: listing ref */
					sprintf( __( 'New document in the deal room for %s', 'settle-y-lyf' ), syl_listing_ref( $listing_id ) ),
					sprintf(
						/* translators: 1: number, 2: link */
						__( "%1\$d new document(s) were added. Open the deal room: %2\$s", 'settle-y-lyf' ),
						count( $ids ),
						esc_url( $nda_id ? syl_dashboard_url( 'dealroom', array( 'nda' => $nda_id ) ) : syl_dashboard_url() )
					),
				),
			) : array()
		);
	}
	syl_redirect( $back, 'doc_uploaded' );
}
add_action( 'admin_post_syl_doc_upload', 'syl_handle_doc_upload' );

/**
 * Delete a document (uploader, seller or staff).
 */
function syl_handle_doc_delete() {
	syl_verify_nonce( 'syl_doc_delete' );
	global $wpdb;
	$doc_id = isset( $_POST['syl_doc_id'] ) ? absint( $_POST['syl_doc_id'] ) : 0;
	$doc    = syl_get_document( $doc_id );
	$user   = get_current_user_id();
	$owner  = $doc && ( (int) $doc->uploaded_by === $user || ( $doc->listing_id && syl_can_manage_listing( $doc->listing_id ) ) || syl_is_staff() || ( ! $doc->listing_id && (int) $doc->user_id === $user ) );
	if ( ! $owner ) {
		syl_redirect( syl_back_url(), 'denied' );
	}
	syl_delete_document( $doc );
	if ( $doc->listing_id ) {
		syl_log_activity( $doc->listing_id, 'doc_deleted', $doc->nda_id, $doc->filename, $doc->id );
	}
	syl_redirect( syl_back_url(), 'doc_deleted' );
}
add_action( 'admin_post_syl_doc_delete', 'syl_handle_doc_delete' );

/**
 * Remove a stored document and its row.
 *
 * @param object $doc Document.
 */
function syl_delete_document( $doc ) {
	global $wpdb;
	$path = syl_private_dir() . basename( $doc->stored_name );
	if ( $doc->stored_name && file_exists( $path ) ) {
		wp_delete_file( $path );
	}
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery
	$wpdb->delete( syl_table( 'docs' ), array( 'id' => $doc->id ) );
}

/**
 * Email addresses of the other people in a deal room.
 *
 * @param int $listing_id Listing ID.
 * @param int $nda_id     Deal room (0 = all signed buyers of the listing).
 * @param int $exclude    User who acted.
 * @return string[]
 */
function syl_dealroom_recipients( $listing_id, $nda_id, $exclude ) {
	$ids    = array();
	$seller = syl_listing_seller( $listing_id );
	$ids[]  = $seller;
	if ( $nda_id ) {
		$nda = syl_get_nda( $nda_id );
		if ( $nda ) {
			$ids[] = (int) $nda->buyer_id;
		}
	} else {
		foreach ( syl_query_ndas( array( 'listing_id' => $listing_id, 'status' => 'signed' ) ) as $row ) {
			$ids[] = (int) $row->buyer_id;
		}
	}
	$emails = array();
	foreach ( array_unique( $ids ) as $id ) {
		if ( $id && $id !== (int) $exclude ) {
			$user = get_userdata( $id );
			if ( $user ) {
				$emails[] = $user->user_email;
			}
		}
	}
	$advisor = syl_user_advisor( $seller );
	if ( $advisor && $advisor !== (int) $exclude ) {
		$emails = array_merge( $emails, syl_staff_emails( $advisor ) );
	}
	return array_values( array_unique( $emails ) );
}

/* -------------------------------------------------------------------------
 * Messages
 * ---------------------------------------------------------------------- */

/**
 * Messages of a deal room.
 *
 * @param int $nda_id NDA ID.
 * @return array
 */
function syl_messages( $nda_id ) {
	global $wpdb;
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery
	return $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . syl_table( 'messages' ) . ' WHERE nda_id = %d ORDER BY id ASC LIMIT 500', $nda_id ) );
}

/**
 * Post a message in a deal room.
 */
function syl_handle_message() {
	syl_verify_nonce( 'syl_message' );
	global $wpdb;
	$nda_id = isset( $_POST['syl_nda_id'] ) ? absint( $_POST['syl_nda_id'] ) : 0;
	$body   = isset( $_POST['syl_body'] ) ? trim( sanitize_textarea_field( wp_unslash( $_POST['syl_body'] ) ) ) : '';
	$nda    = syl_get_nda( $nda_id );
	$role   = syl_dealroom_role( $nda );
	if ( ! $role || 'revoked' === $nda->status ) {
		syl_redirect( syl_back_url(), 'denied' );
	}
	if ( '' === $body ) {
		syl_redirect( syl_back_url() );
	}
	$user_id = get_current_user_id();
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery
	$wpdb->insert(
		syl_table( 'messages' ),
		array(
			'nda_id'     => $nda_id,
			'listing_id' => $nda->listing_id,
			'sender_id'  => $user_id,
			'body'       => mb_substr( $body, 0, 5000 ),
			'created_at' => syl_now(),
		)
	);
	syl_log_activity( $nda->listing_id, 'message', $nda_id, '', (int) $wpdb->insert_id );
	$recipients = syl_dealroom_recipients( $nda->listing_id, $nda_id, $user_id );
	syl_event(
		'message_posted',
		syl_listing_payload( $nda->listing_id ) + array(
			'nda_id'      => $nda_id,
			'sender_role' => $role,
			'sender_name' => 'buyer' === $role ? __( 'Buyer', 'settle-y-lyf' ) : syl_user_name( $user_id ),
			'message'     => $body,
		),
		$recipients ? array(
			array(
				$recipients,
				/* translators: %s: listing ref */
				sprintf( __( 'New message about %s', 'settle-y-lyf' ), syl_listing_ref( $nda->listing_id ) ),
				sprintf(
					/* translators: 1: who, 2: message, 3: link */
					__( "%1\$s wrote:\n\n%2\$s\n\nReply in the deal room: %3\$s", 'settle-y-lyf' ),
					esc_html( syl_dealroom_role_label( $role ) ),
					esc_html( $body ),
					esc_url( syl_dashboard_url( 'dealroom', array( 'nda' => $nda_id ) ) )
				),
			),
		) : array()
	);
	syl_redirect( syl_back_url() . '#syl-messages', 'message_sent' );
}
add_action( 'admin_post_syl_message', 'syl_handle_message' );

/**
 * Label for a deal room role.
 *
 * @param string $role Role.
 * @return string
 */
function syl_dealroom_role_label( $role ) {
	$labels = array(
		'buyer'  => __( 'The buyer', 'settle-y-lyf' ),
		'seller' => __( 'The seller', 'settle-y-lyf' ),
		'staff'  => syl_setting( 'company_name' ),
	);
	return isset( $labels[ $role ] ) ? $labels[ $role ] : $role;
}

/* -------------------------------------------------------------------------
 * Offers
 * ---------------------------------------------------------------------- */

/**
 * Offer statuses.
 *
 * @return array
 */
function syl_offer_statuses() {
	return array(
		'open'      => __( 'Open', 'settle-y-lyf' ),
		'countered' => __( 'Countered', 'settle-y-lyf' ),
		'accepted'  => __( 'Accepted', 'settle-y-lyf' ),
		'rejected'  => __( 'Rejected', 'settle-y-lyf' ),
		'withdrawn' => __( 'Withdrawn', 'settle-y-lyf' ),
	);
}

/**
 * Whether a deal room has an accepted offer.
 *
 * @param int $nda_id Deal room.
 * @return bool
 */
function syl_offer_accepted( $nda_id ) {
	foreach ( syl_offers( $nda_id ) as $offer ) {
		if ( 'accepted' === $offer->status ) {
			return true;
		}
	}
	return false;
}

/**
 * Offers of a deal room (newest first).
 *
 * @param int $nda_id NDA ID.
 * @return array
 */
function syl_offers( $nda_id ) {
	global $wpdb;
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery
	return $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . syl_table( 'offers' ) . ' WHERE nda_id = %d ORDER BY id DESC', $nda_id ) );
}

/**
 * Offers on a listing (all deal rooms).
 *
 * @param int $listing_id Listing ID.
 * @return array
 */
function syl_listing_offers( $listing_id ) {
	global $wpdb;
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery
	return $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . syl_table( 'offers' ) . ' WHERE listing_id = %d ORDER BY id DESC', $listing_id ) );
}

/**
 * Get an offer.
 *
 * @param int $offer_id Offer ID.
 * @return object|null
 */
function syl_get_offer( $offer_id ) {
	global $wpdb;
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery
	return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . syl_table( 'offers' ) . ' WHERE id = %d', $offer_id ) );
}

/**
 * Which side made an offer.
 *
 * @param object $offer Offer.
 * @return string buyer|seller
 */
function syl_offer_side( $offer ) {
	return (int) $offer->created_by === (int) $offer->buyer_id ? 'buyer' : 'seller';
}

/**
 * Make, counter, accept, reject or withdraw an offer.
 */
function syl_handle_offer() {
	syl_verify_nonce( 'syl_offer' );
	global $wpdb;
	$nda_id  = isset( $_POST['syl_nda_id'] ) ? absint( $_POST['syl_nda_id'] ) : 0;
	$action  = isset( $_POST['syl_offer_action'] ) ? sanitize_key( wp_unslash( $_POST['syl_offer_action'] ) ) : 'make';
	$nda     = syl_get_nda( $nda_id );
	$role    = syl_dealroom_role( $nda );
	$back    = syl_back_url();
	$user_id = get_current_user_id();
	if ( ! $role || 'signed' !== $nda->status ) {
		syl_redirect( $back, 'denied' );
	}
	$side = 'buyer' === $role ? 'buyer' : 'seller';

	$offer_id = isset( $_POST['syl_offer_id'] ) ? absint( $_POST['syl_offer_id'] ) : 0;
	$current  = $offer_id ? syl_get_offer( $offer_id ) : null;
	if ( $current && ( (int) $current->nda_id !== $nda_id || 'open' !== $current->status ) ) {
		syl_redirect( $back, 'denied' );
	}

	if ( in_array( $action, array( 'accept', 'reject', 'counter' ), true ) ) {
		// Only the other side can respond to an open offer.
		if ( ! $current || syl_offer_side( $current ) === $side ) {
			syl_redirect( $back, 'denied' );
		}
	}
	if ( 'withdraw' === $action && ( ! $current || syl_offer_side( $current ) !== $side ) ) {
		syl_redirect( $back, 'denied' );
	}
	// Once an offer is accepted (or the business is sold) the room takes no new offers.
	if ( in_array( $action, array( 'make', 'counter' ), true ) && ( syl_offer_accepted( $nda_id ) || 'sold' === syl_sale_status( $nda->listing_id ) ) ) {
		syl_redirect( $back . '#syl-offers', 'offer_closed' );
	}
	if ( 'make' === $action ) {
		if ( 'buyer' !== $side ) {
			syl_redirect( $back, 'denied' );
		}
		// A new buyer offer replaces any open one.
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$wpdb->update(
			syl_table( 'offers' ),
			array(
				'status'       => 'withdrawn',
				'responded_at' => syl_now(),
			),
			array(
				'nda_id' => $nda_id,
				'status' => 'open',
			)
		);
	}

	$event = '';
	if ( in_array( $action, array( 'make', 'counter' ), true ) ) {
		$amount = isset( $_POST['syl_amount'] ) ? (int) preg_replace( '/\D/', '', wp_unslash( $_POST['syl_amount'] ) ) : 0; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- digits only.
		$terms  = isset( $_POST['syl_terms'] ) ? mb_substr( sanitize_textarea_field( wp_unslash( $_POST['syl_terms'] ) ), 0, 3000 ) : '';
		if ( $amount <= 0 ) {
			syl_redirect( $back, 'offer_error' );
		}
		if ( $current ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->update(
				syl_table( 'offers' ),
				array(
					'status'       => 'countered',
					'responded_at' => syl_now(),
				),
				array( 'id' => $current->id )
			);
		}
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$wpdb->insert(
			syl_table( 'offers' ),
			array(
				'nda_id'     => $nda_id,
				'listing_id' => $nda->listing_id,
				'buyer_id'   => $nda->buyer_id,
				'created_by' => $user_id,
				'amount'     => $amount,
				'terms'      => $terms,
				'status'     => 'open',
				'parent_id'  => $current ? (int) $current->id : 0,
				'created_at' => syl_now(),
			)
		);
		$new_id = (int) $wpdb->insert_id;
		syl_log_activity( $nda->listing_id, $current ? 'offer_countered' : 'offer_made', $nda_id, syl_money( $amount ), $new_id );
		$event   = 'offer_made';
		$subject = $current ? __( 'Counter-offer for %s', 'settle-y-lyf' ) : __( 'New offer for %s', 'settle-y-lyf' );
		$detail  = syl_money( $amount ) . ( $terms ? "\n\n" . $terms : '' );
		$notice  = 'offer_sent';
	} else {
		$status = array(
			'accept'   => 'accepted',
			'reject'   => 'rejected',
			'withdraw' => 'withdrawn',
		);
		if ( ! isset( $status[ $action ] ) || ! $current ) {
			syl_redirect( $back, 'denied' );
		}
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$wpdb->update(
			syl_table( 'offers' ),
			array(
				'status'       => $status[ $action ],
				'responded_at' => syl_now(),
			),
			array( 'id' => $current->id )
		);
		syl_log_activity( $nda->listing_id, 'offer_' . $status[ $action ], $nda_id, syl_money( $current->amount ), $current->id );
		if ( 'accept' === $action ) {
			syl_set_sale_status( $nda->listing_id, 'under_offer' );
		}
		$event   = 'accept' === $action ? 'offer_accepted' : 'offer_rejected';
		$subject = array(
			'accept'   => __( 'Offer accepted for %s', 'settle-y-lyf' ),
			'reject'   => __( 'Offer rejected for %s', 'settle-y-lyf' ),
			'withdraw' => __( 'Offer withdrawn for %s', 'settle-y-lyf' ),
		)[ $action ];
		$detail  = syl_money( $current->amount );
		$amount  = (int) $current->amount;
		$notice  = 'offer_updated';
	}

	$recipients = syl_dealroom_recipients( $nda->listing_id, $nda_id, $user_id );
	syl_event(
		$event,
		syl_listing_payload( $nda->listing_id ) + array(
			'nda_id'       => $nda_id,
			'offer_amount' => $amount,
			'offer_action' => $action,
			'by_role'      => $role,
		),
		$recipients ? array(
			array(
				$recipients,
				sprintf( $subject, syl_listing_ref( $nda->listing_id ) ),
				sprintf(
					/* translators: 1: who, 2: details, 3: link */
					__( "%1\$s: %2\$s\n\nOpen the deal room: %3\$s", 'settle-y-lyf' ),
					esc_html( syl_dealroom_role_label( $role ) ),
					esc_html( $detail ),
					esc_url( syl_dashboard_url( 'dealroom', array( 'nda' => $nda_id ) ) )
				),
			),
		) : array()
	);
	syl_redirect( $back . '#syl-offers', $notice );
}
add_action( 'admin_post_syl_offer', 'syl_handle_offer' );

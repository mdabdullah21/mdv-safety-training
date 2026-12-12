<?php
/**
 * Stripe Card & Google Pay Checkout, Verification, Webhook, Fiscal Receipts & Accounting Export
 *
 * @package MDV_Safety_Training
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Server-side price calculation for a course + participant count.
 * Returns WP_Error when the course has no valid price (never silently falls back).
 */
function mdv_calculate_booking_totals( $course_id, $participants ) {
	$raw_price = get_post_meta( $course_id, '_mdv_price', true );
	if ( '' === $raw_price || ! is_numeric( $raw_price ) || floatval( $raw_price ) <= 0 ) {
		return new WP_Error( 'no_price', __( 'This course has no price configured. Please contact us to book.', 'mdv-safety' ) );
	}
	$unit_price = floatval( $raw_price );
	$subtotal   = round( $unit_price * $participants, 2 );
	$vat_rate   = floatval( get_option( 'mdv_vat_rate', 18 ) );
	$vat        = round( $subtotal * ( $vat_rate / 100 ), 2 );
	$total      = round( $subtotal + $vat, 2 );

	return array(
		'unit_price'   => $unit_price,
		'subtotal'     => $subtotal,
		'vat_rate'     => $vat_rate,
		'vat'          => $vat,
		'total'        => $total,
		'total_cents'  => intval( round( $total * 100 ) ),
	);
}

/**
 * Low-level Stripe API call.
 */
function mdv_stripe_request( $method, $path, $body = array() ) {
	$secret_key = get_option( 'mdv_stripe_secret_key', '' );
	$args       = array(
		'method'  => $method,
		'headers' => array( 'Authorization' => 'Bearer ' . $secret_key ),
		'timeout' => 20,
	);
	if ( ! empty( $body ) ) {
		$args['body'] = $body;
	}
	$response = wp_remote_request( 'https://api.stripe.com/v1/' . ltrim( $path, '/' ), $args );
	if ( is_wp_error( $response ) ) {
		return new WP_Error( 'stripe_error', $response->get_error_message() );
	}
	$data = json_decode( wp_remote_retrieve_body( $response ), true );
	if ( ! is_array( $data ) ) {
		return new WP_Error( 'stripe_error', __( 'Unexpected response from Stripe.', 'mdv-safety' ) );
	}
	if ( isset( $data['error'] ) ) {
		return new WP_Error( 'stripe_api_error', $data['error']['message'] ?? 'Stripe error' );
	}
	return $data;
}

/**
 * Create a Stripe PaymentIntent. Booking details are stored in metadata so the
 * webhook can create the booking even if the customer closes the browser.
 */
function mdv_create_stripe_payment_intent( $amount_cents, $currency = 'eur', $metadata = array() ) {
	$secret_key = get_option( 'mdv_stripe_secret_key', '' );
	if ( empty( $secret_key ) ) {
		if ( ! mdv_sandbox_checkout_allowed() ) {
			return new WP_Error( 'payments_unavailable', __( 'Online payments are not configured yet. Please contact us to book.', 'mdv-safety' ) );
		}
		return array(
			'id'            => 'pi_demo_' . wp_generate_password( 20, false ),
			'client_secret' => '',
			'mode'          => 'sandbox',
		);
	}

	$body = array(
		'amount'                                => intval( $amount_cents ),
		'currency'                              => strtolower( $currency ),
		'automatic_payment_methods[enabled]'    => 'true',
	);
	if ( ! empty( $metadata['customer_email'] ) ) {
		$body['receipt_email'] = $metadata['customer_email'];
	}
	foreach ( $metadata as $k => $v ) {
		$body[ 'metadata[' . $k . ']' ] = mb_substr( (string) $v, 0, 480 );
	}

	$data = mdv_stripe_request( 'POST', 'payment_intents', $body );
	if ( is_wp_error( $data ) ) {
		return $data;
	}

	return array(
		'id'            => $data['id'],
		'client_secret' => $data['client_secret'],
		'mode'          => 'live',
	);
}

/**
 * Retrieve a PaymentIntent and confirm it succeeded for the expected amount and course.
 * Returns the intent array on success, WP_Error otherwise.
 */
function mdv_verify_stripe_payment_intent( $intent_id, $expected_cents, $course_id ) {
	$secret_key = get_option( 'mdv_stripe_secret_key', '' );
	if ( empty( $secret_key ) ) {
		if ( mdv_sandbox_checkout_allowed() && 0 === strpos( (string) $intent_id, 'pi_demo_' ) ) {
			return array( 'id' => $intent_id, 'status' => 'succeeded', 'sandbox' => true, 'metadata' => array() );
		}
		return new WP_Error( 'payments_unavailable', __( 'Online payments are not configured yet.', 'mdv-safety' ) );
	}

	if ( empty( $intent_id ) || ! preg_match( '/^pi_[A-Za-z0-9]+$/', $intent_id ) ) {
		return new WP_Error( 'invalid_intent', __( 'Invalid Stripe PaymentIntent ID.', 'mdv-safety' ) );
	}

	$data = mdv_stripe_request( 'GET', 'payment_intents/' . rawurlencode( $intent_id ) );
	if ( is_wp_error( $data ) ) {
		return $data;
	}
	if ( empty( $data['status'] ) || 'succeeded' !== $data['status'] ) {
		return new WP_Error( 'payment_incomplete', __( 'Payment has not been completed in Stripe.', 'mdv-safety' ) );
	}
	if ( intval( $data['amount_received'] ?? 0 ) < intval( $expected_cents ) ) {
		return new WP_Error( 'amount_mismatch', __( 'Paid amount does not match booking total.', 'mdv-safety' ) );
	}
	if ( strtolower( (string) ( $data['currency'] ?? '' ) ) !== strtolower( mdv_get_currency() ) ) {
		return new WP_Error( 'currency_mismatch', __( 'Payment currency does not match.', 'mdv-safety' ) );
	}
	if ( intval( $data['metadata']['course_id'] ?? 0 ) !== intval( $course_id ) ) {
		return new WP_Error( 'course_mismatch', __( 'This payment belongs to a different course.', 'mdv-safety' ) );
	}

	return $data;
}

/**
 * Generate the next sequential fiscal receipt number under a MySQL named lock,
 * so two simultaneous bookings can never get the same or a skipped number.
 */
function mdv_generate_receipt_number() {
	global $wpdb;
	$table = $wpdb->prefix . 'mdv_bookings';
	$lock  = $wpdb->get_var( "SELECT GET_LOCK('mdv_receipt_seq', 10)" );

	wp_cache_delete( 'mdv_receipt_sequence', 'options' );
	$seq = intval( $wpdb->get_var( $wpdb->prepare( "SELECT option_value FROM {$wpdb->options} WHERE option_name = %s", 'mdv_receipt_sequence' ) ) );
	if ( ! $seq ) {
		$seq = 1000;
	}
	do {
		$seq++;
		$candidate = 'MDV-' . wp_date( 'Y' ) . '-' . str_pad( (string) $seq, 5, '0', STR_PAD_LEFT );
		$exists    = $wpdb->get_var( $wpdb->prepare( "SELECT id FROM $table WHERE receipt_number = %s", $candidate ) );
	} while ( $exists );
	update_option( 'mdv_receipt_sequence', $seq, false );

	if ( '1' === (string) $lock ) {
		$wpdb->query( "SELECT RELEASE_LOCK('mdv_receipt_seq')" );
	}
	return $candidate;
}

/**
 * Decrement the seat count of the booked session (face-to-face / live online).
 */
function mdv_decrement_session_seats( $course_id, $session_label, $participants ) {
	$sessions = get_post_meta( $course_id, '_mdv_sessions', true );
	if ( ! is_array( $sessions ) || '' === $session_label ) {
		return;
	}
	foreach ( $sessions as $i => $s ) {
		if ( mdv_session_label( $s ) === $session_label ) {
			$sessions[ $i ]['seats'] = max( 0, intval( $s['seats'] ?? 0 ) - intval( $participants ) );
			update_post_meta( $course_id, '_mdv_sessions', $sessions );
			return;
		}
	}
}

/**
 * Canonical label for a session (shared by template, validation and seat tracking).
 */
function mdv_session_label( $session ) {
	$time = $session['time'] ?? '';
	return trim( ( $session['date'] ?? '' ) . ( $time ? ' ' . $time : '' ) . ' | ' . ( $session['location'] ?? '' ) );
}

/**
 * Validate that a session exists and has enough seats. Returns true or WP_Error.
 */
function mdv_validate_session( $course_id, $session_label, $participants ) {
	$format = get_post_meta( $course_id, '_mdv_format', true ) ?: 'face_to_face';
	if ( 'pre_recorded' === $format ) {
		return true;
	}
	$sessions = get_post_meta( $course_id, '_mdv_sessions', true );
	if ( ! is_array( $sessions ) || empty( $sessions ) ) {
		return true; // Course sells without fixed sessions.
	}
	foreach ( $sessions as $s ) {
		if ( mdv_session_label( $s ) === $session_label ) {
			if ( intval( $s['seats'] ?? 0 ) < intval( $participants ) ) {
				return new WP_Error( 'sold_out', __( 'Not enough seats left in this session. Please pick another date.', 'mdv-safety' ) );
			}
			return true;
		}
	}
	return new WP_Error( 'invalid_session', __( 'Please select a valid session date.', 'mdv-safety' ) );
}

/**
 * Create the booking + fiscal receipt for a verified PaymentIntent.
 * Idempotent: the same intent can only ever produce one booking.
 *
 * @return array|WP_Error Booking row (ARRAY_A).
 */
function mdv_finalize_booking( $args ) {
	global $wpdb;
	$table = $wpdb->prefix . 'mdv_bookings';

	$intent_id = (string) $args['intent_id'];
	$lock_name = 'mdv_bk_' . md5( $intent_id );
	$lock      = $wpdb->get_var( $wpdb->prepare( 'SELECT GET_LOCK(%s, 10)', $lock_name ) );

	$existing = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $table WHERE stripe_intent_id = %s", $intent_id ), ARRAY_A );
	if ( $existing ) {
		if ( '1' === (string) $lock ) {
			$wpdb->query( $wpdb->prepare( 'SELECT RELEASE_LOCK(%s)', $lock_name ) );
		}
		$existing['_already_existed'] = true;
		return $existing;
	}

	$course_id     = intval( $args['course_id'] );
	$participants  = intval( $args['participants'] );
	$course_format = get_post_meta( $course_id, '_mdv_format', true ) ?: 'face_to_face';
	$access_link   = 'pre_recorded' === $course_format ? get_permalink( $course_id ) : ( get_post_meta( $course_id, '_mdv_meeting_url', true ) ?: get_permalink( $course_id ) );
	$receipt_no    = mdv_generate_receipt_number();

	$row = array(
		'receipt_number'   => $receipt_no,
		'course_id'        => $course_id,
		'course_title'     => get_the_title( $course_id ) ?: 'Safety Course',
		'course_format'    => $course_format,
		'session_label'    => (string) $args['session_label'],
		'participants'     => $participants,
		'user_id'          => intval( $args['user_id'] ),
		'customer_name'    => (string) $args['customer_name'],
		'customer_email'   => (string) $args['customer_email'],
		'payment_method'   => (string) $args['payment_method'],
		'stripe_intent_id' => $intent_id,
		'subtotal'         => $args['subtotal'],
		'vat_amount'       => $args['vat'],
		'total_amount'     => $args['total'],
		'currency'         => mdv_get_currency(),
		'status'           => 'paid',
		'access_link'      => $access_link,
	);
	$ok = $wpdb->insert( $table, $row );

	if ( '1' === (string) $lock ) {
		$wpdb->query( $wpdb->prepare( 'SELECT RELEASE_LOCK(%s)', $lock_name ) );
	}

	if ( ! $ok ) {
		// Unique key on stripe_intent_id caught a race: return the winning row.
		$existing = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $table WHERE stripe_intent_id = %s", $intent_id ), ARRAY_A );
		if ( $existing ) {
			$existing['_already_existed'] = true;
			return $existing;
		}
		return new WP_Error( 'db_error', __( 'Could not save the booking. Please contact us with your payment reference.', 'mdv-safety' ) );
	}

	mdv_decrement_session_seats( $course_id, $row['session_label'], $participants );
	mdv_send_booking_email( $row );

	$row['created_at'] = current_time( 'mysql' );
	return $row;
}

function mdv_send_booking_email( $row ) {
	$sym     = mdv_currency_symbol();
	$subject = sprintf( __( 'Fiscal Receipt %s & Course Booking Confirmed', 'mdv-safety' ), $row['receipt_number'] );
	$message = sprintf(
		"Dear %s,\n\nThank you for booking %s (%d participant(s)).\nSession: %s\nFiscal Receipt: %s\nSubtotal: %s%.2f\nVAT: %s%.2f\nTotal Paid: %s%.2f\n\nCourse / Session Link:\n%s\n\nRegards,\n%s\nVAT No. %s",
		$row['customer_name'],
		$row['course_title'],
		$row['participants'],
		$row['session_label'] ?: '-',
		$row['receipt_number'],
		$sym,
		$row['subtotal'],
		$sym,
		$row['vat_amount'],
		$sym,
		$row['total_amount'],
		$row['access_link'],
		get_option( 'mdv_company_legal_name', 'I&G Training Academy' ),
		get_option( 'mdv_company_vat', '' )
	);
	wp_mail( $row['customer_email'], $subject, $message );
}

/**
 * Stripe webhook: creates the booking when payment succeeds, even if the
 * customer closed the tab before the browser confirmation ran.
 * Endpoint: /wp-json/mdv/v1/stripe/webhook  (event: payment_intent.succeeded)
 */
add_action( 'rest_api_init', function() {
	register_rest_route( 'mdv/v1', '/stripe/webhook', array(
		'methods'             => 'POST',
		'callback'            => 'mdv_rest_stripe_webhook',
		'permission_callback' => '__return_true',
	) );
} );

function mdv_verify_stripe_signature( $payload, $sig_header, $secret, $tolerance = 300 ) {
	if ( empty( $secret ) || empty( $sig_header ) ) {
		return false;
	}
	$timestamp  = 0;
	$signatures = array();
	foreach ( explode( ',', $sig_header ) as $part ) {
		$kv = explode( '=', trim( $part ), 2 );
		if ( 2 !== count( $kv ) ) {
			continue;
		}
		if ( 't' === $kv[0] ) {
			$timestamp = intval( $kv[1] );
		} elseif ( 'v1' === $kv[0] ) {
			$signatures[] = $kv[1];
		}
	}
	if ( ! $timestamp || abs( time() - $timestamp ) > $tolerance ) {
		return false;
	}
	$expected = hash_hmac( 'sha256', $timestamp . '.' . $payload, $secret );
	foreach ( $signatures as $sig ) {
		if ( hash_equals( $expected, $sig ) ) {
			return true;
		}
	}
	return false;
}

function mdv_rest_stripe_webhook( WP_REST_Request $req ) {
	$payload = $req->get_body();
	$secret  = get_option( 'mdv_stripe_webhook_secret', '' );
	if ( ! mdv_verify_stripe_signature( $payload, $req->get_header( 'stripe-signature' ), $secret ) ) {
		return new WP_REST_Response( array( 'error' => 'Invalid signature' ), 400 );
	}

	$event = json_decode( $payload, true );
	if ( ( $event['type'] ?? '' ) !== 'payment_intent.succeeded' ) {
		return rest_ensure_response( array( 'received' => true ) );
	}

	$intent = $event['data']['object'] ?? array();
	$meta   = $intent['metadata'] ?? array();
	if ( empty( $meta['course_id'] ) || empty( $meta['customer_email'] ) ) {
		return rest_ensure_response( array( 'received' => true, 'skipped' => 'not an mdv booking' ) );
	}

	$course_id    = intval( $meta['course_id'] );
	$participants = max( 1, min( 50, intval( $meta['participants'] ?? 1 ) ) );
	$totals       = mdv_calculate_booking_totals( $course_id, $participants );
	if ( is_wp_error( $totals ) ) {
		return rest_ensure_response( array( 'received' => true, 'error' => $totals->get_error_message() ) );
	}
	// Record what Stripe actually charged, so the ledger always reconciles.
	$charged = round( intval( $intent['amount_received'] ?? 0 ) / 100, 2 );

	$booking = mdv_finalize_booking( array(
		'intent_id'      => sanitize_text_field( $intent['id'] ?? '' ),
		'course_id'      => $course_id,
		'participants'   => $participants,
		'session_label'  => sanitize_text_field( $meta['session_label'] ?? '' ),
		'user_id'        => intval( $meta['user_id'] ?? 0 ),
		'customer_name'  => sanitize_text_field( $meta['customer_name'] ?? '' ),
		'customer_email' => sanitize_email( $meta['customer_email'] ),
		'payment_method' => sanitize_text_field( $meta['payment_method'] ?? 'stripe_card' ),
		'subtotal'       => $totals['subtotal'],
		'vat'            => $totals['vat'],
		'total'          => $charged > 0 ? $charged : $totals['total'],
	) );

	return rest_ensure_response( array( 'received' => true, 'ok' => ! is_wp_error( $booking ) ) );
}

/**
 * Neutralize spreadsheet formula injection characters in CSV exports.
 */
function mdv_csv_safe_cell( $value ) {
	$str = (string) $value;
	if ( '' !== $str && in_array( $str[0], array( '=', '+', '-', '@', "\t", "\r" ), true ) ) {
		return "'" . $str;
	}
	return $str;
}

/**
 * Export Accounting & Stripe Reconciliation CSV from WP Admin
 */
function mdv_handle_accounting_csv_export() {
	if ( ! isset( $_GET['mdv_export_csv'] ) || ! current_user_can( 'manage_options' ) ) {
		return;
	}
	check_admin_referer( 'mdv_export_accounting' );

	global $wpdb;
	$table = $wpdb->prefix . 'mdv_bookings';
	$rows  = $wpdb->get_results( "SELECT * FROM $table ORDER BY created_at DESC", ARRAY_A );

	header( 'Content-Type: text/csv; charset=utf-8' );
	header( 'Content-Disposition: attachment; filename="mdv-accounting-ledger-' . wp_date( 'Y-m-d' ) . '.csv"' );
	$output = fopen( 'php://output', 'w' );
	fputcsv( $output, array( 'Receipt No', 'Date', 'Course', 'Format', 'Session', 'Participants', 'Customer', 'Email', 'Method', 'Stripe Intent', 'Currency', 'Subtotal', 'VAT', 'Total', 'Status' ) );
	foreach ( $rows as $row ) {
		fputcsv( $output, array(
			mdv_csv_safe_cell( $row['receipt_number'] ),
			mdv_csv_safe_cell( $row['created_at'] ),
			mdv_csv_safe_cell( $row['course_title'] ),
			mdv_csv_safe_cell( $row['course_format'] ),
			mdv_csv_safe_cell( $row['session_label'] ),
			intval( $row['participants'] ?? 1 ),
			mdv_csv_safe_cell( $row['customer_name'] ),
			mdv_csv_safe_cell( $row['customer_email'] ),
			mdv_csv_safe_cell( $row['payment_method'] ),
			mdv_csv_safe_cell( $row['stripe_intent_id'] ),
			mdv_csv_safe_cell( $row['currency'] ?? 'EUR' ),
			mdv_csv_safe_cell( $row['subtotal'] ),
			mdv_csv_safe_cell( $row['vat_amount'] ),
			mdv_csv_safe_cell( $row['total_amount'] ),
			mdv_csv_safe_cell( $row['status'] ),
		) );
	}
	fclose( $output );
	exit;
}
add_action( 'admin_init', 'mdv_handle_accounting_csv_export' );

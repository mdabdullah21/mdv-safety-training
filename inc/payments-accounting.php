<?php
/**
 * Stripe Card & Google Pay Checkout, Verification, Fiscal Receipts & Accounting Export
 *
 * @package MDV_Safety_Training
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Create a Stripe PaymentIntent via WordPress HTTP API.
 */
function mdv_create_stripe_payment_intent( $amount_cents, $currency = 'eur', $metadata = array() ) {
	$secret_key = get_option( 'mdv_stripe_secret_key', '' );
	if ( empty( $secret_key ) ) {
		return array(
			'id'            => 'pi_demo_' . wp_generate_password( 16, false ),
			'client_secret' => 'demo_secret',
			'mode'          => 'sandbox',
		);
	}

	$body = array(
		'amount'                    => intval( $amount_cents ),
		'currency'                  => strtolower( $currency ),
		'automatic_payment_methods' => array( 'enabled' => 'true' ),
	);
	foreach ( $metadata as $k => $v ) {
		$body[ 'metadata[' . $k . ']' ] = $v;
	}

	$response = wp_remote_post( 'https://api.stripe.com/v1/payment_intents', array(
		'headers' => array(
			'Authorization' => 'Bearer ' . $secret_key,
			'Content-Type'  => 'application/x-www-form-urlencoded',
		),
		'body'    => $body,
		'timeout' => 20,
	) );

	if ( is_wp_error( $response ) ) {
		return new WP_Error( 'stripe_error', $response->get_error_message() );
	}

	$data = json_decode( wp_remote_retrieve_body( $response ), true );
	if ( isset( $data['error'] ) ) {
		return new WP_Error( 'stripe_api_error', $data['error']['message'] ?? 'Stripe error' );
	}

	return array(
		'id'            => $data['id'],
		'client_secret' => $data['client_secret'],
		'mode'          => 'live',
	);
}

/**
 * Verify Stripe PaymentIntent server-side before confirming a booking.
 */
function mdv_verify_stripe_payment_intent( $intent_id, $expected_cents ) {
	$secret_key = get_option( 'mdv_stripe_secret_key', '' );
	if ( empty( $secret_key ) ) {
		// Sandbox mode when no Stripe key is configured in WP Admin.
		return strpos( (string) $intent_id, 'pi_demo_' ) === 0;
	}

	if ( empty( $intent_id ) || strpos( $intent_id, 'pi_' ) !== 0 ) {
		return new WP_Error( 'invalid_intent', __( 'Invalid Stripe PaymentIntent ID.', 'mdv-safety' ) );
	}

	$response = wp_remote_get( 'https://api.stripe.com/v1/payment_intents/' . rawurlencode( $intent_id ), array(
		'headers' => array( 'Authorization' => 'Bearer ' . $secret_key ),
		'timeout' => 20,
	) );

	if ( is_wp_error( $response ) ) {
		return new WP_Error( 'stripe_verify_error', $response->get_error_message() );
	}

	$data = json_decode( wp_remote_retrieve_body( $response ), true );
	if ( empty( $data['status'] ) || 'succeeded' !== $data['status'] ) {
		return new WP_Error( 'payment_incomplete', __( 'Payment has not been completed in Stripe.', 'mdv-safety' ) );
	}

	if ( intval( $data['amount_received'] ?? 0 ) < intval( $expected_cents ) ) {
		return new WP_Error( 'amount_mismatch', __( 'Paid amount does not match booking total.', 'mdv-safety' ) );
	}

	return true;
}

/**
 * Generate sequential Fiscal Receipt Number
 */
function mdv_generate_receipt_number() {
	global $wpdb;
	$table = $wpdb->prefix . 'mdv_bookings';
	$seq   = intval( get_option( 'mdv_receipt_sequence', 1000 ) );
	do {
		$seq++;
		$candidate = 'MDV-' . wp_date( 'Y' ) . '-' . str_pad( (string) $seq, 5, '0', STR_PAD_LEFT );
		$exists    = $wpdb->get_var( $wpdb->prepare( "SELECT id FROM $table WHERE receipt_number = %s", $candidate ) );
	} while ( $exists );

	update_option( 'mdv_receipt_sequence', $seq );
	return $candidate;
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
	fputcsv( $output, array( 'Receipt No', 'Date', 'Course', 'Format', 'Session', 'Participants', 'Customer', 'Email', 'Method', 'Stripe Intent', 'Subtotal (EUR)', 'VAT (EUR)', 'Total (EUR)', 'Status' ) );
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

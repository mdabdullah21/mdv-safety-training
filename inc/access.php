<?php
/**
 * Shared helpers: course access control, client IP, rate limiting, currency formatting.
 *
 * @package MDV_Safety_Training
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Allowed currencies and their symbols.
 */
function mdv_allowed_currencies() {
	return array(
		'EUR' => '€',
		'GBP' => '£',
		'USD' => '$',
	);
}

function mdv_get_currency() {
	$cur = strtoupper( (string) get_option( 'mdv_currency', 'EUR' ) );
	return array_key_exists( $cur, mdv_allowed_currencies() ) ? $cur : 'EUR';
}

function mdv_currency_symbol() {
	$map = mdv_allowed_currencies();
	return $map[ mdv_get_currency() ];
}

/**
 * Client IP. Only trusts proxy headers when the site owner opts in
 * (define MDV_TRUST_PROXY_HEADERS true in wp-config.php when behind Cloudflare / a load balancer).
 */
function mdv_client_ip() {
	if ( defined( 'MDV_TRUST_PROXY_HEADERS' ) && MDV_TRUST_PROXY_HEADERS ) {
		foreach ( array( 'HTTP_CF_CONNECTING_IP', 'HTTP_X_FORWARDED_FOR', 'HTTP_X_REAL_IP' ) as $h ) {
			if ( ! empty( $_SERVER[ $h ] ) ) {
				$ip = trim( explode( ',', sanitize_text_field( wp_unslash( $_SERVER[ $h ] ) ) )[0] );
				if ( filter_var( $ip, FILTER_VALIDATE_IP ) ) {
					return $ip;
				}
			}
		}
	}
	$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
	return filter_var( $ip, FILTER_VALIDATE_IP ) ? $ip : 'unknown';
}

/**
 * Simple fixed-window rate limiter. Returns true when the request is allowed.
 */
function mdv_rate_limit( $bucket, $max, $window_seconds ) {
	$key   = 'mdv_rl_' . $bucket . '_' . md5( mdv_client_ip() );
	$count = intval( get_transient( $key ) );
	if ( $count >= $max ) {
		return false;
	}
	set_transient( $key, $count + 1, $window_seconds );
	return true;
}

/**
 * Parse "mm:ss" / "hh:mm:ss" / "12 min" into seconds.
 */
function mdv_parse_duration_seconds( $duration ) {
	$duration = trim( (string) $duration );
	if ( preg_match( '/^(\d+):(\d{1,2})(?::(\d{1,2}))?$/', $duration, $m ) ) {
		return isset( $m[3] ) && '' !== $m[3]
			? intval( $m[1] ) * 3600 + intval( $m[2] ) * 60 + intval( $m[3] )
			: intval( $m[1] ) * 60 + intval( $m[2] );
	}
	if ( preg_match( '/(\d+)\s*min/i', $duration, $m ) ) {
		return intval( $m[1] ) * 60;
	}
	return 0;
}

/**
 * Whether a user may access a paid course's lessons and quiz.
 * Access = admin/editor, a paid booking (by user ID or account email),
 * or a course assigned by the user's Business Manager.
 */
function mdv_user_has_course_access( $course_id, $user_id = 0 ) {
	$course_id = intval( $course_id );
	$user_id   = $user_id ? intval( $user_id ) : get_current_user_id();
	if ( ! $course_id || ! $user_id ) {
		return false;
	}
	if ( user_can( $user_id, 'edit_post', $course_id ) ) {
		return true;
	}

	$assigned = get_user_meta( $user_id, 'mdv_assigned_courses', true );
	if ( is_array( $assigned ) && in_array( $course_id, array_map( 'intval', $assigned ), true ) ) {
		return true;
	}

	$user = get_userdata( $user_id );
	if ( ! $user ) {
		return false;
	}

	global $wpdb;
	$table = $wpdb->prefix . 'mdv_bookings';
	$found = $wpdb->get_var( $wpdb->prepare(
		"SELECT id FROM $table WHERE course_id = %d AND status = 'paid' AND ( user_id = %d OR customer_email = %s ) LIMIT 1",
		$course_id,
		$user_id,
		$user->user_email
	) );

	return (bool) apply_filters( 'mdv_user_has_course_access', ! empty( $found ), $course_id, $user_id );
}

/**
 * Whether the current visitor is allowed to use sandbox (no-Stripe-key) checkout.
 * Sandbox bookings are only allowed for administrators, or when WP_DEBUG is on,
 * so a live site without a Stripe key can never hand out free "paid" bookings.
 */
function mdv_sandbox_checkout_allowed() {
	return current_user_can( 'manage_options' ) || ( defined( 'WP_DEBUG' ) && WP_DEBUG );
}

<?php
/**
 * WordPress REST API Endpoints (mdv/v1) for Booking, Stripe, Progress, Quiz, B2B, Contact & AI Chat
 *
 * @package MDV_Safety_Training
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function mdv_current_user_can_manage_business() {
	if ( ! is_user_logged_in() ) {
		return false;
	}
	if ( current_user_can( 'manage_options' ) ) {
		return true;
	}
	$user = wp_get_current_user();
	return in_array( 'mdv_business_manager', (array) $user->roles, true );
}

add_action( 'rest_api_init', function() {
	register_rest_route( 'mdv/v1', '/booking/intent', array(
		'methods'             => 'POST',
		'callback'            => 'mdv_rest_create_booking_intent',
		'permission_callback' => '__return_true',
	) );

	register_rest_route( 'mdv/v1', '/booking/confirm', array(
		'methods'             => 'POST',
		'callback'            => 'mdv_rest_confirm_booking',
		'permission_callback' => '__return_true',
	) );

	register_rest_route( 'mdv/v1', '/progress', array(
		'methods'             => 'POST',
		'callback'            => 'mdv_rest_update_progress',
		'permission_callback' => '__return_true',
	) );

	register_rest_route( 'mdv/v1', '/quiz/submit', array(
		'methods'             => 'POST',
		'callback'            => 'mdv_rest_submit_quiz',
		'permission_callback' => '__return_true',
	) );

	register_rest_route( 'mdv/v1', '/subscribe', array(
		'methods'             => 'POST',
		'callback'            => 'mdv_rest_subscribe',
		'permission_callback' => '__return_true',
	) );

	register_rest_route( 'mdv/v1', '/contact', array(
		'methods'             => 'POST',
		'callback'            => 'mdv_rest_contact',
		'permission_callback' => '__return_true',
	) );

	register_rest_route( 'mdv/v1', '/business/register', array(
		'methods'             => 'POST',
		'callback'            => 'mdv_rest_register_company',
		'permission_callback' => '__return_true',
	) );

	register_rest_route( 'mdv/v1', '/auth/register', array(
		'methods'             => 'POST',
		'callback'            => 'mdv_rest_register_student',
		'permission_callback' => '__return_true',
	) );

	register_rest_route( 'mdv/v1', '/business/employee', array(
		'methods'             => 'POST',
		'callback'            => 'mdv_rest_add_employee',
		'permission_callback' => 'mdv_current_user_can_manage_business',
	) );

	register_rest_route( 'mdv/v1', '/business/assign', array(
		'methods'             => 'POST',
		'callback'            => 'mdv_rest_assign_course',
		'permission_callback' => 'mdv_current_user_can_manage_business',
	) );

	register_rest_route( 'mdv/v1', '/ai-chat', array(
		'methods'             => 'POST',
		'callback'            => 'mdv_rest_ai_chat',
		'permission_callback' => '__return_true',
	) );
} );

function mdv_rest_create_booking_intent( WP_REST_Request $req ) {
	$course_id    = intval( $req->get_param( 'course_id' ) );
	$participants = max( 1, min( 50, intval( $req->get_param( 'participants' ) ?: 1 ) ) );
	$course       = get_post( $course_id );
	if ( ! $course || 'hs_course' !== $course->post_type || 'publish' !== $course->post_status ) {
		return new WP_REST_Response( array( 'error' => 'Invalid course.' ), 400 );
	}

	$unit_price = floatval( get_post_meta( $course_id, '_mdv_price', true ) ?: 95 );
	$subtotal   = round( $unit_price * $participants, 2 );
	$vat_rate   = floatval( get_option( 'mdv_vat_rate', 18 ) );
	$vat        = round( $subtotal * ( $vat_rate / 100 ), 2 );
	$total      = round( $subtotal + $vat, 2 );

	$intent = mdv_create_stripe_payment_intent( intval( round( $total * 100 ) ), get_option( 'mdv_currency', 'eur' ), array(
		'course_id'    => $course_id,
		'participants' => $participants,
	) );
	if ( is_wp_error( $intent ) ) {
		return new WP_REST_Response( array( 'error' => $intent->get_error_message() ), 400 );
	}

	return rest_ensure_response( array(
		'intent_id'     => $intent['id'],
		'client_secret' => $intent['client_secret'],
		'mode'          => $intent['mode'],
		'participants'  => $participants,
		'subtotal'      => $subtotal,
		'vat'           => $vat,
		'total'         => $total,
	) );
}

function mdv_rest_confirm_booking( WP_REST_Request $req ) {
	global $wpdb;
	$course_id      = intval( $req->get_param( 'course_id' ) );
	$participants   = max( 1, min( 50, intval( $req->get_param( 'participants' ) ?: 1 ) ) );
	$customer_name  = sanitize_text_field( (string) $req->get_param( 'customer_name' ) );
	$customer_email = sanitize_email( (string) $req->get_param( 'customer_email' ) );
	$session_label  = sanitize_text_field( (string) $req->get_param( 'session_label' ) );
	$payment_method = sanitize_text_field( (string) $req->get_param( 'payment_method' ) ) ?: 'stripe_card';
	$intent_id      = sanitize_text_field( (string) $req->get_param( 'intent_id' ) );

	$course = get_post( $course_id );
	if ( ! $course || 'hs_course' !== $course->post_type || 'publish' !== $course->post_status ) {
		return new WP_REST_Response( array( 'error' => 'Invalid course selected.' ), 400 );
	}

	if ( empty( $customer_name ) || ! is_email( $customer_email ) ) {
		return new WP_REST_Response( array( 'error' => 'Valid name and email are required.' ), 400 );
	}

	$course_title  = get_the_title( $course_id ) ?: 'Safety Course';
	$course_format = get_post_meta( $course_id, '_mdv_format', true ) ?: 'face_to_face';
	$unit_price    = floatval( get_post_meta( $course_id, '_mdv_price', true ) ?: 95 );
	$subtotal      = round( $unit_price * $participants, 2 );
	$vat_rate      = floatval( get_option( 'mdv_vat_rate', 18 ) );
	$vat           = round( $subtotal * ( $vat_rate / 100 ), 2 );
	$total         = round( $subtotal + $vat, 2 );

	$verified = mdv_verify_stripe_payment_intent( $intent_id, intval( round( $total * 100 ) ) );
	if ( is_wp_error( $verified ) ) {
		return new WP_REST_Response( array( 'error' => $verified->get_error_message() ), 402 );
	}
	if ( true !== $verified ) {
		return new WP_REST_Response( array( 'error' => 'Payment verification failed.' ), 402 );
	}

	$receipt_no  = mdv_generate_receipt_number();
	$access_link = 'pre_recorded' === $course_format ? get_permalink( $course_id ) : ( get_post_meta( $course_id, '_mdv_meeting_url', true ) ?: get_permalink( $course_id ) );

	$wpdb->insert(
		$wpdb->prefix . 'mdv_bookings',
		array(
			'receipt_number'   => $receipt_no,
			'course_id'        => $course_id,
			'course_title'     => $course_title,
			'course_format'    => $course_format,
			'session_label'    => $session_label,
			'participants'     => $participants,
			'user_id'          => get_current_user_id(),
			'customer_name'    => $customer_name,
			'customer_email'   => $customer_email,
			'payment_method'   => $payment_method,
			'stripe_intent_id' => $intent_id,
			'subtotal'         => $subtotal,
			'vat_amount'       => $vat,
			'total_amount'     => $total,
			'status'           => 'paid',
			'access_link'      => $access_link,
		)
	);

	$subject = sprintf( __( 'Fiscal Receipt %s & Course Booking Confirmed', 'mdv-safety' ), $receipt_no );
	$message = sprintf(
		"Dear %s,\n\nThank you for booking %s (%d participant(s)).\nSession: %s\nFiscal Receipt: %s\nSubtotal: EUR %.2f\nVAT: EUR %.2f\nTotal Paid: EUR %.2f\n\nCourse / Session Link:\n%s\n\nRegards,\n%s",
		$customer_name,
		$course_title,
		$participants,
		$session_label,
		$receipt_no,
		$subtotal,
		$vat,
		$total,
		$access_link,
		get_option( 'mdv_company_legal_name', 'I&G Training Academy' )
	);
	wp_mail( $customer_email, $subject, $message );

	return rest_ensure_response( array(
		'success'        => true,
		'receipt_number' => $receipt_no,
		'course_title'   => $course_title,
		'session_label'  => $session_label,
		'participants'   => $participants,
		'subtotal'       => $subtotal,
		'vat'            => $vat,
		'total'          => $total,
		'access_link'    => esc_url_raw( $access_link ),
		'company_name'   => get_option( 'mdv_company_legal_name', 'I&G Training Academy' ),
		'company_vat'    => get_option( 'mdv_company_vat', 'MT-28491022' ),
		'date'           => current_time( 'Y-m-d H:i' ),
	) );
}

function mdv_rest_update_progress( WP_REST_Request $req ) {
	$course_id = intval( $req->get_param( 'course_id' ) );
	$lessons   = get_post_meta( $course_id, '_mdv_lessons', true ) ?: array();
	if ( empty( $lessons ) ) {
		return new WP_REST_Response( array( 'error' => 'Course has no modules.' ), 400 );
	}

	$valid_ids = array_map( function( $l ) { return (string) ( $l['id'] ?? '' ); }, $lessons );
	$completed = $req->get_param( 'completed_lessons' );
	$completed = is_array( $completed ) ? array_values( array_unique( array_intersect( array_map( 'sanitize_text_field', $completed ), $valid_ids ) ) ) : array();
	$total     = max( 1, count( $lessons ) );
	$percent   = min( 100, intval( round( ( count( $completed ) / $total ) * 100 ) ) );

	$user_id = get_current_user_id();
	if ( $user_id ) {
		global $wpdb;
		$table    = $wpdb->prefix . 'mdv_progress';
		$existing = $wpdb->get_var( $wpdb->prepare( "SELECT id FROM $table WHERE user_id = %d AND course_id = %d", $user_id, $course_id ) );
		$data     = array(
			'user_id'           => $user_id,
			'course_id'         => $course_id,
			'completed_lessons' => wp_json_encode( $completed ),
			'progress_percent'  => $percent,
		);
		if ( $existing ) {
			$wpdb->update( $table, $data, array( 'id' => $existing ) );
		} else {
			$wpdb->insert( $table, $data );
		}
	}

	return rest_ensure_response( array(
		'progress_percent' => $percent,
		'quiz_unlocked'    => $percent >= 100,
	) );
}

function mdv_rest_submit_quiz( WP_REST_Request $req ) {
	$course_id = intval( $req->get_param( 'course_id' ) );
	$answers   = $req->get_param( 'answers' );
	$quiz      = get_post_meta( $course_id, '_mdv_quiz', true ) ?: array();
	if ( empty( $quiz ) ) {
		return new WP_REST_Response( array( 'error' => 'No quiz configured for this course.' ), 400 );
	}

	$user_id = get_current_user_id();
	if ( $user_id ) {
		global $wpdb;
		$table    = $wpdb->prefix . 'mdv_progress';
		$progress = $wpdb->get_row( $wpdb->prepare( "SELECT id, progress_percent FROM $table WHERE user_id = %d AND course_id = %d", $user_id, $course_id ), ARRAY_A );
		if ( ! $progress || intval( $progress['progress_percent'] ) < 100 ) {
			return new WP_REST_Response( array( 'error' => 'Complete all video modules before submitting the quiz.' ), 403 );
		}
	}

	$correct_count = 0;
	foreach ( $quiz as $idx => $q ) {
		if ( isset( $answers[ $idx ] ) && intval( $answers[ $idx ] ) === intval( $q['correct'] ) ) {
			$correct_count++;
		}
	}
	$total  = max( 1, count( $quiz ) );
	$score  = intval( round( ( $correct_count / $total ) * 100 ) );
	$passed = $score >= 70 ? 1 : 0;
	$cert   = $passed ? 'CERT-' . strtoupper( substr( wp_hash( $course_id . '-' . $user_id . '-' . time() ), 0, 8 ) ) : '';

	if ( $user_id ) {
		global $wpdb;
		$table = $wpdb->prefix . 'mdv_progress';
		$wpdb->update(
			$table,
			array(
				'quiz_score'       => $score,
				'quiz_passed'      => $passed,
				'certificate_code' => $cert,
			),
			array(
				'user_id'   => $user_id,
				'course_id' => $course_id,
			)
		);
	}

	return rest_ensure_response( array(
		'score'            => $score,
		'passed'           => (bool) $passed,
		'certificate_code' => $cert,
	) );
}

function mdv_rest_subscribe( WP_REST_Request $req ) {
	global $wpdb;
	$email = sanitize_email( (string) $req->get_param( 'email' ) );
	if ( ! is_email( $email ) ) {
		return new WP_REST_Response( array( 'error' => 'Please enter a valid email address.' ), 400 );
	}
	$wpdb->replace( $wpdb->prefix . 'mdv_subscribers', array( 'email' => $email ) );
	return rest_ensure_response( array( 'success' => true, 'message' => __( 'Subscribed to live course updates.', 'mdv-safety' ) ) );
}

function mdv_rest_contact( WP_REST_Request $req ) {
	$name    = sanitize_text_field( (string) $req->get_param( 'name' ) );
	$email   = sanitize_email( (string) $req->get_param( 'email' ) );
	$phone   = sanitize_text_field( (string) $req->get_param( 'phone' ) );
	$type    = sanitize_text_field( (string) $req->get_param( 'enquiry_type' ) );
	$message = sanitize_textarea_field( (string) $req->get_param( 'message' ) );

	if ( empty( $name ) || ! is_email( $email ) || empty( $message ) ) {
		return new WP_REST_Response( array( 'error' => __( 'Please fill in your name, valid email, and message.', 'mdv-safety' ) ), 400 );
	}

	$to      = get_option( 'admin_email' );
	$subject = sprintf( '[I&G Enquiry] %s — %s', $type ?: 'General', $name );
	$body    = "Name: $name\nEmail: $email\nPhone: $phone\nType: $type\n\nMessage:\n$message\n";
	wp_mail( $to, $subject, $body, array( 'Reply-To: ' . $name . ' <' . $email . '>' ) );

	return rest_ensure_response( array(
		'success' => true,
		'message' => __( "Thanks! We've received your enquiry and will respond within one working day.", 'mdv-safety' ),
	) );
}

function mdv_rest_register_company( WP_REST_Request $req ) {
	$ip_key = 'mdv_reg_' . md5( $_SERVER['REMOTE_ADDR'] ?? 'unknown' );
	if ( intval( get_transient( $ip_key ) ) >= 5 ) {
		return new WP_REST_Response( array( 'error' => 'Too many registration attempts. Please try again later.' ), 429 );
	}
	set_transient( $ip_key, intval( get_transient( $ip_key ) ) + 1, 15 * MINUTE_IN_SECONDS );

	$company = sanitize_text_field( (string) $req->get_param( 'company_name' ) );
	$name    = sanitize_text_field( (string) $req->get_param( 'manager_name' ) );
	$email   = sanitize_email( (string) $req->get_param( 'email' ) );
	$pass    = (string) $req->get_param( 'password' );

	if ( empty( $company ) || empty( $name ) || ! is_email( $email ) || strlen( $pass ) < 8 ) {
		return new WP_REST_Response( array( 'error' => 'Company name, manager name, valid email, and a password of at least 8 characters are required.' ), 400 );
	}
	if ( email_exists( $email ) ) {
		return new WP_REST_Response( array( 'error' => 'An account with this email already exists.' ), 400 );
	}
	$user_id = wp_create_user( $email, $pass, $email );
	if ( is_wp_error( $user_id ) ) {
		return new WP_REST_Response( array( 'error' => $user_id->get_error_message() ), 400 );
	}
	wp_update_user( array( 'ID' => $user_id, 'display_name' => $name, 'role' => 'mdv_business_manager' ) );
	update_user_meta( $user_id, 'mdv_company_name', $company );

	wp_set_current_user( $user_id );
	wp_set_auth_cookie( $user_id );
	return rest_ensure_response( array( 'success' => true ) );
}

function mdv_rest_register_student( WP_REST_Request $req ) {
	$ip_key = 'mdv_sreg_' . md5( $_SERVER['REMOTE_ADDR'] ?? 'unknown' );
	if ( intval( get_transient( $ip_key ) ) >= 5 ) {
		return new WP_REST_Response( array( 'error' => 'Too many registration attempts. Please try again later.' ), 429 );
	}
	set_transient( $ip_key, intval( get_transient( $ip_key ) ) + 1, 15 * MINUTE_IN_SECONDS );

	$name  = sanitize_text_field( (string) $req->get_param( 'name' ) );
	$email = sanitize_email( (string) $req->get_param( 'email' ) );
	$pass  = (string) $req->get_param( 'password' );

	if ( empty( $name ) || ! is_email( $email ) || strlen( $pass ) < 8 ) {
		return new WP_REST_Response( array( 'error' => 'Full name, valid email, and password of at least 8 characters are required.' ), 400 );
	}
	if ( email_exists( $email ) ) {
		return new WP_REST_Response( array( 'error' => 'An account with this email already exists.' ), 400 );
	}

	$user_id = wp_create_user( $email, $pass, $email );
	if ( is_wp_error( $user_id ) ) {
		return new WP_REST_Response( array( 'error' => $user_id->get_error_message() ), 400 );
	}
	wp_update_user( array( 'ID' => $user_id, 'display_name' => $name, 'role' => 'subscriber' ) );

	wp_set_current_user( $user_id );
	wp_set_auth_cookie( $user_id );
	return rest_ensure_response( array( 'success' => true ) );
}

function mdv_rest_add_employee( WP_REST_Request $req ) {
	$manager_id = get_current_user_id();
	$name       = sanitize_text_field( (string) $req->get_param( 'name' ) );
	$email      = sanitize_email( (string) $req->get_param( 'email' ) );
	$dept       = sanitize_text_field( (string) $req->get_param( 'department' ) );

	if ( empty( $name ) || ! is_email( $email ) ) {
		return new WP_REST_Response( array( 'error' => 'Valid employee name and email are required.' ), 400 );
	}
	if ( email_exists( $email ) ) {
		return new WP_REST_Response( array( 'error' => 'Employee email already registered.' ), 400 );
	}
	$emp_id = wp_create_user( $email, wp_generate_password( 16, true ), $email );
	if ( is_wp_error( $emp_id ) ) {
		return new WP_REST_Response( array( 'error' => $emp_id->get_error_message() ), 400 );
	}
	wp_update_user( array( 'ID' => $emp_id, 'display_name' => $name, 'role' => 'mdv_employee' ) );
	update_user_meta( $emp_id, 'mdv_manager_id', $manager_id );
	update_user_meta( $emp_id, 'mdv_department', $dept );

	wp_new_user_notification( $emp_id, null, 'user' );

	return rest_ensure_response( array( 'success' => true, 'employee_id' => $emp_id ) );
}

function mdv_rest_assign_course( WP_REST_Request $req ) {
	$employee_id = intval( $req->get_param( 'employee_id' ) );
	$course_id   = intval( $req->get_param( 'course_id' ) );
	$employee    = get_user_by( 'id', $employee_id );
	$course      = get_post( $course_id );

	if ( ! $employee || ! $course || 'hs_course' !== $course->post_type ) {
		return new WP_REST_Response( array( 'error' => 'Invalid employee or course.' ), 400 );
	}

	if ( ! current_user_can( 'manage_options' ) && intval( get_user_meta( $employee_id, 'mdv_manager_id', true ) ) !== get_current_user_id() ) {
		return new WP_REST_Response( array( 'error' => 'You do not manage this employee.' ), 403 );
	}

	$assigned = get_user_meta( $employee_id, 'mdv_assigned_courses', true );
	$assigned = is_array( $assigned ) ? $assigned : array();
	if ( ! in_array( $course_id, $assigned, true ) ) {
		$assigned[] = $course_id;
	}
	update_user_meta( $employee_id, 'mdv_assigned_courses', $assigned );
	update_user_meta( $employee_id, 'mdv_assigned_course_id', $course_id );

	$subject = sprintf( __( 'New Training Assigned: %s', 'mdv-safety' ), $course->post_title );
	$body    = sprintf(
		"Hello %s,\n\nYou have been assigned the course: %s.\nAccess it here: %s\n",
		$employee->display_name,
		$course->post_title,
		get_permalink( $course_id )
	);
	wp_mail( $employee->user_email, $subject, $body );

	return rest_ensure_response( array( 'success' => true ) );
}

function mdv_rest_ai_chat( WP_REST_Request $req ) {
	$ip_key = 'mdv_ai_' . md5( $_SERVER['REMOTE_ADDR'] ?? 'unknown' );
	if ( intval( get_transient( $ip_key ) ) >= 20 ) {
		return new WP_REST_Response( array( 'reply' => __( 'Rate limit reached. Please contact us via WhatsApp or try again shortly.', 'mdv-safety' ) ), 429 );
	}
	set_transient( $ip_key, intval( get_transient( $ip_key ) ) + 1, 10 * MINUTE_IN_SECONDS );

	$question = mb_substr( sanitize_text_field( (string) $req->get_param( 'message' ) ), 0, 400 );
	if ( empty( $question ) ) {
		return new WP_REST_Response( array( 'reply' => __( 'Please ask a question about our courses or training formats.', 'mdv-safety' ) ), 400 );
	}

	$courses  = get_posts( array( 'post_type' => 'hs_course', 'posts_per_page' => 12, 'post_status' => 'publish' ) );
	$kb       = array();
	foreach ( $courses as $c ) {
		$kb[] = $c->post_title . ' (' . get_post_meta( $c->ID, '_mdv_format', true ) . ', EUR ' . get_post_meta( $c->ID, '_mdv_price', true ) . ')';
	}

	$api_key = get_option( 'mdv_gemini_api_key', '' );
	if ( ! empty( $api_key ) ) {
		$prompt   = "You are the I&G Training Academy Course Advisor. Answer concisely using these courses: " . implode( '; ', $kb ) . ". FAQ: Stripe card and Google Pay accepted, VAT fiscal receipts issued automatically, Business Managers can add employees and track quizzes. User question: " . $question;
		$response = wp_remote_post(
			'https://generativelanguage.googleapis.com/v1beta/models/gemini-2.5-flash:generateContent?key=' . rawurlencode( $api_key ),
			array(
				'headers' => array( 'Content-Type' => 'application/json' ),
				'body'    => wp_json_encode( array( 'contents' => array( array( 'parts' => array( array( 'text' => $prompt ) ) ) ) ) ),
				'timeout' => 15,
			)
		);
		if ( ! is_wp_error( $response ) ) {
			$json = json_decode( wp_remote_retrieve_body( $response ), true );
			$text = $json['candidates'][0]['content']['parts'][0]['text'] ?? '';
			if ( ! empty( $text ) ) {
				return rest_ensure_response( array( 'reply' => $text ) );
			}
		}
	}

	$lower = strtolower( $question );
	$reply = 'We offer accredited Face-to-Face, Live Online, and Pre-Recorded Health & Safety courses including: ' . implode( ', ', array_slice( $kb, 0, 4 ) ) . '. All bookings include Stripe Card / Google Pay and automatic VAT fiscal receipts.';
	if ( str_contains( $lower, 'online' ) ) {
		$reply = 'We offer both Live Online interactive webinars and Pre-Recorded self-paced courses such as Manual Handling, Workplace Health & Safety, COSHH Awareness, Risk Assessment Essentials, and Mental Health Awareness.';
	} elseif ( str_contains( $lower, 'quiz' ) || str_contains( $lower, 'progress' ) || str_contains( $lower, 'certificate' ) ) {
		$reply = 'Pre-recorded online courses track your video module progression automatically. Once all modules reach 100%, the post-course quiz unlocks automatically (70% pass mark) and your digital certificate is issued.';
	} elseif ( str_contains( $lower, 'business' ) || str_contains( $lower, 'employee' ) || str_contains( $lower, 'company' ) || str_contains( $lower, 'team' ) ) {
		$reply = 'Companies can create a Business Manager account on the Business Portal page, register employees in their company database, assign courses, and monitor real-time quiz results.';
	} elseif ( str_contains( $lower, 'pay' ) || str_contains( $lower, 'stripe' ) || str_contains( $lower, 'receipt' ) ) {
		$reply = 'Bookings support Stripe Card and Google Pay checkout and automatically generate a numbered VAT fiscal receipt with your session link.';
	}

	return rest_ensure_response( array( 'reply' => $reply ) );
}

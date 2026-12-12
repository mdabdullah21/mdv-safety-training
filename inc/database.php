<?php
/**
 * Custom Database Tables for Bookings, Course Progress, Quizzes & Subscribers
 *
 * @package MDV_Safety_Training
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function mdv_create_custom_tables() {
	global $wpdb;
	$charset_collate = $wpdb->get_charset_collate();

	require_once ABSPATH . 'wp-admin/includes/upgrade.php';

	$bookings_table = $wpdb->prefix . 'mdv_bookings';
	$sql_bookings   = "CREATE TABLE $bookings_table (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		receipt_number varchar(64) NOT NULL,
		course_id bigint(20) unsigned NOT NULL,
		course_title varchar(255) NOT NULL,
		course_format varchar(64) NOT NULL,
		session_label varchar(255) DEFAULT '',
		participants int(5) unsigned NOT NULL DEFAULT 1,
		user_id bigint(20) unsigned DEFAULT 0,
		company_id bigint(20) unsigned DEFAULT 0,
		customer_name varchar(190) NOT NULL,
		customer_email varchar(190) NOT NULL,
		payment_method varchar(64) DEFAULT 'stripe_card',
		stripe_intent_id varchar(190) DEFAULT NULL,
		subtotal decimal(10,2) NOT NULL DEFAULT 0.00,
		vat_amount decimal(10,2) NOT NULL DEFAULT 0.00,
		total_amount decimal(10,2) NOT NULL DEFAULT 0.00,
		currency varchar(3) NOT NULL DEFAULT 'EUR',
		status varchar(40) NOT NULL DEFAULT 'paid',
		access_link varchar(500) DEFAULT '',
		created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
		PRIMARY KEY (id),
		UNIQUE KEY receipt_number (receipt_number),
		UNIQUE KEY stripe_intent_id (stripe_intent_id),
		KEY customer_email (customer_email),
		KEY user_id (user_id),
		KEY company_id (company_id)
	) $charset_collate;";
	dbDelta( $sql_bookings );

	$progress_table = $wpdb->prefix . 'mdv_progress';
	$sql_progress   = "CREATE TABLE $progress_table (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		user_id bigint(20) unsigned NOT NULL,
		course_id bigint(20) unsigned NOT NULL,
		completed_lessons longtext,
		progress_percent int(3) NOT NULL DEFAULT 0,
		quiz_score int(3) DEFAULT NULL,
		quiz_passed tinyint(1) NOT NULL DEFAULT 0,
		certificate_code varchar(64) DEFAULT '',
		updated_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
		PRIMARY KEY (id),
		UNIQUE KEY user_course (user_id, course_id)
	) $charset_collate;";
	dbDelta( $sql_progress );

	$subscribers_table = $wpdb->prefix . 'mdv_subscribers';
	$sql_subscribers   = "CREATE TABLE $subscribers_table (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		email varchar(190) NOT NULL,
		name varchar(190) DEFAULT '',
		created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
		PRIMARY KEY (id),
		UNIQUE KEY email (email)
	) $charset_collate;";
	dbDelta( $sql_subscribers );
}

add_action( 'init', function() {
	if ( get_option( 'mdv_db_version' ) !== '1.4.0' ) {
		global $wpdb;
		$bk = $wpdb->prefix . 'mdv_bookings';
		if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $bk ) ) === $bk ) {
			// Empty intent IDs would collide with the new UNIQUE key; store them as NULL.
			$wpdb->query( "ALTER TABLE $bk MODIFY stripe_intent_id varchar(190) DEFAULT NULL" );
			$wpdb->query( "UPDATE $bk SET stripe_intent_id = NULL WHERE stripe_intent_id = ''" );
		}
		mdv_create_custom_tables();
		update_option( 'mdv_db_version', '1.4.0' );
	}
} );

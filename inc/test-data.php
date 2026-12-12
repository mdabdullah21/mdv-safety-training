<?php
/**
 * I&G Academy → Test Accounts.
 * Creates (and removes) demo users for every role with sample enrolments,
 * progress, quiz marks, certificates and bookings, so each dashboard can be tested.
 * Username and password of each account = its role name (local testing only).
 *
 * @package MDV_Safety_Training
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function mdv_test_roles() {
	return array(
		'student'  => array( 'subscriber', __( 'Student', 'mdv-safety' ) ),
		'employee' => array( 'mdv_employee', __( 'Company Employee', 'mdv-safety' ) ),
		'business' => array( 'mdv_business_manager', __( 'Business Manager', 'mdv-safety' ) ),
		'trainer'  => array( 'mdv_trainer', __( 'Trainer / Mentor', 'mdv-safety' ) ),
	);
}

add_action( 'admin_menu', function() {
	add_submenu_page( MDV_ADMIN_MENU, __( 'Test Accounts', 'mdv-safety' ), __( 'Test Accounts', 'mdv-safety' ), 'manage_options', 'mdv-test-accounts', 'mdv_render_test_accounts_page' );
}, 20 );

function mdv_test_user( $login, $role, $first, $last, $extra = array() ) {
	$u = get_user_by( 'login', $login );
	if ( ! $u ) {
		$id = wp_insert_user( array(
			'user_login'   => $login,
			'user_pass'    => preg_replace( '/\d+$/', '', $login ),
			'user_email'   => $login . '@test.local',
			'first_name'   => $first,
			'last_name'    => $last,
			'display_name' => $first . ' ' . $last,
			'role'         => $role,
		) );
		if ( is_wp_error( $id ) ) {
			return 0;
		}
	} else {
		$id = $u->ID;
		wp_set_password( preg_replace( '/\d+$/', '', $login ), $id );
		( new WP_User( $id ) )->set_role( $role );
	}
	update_user_meta( $id, 'mdv_test_user', 1 );
	foreach ( $extra as $k => $v ) {
		update_user_meta( $id, $k, $v );
	}
	return $id;
}

function mdv_create_test_data() {
	global $wpdb;
	$courses = get_posts( array( 'post_type' => 'hs_course', 'post_status' => 'publish', 'posts_per_page' => -1, 'fields' => 'ids', 'orderby' => 'ID', 'order' => 'ASC' ) );
	if ( empty( $courses ) ) {
		return new WP_Error( 'no_courses', __( 'Import the demo courses first (Theme Setup / Demo Import).', 'mdv-safety' ) );
	}
	$first = array( 'Aoife', 'Liam', 'Siobhan', 'Conor', 'Niamh', 'Sean' );
	$last  = array( 'Murphy', 'Kelly', 'Byrne', 'Walsh', 'Ryan', 'Doyle' );
	$cos   = array( 'Dublin Build Ltd', 'Cork Logistics', 'Galway Foods', 'Limerick Engineering', 'Shannon Care', 'Kerry Hotels' );
	$bk    = $wpdb->prefix . 'mdv_bookings';
	$pg    = $wpdb->prefix . 'mdv_progress';
	$stats = array( 'users' => 0, 'bookings' => 0 );
	$pct_set = array( 100, 80, 45, 20, 0, 100 );

	$progress = function( $uid, $cid, $i ) use ( $wpdb, $pg, $pct_set ) {
		$pct   = $pct_set[ $i % count( $pct_set ) ];
		$score = 100 === $pct ? 70 + ( ( $uid + $cid ) % 31 ) : ( $pct >= 80 ? 55 : null );
		$pass  = null !== $score && $score >= 70;
		$wpdb->replace( $pg, array(
			'user_id'           => $uid,
			'course_id'         => $cid,
			'completed_lessons' => '[]',
			'progress_percent'  => $pct,
			'quiz_score'        => $score,
			'quiz_passed'       => $pass ? 1 : 0,
			'certificate_code'  => $pass ? 'TEST-CERT-' . $uid . '-' . $cid : '',
			'updated_at'        => gmdate( 'Y-m-d H:i:s', time() - $i * DAY_IN_SECONDS ),
		) );
	};
	$booking = function( $uid, $cid, $i, $company = 0, $people = 1 ) use ( $wpdb, $bk, &$stats ) {
		$receipt = 'TEST-' . $uid . '-' . $cid;
		if ( $wpdb->get_var( $wpdb->prepare( "SELECT id FROM $bk WHERE receipt_number = %s", $receipt ) ) ) {
			return;
		}
		$u     = get_userdata( $uid );
		$price = floatval( get_post_meta( $cid, '_mdv_price', true ) ) ?: 95;
		$sub   = $price * $people;
		$vat   = round( $sub * 0.23, 2 );
		$wpdb->insert( $bk, array(
			'receipt_number' => $receipt,
			'course_id'      => $cid,
			'course_title'   => get_the_title( $cid ),
			'course_format'  => get_post_meta( $cid, '_mdv_format', true ) ?: 'face_to_face',
			'session_label'  => 'Test session',
			'participants'   => $people,
			'user_id'        => $uid,
			'company_id'     => $company,
			'customer_name'  => $u->display_name,
			'customer_email' => $u->user_email,
			'payment_method' => 'test',
			'subtotal'       => $sub,
			'vat_amount'     => $vat,
			'total_amount'   => $sub + $vat,
			'currency'       => 'EUR',
			'status'         => 3 === $i ? 'refunded' : 'paid',
			'created_at'     => gmdate( 'Y-m-d H:i:s', time() - ( $i * 4 + 1 ) * DAY_IN_SECONDS ),
		) );
		$stats['bookings']++;
	};

	// Business managers: business, business1…business5.
	$managers = array();
	for ( $n = 0; $n <= 5; $n++ ) {
		$login = 'business' . ( $n ? $n : '' );
		$id    = mdv_test_user( $login, 'mdv_business_manager', $first[ $n ], $last[ $n ] . ' (Manager)', array( 'mdv_company_name' => $cos[ $n ] ) );
		if ( $id ) {
			$managers[ $n ] = $id;
			$stats['users']++;
			$booking( $id, $courses[ $n % count( $courses ) ], $n, $id, 3 );
		}
	}
	// Employees: employee, employee1…employee5 — all in the "business" account's team.
	for ( $n = 0; $n <= 5; $n++ ) {
		$mine = array( $courses[ $n % count( $courses ) ], $courses[ ( $n + 2 ) % count( $courses ) ] );
		$id   = mdv_test_user( 'employee' . ( $n ? $n : '' ), 'mdv_employee', $first[ ( $n + 2 ) % 6 ], $last[ ( $n + 3 ) % 6 ], array(
			'mdv_manager_id'          => $managers[0],
			'mdv_company_name'        => $cos[0],
			'mdv_department'          => array( 'Operations', 'Warehouse', 'Site', 'Office', 'Maintenance', 'Kitchen' )[ $n ],
			'mdv_assigned_courses'    => $mine,
			'mdv_assigned_course_id'  => $mine[0],
			'mdv_course_due'          => gmdate( 'Y-m-d', time() + ( 10 + $n * 5 ) * DAY_IN_SECONDS ),
		) );
		if ( $id ) {
			$stats['users']++;
			foreach ( $mine as $k => $cid ) {
				$progress( $id, $cid, $n + $k );
			}
		}
	}
	// Students: student, student1…student5.
	for ( $n = 0; $n <= 5; $n++ ) {
		$id = mdv_test_user( 'student' . ( $n ? $n : '' ), 'subscriber', $first[ ( $n + 4 ) % 6 ], $last[ ( $n + 1 ) % 6 ] );
		if ( $id ) {
			$stats['users']++;
			for ( $k = 0; $k < 3; $k++ ) {
				$cid = $courses[ ( $n + $k * 3 ) % count( $courses ) ];
				$booking( $id, $cid, $n + $k );
				$progress( $id, $cid, $n + $k );
			}
		}
	}
	// Trainers: trainer, trainer1…trainer5 — each runs a few courses.
	$tfirst = array( 'Declan', 'Orla', 'Ciaran', 'Maeve', 'Ronan', 'Grainne' );
	foreach ( $courses as $cid ) {
		$keep = array_filter( mdv_course_trainer_ids( $cid ), function( $t ) { return ! get_user_meta( $t, 'mdv_test_user', true ); } );
		update_post_meta( $cid, '_mdv_trainers', array_values( $keep ) );
	}
	for ( $n = 0; $n <= 5; $n++ ) {
		$id = mdv_test_user( 'trainer' . ( $n ? $n : '' ), 'mdv_trainer', $tfirst[ $n ], 'Trainer' );
		if ( ! $id ) {
			continue;
		}
		$stats['users']++;
		$mine = 0 === $n ? $courses : array( $courses[ $n % count( $courses ) ], $courses[ ( $n + 3 ) % count( $courses ) ] );
		foreach ( $mine as $cid ) {
			$t   = mdv_course_trainer_ids( $cid );
			$t[] = $id;
			update_post_meta( $cid, '_mdv_trainers', array_values( array_unique( $t ) ) );
		}
	}
	return $stats;
}

function mdv_delete_test_data() {
	global $wpdb;
	require_once ABSPATH . 'wp-admin/includes/user.php';
	$ids = get_users( array( 'meta_key' => 'mdv_test_user', 'meta_value' => 1, 'fields' => 'ID' ) );
	foreach ( $ids as $id ) {
		$wpdb->delete( $wpdb->prefix . 'mdv_progress', array( 'user_id' => $id ) );
		wp_delete_user( $id );
	}
	$wpdb->query( "DELETE FROM {$wpdb->prefix}mdv_bookings WHERE receipt_number LIKE 'TEST-%'" );
	return count( $ids );
}

add_action( 'admin_post_mdv_test_data', function() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'No permission' );
	}
	check_admin_referer( 'mdv_test_data' );
	$do  = isset( $_POST['do'] ) ? sanitize_key( $_POST['do'] ) : '';
	$msg = '';
	if ( 'create' === $do ) {
		$r   = mdv_create_test_data();
		$msg = is_wp_error( $r ) ? $r->get_error_message() : sprintf( 'Created/updated %d test users and %d test bookings.', $r['users'], $r['bookings'] );
	} elseif ( 'delete' === $do ) {
		$msg = sprintf( 'Removed %d test users and all test bookings.', mdv_delete_test_data() );
	}
	wp_safe_redirect( add_query_arg( array( 'page' => 'mdv-test-accounts', 'mdv_msg' => rawurlencode( $msg ) ), admin_url( 'admin.php' ) ) );
	exit;
} );

function mdv_render_test_accounts_page() {
	$users = get_users( array( 'meta_key' => 'mdv_test_user', 'meta_value' => 1, 'orderby' => 'login' ) );
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Test Accounts', 'mdv-safety' ); ?></h1>
		<?php if ( ! empty( $_GET['mdv_msg'] ) ) : ?>
			<div class="notice notice-success"><p><?php echo esc_html( wp_unslash( $_GET['mdv_msg'] ) ); ?></p></div>
		<?php endif; ?>
		<div class="notice notice-warning inline"><p><strong><?php esc_html_e( 'For testing only.', 'mdv-safety' ); ?></strong> <?php esc_html_e( 'Passwords are the role name (student / employee / business / trainer). Remove these accounts before the site goes live.', 'mdv-safety' ); ?></p></div>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:flex;gap:8px;margin:16px 0;">
			<?php wp_nonce_field( 'mdv_test_data' ); ?>
			<input type="hidden" name="action" value="mdv_test_data">
			<button class="button button-primary" name="do" value="create"><?php esc_html_e( 'Create / refresh test accounts', 'mdv-safety' ); ?></button>
			<?php if ( $users ) : ?>
				<button class="button" name="do" value="delete" onclick="return confirm('Delete all test accounts and test bookings?');"><?php esc_html_e( 'Remove all test data', 'mdv-safety' ); ?></button>
			<?php endif; ?>
		</form>
		<table class="widefat striped" style="max-width:900px;">
			<thead><tr><th>Username</th><th>Password</th><th>Role</th><th>Company</th><th>Dashboard</th></tr></thead>
			<tbody>
			<?php if ( empty( $users ) ) : ?>
				<tr><td colspan="5"><?php esc_html_e( 'No test accounts yet.', 'mdv-safety' ); ?></td></tr>
			<?php endif; ?>
			<?php foreach ( $users as $u ) : ?>
				<tr>
					<td><code><?php echo esc_html( $u->user_login ); ?></code></td>
					<td><code><?php echo esc_html( preg_replace( '/\d+$/', '', $u->user_login ) ); ?></code></td>
					<td><?php echo esc_html( mdv_user_role_label( $u ) ); ?></td>
					<td><?php echo esc_html( mdv_user_company( $u ) ); ?></td>
					<td><a href="<?php echo esc_url( mdv_admin_learner_url( $u->ID ) ); ?>"><?php esc_html_e( 'Learning dashboard', 'mdv-safety' ); ?></a></td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
	</div>
	<?php
}

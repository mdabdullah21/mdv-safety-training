<?php
/**
 * Trainer / mentor role.
 * Admin assigns trainers to courses (course editor → "Trainers" box).
 * Trainers get a front-end dashboard (/trainer/) with their courses, upcoming
 * sessions, learners, progress and quiz marks. No wp-admin access.
 *
 * @package MDV_Safety_Training
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'init', function() {
	if ( ! get_role( 'mdv_trainer' ) ) {
		add_role( 'mdv_trainer', __( 'Trainer / Mentor', 'mdv-safety' ), array( 'read' => true ) );
	}
	// Make sure the dashboard page exists.
	if ( '2' !== get_option( 'mdv_trainer_page_v1' ) ) {
		$page = get_page_by_path( 'trainer' );
		$pid  = $page ? $page->ID : wp_insert_post( array(
				'post_type'    => 'page',
				'post_status'  => 'publish',
				'post_title'   => __( 'Trainer Dashboard', 'mdv-safety' ),
				'post_name'    => 'trainer',
				'post_content' => '[mdv_trainer_dashboard]',
			) );
		if ( $pid && ! is_wp_error( $pid ) ) {
			// Full-width template, like the other dashboards (no page title / prose box).
			update_post_meta( $pid, '_wp_page_template', 'page-elementor-fullwidth.php' );
		}
		update_option( 'mdv_trainer_page_v1', '2' );
	}
} );

/* ---------- Course editor: choose trainers ---------- */

add_action( 'add_meta_boxes', function() {
	add_meta_box( 'mdv_course_trainers', __( 'Trainers / Mentors', 'mdv-safety' ), 'mdv_render_trainer_box', 'hs_course', 'side' );
} );

function mdv_course_trainer_ids( $course_id ) {
	return array_values( array_filter( array_map( 'intval', (array) get_post_meta( $course_id, '_mdv_trainers', true ) ) ) );
}

function mdv_trainer_course_ids( $user_id ) {
	$all = get_posts( array( 'post_type' => 'hs_course', 'post_status' => 'publish', 'posts_per_page' => -1, 'fields' => 'ids' ) );
	return array_values( array_filter( $all, function( $cid ) use ( $user_id ) {
		return in_array( intval( $user_id ), mdv_course_trainer_ids( $cid ), true );
	} ) );
}

function mdv_render_trainer_box( $post ) {
	wp_nonce_field( 'mdv_trainers_save', 'mdv_trainers_nonce' );
	$trainers = get_users( array( 'role' => 'mdv_trainer', 'orderby' => 'display_name' ) );
	$current  = mdv_course_trainer_ids( $post->ID );
	if ( empty( $trainers ) ) {
		echo '<p>' . esc_html__( 'No trainers yet. Add a user with the role "Trainer / Mentor" in Users → Add New.', 'mdv-safety' ) . '</p>';
		return;
	}
	foreach ( $trainers as $t ) {
		printf( '<label style="display:block;margin:4px 0;"><input type="checkbox" name="mdv_trainers[]" value="%d" %s> %s</label>', intval( $t->ID ), checked( in_array( $t->ID, $current, true ), true, false ), esc_html( $t->display_name ) );
	}
	echo '<p class="description">' . esc_html__( 'Selected trainers see this course, its sessions and its learners on their dashboard.', 'mdv-safety' ) . '</p>';
}

add_action( 'save_post_hs_course', function( $post_id ) {
	if ( ! isset( $_POST['mdv_trainers_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['mdv_trainers_nonce'] ) ), 'mdv_trainers_save' ) ) {
		return;
	}
	if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}
	$ids = isset( $_POST['mdv_trainers'] ) ? array_map( 'intval', (array) $_POST['mdv_trainers'] ) : array();
	update_post_meta( $post_id, '_mdv_trainers', array_values( array_filter( $ids ) ) );
} );

/* ---------- Learners of a course ---------- */

function mdv_course_learners( $course_id ) {
	global $wpdb;
	$ids = array_merge(
		(array) $wpdb->get_col( $wpdb->prepare( "SELECT user_id FROM {$wpdb->prefix}mdv_progress WHERE course_id = %d", $course_id ) ),
		(array) $wpdb->get_col( $wpdb->prepare( "SELECT user_id FROM {$wpdb->prefix}mdv_bookings WHERE course_id = %d AND status = 'paid' AND user_id > 0", $course_id ) )
	);
	$rows = array();
	foreach ( array_unique( array_map( 'intval', $ids ) ) as $uid ) {
		$u = get_userdata( $uid );
		if ( ! $u ) {
			continue;
		}
		$p = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}mdv_progress WHERE user_id = %d AND course_id = %d", $uid, $course_id ), ARRAY_A );
		$rows[] = array(
			'user'    => $u,
			'pct'     => $p ? intval( $p['progress_percent'] ) : 0,
			'score'   => ( $p && null !== $p['quiz_score'] ) ? intval( $p['quiz_score'] ) : null,
			'passed'  => $p && intval( $p['quiz_passed'] ),
			'cert'    => $p ? $p['certificate_code'] : '',
			'updated' => $p ? $p['updated_at'] : '',
		);
	}
	return $rows;
}

/* ---------- Front-end dashboard ---------- */

function mdv_render_trainer_dashboard() {
	if ( ! is_user_logged_in() ) {
		return '<div class="ig-dash-wrap"><div class="mdv-container" style="padding:4rem 0;text-align:center;"><a class="mdv-btn mdv-btn-primary" href="' . esc_url( home_url( '/login/' ) ) . '">' . esc_html__( 'Log in', 'mdv-safety' ) . '</a></div></div>';
	}
	$user = mdv_dash_viewed_user( 'mdv_trainer' );
	if ( ! in_array( 'mdv_trainer', (array) wp_get_current_user()->roles, true ) && ! current_user_can( 'manage_options' ) ) {
		return '<div class="ig-dash-wrap"><div class="mdv-container" style="padding:4rem 0;"><p class="ig-dash-empty" style="text-align:center;">' . esc_html__( 'Trainers only.', 'mdv-safety' ) . '</p></div></div>';
	}
	$course_ids = mdv_trainer_course_ids( $user->ID );
	$data       = array();
	$learners   = 0;
	$all_pct    = array();
	$all_score  = array();
	$sessions   = array();
	foreach ( $course_ids as $cid ) {
		$rows = mdv_course_learners( $cid );
		$data[ $cid ] = $rows;
		$learners    += count( $rows );
		foreach ( $rows as $r ) {
			$all_pct[] = $r['pct'];
			if ( null !== $r['score'] ) {
				$all_score[] = $r['score'];
			}
		}
		$list = get_post_meta( $cid, '_mdv_sessions', true );
		if ( is_string( $list ) ) {
			$list = json_decode( $list, true );
		}
		foreach ( (array) $list as $s ) {
			$ts = isset( $s['date'] ) ? strtotime( $s['date'] ) : false;
			if ( $ts && $ts >= strtotime( 'today' ) ) {
				$sessions[] = array( $ts, $cid, $s );
			}
		}
	}
	usort( $sessions, function( $a, $b ) { return $a[0] - $b[0]; } );
	$avg_pct   = $all_pct ? intval( round( array_sum( $all_pct ) / count( $all_pct ) ) ) : 0;
	$avg_score = $all_score ? intval( round( array_sum( $all_score ) / count( $all_score ) ) ) : null;

	ob_start();
	?>
	<div class="ig-dash-wrap" data-dash>
		<div class="mdv-container ig-dash-grid">
			<?php
			echo mdv_dash_sidebar( $user, __( 'Trainer / Mentor', 'mdv-safety' ), array(
				array( 'overview', __( 'Overview', 'mdv-safety' ), 'layout-dashboard' ),
				array( 'courses', __( 'My courses', 'mdv-safety' ), 'book-open' ),
				array( 'learners', __( 'Learners & marks', 'mdv-safety' ), 'users' ),
				array( 'sessions', __( 'Sessions', 'mdv-safety' ), 'calendar-days' ),
				array( 'membership', __( 'Membership', 'mdv-safety' ), 'settings' ),
			) );
			?>
			<div class="ig-dash-main">
				<div class="ig-dash-panelset" data-dash-panel="overview">
					<h1 class="ig-dash-h1"><?php echo esc_html( sprintf( __( 'Welcome, %s', 'mdv-safety' ), $user->first_name ?: $user->display_name ) ); ?></h1>
					<div class="ig-dash-stats">
						<?php
						echo mdv_dash_stat( __( 'My courses', 'mdv-safety' ), count( $course_ids ) );
						echo mdv_dash_stat( __( 'Learners', 'mdv-safety' ), $learners );
						echo mdv_dash_stat( __( 'Average progress', 'mdv-safety' ), $avg_pct . '%' );
						echo mdv_dash_stat( __( 'Average quiz mark', 'mdv-safety' ), null === $avg_score ? '—' : $avg_score . '%' );
						?>
					</div>
					<?php echo mdv_dash_panel_open( __( 'Course progress', 'mdv-safety' ) ); ?>
					<?php if ( empty( $course_ids ) ) : ?>
						<p class="ig-dash-empty"><?php esc_html_e( 'No courses assigned to you yet. The administrator assigns trainers in the course editor.', 'mdv-safety' ); ?></p>
					<?php else : ?>
						<div class="ig-dash-meters">
							<?php foreach ( $course_ids as $cid ) :
								$p = wp_list_pluck( $data[ $cid ], 'pct' );
								$a = $p ? intval( round( array_sum( $p ) / count( $p ) ) ) : 0; ?>
								<div>
									<div class="ig-dash-meter-head"><span><?php echo esc_html( get_the_title( $cid ) ); ?></span><b><?php echo esc_html( sprintf( _n( '%1$d learner · %2$d%%', '%1$d learners · %2$d%%', count( $p ), 'mdv-safety' ), count( $p ), $a ) ); ?></b></div>
									<?php echo mdv_dash_bar( $a, $a >= 100 ); ?>
								</div>
							<?php endforeach; ?>
						</div>
					<?php endif; ?>
					</section>
				</div>

				<div class="ig-dash-panelset" data-dash-panel="courses" hidden>
					<?php echo mdv_dash_panel_open( __( 'My courses', 'mdv-safety' ) ); ?>
					<?php if ( empty( $course_ids ) ) : ?>
						<p class="ig-dash-empty"><?php esc_html_e( 'No courses assigned yet.', 'mdv-safety' ); ?></p>
					<?php else : ?>
						<div class="ig-dash-table-wrap"><table class="ig-dash-table">
							<thead><tr><th><?php esc_html_e( 'Course', 'mdv-safety' ); ?></th><th><?php esc_html_e( 'Learners', 'mdv-safety' ); ?></th><th><?php esc_html_e( 'Completed', 'mdv-safety' ); ?></th><th><?php esc_html_e( 'Passed', 'mdv-safety' ); ?></th><th></th></tr></thead>
							<tbody>
							<?php foreach ( $course_ids as $cid ) :
								$rows = $data[ $cid ]; ?>
								<tr>
									<td class="ig-dash-person"><b><?php echo esc_html( get_the_title( $cid ) ); ?></b><span><?php echo esc_html( mdv_dash_format_label( get_post_meta( $cid, '_mdv_format', true ) ?: 'face_to_face' ) ); ?></span></td>
									<td><?php echo count( $rows ); ?></td>
									<td><?php echo count( array_filter( $rows, function( $r ) { return $r['pct'] >= 100; } ) ); ?></td>
									<td><?php echo count( array_filter( $rows, function( $r ) { return $r['passed']; } ) ); ?></td>
									<td><a class="mdv-btn mdv-btn-outline ig-btn-sm" href="<?php echo esc_url( get_permalink( $cid ) ); ?>"><?php esc_html_e( 'View', 'mdv-safety' ); ?></a></td>
								</tr>
							<?php endforeach; ?>
							</tbody>
						</table></div>
					<?php endif; ?>
					</section>
				</div>

				<div class="ig-dash-panelset" data-dash-panel="learners" hidden>
					<?php echo mdv_dash_panel_open( __( 'Learners, progress & marks', 'mdv-safety' ), '<label class="ig-dash-search">' . mdv_icon( 'search' ) . '<input type="search" class="mdv-input" placeholder="' . esc_attr__( 'Search', 'mdv-safety' ) . '" data-dash-search></label>' ); ?>
					<?php if ( ! $learners ) : ?>
						<p class="ig-dash-empty"><?php esc_html_e( 'No learners in your courses yet.', 'mdv-safety' ); ?></p>
					<?php else : ?>
						<div class="ig-dash-table-wrap"><table class="ig-dash-table">
							<thead><tr><th><?php esc_html_e( 'Learner', 'mdv-safety' ); ?></th><th><?php esc_html_e( 'Course', 'mdv-safety' ); ?></th><th><?php esc_html_e( 'Progress', 'mdv-safety' ); ?></th><th><?php esc_html_e( 'Quiz mark', 'mdv-safety' ); ?></th><th><?php esc_html_e( 'Result', 'mdv-safety' ); ?></th></tr></thead>
							<tbody>
							<?php foreach ( $data as $cid => $rows ) :
								foreach ( $rows as $r ) :
									$u = $r['user']; ?>
									<tr data-dash-row="<?php echo esc_attr( strtolower( $u->display_name . ' ' . $u->user_email . ' ' . get_the_title( $cid ) ) ); ?>">
										<td class="ig-dash-person"><b><?php echo esc_html( $u->display_name ); ?></b><span><?php echo esc_html( mdv_user_role_label( $u ) . ( mdv_user_company( $u ) ? ' · ' . mdv_user_company( $u ) : '' ) ); ?></span></td>
										<td><?php echo esc_html( get_the_title( $cid ) ); ?></td>
										<td><div class="ig-dash-progress-cell" style="width:8rem;"><?php echo mdv_dash_bar( $r['pct'], $r['pct'] >= 100 ); ?><span style="font-size:0.75rem;"><?php echo intval( $r['pct'] ); ?>%</span></div></td>
										<td style="font-weight:700;"><?php echo null === $r['score'] ? '—' : intval( $r['score'] ) . '%'; ?></td>
										<td><?php
											if ( null === $r['score'] ) {
												echo '<span class="ig-dash-status is-tone-muted">' . esc_html__( 'Not taken', 'mdv-safety' ) . '</span>';
											} else {
												echo '<span class="ig-dash-status is-tone-' . ( $r['passed'] ? 'success' : 'danger' ) . '">' . ( $r['passed'] ? esc_html__( 'Passed', 'mdv-safety' ) : esc_html__( 'Not passed', 'mdv-safety' ) ) . '</span>';
											}
										?></td>
									</tr>
								<?php endforeach;
							endforeach; ?>
							</tbody>
						</table></div>
					<?php endif; ?>
					</section>
				</div>

				<div class="ig-dash-panelset" data-dash-panel="sessions" hidden>
					<?php echo mdv_dash_panel_open( __( 'Upcoming sessions', 'mdv-safety' ) ); ?>
					<?php if ( empty( $sessions ) ) : ?>
						<p class="ig-dash-empty"><?php esc_html_e( 'No upcoming sessions.', 'mdv-safety' ); ?></p>
					<?php else : ?>
						<div class="ig-dash-list">
							<?php foreach ( $sessions as $s ) : ?>
								<div class="ig-dash-row">
									<div class="ig-dash-row-main">
										<p class="ig-dash-row-title"><?php echo esc_html( get_the_title( $s[1] ) ); ?></p>
										<p class="ig-dash-row-meta"><?php echo esc_html( function_exists( 'mdv_session_label' ) ? mdv_session_label( $s[2] ) : date_i18n( 'j M Y', $s[0] ) ); ?></p>
									</div>
									<span class="ig-dash-status is-tone-primary"><?php echo esc_html( sprintf( __( '%s seats left', 'mdv-safety' ), isset( $s[2]['seats'] ) ? intval( $s[2]['seats'] ) : '—' ) ); ?></span>
								</div>
							<?php endforeach; ?>
						</div>
					<?php endif; ?>
					</section>
				</div>

				<div class="ig-dash-panelset" data-dash-panel="membership" hidden>
					<?php echo mdv_dash_membership_panel( $user, array() ); ?>
				</div>
			</div>
		</div>
	</div>
	<?php
	return ob_get_clean();
}
add_shortcode( 'mdv_trainer_dashboard', mdv_dash_with_switcher( 'mdv_render_trainer_dashboard' ) );

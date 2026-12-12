<?php
/**
 * Custom Post Type: Health & Safety Courses (hs_course) + Admin Meta Boxes + I&G Card Renderer
 *
 * @package MDV_Safety_Training
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function mdv_register_course_cpt() {
	register_post_type( 'hs_course', array(
		'labels' => array(
			'name'          => __( 'Safety Courses', 'mdv-safety' ),
			'singular_name' => __( 'Safety Course', 'mdv-safety' ),
			'add_new_item'  => __( 'Add New Safety Course', 'mdv-safety' ),
			'edit_item'     => __( 'Edit Safety Course', 'mdv-safety' ),
		),
		'public'       => true,
		'has_archive'  => true,
		'rewrite'      => array( 'slug' => 'courses' ),
		'menu_icon'    => 'dashicons-shield',
		'show_in_menu' => false, // Lives under I&G Academy (inc/admin-menu.php).
		'supports'     => array( 'title', 'editor', 'thumbnail', 'excerpt', 'elementor' ),
		'show_in_rest' => true,
	) );
}
add_action( 'init', 'mdv_register_course_cpt' );

function mdv_add_course_meta_boxes() {
	add_meta_box(
		'mdv_course_details',
		__( 'Course Format, Category, Pricing, Sessions, Video Lessons & Quiz', 'mdv-safety' ),
		'mdv_render_course_meta_box',
		'hs_course',
		'normal',
		'high'
	);
}
add_action( 'add_meta_boxes', 'mdv_add_course_meta_boxes' );

function mdv_render_course_meta_box( $post ) {
	wp_nonce_field( 'mdv_save_course_meta', 'mdv_course_meta_nonce' );
	$format        = get_post_meta( $post->ID, '_mdv_format', true ) ?: 'face_to_face';
	$category      = get_post_meta( $post->ID, '_mdv_category', true ) ?: 'FIRE SAFETY';
	$level         = get_post_meta( $post->ID, '_mdv_level', true ) ?: 'Introductory';
	$price         = get_post_meta( $post->ID, '_mdv_price', true );
	$duration      = get_post_meta( $post->ID, '_mdv_duration', true ) ?: 'Half day (4 hrs)';
	$availability  = get_post_meta( $post->ID, '_mdv_availability', true ) ?: '19 spaces · 3 dates';
	$accreditation = get_post_meta( $post->ID, '_mdv_accreditation', true ) ?: 'OHSA Malta Accredited';
	$audience      = get_post_meta( $post->ID, '_mdv_audience', true ) ?: 'All employees, new starters and supervisors.';
	$outcomes      = get_post_meta( $post->ID, '_mdv_outcomes', true ) ?: "Understand key workplace hazards and legal duties\nFollow emergency and evacuation procedures\nUse safety equipment safely and responsibly\nCarry out basic workplace risk checks";
	$meeting_url   = get_post_meta( $post->ID, '_mdv_meeting_url', true ) ?: 'https://meet.igacademy.mt/live-room';
	$sessions      = get_post_meta( $post->ID, '_mdv_sessions', true );
	$sessions_json = is_array( $sessions ) ? wp_json_encode( $sessions, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) : ( $sessions ?: '[]' );
	$lessons       = get_post_meta( $post->ID, '_mdv_lessons', true );
	$lessons_json  = is_array( $lessons ) ? wp_json_encode( $lessons, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) : ( $lessons ?: '[]' );
	$quiz          = get_post_meta( $post->ID, '_mdv_quiz', true );
	$quiz_json     = is_array( $quiz ) ? wp_json_encode( $quiz, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) : ( $quiz ?: '[]' );
	?>
	<table class="form-table">
		<tr>
			<th><label for="mdv_format"><?php esc_html_e( 'Course Delivery Type', 'mdv-safety' ); ?></label></th>
			<td>
				<select name="mdv_format" id="mdv_format">
					<option value="face_to_face" <?php selected( $format, 'face_to_face' ); ?>><?php esc_html_e( 'Face-to-Face', 'mdv-safety' ); ?></option>
					<option value="live_online" <?php selected( $format, 'live_online' ); ?>><?php esc_html_e( 'Live Online', 'mdv-safety' ); ?></option>
					<option value="pre_recorded" <?php selected( $format, 'pre_recorded' ); ?>><?php esc_html_e( 'Pre-Recorded', 'mdv-safety' ); ?></option>
				</select>
			</td>
		</tr>
		<tr>
			<th><?php esc_html_e( 'Category', 'mdv-safety' ); ?></th>
			<td>
				<strong><?php echo esc_html( mdv_course_category_label( $post->ID ) ); ?></strong>
				<p class="description"><?php
					printf(
						/* translators: %s: link to manage categories */
						esc_html__( 'Choose it in the "Course Categories" box in the sidebar. Create, rename or delete categories under %s.', 'mdv-safety' ),
						'<a href="' . esc_url( admin_url( 'edit-tags.php?taxonomy=hs_course_category&post_type=hs_course' ) ) . '">' . esc_html__( 'Safety Courses → Course Categories', 'mdv-safety' ) . '</a>'
					);
				?></p>
			</td>
		</tr>
		<tr>
			<th><label for="mdv_level"><?php esc_html_e( 'Course Level', 'mdv-safety' ); ?></label></th>
			<td>
				<select name="mdv_level" id="mdv_level">
					<option value="Introductory" <?php selected( $level, 'Introductory' ); ?>><?php esc_html_e( 'Introductory', 'mdv-safety' ); ?></option>
					<option value="Intermediate" <?php selected( $level, 'Intermediate' ); ?>><?php esc_html_e( 'Intermediate', 'mdv-safety' ); ?></option>
					<option value="Advanced" <?php selected( $level, 'Advanced' ); ?>><?php esc_html_e( 'Advanced', 'mdv-safety' ); ?></option>
				</select>
			</td>
		</tr>
		<tr>
			<th><label for="mdv_price"><?php echo esc_html( sprintf( __( 'Price (%s)', 'mdv-safety' ), mdv_get_currency() ) ); ?></label></th>
			<td><input type="number" step="0.01" name="mdv_price" id="mdv_price" value="<?php echo esc_attr( $price ); ?>" class="regular-text"></td>
		</tr>
		<tr>
			<th><label for="mdv_duration"><?php esc_html_e( 'Duration', 'mdv-safety' ); ?></label></th>
			<td><input type="text" name="mdv_duration" id="mdv_duration" value="<?php echo esc_attr( $duration ); ?>" class="regular-text"></td>
		</tr>
		<tr>
			<th><label for="mdv_availability"><?php esc_html_e( 'Availability Summary', 'mdv-safety' ); ?></label></th>
			<td><input type="text" name="mdv_availability" id="mdv_availability" value="<?php echo esc_attr( $availability ); ?>" class="regular-text"></td>
		</tr>
		<tr>
			<th><label for="mdv_accreditation"><?php esc_html_e( 'Accreditation / Standard', 'mdv-safety' ); ?></label></th>
			<td><input type="text" name="mdv_accreditation" id="mdv_accreditation" value="<?php echo esc_attr( $accreditation ); ?>" class="regular-text"></td>
		</tr>
		<tr>
			<th><label for="mdv_audience"><?php esc_html_e( 'Who Should Attend', 'mdv-safety' ); ?></label></th>
			<td><input type="text" name="mdv_audience" id="mdv_audience" value="<?php echo esc_attr( $audience ); ?>" class="large-text"></td>
		</tr>
		<tr>
			<th><label for="mdv_outcomes"><?php esc_html_e( 'What You Will Learn (one per line)', 'mdv-safety' ); ?></label></th>
			<td><textarea name="mdv_outcomes" id="mdv_outcomes" rows="4" class="large-text"><?php echo esc_textarea( $outcomes ); ?></textarea></td>
		</tr>
		<tr>
			<th><label for="mdv_meeting_url"><?php esc_html_e( 'Live / Session Access Link', 'mdv-safety' ); ?></label></th>
			<td><input type="url" name="mdv_meeting_url" id="mdv_meeting_url" value="<?php echo esc_attr( $meeting_url ); ?>" class="large-text"></td>
		</tr>
		<tr>
			<th><label for="mdv_sessions"><?php esc_html_e( 'Session dates', 'mdv-safety' ); ?></label><p class="description" style="font-weight:400;"><?php esc_html_e( 'Face-to-face & live online. Seats go down automatically with each booking.', 'mdv-safety' ); ?></p></th>
			<td><textarea name="mdv_sessions" id="mdv_sessions" rows="4" class="large-text code"><?php echo esc_textarea( $sessions_json ); ?></textarea></td>
		</tr>
		<tr>
			<th><label for="mdv_lessons"><?php esc_html_e( 'Course modules', 'mdv-safety' ); ?></label><p class="description" style="font-weight:400;"><?php esc_html_e( 'Shown as "Course content". Add a video for pre-recorded courses.', 'mdv-safety' ); ?></p></th>
			<td><textarea name="mdv_lessons" id="mdv_lessons" rows="5" class="large-text code"><?php echo esc_textarea( $lessons_json ); ?></textarea></td>
		</tr>
		<tr>
			<th><label for="mdv_quiz"><?php esc_html_e( 'Certification quiz', 'mdv-safety' ); ?></label><p class="description" style="font-weight:400;"><?php esc_html_e( 'Pass mark 70%. Unlocks after all modules are watched.', 'mdv-safety' ); ?></p></th>
			<td><textarea name="mdv_quiz" id="mdv_quiz" rows="5" class="large-text code"><?php echo esc_textarea( $quiz_json ); ?></textarea></td>
		</tr>
	</table>
	<?php
}

/**
 * Recursively sanitize decoded JSON meta structures.
 */
function mdv_sanitize_course_json_array( $items ) {
	if ( ! is_array( $items ) ) {
		return array();
	}
	$clean = array();
	foreach ( $items as $key => $val ) {
		$safe_key = is_int( $key ) ? $key : sanitize_key( $key );
		if ( is_array( $val ) ) {
			$clean[ $safe_key ] = mdv_sanitize_course_json_array( $val );
		} elseif ( 'videoUrl' === $key ) {
			$clean[ $safe_key ] = esc_url_raw( (string) $val );
		} elseif ( is_int( $val ) || 'seats' === $key || 'correct' === $key ) {
			$clean[ $safe_key ] = intval( $val );
		} else {
			$clean[ $safe_key ] = sanitize_text_field( (string) $val );
		}
	}
	return $clean;
}

function mdv_save_course_meta( $post_id ) {
	if ( ! isset( $_POST['mdv_course_meta_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['mdv_course_meta_nonce'] ) ), 'mdv_save_course_meta' ) ) {
		return;
	}
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
		return;
	}
	if ( ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}

	$fields = array(
		'mdv_format'        => '_mdv_format',
		'mdv_level'         => '_mdv_level',
		'mdv_price'         => '_mdv_price',
		'mdv_duration'      => '_mdv_duration',
		'mdv_availability'  => '_mdv_availability',
		'mdv_accreditation' => '_mdv_accreditation',
		'mdv_audience'      => '_mdv_audience',
	);
	foreach ( $fields as $input => $meta_key ) {
		if ( isset( $_POST[ $input ] ) ) {
			update_post_meta( $post_id, $meta_key, sanitize_text_field( wp_unslash( $_POST[ $input ] ) ) );
		}
	}

	if ( isset( $_POST['mdv_outcomes'] ) ) {
		update_post_meta( $post_id, '_mdv_outcomes', sanitize_textarea_field( wp_unslash( $_POST['mdv_outcomes'] ) ) );
	}
	if ( isset( $_POST['mdv_meeting_url'] ) ) {
		update_post_meta( $post_id, '_mdv_meeting_url', esc_url_raw( wp_unslash( $_POST['mdv_meeting_url'] ) ) );
	}

	foreach ( array( 'mdv_sessions' => '_mdv_sessions', 'mdv_lessons' => '_mdv_lessons', 'mdv_quiz' => '_mdv_quiz' ) as $input => $meta_key ) {
		if ( isset( $_POST[ $input ] ) ) {
			$raw     = trim( (string) wp_unslash( $_POST[ $input ] ) );
			$decoded = '' === $raw ? array() : json_decode( $raw, true );
			if ( ! is_array( $decoded ) ) {
				// Invalid data: keep what was saved before instead of wiping it.
				set_transient( 'mdv_course_json_error_' . get_current_user_id(), $meta_key, 60 );
				continue;
			}
			update_post_meta( $post_id, $meta_key, mdv_sanitize_course_json_array( $decoded ) );
		}
	}
}
add_action( 'save_post_hs_course', 'mdv_save_course_meta' );

/**
 * Derive coarse duration bucket for archive filter sidebar.
 */
function mdv_course_duration_bucket( $duration ) {
	$lower = strtolower( (string) $duration );
	if ( str_contains( $lower, 'day' ) || str_contains( $lower, '6 hr' ) || str_contains( $lower, '8 hr' ) ) {
		return 'full_day';
	}
	if ( str_contains( $lower, '3 hr' ) || str_contains( $lower, '4 hr' ) ) {
		return '2_4_hrs';
	}
	return 'up_to_2_hrs';
}

/**
 * Exact I&G Course Card Renderer matching Lovable client design.
 */
function mdv_render_course_card( $course_id ) {
	$format       = get_post_meta( $course_id, '_mdv_format', true ) ?: 'face_to_face';
	$category     = mdv_course_category_label( $course_id );
	$level        = get_post_meta( $course_id, '_mdv_level', true ) ?: 'Introductory';
	$price        = floatval( get_post_meta( $course_id, '_mdv_price', true ) );
	$duration     = get_post_meta( $course_id, '_mdv_duration', true ) ?: 'Half day (4 hrs)';
	$availability = get_post_meta( $course_id, '_mdv_availability', true ) ?: '19 spaces · 3 dates';

	$format_labels = array(
		'face_to_face' => __( 'Face-to-Face', 'mdv-safety' ),
		'live_online'  => __( 'Live Online', 'mdv-safety' ),
		'pre_recorded' => __( 'Pre-Recorded', 'mdv-safety' ),
	);
	$badge_class = array(
		'face_to_face' => 'ig-badge-face',
		'live_online'  => 'ig-badge-live',
		'pre_recorded' => 'ig-badge-pre',
	);
	$cta_text = array(
		'face_to_face' => __( 'View Available Dates', 'mdv-safety' ),
		'live_online'  => __( 'View Live Sessions', 'mdv-safety' ),
		'pre_recorded' => __( 'Start Learning', 'mdv-safety' ),
	);

	$thumb_url = get_the_post_thumbnail_url( $course_id, 'medium_large' );
	if ( ! $thumb_url ) {
		$thumb_url = MDV_THEME_URI . '/assets/images/course_fire_marshal.jpg';
	}

	$title   = get_the_title( $course_id );
	$excerpt = wp_trim_words( get_the_excerpt( $course_id ), 18 );
	$bucket  = mdv_course_duration_bucket( $duration );

	ob_start();
	?>
	<article
		class="mdv-card mdv-course-card"
		data-format="<?php echo esc_attr( $format ); ?>"
		data-category="<?php echo esc_attr( strtoupper( $category ) ); ?>"
		data-price="<?php echo esc_attr( intval( $price ) ); ?>"
		data-duration-bucket="<?php echo esc_attr( $bucket ); ?>"
		data-level="<?php echo esc_attr( $level ); ?>"
		data-title="<?php echo esc_attr( strtolower( $title . ' ' . $excerpt . ' ' . $category ) ); ?>"
		data-name="<?php echo esc_attr( strtolower( $title ) ); ?>"
	>
		<a href="<?php echo esc_url( get_permalink( $course_id ) ); ?>" class="mdv-course-thumb">
			<img src="<?php echo esc_url( $thumb_url ); ?>" alt="<?php echo esc_attr( $title ); ?>" loading="lazy">
			<span class="ig-card-badge <?php echo esc_attr( $badge_class[ $format ] ?? 'ig-badge-face' ); ?>">
				<?php echo esc_html( $format_labels[ $format ] ?? $format ); ?>
			</span>
		</a>
		<div class="mdv-course-body">
			<div class="ig-course-cat"><?php echo esc_html( $category ); ?></div>
			<h3 class="mdv-course-title">
				<a href="<?php echo esc_url( get_permalink( $course_id ) ); ?>"><?php echo esc_html( $title ); ?></a>
			</h3>
			<p class="mdv-course-excerpt"><?php echo esc_html( $excerpt ); ?></p>
			<div class="mdv-course-meta">
				<span class="ig-meta-item"><?php echo mdv_icon( 'clock' ); ?> <?php echo esc_html( $duration ); ?></span>
				<?php if ( 'pre_recorded' === $format ) : ?>
					<span class="ig-meta-item ig-meta-instant"><?php echo mdv_icon( 'zap' ); ?> <?php echo esc_html( $availability ); ?></span>
				<?php else : ?>
					<span class="ig-meta-item"><?php echo mdv_icon( 'users' ); ?> <?php echo esc_html( $availability ); ?></span>
				<?php endif; ?>
			</div>
			<div class="mdv-course-footer">
				<div>
					<?php if ( floatval( $price ) > 0 ) : ?>
						<strong class="mdv-price"><?php echo esc_html( mdv_currency_symbol() . intval( $price ) ); ?></strong><?php if ( '1' === (string) get_option( 'mdv_show_sample_prices', '1' ) ) : ?><span class="ig-price-note"><?php esc_html_e( 'sample', 'mdv-safety' ); ?></span><?php endif; ?>
					<?php else : ?>
						<strong class="mdv-price" style="font-size:0.95rem;"><?php esc_html_e( 'Price on request', 'mdv-safety' ); ?></strong>
					<?php endif; ?>
				</div>
				<a href="<?php echo esc_url( get_permalink( $course_id ) ); ?>" class="mdv-btn mdv-btn-outline" style="padding:0.45rem 0.95rem;font-size:0.78rem;">
					<?php echo esc_html( $cta_text[ $format ] ?? __( 'Book Course', 'mdv-safety' ) ); ?>
				</a>
			</div>
		</div>
	</article>
	<?php
	return ob_get_clean();
}

/**
 * Visual editors (sessions / modules / quiz) on the course edit screen.
 */
add_action( 'admin_enqueue_scripts', function( $hook ) {
	$screen = get_current_screen();
	if ( ! $screen || 'hs_course' !== $screen->post_type || ! in_array( $hook, array( 'post.php', 'post-new.php' ), true ) ) {
		return;
	}
	wp_enqueue_media();
	$file = MDV_THEME_DIR . '/assets/js/admin-course.js';
	wp_enqueue_script( 'mdv-admin-course', MDV_THEME_URI . '/assets/js/admin-course.js', array(), MDV_THEME_VERSION . '.' . ( file_exists( $file ) ? filemtime( $file ) : '0' ), true );
	wp_add_inline_style( 'wp-admin', '
		.mdv-rep-list{display:flex;flex-direction:column;gap:10px;margin-bottom:6px}
		.mdv-rep-row{border:1px solid #dcdcde;border-radius:8px;background:#fff}
		.mdv-rep-head{display:flex;justify-content:space-between;align-items:center;padding:8px 12px;border-bottom:1px solid #f0f0f1;background:#f6f7f7;border-radius:8px 8px 0 0}
		.mdv-rep-actions{display:flex;gap:10px}
		.mdv-rep-del{color:#b32d2e!important}
		.mdv-rep-body{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px 14px;padding:12px}
		.mdv-rep-field{display:flex;flex-direction:column;gap:4px;font-weight:600}
		.mdv-rep-field.is-wide,.mdv-rep-options.is-wide{grid-column:1/-1}
		.mdv-rep-field .button{align-self:flex-start;margin-top:4px}
		.mdv-rep-options{display:flex;flex-direction:column;gap:6px;font-weight:600}
		.mdv-rep-option{display:flex;align-items:center;gap:8px;font-weight:400}
		.mdv-rep-warn{color:#b32d2e;font-weight:600}
	' );
} );

add_action( 'admin_notices', function() {
	$key = 'mdv_course_json_error_' . get_current_user_id();
	$bad = get_transient( $key );
	if ( $bad ) {
		delete_transient( $key );
		echo '<div class="notice notice-error"><p>' . esc_html__( 'Some course data (sessions, modules or quiz) was not in a valid format, so the previous version was kept. Please check it and save again.', 'mdv-safety' ) . '</p></div>';
	}
} );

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
	$price         = get_post_meta( $post->ID, '_mdv_price', true ) ?: '95';
	$duration      = get_post_meta( $post->ID, '_mdv_duration', true ) ?: 'Half day (4 hrs)';
	$availability  = get_post_meta( $post->ID, '_mdv_availability', true ) ?: '19 spaces · 3 dates';
	$accreditation = get_post_meta( $post->ID, '_mdv_accreditation', true ) ?: 'OHSA Malta Accredited';
	$audience      = get_post_meta( $post->ID, '_mdv_audience', true ) ?: 'All employees, new starters and supervisors.';
	$outcomes      = get_post_meta( $post->ID, '_mdv_outcomes', true ) ?: "Understand key workplace hazards and legal duties\nFollow emergency and evacuation procedures\nUse safety equipment safely and responsibly\nCarry out basic workplace risk checks";
	$meeting_url   = get_post_meta( $post->ID, '_mdv_meeting_url', true ) ?: 'https://meet.igacademy.mt/live-room';
	$sessions      = get_post_meta( $post->ID, '_mdv_sessions', true );
	$sessions_json = is_array( $sessions ) ? wp_json_encode( $sessions, JSON_PRETTY_PRINT ) : ( $sessions ?: '[{"date":"12 Nov 2026","time":"09:00-13:00","location":"Training Centre, Room A","seats":6}]' );
	$lessons       = get_post_meta( $post->ID, '_mdv_lessons', true );
	$lessons_json  = is_array( $lessons ) ? wp_json_encode( $lessons, JSON_PRETTY_PRINT ) : ( $lessons ?: '[{"id":"m1","title":"Module 1: Regulatory Framework","duration":"12:00","videoUrl":"https://commondatastorage.googleapis.com/gtv-videos-bucket/sample/ForBiggerBlazes.mp4"}]' );
	$quiz          = get_post_meta( $post->ID, '_mdv_quiz', true );
	$quiz_json     = is_array( $quiz ) ? wp_json_encode( $quiz, JSON_PRETTY_PRINT ) : ( $quiz ?: '[{"question":"What is the primary duty of an appointed Fire Marshal?","options":["Evacuation coordination and raising alarm","Fighting structural fires alone","Locking all exits","Ignoring false alarms"],"correct":0}]' );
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
			<th><label for="mdv_category"><?php esc_html_e( 'Category Label', 'mdv-safety' ); ?></label></th>
			<td><input type="text" name="mdv_category" id="mdv_category" value="<?php echo esc_attr( $category ); ?>" class="regular-text"></td>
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
			<th><label for="mdv_price"><?php esc_html_e( 'Price (EUR)', 'mdv-safety' ); ?></label></th>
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
			<th><label for="mdv_sessions"><?php esc_html_e( 'Available Sessions (JSON)', 'mdv-safety' ); ?></label></th>
			<td><textarea name="mdv_sessions" id="mdv_sessions" rows="4" class="large-text code"><?php echo esc_textarea( $sessions_json ); ?></textarea></td>
		</tr>
		<tr>
			<th><label for="mdv_lessons"><?php esc_html_e( 'Pre-Recorded Video Modules (JSON)', 'mdv-safety' ); ?></label></th>
			<td><textarea name="mdv_lessons" id="mdv_lessons" rows="5" class="large-text code"><?php echo esc_textarea( $lessons_json ); ?></textarea></td>
		</tr>
		<tr>
			<th><label for="mdv_quiz"><?php esc_html_e( 'Automatic Post-Course Quiz (JSON)', 'mdv-safety' ); ?></label></th>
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
		'mdv_category'      => '_mdv_category',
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
			$decoded = json_decode( wp_unslash( $_POST[ $input ] ), true );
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
	$category     = get_post_meta( $course_id, '_mdv_category', true ) ?: 'SAFETY TRAINING';
	$level        = get_post_meta( $course_id, '_mdv_level', true ) ?: 'Introductory';
	$price        = floatval( get_post_meta( $course_id, '_mdv_price', true ) ?: 95 );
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
					<strong class="mdv-price">&euro;<?php echo esc_html( intval( $price ) ); ?></strong><span class="ig-price-note"><?php esc_html_e( 'sample', 'mdv-safety' ); ?></span>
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

<?php
/**
 * One-Click Starter Setup: Imports Theme Images, Creates Exact 8 I&G Courses & All Elementor Pages
 *
 * @package MDV_Safety_Training
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'admin_menu', function() {
	add_theme_page(
		__( 'Safety Theme Setup', 'mdv-safety' ),
		__( 'Safety Theme Setup', 'mdv-safety' ),
		'manage_options',
		'mdv-theme-setup',
		'mdv_render_theme_setup_page'
	);
} );

function mdv_import_theme_image_to_media_library( $filename, $title = '' ) {
	$existing = get_posts( array(
		'post_type'  => 'attachment',
		'meta_key'   => '_mdv_source_asset',
		'meta_value' => $filename,
		'fields'     => 'ids',
	) );
	if ( ! empty( $existing ) ) {
		return intval( $existing[0] );
	}

	$src = MDV_THEME_DIR . '/assets/images/' . $filename;
	if ( ! file_exists( $src ) ) {
		return 0;
	}

	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/image.php';
	require_once ABSPATH . 'wp-admin/includes/media.php';

	$upload = wp_upload_bits( $filename, null, file_get_contents( $src ) );
	if ( ! empty( $upload['error'] ) ) {
		return 0;
	}

	$filetype  = wp_check_filetype( $filename );
	$attach_id = wp_insert_attachment( array(
		'post_mime_type' => $filetype['type'] ?: 'image/jpeg',
		'post_title'     => $title ?: sanitize_file_name( $filename ),
		'post_content'   => '',
		'post_status'    => 'inherit',
	), $upload['file'] );

	if ( $attach_id ) {
		$meta = wp_generate_attachment_metadata( $attach_id, $upload['file'] );
		wp_update_attachment_metadata( $attach_id, $meta );
		update_post_meta( $attach_id, '_mdv_source_asset', $filename );
	}
	return intval( $attach_id );
}

function mdv_find_course_by_title( $title ) {
	$q = new WP_Query( array(
		'post_type'      => 'hs_course',
		'title'          => $title,
		'posts_per_page' => 1,
		'post_status'    => 'any',
		'fields'         => 'ids',
	) );
	return ! empty( $q->posts ) ? intval( $q->posts[0] ) : 0;
}

/**
 * Helper to wrap a single Elementor widget into a full-width Elementor section JSON.
 */
function mdv_wrap_elementor_widget( $prefix, $widget_type, $settings = array() ) {
	return array(
		array(
			'id'       => $prefix . 'sec',
			'elType'   => 'section',
			'settings' => array( 'layout' => 'full_width' ),
			'elements' => array(
				array(
					'id'       => $prefix . 'col',
					'elType'   => 'column',
					'settings' => array( '_column_size' => 100 ),
					'elements' => array(
						array(
							'id'         => $prefix . 'w1',
							'elType'     => 'widget',
							'widgetType' => $widget_type,
							'settings'   => $settings,
						),
					),
				),
			),
		),
	);
}

function mdv_run_demo_import() {
	$img_hero      = mdv_import_theme_image_to_media_library( 'ig_hero_classroom.jpg', 'I&G Training Classroom' );
	$img_live      = mdv_import_theme_image_to_media_library( 'ig_live_online_webinar.jpg', 'Live Online Training Webinar' );
	$img_fire      = mdv_import_theme_image_to_media_library( 'course_fire_marshal.jpg', 'Fire Safety Awareness' );
	$img_first_aid = mdv_import_theme_image_to_media_library( 'course_first_aid.jpg', 'Emergency First Aid at Work' );
	$img_height    = mdv_import_theme_image_to_media_library( 'course_working_height.jpg', 'Workplace Safety' );
	$img_online    = mdv_import_theme_image_to_media_library( 'course_online_learning.jpg', 'Manual Handling Online' );

	$sample_courses = array(
		array(
			'title'        => 'Fire Safety Awareness',
			'category'     => 'FIRE SAFETY',
			'level'        => 'Introductory',
			'format'       => 'face_to_face',
			'price'        => '95',
			'duration'     => 'Half day (4 hrs)',
			'availability' => '19 spaces · 3 dates',
			'thumb'        => $img_fire,
			'excerpt'      => 'Prevent, respond to and evacuate safely from workplace fires.',
		),
		array(
			'title'        => 'Emergency First Aid at Work',
			'category'     => 'FIRST AID',
			'level'        => 'Introductory',
			'format'       => 'face_to_face',
			'price'        => '145',
			'duration'     => '1 day (6 hrs)',
			'availability' => '13 spaces · 2 dates',
			'thumb'        => $img_first_aid,
			'excerpt'      => 'Hands-on first aid skills, CPR and AED use for the workplace.',
		),
		array(
			'title'        => 'Manual Handling',
			'category'     => 'MANUAL HANDLING',
			'level'        => 'Introductory',
			'format'       => 'pre_recorded',
			'price'        => '35',
			'duration'     => '90 minutes',
			'availability' => 'Instant access',
			'thumb'        => $img_online,
			'excerpt'      => 'Lift, carry and move loads safely to prevent injury.',
		),
		array(
			'title'        => 'Risk Assessment Essentials',
			'category'     => 'RISK MANAGEMENT',
			'level'        => 'Intermediate',
			'format'       => 'live_online',
			'price'        => '85',
			'duration'     => '3 hrs live',
			'availability' => '34 spaces · 2 dates',
			'thumb'        => $img_live,
			'excerpt'      => 'Plan, record and review risk assessments with confidence.',
		),
		array(
			'title'        => 'Workplace Health & Safety',
			'category'     => 'WORKPLACE SAFETY',
			'level'        => 'Introductory',
			'format'       => 'pre_recorded',
			'price'        => '45',
			'duration'     => '2 hrs',
			'availability' => 'Instant access',
			'thumb'        => $img_height,
			'excerpt'      => 'The essentials every employee needs to stay safe at work.',
		),
		array(
			'title'        => 'Mental Health Awareness',
			'category'     => 'HEALTH & WELLBEING',
			'level'        => 'Introductory',
			'format'       => 'live_online',
			'price'        => '75',
			'duration'     => '3 hrs live',
			'availability' => '8 spaces · 1 dates',
			'thumb'        => $img_live,
			'excerpt'      => 'Recognise signs of stress and support colleagues effectively.',
		),
		array(
			'title'        => 'Fire Marshal / Warden',
			'category'     => 'FIRE SAFETY',
			'level'        => 'Intermediate',
			'format'       => 'face_to_face',
			'price'        => '165',
			'duration'     => '1 day (6 hrs)',
			'availability' => '7 spaces · 1 dates',
			'thumb'        => $img_fire,
			'excerpt'      => 'Lead evacuations and keep your premises fire-ready.',
		),
		array(
			'title'        => 'COSHH Awareness',
			'category'     => 'WORKPLACE SAFETY',
			'level'        => 'Introductory',
			'format'       => 'pre_recorded',
			'price'        => '30',
			'duration'     => '60 minutes',
			'availability' => 'Instant access',
			'thumb'        => $img_online,
			'excerpt'      => 'Work safely with hazardous substances.',
		),
	);

	foreach ( $sample_courses as $c ) {
		if ( mdv_find_course_by_title( $c['title'] ) ) {
			continue;
		}
		$cid = wp_insert_post( array(
			'post_type'    => 'hs_course',
			'post_title'   => $c['title'],
			'post_content' => '',
			'post_excerpt' => $c['excerpt'],
			'post_status'  => 'publish',
		) );
		if ( $cid ) {
			update_post_meta( $cid, '_mdv_format', $c['format'] );
			update_post_meta( $cid, '_mdv_category', $c['category'] );
			update_post_meta( $cid, '_mdv_level', $c['level'] );
			update_post_meta( $cid, '_mdv_price', $c['price'] );
			update_post_meta( $cid, '_mdv_duration', $c['duration'] );
			update_post_meta( $cid, '_mdv_availability', $c['availability'] );
			update_post_meta( $cid, '_mdv_accreditation', 'OHSA Malta & EU Directive' );
			update_post_meta( $cid, '_mdv_sessions', array(
				array( 'date' => '12 Nov 2026', 'time' => '09:00-13:00', 'location' => $c['format'] === 'live_online' ? 'Live Interactive Webinar' : 'Training Centre, Room A', 'seats' => 6 ),
				array( 'date' => '26 Nov 2026', 'time' => '09:00-13:00', 'location' => $c['format'] === 'live_online' ? 'Live Interactive Webinar' : 'Training Centre, Room A', 'seats' => 11 ),
				array( 'date' => '10 Dec 2026', 'time' => '13:30-17:30', 'location' => $c['format'] === 'live_online' ? 'Live Interactive Webinar' : 'Client site (on request)', 'seats' => 2 ),
			) );
			update_post_meta( $cid, '_mdv_lessons', array(
				array( 'id' => 'm1', 'title' => 'Module 1 · Foundations', 'duration' => '12:30', 'videoUrl' => 'https://commondatastorage.googleapis.com/gtv-videos-bucket/sample/ForBiggerBlazes.mp4' ),
				array( 'id' => 'm2', 'title' => 'Module 2 · In Practice', 'duration' => '15:10', 'videoUrl' => 'https://commondatastorage.googleapis.com/gtv-videos-bucket/sample/ForBiggerEscapes.mp4' ),
				array( 'id' => 'm3', 'title' => 'Module 3 · Assessment', 'duration' => '11:45', 'videoUrl' => 'https://commondatastorage.googleapis.com/gtv-videos-bucket/sample/ForBiggerFun.mp4' ),
			) );
			update_post_meta( $cid, '_mdv_quiz', array(
				array( 'question' => 'What is the first step in workplace risk assessment?', 'options' => array( 'Identify the hazards', 'Order new helmets immediately', 'Ignore minor spills', 'Wait for an audit' ), 'correct' => 0 ),
				array( 'question' => 'When is the post-course quiz unlocked on this platform?', 'options' => array( 'Automatically once all modules reach 100%', 'Only after 30 days', 'By manual fax request', 'Never' ), 'correct' => 0 ),
			) );
			if ( $c['thumb'] ) {
				set_post_thumbnail( $cid, $c['thumb'] );
			}
		}
	}

	$hero_url   = $img_hero ? wp_get_attachment_url( $img_hero ) : MDV_THEME_URI . '/assets/images/ig_hero_classroom.jpg';
	$live_url   = $img_live ? wp_get_attachment_url( $img_live ) : MDV_THEME_URI . '/assets/images/ig_live_online_webinar.jpg';
	$online_url = $img_online ? wp_get_attachment_url( $img_online ) : MDV_THEME_URI . '/assets/images/course_online_learning.jpg';
	$fire_url   = $img_fire ? wp_get_attachment_url( $img_fire ) : MDV_THEME_URI . '/assets/images/course_fire_marshal.jpg';

	$home_elementor_data = array(
		array(
			'id'       => 'igsec1',
			'elType'   => 'section',
			'settings' => array( 'layout' => 'full_width' ),
			'elements' => array(
				array(
					'id'       => 'igcol1',
					'elType'   => 'column',
					'settings' => array( '_column_size' => 100 ),
					'elements' => array(
						array(
							'id' => 'ighero1', 'elType' => 'widget', 'widgetType' => 'mdv_hero_banner',
							'settings' => array(
								'title'      => 'Initiative to Grow',
								'gold_sub'   => 'Building Skills. Creating Opportunities.',
								'subtitle'   => 'Discover professional Health & Safety courses designed for individuals and businesses. Learn online, attend live sessions or train in person — all from one simple platform.',
								'cta_text'   => 'Explore Courses',
								'hero_image' => array( 'id' => $img_hero, 'url' => $hero_url ),
							),
						),
						array(
							'id' => 'igfmt1', 'elType' => 'widget', 'widgetType' => 'mdv_training_formats',
							'settings' => array(
								'card1_img' => array( 'id' => $img_hero, 'url' => $hero_url ),
								'card2_img' => array( 'id' => $img_live, 'url' => $live_url ),
								'card3_img' => array( 'id' => $img_online, 'url' => $online_url ),
							),
						),
						array( 'id' => 'igcat1', 'elType' => 'widget', 'widgetType' => 'mdv_course_catalog', 'settings' => array( 'posts_count' => 6 ) ),
						array( 'id' => 'ighow1', 'elType' => 'widget', 'widgetType' => 'mdv_how_it_works', 'settings' => array() ),
						array( 'id' => 'igbiz1', 'elType' => 'widget', 'widgetType' => 'mdv_trust_cta', 'settings' => array() ),
						array( 'id' => 'igwhy1', 'elType' => 'widget', 'widgetType' => 'mdv_why_academy', 'settings' => array() ),
						array( 'id' => 'igtest1', 'elType' => 'widget', 'widgetType' => 'mdv_testimonials_logos', 'settings' => array() ),
						array( 'id' => 'igfaq1', 'elType' => 'widget', 'widgetType' => 'mdv_faq_accordion', 'settings' => array() ),
					),
				),
			),
		),
	);

	$pages = array(
		'Home' => array(
			'slug'      => 'home',
			'elementor' => $home_elementor_data,
			'content'   => '[mdv_hero_section][mdv_training_formats][mdv_course_catalog][mdv_how_it_works][mdv_trust_section][mdv_why_academy][mdv_testimonials_logos][mdv_faq_accordion]',
			'is_front'  => true,
		),
		'Course Player' => array(
			'slug'      => 'course-player',
			'elementor' => mdv_wrap_elementor_widget( 'igp', 'mdv_course_player', array( 'heading' => 'Online Pre-Recorded Course & Automatic Quiz' ) ),
			'content'   => '[mdv_course_player]',
		),
		'Business Portal' => array(
			'slug'      => 'business-portal',
			'elementor' => mdv_wrap_elementor_widget( 'igb', 'mdv_business_portal', array() ),
			'content'   => '[mdv_business_portal]',
		),
		'About Us' => array(
			'slug'      => 'about',
			'elementor' => mdv_wrap_elementor_widget( 'iga', 'mdv_about_page', array( 'story_image' => array( 'id' => $img_fire, 'url' => $fire_url ) ) ),
			'content'   => '[mdv_about_page]',
		),
		'Contact' => array(
			'slug'      => 'contact',
			'elementor' => mdv_wrap_elementor_widget( 'igc', 'mdv_contact_page', array() ),
			'content'   => '[mdv_contact_page]',
		),
		'How It Works' => array(
			'slug'      => 'how-it-works',
			'elementor' => mdv_wrap_elementor_widget( 'ighw', 'mdv_how_it_works_page', array() ),
			'content'   => '[mdv_how_it_works_page]',
		),
		'FAQs' => array(
			'slug'      => 'faqs',
			'elementor' => mdv_wrap_elementor_widget( 'igfq', 'mdv_faqs_page', array() ),
			'content'   => '[mdv_faqs_page]',
		),
		'Login' => array(
			'slug'      => 'login',
			'elementor' => mdv_wrap_elementor_widget( 'igl', 'mdv_login_portal', array() ),
			'content'   => '[mdv_login_page]',
		),
		'Privacy Policy' => array(
			'slug'      => 'privacy-policy',
			'elementor' => mdv_wrap_elementor_widget( 'igpp', 'text-editor', array( 'editor' => '<h2>Privacy Policy</h2><p>I&amp;G Training Academy respects your privacy and processes personal booking and training records in compliance with GDPR.</p>' ) ),
			'content'   => '<h2>Privacy Policy</h2><p>I&amp;G Training Academy respects your privacy and processes personal booking and training records in compliance with GDPR.</p>',
			'template'  => 'page.php',
		),
		'Terms' => array(
			'slug'      => 'terms',
			'elementor' => mdv_wrap_elementor_widget( 'igtm', 'text-editor', array( 'editor' => '<h2>Terms &amp; Conditions</h2><p>Course bookings can be rescheduled up to 48 hours before session start. Certificates are issued upon successful completion.</p>' ) ),
			'content'   => '<h2>Terms &amp; Conditions</h2><p>Course bookings can be rescheduled up to 48 hours before session start. Certificates are issued upon successful completion.</p>',
			'template'  => 'page.php',
		),
		'Cookies' => array(
			'slug'      => 'cookies',
			'elementor' => mdv_wrap_elementor_widget( 'igck', 'text-editor', array( 'editor' => '<h2>Cookie Policy</h2><p>We use essential cookies to keep your session and course progress working smoothly.</p>' ) ),
			'content'   => '<h2>Cookie Policy</h2><p>We use essential cookies to keep your session and course progress working smoothly.</p>',
			'template'  => 'page.php',
		),
	);

	foreach ( $pages as $title => $cfg ) {
		$existing = get_page_by_path( $cfg['slug'] );
		$pid      = $existing ? $existing->ID : wp_insert_post( array(
			'post_type'    => 'page',
			'post_title'   => $title,
			'post_name'    => $cfg['slug'],
			'post_content' => $cfg['content'],
			'post_status'  => 'publish',
		) );
		if ( $pid ) {
			if ( $existing ) {
				wp_update_post( array(
					'ID'           => $pid,
					'post_content' => $cfg['content'],
				) );
			}
			update_post_meta( $pid, '_wp_page_template', $cfg['template'] ?? 'page-elementor-fullwidth.php' );
			if ( ! empty( $cfg['elementor'] ) ) {
				update_post_meta( $pid, '_elementor_edit_mode', 'builder' );
				update_post_meta( $pid, '_elementor_template_type', 'wp-page' );
				update_post_meta( $pid, '_elementor_version', '3.20.0' );
				update_post_meta( $pid, '_elementor_data', wp_slash( wp_json_encode( $cfg['elementor'] ) ) );
			}
			if ( ! empty( $cfg['is_front'] ) ) {
				update_option( 'show_on_front', 'page' );
				update_option( 'page_on_front', $pid );
			}
		}
	}

	if ( class_exists( '\Elementor\Plugin' ) ) {
		\Elementor\Plugin::$instance->files_manager->clear_cache();
	}
}

function mdv_render_theme_setup_page() {
	if ( isset( $_POST['mdv_import_demo'] ) && check_admin_referer( 'mdv_demo_nonce' ) ) {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Unauthorized.', 'mdv-safety' ) );
		}
		mdv_run_demo_import();
		echo '<div class="notice notice-success"><p><strong>I&amp;G Training Academy Starter Pages (Elementor Ready), Media Assets, and 8 Courses imported!</strong> Open any page (Home, About Us, Contact, Business Portal, How It Works, FAQs, Login) &rarr; <strong>Edit with Elementor</strong> to customize any text or image.</p></div>';
	}
	?>
	<div class="wrap" style="max-width:760px;">
		<h1><?php esc_html_e( 'I&G Training Academy — Elementor Starter Setup', 'mdv-safety' ); ?></h1>
		<p><?php esc_html_e( 'Click below to import all starter images into your WordPress Media Library, create the 8 Health & Safety courses, and populate Home, Course Player, Business Portal, About Us, Contact, How It Works, FAQs, Login, and Legal pages with editable Elementor widgets.', 'mdv-safety' ); ?></p>
		<form method="post">
			<?php wp_nonce_field( 'mdv_demo_nonce' ); ?>
			<p><button type="submit" name="mdv_import_demo" class="button button-primary button-hero"><?php esc_html_e( 'Import Elementor Starter Pages & Courses', 'mdv-safety' ); ?></button></p>
		</form>
	</div>
	<?php
}

<?php
/**
 * Front Page Template - Exact I&G Training Academy Client Design (Elementor or Fallback)
 *
 * @package MDV_Safety_Training
 */
get_header();

$post_id      = get_queried_object_id();
$is_elementor = $post_id && get_post_meta( $post_id, '_elementor_edit_mode', true ) === 'builder';

if ( $is_elementor ) {
	while ( have_posts() ) :
		the_post();
		the_content();
	endwhile;
} else {
	?>
	<main>
		<?php
		echo do_shortcode( '[mdv_hero_section]' );
		echo do_shortcode( '[mdv_training_formats]' );
		echo do_shortcode( '[mdv_course_catalog]' );
		echo do_shortcode( '[mdv_how_it_works]' );
		echo do_shortcode( '[mdv_trust_section]' );
		echo do_shortcode( '[mdv_why_academy]' );
		echo do_shortcode( '[mdv_testimonials_logos]' );
		echo do_shortcode( '[mdv_faq_accordion]' );
		?>
	</main>
	<?php
}

get_footer();

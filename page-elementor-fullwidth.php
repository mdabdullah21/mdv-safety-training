<?php
/**
 * Template Name: Elementor Full Width (MDV)
 * Template Post Type: page, hs_course
 *
 * @package MDV_Safety_Training
 */
get_header();
?>
<main id="primary" class="mdv-elementor-fullwidth">
	<?php
	while ( have_posts() ) :
		the_post();
		the_content();
	endwhile;
	?>
</main>
<?php
get_footer();

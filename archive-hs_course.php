<?php
/**
 * Courses Archive Template - Renders Exact I&G Course Catalogue
 *
 * @package MDV_Safety_Training
 */
get_header();
?>
<main id="primary">
	<?php echo mdv_render_course_catalogue_section(); ?>
</main>
<?php
get_footer();

<?php
/**
 * Default Page & Fallback Template (Fully Elementor Compatible)
 *
 * @package MDV_Safety_Training
 */
get_header();
?>
<main id="primary" class="mdv-main-content">
	<?php
	while ( have_posts() ) :
		the_post();
		$is_elementor = get_post_meta( get_the_ID(), '_elementor_edit_mode', true ) === 'builder';
		if ( $is_elementor ) {
			the_content();
		} else {
			?>
			<div class="mdv-container" style="padding-top:48px;padding-bottom:64px;">
				<h1 style="font-size:clamp(2rem,3.5vw,2.75rem);margin-bottom:24px;"><?php the_title(); ?></h1>
				<div class="mdv-prose">
					<?php the_content(); ?>
				</div>
			</div>
			<?php
		}
	endwhile;
	?>
</main>
<?php
get_footer();

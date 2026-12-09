<?php
/**
 * Main Index Fallback Template
 *
 * @package MDV_Safety_Training
 */
get_header();
?>
<main class="mdv-container" style="padding:48px 24px;">
	<?php if ( have_posts() ) : ?>
		<div class="mdv-course-grid">
			<?php while ( have_posts() ) : the_post(); ?>
				<article class="mdv-card" style="padding:24px;">
					<h2 style="font-size:20px;margin-bottom:10px;">
						<a href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
					</h2>
					<p style="color:#475569;font-size:14px;"><?php echo esc_html( wp_trim_words( get_the_excerpt(), 24 ) ); ?></p>
					<a href="<?php the_permalink(); ?>" class="mdv-btn mdv-btn-outline" style="margin-top:12px;">
						<?php esc_html_e( 'Read More', 'mdv-safety' ); ?>
					</a>
				</article>
			<?php endwhile; ?>
		</div>
	<?php else : ?>
		<p><?php esc_html_e( 'No content found.', 'mdv-safety' ); ?></p>
	<?php endif; ?>
</main>
<?php
get_footer();

<?php
/**
 * Template Name: Wide page
 *
 * Full container width, used for the organiser dashboard.
 */

get_header();

while ( have_posts() ) :
	the_post();
	?>
	<section class="section section--first">
		<div class="container">
			<?php the_content(); ?>
		</div>
	</section>
	<?php
endwhile;

get_footer();

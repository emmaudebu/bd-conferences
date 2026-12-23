<?php
/**
 * Template Name: Canvas
 *
 * A blank page: the block editor content only, without the site header, menu or footer.
 * Full-width blocks reach the edges of the screen.
 */

get_header( 'canvas' );

while ( have_posts() ) :
	the_post();
	?>
	<div class="entry-content entry-content--canvas">
		<?php the_content(); ?>
	</div>
	<?php
endwhile;

get_footer( 'canvas' );

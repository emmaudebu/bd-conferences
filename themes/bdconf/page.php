<?php
/**
 * Default page.
 */

get_header();

while ( have_posts() ) :
	the_post();
	$is_dashboard = has_shortcode( get_post()->post_content, 'bd_organiser_dashboard' );
	?>
	<header class="page-hero page-hero--compact">
		<div class="container">
			<h1 class="page-hero__title"><?php the_title(); ?></h1>
		</div>
	</header>
	<section class="section">
		<div class="container<?php echo $is_dashboard ? '' : ' container--narrow prose'; ?>">
			<?php the_content(); ?>
		</div>
	</section>
	<?php
endwhile;

get_footer();

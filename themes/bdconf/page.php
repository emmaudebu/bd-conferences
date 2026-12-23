<?php
/**
 * Default page: dark hero with the title, then block content.
 *
 * Content is built from core blocks; top-level blocks sit in a reading column,
 * "wide" blocks span the container and "full width" blocks span the screen.
 */

get_header();

while ( have_posts() ) :
	the_post();
	$is_dashboard = has_shortcode( get_post()->post_content, 'bd_organiser_dashboard' );
	$parent_id    = wp_get_post_parent_id( get_the_ID() );
	if ( $is_dashboard ) :
		// The dashboard draws its own welcome header.
		?>
		<section class="section section--first dash-page">
			<div class="container"><?php the_content(); ?></div>
		</section>
		<?php
		continue;
	endif;
	?>
	<header class="page-hero<?php echo has_post_thumbnail() ? ' page-hero--image' : ''; ?>">
		<?php if ( has_post_thumbnail() ) : ?>
			<div class="page-hero__bg"><?php the_post_thumbnail( 'bdc-wide', array( 'alt' => '' ) ); ?></div>
		<?php endif; ?>
		<div class="container">
			<?php if ( $parent_id ) : ?>
				<nav class="crumbs" aria-label="<?php esc_attr_e( 'Breadcrumb', 'bdconf' ); ?>">
					<a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Home', 'bdconf' ); ?></a>
					<span>/</span>
					<a href="<?php echo esc_url( get_permalink( $parent_id ) ); ?>"><?php echo esc_html( get_the_title( $parent_id ) ); ?></a>
				</nav>
			<?php else : ?>
				<p class="kicker kicker--light page-hero__kicker"><?php bloginfo( 'name' ); ?></p>
			<?php endif; ?>
			<h1 class="page-hero__title"><?php the_title(); ?></h1>
			<?php if ( has_excerpt() ) : ?>
				<p class="page-hero__lead"><?php echo esc_html( get_the_excerpt() ); ?></p>
			<?php endif; ?>
		</div>
	</header>

	<div class="entry-content">
		<?php the_content(); ?>
	</div>

	<?php
	get_template_part( 'template-parts/page-siblings' );
endwhile;

get_footer();

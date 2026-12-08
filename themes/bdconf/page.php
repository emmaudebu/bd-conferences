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
	$related = bdc_related_pages( get_the_ID() );
	if ( $related['pages'] ) :
		?>
		<section class="siblings" aria-labelledby="siblings-title">
			<div class="container">
				<div class="section-head">
					<div>
						<p class="kicker"><?php esc_html_e( 'Keep exploring', 'bdconf' ); ?></p>
						<h2 class="section-title section-title--sm" id="siblings-title"><?php echo esc_html( $related['title'] ); ?></h2>
					</div>
					<?php if ( $related['url'] ) : ?>
						<a class="link-arrow" href="<?php echo esc_url( $related['url'] ); ?>"><?php esc_html_e( 'See all', 'bdconf' ); ?> <?php echo bdc_icon( 'arrow' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
					<?php endif; ?>
				</div>
				<div class="siblings__grid">
					<?php foreach ( $related['pages'] as $page ) : ?>
						<a class="sibling" href="<?php echo esc_url( get_permalink( $page ) ); ?>">
							<?php $cover = bdc_page_cover( $page->ID ); ?>
							<?php if ( $cover ) : ?>
								<img src="<?php echo esc_url( $cover ); ?>" alt="" loading="lazy">
							<?php endif; ?>
							<span><?php echo esc_html( get_the_title( $page ) ); ?></span>
						</a>
					<?php endforeach; ?>
				</div>
			</div>
		</section>
		<?php
	endif;
endwhile;

get_footer();

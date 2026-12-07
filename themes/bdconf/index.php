<?php
/**
 * Fallback: blog, search and generic archives.
 */

get_header();
?>

<header class="page-hero page-hero--compact">
	<div class="container">
		<h1 class="page-hero__title">
			<?php
			if ( is_search() ) {
				/* translators: %s: search query */
				printf( esc_html__( 'Results for “%s”', 'bdconf' ), esc_html( get_search_query() ) );
			} elseif ( is_archive() ) {
				the_archive_title();
			} else {
				esc_html_e( 'News & insights', 'bdconf' );
			}
			?>
		</h1>
	</div>
</header>

<section class="section">
	<div class="container">
		<?php if ( have_posts() ) : ?>
			<div class="post-grid">
				<?php
				while ( have_posts() ) :
					the_post();
					?>
					<article <?php post_class( 'post-card' ); ?>>
						<?php if ( has_post_thumbnail() ) : ?>
							<a class="post-card__media" href="<?php the_permalink(); ?>" tabindex="-1" aria-hidden="true"><?php the_post_thumbnail( 'bdc-card', array( 'loading' => 'lazy' ) ); ?></a>
						<?php endif; ?>
						<p class="post-card__date"><?php echo esc_html( get_the_date() ); ?></p>
						<h2 class="post-card__title"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
						<p><?php echo esc_html( get_the_excerpt() ); ?></p>
					</article>
				<?php endwhile; ?>
			</div>
			<?php the_posts_pagination( array( 'mid_size' => 1 ) ); ?>
		<?php else : ?>
			<div class="empty-state"><p><?php esc_html_e( 'Nothing found.', 'bdconf' ); ?></p></div>
		<?php endif; ?>
	</div>
</section>

<?php
get_footer();

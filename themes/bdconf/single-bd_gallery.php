<?php
/**
 * One gallery: a hero with the event details, the photo mosaic (opens the
 * full-screen viewer in main.js), share buttons and more galleries.
 */

get_header();

while ( have_posts() ) :
	the_post();
	$gallery_id = get_the_ID();
	$info       = bde_gallery_info( $gallery_id );
	$title      = rawurlencode( html_entity_decode( get_the_title(), ENT_QUOTES ) );
	$share      = rawurlencode( get_permalink() );
	$archive    = get_post_type_archive_link( BDG_POST_TYPE );
	?>
	<article <?php post_class( 'gallery-single' ); ?>>
		<header class="page-hero page-hero--image page-hero--gallery">
			<?php if ( $info['cover'] ) : ?>
				<div class="page-hero__bg"><?php echo wp_get_attachment_image( $info['cover'], 'bdc-wide', false, array( 'alt' => '', 'fetchpriority' => 'high' ) ); ?></div>
			<?php endif; ?>
			<div class="container">
				<nav class="crumbs" aria-label="<?php esc_attr_e( 'Breadcrumb', 'bdconf' ); ?>">
					<a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Home', 'bdconf' ); ?></a>
					<span>/</span>
					<a href="<?php echo esc_url( $archive ); ?>"><?php echo esc_html( BDE_Galleries::settings()['title'] ); ?></a>
				</nav>
				<h1 class="page-hero__title"><?php the_title(); ?></h1>
				<?php if ( $info['description'] ) : ?>
					<p class="page-hero__lead"><?php echo esc_html( $info['description'] ); ?></p>
				<?php endif; ?>
				<ul class="gallery-facts">
					<?php if ( $info['date_label'] ) : ?>
						<li><?php echo bdc_icon( 'calendar' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php echo esc_html( $info['date_label'] ); ?></li>
					<?php endif; ?>
					<?php if ( $info['location'] ) : ?>
						<li><?php echo bdc_icon( 'pin' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php echo esc_html( $info['location'] ); ?></li>
					<?php endif; ?>
					<li>
						<svg class="icon" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5" width="18" height="15" rx="2.5"/><circle cx="12" cy="12.5" r="3.5"/><path d="M8 5l1.5-2h5L16 5"/></svg>
						<?php echo esc_html( sprintf( /* translators: %s: number of photos */ _n( '%s photo', '%s photos', $info['count'], 'bdconf' ), number_format_i18n( $info['count'] ) ) ); ?>
					</li>
				</ul>
				<div class="gallery-actions">
					<?php if ( $info['event'] ) : ?>
						<a class="btn btn--accent" href="<?php echo esc_url( get_permalink( $info['event'] ) ); ?>"><?php esc_html_e( 'About the event', 'bdconf' ); ?> <?php echo bdc_icon( 'arrow' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
					<?php endif; ?>
					<div class="gallery-share">
						<span><?php esc_html_e( 'Share', 'bdconf' ); ?></span>
						<a href="https://wa.me/?text=<?php echo esc_attr( $title . '%20' . $share ); ?>" target="_blank" rel="noopener">WhatsApp</a>
						<a href="https://www.linkedin.com/sharing/share-offsite/?url=<?php echo esc_attr( $share ); ?>" target="_blank" rel="noopener">LinkedIn</a>
						<a href="https://twitter.com/intent/tweet?url=<?php echo esc_attr( $share ); ?>&amp;text=<?php echo esc_attr( $title ); ?>" target="_blank" rel="noopener">X</a>
						<button type="button" data-copy="<?php the_permalink(); ?>"><?php esc_html_e( 'Copy link', 'bdconf' ); ?></button>
					</div>
				</div>
			</div>
		</header>

		<div class="entry-content gallery-body">
			<?php if ( $info['photos'] ) : ?>
				<p class="gallery-hint alignwide"><?php esc_html_e( 'Select any photo to view it full size, then use the arrows or swipe to browse.', 'bdconf' ); ?></p>
				<figure class="wp-block-gallery alignwide has-nested-images is-cropped is-style-mosaic">
					<?php foreach ( $info['photos'] as $i => $photo ) : ?>
						<?php $caption = wp_get_attachment_caption( $photo ); ?>
						<figure class="wp-block-image size-large">
							<?php
							echo wp_get_attachment_image(
								$photo,
								'large',
								false,
								array(
									'alt'     => $caption ? $caption : get_the_title() . ' ' . ( $i + 1 ),
									'loading' => $i < 6 ? 'eager' : 'lazy',
									'sizes'   => 0 === $i % 7 ? '(max-width: 782px) 100vw, 640px' : '(max-width: 782px) 50vw, 320px',
								)
							);
							?>
							<?php if ( $caption ) : ?>
								<figcaption class="wp-element-caption"><?php echo esc_html( $caption ); ?></figcaption>
							<?php endif; ?>
						</figure>
					<?php endforeach; ?>
				</figure>
			<?php else : ?>
				<p><?php esc_html_e( 'Photos are on their way.', 'bdconf' ); ?></p>
			<?php endif; ?>
		</div>
	</article>

	<?php
	$more = get_posts(
		array(
			'post_type'    => BDG_POST_TYPE,
			'post_status'  => 'publish',
			'numberposts'  => 3,
			'post__not_in' => array( $gallery_id ),
			'fields'       => 'ids',
		)
	);
	if ( $more ) :
		?>
		<section class="section section--paper">
			<div class="container">
				<div class="section-head">
					<div>
						<p class="kicker"><?php esc_html_e( 'Keep exploring', 'bdconf' ); ?></p>
						<h2 class="section-title section-title--sm"><?php esc_html_e( 'More galleries', 'bdconf' ); ?></h2>
					</div>
					<a class="link-arrow" href="<?php echo esc_url( $archive ); ?>"><?php esc_html_e( 'All galleries', 'bdconf' ); ?> <?php echo bdc_icon( 'arrow' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
				</div>
				<div class="gcards gcards--row">
					<?php foreach ( $more as $id ) : ?>
						<?php get_template_part( 'template-parts/gallery-card', null, array( 'gallery_id' => $id ) ); ?>
					<?php endforeach; ?>
				</div>
			</div>
		</section>
		<?php
	endif;
endwhile;

get_footer();

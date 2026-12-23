<?php
/**
 * Built page: photos in an even grid or a mosaic. They open in the site's photo viewer.
 *
 * @var array $args { d: array, section: array }
 */

$d = $args['d'];
?>
<div class="container">
	<?php bdc_pb_head( $d ); ?>
	<?php if ( $d['images'] ) : ?>
		<div class="pb-gallery pb-gallery--<?php echo esc_attr( $d['layout'] ); ?>">
			<?php foreach ( $d['images'] as $image ) : ?>
				<?php $caption = wp_get_attachment_caption( $image ); ?>
				<figure>
					<?php echo wp_get_attachment_image( $image, 'large', false, array( 'loading' => 'lazy', 'sizes' => '(max-width: 700px) 100vw, 33vw' ) ); ?>
					<?php if ( $caption ) : ?>
						<figcaption><?php echo esc_html( $caption ); ?></figcaption>
					<?php endif; ?>
				</figure>
			<?php endforeach; ?>
		</div>
	<?php elseif ( bdc_pb_editing() ) : ?>
		<p class="empty-state" data-pb-images="images"><?php esc_html_e( 'No photos yet. Click here to add some.', 'bdconf' ); ?></p>
	<?php endif; ?>
</div>

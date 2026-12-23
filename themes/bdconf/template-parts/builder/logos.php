<?php
/**
 * Built page: a wall of partner or sponsor logos, like the home page's.
 *
 * @var array $args { d: array, section: array }
 */

$d     = $args['d'];
$title = bdc_pb_text( 'title', $d['title'], 'h2', 'partners__title', 'text', __( 'Heading', 'bdconf' ) );
?>
<div class="container">
	<?php if ( $title ) : ?>
		<div class="partners__head"><?php echo $title; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in bdc_pb_text(). ?></div>
	<?php endif; ?>
	<?php if ( $d['images'] ) : ?>
		<ul class="partners__logos">
			<?php foreach ( $d['images'] as $logo ) : ?>
				<li class="partners__logo">
					<?php echo wp_get_attachment_image( $logo, 'medium_large', false, array( 'loading' => 'lazy', 'alt' => get_post_meta( $logo, '_wp_attachment_image_alt', true ) ) ); ?>
				</li>
			<?php endforeach; ?>
		</ul>
	<?php elseif ( bdc_pb_editing() ) : ?>
		<p class="empty-state" data-pb-images="images"><?php esc_html_e( 'No logos yet. Click here to add some.', 'bdconf' ); ?></p>
	<?php endif; ?>
</div>

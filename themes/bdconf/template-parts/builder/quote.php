<?php
/**
 * Built page: a testimonial with the person's name, role and photo.
 *
 * @var array $args { d: array, section: array }
 */

$d       = $args['d'];
$editing = bdc_pb_editing();
if ( ! $d['quote'] && ! $editing ) {
	return;
}
?>
<div class="container container--narrow">
	<figure class="pb-quote__figure">
		<blockquote class="pb-quote__text"><?php echo bdc_pb_text( 'quote', $d['quote'], 'p', '', 'textarea', __( 'What they said', 'bdconf' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></blockquote>
		<?php if ( $d['name'] || $editing ) : ?>
			<figcaption class="pb-quote__by">
				<?php if ( $d['image'] ) : ?>
					<span<?php echo bdc_pb_image_hook( 'image' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>><?php echo wp_get_attachment_image( $d['image'], 'thumbnail', false, array( 'class' => 'pb-quote__photo', 'loading' => 'lazy', 'alt' => '' ) ); ?></span>
				<?php endif; ?>
				<span>
					<?php
					// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in bdc_pb_text().
					echo bdc_pb_text( 'name', $d['name'], 'strong', '', 'text', __( 'Full name', 'bdconf' ) );
					echo bdc_pb_text( 'role', $d['role'], 'small', '', 'text', __( 'Title, company', 'bdconf' ) );
					// phpcs:enable
					?>
				</span>
			</figcaption>
		<?php endif; ?>
	</figure>
</div>

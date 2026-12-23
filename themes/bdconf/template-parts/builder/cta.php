<?php
/**
 * Built page: call to action banner. Red, or over a photo when there is one.
 *
 * @var array $args { d: array, section: array }
 */

$d       = $args['d'];
$photo   = (int) $d['image'];
$buttons = bdc_pb_button( $d, 'btn1', 'btn btn--light' ) . bdc_pb_button( $d, 'btn2', 'btn pb-btn--outline' );
?>
<div class="container">
	<div class="pb-cta__card<?php echo $photo ? ' pb-cta__card--photo' : ''; ?>">
		<?php if ( $photo ) : ?>
			<?php echo wp_get_attachment_image( $photo, 'bdc-wide', false, array( 'class' => 'pb-cta__img', 'loading' => 'lazy', 'alt' => '', 'sizes' => '100vw' ) ); ?>
		<?php endif; ?>
		<div class="pb-cta__copy">
			<?php
			// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in bdc_pb_text().
			echo bdc_pb_text( 'kicker', $d['kicker'], 'p', 'kicker kicker--light', 'text', __( 'Small label', 'bdconf' ) );
			echo bdc_pb_text( 'title', $d['title'], 'h2', 'section-title', 'text', __( 'Heading', 'bdconf' ) );
			echo bdc_pb_text( 'text', $d['text'], 'p', 'pb-cta__text', 'textarea', __( 'A sentence that makes them act', 'bdconf' ) );
			// phpcs:enable
			?>
		</div>
		<?php if ( $buttons ) : ?>
			<div class="pb-cta__buttons"><?php echo $buttons; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in bdc_pb_button(). ?></div>
		<?php endif; ?>
	</div>
</div>

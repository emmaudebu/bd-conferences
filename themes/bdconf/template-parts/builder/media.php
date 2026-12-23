<?php
/**
 * Built page: a photo beside a heading, text and an optional button.
 *
 * @var array $args { d: array, section: array }
 */

$d      = $args['d'];
$button = bdc_pb_button( $d, 'btn' );
?>
<div class="container pb-media__grid pb-media__grid--<?php echo esc_attr( $d['side'] ); ?>">
	<figure class="pb-media__photo<?php echo $d['image'] ? '' : ' pb-media__photo--empty'; ?>"<?php echo bdc_pb_image_hook( 'image' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
		<?php echo $d['image'] ? wp_get_attachment_image( $d['image'], 'large', false, array( 'loading' => 'lazy', 'sizes' => '(max-width: 900px) 100vw, 600px' ) ) : ''; ?>
	</figure>
	<div class="pb-media__copy">
		<?php bdc_pb_head( $d ); ?>
		<?php echo bdc_pb_text( 'body', $d['body'], 'div', 'prose pb-prose', 'rich', __( 'Write your text here…', 'bdconf' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- kses in bdc_pb_rich(). ?>
		<?php if ( $button ) : ?>
			<div class="pb-buttons"><?php echo $button; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
		<?php endif; ?>
	</div>
</div>

<?php
/**
 * Built page: text section. A heading, paragraphs and an optional button.
 *
 * @var array $args { d: array, section: array }
 */

$d      = $args['d'];
$button = bdc_pb_button( $d, 'btn' );
?>
<div class="container container--narrow<?php echo 'center' === $d['align'] ? ' pb-text--center' : ''; ?>">
	<?php bdc_pb_head( $d ); ?>
	<?php echo bdc_pb_text( 'body', $d['body'], 'div', 'prose pb-prose', 'rich', __( 'Write your text here…', 'bdconf' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- kses in bdc_pb_rich(). ?>
	<?php if ( $button ) : ?>
		<div class="pb-buttons"><?php echo $button; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
	<?php endif; ?>
</div>

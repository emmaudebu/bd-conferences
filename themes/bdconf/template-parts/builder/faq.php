<?php
/**
 * Built page: questions that open to show their answers. In the builder every answer is
 * shown open so it can be typed into.
 *
 * @var array $args { d: array, section: array }
 */

$d       = $args['d'];
$editing = bdc_pb_editing();
?>
<div class="container pb-faq__grid">
	<?php bdc_pb_head( $d ); ?>
	<?php if ( $d['items'] ) : ?>
		<div class="pb-faq__list">
			<?php foreach ( $d['items'] as $n => $item ) : ?>
				<?php if ( $editing ) : ?>
					<div class="pb-faq__item">
						<div class="pb-faq__q"><?php echo bdc_pb_text( "items.$n.question", $item['question'], 'span', '', 'text', __( 'A question people ask', 'bdconf' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><span class="pb-faq__sign" aria-hidden="true"></span></div>
						<?php echo bdc_pb_text( "items.$n.answer", $item['answer'], 'div', 'pb-faq__answer', 'textarea', __( 'The answer', 'bdconf' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					</div>
				<?php elseif ( $item['question'] ) : ?>
					<details class="pb-faq__item"<?php echo 0 === $n ? ' open' : ''; ?>>
						<summary><?php echo esc_html( $item['question'] ); ?><span class="pb-faq__sign" aria-hidden="true"></span></summary>
						<div class="pb-faq__answer"><?php echo wpautop( esc_html( $item['answer'] ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
					</details>
				<?php endif; ?>
			<?php endforeach; ?>
		</div>
	<?php elseif ( $editing ) : ?>
		<p class="empty-state"><?php esc_html_e( 'No questions yet. Add them in the settings on the left.', 'bdconf' ); ?></p>
	<?php endif; ?>
</div>

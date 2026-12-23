<?php
/**
 * Built page: a grid of cards, each with a photo or a number, a title, text and a link.
 *
 * @var array $args { d: array, section: array }
 */

$d       = $args['d'];
$editing = bdc_pb_editing();
?>
<div class="container">
	<?php bdc_pb_head( $d ); ?>
	<?php if ( $d['items'] ) : ?>
		<ul class="pb-cards" style="--cols: <?php echo (int) $d['columns']; ?>">
			<?php foreach ( $d['items'] as $n => $item ) : ?>
				<li class="pb-card<?php echo $item['image'] ? ' pb-card--photo' : ''; ?><?php echo $item['url'] ? ' pb-card--link' : ''; ?>">
					<?php if ( $item['image'] ) : ?>
						<?php echo wp_get_attachment_image( $item['image'], 'bdc-card', false, array( 'class' => 'pb-card__img', 'loading' => 'lazy', 'alt' => '' ) ); ?>
					<?php else : ?>
						<span class="pb-card__num" aria-hidden="true"><?php echo esc_html( str_pad( (string) ( $n + 1 ), 2, '0', STR_PAD_LEFT ) ); ?></span>
					<?php endif; ?>
					<div class="pb-card__body">
						<?php
						// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in bdc_pb_text().
						if ( $item['url'] && $item['title'] && ! $editing ) {
							echo '<h3 class="pb-card__title"><a href="' . esc_url( $item['url'] ) . '">' . esc_html( $item['title'] ) . '</a></h3>';
						} else {
							echo bdc_pb_text( "items.$n.title", $item['title'], 'h3', 'pb-card__title', 'text', __( 'Card title', 'bdconf' ) );
						}
						echo bdc_pb_text( "items.$n.text", $item['text'], 'p', '', 'textarea', __( 'A line or two about it', 'bdconf' ) );
						// phpcs:enable
						?>
						<?php if ( $item['url'] ) : ?>
							<span class="pb-card__more" aria-hidden="true"><?php esc_html_e( 'Learn more', 'bdconf' ); ?> <?php echo bdc_icon( 'arrow' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
						<?php endif; ?>
					</div>
				</li>
			<?php endforeach; ?>
		</ul>
	<?php elseif ( $editing ) : ?>
		<p class="empty-state"><?php esc_html_e( 'No cards yet. Add them in the settings on the left.', 'bdconf' ); ?></p>
	<?php endif; ?>
</div>

<?php
/**
 * Built page: big figures with labels.
 *
 * @var array $args { d: array, section: array }
 */

$d = $args['d'];
?>
<div class="container">
	<?php bdc_pb_head( $d, 'pb-head--center' ); ?>
	<?php if ( $d['items'] ) : ?>
		<dl class="pb-stats">
			<?php foreach ( $d['items'] as $n => $item ) : ?>
				<div class="pb-stat">
					<?php
					// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in bdc_pb_text().
					echo bdc_pb_text( "items.$n.value", $item['value'], 'dt', 'pb-stat__value', 'text', '100+' );
					echo bdc_pb_text( "items.$n.label", $item['label'], 'dd', 'pb-stat__label', 'text', __( 'Label', 'bdconf' ) );
					// phpcs:enable
					?>
				</div>
			<?php endforeach; ?>
		</dl>
	<?php elseif ( bdc_pb_editing() ) : ?>
		<p class="empty-state"><?php esc_html_e( 'No numbers yet. Add them in the settings on the left.', 'bdconf' ); ?></p>
	<?php endif; ?>
</div>

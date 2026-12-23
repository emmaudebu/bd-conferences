<?php
/**
 * Built page: people with a photo, name and role.
 *
 * @var array $args { d: array, section: array }
 */

$d       = $args['d'];
$editing = bdc_pb_editing();
?>
<div class="container">
	<?php bdc_pb_head( $d ); ?>
	<?php if ( $d['items'] ) : ?>
		<ul class="pb-people" style="--cols: <?php echo (int) $d['columns']; ?>">
			<?php foreach ( $d['items'] as $n => $person ) : ?>
				<li class="pb-person">
					<span class="pb-person__photo"<?php echo bdc_pb_image_hook( "items.$n.image" ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
						<?php if ( $person['image'] ) : ?>
							<?php echo wp_get_attachment_image( $person['image'], 'medium_large', false, array( 'loading' => 'lazy', 'alt' => '' ) ); ?>
						<?php else : ?>
							<?php echo bdc_icon( 'user' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
						<?php endif; ?>
					</span>
					<?php
					// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in bdc_pb_text().
					if ( $person['url'] && $person['name'] && ! $editing ) {
						echo '<h3 class="pb-person__name"><a href="' . esc_url( $person['url'] ) . '" target="_blank" rel="noopener">' . esc_html( $person['name'] ) . '</a></h3>';
					} else {
						echo bdc_pb_text( "items.$n.name", $person['name'], 'h3', 'pb-person__name', 'text', __( 'Full name', 'bdconf' ) );
					}
					echo bdc_pb_text( "items.$n.role", $person['role'], 'p', 'pb-person__role', 'text', __( 'Title, company', 'bdconf' ) );
					// phpcs:enable
					?>
				</li>
			<?php endforeach; ?>
		</ul>
	<?php elseif ( $editing ) : ?>
		<p class="empty-state"><?php esc_html_e( 'No people yet. Add them in the settings on the left.', 'bdconf' ); ?></p>
	<?php endif; ?>
</div>

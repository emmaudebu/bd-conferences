<?php
/**
 * Built page: a YouTube or Vimeo video, 16:9.
 *
 * @var array $args { d: array, section: array }
 */

$d       = $args['d'];
$editing = bdc_pb_editing();
// Through WP_Embed so the embed code is cached with the page instead of fetched on every view.
$embed = $d['url'] ? $GLOBALS['wp_embed']->shortcode( array(), $d['url'] ) : '';
$embed = false !== strpos( (string) $embed, '<iframe' ) ? $embed : '';
?>
<div class="container">
	<?php bdc_pb_head( $d, 'pb-head--center' ); ?>
	<?php if ( $embed ) : ?>
		<figure class="pb-video__frame">
			<div class="pb-video__ratio"><?php echo $embed; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- oEmbed HTML from a trusted provider. ?></div>
			<?php echo bdc_pb_text( 'caption', $d['caption'], 'figcaption', '', 'text', __( 'Caption', 'bdconf' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
		</figure>
	<?php elseif ( $d['url'] && ! $editing ) : ?>
		<p class="pb-video__link"><a class="btn btn--accent" href="<?php echo esc_url( $d['url'] ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Watch the video', 'bdconf' ); ?> <?php echo bdc_icon( 'arrow' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a></p>
	<?php elseif ( $editing ) : ?>
		<p class="empty-state"><?php esc_html_e( 'Paste a YouTube or Vimeo link in the settings on the left.', 'bdconf' ); ?></p>
	<?php endif; ?>
</div>

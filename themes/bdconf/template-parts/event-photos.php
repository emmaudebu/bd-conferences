<?php
/**
 * Event page: "Photos from this event", once a gallery is linked to the event.
 *
 * @var array $args { event_id: int }
 */

if ( ! function_exists( 'bde_event_gallery' ) ) {
	return;
}
$gallery_id = bde_event_gallery( (int) $args['event_id'] );
if ( ! $gallery_id ) {
	return;
}
$info  = bde_gallery_info( $gallery_id );
$shown = array_slice( array_values( array_unique( array_merge( array( $info['cover'] ), $info['photos'] ) ) ), 0, 5 );
if ( ! $shown ) {
	return;
}
$url = get_permalink( $gallery_id );
?>
<section class="section event-photos" aria-labelledby="event-photos-title">
	<div class="container">
		<div class="section-head">
			<div>
				<p class="kicker"><?php esc_html_e( 'From the room', 'bdconf' ); ?></p>
				<h2 class="section-title section-title--sm" id="event-photos-title"><?php esc_html_e( 'Photos from this event', 'bdconf' ); ?></h2>
			</div>
			<a class="link-arrow" href="<?php echo esc_url( $url ); ?>">
				<?php
				/* translators: %s: number of photos */
				echo esc_html( sprintf( _n( 'View the %s photo', 'View all %s photos', $info['count'], 'bdconf' ), number_format_i18n( $info['count'] ) ) );
				?>
				<?php echo bdc_icon( 'arrow' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			</a>
		</div>
		<a class="event-photos__grid event-photos__grid--<?php echo count( $shown ); ?>" href="<?php echo esc_url( $url ); ?>" aria-label="<?php echo esc_attr( sprintf( /* translators: %s: gallery name */ __( 'Open the gallery: %s', 'bdconf' ), get_the_title( $gallery_id ) ) ); ?>">
			<?php foreach ( $shown as $i => $photo ) : ?>
				<span class="event-photos__item">
					<?php echo wp_get_attachment_image( $photo, 0 === $i ? 'large' : 'medium_large', false, array( 'alt' => '', 'loading' => 'lazy', 'sizes' => 0 === $i ? '(max-width: 782px) 100vw, 600px' : '(max-width: 782px) 50vw, 300px' ) ); ?>
					<?php if ( 4 === $i && $info['count'] > 5 ) : ?>
						<span class="event-photos__more">+<?php echo esc_html( number_format_i18n( $info['count'] - 5 ) ); ?></span>
					<?php endif; ?>
				</span>
			<?php endforeach; ?>
		</a>
	</div>
</section>

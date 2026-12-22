<?php
/**
 * Home: "Featured events", four tiles in a mosaic (one large, one wide, two small).
 */

$featured = bdc_featured_events( 4 );
if ( ! $featured ) {
	return;
}
$shapes = array( 'hero', 'wide', 'small', 'small' );
?>
<section class="section featured">
	<div class="featured__glow" aria-hidden="true"><span></span><span></span><span></span></div>
	<div class="container">
		<div class="section-head featured__head">
			<div>
				<?php if ( bdc_mod( 'featured_kicker' ) ) : ?>
					<p class="kicker kicker--light"><?php echo esc_html( bdc_mod( 'featured_kicker' ) ); ?></p>
				<?php endif; ?>
				<h2 class="section-title"><?php echo esc_html( bdc_mod( 'featured_title' ) ); ?></h2>
			</div>
			<?php if ( bdc_mod( 'featured_text' ) ) : ?>
				<p class="section-head__text featured__text"><?php echo esc_html( bdc_mod( 'featured_text' ) ); ?></p>
			<?php endif; ?>
		</div>

		<div class="featured__grid featured__grid--<?php echo count( $featured ); ?>">
			<?php foreach ( $featured as $i => $event_id ) : ?>
				<?php
				$shape = $shapes[ $i ];
				$e     = bde_get_event( $event_id );
				$types = bdc_event_types( $event_id );
				$state = bde_event_state( $event_id );
				$thumb = get_post_thumbnail_id( $event_id );
				$link  = get_permalink( $event_id );
				?>
				<article class="ft ft--<?php echo esc_attr( $shape ); ?>">
					<?php if ( $thumb ) : ?>
						<div class="ft__bg" aria-hidden="true"><?php echo wp_get_attachment_image( $thumb, 'medium', false, array( 'alt' => '', 'loading' => 'lazy' ) ); ?></div>
						<div class="ft__poster" aria-hidden="true"><?php echo wp_get_attachment_image( $thumb, 'hero' === $shape ? 'large' : 'medium_large', false, array( 'alt' => '', 'loading' => 'lazy', 'sizes' => 'hero' === $shape ? '(max-width: 640px) 45vw, 300px' : '(max-width: 640px) 45vw, 220px' ) ); ?></div>
					<?php else : ?>
						<?php // No poster uploaded: the designed banner in its place. ?>
						<?php $art = bdc_event_banner( $event_id, 'art' ); ?>
						<div class="ft__bg ft__bg--made" aria-hidden="true"><?php echo $art; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside. ?></div>
						<div class="ft__poster ft__poster--made" aria-hidden="true"><?php echo $art; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside. ?></div>
					<?php endif; ?>

					<?php if ( $e['start'] ) : ?>
						<span class="ft__date" aria-hidden="true"><strong><?php echo esc_html( wp_date( 'j', $e['start'] ) ); ?></strong><span><?php echo esc_html( wp_date( 'M', $e['start'] ) ); ?></span></span>
					<?php endif; ?>

					<div class="ft__body">
						<div class="ft__tags">
							<span class="ft__when ft__when--<?php echo esc_attr( $state ); ?>"><i aria-hidden="true"></i><?php echo esc_html( bdc_when_label( $event_id ) ); ?></span>
							<?php if ( $types ) : ?>
								<span class="ft__type"><?php echo esc_html( $types[0]->name ); ?></span>
							<?php endif; ?>
						</div>
						<h3 class="ft__title"><a class="ft__link" href="<?php echo esc_url( $link ); ?>"><?php echo esc_html( get_the_title( $event_id ) ); ?></a></h3>
						<p class="ft__meta">
							<span><?php echo bdc_icon( 'calendar' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php echo esc_html( bde_format_date_range( $event_id ) ); ?></span>
							<?php if ( bde_location( $event_id ) ) : ?>
								<span><?php echo bdc_icon( 'pin' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php echo esc_html( bde_location( $event_id ) ); ?></span>
							<?php endif; ?>
						</p>
						<?php if ( 'hero' === $shape && $e['start'] > time() ) : ?>
							<div class="ft__count" data-countdown="<?php echo (int) $e['start']; ?>" aria-hidden="true">
								<span><strong data-unit="days">0</strong><?php esc_html_e( 'Days', 'bdconf' ); ?></span>
								<span><strong data-unit="hours">00</strong><?php esc_html_e( 'Hrs', 'bdconf' ); ?></span>
								<span><strong data-unit="minutes">00</strong><?php esc_html_e( 'Min', 'bdconf' ); ?></span>
								<span><strong data-unit="seconds">00</strong><?php esc_html_e( 'Sec', 'bdconf' ); ?></span>
							</div>
						<?php endif; ?>
						<?php if ( 'small' !== $shape ) : ?>
							<?php $ft_cta = bdc_event_cta( $event_id ); ?>
							<span class="ft__cta" aria-hidden="true"><?php echo esc_html( in_array( $ft_cta['kind'], array( 'form', 'external' ), true ) ? bdc_mod( 'featured_cta' ) : $ft_cta['label'] ); ?> <?php echo bdc_icon( 'arrow' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
						<?php else : ?>
							<span class="ft__go" aria-hidden="true"><?php echo bdc_icon( 'arrow' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
						<?php endif; ?>
					</div>
				</article>
			<?php endforeach; ?>
		</div>
	</div>
</section>

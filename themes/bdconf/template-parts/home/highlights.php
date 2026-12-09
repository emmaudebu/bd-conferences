<?php
/**
 * Home: "Recently convened" carousel of events that have taken place, newest first.
 */

$convened = bdc_convened_events( (int) bdc_mod( 'highlights_count' ) );
if ( ! $convened ) {
	return;
}
?>
<section class="section section--ink highlights-section">
	<div class="container">
		<div class="section-head">
			<div>
				<?php if ( bdc_mod( 'highlights_kicker' ) ) : ?>
					<p class="kicker kicker--light"><?php echo esc_html( bdc_mod( 'highlights_kicker' ) ); ?></p>
				<?php endif; ?>
				<h2 class="section-title"><?php echo esc_html( bdc_mod( 'highlights_title' ) ); ?></h2>
			</div>
			<div class="hl-controls">
				<?php if ( bdc_mod( 'highlights_link_label' ) ) : ?>
					<a class="link-arrow link-arrow--light" href="<?php echo esc_url( get_post_type_archive_link( 'bd_event' ) ); ?>"><?php echo esc_html( bdc_mod( 'highlights_link_label' ) ); ?> <?php echo bdc_icon( 'arrow' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
				<?php endif; ?>
				<?php if ( count( $convened ) > 1 ) : ?>
					<button type="button" class="hl-btn hl-btn--prev" data-carousel-prev aria-label="<?php esc_attr_e( 'Previous', 'bdconf' ); ?>"><?php echo bdc_icon( 'arrow' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></button>
					<button type="button" class="hl-btn" data-carousel-next aria-label="<?php esc_attr_e( 'Next', 'bdconf' ); ?>"><?php echo bdc_icon( 'arrow' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></button>
				<?php endif; ?>
			</div>
		</div>

		<div class="hl-carousel" data-carousel>
			<ul class="hl-track" data-carousel-track tabindex="0" aria-label="<?php echo esc_attr( bdc_mod( 'highlights_title' ) ); ?>">
				<?php foreach ( $convened as $i => $item ) : ?>
					<li class="hl-slide">
						<a class="highlight" href="<?php echo esc_url( get_permalink( $item['id'] ) ); ?>" draggable="false">
							<?php
							if ( has_post_thumbnail( $item['id'] ) ) {
								echo get_the_post_thumbnail( $item['id'], 'medium_large', array( 'loading' => $i < 4 ? 'eager' : 'lazy', 'draggable' => 'false', 'alt' => '', 'sizes' => '(max-width: 600px) 80vw, (max-width: 960px) 45vw, 340px' ) );
							}
							?>
							<span class="highlight__num" aria-hidden="true"><?php echo esc_html( str_pad( (string) ( $i + 1 ), 2, '0', STR_PAD_LEFT ) ); ?></span>
							<span class="highlight__body">
								<span class="highlight__date"><?php echo esc_html( $item['date'] ); ?></span>
								<span class="highlight__title"><?php echo esc_html( get_the_title( $item['id'] ) ); ?></span>
								<?php if ( $item['where'] ) : ?>
									<span class="highlight__where"><?php echo esc_html( $item['where'] ); ?></span>
								<?php endif; ?>
							</span>
						</a>
					</li>
				<?php endforeach; ?>
			</ul>
		</div>
		<div class="hl-progress" aria-hidden="true"><span data-carousel-bar></span></div>
	</div>
</section>

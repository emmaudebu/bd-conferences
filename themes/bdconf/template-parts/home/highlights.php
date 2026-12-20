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
					<?php
					// Events with a gallery open straight onto their photos.
					$gallery = function_exists( 'bde_event_gallery' ) ? bde_event_gallery( $item['id'] ) : 0;
					?>
					<li class="hl-slide">
						<a class="highlight" href="<?php echo esc_url( get_permalink( $gallery ? $gallery : $item['id'] ) ); ?>" draggable="false">
							<?php
							echo bdc_event_image( $item['id'], 'medium_large', array( 'loading' => $i < 4 ? 'eager' : 'lazy', 'draggable' => 'false', 'alt' => '', 'sizes' => '(max-width: 600px) 80vw, (max-width: 960px) 45vw, 340px' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside.
							?>
							<?php if ( $gallery ) : ?>
								<span class="highlight__photos">
									<svg viewBox="0 0 24 24" width="13" height="13" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5" width="18" height="15" rx="2.5"/><circle cx="12" cy="12.5" r="3.5"/><path d="M8 5l1.5-2h5L16 5"/></svg>
									<?php echo esc_html( sprintf( /* translators: %s: number of photos */ _n( '%s photo', '%s photos', bde_gallery_info( $gallery )['count'], 'bdconf' ), number_format_i18n( bde_gallery_info( $gallery )['count'] ) ) ); ?>
								</span>
							<?php endif; ?>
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

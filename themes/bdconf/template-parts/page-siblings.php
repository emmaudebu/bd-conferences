<?php
/**
 * "Keep exploring": the page's sibling pages, under a page's content.
 */

$related = bdc_related_pages( get_the_ID() );
if ( ! $related['pages'] ) {
	return;
}
?>
<section class="siblings" aria-labelledby="siblings-title">
	<div class="container">
		<div class="section-head">
			<div>
				<p class="kicker"><?php esc_html_e( 'Keep exploring', 'bdconf' ); ?></p>
				<h2 class="section-title section-title--sm" id="siblings-title"><?php echo esc_html( $related['title'] ); ?></h2>
			</div>
			<?php if ( $related['url'] ) : ?>
				<a class="link-arrow" href="<?php echo esc_url( $related['url'] ); ?>"><?php esc_html_e( 'See all', 'bdconf' ); ?> <?php echo bdc_icon( 'arrow' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
			<?php endif; ?>
		</div>
		<div class="siblings__grid">
			<?php foreach ( $related['pages'] as $page ) : ?>
				<a class="sibling" href="<?php echo esc_url( get_permalink( $page ) ); ?>">
					<?php $cover = bdc_page_cover( $page->ID ); ?>
					<?php if ( $cover ) : ?>
						<img src="<?php echo esc_url( $cover ); ?>" alt="" loading="lazy">
					<?php endif; ?>
					<span><?php echo esc_html( get_the_title( $page ) ); ?></span>
				</a>
			<?php endforeach; ?>
		</div>
	</div>
</section>

<?php
/**
 * Home: partner logo wall, in full colour on white tiles.
 */

$logos = bdc_partner_logos();
if ( ! $logos ) {
	return;
}
?>
<section class="section partners">
	<div class="container">
		<?php if ( bdc_mod( 'partners_title' ) ) : ?>
			<div class="partners__head">
				<h2 class="partners__title"><?php echo esc_html( bdc_mod( 'partners_title' ) ); ?></h2>
			</div>
		<?php endif; ?>
		<ul class="partners__logos">
			<?php foreach ( $logos as $logo ) : ?>
				<li class="partners__logo">
					<?php echo wp_get_attachment_image( $logo, 'medium_large', false, array( 'loading' => 'lazy', 'alt' => get_post_meta( $logo, '_wp_attachment_image_alt', true ) ) ); ?>
				</li>
			<?php endforeach; ?>
		</ul>
	</div>
</section>

<?php
/**
 * Call-to-action banner, edited under Appearance → Customize → Home page → Feature banner.
 */

$title = bdc_mod( 'banner_title' );
if ( ! $title || ! bdc_mod( 'banner_show' ) ) {
	return;
}
$image   = (int) bdc_mod( 'banner_image' );
$url     = bdc_mod( 'banner_url' );
$new_tab = (bool) bdc_mod( 'banner_new_tab' );
?>
<section class="feature-banner">
	<div class="feature-banner__frame">
		<?php if ( $image ) : ?>
			<?php echo wp_get_attachment_image( $image, 'full', false, array( 'class' => 'feature-banner__img', 'alt' => '', 'loading' => 'lazy', 'sizes' => '100vw' ) ); ?>
		<?php endif; ?>
		<div class="container">
			<div class="feature-banner__content">
				<?php if ( bdc_mod( 'banner_eyebrow' ) ) : ?>
					<p class="feature-banner__tag"><?php echo esc_html( bdc_mod( 'banner_eyebrow' ) ); ?></p>
				<?php endif; ?>
				<h2 class="feature-banner__title"><?php echo esc_html( $title ); ?></h2>
				<?php if ( bdc_mod( 'banner_text' ) ) : ?>
					<p class="feature-banner__text"><?php echo esc_html( bdc_mod( 'banner_text' ) ); ?></p>
				<?php endif; ?>
				<?php if ( $url && bdc_mod( 'banner_button' ) ) : ?>
					<a class="btn btn--accent" href="<?php echo esc_url( $url ); ?>"<?php echo $new_tab ? ' target="_blank" rel="noopener"' : ''; ?>>
						<?php echo esc_html( bdc_mod( 'banner_button' ) ); ?>
						<?php echo bdc_icon( 'arrow' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					</a>
				<?php endif; ?>
			</div>
		</div>
	</div>
</section>

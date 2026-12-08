<?php
/**
 * Home: previous speakers.
 */

$speakers = function_exists( 'bde_get_speakers' ) ? bde_get_speakers( (int) bdc_mod( 'speakers_count' ) ) : array();
if ( ! $speakers ) {
	return;
}
?>
<section class="section speakers">
	<div class="container">
		<div class="section-head">
			<div>
				<?php if ( bdc_mod( 'speakers_kicker' ) ) : ?>
					<p class="kicker"><?php echo esc_html( bdc_mod( 'speakers_kicker' ) ); ?></p>
				<?php endif; ?>
				<h2 class="section-title"><?php echo esc_html( bdc_mod( 'speakers_title' ) ); ?></h2>
			</div>
			<?php if ( bdc_mod( 'speakers_text' ) ) : ?>
				<p class="section-head__text"><?php echo esc_html( bdc_mod( 'speakers_text' ) ); ?></p>
			<?php endif; ?>
		</div>
		<ul class="speaker-grid">
			<?php foreach ( $speakers as $speaker ) : ?>
				<li class="speaker">
					<div class="speaker__photo">
						<?php
						if ( $speaker['photo'] ) {
							echo wp_get_attachment_image( $speaker['photo'], 'medium', false, array( 'loading' => 'lazy', 'alt' => '' ) );
						}
						?>
					</div>
					<div class="speaker__text">
						<h3 class="speaker__name">
							<?php if ( $speaker['link'] ) : ?>
								<a href="<?php echo esc_url( $speaker['link'] ); ?>" target="_blank" rel="noopener"><?php echo esc_html( $speaker['name'] ); ?></a>
							<?php else : ?>
								<?php echo esc_html( $speaker['name'] ); ?>
							<?php endif; ?>
						</h3>
						<p class="speaker__role"><?php echo esc_html( $speaker['role'] ); ?></p>
					</div>
				</li>
			<?php endforeach; ?>
		</ul>
	</div>
</section>

<?php
/**
 * Home: "What we convene" numbered list.
 */

$formats = array();
for ( $i = 1; $i <= 6; $i++ ) {
	if ( '' !== trim( (string) bdc_mod( "format{$i}_title" ) ) ) {
		$formats[] = array( bdc_mod( "format{$i}_title" ), bdc_mod( "format{$i}_text" ) );
	}
}
$formats = apply_filters( 'bdc_formats', $formats );
?>
<section class="section section--paper">
	<div class="container formats">
		<div class="formats__intro">
			<?php if ( bdc_mod( 'formats_kicker' ) ) : ?>
				<p class="kicker"><?php echo esc_html( bdc_mod( 'formats_kicker' ) ); ?></p>
			<?php endif; ?>
			<h2 class="section-title"><?php echo esc_html( bdc_mod( 'formats_title' ) ); ?></h2>
			<?php if ( bdc_mod( 'formats_text' ) ) : ?>
				<p><?php echo esc_html( bdc_mod( 'formats_text' ) ); ?></p>
			<?php endif; ?>
		</div>
		<?php if ( $formats ) : ?>
			<ol class="formats__list">
				<?php foreach ( $formats as $i => $format ) : ?>
					<li>
						<span class="formats__num"><?php echo esc_html( str_pad( (string) ( $i + 1 ), 2, '0', STR_PAD_LEFT ) ); ?></span>
						<div>
							<h3><?php echo esc_html( $format[0] ); ?></h3>
							<?php if ( $format[1] ) : ?>
								<p><?php echo esc_html( $format[1] ); ?></p>
							<?php endif; ?>
						</div>
					</li>
				<?php endforeach; ?>
			</ol>
		<?php endif; ?>
	</div>
</section>

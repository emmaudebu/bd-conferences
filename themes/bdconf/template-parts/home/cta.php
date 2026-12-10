<?php
/**
 * Home: partner call to action. A red panel with the pitch beside a photo, plus an optional sign-up.
 */

$image   = (int) bdc_mod( 'cta_image' );
$btn1    = bdc_mod( 'cta_btn1_url' ) ? bdc_mod( 'cta_btn1_url' ) : bdc_mod( 'partner_url' );
$points  = array_filter( array( bdc_mod( 'cta_point1' ), bdc_mod( 'cta_point2' ), bdc_mod( 'cta_point3' ) ) );
$stat    = bdc_mod( 'cta_stat_value' );
$form_id = absint( bdc_mod( 'newsletter_form' ) );
if ( '' === $stat && bdc_events_active() ) {
	$stat = bdc_stats_values()[0] . '+';
}
?>
<section class="section cta2">
	<div class="container">
		<div class="cta2__card<?php echo $image ? '' : ' cta2__card--solo'; ?>">
			<div class="cta2__copy">
				<?php if ( bdc_mod( 'cta_kicker' ) ) : ?>
					<p class="kicker kicker--light"><?php echo esc_html( bdc_mod( 'cta_kicker' ) ); ?></p>
				<?php endif; ?>
				<h2 class="cta2__title"><?php echo esc_html( bdc_mod( 'cta_title' ) ); ?></h2>
				<?php if ( bdc_mod( 'cta_text' ) ) : ?>
					<p class="cta2__text"><?php echo esc_html( bdc_mod( 'cta_text' ) ); ?></p>
				<?php endif; ?>
				<?php if ( $points ) : ?>
					<ul class="cta2__points">
						<?php foreach ( $points as $point ) : ?>
							<li><span aria-hidden="true"><svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg></span><?php echo esc_html( $point ); ?></li>
						<?php endforeach; ?>
					</ul>
				<?php endif; ?>
				<div class="cta2__actions">
					<?php if ( bdc_mod( 'cta_btn1_label' ) && $btn1 ) : ?>
						<a class="btn btn--light" href="<?php echo esc_url( $btn1 ); ?>"><?php echo esc_html( bdc_mod( 'cta_btn1_label' ) ); ?> <?php echo bdc_icon( 'arrow' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
					<?php endif; ?>
					<?php if ( bdc_mod( 'cta_btn2_label' ) && bdc_mod( 'cta_btn2_url' ) ) : ?>
						<a class="btn cta2__ghost" href="<?php echo esc_url( bdc_mod( 'cta_btn2_url' ) ); ?>"><?php echo esc_html( bdc_mod( 'cta_btn2_label' ) ); ?></a>
					<?php endif; ?>
				</div>
			</div>

			<?php if ( $image ) : ?>
				<div class="cta2__media">
					<?php echo wp_get_attachment_image( $image, 'large', false, array( 'class' => 'cta2__img', 'alt' => '', 'loading' => 'lazy', 'sizes' => '(max-width: 900px) 100vw, 50vw' ) ); ?>
					<?php if ( $stat ) : ?>
						<div class="cta2__badge">
							<strong><?php echo esc_html( $stat ); ?></strong>
							<span><?php echo esc_html( bdc_mod( 'cta_stat_label' ) ); ?></span>
						</div>
					<?php endif; ?>
				</div>
			<?php endif; ?>
		</div>

		<?php if ( $form_id && shortcode_exists( 'bd_form' ) ) : ?>
			<?php
			// "Join 1,200+ readers" once the list is big enough to be worth saying, counted twice a day.
			$readers = get_transient( 'bdc_newsletter_readers' );
			if ( false === $readers ) {
				$readers = class_exists( 'BDE_Contacts' ) ? BDE_Contacts::counts()['subscribed'] : 0;
				set_transient( 'bdc_newsletter_readers', $readers, 12 * HOUR_IN_SECONDS );
			}
			$readers = (int) $readers >= 100 ? floor( $readers / ( $readers >= 1000 ? 100 : 10 ) ) * ( $readers >= 1000 ? 100 : 10 ) : 0;
			?>
			<div class="cta2__newsletter">
				<div class="nl__glow" aria-hidden="true"></div>
				<div class="nl__intro">
					<span class="nl__badge" aria-hidden="true">
						<svg viewBox="0 0 24 24" width="26" height="26" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="5" width="18" height="14" rx="2.5"/><path d="M3.5 7l8.5 6 8.5-6"/></svg>
						<i></i>
					</span>
					<div>
						<p class="nl__kicker"><?php esc_html_e( 'The BusinessDay events list', 'bdconf' ); ?></p>
						<h3 class="nl__title"><?php echo esc_html( bdc_mod( 'newsletter_title' ) ); ?></h3>
						<?php if ( bdc_mod( 'newsletter_text' ) ) : ?>
							<p class="nl__text"><?php echo esc_html( bdc_mod( 'newsletter_text' ) ); ?></p>
						<?php endif; ?>
					</div>
				</div>
				<div class="nl__form">
					<?php echo do_shortcode( '[bd_form id="' . $form_id . '"]' ); ?>
					<ul class="nl__notes">
						<?php if ( $readers ) : ?>
							<li class="nl__notes-count">
								<?php
								/* translators: %s: number of subscribers, e.g. 1,200 */
								echo esc_html( sprintf( __( 'Join %s+ readers', 'bdconf' ), number_format_i18n( $readers ) ) );
								?>
							</li>
						<?php endif; ?>
						<li><?php esc_html_e( 'Early registration', 'bdconf' ); ?></li>
						<li><?php esc_html_e( 'No spam, unsubscribe any time', 'bdconf' ); ?></li>
					</ul>
				</div>
			</div>
		<?php endif; ?>
	</div>
</section>

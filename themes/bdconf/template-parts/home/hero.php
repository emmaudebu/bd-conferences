<?php
/**
 * Home: hero with the featured event ticket. Edited under Home page → Hero.
 */

$events_on = bdc_events_active();
$next_id   = bdc_hero_event_id();
$hero_bg   = (int) bdc_mod( 'hero_image' );
$hero_vid  = (int) bdc_mod( 'hero_video' );
$hero_vid  = $hero_vid && bdc_mod( 'hero_video_on' ) && wp_attachment_is( 'video', $hero_vid ) ? $hero_vid : 0;
$hero_rgb  = sscanf( sanitize_hex_color( (string) bdc_mod( 'hero_overlay_color' ) ) ? bdc_mod( 'hero_overlay_color' ) : '#0b0d12', '#%02x%02x%02x' );
$btn1_url  = bdc_mod( 'hero_btn1_url' ) ? bdc_mod( 'hero_btn1_url' ) : ( $events_on ? get_post_type_archive_link( 'bd_event' ) : '' );
$hero_vars = sprintf(
	'--hero-title:%dpx;--hero-text:%dpx;--hero-shade:%s;--hero-rgb:%s',
	(int) bdc_mod( 'hero_title_size' ),
	(int) bdc_mod( 'hero_text_size' ),
	number_format( (int) bdc_mod( 'hero_overlay' ) / 100, 2, '.', '' ),
	implode( ', ', array_map( 'intval', $hero_rgb ) )
);
?>
<section class="hero hero--<?php echo esc_attr( bdc_mod( 'hero_height' ) ); ?> hero--accent-<?php echo esc_attr( bdc_mod( 'hero_accent' ) ); ?>" style="<?php echo esc_attr( $hero_vars ); ?>">
	<?php if ( $hero_bg || $hero_vid ) : ?>
		<div class="hero__bg">
			<?php echo $hero_bg ? wp_get_attachment_image( $hero_bg, 'bdc-wide', false, array( 'alt' => '', 'fetchpriority' => 'high' ) ) : ''; ?>
			<?php if ( $hero_vid ) : ?>
				<?php // main.js sets the source, so it is skipped for reduced motion and data saver and the photo stays. ?>
				<video class="hero__video" muted loop playsinline preload="none" aria-hidden="true" data-src="<?php echo esc_url( wp_get_attachment_url( $hero_vid ) ); ?>"<?php echo $hero_bg ? ' poster="' . esc_url( wp_get_attachment_image_url( $hero_bg, 'bdc-wide' ) ) . '"' : ''; ?>></video>
			<?php endif; ?>
		</div>
	<?php endif; ?>
	<div class="container hero__grid<?php echo $next_id ? '' : ' hero__grid--solo'; ?>">
		<div class="hero__copy">
			<?php if ( bdc_mod( 'hero_kicker' ) ) : ?>
				<p class="kicker kicker--light"><?php echo esc_html( bdc_mod( 'hero_kicker' ) ); ?></p>
			<?php endif; ?>
			<h1 class="hero__title">
				<span><?php echo esc_html( bdc_mod( 'hero_title' ) ); ?></span>
				<?php if ( bdc_mod( 'hero_highlight' ) ) : ?>
					<span class="hero__accent"><?php echo esc_html( bdc_mod( 'hero_highlight' ) ); ?></span>
				<?php endif; ?>
			</h1>
			<?php if ( bdc_mod( 'hero_text' ) ) : ?>
				<p class="hero__lead"><?php echo esc_html( bdc_mod( 'hero_text' ) ); ?></p>
			<?php endif; ?>
			<div class="hero__actions">
				<?php if ( $btn1_url && bdc_mod( 'hero_btn1_label' ) ) : ?>
					<a class="btn btn--accent" href="<?php echo esc_url( $btn1_url ); ?>"><?php echo esc_html( bdc_mod( 'hero_btn1_label' ) ); ?> <?php echo bdc_icon( 'arrow' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
				<?php endif; ?>
				<?php if ( bdc_mod( 'partner_url' ) && bdc_mod( 'hero_btn2_label' ) ) : ?>
					<a class="btn btn--ghost" href="<?php echo esc_url( bdc_mod( 'partner_url' ) ); ?>"><?php echo esc_html( bdc_mod( 'hero_btn2_label' ) ); ?></a>
				<?php endif; ?>
			</div>
		</div>

		<?php if ( $next_id ) : ?>
			<?php $next = bde_get_event( $next_id ); ?>
			<aside class="ticket" aria-label="<?php esc_attr_e( 'Next event', 'bdconf' ); ?>">
				<a class="ticket__media" href="<?php echo esc_url( get_permalink( $next_id ) ); ?>" tabindex="-1" aria-hidden="true">
					<?php echo bdc_event_image( $next_id, 'bdc-card' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside. ?>
					<span class="ticket__label"><?php esc_html_e( 'Next up', 'bdconf' ); ?></span>
				</a>
				<div class="ticket__body">
					<div class="ticket__row">
						<?php if ( $next['start'] ) : ?>
							<div class="ticket__date">
								<strong><?php echo esc_html( wp_date( 'j', $next['start'] ) ); ?></strong>
								<span><?php echo esc_html( wp_date( 'M', $next['start'] ) ); ?></span>
							</div>
						<?php endif; ?>
						<div>
							<h2 class="ticket__title"><a href="<?php echo esc_url( get_permalink( $next_id ) ); ?>"><?php echo esc_html( get_the_title( $next_id ) ); ?></a></h2>
							<p class="ticket__where"><?php echo esc_html( implode( ' · ', array_filter( array( $next['start'] ? bde_format_time_range( $next_id ) : bde_format_date_range( $next_id ), bde_location( $next_id ) ) ) ) ); ?></p>
						</div>
					</div>
					<?php if ( bdc_mod( 'hero_countdown' ) && $next['start'] > time() ) : ?>
						<div class="countdown" data-countdown="<?php echo (int) $next['start']; ?>">
							<div><strong data-unit="days">0</strong><span><?php esc_html_e( 'Days', 'bdconf' ); ?></span></div>
							<div><strong data-unit="hours">0</strong><span><?php esc_html_e( 'Hrs', 'bdconf' ); ?></span></div>
							<div><strong data-unit="minutes">0</strong><span><?php esc_html_e( 'Min', 'bdconf' ); ?></span></div>
							<div><strong data-unit="seconds">0</strong><span><?php esc_html_e( 'Sec', 'bdconf' ); ?></span></div>
						</div>
					<?php endif; ?>
					<?php
					// The chosen wording only when the event takes registrations; otherwise say what the button really does.
					$next_cta = bdc_event_cta( $next_id );
					$label    = in_array( $next_cta['kind'], array( 'form', 'external' ), true ) && bdc_mod( 'hero_ticket_btn' ) ? bdc_mod( 'hero_ticket_btn' ) : $next_cta['label'];
					?>
					<a class="btn btn--dark btn--block" href="<?php echo esc_url( $next_cta['url'] ); ?>"<?php echo $next_cta['external'] ? ' target="_blank" rel="noopener"' : ''; ?>><?php echo esc_html( $label ); ?> <?php echo bdc_icon( 'arrow' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
				</div>
			</aside>
		<?php endif; ?>
	</div>
</section>

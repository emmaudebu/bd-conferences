<?php
/**
 * Single event.
 */

get_header();

while ( have_posts() ) :
	the_post();
	$event_id = get_the_ID();
	$event    = bde_get_event( $event_id );
	$closed   = bde_is_closed( $event_id );
	$state    = $closed ? 'closed' : bde_event_state( $event_id );
	$types    = bdc_event_types( $event_id );
	$cta      = bdc_event_cta( $event_id );
	// The form section only for events that take registrations here; ticket links go straight out.
	$form     = 'form' === $cta['kind'] ? bde_registration_form( $event_id ) : '';
	$calendar = bde_calendar_links( $event_id );
	$share    = rawurlencode( get_permalink() );
	$title    = rawurlencode( get_the_title() );

	// Closed events get their own full page (template-parts/event-ended.php).
	if ( $closed ) {
		get_template_part( 'template-parts/event-ended', null, array( 'event_id' => $event_id ) );
		continue;
	}
	?>
	<article <?php post_class( 'event' ); ?>>
		<header class="event-hero">
			<?php if ( has_post_thumbnail() ) : ?>
				<div class="event-hero__glow" aria-hidden="true"><?php the_post_thumbnail( 'bdc-card', array( 'alt' => '' ) ); ?></div>
			<?php endif; ?>
			<div class="container event-hero__grid">
				<div class="event-hero__copy">
					<nav class="crumbs" aria-label="<?php esc_attr_e( 'Breadcrumb', 'bdconf' ); ?>">
						<a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Home', 'bdconf' ); ?></a>
						<span>/</span>
						<a href="<?php echo esc_url( get_post_type_archive_link( 'bd_event' ) ); ?>"><?php esc_html_e( 'Events', 'bdconf' ); ?></a>
					</nav>
					<div class="event-hero__tags">
						<span class="tag tag--<?php echo esc_attr( $state ); ?>"><?php echo esc_html( 'closed' === $state ? bde_state_label( $event_id ) : bdc_when_label( $event_id ) ); ?></span>
						<?php foreach ( $types as $type ) : ?>
							<a class="tag" href="<?php echo esc_url( get_term_link( $type ) ); ?>"><?php echo esc_html( $type->name ); ?></a>
						<?php endforeach; ?>
					</div>
					<?php
					// The title shrinks to fit its longest word, so names like "BDWeekendFestival" never run under the poster.
					$title_words = preg_split( '/\s+/u', trim( wp_strip_all_tags( html_entity_decode( get_the_title(), ENT_QUOTES ) ) ) );
					$title_chars = max( 6, max( array_map( 'mb_strlen', $title_words ? $title_words : array( '' ) ) ) );
					?>
					<h1 class="event-hero__title" style="--title-chars: <?php echo (int) $title_chars; ?>"><?php the_title(); ?></h1>
					<?php if ( has_excerpt() ) : ?>
						<p class="event-hero__lead"><?php echo esc_html( get_the_excerpt() ); ?></p>
					<?php endif; ?>

					<dl class="event-facts">
						<?php if ( $event['start'] ) : ?>
							<div>
								<dt><?php echo bdc_icon( 'calendar' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php esc_html_e( 'Date', 'bdconf' ); ?></dt>
								<dd><?php echo esc_html( bde_format_date_range( $event_id ) ); ?></dd>
							</div>
							<div>
								<dt><?php echo bdc_icon( 'clock' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php esc_html_e( 'Time', 'bdconf' ); ?></dt>
								<dd><?php echo esc_html( bde_format_time_range( $event_id ) ); ?></dd>
							</div>
						<?php endif; ?>
						<?php if ( bde_location( $event_id ) ) : ?>
							<div>
								<dt><?php echo bdc_icon( 'pin' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php esc_html_e( 'Where', 'bdconf' ); ?></dt>
								<dd><?php echo esc_html( bde_location( $event_id ) ); ?></dd>
							</div>
						<?php endif; ?>
						<?php if ( $event['price'] ) : ?>
							<div>
								<dt><?php echo bdc_icon( 'ticket' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php esc_html_e( 'Admission', 'bdconf' ); ?></dt>
								<dd><?php echo esc_html( $event['price'] ); ?></dd>
							</div>
						<?php endif; ?>
					</dl>

					<div class="event-hero__actions">
						<?php if ( in_array( $cta['kind'], array( 'form', 'external' ), true ) ) : ?>
							<a class="btn btn--accent" href="<?php echo esc_url( $cta['url'] ); ?>"<?php echo $cta['external'] ? ' target="_blank" rel="noopener"' : ''; ?>><?php echo esc_html( $cta['label'] ); ?> <?php echo bdc_icon( 'arrow' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
						<?php endif; ?>
						<?php if ( $calendar && 'closed' !== $state ) : ?>
							<details class="dropdown">
								<summary class="btn btn--ghost"><?php echo bdc_icon( 'calendar' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php esc_html_e( 'Add to calendar', 'bdconf' ); ?></summary>
								<div class="dropdown__menu">
									<a href="<?php echo esc_url( $calendar['google'] ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Google Calendar', 'bdconf' ); ?></a>
									<a href="<?php echo esc_url( $calendar['ics'] ); ?>"><?php esc_html_e( 'Apple / Outlook (.ics)', 'bdconf' ); ?></a>
								</div>
							</details>
						<?php endif; ?>
					</div>

					<?php if ( ! $closed && $event['start'] > time() ) : ?>
						<div class="countdown countdown--hero" data-countdown="<?php echo (int) $event['start']; ?>" aria-label="<?php esc_attr_e( 'Time until the event starts', 'bdconf' ); ?>">
							<div><strong data-unit="days">0</strong><span><?php esc_html_e( 'Days', 'bdconf' ); ?></span></div>
							<div><strong data-unit="hours">0</strong><span><?php esc_html_e( 'Hours', 'bdconf' ); ?></span></div>
							<div><strong data-unit="minutes">0</strong><span><?php esc_html_e( 'Mins', 'bdconf' ); ?></span></div>
							<div><strong data-unit="seconds">0</strong><span><?php esc_html_e( 'Secs', 'bdconf' ); ?></span></div>
						</div>
					<?php endif; ?>
				</div>

				<?php if ( has_post_thumbnail() ) : ?>
					<figure class="event-hero__poster">
						<?php the_post_thumbnail( 'large', array( 'fetchpriority' => 'high' ) ); ?>
					</figure>
				<?php endif; ?>
			</div>
		</header>


		<div class="container event-layout">
			<div class="event-main">
				<?php if ( trim( get_the_content() ) ) : ?>
					<section class="event-section">
						<h2 class="event-section__title"><?php esc_html_e( 'About this event', 'bdconf' ); ?></h2>
						<div class="prose"><?php the_content(); ?></div>
					</section>
				<?php endif; ?>

				<?php if ( $form && ! $closed ) : ?>
					<section class="register" id="register">
						<div class="register__head">
							<p class="eyebrow"><?php esc_html_e( 'Registration', 'bdconf' ); ?></p>
							<h2 class="section-title section-title--sm"><?php $closed ? esc_html_e( 'Registration has closed', 'bdconf' ) : esc_html_e( 'Reserve your seat', 'bdconf' ); ?></h2>
							<?php if ( ! $closed ) : ?>
								<p><?php esc_html_e( 'Fill in your details below. You’ll receive a confirmation by email.', 'bdconf' ); ?></p>
							<?php endif; ?>
						</div>
						<div class="register__form"><?php echo $form; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside BDE_Forms::render(). ?></div>
					</section>
					<?php
					// Thank-you popup, opened when this event's form is submitted.
					if ( $event['has_form'] && class_exists( 'BDE_Confirmations' ) ) {
						echo BDE_Confirmations::popup( $event_id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside.
					}
					?>
				<?php endif; ?>
			</div>

			<aside class="event-aside">
				<div class="summary-card">
					<p class="summary-card__date">
						<?php bdc_date_badge( $event_id ); ?>
						<span>
							<strong><?php echo esc_html( $event['start'] ? wp_date( 'l', $event['start'] ) : '' ); ?></strong>
							<?php echo esc_html( bde_format_time_range( $event_id ) ); ?>
						</span>
					</p>
					<dl>
						<?php if ( $event['venue'] ) : ?>
							<div><dt><?php esc_html_e( 'Venue', 'bdconf' ); ?></dt><dd><?php echo esc_html( $event['venue'] ); ?></dd></div>
						<?php endif; ?>
						<?php if ( $event['city'] ) : ?>
							<div><dt><?php esc_html_e( 'City', 'bdconf' ); ?></dt><dd><?php echo esc_html( $event['city'] ); ?></dd></div>
						<?php endif; ?>
						<?php if ( $event['price'] ) : ?>
							<div><dt><?php esc_html_e( 'Admission', 'bdconf' ); ?></dt><dd><?php echo esc_html( $event['price'] ); ?></dd></div>
						<?php endif; ?>
						<div><dt><?php esc_html_e( 'Status', 'bdconf' ); ?></dt><dd><?php echo esc_html( bde_state_label( $event_id ) ); ?></dd></div>
					</dl>
					<?php if ( $closed ) : ?>
						<p class="summary-card__closed"><?php esc_html_e( 'This event is closed to new registrations.', 'bdconf' ); ?></p>
					<?php elseif ( in_array( $cta['kind'], array( 'form', 'external' ), true ) ) : ?>
						<a class="btn btn--accent btn--block" href="<?php echo esc_url( $cta['url'] ); ?>"<?php echo $cta['external'] ? ' target="_blank" rel="noopener"' : ''; ?>><?php echo esc_html( $cta['label'] ); ?></a>
					<?php endif; ?>

					<div class="share">
						<span><?php esc_html_e( 'Share', 'bdconf' ); ?></span>
						<a href="https://wa.me/?text=<?php echo esc_attr( $title . '%20' . $share ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'WhatsApp', 'bdconf' ); ?></a>
						<a href="https://www.linkedin.com/sharing/share-offsite/?url=<?php echo esc_attr( $share ); ?>" target="_blank" rel="noopener">LinkedIn</a>
						<a href="https://twitter.com/intent/tweet?url=<?php echo esc_attr( $share ); ?>&amp;text=<?php echo esc_attr( $title ); ?>" target="_blank" rel="noopener">X</a>
						<button type="button" data-copy="<?php the_permalink(); ?>"><?php esc_html_e( 'Copy link', 'bdconf' ); ?></button>
					</div>

					<?php echo bde_qr_code( $event_id, 'summary-card__qr' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside the helper. ?>
				</div>
			</aside>
		</div>
	</article>

	<?php get_template_part( 'template-parts/event-photos', null, array( 'event_id' => $event_id ) ); ?>

	<?php
	$related = bde_query_events(
		'upcoming',
		array(
			'posts_per_page' => 4,
			'post__not_in'   => array( $event_id ),
		)
	);
	if ( $related->have_posts() ) :
		?>
		<section class="section section--paper">
			<div class="container">
				<div class="section-head">
					<div>
						<p class="eyebrow"><?php esc_html_e( 'Don’t miss', 'bdconf' ); ?></p>
						<h2 class="section-title section-title--sm"><?php esc_html_e( 'More upcoming events', 'bdconf' ); ?></h2>
					</div>
					<a class="link-arrow" href="<?php echo esc_url( get_post_type_archive_link( 'bd_event' ) ); ?>"><?php esc_html_e( 'All events', 'bdconf' ); ?> <?php echo bdc_icon( 'arrow' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
				</div>
				<div class="ecard-grids ecard-grids--cols" style="--cols: 4">
					<?php bdc_event_grids( $related->posts, 'soon' ); ?>
				</div>
			</div>
		</section>
		<?php
	endif;
endwhile;

get_footer();

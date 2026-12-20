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
	<article <?php post_class( $event['start'] ? 'event' : 'event event--soon' ); ?>>
		<?php
		// No date yet: the animated "coming soon" stage (template-parts/event-soon.php).
		if ( ! $event['start'] ) :
			get_template_part( 'template-parts/event-soon', null, array( 'event_id' => $event_id, 'cta' => $cta, 'form' => $form ) );
		else :
			?>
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
						<div>
							<dt><?php echo bdc_icon( 'calendar' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php esc_html_e( 'Date', 'bdconf' ); ?></dt>
							<dd><?php echo esc_html( bde_format_date_range( $event_id ) ); ?></dd>
						</div>
						<?php if ( $event['start'] ) : ?>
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

				<figure class="event-hero__poster<?php echo has_post_thumbnail() ? '' : ' event-hero__poster--made'; ?>">
					<?php echo bdc_event_image( $event_id, 'large', array( 'fetchpriority' => 'high' ), 'poster' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside. ?>
				</figure>
			</div>
		</header>
		<?php endif; ?>

		<div class="container event-layout">
			<div class="event-main">
				<?php
				$about = trim( get_the_content() ) ? bdc_event_about( apply_filters( 'the_content', get_the_content() ) ) : null; // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- core filter.
				if ( $about && ( $about['body'] || $about['headline'] ) ) :
					?>
					<section class="about" aria-labelledby="about-title">
						<span class="about__glow" aria-hidden="true"></span>
						<header class="about__head">
							<span class="about__icon" aria-hidden="true">
								<svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3l2.6 5.6 6.1.7-4.5 4.2 1.2 6L12 16.6 6.6 19.5l1.2-6L3.3 9.3l6.1-.7z"/></svg>
							</span>
							<div>
								<p class="about__kicker"><?php esc_html_e( 'The event', 'bdconf' ); ?></p>
								<h2 class="about__title" id="about-title"><?php esc_html_e( 'About this event', 'bdconf' ); ?></h2>
							</div>
							<?php if ( $about['invite'] ) : ?>
								<span class="about__badge">
									<svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2.5"/><path d="M3.5 7l8.5 6 8.5-6"/></svg>
									<?php esc_html_e( 'Invite only', 'bdconf' ); ?>
								</span>
							<?php endif; ?>
						</header>

						<?php if ( $about['label'] || $about['headline'] ) : ?>
							<div class="about__callout">
								<?php if ( $about['label'] ) : ?>
									<span class="about__label"><?php echo esc_html( $about['label'] ); ?></span>
								<?php endif; ?>
								<?php if ( $about['headline'] ) : ?>
									<p class="about__headline"><?php echo esc_html( $about['headline'] ); ?></p>
								<?php endif; ?>
							</div>
						<?php endif; ?>

						<?php if ( $about['body'] ) : ?>
							<div class="prose about__body"><?php echo $about['body']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the_content output. ?></div>
						<?php endif; ?>

						<?php if ( in_array( $cta['kind'], array( 'form', 'external' ), true ) ) : ?>
							<footer class="about__foot">
								<p><strong><?php $about['invite'] ? esc_html_e( 'Ready to request your invitation?', 'bdconf' ) : esc_html_e( 'Ready to join us?', 'bdconf' ); ?></strong> <?php esc_html_e( 'It only takes a minute.', 'bdconf' ); ?></p>
								<a class="btn btn--accent" href="<?php echo esc_url( $form ? '#register' : $cta['url'] ); ?>"<?php echo ! $form && $cta['external'] ? ' target="_blank" rel="noopener"' : ''; ?>><?php echo esc_html( $cta['label'] ); ?> <?php echo bdc_icon( 'arrow' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
							</footer>
						<?php endif; ?>
					</section>
				<?php endif; ?>

				<?php if ( $form && ! $closed ) : ?>
					<section class="register" id="register">
						<div class="register__head">
							<p class="eyebrow"><?php esc_html_e( 'Registration', 'bdconf' ); ?></p>
							<h2 class="section-title section-title--sm"><?php $event['start'] ? esc_html_e( 'Reserve your seat', 'bdconf' ) : esc_html_e( 'Register your interest', 'bdconf' ); ?></h2>
							<p><?php $event['start'] ? esc_html_e( 'Fill in your details below. You’ll receive a confirmation by email.', 'bdconf' ) : esc_html_e( 'Fill in your details below. You’ll be first to know when the date is set.', 'bdconf' ); ?></p>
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

				<?php
				$newsletter = absint( bdc_mod( 'newsletter_form' ) );
				if ( ! $event['start'] && ! $form && $newsletter && shortcode_exists( 'bd_form' ) ) :
					?>
					<section class="wrap-notify wrap-notify--inline" id="notify">
						<div class="wrap-notify__card">
							<div>
								<p class="kicker kicker--light"><?php esc_html_e( 'Be the first to know', 'bdconf' ); ?></p>
								<h2 class="wrap-notify__title"><?php esc_html_e( 'Get the date in your inbox', 'bdconf' ); ?></h2>
								<p><?php esc_html_e( 'We’ll tell you the moment the date is set, along with speakers and early registration. No spam; unsubscribe any time.', 'bdconf' ); ?></p>
							</div>
							<div class="wrap-notify__form"><?php echo do_shortcode( '[bd_form id="' . $newsletter . '"]' ); ?></div>
						</div>
					</section>
				<?php endif; ?>
			</div>

			<aside class="event-aside">
				<div class="summary-card">
					<p class="summary-card__date">
						<?php bdc_date_badge( $event_id ); ?>
						<span>
							<strong><?php echo esc_html( $event['start'] ? wp_date( 'l', $event['start'] ) : __( 'Date coming soon', 'bdconf' ) ); ?></strong>
							<?php echo esc_html( $event['start'] ? bde_format_time_range( $event_id ) : __( 'We’ll announce it here', 'bdconf' ) ); ?>
						</span>
					</p>
					<dl>
						<?php if ( $event['venue'] ) : ?>
							<div><dt><?php esc_html_e( 'Venue', 'bdconf' ); ?></dt><dd><?php echo esc_html( $event['venue'] ); ?></dd></div>
						<?php endif; ?>
						<?php if ( $event['city'] ) : ?>
							<div><dt><?php esc_html_e( 'City', 'bdconf' ); ?></dt><dd><?php echo esc_html( $event['city'] ); ?></dd></div>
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

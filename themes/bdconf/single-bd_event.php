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
	$types    = bdc_event_types( $event_id );
	$form     = bde_registration_form( $event_id );
	?>
	<article <?php post_class( 'event' ); ?>>
		<header class="event-hero">
			<?php if ( has_post_thumbnail() ) : ?>
				<div class="event-hero__bg"><?php the_post_thumbnail( 'bdc-wide', array( 'alt' => '', 'fetchpriority' => 'high' ) ); ?></div>
			<?php endif; ?>
			<div class="container event-hero__inner">
				<nav class="crumbs" aria-label="<?php esc_attr_e( 'Breadcrumb', 'bdconf' ); ?>">
					<a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Home', 'bdconf' ); ?></a>
					<span>/</span>
					<a href="<?php echo esc_url( get_post_type_archive_link( 'bd_event' ) ); ?>"><?php esc_html_e( 'Events', 'bdconf' ); ?></a>
				</nav>
				<div class="event-hero__tags">
					<?php foreach ( $types as $type ) : ?>
						<a class="tag" href="<?php echo esc_url( get_term_link( $type ) ); ?>"><?php echo esc_html( $type->name ); ?></a>
					<?php endforeach; ?>
					<span class="tag tag--state tag--<?php echo esc_attr( $closed ? 'closed' : bde_event_state( $event_id ) ); ?>"><?php echo esc_html( bde_state_label( $event_id ) ); ?></span>
				</div>
				<h1 class="event-hero__title"><?php the_title(); ?></h1>
				<ul class="meta-list meta-list--lg">
					<?php if ( $event['start'] ) : ?>
						<li><?php echo bdc_icon( 'calendar' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php echo esc_html( bde_format_date_range( $event_id ) ); ?></li>
						<li><?php echo bdc_icon( 'clock' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php echo esc_html( bde_format_time_range( $event_id ) ); ?></li>
					<?php endif; ?>
					<?php if ( bde_location( $event_id ) ) : ?>
						<li><?php echo bdc_icon( 'pin' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php echo esc_html( bde_location( $event_id ) ); ?></li>
					<?php endif; ?>
				</ul>
				<?php if ( ! $closed && $form ) : ?>
					<a class="btn btn--accent" href="#register"><?php esc_html_e( 'Register now', 'bdconf' ); ?> <?php echo bdc_icon( 'arrow' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
				<?php endif; ?>
			</div>
		</header>

		<div class="container event-layout">
			<div class="event-main">
				<?php if ( has_excerpt() ) : ?>
					<p class="event-lead"><?php echo esc_html( get_the_excerpt() ); ?></p>
				<?php endif; ?>
				<div class="prose"><?php the_content(); ?></div>

				<?php if ( $form ) : ?>
					<section class="register" id="register">
						<p class="eyebrow"><?php esc_html_e( 'Registration', 'bdconf' ); ?></p>
						<h2 class="section-title section-title--sm"><?php $closed ? esc_html_e( 'Registration has closed', 'bdconf' ) : esc_html_e( 'Reserve your seat', 'bdconf' ); ?></h2>
						<div class="register__form"><?php echo $form; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fluent Forms output. ?></div>
					</section>
				<?php endif; ?>
			</div>

			<aside class="event-aside">
				<div class="summary-card">
					<h2 class="summary-card__title"><?php esc_html_e( 'Event details', 'bdconf' ); ?></h2>
					<dl>
						<?php if ( $event['start'] ) : ?>
							<div><dt><?php esc_html_e( 'Date', 'bdconf' ); ?></dt><dd><?php echo esc_html( bde_format_date_range( $event_id ) ); ?></dd></div>
							<div><dt><?php esc_html_e( 'Time', 'bdconf' ); ?></dt><dd><?php echo esc_html( bde_format_time_range( $event_id ) ); ?></dd></div>
						<?php endif; ?>
						<?php if ( $event['venue'] ) : ?>
							<div><dt><?php esc_html_e( 'Venue', 'bdconf' ); ?></dt><dd><?php echo esc_html( $event['venue'] ); ?></dd></div>
						<?php endif; ?>
						<?php if ( $event['city'] ) : ?>
							<div><dt><?php esc_html_e( 'City', 'bdconf' ); ?></dt><dd><?php echo esc_html( $event['city'] ); ?></dd></div>
						<?php endif; ?>
						<?php if ( $event['price'] ) : ?>
							<div><dt><?php esc_html_e( 'Admission', 'bdconf' ); ?></dt><dd><?php echo esc_html( $event['price'] ); ?></dd></div>
						<?php endif; ?>
					</dl>
					<?php if ( ! $closed && $event['start'] > time() ) : ?>
						<div class="countdown countdown--dark" data-countdown="<?php echo (int) $event['start']; ?>">
							<div><strong data-unit="days">0</strong><span><?php esc_html_e( 'Days', 'bdconf' ); ?></span></div>
							<div><strong data-unit="hours">0</strong><span><?php esc_html_e( 'Hours', 'bdconf' ); ?></span></div>
							<div><strong data-unit="minutes">0</strong><span><?php esc_html_e( 'Mins', 'bdconf' ); ?></span></div>
							<div><strong data-unit="seconds">0</strong><span><?php esc_html_e( 'Secs', 'bdconf' ); ?></span></div>
						</div>
					<?php endif; ?>
					<?php if ( $closed ) : ?>
						<p class="summary-card__closed"><?php esc_html_e( 'This event is closed to new registrations.', 'bdconf' ); ?></p>
					<?php elseif ( $form ) : ?>
						<a class="btn btn--accent btn--block" href="#register"><?php esc_html_e( 'Register now', 'bdconf' ); ?></a>
					<?php endif; ?>
				</div>
			</aside>
		</div>
	</article>

	<?php
	$related = bde_query_events(
		'upcoming',
		array(
			'posts_per_page' => 3,
			'post__not_in'   => array( $event_id ),
		)
	);
	if ( $related->have_posts() ) :
		?>
		<section class="section section--paper">
			<div class="container">
				<div class="section-head">
					<h2 class="section-title section-title--sm"><?php esc_html_e( 'More upcoming events', 'bdconf' ); ?></h2>
					<a class="link-arrow" href="<?php echo esc_url( get_post_type_archive_link( 'bd_event' ) ); ?>"><?php esc_html_e( 'All events', 'bdconf' ); ?> <?php echo bdc_icon( 'arrow' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
				</div>
				<div class="event-grid">
					<?php
					while ( $related->have_posts() ) :
						$related->the_post();
						get_template_part( 'template-parts/event-card' );
					endwhile;
					wp_reset_postdata();
					?>
				</div>
			</div>
		</section>
		<?php
	endif;
endwhile;

get_footer();

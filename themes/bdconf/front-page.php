<?php
/**
 * Home page.
 */

get_header();

$events_on = bdc_events_active();
$next_id   = $events_on ? bde_next_event_id() : 0;
$hero_bg   = (int) bdc_mod( 'hero_image' );
?>

<section class="hero">
	<?php if ( $hero_bg ) : ?>
		<div class="hero__bg"><?php echo wp_get_attachment_image( $hero_bg, 'bdc-wide', false, array( 'alt' => '', 'fetchpriority' => 'high' ) ); ?></div>
	<?php endif; ?>
	<div class="container hero__grid">
		<div class="hero__copy">
			<p class="eyebrow eyebrow--light"><span class="eyebrow__dot"></span><?php bloginfo( 'name' ); ?></p>
			<h1 class="hero__title">
				<?php echo esc_html( bdc_mod( 'hero_title' ) ); ?>
				<em><?php echo esc_html( bdc_mod( 'hero_highlight' ) ); ?></em>
			</h1>
			<?php if ( bdc_mod( 'hero_text' ) ) : ?>
				<p class="hero__lead"><?php echo esc_html( bdc_mod( 'hero_text' ) ); ?></p>
			<?php endif; ?>
			<div class="hero__actions">
				<?php if ( $events_on ) : ?>
					<a class="btn btn--accent" href="<?php echo esc_url( get_post_type_archive_link( 'bd_event' ) ); ?>"><?php esc_html_e( 'Explore events', 'bdconf' ); ?> <?php echo bdc_icon( 'arrow' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
				<?php endif; ?>
				<a class="btn btn--ghost" href="<?php echo esc_url( bdc_mod( 'partner_url' ) ); ?>"><?php esc_html_e( 'Partner with us', 'bdconf' ); ?></a>
			</div>
		</div>

		<?php if ( $next_id ) : ?>
			<?php $next = bde_get_event( $next_id ); ?>
			<aside class="next-card" aria-label="<?php esc_attr_e( 'Next event', 'bdconf' ); ?>">
				<a class="next-card__media" href="<?php echo esc_url( get_permalink( $next_id ) ); ?>" tabindex="-1" aria-hidden="true">
					<?php echo get_the_post_thumbnail( $next_id, 'bdc-card' ); ?>
					<span class="next-card__label"><?php esc_html_e( 'Next up', 'bdconf' ); ?></span>
				</a>
				<div class="next-card__body">
					<h2 class="next-card__title"><a href="<?php echo esc_url( get_permalink( $next_id ) ); ?>"><?php echo esc_html( get_the_title( $next_id ) ); ?></a></h2>
					<ul class="meta-list">
						<li><?php echo bdc_icon( 'calendar' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php echo esc_html( bde_format_date_range( $next_id ) ); ?></li>
						<?php if ( bde_location( $next_id ) ) : ?>
							<li><?php echo bdc_icon( 'pin' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php echo esc_html( bde_location( $next_id ) ); ?></li>
						<?php endif; ?>
					</ul>
					<?php if ( $next['start'] > time() ) : ?>
						<div class="countdown" data-countdown="<?php echo (int) $next['start']; ?>">
							<div><strong data-unit="days">0</strong><span><?php esc_html_e( 'Days', 'bdconf' ); ?></span></div>
							<div><strong data-unit="hours">0</strong><span><?php esc_html_e( 'Hours', 'bdconf' ); ?></span></div>
							<div><strong data-unit="minutes">0</strong><span><?php esc_html_e( 'Mins', 'bdconf' ); ?></span></div>
							<div><strong data-unit="seconds">0</strong><span><?php esc_html_e( 'Secs', 'bdconf' ); ?></span></div>
						</div>
					<?php endif; ?>
					<a class="btn btn--light btn--block" href="<?php echo esc_url( get_permalink( $next_id ) . '#register' ); ?>"><?php esc_html_e( 'Reserve your seat', 'bdconf' ); ?></a>
				</div>
			</aside>
		<?php endif; ?>
	</div>

	<?php
	if ( $events_on ) :
		$ticker = bde_query_events( 'upcoming', array( 'posts_per_page' => 10, 'fields' => 'ids' ) )->posts;
		if ( count( $ticker ) < 4 ) {
			$ticker = array_merge( $ticker, bde_query_events( 'past', array( 'posts_per_page' => 8, 'fields' => 'ids' ) )->posts );
		}
		if ( $ticker ) :
			?>
			<div class="ticker" aria-hidden="true">
				<div class="ticker__track">
					<?php for ( $loop = 0; $loop < 2; $loop++ ) : ?>
						<?php foreach ( $ticker as $tid ) : ?>
							<span><?php echo esc_html( get_the_title( $tid ) ); ?></span>
						<?php endforeach; ?>
					<?php endfor; ?>
				</div>
			</div>
			<?php
		endif;
	endif;
	?>
</section>

<?php $stats = bdc_stats(); ?>
<?php if ( $stats ) : ?>
	<section class="stats" aria-label="<?php esc_attr_e( 'At a glance', 'bdconf' ); ?>">
		<div class="container stats__grid">
			<?php foreach ( $stats as $stat ) : ?>
				<div class="stats__item">
					<strong><?php echo esc_html( $stat[0] ); ?></strong>
					<span><?php echo esc_html( $stat[1] ); ?></span>
				</div>
			<?php endforeach; ?>
		</div>
	</section>
<?php endif; ?>

<?php if ( $events_on ) : ?>
	<?php
	$upcoming = bde_query_events( 'upcoming', array( 'posts_per_page' => 6 ) );
	$types    = get_terms(
		array(
			'taxonomy'   => 'bd_event_type',
			'hide_empty' => true,
		)
	);
	?>
	<section class="section" id="events">
		<div class="container">
			<div class="section-head">
				<div>
					<p class="eyebrow"><?php esc_html_e( 'On the calendar', 'bdconf' ); ?></p>
					<h2 class="section-title"><?php esc_html_e( 'Upcoming events', 'bdconf' ); ?></h2>
				</div>
				<a class="link-arrow" href="<?php echo esc_url( get_post_type_archive_link( 'bd_event' ) ); ?>"><?php esc_html_e( 'See all events', 'bdconf' ); ?> <?php echo bdc_icon( 'arrow' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
			</div>

			<?php if ( $upcoming->have_posts() ) : ?>
				<?php if ( $types && ! is_wp_error( $types ) && count( $types ) > 1 ) : ?>
					<div class="chips" role="group" aria-label="<?php esc_attr_e( 'Filter by type', 'bdconf' ); ?>" data-filter-group="home-events">
						<button type="button" class="chip is-active" data-filter="*" aria-pressed="true"><?php esc_html_e( 'All', 'bdconf' ); ?></button>
						<?php foreach ( $types as $type ) : ?>
							<button type="button" class="chip" data-filter="<?php echo esc_attr( $type->slug ); ?>" aria-pressed="false"><?php echo esc_html( $type->name ); ?></button>
						<?php endforeach; ?>
					</div>
				<?php endif; ?>
				<div class="event-grid" data-filter-target="home-events">
					<?php
					while ( $upcoming->have_posts() ) :
						$upcoming->the_post();
						get_template_part( 'template-parts/event-card' );
					endwhile;
					wp_reset_postdata();
					?>
				</div>
			<?php else : ?>
				<div class="empty-state">
					<p><?php esc_html_e( 'New events are being lined up. Check back soon or join the mailing list below to hear first.', 'bdconf' ); ?></p>
				</div>
			<?php endif; ?>
		</div>
	</section>
<?php endif; ?>

<section class="section section--paper">
	<div class="container formats">
		<div class="formats__intro">
			<p class="eyebrow"><?php esc_html_e( 'What we convene', 'bdconf' ); ?></p>
			<h2 class="section-title"><?php esc_html_e( 'Rooms where the conversation turns into decisions.', 'bdconf' ); ?></h2>
			<p><?php esc_html_e( 'Backed by the BusinessDay newsroom, our events bring policymakers, executives and founders together around the questions shaping African business.', 'bdconf' ); ?></p>
		</div>
		<ol class="formats__list">
			<?php
			$formats = apply_filters(
				'bdc_formats',
				array(
					array( __( 'Conferences & summits', 'bdconf' ), __( 'Flagship gatherings on the economy, finance, energy, health and policy.', 'bdconf' ) ),
					array( __( 'Awards & recognition', 'bdconf' ), __( 'Celebrating the CEOs, SMEs and institutions setting the pace.', 'bdconf' ) ),
					array( __( 'Roundtables & dinners', 'bdconf' ), __( 'Closed-door sessions for frank, high-level exchange.', 'bdconf' ) ),
					array( __( 'Bootcamps & masterclasses', 'bdconf' ), __( 'Practical, expert-led training for growing businesses.', 'bdconf' ) ),
				)
			);
			foreach ( $formats as $i => $format ) :
				?>
				<li>
					<span class="formats__num"><?php echo esc_html( str_pad( (string) ( $i + 1 ), 2, '0', STR_PAD_LEFT ) ); ?></span>
					<div>
						<h3><?php echo esc_html( $format[0] ); ?></h3>
						<p><?php echo esc_html( $format[1] ); ?></p>
					</div>
				</li>
			<?php endforeach; ?>
		</ol>
	</div>
</section>

<?php if ( $events_on ) : ?>
	<?php $past = bde_query_events( 'past', array( 'posts_per_page' => 4 ) ); ?>
	<?php if ( $past->have_posts() ) : ?>
		<section class="section section--ink">
			<div class="container">
				<div class="section-head">
					<div>
						<p class="eyebrow eyebrow--light"><?php esc_html_e( 'Highlights', 'bdconf' ); ?></p>
						<h2 class="section-title"><?php esc_html_e( 'Recently convened', 'bdconf' ); ?></h2>
					</div>
					<a class="link-arrow link-arrow--light" href="<?php echo esc_url( add_query_arg( 'when', 'past', get_post_type_archive_link( 'bd_event' ) ) ); ?>"><?php esc_html_e( 'Past events', 'bdconf' ); ?> <?php echo bdc_icon( 'arrow' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
				</div>
				<div class="highlights">
					<?php
					while ( $past->have_posts() ) :
						$past->the_post();
						?>
						<a class="highlight" href="<?php the_permalink(); ?>">
							<?php
							if ( has_post_thumbnail() ) {
								the_post_thumbnail( 'bdc-card', array( 'loading' => 'lazy' ) );
							}
							?>
							<span class="highlight__body">
								<span class="highlight__date"><?php echo esc_html( bde_format_date_range( get_the_ID() ) ); ?></span>
								<span class="highlight__title"><?php the_title(); ?></span>
							</span>
						</a>
						<?php
					endwhile;
					wp_reset_postdata();
					?>
				</div>
			</div>
		</section>
	<?php endif; ?>
<?php endif; ?>

<?php $logos = bdc_partner_logos(); ?>
<?php if ( $logos ) : ?>
	<section class="section section--tight partners">
		<div class="container">
			<p class="partners__title"><?php esc_html_e( 'Trusted by partners across sectors', 'bdconf' ); ?></p>
			<div class="partners__logos">
				<?php foreach ( $logos as $logo ) : ?>
					<?php echo wp_get_attachment_image( $logo, 'medium', false, array( 'loading' => 'lazy' ) ); ?>
				<?php endforeach; ?>
			</div>
		</div>
	</section>
<?php endif; ?>

<section class="section cta">
	<div class="container cta__grid">
		<div>
			<p class="eyebrow eyebrow--light"><?php esc_html_e( 'Partner with us', 'bdconf' ); ?></p>
			<h2 class="section-title"><?php esc_html_e( 'Put your brand in the room with Nigeria’s decision-makers.', 'bdconf' ); ?></h2>
			<p><?php esc_html_e( 'Sponsorships, custom events and roundtables designed with the BusinessDay team.', 'bdconf' ); ?></p>
			<a class="btn btn--light" href="<?php echo esc_url( bdc_mod( 'partner_url' ) ); ?>"><?php esc_html_e( 'Talk to our team', 'bdconf' ); ?> <?php echo bdc_icon( 'arrow' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
		</div>
		<?php $form_id = absint( bdc_mod( 'newsletter_form' ) ); ?>
		<?php if ( $form_id && shortcode_exists( 'fluentform' ) ) : ?>
			<div class="cta__newsletter">
				<h3><?php esc_html_e( 'Hear about new events first', 'bdconf' ); ?></h3>
				<?php echo do_shortcode( '[fluentform id="' . $form_id . '"]' ); ?>
			</div>
		<?php endif; ?>
	</div>
</section>

<?php
get_footer();

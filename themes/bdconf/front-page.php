<?php
/**
 * Home page.
 */

get_header();

$events_on = bdc_events_active();
$next_id   = bdc_hero_event_id();
$hero_bg   = (int) bdc_mod( 'hero_image' );
$btn1_url  = bdc_mod( 'hero_btn1_url' ) ? bdc_mod( 'hero_btn1_url' ) : ( $events_on ? get_post_type_archive_link( 'bd_event' ) : '' );
// Sizes, overlay and colour come from Home page → Hero section in the admin.
$hero_vars = sprintf(
	'--hero-title:%dpx;--hero-text:%dpx;--hero-shade:%s',
	(int) bdc_mod( 'hero_title_size' ),
	(int) bdc_mod( 'hero_text_size' ),
	number_format( (int) bdc_mod( 'hero_overlay' ) / 100, 2, '.', '' )
);
?>

<section class="hero hero--<?php echo esc_attr( bdc_mod( 'hero_height' ) ); ?> hero--accent-<?php echo esc_attr( bdc_mod( 'hero_accent' ) ); ?>" style="<?php echo esc_attr( $hero_vars ); ?>">
	<?php if ( $hero_bg ) : ?>
		<div class="hero__bg"><?php echo wp_get_attachment_image( $hero_bg, 'bdc-wide', false, array( 'alt' => '', 'fetchpriority' => 'high' ) ); ?></div>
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
					<?php echo get_the_post_thumbnail( $next_id, 'bdc-card' ); ?>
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
							<p class="ticket__where"><?php echo esc_html( implode( ' · ', array_filter( array( bde_format_time_range( $next_id ), bde_location( $next_id ) ) ) ) ); ?></p>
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
					<a class="btn btn--dark btn--block" href="<?php echo esc_url( get_permalink( $next_id ) . '#register' ); ?>"><?php echo esc_html( bdc_mod( 'hero_ticket_btn' ) ? bdc_mod( 'hero_ticket_btn' ) : __( 'View event', 'bdconf' ) ); ?> <?php echo bdc_icon( 'arrow' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
				</div>
			</aside>
		<?php endif; ?>
	</div>
</section>

<?php
if ( $events_on && bdc_mod( 'hero_ticker' ) ) :
	$ticker = bde_query_events( 'upcoming', array( 'posts_per_page' => 10, 'fields' => 'ids' ) )->posts;
	if ( count( $ticker ) < 4 ) {
		$ticker = array_merge( $ticker, bde_query_events( 'past', array( 'posts_per_page' => 8, 'fields' => 'ids' ) )->posts );
	}
	if ( $ticker ) :
		?>
		<div class="ticker" aria-hidden="true">
			<span class="ticker__label"><span class="ticker__pulse"></span><?php esc_html_e( 'On the calendar', 'bdconf' ); ?></span>
			<div class="ticker__viewport">
				<div class="ticker__track">
					<?php for ( $loop = 0; $loop < 2; $loop++ ) : ?>
						<?php foreach ( $ticker as $tid ) : ?>
							<?php $start = (int) get_post_meta( $tid, '_bde_start_ts', true ); ?>
							<span class="ticker__item">
								<?php if ( $start ) : ?>
									<em><?php echo esc_html( wp_date( 'j M', $start ) ); ?></em>
								<?php endif; ?>
								<?php echo esc_html( get_the_title( $tid ) ); ?>
							</span>
						<?php endforeach; ?>
					<?php endfor; ?>
				</div>
			</div>
		</div>
		<?php
	endif;
endif;
?>

<?php $stats = bdc_stats(); ?>
<?php if ( $stats ) : ?>
	<section class="stats" aria-label="<?php esc_attr_e( 'At a glance', 'bdconf' ); ?>">
		<div class="container">
			<div class="stats__card stats__card--<?php echo count( $stats ); ?>">
				<?php foreach ( $stats as $i => $stat ) : ?>
					<div class="stats__item<?php echo 0 === $i ? ' stats__item--feature' : ''; ?>">
						<span class="stats__icon"><?php echo bdc_icon( $stat['icon'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
						<strong class="stats__value" data-count="<?php echo esc_attr( $stat['value'] ); ?>"><?php echo esc_html( $stat['value'] ); ?></strong>
						<span class="stats__label"><?php echo esc_html( $stat['label'] ); ?></span>
						<span class="stats__desc"><?php echo esc_html( $stat['desc'] ); ?></span>
					</div>
				<?php endforeach; ?>
			</div>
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
					<p class="kicker"><?php esc_html_e( 'On the calendar', 'bdconf' ); ?></p>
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
				<div class="ecard-grids" data-filter-target="home-events">
					<?php bdc_event_grids( $upcoming->posts ); ?>
				</div>
			<?php else : ?>
				<div class="empty-state">
					<p><?php esc_html_e( 'New events are being lined up. Check back soon or join the mailing list below to hear first.', 'bdconf' ); ?></p>
				</div>
			<?php endif; ?>
		</div>
	</section>
<?php endif; ?>

<?php get_template_part( 'template-parts/feature-banner' ); ?>

<section class="section section--paper">
	<div class="container formats">
		<div class="formats__intro">
			<p class="kicker"><?php esc_html_e( 'What we convene', 'bdconf' ); ?></p>
			<h2 class="section-title"><?php esc_html_e( 'Conferences, awards and closed-door rooms.', 'bdconf' ); ?></h2>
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

<?php $speakers = function_exists( 'bde_get_speakers' ) ? bde_get_speakers( 8 ) : array(); ?>
<?php if ( $speakers ) : ?>
	<section class="section speakers">
		<div class="container">
			<div class="section-head">
				<div>
					<p class="kicker"><?php esc_html_e( 'Previous speakers', 'bdconf' ); ?></p>
					<h2 class="section-title"><?php esc_html_e( 'Voices from our stage', 'bdconf' ); ?></h2>
				</div>
				<p class="section-head__text"><?php esc_html_e( 'Heads of state institutions, global business leaders and the founders reshaping the continent.', 'bdconf' ); ?></p>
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
<?php endif; ?>

<?php if ( $events_on ) : ?>
	<?php $past = bde_query_events( 'past', array( 'posts_per_page' => 4 ) ); ?>
	<?php if ( $past->have_posts() ) : ?>
		<section class="section section--ink">
			<div class="container">
				<div class="section-head">
					<div>
						<p class="kicker kicker--light"><?php esc_html_e( 'Highlights', 'bdconf' ); ?></p>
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
			<p class="kicker kicker--light"><?php esc_html_e( 'Partner with us', 'bdconf' ); ?></p>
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

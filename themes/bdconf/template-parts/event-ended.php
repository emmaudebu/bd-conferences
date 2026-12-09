<?php
/**
 * The whole event page once an event is closed: a stage whose curtains glide in,
 * the poster in the spotlight with a stamp, then the facts, the record and what's next.
 *
 * Two versions: the event has ended, or registration was closed before it happens.
 *
 * @var array $args { event_id: int }
 */

$event_id = (int) $args['event_id'];
$event    = bde_get_event( $event_id );
$ended    = 'closed' === bde_event_state( $event_id );
$types    = bdc_event_types( $event_id );
$count    = bde_count_registrations( $event_id );
// This event's own photos when there's a gallery for it, otherwise all galleries.
$photos   = function_exists( 'bde_event_gallery' ) ? bde_event_gallery( $event_id ) : 0;
$gallery  = $photos ? get_permalink( $photos ) : ( post_type_exists( 'bd_gallery' ) ? get_post_type_archive_link( 'bd_gallery' ) : '' );
$contact  = get_page_by_path( 'contact-us' );
$form_id  = absint( bdc_mod( 'newsletter_form' ) );
// Only rooms that still take sign-ups.
$next     = array_slice(
	array_values(
		array_filter(
			bde_query_events( 'upcoming', array( 'posts_per_page' => 10, 'post__not_in' => array( $event_id ) ) )->posts,
			function ( $post ) {
				return ! bde_is_closed( $post->ID );
			}
		)
	),
	0,
	4
);
// The description is worth keeping only when it says more than "Register to attend".
$about    = mb_strlen( trim( wp_strip_all_tags( strip_shortcodes( get_post_field( 'post_content', $event_id ) ) ) ) ) > 80;
$title    = get_the_title( $event_id );
$share    = rawurlencode( get_permalink( $event_id ) );

// Confetti: left %, size px, colour, fall seconds, delay seconds.
$confetti = array(
	array( 6, 9, '#c8102e', 9, 0 ), array( 13, 7, '#ffffff', 11, 2.2 ), array( 21, 8, '#d9a441', 10, 4.6 ),
	array( 29, 6, '#ff5468', 12, 1.1 ), array( 37, 9, '#ffffff', 9.5, 5.4 ), array( 45, 7, '#c8102e', 11.5, 3.2 ),
	array( 54, 8, '#d9a441', 10.5, 0.6 ), array( 62, 6, '#ffffff', 12.5, 6.1 ), array( 70, 9, '#ff5468', 9.8, 2.9 ),
	array( 78, 7, '#c8102e', 11, 4.1 ), array( 86, 8, '#ffffff', 10.2, 1.7 ), array( 94, 6, '#d9a441', 12, 5.8 ),
);
?>
<article <?php post_class( 'event event--ended' ); ?>>
	<section class="wrap" aria-labelledby="wrap-title">
		<div class="wrap__stage" aria-hidden="true">
			<div class="wrap__beam"></div>
			<div class="wrap__valance"></div>
			<div class="wrap__curtain wrap__curtain--left"></div>
			<div class="wrap__curtain wrap__curtain--right"></div>
			<div class="wrap__confetti">
				<?php foreach ( $confetti as $c ) : ?>
					<i style="left:<?php echo (float) $c[0]; ?>%;width:<?php echo (int) $c[1]; ?>px;height:<?php echo (int) round( $c[1] * 0.45 ); ?>px;background:<?php echo esc_attr( $c[2] ); ?>;animation-duration:<?php echo (float) $c[3]; ?>s;animation-delay:<?php echo (float) $c[4]; ?>s"></i>
				<?php endforeach; ?>
			</div>
			<div class="wrap__floor"></div>
		</div>

		<div class="container wrap__inner">
			<nav class="crumbs wrap__crumbs" aria-label="<?php esc_attr_e( 'Breadcrumb', 'bdconf' ); ?>">
				<a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Home', 'bdconf' ); ?></a>
				<span>/</span>
				<a href="<?php echo esc_url( get_post_type_archive_link( 'bd_event' ) ); ?>"><?php esc_html_e( 'Events', 'bdconf' ); ?></a>
			</nav>

			<div class="wrap__poster">
				<?php if ( has_post_thumbnail( $event_id ) ) : ?>
					<?php echo get_the_post_thumbnail( $event_id, 'large', array( 'alt' => '', 'fetchpriority' => 'high', 'sizes' => '(max-width: 640px) 70vw, 360px' ) ); ?>
				<?php else : ?>
					<div class="wrap__poster-blank">
						<?php if ( $event['start'] ) : ?>
							<strong><?php echo esc_html( wp_date( 'j', $event['start'] ) ); ?></strong>
							<span><?php echo esc_html( wp_date( 'M Y', $event['start'] ) ); ?></span>
						<?php endif; ?>
						<em><?php echo esc_html( $title ); ?></em>
					</div>
				<?php endif; ?>
				<span class="wrap__stamp"><?php $ended ? esc_html_e( 'Ended', 'bdconf' ) : esc_html_e( 'Full', 'bdconf' ); ?></span>
			</div>

			<div class="wrap__copy">
				<div class="wrap__tags">
					<span class="wrap__status"><i aria-hidden="true"></i><?php $ended ? esc_html_e( 'This event has ended', 'bdconf' ) : esc_html_e( 'Registration closed', 'bdconf' ); ?></span>
					<?php foreach ( $types as $type ) : ?>
						<a class="tag" href="<?php echo esc_url( get_term_link( $type ) ); ?>"><?php echo esc_html( $type->name ); ?></a>
					<?php endforeach; ?>
				</div>
				<p class="wrap__kicker"><?php $ended ? esc_html_e( 'That’s a wrap', 'bdconf' ) : esc_html_e( 'This room is full', 'bdconf' ); ?></p>
				<?php
				$title_words = preg_split( '/\s+/u', trim( wp_strip_all_tags( html_entity_decode( $title, ENT_QUOTES ) ) ) );
				$title_chars = max( 6, max( array_map( 'mb_strlen', $title_words ? $title_words : array( '' ) ) ) );
				?>
				<h1 class="wrap__title" id="wrap-title" style="--title-chars: <?php echo (int) $title_chars; ?>"><?php echo esc_html( $title ); ?></h1>
				<p class="wrap__text">
					<?php
					echo esc_html(
						$ended
							? __( 'The lights are down and the room has emptied. Thank you to everyone who joined us. The conversation continues at our next events.', 'bdconf' )
							: __( 'Every seat has been taken, so we’re no longer accepting registrations. Contact the team to join the waiting list, or find another room below.', 'bdconf' )
					);
					?>
				</p>
				<div class="wrap__actions">
					<a class="btn btn--accent" href="<?php echo esc_url( $next ? '#up-next' : get_post_type_archive_link( 'bd_event' ) ); ?>"><?php esc_html_e( 'See what’s coming up', 'bdconf' ); ?> <?php echo bdc_icon( 'arrow' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
					<?php if ( $ended && $gallery ) : ?>
						<a class="btn btn--ghost" href="<?php echo esc_url( $gallery ); ?>"><?php $photos ? esc_html_e( 'See the photos', 'bdconf' ) : esc_html_e( 'Browse the gallery', 'bdconf' ); ?></a>
					<?php elseif ( ! $ended && $contact ) : ?>
						<a class="btn btn--ghost" href="<?php echo esc_url( get_permalink( $contact ) ); ?>"><?php esc_html_e( 'Join the waiting list', 'bdconf' ); ?></a>
					<?php endif; ?>
				</div>
			</div>
		</div>
	</section>

	<section class="wrap-facts" aria-label="<?php esc_attr_e( 'Event details', 'bdconf' ); ?>">
		<div class="container">
			<dl class="wrap-facts__list">
				<?php if ( $event['start'] ) : ?>
					<div><dt><?php echo bdc_icon( 'calendar' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php $ended ? esc_html_e( 'Held on', 'bdconf' ) : esc_html_e( 'Takes place', 'bdconf' ); ?></dt><dd><?php echo esc_html( bde_format_date_range( $event_id ) ); ?></dd></div>
				<?php endif; ?>
				<?php if ( bde_location( $event_id ) ) : ?>
					<div><dt><?php echo bdc_icon( 'pin' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php esc_html_e( 'Venue', 'bdconf' ); ?></dt><dd><?php echo esc_html( bde_location( $event_id ) ); ?></dd></div>
				<?php endif; ?>
				<?php if ( $count ) : ?>
					<div><dt><?php echo bdc_icon( 'user' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php esc_html_e( 'Registered', 'bdconf' ); ?></dt><dd><?php echo esc_html( sprintf( /* translators: %s: number of people */ _n( '%s person', '%s people', $count, 'bdconf' ), number_format_i18n( $count ) ) ); ?></dd></div>
				<?php endif; ?>
				<div class="wrap-facts__share">
					<dt><?php esc_html_e( 'Share', 'bdconf' ); ?></dt>
					<dd>
						<a href="https://wa.me/?text=<?php echo esc_attr( rawurlencode( $title ) . '%20' . $share ); ?>" target="_blank" rel="noopener">WhatsApp</a>
						<a href="https://www.linkedin.com/sharing/share-offsite/?url=<?php echo esc_attr( $share ); ?>" target="_blank" rel="noopener">LinkedIn</a>
						<a href="https://twitter.com/intent/tweet?url=<?php echo esc_attr( $share ); ?>" target="_blank" rel="noopener">X</a>
					</dd>
				</div>
			</dl>
		</div>
	</section>

	<?php get_template_part( 'template-parts/event-photos', null, array( 'event_id' => $event_id ) ); ?>

	<?php if ( $about ) : ?>
		<section class="section wrap-record">
			<div class="container wrap-record__grid">
				<div>
					<p class="kicker"><?php esc_html_e( 'For the record', 'bdconf' ); ?></p>
					<h2 class="section-title section-title--sm"><?php esc_html_e( 'About this event', 'bdconf' ); ?></h2>
				</div>
				<div class="prose wrap-record__body"><?php the_content(); ?></div>
			</div>
		</section>
	<?php endif; ?>

	<?php if ( $form_id && shortcode_exists( 'bd_form' ) ) : ?>
		<section class="wrap-notify">
			<div class="container wrap-notify__card">
				<div>
					<p class="kicker kicker--light"><?php esc_html_e( 'Don’t miss the next one', 'bdconf' ); ?></p>
					<h2 class="wrap-notify__title"><?php $ended ? esc_html_e( 'Be first for the next edition', 'bdconf' ) : esc_html_e( 'Hear when seats open up', 'bdconf' ); ?></h2>
					<p><?php esc_html_e( 'Get new dates, speakers and early registration in your inbox. No spam; unsubscribe any time.', 'bdconf' ); ?></p>
				</div>
				<div class="wrap-notify__form"><?php echo do_shortcode( '[bd_form id="' . $form_id . '"]' ); ?></div>
			</div>
		</section>
	<?php endif; ?>

	<?php if ( $next ) : ?>
		<section class="section section--paper" id="up-next">
			<div class="container">
				<div class="section-head">
					<div>
						<p class="kicker"><?php esc_html_e( 'Up next', 'bdconf' ); ?></p>
						<h2 class="section-title section-title--sm"><?php esc_html_e( 'Rooms still open', 'bdconf' ); ?></h2>
					</div>
					<a class="link-arrow" href="<?php echo esc_url( get_post_type_archive_link( 'bd_event' ) ); ?>"><?php esc_html_e( 'All events', 'bdconf' ); ?> <?php echo bdc_icon( 'arrow' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
				</div>
				<div class="ecard-grids ecard-grids--cols" style="--cols: 4">
					<?php bdc_event_grids( $next, 'soon' ); ?>
				</div>
			</div>
		</section>
	<?php endif; ?>
</article>

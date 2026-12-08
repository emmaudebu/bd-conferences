<?php
/**
 * Closed-event panel: animated illustration and message.
 *
 * Two versions: the event has ended, or registration was closed early.
 *
 * @var array $args { event_id: int }
 */

$event_id = (int) $args['event_id'];
$event    = bde_get_event( $event_id );
$ended    = 'closed' === bde_event_state( $event_id );
$gallery  = get_page_by_path( 'conference-gallery' );
$contact  = get_page_by_path( 'contact-us' );
$day      = $event['start'] ? wp_date( 'j', $event['start'] ) : '';
$month    = $event['start'] ? strtoupper( wp_date( 'M', $event['start'] ) ) : '';

// Confetti pieces: x position, size, colour, fall duration, delay, sideways drift.
$confetti = array(
	array( 70, 8, '#c8102e', 7.5, 0, 30 ),
	array( 120, 6, '#ffffff', 9, 1.6, -20 ),
	array( 165, 7, '#d9a441', 8, 3.1, 25 ),
	array( 210, 5, '#ff5468', 10, 0.8, -35 ),
	array( 250, 8, '#ffffff', 7, 4.2, 15 ),
	array( 290, 6, '#c8102e', 9.5, 2.4, -25 ),
	array( 330, 7, '#d9a441', 8.5, 5.1, 30 ),
	array( 370, 5, '#ffffff', 7.8, 1.1, -15 ),
	array( 410, 8, '#ff5468', 9.2, 3.7, 20 ),
	array( 450, 6, '#c8102e', 8.2, 0.4, -30 ),
	array( 95, 5, '#d9a441', 10.5, 5.8, 18 ),
	array( 190, 6, '#ffffff', 9.8, 6.4, -22 ),
	array( 350, 6, '#c8102e', 10.2, 6.9, 26 ),
	array( 470, 5, '#ffffff', 8.8, 2.9, -18 ),
);
?>
<section class="event-closed" aria-labelledby="event-closed-title">
	<div class="container event-closed__grid">
		<div class="event-closed__art">
			<svg viewBox="0 0 520 360" role="img" aria-label="<?php echo esc_attr( $ended ? __( 'Illustration: an event ticket stamped ended, under stage lights', 'bdconf' ) : __( 'Illustration: an event ticket stamped closed, under stage lights', 'bdconf' ) ); ?>">
				<defs>
					<linearGradient id="ecBeam" x1="0" y1="0" x2="0" y2="1">
						<stop offset="0" stop-color="#fff" stop-opacity="0.5"/>
						<stop offset="1" stop-color="#fff" stop-opacity="0"/>
					</linearGradient>
					<radialGradient id="ecGlow" cx="0.5" cy="0.5" r="0.5">
						<stop offset="0" stop-color="#c8102e" stop-opacity="0.55"/>
						<stop offset="1" stop-color="#c8102e" stop-opacity="0"/>
					</radialGradient>
				</defs>

				<circle class="ec-glow" cx="260" cy="185" r="170" fill="url(#ecGlow)"/>

				<g class="ec-beam ec-beam--left"><polygon points="70,8 96,8 250,320 110,320" fill="url(#ecBeam)"/></g>
				<g class="ec-beam ec-beam--right"><polygon points="424,8 450,8 410,320 270,320" fill="url(#ecBeam)"/></g>
				<rect x="64" y="0" width="38" height="16" rx="4" fill="#2b303c"/>
				<rect x="418" y="0" width="38" height="16" rx="4" fill="#2b303c"/>

				<g class="ec-sparkles" fill="#fff">
					<circle class="ec-sparkle" cx="140" cy="70" r="2"/>
					<circle class="ec-sparkle" cx="380" cy="60" r="2.5" style="animation-delay:.8s"/>
					<circle class="ec-sparkle" cx="470" cy="150" r="2" style="animation-delay:1.6s"/>
					<circle class="ec-sparkle" cx="40" cy="170" r="2" style="animation-delay:2.2s"/>
					<circle class="ec-sparkle" cx="300" cy="40" r="1.6" style="animation-delay:1.1s"/>
				</g>

				<ellipse cx="260" cy="306" rx="220" ry="20" fill="#1f232d"/>

				<g class="ec-ticket">
					<path d="M150 118 h58 a12 12 0 0 0 24 0 h138 v124 h-138 a12 12 0 0 0 -24 0 h-58 z" fill="#ffffff"/>
					<line x1="220" y1="134" x2="220" y2="226" stroke="#d9d2c4" stroke-width="2" stroke-dasharray="5 6"/>
					<rect x="150" y="118" width="70" height="8" fill="#c8102e"/>
					<text class="ec-day" x="185" y="186" text-anchor="middle"><?php echo esc_html( $day ); ?></text>
					<text class="ec-month" x="185" y="208" text-anchor="middle"><?php echo esc_html( $month ); ?></text>
					<text class="ec-admit" x="246" y="146">ADMIT ONE</text>
					<rect x="246" y="158" width="104" height="9" rx="4.5" fill="#e9e3d8"/>
					<rect x="246" y="175" width="78" height="9" rx="4.5" fill="#e9e3d8"/>
					<rect x="246" y="206" width="56" height="16" rx="3" fill="#0b0d12"/>

					<g class="ec-stamp">
						<rect x="244" y="160" width="128" height="50" rx="6" fill="none" stroke="#c8102e" stroke-width="4"/>
						<rect x="250" y="166" width="116" height="38" rx="3" fill="none" stroke="#c8102e" stroke-width="1.5"/>
						<text class="ec-stamp__text" x="308" y="196" text-anchor="middle"><?php echo esc_html( $ended ? 'ENDED' : 'CLOSED' ); ?></text>
					</g>
				</g>

				<g class="ec-seats" fill="#232835">
					<?php for ( $i = 0; $i < 9; $i++ ) : ?>
						<?php $x = 34 + $i * 52; ?>
						<rect x="<?php echo (int) $x; ?>" y="300" width="40" height="44" rx="10"/>
						<rect x="<?php echo (int) ( $x - 3 ); ?>" y="330" width="46" height="30" rx="8" fill="#2d3340"/>
					<?php endfor; ?>
				</g>

				<g class="ec-confetti">
					<?php foreach ( $confetti as $c ) : ?>
						<rect x="<?php echo (int) $c[0]; ?>" y="-14" width="<?php echo (int) $c[1]; ?>" height="<?php echo (int) round( $c[1] * 1.6 ); ?>" rx="1.5" fill="<?php echo esc_attr( $c[2] ); ?>" style="animation-duration:<?php echo esc_attr( $c[3] ); ?>s;animation-delay:<?php echo esc_attr( $c[4] ); ?>s;--dx:<?php echo (int) $c[5]; ?>px"/>
					<?php endforeach; ?>
				</g>
			</svg>
		</div>

		<div class="event-closed__copy">
			<p class="event-closed__tag"><?php $ended ? esc_html_e( 'Event ended', 'bdconf' ) : esc_html_e( 'Registration closed', 'bdconf' ); ?></p>
			<h2 class="event-closed__title" id="event-closed-title">
				<?php $ended ? esc_html_e( 'That’s a wrap.', 'bdconf' ) : esc_html_e( 'Sign-ups have closed.', 'bdconf' ); ?>
			</h2>
			<p class="event-closed__text">
				<?php
				echo esc_html(
					$ended
						/* translators: %s: event title */
						? sprintf( __( 'Thank you to everyone who joined us for %s. Registration is closed, but there’s always another room worth being in.', 'bdconf' ), get_the_title( $event_id ) )
						/* translators: %s: event title */
						: sprintf( __( 'We’re no longer accepting registrations for %s. Explore our other upcoming events, or get in touch with the team.', 'bdconf' ), get_the_title( $event_id ) )
				);
				?>
			</p>
			<div class="event-closed__actions">
				<a class="btn btn--accent" href="<?php echo esc_url( get_post_type_archive_link( 'bd_event' ) ); ?>"><?php esc_html_e( 'See upcoming events', 'bdconf' ); ?> <?php echo bdc_icon( 'arrow' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
				<?php if ( $ended && $gallery ) : ?>
					<a class="btn btn--outline" href="<?php echo esc_url( get_permalink( $gallery ) ); ?>"><?php esc_html_e( 'View the gallery', 'bdconf' ); ?></a>
				<?php elseif ( ! $ended && $contact ) : ?>
					<a class="btn btn--outline" href="<?php echo esc_url( get_permalink( $contact ) ); ?>"><?php esc_html_e( 'Contact the team', 'bdconf' ); ?></a>
				<?php endif; ?>
			</div>
		</div>
	</div>
</section>

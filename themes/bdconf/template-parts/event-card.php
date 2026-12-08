<?php
/**
 * Event card. Two designs:
 * - "soon": the three nearest upcoming events, a full-bleed photo card.
 * - "card": every other event, a white card with the image inset.
 *
 * Pass array( 'variant' => 'soon' | 'card' ) to force one.
 */

$event_id = get_the_ID();
$event    = bde_get_event( $event_id );
$closed   = bde_is_closed( $event_id );
$state    = $closed ? 'closed' : bde_event_state( $event_id );
$types    = bdc_event_types( $event_id );
$variant  = isset( $args['variant'] ) ? $args['variant'] : ( in_array( $event_id, bdc_soon_event_ids(), true ) ? 'soon' : 'card' );
$date     = bde_format_date_range( $event_id );
$time     = $event['start'] ? wp_date( get_option( 'time_format', 'g:i a' ), $event['start'] ) : '';
// The summary, or the start of the description when no summary was written.
$excerpt  = wp_trim_words( wp_strip_all_tags( get_the_excerpt() ), 20 );
$badge    = 'closed' === $state ? __( 'Ended', 'bdconf' ) : ( $types ? $types[0]->name : __( 'Event', 'bdconf' ) );
$cta      = $closed ? __( 'View event', 'bdconf' ) : __( 'Register now', 'bdconf' );
$filters  = implode( ' ', wp_list_pluck( $types, 'slug' ) );
$star     = '<svg viewBox="0 0 24 24" width="11" height="11" aria-hidden="true"><path fill="currentColor" d="M12 2.5l2.9 6.1 6.6.8-4.9 4.6 1.3 6.6L12 17.3l-5.9 3.3 1.3-6.6-4.9-4.6 6.6-.8z"/></svg>';
?>
<?php if ( 'soon' === $variant ) : ?>

	<article class="ecard ecard--soon ecard--<?php echo esc_attr( $state ); ?>" data-types="<?php echo esc_attr( $filters ); ?>">
		<div class="ecard__photo">
			<?php
			if ( has_post_thumbnail() ) {
				the_post_thumbnail( 'medium_large', array( 'loading' => 'lazy', 'alt' => '' ) );
			}
			?>
		</div>
		<?php
		if ( 'closed' === bde_event_state( $event_id ) ) {
			$soon_badge = __( 'Ended', 'bdconf' );
		} elseif ( $closed ) {
			$soon_badge = __( 'Registration closed', 'bdconf' );
		} elseif ( 'live' === $state ) {
			$soon_badge = __( 'Happening now', 'bdconf' );
		} else {
			/* translators: %s: e.g. "in 3 days" */
			$soon_badge = sprintf( __( 'Starts %s', 'bdconf' ), mb_strtolower( bdc_when_label( $event_id ) ) );
		}
		?>
		<span class="ecard__badge"><?php echo $star; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php echo esc_html( $soon_badge ); ?></span>

		<div class="ecard__overlay">
			<h3 class="ecard__title"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h3>
			<?php if ( bde_location( $event_id ) ) : ?>
				<p class="ecard__sub"><?php echo bdc_icon( 'pin' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php echo esc_html( bde_location( $event_id ) ); ?></p>
			<?php endif; ?>
			<ul class="ecard__stats">
				<?php if ( $date ) : ?>
					<li><?php echo bdc_icon( 'calendar' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php echo esc_html( $date ); ?></li>
				<?php endif; ?>
				<?php if ( $time ) : ?>
					<li><?php echo bdc_icon( 'clock' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php echo esc_html( $time ); ?></li>
				<?php endif; ?>
				<?php if ( $types ) : ?>
					<li><?php echo bdc_icon( 'ticket' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php echo esc_html( $types[0]->name ); ?></li>
				<?php endif; ?>
			</ul>
			<div class="ecard__actions">
				<?php if ( $event['price'] ) : ?>
					<span class="ecard__price"><?php echo esc_html( $event['price'] ); ?></span>
				<?php endif; ?>
				<span class="ecard__btn ecard__btn--light"><?php echo esc_html( $cta ); ?></span>
			</div>
		</div>
	</article>

<?php else : ?>

	<article class="ecard ecard--card ecard--<?php echo esc_attr( $state ); ?>" data-types="<?php echo esc_attr( $filters ); ?>">
		<div class="ecard__media">
			<?php if ( has_post_thumbnail() ) : ?>
				<?php the_post_thumbnail( 'bdc-card', array( 'loading' => 'lazy', 'alt' => '' ) ); ?>
			<?php else : ?>
				<span class="ecard__placeholder" aria-hidden="true"><?php echo esc_html( mb_substr( get_the_title(), 0, 1 ) ); ?></span>
			<?php endif; ?>
			<span class="ecard__badge"><?php echo $star; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php echo esc_html( $badge ); ?></span>
		</div>

		<div class="ecard__body">
			<h3 class="ecard__title"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h3>
			<?php if ( $excerpt ) : ?>
				<p class="ecard__desc"><?php echo esc_html( $excerpt ); ?></p>
			<?php endif; ?>

			<ul class="ecard__stats">
				<?php if ( $date ) : ?>
					<li><?php echo bdc_icon( 'calendar' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><strong><?php echo esc_html( $date ); ?></strong></li>
				<?php endif; ?>
				<?php if ( $time ) : ?>
					<li><?php echo bdc_icon( 'clock' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><strong><?php echo esc_html( $time ); ?></strong></li>
				<?php endif; ?>
				<?php if ( $event['city'] ) : ?>
					<li><?php echo bdc_icon( 'pin' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><strong><?php echo esc_html( $event['city'] ); ?></strong></li>
				<?php endif; ?>
			</ul>

			<div class="ecard__chips">
				<?php if ( $event['price'] ) : ?>
					<span class="ecard__chip"><?php echo esc_html( $event['price'] ); ?></span>
				<?php endif; ?>
				<span class="ecard__chip"><?php echo esc_html( bdc_when_label( $event_id ) ); ?></span>
				<?php if ( count( $types ) > 1 ) : ?>
					<span class="ecard__chip">+<?php echo (int) ( count( $types ) - 1 ); ?></span>
				<?php endif; ?>
			</div>

			<span class="ecard__btn"><?php echo esc_html( $cta ); ?></span>
		</div>
	</article>

<?php endif; ?>

<?php
/**
 * Event card used on the home page and events archive.
 */

$event_id = get_the_ID();
$event    = bde_get_event( $event_id );
$closed   = bde_is_closed( $event_id );
$types    = bdc_event_types( $event_id );
$filters  = implode( ' ', wp_list_pluck( $types, 'slug' ) );
?>
<article class="event-card<?php echo $closed ? ' is-closed' : ''; ?>" data-types="<?php echo esc_attr( $filters ); ?>">
	<a class="event-card__media" href="<?php the_permalink(); ?>" tabindex="-1" aria-hidden="true">
		<?php if ( has_post_thumbnail() ) : ?>
			<?php the_post_thumbnail( 'bdc-card', array( 'loading' => 'lazy' ) ); ?>
		<?php else : ?>
			<span class="event-card__placeholder"><?php echo esc_html( mb_substr( get_the_title(), 0, 1 ) ); ?></span>
		<?php endif; ?>
		<?php bdc_date_badge( $event_id ); ?>
		<?php if ( $closed ) : ?>
			<span class="event-card__flag"><?php esc_html_e( 'Closed', 'bdconf' ); ?></span>
		<?php elseif ( 'live' === bde_event_state( $event_id ) ) : ?>
			<span class="event-card__flag event-card__flag--live"><?php esc_html_e( 'Happening now', 'bdconf' ); ?></span>
		<?php endif; ?>
	</a>
	<div class="event-card__body">
		<?php if ( $types ) : ?>
			<p class="event-card__type"><?php echo esc_html( $types[0]->name ); ?></p>
		<?php endif; ?>
		<h3 class="event-card__title"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h3>
		<ul class="event-card__meta">
			<li><?php echo bdc_icon( 'calendar' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php echo esc_html( bde_format_date_range( $event_id ) ); ?></li>
			<?php if ( bde_location( $event_id ) ) : ?>
				<li><?php echo bdc_icon( 'pin' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php echo esc_html( bde_location( $event_id ) ); ?></li>
			<?php endif; ?>
		</ul>
		<div class="event-card__foot">
			<span class="event-card__price"><?php echo esc_html( $event['price'] ); ?></span>
			<a class="link-arrow" href="<?php the_permalink(); ?>">
				<?php $closed ? esc_html_e( 'View recap', 'bdconf' ) : esc_html_e( 'Register', 'bdconf' ); ?>
				<?php echo bdc_icon( 'arrow' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			</a>
		</div>
	</div>
</article>

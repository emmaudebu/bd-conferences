<?php
/**
 * Events archive, plus event type and event group archives: photo header,
 * timeframe tabs, group tabs, type filters, search, and the photo cards.
 */

get_header();

$view      = bdc_events_view();
$term      = is_tax() ? get_queried_object() : null;
$base_url  = $term ? get_term_link( $term ) : get_post_type_archive_link( 'bd_event' );
$search    = trim( (string) get_query_var( 'q' ) );
$total     = (int) $GLOBALS['wp_query']->found_posts;
$hero_img  = (int) bdc_mod( 'hero_image' );
$types     = get_terms(
	array(
		'taxonomy'   => 'bd_event_type',
		'hide_empty' => true,
	)
);
$keep_view = function ( $url ) use ( $view ) {
	return 'past' === $view ? add_query_arg( 'when', 'past', $url ) : $url;
};
$group     = $term && 'bd_event_group' === $term->taxonomy ? $term : null;
$groups    = function_exists( 'bde_event_groups' ) ? bde_event_groups() : array();
?>

<header class="page-hero<?php echo $hero_img ? ' page-hero--image' : ''; ?>">
	<?php if ( $hero_img ) : ?>
		<div class="page-hero__bg"><?php echo wp_get_attachment_image( $hero_img, 'bdc-wide', false, array( 'alt' => '' ) ); ?></div>
	<?php endif; ?>
	<div class="container">
		<p class="kicker kicker--light page-hero__kicker"><?php echo esc_html( $term && ! $group ? __( 'Event type', 'bdconf' ) : __( 'Events', 'bdconf' ) ); ?></p>
		<h1 class="page-hero__title">
			<?php
			if ( $group ) {
				echo esc_html( 'past' === $view ? sprintf( /* translators: %s: group, e.g. Lagos */ __( 'Past %s events', 'bdconf' ), bde_group_short_name( $group ) ) : $group->name );
			} elseif ( $term ) {
				single_term_title();
			} else {
				'past' === $view ? esc_html_e( 'Past events', 'bdconf' ) : esc_html_e( 'Upcoming events', 'bdconf' );
			}
			?>
		</h1>
		<p class="page-hero__lead">
			<?php
			echo esc_html(
				'past' === $view
					? __( 'Conferences, summits and award nights we’ve convened. Open any event for photos and details.', 'bdconf' )
					: __( 'Reserve your seat at the conversations shaping African business.', 'bdconf' )
			);
			?>
		</p>
		<nav class="tabs" aria-label="<?php esc_attr_e( 'Event timeframe', 'bdconf' ); ?>">
			<a class="tabs__item<?php echo 'upcoming' === $view ? ' is-active' : ''; ?>" href="<?php echo esc_url( $base_url ); ?>" <?php echo 'upcoming' === $view ? 'aria-current="page"' : ''; ?>><?php esc_html_e( 'Upcoming', 'bdconf' ); ?></a>
			<a class="tabs__item<?php echo 'past' === $view ? ' is-active' : ''; ?>" href="<?php echo esc_url( add_query_arg( 'when', 'past', $base_url ) ); ?>" <?php echo 'past' === $view ? 'aria-current="page"' : ''; ?>><?php esc_html_e( 'Past', 'bdconf' ); ?></a>
		</nav>
	</div>
</header>

<section class="section section--first">
	<div class="container">
		<?php if ( $groups ) : ?>
			<nav class="egroups" aria-label="<?php esc_attr_e( 'Event groups', 'bdconf' ); ?>">
				<a class="egroups__tab<?php echo $group ? '' : ' is-active'; ?>" href="<?php echo esc_url( $keep_view( get_post_type_archive_link( 'bd_event' ) ) ); ?>"<?php echo $group ? '' : ' aria-current="page"'; ?>>
					<?php esc_html_e( 'All events', 'bdconf' ); ?>
					<span class="egroups__count"><?php echo esc_html( number_format_i18n( bdc_group_event_count( 0, $view ) ) ); ?></span>
				</a>
				<?php foreach ( $groups as $item ) : ?>
					<?php $count = bdc_group_event_count( $item->term_id, $view ); ?>
					<a class="egroups__tab<?php echo $group && $group->term_id === $item->term_id ? ' is-active' : ''; ?><?php echo $count ? '' : ' is-empty'; ?>" href="<?php echo esc_url( $keep_view( get_term_link( $item ) ) ); ?>"<?php echo $group && $group->term_id === $item->term_id ? ' aria-current="page"' : ''; ?>>
						<?php echo esc_html( bde_group_short_name( $item ) ); ?>
						<span class="egroups__count"><?php echo esc_html( number_format_i18n( $count ) ); ?></span>
					</a>
				<?php endforeach; ?>
			</nav>
		<?php endif; ?>

		<div class="events-toolbar">
			<?php if ( $types && ! is_wp_error( $types ) ) : ?>
				<nav class="chips" aria-label="<?php esc_attr_e( 'Event types', 'bdconf' ); ?>">
					<a class="chip<?php echo $term && ! $group ? '' : ' is-active'; ?>" href="<?php echo esc_url( $keep_view( get_post_type_archive_link( 'bd_event' ) ) ); ?>"><?php esc_html_e( 'All', 'bdconf' ); ?></a>
					<?php foreach ( $types as $type ) : ?>
						<a class="chip<?php echo $term && $term->term_id === $type->term_id ? ' is-active' : ''; ?>" href="<?php echo esc_url( $keep_view( get_term_link( $type ) ) ); ?>"><?php echo esc_html( $type->name ); ?></a>
					<?php endforeach; ?>
				</nav>
			<?php endif; ?>
			<form class="events-search" method="get" action="<?php echo esc_url( $base_url ); ?>" role="search">
				<?php if ( 'past' === $view ) : ?>
					<input type="hidden" name="when" value="past">
				<?php endif; ?>
				<input type="search" name="q" value="<?php echo esc_attr( $search ); ?>" placeholder="<?php esc_attr_e( 'Search events…', 'bdconf' ); ?>" aria-label="<?php esc_attr_e( 'Search events', 'bdconf' ); ?>">
				<button type="submit" aria-label="<?php esc_attr_e( 'Search', 'bdconf' ); ?>">
					<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M20 20l-4-4"/></svg>
				</button>
			</form>
		</div>

		<p class="events-count">
			<?php
			if ( '' !== $search ) {
				/* translators: 1: number of events, 2: search term */
				echo esc_html( sprintf( _n( '%1$s event matching “%2$s”', '%1$s events matching “%2$s”', $total, 'bdconf' ), number_format_i18n( $total ), $search ) );
				echo ' · <a href="' . esc_url( $keep_view( $base_url ) ) . '">' . esc_html__( 'Clear search', 'bdconf' ) . '</a>';
			} else {
				/* translators: %s: number of events */
				echo esc_html( sprintf( _n( '%s event', '%s events', $total, 'bdconf' ), number_format_i18n( $total ) ) );
			}
			?>
		</p>

		<?php if ( have_posts() ) : ?>
			<div class="ecard-grids">
				<?php bdc_event_grids( $GLOBALS['wp_query']->posts, 'soon' ); ?>
			</div>
			<?php
			the_posts_pagination(
				array(
					'mid_size'  => 1,
					'prev_text' => __( 'Previous', 'bdconf' ),
					'next_text' => __( 'Next', 'bdconf' ),
				)
			);
			?>
		<?php else : ?>
			<div class="empty-state">
				<p>
					<?php
					if ( '' !== $search ) {
						esc_html_e( 'No events match your search. Try another word, or browse all events.', 'bdconf' );
					} elseif ( $group ) {
						'past' === $view
							? esc_html_e( 'No past events in this group yet.', 'bdconf' )
							: esc_html_e( 'No upcoming events in this group right now. New dates are announced regularly.', 'bdconf' );
					} elseif ( 'past' === $view ) {
						esc_html_e( 'No past events to show yet.', 'bdconf' );
					} else {
						esc_html_e( 'No upcoming events right now. New dates are announced regularly.', 'bdconf' );
					}
					?>
				</p>
				<?php if ( 'upcoming' === $view && '' === $search ) : ?>
					<a class="link-arrow" href="<?php echo esc_url( add_query_arg( 'when', 'past', $base_url ) ); ?>"><?php esc_html_e( 'Browse past events', 'bdconf' ); ?> <?php echo bdc_icon( 'arrow' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
				<?php endif; ?>
			</div>
		<?php endif; ?>
	</div>
</section>

<?php
get_footer();

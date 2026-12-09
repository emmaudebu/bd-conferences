<?php
/**
 * Home: upcoming event cards with type filters.
 */

if ( ! bdc_events_active() ) {
	return;
}
$columns  = max( 2, min( 4, (int) bdc_mod( 'events_columns' ) ) );
$rows     = max( 1, min( 4, (int) bdc_mod( 'events_rows' ) ) );
$upcoming = bde_query_events( 'upcoming', array( 'posts_per_page' => $columns * $rows ) );
$types    = bdc_mod( 'events_filters' ) ? get_terms(
	array(
		'taxonomy'   => 'bd_event_type',
		'hide_empty' => true,
	)
) : array();
?>
<section class="section" id="events">
	<div class="container">
		<div class="section-head">
			<div>
				<?php if ( bdc_mod( 'events_kicker' ) ) : ?>
					<p class="kicker"><?php echo esc_html( bdc_mod( 'events_kicker' ) ); ?></p>
				<?php endif; ?>
				<h2 class="section-title"><?php echo esc_html( bdc_mod( 'events_title' ) ); ?></h2>
			</div>
			<?php if ( bdc_mod( 'events_link_label' ) ) : ?>
				<a class="link-arrow" href="<?php echo esc_url( get_post_type_archive_link( 'bd_event' ) ); ?>"><?php echo esc_html( bdc_mod( 'events_link_label' ) ); ?> <?php echo bdc_icon( 'arrow' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
			<?php endif; ?>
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
			<div class="ecard-grids ecard-grids--cols" data-filter-target="home-events" style="--cols: <?php echo (int) $columns; ?>">
				<?php
				$style = bdc_mod( 'events_style' );
				'mixed' === $style
					? bdc_event_grids( $upcoming->posts, '', $columns )
					: bdc_event_grids( $upcoming->posts, 'card' === $style ? 'card' : 'soon' );
				?>
			</div>
		<?php else : ?>
			<div class="empty-state">
				<p><?php esc_html_e( 'New events are being lined up. Check back soon.', 'bdconf' ); ?></p>
			</div>
		<?php endif; ?>
	</div>
</section>

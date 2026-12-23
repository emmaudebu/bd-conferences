<?php
/**
 * Built page: event cards, upcoming or past, optionally of one type or group.
 *
 * @var array $args { d: array, section: array }
 */

if ( ! bdc_events_active() ) {
	return;
}
$d    = $args['d'];
$past = 'past' === $d['when'];
$tax  = array();
$link = get_post_type_archive_link( 'bd_event' );
foreach ( array( 'type' => 'bd_event_type', 'group' => 'bd_event_group' ) as $key => $taxonomy ) {
	$term = $d[ $key ] ? get_term( $d[ $key ], $taxonomy ) : null;
	if ( $term && ! is_wp_error( $term ) ) {
		$tax[] = array(
			'taxonomy' => $taxonomy,
			'terms'    => $term->term_id,
		);
		$link  = get_term_link( $term );
	}
}
$query = bde_query_events( $past ? 'past' : 'upcoming', array_merge( array( 'posts_per_page' => $d['count'] ), $tax ? array( 'tax_query' => $tax ) : array() ) );
$link  = $past ? add_query_arg( 'when', 'past', $link ) : $link;
?>
<div class="container">
	<div class="section-head pb-events__head">
		<?php bdc_pb_head( $d ); ?>
		<?php if ( bdc_pb_editing() ) : ?>
			<a class="link-arrow" href="#"><?php echo bdc_pb_text( 'link', $d['link'], 'span', '', 'text', __( 'Link to all events', 'bdconf' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?> <?php echo bdc_icon( 'arrow' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
		<?php elseif ( $d['link'] && ! is_wp_error( $link ) ) : ?>
			<a class="link-arrow" href="<?php echo esc_url( $link ); ?>"><?php echo esc_html( $d['link'] ); ?> <?php echo bdc_icon( 'arrow' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
		<?php endif; ?>
	</div>
	<?php if ( $query->have_posts() ) : ?>
		<div class="ecard-grids ecard-grids--cols" style="--cols: <?php echo (int) min( 3, max( 1, $query->post_count ) ); ?>">
			<?php bdc_event_grids( $query->posts, 'card' ); ?>
		</div>
	<?php else : ?>
		<div class="empty-state">
			<p><?php $past ? esc_html_e( 'No past events to show yet.', 'bdconf' ) : esc_html_e( 'New events are being lined up. Check back soon.', 'bdconf' ); ?></p>
		</div>
	<?php endif; ?>
</div>

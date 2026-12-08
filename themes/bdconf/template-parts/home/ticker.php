<?php
/**
 * Home: scrolling band of event names and dates.
 */

if ( ! bdc_events_active() ) {
	return;
}
$ticker = bde_query_events( 'upcoming', array( 'posts_per_page' => 10, 'fields' => 'ids' ) )->posts;
if ( count( $ticker ) < 4 ) {
	$ticker = array_merge( $ticker, bde_query_events( 'past', array( 'posts_per_page' => 8, 'fields' => 'ids' ) )->posts );
}
if ( ! $ticker ) {
	return;
}
?>
<div class="ticker ticker--<?php echo esc_attr( bdc_mod( 'ticker_speed' ) ); ?>" aria-hidden="true">
	<?php if ( bdc_mod( 'ticker_label' ) ) : ?>
		<span class="ticker__label"><span class="ticker__pulse"></span><?php echo esc_html( bdc_mod( 'ticker_label' ) ); ?></span>
	<?php endif; ?>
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

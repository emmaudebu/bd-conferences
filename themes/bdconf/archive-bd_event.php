<?php
/**
 * Events archive and event type archives.
 */

get_header();

$view     = bdc_events_view();
$base_url = is_tax() ? get_term_link( get_queried_object() ) : get_post_type_archive_link( 'bd_event' );
?>

<header class="page-hero">
	<div class="container">
		<p class="eyebrow eyebrow--light"><?php esc_html_e( 'Events', 'bdconf' ); ?></p>
		<h1 class="page-hero__title">
			<?php
			if ( is_tax() ) {
				single_term_title();
			} else {
				'past' === $view ? esc_html_e( 'Past events', 'bdconf' ) : esc_html_e( 'Upcoming events', 'bdconf' );
			}
			?>
		</h1>
		<nav class="tabs" aria-label="<?php esc_attr_e( 'Event timeframe', 'bdconf' ); ?>">
			<a class="tabs__item<?php echo 'upcoming' === $view ? ' is-active' : ''; ?>" href="<?php echo esc_url( $base_url ); ?>" <?php echo 'upcoming' === $view ? 'aria-current="page"' : ''; ?>><?php esc_html_e( 'Upcoming', 'bdconf' ); ?></a>
			<a class="tabs__item<?php echo 'past' === $view ? ' is-active' : ''; ?>" href="<?php echo esc_url( add_query_arg( 'when', 'past', $base_url ) ); ?>" <?php echo 'past' === $view ? 'aria-current="page"' : ''; ?>><?php esc_html_e( 'Past', 'bdconf' ); ?></a>
		</nav>
	</div>
</header>

<section class="section">
	<div class="container">
		<?php if ( have_posts() ) : ?>
			<div class="event-grid">
				<?php
				while ( have_posts() ) :
					the_post();
					get_template_part( 'template-parts/event-card' );
				endwhile;
				?>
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
					'past' === $view
						? esc_html_e( 'No past events to show yet.', 'bdconf' )
						: esc_html_e( 'No upcoming events right now. New dates are announced regularly.', 'bdconf' );
					?>
				</p>
				<?php if ( 'upcoming' === $view ) : ?>
					<a class="link-arrow" href="<?php echo esc_url( add_query_arg( 'when', 'past', $base_url ) ); ?>"><?php esc_html_e( 'Browse past events', 'bdconf' ); ?> <?php echo bdc_icon( 'arrow' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
				<?php endif; ?>
			</div>
		<?php endif; ?>
	</div>
</section>

<?php
get_footer();

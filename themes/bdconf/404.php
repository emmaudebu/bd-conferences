<?php
/**
 * Not found.
 */

get_header();
?>
<section class="section section--first">
	<div class="container container--narrow empty-state empty-state--big">
		<p class="eyebrow"><?php esc_html_e( 'Error 404', 'bdconf' ); ?></p>
		<h1 class="section-title"><?php esc_html_e( 'This page has left the room.', 'bdconf' ); ?></h1>
		<p><?php esc_html_e( 'The page you’re looking for may have moved. Try the events calendar instead.', 'bdconf' ); ?></p>
		<?php if ( bdc_events_active() ) : ?>
			<a class="btn btn--accent" href="<?php echo esc_url( get_post_type_archive_link( 'bd_event' ) ); ?>"><?php esc_html_e( 'See upcoming events', 'bdconf' ); ?></a>
		<?php endif; ?>
	</div>
</section>
<?php
get_footer();

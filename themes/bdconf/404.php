<?php
/**
 * Not found: an empty conference hall with a swinging spotlight, then ways back in.
 */

get_header();

$soon = bdc_events_active() ? bde_query_events( 'upcoming', array( 'posts_per_page' => 3 ) )->posts : array();
$links = array_filter(
	array(
		get_page_by_path( 'about-us' ),
		get_page_by_path( 'conference-gallery' ),
		get_page_by_path( 'partnership' ),
		get_page_by_path( 'contact-us' ),
	)
);
?>
<section class="e404" aria-labelledby="e404-title">
	<div class="e404__stage" aria-hidden="true">
		<span class="e404__num">4<span class="e404__flicker">0</span>4</span>

		<svg class="e404__scene" viewBox="0 0 1200 560" preserveAspectRatio="xMidYMax slice" focusable="false">
			<defs>
				<linearGradient id="e404-beam" x1="0" y1="0" x2="0" y2="1">
					<stop offset="0" stop-color="#fff6d8" stop-opacity=".55"/>
					<stop offset=".7" stop-color="#ffd27a" stop-opacity=".12"/>
					<stop offset="1" stop-color="#ffd27a" stop-opacity="0"/>
				</linearGradient>
				<radialGradient id="e404-pool" cx=".5" cy=".5" r=".5">
					<stop offset="0" stop-color="#fff1c4" stop-opacity=".55"/>
					<stop offset="1" stop-color="#fff1c4" stop-opacity="0"/>
				</radialGradient>
				<g id="e404-seat">
					<path d="M0 26 Q0 0 22 0 H38 Q60 0 60 26 V40 H0 Z" fill="#1d212b"/>
					<rect x="-4" y="36" width="68" height="14" rx="6" fill="#262b37"/>
					<rect x="4" y="50" width="6" height="16" fill="#151820"/>
					<rect x="50" y="50" width="6" height="16" fill="#151820"/>
				</g>
			</defs>

			<!-- Stage and spotlight -->
			<rect x="0" y="330" width="1200" height="230" fill="#11141b"/>
			<path d="M120 330 H1080 L1160 380 H40 Z" fill="#171b24"/>
			<g class="e404__light">
				<path d="M600 -10 L470 360 Q600 392 730 360 Z" fill="url(#e404-beam)"/>
				<ellipse cx="600" cy="362" rx="150" ry="26" fill="url(#e404-pool)"/>
			</g>
			<g class="e404__lamp">
				<rect x="584" y="-6" width="32" height="26" rx="6" fill="#2a2f3b"/>
				<rect x="590" y="18" width="20" height="6" rx="3" fill="#fff4cf"/>
			</g>

			<!-- Lone microphone -->
			<g class="e404__mic">
				<rect x="597" y="250" width="6" height="104" rx="3" fill="#3a404d"/>
				<rect x="578" y="350" width="44" height="7" rx="3.5" fill="#3a404d"/>
				<rect x="590" y="226" width="20" height="34" rx="10" fill="#c8102e"/>
				<rect x="593" y="232" width="14" height="3" rx="1.5" fill="#ff8090"/>
				<rect x="593" y="239" width="14" height="3" rx="1.5" fill="#ff8090"/>
			</g>

			<!-- Dust in the beam -->
			<g class="e404__dust" fill="#fff4cf">
				<circle cx="560" cy="300" r="2"/><circle cx="610" cy="260" r="1.5"/><circle cx="650" cy="320" r="2.2"/>
				<circle cx="585" cy="180" r="1.4"/><circle cx="630" cy="140" r="1.8"/><circle cx="540" cy="230" r="1.2"/>
				<circle cx="670" cy="210" r="1.5"/><circle cx="600" cy="90" r="1.3"/>
			</g>

			<!-- Empty seats -->
			<g class="e404__row e404__row--1">
				<?php for ( $i = 0; $i < 14; $i++ ) : ?>
					<use href="#e404-seat" x="<?php echo (int) ( 20 + $i * 84 ); ?>" y="400"/>
				<?php endfor; ?>
			</g>
			<g class="e404__row e404__row--2">
				<?php for ( $i = 0; $i < 15; $i++ ) : ?>
					<use href="#e404-seat" x="<?php echo (int) ( -22 + $i * 84 ); ?>" y="474" transform="scale(1)"/>
				<?php endfor; ?>
			</g>
		</svg>
	</div>

	<div class="container e404__body">
		<p class="kicker kicker--light"><?php esc_html_e( 'Error 404', 'bdconf' ); ?></p>
		<h1 class="e404__title" id="e404-title"><?php esc_html_e( 'This room is empty.', 'bdconf' ); ?></h1>
		<p class="e404__text"><?php esc_html_e( 'The page you’re looking for has moved, ended or never existed. Let’s get you to the right room.', 'bdconf' ); ?></p>

		<div class="e404__actions">
			<?php if ( bdc_events_active() ) : ?>
				<a class="btn btn--accent" href="<?php echo esc_url( get_post_type_archive_link( 'bd_event' ) ); ?>"><?php esc_html_e( 'See upcoming events', 'bdconf' ); ?> <?php echo bdc_icon( 'arrow' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
			<?php endif; ?>
			<a class="btn btn--ghost" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Back to the home page', 'bdconf' ); ?></a>
		</div>

		<?php if ( bdc_events_active() ) : ?>
			<form class="e404__search" method="get" action="<?php echo esc_url( get_post_type_archive_link( 'bd_event' ) ); ?>" role="search">
				<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M20 20l-4-4"/></svg>
				<input type="search" name="q" placeholder="<?php esc_attr_e( 'Search events, e.g. CEO Forum', 'bdconf' ); ?>" aria-label="<?php esc_attr_e( 'Search events', 'bdconf' ); ?>">
				<button type="submit"><?php esc_html_e( 'Search', 'bdconf' ); ?></button>
			</form>
		<?php endif; ?>

		<?php if ( $links ) : ?>
			<nav class="e404__links" aria-label="<?php esc_attr_e( 'Popular pages', 'bdconf' ); ?>">
				<?php foreach ( $links as $page ) : ?>
					<a href="<?php echo esc_url( get_permalink( $page ) ); ?>"><?php echo esc_html( get_the_title( $page ) ); ?></a>
				<?php endforeach; ?>
			</nav>
		<?php endif; ?>
	</div>
</section>

<?php if ( $soon ) : ?>
	<section class="section e404__soon">
		<div class="container">
			<div class="section-head">
				<div>
					<p class="kicker"><?php esc_html_e( 'While you’re here', 'bdconf' ); ?></p>
					<h2 class="section-title"><?php esc_html_e( 'Rooms filling up soon', 'bdconf' ); ?></h2>
				</div>
				<a class="link-arrow" href="<?php echo esc_url( get_post_type_archive_link( 'bd_event' ) ); ?>"><?php esc_html_e( 'All events', 'bdconf' ); ?> <?php echo bdc_icon( 'arrow' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
			</div>
			<div class="ecard-grids ecard-grids--cols" style="--cols: 3">
				<?php bdc_event_grids( $soon, 'soon' ); ?>
			</div>
		</div>
	</section>
<?php endif; ?>
<?php
get_footer();

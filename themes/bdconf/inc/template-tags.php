<?php
/**
 * Small rendering helpers shared by the templates.
 */

defined( 'ABSPATH' ) || exit;

function bdc_events_active() {
	return function_exists( 'bde_get_event' );
}

function bdc_events_view() {
	return 'past' === get_query_var( 'when' ) ? 'past' : 'upcoming';
}

function bdc_icon( $name ) {
	$paths = array(
		'calendar'  => '<rect x="3" y="4.5" width="18" height="16" rx="2.5"/><path d="M3 9.5h18M8 2.5v4M16 2.5v4"/>',
		'pin'       => '<path d="M12 21s-7-6.1-7-11.5a7 7 0 0 1 14 0C19 14.9 12 21 12 21z"/><circle cx="12" cy="9.5" r="2.5"/>',
		'clock'     => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
		'ticket'    => '<path d="M3 8a2 2 0 0 0 2-2h14a2 2 0 0 0 2 2v2a2 2 0 0 0 0 4v2a2 2 0 0 0-2 2H5a2 2 0 0 0-2-2v-2a2 2 0 0 0 0-4z"/><path d="M14 6v12" stroke-dasharray="2 2"/>',
		'arrow'     => '<path d="M5 12h14M13 6l6 6-6 6"/>',
		'menu'      => '<path d="M4 7h16M4 12h16M4 17h16"/>',
		'close'     => '<path d="M6 6l12 12M18 6L6 18"/>',
		'mail'      => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 7l9 6 9-6"/>',
		'phone'     => '<path d="M5 3h4l2 5-2.5 1.5a11 11 0 0 0 6 6L16 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 5a2 2 0 0 1 2-2z"/>',
		'user'      => '<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>',
		'facebook'  => '<path d="M14 8h3V4h-3a4 4 0 0 0-4 4v3H7v4h3v7h4v-7h3l1-4h-4V8z"/>',
		'x'         => '<path d="M4 4l16 16M20 4L4 20"/>',
		'instagram' => '<rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17.5" cy="6.5" r="1" fill="currentColor"/>',
		'linkedin'  => '<rect x="3" y="3" width="18" height="18" rx="2"/><path d="M8 10v7M8 7v.01M12 17v-4a2 2 0 0 1 4 0v4M12 10v7"/>',
		'youtube'   => '<rect x="2.5" y="5" width="19" height="14" rx="4"/><path d="M10 9l5 3-5 3z" fill="currentColor"/>',
	);
	if ( ! isset( $paths[ $name ] ) ) {
		return '';
	}
	return '<svg class="icon icon--' . esc_attr( $name ) . '" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $paths[ $name ] . '</svg>';
}

function bdc_logo() {
	if ( has_custom_logo() ) {
		the_custom_logo();
		return;
	}
	printf(
		'<a class="wordmark" href="%s" rel="home"><span class="wordmark__main">BusinessDay</span><span class="wordmark__sub">%s</span></a>',
		esc_url( home_url( '/' ) ),
		esc_html__( 'Conferences', 'bdconf' )
	);
}

function bdc_menu_fallback() {
	$links = array();
	if ( bdc_events_active() ) {
		$links[] = array( get_post_type_archive_link( 'bd_event' ), __( 'Events', 'bdconf' ) );
	}
	foreach ( array( 'about-us', 'our-partners', 'contact-us' ) as $slug ) {
		$page = get_page_by_path( $slug );
		if ( $page ) {
			$links[] = array( get_permalink( $page ), get_the_title( $page ) );
		}
	}
	echo '<ul class="menu">';
	foreach ( $links as $link ) {
		printf( '<li><a href="%s">%s</a></li>', esc_url( $link[0] ), esc_html( $link[1] ) );
	}
	echo '</ul>';
}

function bdc_social_links() {
	$out = '';
	foreach ( array( 'facebook', 'x', 'instagram', 'linkedin', 'youtube' ) as $network ) {
		$url = bdc_mod( $network );
		if ( $url ) {
			$out .= sprintf( '<a href="%1$s" target="_blank" rel="noopener" aria-label="%2$s">%3$s</a>', esc_url( $url ), esc_attr( ucfirst( $network ) ), bdc_icon( $network ) );
		}
	}
	if ( $out ) {
		echo '<div class="social">' . $out . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from escaped parts above.
	}
}

/**
 * Numbers for the stats band, counted from real event data.
 *
 * @return array<int, array{0:string,1:string}>
 */
function bdc_stats() {
	if ( ! bdc_events_active() ) {
		return array();
	}
	$past     = bde_query_events( 'past', array( 'posts_per_page' => 1, 'fields' => 'ids' ) )->found_posts;
	$upcoming = bde_query_events( 'upcoming', array( 'posts_per_page' => 1, 'fields' => 'ids' ) )->found_posts;

	global $wpdb;
	$cities = (int) $wpdb->get_var(
		"SELECT COUNT(DISTINCT LOWER(TRIM(m.meta_value))) FROM {$wpdb->postmeta} m
		JOIN {$wpdb->posts} p ON p.ID = m.post_id AND p.post_type = 'bd_event' AND p.post_status = 'publish'
		WHERE m.meta_key = '_bde_city' AND m.meta_value <> ''"
	);

	$stats = array(
		array( number_format_i18n( $past ), __( 'Events convened', 'bdconf' ) ),
		array( number_format_i18n( $upcoming ), __( 'Upcoming events', 'bdconf' ) ),
		array( number_format_i18n( $cities ), _n( 'City', 'Cities', $cities, 'bdconf' ) ),
	);
	if ( bdc_mod( 'delegates' ) ) {
		$stats[] = array( bdc_mod( 'delegates' ), bdc_mod( 'delegates_label' ) );
	}
	return $stats;
}

/**
 * Day/month badge for an event card.
 */
function bdc_date_badge( $event_id ) {
	$e = bde_get_event( $event_id );
	if ( ! $e['start'] ) {
		return;
	}
	printf(
		'<span class="date-badge"><span class="date-badge__day">%s</span><span class="date-badge__month">%s</span></span>',
		esc_html( wp_date( 'j', $e['start'] ) ),
		esc_html( wp_date( 'M', $e['start'] ) )
	);
}

function bdc_event_types( $event_id ) {
	$terms = get_the_terms( $event_id, 'bd_event_type' );
	return ( $terms && ! is_wp_error( $terms ) ) ? $terms : array();
}

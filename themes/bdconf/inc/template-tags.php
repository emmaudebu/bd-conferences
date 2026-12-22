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
 * The three numbers counted from event data: events convened, upcoming events, cities.
 *
 * @return string[]
 */
function bdc_stats_values() {
	if ( ! bdc_events_active() ) {
		return array( '0', '0', '0' );
	}
	// Events that have taken place, counting rescheduled events by their last edition.
	$past     = count( bdc_convened_events( PHP_INT_MAX, true ) );
	$upcoming = bde_query_events( 'upcoming', array( 'posts_per_page' => 1, 'fields' => 'ids' ) )->found_posts;

	global $wpdb;
	$cities = (int) $wpdb->get_var(
		"SELECT COUNT(DISTINCT LOWER(TRIM(m.meta_value))) FROM {$wpdb->postmeta} m
		JOIN {$wpdb->posts} p ON p.ID = m.post_id AND p.post_type = 'bd_event' AND p.post_status = 'publish'
		WHERE m.meta_key = '_bde_city' AND m.meta_value <> ''"
	);
	return array( number_format_i18n( $past ), number_format_i18n( $upcoming ), number_format_i18n( $cities ) );
}

/**
 * Numbers for the stats band: the counted figures with the wording from the Home page screen,
 * plus the optional figure set by hand.
 *
 * @return array<int, array{value:string, label:string, desc:string, icon:string}>
 */
function bdc_stats() {
	if ( ! bdc_events_active() ) {
		return array();
	}
	$values = bdc_stats_values();
	$stats  = array();
	foreach ( array( 'ticket', 'calendar', 'pin' ) as $i => $icon ) {
		$n       = $i + 1;
		$stats[] = array(
			'value' => $values[ $i ],
			'label' => bdc_mod( "stat{$n}_label" ),
			'desc'  => bdc_mod( "stat{$n}_desc" ),
			'icon'  => $icon,
		);
	}
	if ( bdc_mod( 'delegates' ) ) {
		$stats[] = array(
			'value' => bdc_mod( 'delegates' ),
			'label' => bdc_mod( 'delegates_label' ),
			'desc'  => bdc_mod( 'delegates_desc' ),
			'icon'  => 'user',
		);
	}
	return $stats;
}

/**
 * Day/month badge for an event card.
 */
function bdc_date_badge( $event_id ) {
	$e = bde_get_event( $event_id );
	if ( ! $e['start'] ) {
		printf(
			'<span class="date-badge date-badge--tba">%s<span class="date-badge__month">%s</span></span>',
			bdc_icon( 'calendar' ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed SVG.
			esc_html__( 'Soon', 'bdconf' )
		);
		return;
	}
	printf(
		'<span class="date-badge"><span class="date-badge__day">%s</span><span class="date-badge__month">%s</span></span>',
		esc_html( wp_date( 'j', $e['start'] ) ),
		esc_html( wp_date( 'M', $e['start'] ) )
	);
}

/**
 * Short relative label: "Today", "Tomorrow", "In 5 days", "Happening now", "Ended".
 */
function bdc_when_label( $event_id ) {
	$state = bde_event_state( $event_id );
	if ( 'closed' === $state ) {
		return __( 'Ended', 'bdconf' );
	}
	if ( 'live' === $state ) {
		return __( 'Happening now', 'bdconf' );
	}
	$start = bde_get_event( $event_id )['start'];
	if ( ! $start ) {
		return __( 'Date coming soon', 'bdconf' );
	}
	$days  = (int) floor( ( strtotime( wp_date( 'Y-m-d', $start ) ) - strtotime( wp_date( 'Y-m-d' ) ) ) / DAY_IN_SECONDS );
	if ( $days <= 0 ) {
		return __( 'Today', 'bdconf' );
	}
	if ( 1 === $days ) {
		return __( 'Tomorrow', 'bdconf' );
	}
	/* translators: %d: number of days */
	return sprintf( _n( 'In %d day', 'In %d days', $days, 'bdconf' ), $days );
}

/**
 * The nearest upcoming events still taking registrations: shown with the "coming up soon" card.
 *
 * @param int $count How many (one row's worth on the home page).
 * @return int[]
 */
function bdc_soon_event_ids( $count = 3 ) {
	static $cache = array();
	$count = max( 1, (int) $count );
	if ( ! isset( $cache[ $count ] ) ) {
		$ids = array();
		if ( bdc_events_active() ) {
			foreach ( bde_query_events( 'upcoming', array( 'posts_per_page' => $count + 6, 'fields' => 'ids' ) )->posts as $id ) {
				if ( ! bde_is_closed( $id ) ) {
					$ids[] = (int) $id;
				}
				if ( count( $ids ) === $count ) {
					break;
				}
			}
		}
		$cache[ $count ] = $ids;
	}
	return $cache[ $count ];
}

/**
 * Render event cards: "coming up soon" cards in their own row first, then the rest.
 *
 * @param WP_Post[] $posts      Events, in display order.
 * @param string    $variant    'soon' or 'card' to use one design for every event.
 * @param int       $soon_count How many of the nearest events get the "soon" design (0 for none).
 */
function bdc_event_grids( $posts, $variant = '', $soon_count = 3 ) {
	$soon = array();
	$rest = array();
	$ids  = $soon_count ? bdc_soon_event_ids( $soon_count ) : array();
	foreach ( $posts as $post ) {
		if ( 'soon' === $variant || ( '' === $variant && in_array( (int) $post->ID, $ids, true ) ) ) {
			$soon[] = $post;
		} else {
			$rest[] = $post;
		}
	}
	foreach ( array(
		'soon' => $soon,
		'card' => $rest,
	) as $variant => $list ) {
		if ( ! $list ) {
			continue;
		}
		echo '<div class="ecard-grid ecard-grid--' . esc_attr( $variant ) . '">';
		foreach ( $list as $post ) {
			$GLOBALS['post'] = $post; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
			setup_postdata( $post );
			get_template_part( 'template-parts/event-card', null, array( 'variant' => $variant ) );
		}
		echo '</div>';
	}
	wp_reset_postdata();
}

/**
 * Events that have taken place, newest first, for "Recently convened".
 *
 * Only events whose own date has passed. With $editions, an event moved to a later date
 * also counts by its last edition (the dates saved in _bde_prev_start_ts / _bde_prev_end_ts
 * when it was rescheduled), for the "events convened" figure.
 *
 * @return array<int, array{id:int, date:string, where:string}>
 */
function bdc_convened_events( $limit = 8, $editions = false ) {
	if ( ! bdc_events_active() ) {
		return array();
	}
	$now   = time();
	$query = array( bde_when_meta_query( 'past' ) );
	if ( $editions ) {
		$query = array(
			'relation' => 'OR',
			$query[0],
			array(
				'key'     => '_bde_prev_end_ts',
				'value'   => array( 1, $now ),
				'compare' => 'BETWEEN',
				'type'    => 'NUMERIC',
			),
		);
	}
	$ids   = get_posts(
		array(
			'post_type'   => 'bd_event',
			'post_status' => 'publish',
			'numberposts' => -1,
			'fields'      => 'ids',
			'meta_query'  => $query,
		)
	);
	$items = array();
	foreach ( $ids as $id ) {
		$start = (int) get_post_meta( $id, '_bde_start_ts', true );
		$end   = (int) get_post_meta( $id, '_bde_end_ts', true );
		if ( $editions && ( ! $end || $end > $now ) ) {
			$start = (int) get_post_meta( $id, '_bde_prev_start_ts', true );
			$end   = (int) get_post_meta( $id, '_bde_prev_end_ts', true );
		}
		if ( ! $start ) {
			continue;
		}
		$same_day = wp_date( 'Ymd', $start ) === wp_date( 'Ymd', $end ? $end : $start );
		$items[]  = array(
			'id'    => (int) $id,
			'ts'    => $start,
			'date'  => $same_day ? wp_date( 'j M Y', $start ) : wp_date( 'j M', $start ) . ' – ' . wp_date( 'j M Y', $end ),
			'where' => bde_location( $id ),
		);
	}
	usort(
		$items,
		function ( $a, $b ) {
			return $b['ts'] - $a['ts'];
		}
	);
	return array_slice( $items, 0, max( 1, (int) $limit ) );
}

/**
 * The four events in the "Featured events" section: the ones chosen on the Home page screen,
 * or else events marked "Feature on the home page", topped up with the soonest upcoming ones.
 *
 * @return int[]
 */
function bdc_featured_events( $limit = 4 ) {
	if ( ! bdc_events_active() ) {
		return array();
	}
	$ids = array();
	if ( 'pick' === bdc_mod( 'featured_mode' ) ) {
		for ( $i = 1; $i <= $limit; $i++ ) {
			$id = (int) bdc_mod( 'featured_event' . $i );
			if ( $id && 'bd_event' === get_post_type( $id ) && 'publish' === get_post_status( $id ) && ! in_array( $id, $ids, true ) ) {
				$ids[] = $id;
			}
		}
		return $ids;
	}
	$flagged = bde_query_events(
		'upcoming',
		array(
			'posts_per_page' => $limit,
			'fields'         => 'ids',
			'meta_query'     => array(
				array(
					'key'   => '_bde_featured',
					'value' => '1',
				),
			),
		)
	)->posts;
	$ids = array_map( 'intval', $flagged );
	if ( count( $ids ) < $limit ) {
		foreach ( bde_query_events( 'upcoming', array( 'posts_per_page' => $limit + 8, 'fields' => 'ids' ) )->posts as $id ) {
			if ( count( $ids ) >= $limit ) {
				break;
			}
			if ( ! in_array( (int) $id, $ids, true ) && ! bde_is_closed( $id ) ) {
				$ids[] = (int) $id;
			}
		}
	}
	return array_slice( $ids, 0, $limit );
}

/**
 * A page's cover image: its featured image, or else the first image in its content.
 */
function bdc_page_cover( $page_id, $size = 'medium_large' ) {
	if ( has_post_thumbnail( $page_id ) ) {
		return get_the_post_thumbnail_url( $page_id, $size );
	}
	if ( preg_match( '/wp-image-(\d+)/', (string) get_post_field( 'post_content', $page_id ), $m ) ) {
		return (string) wp_get_attachment_image_url( (int) $m[1], $size );
	}
	return '';
}

/**
 * Pages to suggest under a page: its sibling pages (e.g. the other galleries), or,
 * for the awardee lists, which are separate top-level pages, the other awardee pages.
 *
 * @return array{title:string, url:string, pages:WP_Post[]}
 */
function bdc_related_pages( $page_id ) {
	$parent = wp_get_post_parent_id( $page_id );
	if ( $parent ) {
		return array(
			/* translators: %s: parent page title */
			'title' => sprintf( __( 'More from %s', 'bdconf' ), get_the_title( $parent ) ),
			'url'   => get_permalink( $parent ),
			'pages' => get_pages(
				array(
					'parent'      => $parent,
					'exclude'     => array( $page_id ),
					'sort_column' => 'menu_order,post_title',
				)
			),
		);
	}
	$slug = get_post_field( 'post_name', $page_id );
	if ( false !== strpos( $slug, 'awardees' ) ) {
		$pages = array_filter(
			get_pages( array( 'post_status' => 'publish' ) ),
			function ( $page ) use ( $page_id ) {
				return $page->ID !== $page_id && false !== strpos( $page->post_name, 'awardees' );
			}
		);
		return array(
			'title' => __( 'More awardees', 'bdconf' ),
			'url'   => '',
			'pages' => array_values( $pages ),
		);
	}
	return array(
		'title' => '',
		'url'   => '',
		'pages' => array(),
	);
}

/**
 * What an event's main button says and where it goes, so no button promises a
 * registration that isn't there.
 *
 * @return array{label:string, url:string, external:bool, kind:string}
 */
function bdc_event_cta( $event_id ) {
	$url = get_permalink( $event_id );
	if ( bde_is_closed( $event_id ) ) {
		return array( 'label' => __( 'View event', 'bdconf' ), 'url' => $url, 'external' => false, 'kind' => 'closed' );
	}
	if ( bde_event_has_form( $event_id ) ) {
		// Without a date yet, people sign up to hear first rather than for a seat.
		$label = function_exists( 'bde_get_event' ) && ! bde_get_event( $event_id )['start'] ? __( 'Register your interest', 'bdconf' ) : __( 'Register now', 'bdconf' );
		return array( 'label' => $label, 'url' => $url . '#register', 'external' => false, 'kind' => 'form' );
	}
	$external = (string) get_post_meta( $event_id, '_bde_external_url', true );
	if ( $external && 'none' !== get_post_meta( $event_id, '_bde_reg_mode', true ) ) {
		return array( 'label' => __( 'Get tickets', 'bdconf' ), 'url' => $external, 'external' => true, 'kind' => 'external' );
	}
	return array( 'label' => __( 'View details', 'bdconf' ), 'url' => $url, 'external' => false, 'kind' => 'none' );
}

function bdc_event_types( $event_id ) {
	$terms = get_the_terms( $event_id, 'bd_event_type' );
	return ( $terms && ! is_wp_error( $terms ) ) ? $terms : array();
}

/**
 * How many upcoming (or past) events a group has; 0 = all groups. For the tabs on the Events page.
 */
function bdc_group_event_count( $term_id, $view = 'upcoming' ) {
	$args = array(
		'post_type'      => 'bd_event',
		'post_status'    => 'publish',
		'posts_per_page' => 1,
		'fields'         => 'ids',
		'meta_query'     => array( bde_when_meta_query( 'past' === $view ? 'past' : 'upcoming' ) ),
	);
	if ( $term_id ) {
		$args['tax_query'] = array(
			array(
				'taxonomy' => 'bd_event_group',
				'terms'    => (int) $term_id,
			),
		);
	}
	return (int) ( new WP_Query( $args ) )->found_posts;
}

/**
 * The event description, tidied for the "About this event" card.
 *
 * Descriptions are often typed as plain lines ("Note:" / "This is an Invite-Only Event" / …),
 * which WordPress turns into one paragraph with line breaks. This splits that first paragraph
 * into real paragraphs and, when it opens with a short "Label:" line, returns the label and the
 * line after it as a headline, so the card can show them as a callout. Anything else is untouched.
 *
 * @return array{label:string, headline:string, body:string, invite:bool}
 */
function bdc_event_about( $html ) {
	$out = array(
		'label'    => '',
		'headline' => '',
		'body'     => '',
		'invite'   => (bool) preg_match( '/invit(e|ation)[\s-]*only|by invitation/i', wp_strip_all_tags( $html ) ),
	);

	// Drop empty blocks left by the editor, e.g. <h2></h2> or <p>&nbsp;</p>.
	$html = preg_replace( '#<(p|h[1-6])[^>]*>(\s|&nbsp;|<br\s*/?>)*</\1>#i', '', $html );

	if ( preg_match( '#^\s*<p>(.*?)</p>#s', $html, $first ) ) {
		$lines = array_values( array_filter( array_map( 'trim', preg_split( '#<br\s*/?>#i', $first[1] ) ), 'strlen' ) );
		if ( count( $lines ) > 1 ) {
			if ( preg_match( '/^([^<:]{2,24}):$/u', wp_strip_all_tags( $lines[0] ), $label ) ) {
				$out['label'] = trim( $label[1] );
				array_shift( $lines );
				$text = wp_strip_all_tags( $lines[0] );
				if ( $lines && mb_strlen( $text ) <= 70 && ! preg_match( '/[.!?]\s*$/', $text ) ) {
					$out['headline'] = $text;
					array_shift( $lines );
				}
			}
			$html = substr_replace( $html, $lines ? '<p>' . implode( "</p>\n<p>", $lines ) . '</p>' : '', strpos( $html, $first[0] ), strlen( $first[0] ) );
		}
	}

	$out['body'] = trim( $html );
	return $out;
}

/**
 * An event's banner image, or a designed stand-in when the event has none.
 *
 * @param int    $event_id Event.
 * @param string $size     Image size for a real poster.
 * @param array  $attr     Image attributes for a real poster.
 * @param string $variant  Stand-in style: 'poster' (title, date, city) or 'art' (for cards that print those already).
 */
function bdc_event_image( $event_id, $size = 'large', array $attr = array(), $variant = 'art' ) {
	if ( has_post_thumbnail( $event_id ) ) {
		return get_the_post_thumbnail( $event_id, $size, $attr );
	}
	return bdc_event_banner( $event_id, $variant );
}

/**
 * The designed banner for events without a poster: brand colours, a spotlight, rings,
 * a giant outlined word and, for the 'poster' variant, the title, date and city.
 * One of three colour moods per event, so a row of them doesn't look the same.
 */
function bdc_event_banner( $event_id, $variant = 'art' ) {
	$event = function_exists( 'bde_get_event' ) ? bde_get_event( $event_id ) : array( 'start' => 0, 'city' => '', 'venue' => '' );
	$title = html_entity_decode( wp_strip_all_tags( get_the_title( $event_id ) ), ENT_QUOTES );
	$types = bdc_event_types( $event_id );
	$type  = $types ? $types[0]->name : __( 'Conference', 'bdconf' );
	$tones = array( 'red', 'ink', 'gold' );
	$tone  = $tones[ absint( $event_id ) % 3 ];
	$start = (int) $event['start'];
	$open  = function_exists( 'bde_is_closed' ) ? ! bde_is_closed( $event_id ) : true;

	// The giant background word: the year when there is one, else the title's longest word.
	$words = preg_split( '/\s+/u', preg_replace( '/[^\p{L}\p{N}\s]/u', '', $title ) );
	usort(
		$words,
		function ( $a, $b ) {
			return mb_strlen( $b ) <=> mb_strlen( $a );
		}
	);
	$ghost = $start ? wp_date( 'Y', $start ) : ( $words ? $words[0] : '' );
	if ( 'art' === $variant && $words && ! preg_match( '/^\d+$/', $words[0] ) ) {
		$ghost = $words[0];
	}

	$longest = max( 6, $words ? mb_strlen( $words[0] ) : 6 );
	$city    = trim( preg_replace( '/,?\s*Nigeria$/i', '', (string) $event['city'] ) );

	// Poster title size: the biggest that still fits the space between the brand and the date
	// (posters are 3:4, so that space is about 60% of the width tall).
	$title_size = 9;
	foreach ( array( 21, 19, 17, 15.5, 14, 12.5, 11, 10, 9 ) as $size ) {
		$per_line = 86 / ( $size * 0.47 ); // Big Shoulders capitals are narrow.
		$lines    = 1;
		$used     = 0;
		$fits     = true;
		foreach ( preg_split( '/\s+/u', trim( $title ) ) as $word ) {
			$len = mb_strlen( $word );
			if ( $len > $per_line ) {
				$fits = false;
				break;
			}
			if ( $used && $used + 1 + $len > $per_line ) {
				$lines++;
				$used = $len;
			} else {
				$used += ( $used ? 1 : 0 ) + $len;
			}
		}
		if ( $fits && $lines <= 5 && $lines * $size * 0.92 <= 56 ) {
			$title_size = $size;
			break;
		}
	}

	ob_start();
	?>
	<span class="eposter eposter--<?php echo esc_attr( $variant ); ?> eposter--<?php echo esc_attr( $tone ); ?>" style="--title-size: <?php echo esc_attr( $title_size ); ?>cqw; --ghost-chars: <?php echo (int) max( 4, mb_strlen( $ghost ) ); ?>" role="img" aria-label="<?php echo esc_attr( $title ); ?>">
		<span class="eposter__bg" aria-hidden="true"></span>
		<span class="eposter__ring" aria-hidden="true"></span>
		<span class="eposter__ring eposter__ring--2" aria-hidden="true"></span>
		<span class="eposter__ghost" aria-hidden="true"><?php echo esc_html( mb_strtoupper( $ghost ) ); ?></span>
		<span class="eposter__top" aria-hidden="true">
			<span class="eposter__brand"><b>BusinessDay</b><small><?php esc_html_e( 'Conferences', 'bdconf' ); ?></small></span>
			<span class="eposter__type"><?php echo esc_html( $type ); ?></span>
		</span>
		<?php if ( 'poster' === $variant ) : ?>
			<span class="eposter__mid" aria-hidden="true">
				<span class="eposter__kicker"><?php $open ? esc_html_e( 'You’re invited', 'bdconf' ) : esc_html_e( 'BusinessDay presents', 'bdconf' ); ?></span>
				<span class="eposter__title"><?php echo esc_html( $title ); ?></span>
			</span>
			<span class="eposter__foot" aria-hidden="true">
				<?php if ( $start ) : ?>
					<span class="eposter__date"><b><?php echo esc_html( wp_date( 'j', $start ) ); ?></b><i><?php echo esc_html( wp_date( 'M', $start ) ); ?></i></span>
				<?php endif; ?>
				<span class="eposter__where">
					<strong><?php echo esc_html( $start ? wp_date( 'l', $start ) : __( 'Date coming soon', 'bdconf' ) ); ?></strong>
					<?php echo esc_html( $city ? $city : __( 'Venue to be announced', 'bdconf' ) ); ?>
				</span>
				<?php if ( $open ) : ?>
					<span class="eposter__cta"><?php esc_html_e( 'Reserve your seat', 'bdconf' ); ?> →</span>
				<?php endif; ?>
			</span>
		<?php endif; ?>
	</span>
	<?php
	return trim( ob_get_clean() );
}


<?php
/**
 * Search and sharing: page titles, meta descriptions, Open Graph / X cards,
 * structured data (Organization on the home page, Event on event pages) and robots rules.
 *
 * Descriptions come from the page or event summary (Excerpt) when one is written,
 * otherwise from the opening text. Skipped entirely if an SEO plugin is active.
 */

defined( 'ABSPATH' ) || exit;

function bdc_seo_plugin_active() {
	return defined( 'WPSEO_VERSION' ) || defined( 'RANK_MATH_VERSION' ) || class_exists( 'All_in_One_SEO_Pack' ) || defined( 'AIOSEO_VERSION' ) || defined( 'SEOPRESS_VERSION' );
}

/**
 * Plain text, trimmed on a word boundary.
 */
function bdc_seo_trim( $text, $length = 160 ) {
	$text = trim( preg_replace( '/\s+/u', ' ', wp_strip_all_tags( strip_shortcodes( html_entity_decode( (string) $text, ENT_QUOTES, 'UTF-8' ) ) ) ) );
	if ( mb_strlen( $text ) <= $length ) {
		return $text;
	}
	$cut = mb_substr( $text, 0, $length - 1 );
	$cut = preg_replace( '/\s+\S*$/u', '', $cut );
	return rtrim( $cut, " ,.;:–-" ) . '…';
}

/**
 * The meta description for the current view.
 */
function bdc_meta_description() {
	if ( is_front_page() ) {
		// The hero text when it's short enough to read as a summary, else a written one.
		$hero = trim( wp_strip_all_tags( (string) bdc_mod( 'hero_text' ) ) );
		return $hero && mb_strlen( $hero ) <= 160
			? $hero
			: __( 'BusinessDay Conferences brings Nigeria’s business leaders together at conferences, summits, roundtables and award nights. See upcoming events and register.', 'bdconf' );
	}
	if ( is_singular( 'bd_event' ) ) {
		$id      = get_queried_object_id();
		$summary = has_excerpt( $id ) ? get_the_excerpt( $id ) : get_post_field( 'post_content', $id );
		$summary = bdc_seo_trim( $summary, 400 );
		// Short placeholder summaries ("Register to attend") say nothing; lead with the facts.
		$facts = array_filter( array( bde_format_date_range( $id ), bde_location( $id ) ) );
		$lead  = get_the_title( $id ) . ( $facts ? ' · ' . implode( ' · ', $facts ) : '' ) . '.';
		return bdc_seo_trim( $lead . ( mb_strlen( $summary ) > 30 ? ' ' . $summary : ' ' . __( 'A BusinessDay Conferences event. See the details and how to attend.', 'bdconf' ) ) );
	}
	if ( is_singular( 'bd_gallery' ) && function_exists( 'bde_gallery_info' ) ) {
		$id    = get_queried_object_id();
		$info  = bde_gallery_info( $id );
		$facts = array_filter( array( $info['date_label'], $info['location'] ) );
		/* translators: 1: number of photos, 2: gallery name */
		$lead = sprintf( _n( '%1$s photo from %2$s', '%1$s photos from %2$s', $info['count'], 'bdconf' ), number_format_i18n( $info['count'] ), get_the_title( $id ) ) . ( $facts ? ' · ' . implode( ' · ', $facts ) : '' ) . '.';
		return bdc_seo_trim( $lead . ' ' . ( $info['description'] ? $info['description'] : __( 'Browse the full gallery from this BusinessDay Conferences event.', 'bdconf' ) ) );
	}
	if ( is_singular() ) {
		$id   = get_queried_object_id();
		$text = has_excerpt( $id ) ? get_the_excerpt( $id ) : get_post_field( 'post_content', $id );
		$text = bdc_seo_trim( $text );
		return '' !== $text ? $text : bdc_seo_trim( get_the_title( $id ) . ' · ' . get_bloginfo( 'name' ) );
	}
	if ( is_post_type_archive( 'bd_event' ) ) {
		return 'past' === get_query_var( 'when' )
			? __( 'Conferences, summits and award nights convened by BusinessDay across Nigeria. Browse past events, photos and highlights.', 'bdconf' )
			: __( 'Upcoming BusinessDay conferences, summits, roundtables and award nights in Lagos, Abuja and beyond. See dates, venues and register.', 'bdconf' );
	}
	if ( is_post_type_archive( 'bd_gallery' ) && class_exists( 'BDE_Galleries' ) ) {
		$intro = BDE_Galleries::settings()['intro'];
		return bdc_seo_trim( $intro ? $intro : __( 'Photos from BusinessDay conferences, summits and award nights.', 'bdconf' ) );
	}
	if ( is_tax( 'bd_event_group' ) ) {
		$term = get_queried_object();
		/* translators: %s: event group, e.g. Lagos Events */
		return bdc_seo_trim( $term->description ? $term->description : sprintf( __( 'BusinessDay Conferences %s: upcoming conferences, summits and award nights, with dates, venues and registration.', 'bdconf' ), $term->name ) );
	}
	if ( is_tax( 'bd_event_type' ) ) {
		$term = get_queried_object();
		/* translators: %s: event type */
		return bdc_seo_trim( $term->description ? $term->description : sprintf( __( 'BusinessDay %s: upcoming dates, venues and how to register.', 'bdconf' ), $term->name ) );
	}
	return bdc_seo_trim( get_bloginfo( 'description' ) );
}

/**
 * A picture for link previews: the event poster or page photo, else the hero photo, else the logo.
 *
 * @return array{url:string, width:int, height:int}|null
 */
function bdc_meta_image() {
	$id = 0;
	if ( is_singular() ) {
		$id = (int) get_post_thumbnail_id( get_queried_object_id() );
		if ( ! $id && preg_match( '/wp-image-(\d+)/', (string) get_post_field( 'post_content', get_queried_object_id() ), $m ) ) {
			$id = (int) $m[1];
		}
	} elseif ( is_post_type_archive( 'bd_gallery' ) && ! empty( $GLOBALS['wp_query']->posts ) ) {
		// The newest gallery's cover.
		$id = (int) get_post_thumbnail_id( $GLOBALS['wp_query']->posts[0] );
	}
	foreach ( array( $id, (int) bdc_mod( 'hero_image' ), (int) get_theme_mod( 'custom_logo' ), (int) get_option( 'site_icon' ) ) as $candidate ) {
		if ( $candidate ) {
			$src = wp_get_attachment_image_src( $candidate, 'large' );
			if ( $src ) {
				return array(
					'url'    => $src[0],
					'width'  => (int) $src[1],
					'height' => (int) $src[2],
				);
			}
		}
	}
	return null;
}

function bdc_meta_url() {
	if ( is_singular() ) {
		return get_permalink( get_queried_object_id() );
	}
	if ( is_post_type_archive( 'bd_gallery' ) ) {
		return get_post_type_archive_link( 'bd_gallery' );
	}
	if ( is_post_type_archive( 'bd_event' ) ) {
		return 'past' === get_query_var( 'when' ) ? add_query_arg( 'when', 'past', get_post_type_archive_link( 'bd_event' ) ) : get_post_type_archive_link( 'bd_event' );
	}
	if ( is_tax( 'bd_event_group' ) && 'past' === get_query_var( 'when' ) ) {
		return add_query_arg( 'when', 'past', get_term_link( get_queried_object() ) );
	}
	if ( is_tax() ) {
		return get_term_link( get_queried_object() );
	}
	return home_url( '/' );
}

/* ---- Titles ------------------------------------------------------------- */

add_filter(
	'document_title_parts',
	function ( $parts ) {
		if ( bdc_seo_plugin_active() ) {
			return $parts;
		}
		if ( is_front_page() ) {
			$parts['title']   = get_bloginfo( 'name' );
			$parts['tagline'] = __( 'Business conferences, summits & awards in Nigeria', 'bdconf' );
		} elseif ( is_post_type_archive( 'bd_event' ) ) {
			$parts['title'] = 'past' === get_query_var( 'when' ) ? __( 'Past events', 'bdconf' ) : __( 'Upcoming events', 'bdconf' );
		} elseif ( is_post_type_archive( 'bd_gallery' ) && class_exists( 'BDE_Galleries' ) ) {
			$parts['title'] = BDE_Galleries::settings()['title'];
		} elseif ( is_singular( 'bd_gallery' ) ) {
			$parts['title'] .= ' ' . __( 'photos', 'bdconf' );
		} elseif ( is_singular( 'bd_event' ) ) {
			$date = bde_get_event( get_queried_object_id() )['start'];
			// Event titles carry their date, which is what people search for.
			if ( $date && ! preg_match( '/\b20\d\d\b/', $parts['title'] ) ) {
				$parts['title'] .= ' ' . wp_date( 'Y', $date );
			}
		} elseif ( is_tax( 'bd_event_group' ) && function_exists( 'bde_group_short_name' ) ) {
			$group          = get_queried_object();
			/* translators: %s: event group, e.g. Lagos */
			$parts['title'] = 'past' === get_query_var( 'when' ) ? sprintf( __( 'Past %s events', 'bdconf' ), bde_group_short_name( $group ) ) : $group->name;
		} elseif ( is_404() ) {
			$parts['title'] = __( 'Page not found', 'bdconf' );
		}
		return $parts;
	}
);

add_filter(
	'document_title_separator',
	function () {
		return '·';
	}
);

/* ---- Meta tags ---------------------------------------------------------- */

add_action(
	'wp_head',
	function () {
		if ( bdc_seo_plugin_active() || is_404() ) {
			echo '<meta name="theme-color" content="#0b0d12">' . "\n";
			return;
		}
		$title       = wp_get_document_title();
		$description = bdc_meta_description();
		$image       = bdc_meta_image();
		$url         = bdc_meta_url();
		$type        = is_singular( 'bd_event' ) ? 'event' : ( is_singular( 'post' ) ? 'article' : 'website' );
		$tags        = array(
			array( 'name', 'description', $description ),
			array( 'property', 'og:site_name', get_bloginfo( 'name' ) ),
			array( 'property', 'og:locale', str_replace( '-', '_', get_bloginfo( 'language' ) ) ),
			array( 'property', 'og:type', 'event' === $type ? 'website' : $type ),
			array( 'property', 'og:title', $title ),
			array( 'property', 'og:description', $description ),
			array( 'property', 'og:url', $url ),
			array( 'name', 'twitter:card', $image ? 'summary_large_image' : 'summary' ),
			array( 'name', 'twitter:title', $title ),
			array( 'name', 'twitter:description', $description ),
		);
		if ( $image ) {
			$tags[] = array( 'property', 'og:image', $image['url'] );
			$tags[] = array( 'property', 'og:image:width', (string) $image['width'] );
			$tags[] = array( 'property', 'og:image:height', (string) $image['height'] );
			$tags[] = array( 'name', 'twitter:image', $image['url'] );
		}
		echo "\n<!-- Search and sharing (bdconf) -->\n";
		foreach ( $tags as $tag ) {
			if ( '' !== (string) $tag[2] ) {
				printf( '<meta %1$s="%2$s" content="%3$s">' . "\n", esc_attr( $tag[0] ), esc_attr( $tag[1] ), esc_attr( $tag[2] ) );
			}
		}
		echo '<meta name="theme-color" content="#0b0d12">' . "\n";
		if ( ! is_singular() ) {
			printf( '<link rel="canonical" href="%s">' . "\n", esc_url( $url ) );
		}
		bdc_structured_data();
	},
	2
);

/**
 * JSON-LD: the organisation on the home page, the event on event pages.
 */
function bdc_structured_data() {
	$org = array(
		'@type' => 'Organization',
		'name'  => get_bloginfo( 'name' ),
		'url'   => home_url( '/' ),
	);
	$logo = (int) get_theme_mod( 'custom_logo' );
	if ( $logo && wp_get_attachment_image_url( $logo, 'full' ) ) {
		$org['logo'] = wp_get_attachment_image_url( $logo, 'full' );
	}
	$same = array_values( array_filter( array_map( 'bdc_mod', array( 'facebook', 'x', 'instagram', 'linkedin', 'youtube' ) ) ) );
	if ( $same ) {
		$org['sameAs'] = $same;
	}
	if ( bdc_mod( 'email' ) || bdc_mod( 'phone' ) ) {
		$org['contactPoint'] = array_filter(
			array(
				'@type'       => 'ContactPoint',
				'contactType' => 'customer support',
				'email'       => bdc_mod( 'email' ),
				'telephone'   => bdc_mod( 'phone' ),
			)
		);
	}

	$data = null;
	if ( is_front_page() ) {
		$data = array(
			'@context' => 'https://schema.org',
			'@graph'   => array(
				$org,
				array(
					'@type' => 'WebSite',
					'name'  => get_bloginfo( 'name' ),
					'url'   => home_url( '/' ),
				),
			),
		);
	} elseif ( is_singular( 'bd_event' ) ) {
		$id = get_queried_object_id();
		$e  = bde_get_event( $id );
		if ( $e['start'] ) {
			$tz    = wp_timezone();
			$cta   = function_exists( 'bdc_event_cta' ) ? bdc_event_cta( $id ) : null;
			$place = array_filter(
				array(
					'@type'   => 'Place',
					'name'    => $e['venue'] ? $e['venue'] : ( $e['city'] ? $e['city'] : 'Nigeria' ),
					'address' => array_filter(
						array(
							'@type'           => 'PostalAddress',
							'addressLocality' => $e['city'],
							'addressCountry'  => 'NG',
						)
					),
				)
			);
			$data = array_filter(
				array(
					'@context'            => 'https://schema.org',
					'@type'               => 'Event',
					'name'                => wp_strip_all_tags( get_the_title( $id ) ),
					'description'         => bdc_meta_description(),
					'url'                 => get_permalink( $id ),
					'startDate'           => ( new DateTimeImmutable( '@' . $e['start'] ) )->setTimezone( $tz )->format( 'c' ),
					'endDate'             => $e['end'] ? ( new DateTimeImmutable( '@' . $e['end'] ) )->setTimezone( $tz )->format( 'c' ) : null,
					'eventStatus'         => 'https://schema.org/EventScheduled',
					'eventAttendanceMode' => 'https://schema.org/OfflineEventAttendanceMode',
					'location'            => $place,
					'image'               => get_the_post_thumbnail_url( $id, 'large' ) ? array( get_the_post_thumbnail_url( $id, 'large' ) ) : null,
					'organizer'           => $org,
					'offers'              => $cta && in_array( $cta['kind'], array( 'form', 'external' ), true ) ? array_filter(
						array(
							'@type'         => 'Offer',
							'url'           => $cta['url'],
							'availability'  => 'https://schema.org/InStock',
							'validFrom'     => get_the_date( 'c', $id ),
						),
						'strlen'
					) : null,
				)
			);
		}
	}
	if ( $data ) {
		echo '<script type="application/ld+json">' . wp_json_encode( $data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . "</script>\n";
	}
}

/* ---- Robots ------------------------------------------------------------- */

add_filter(
	'wp_robots',
	function ( $robots ) {
		$dashboard = (int) get_option( 'bde_dashboard_page_id' );
		if ( is_search() || is_404() || ( $dashboard && is_page( $dashboard ) ) ) {
			$robots['noindex']  = true;
			$robots['follow']   = true;
			$robots['max-image-preview'] = false;
		} elseif ( ! isset( $robots['noindex'] ) ) {
			$robots['max-image-preview'] = 'large';
		}
		return $robots;
	}
);

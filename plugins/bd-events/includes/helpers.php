<?php
/**
 * Public helper functions used by the plugin and the theme.
 */

defined( 'ABSPATH' ) || exit;

const BDE_POST_TYPE = 'bd_event';
const BDE_TAXONOMY  = 'bd_event_type';
const BDE_GROUP_TAX = 'bd_event_group';
const BDE_ROLE      = 'bd_organiser';

/**
 * Event groups (Lagos A-List, Lagos, Abuja, South East) in their set order.
 *
 * @return WP_Term[]
 */
function bde_event_groups() {
	$terms = get_terms(
		array(
			'taxonomy'   => BDE_GROUP_TAX,
			'hide_empty' => false,
		)
	);
	if ( is_wp_error( $terms ) ) {
		return array();
	}
	usort(
		$terms,
		function ( $a, $b ) {
			return ( (int) get_term_meta( $a->term_id, 'bde_order', true ) <=> (int) get_term_meta( $b->term_id, 'bde_order', true ) ) ?: strcasecmp( $a->name, $b->name );
		}
	);
	return $terms;
}

/** The group an event belongs to, or null. */
function bde_event_group( $event_id ) {
	$terms = get_the_terms( $event_id, BDE_GROUP_TAX );
	return $terms && ! is_wp_error( $terms ) ? $terms[0] : null;
}

/** "Lagos A-List Events" → "Lagos A-List", for tabs and badges. */
function bde_group_short_name( $term ) {
	$short = trim( preg_replace( '/\s+events$/i', '', $term->name ) );
	return '' !== $short ? $short : $term->name;
}

/**
 * Old link table between Fluent Forms entries and events; only read by the importer now.
 */
function bde_table() {
	global $wpdb;
	return $wpdb->prefix . 'bde_registrations';
}

/** Every form submission: event registrations (event_id set) and site forms (form_id set). */
function bde_entries_table() {
	global $wpdb;
	return $wpdb->prefix . 'bde_entries';
}

function bde_contacts_table() {
	global $wpdb;
	return $wpdb->prefix . 'bde_contacts';
}

function bde_campaigns_table() {
	global $wpdb;
	return $wpdb->prefix . 'bde_campaigns';
}

function bde_recipients_table() {
	global $wpdb;
	return $wpdb->prefix . 'bde_recipients';
}

/**
 * Parse a "Y-m-d\TH:i" value (as sent by <input type="datetime-local">) in the site timezone.
 */
function bde_parse_local_datetime( $value ) {
	$value = trim( (string) $value );
	if ( '' === $value ) {
		return 0;
	}
	$dt = date_create_immutable_from_format( 'Y-m-d\TH:i', $value, wp_timezone() );
	if ( ! $dt ) {
		$dt = date_create_immutable( $value, wp_timezone() );
	}
	return $dt ? $dt->getTimestamp() : 0;
}

function bde_local_input_value( $timestamp ) {
	return $timestamp ? wp_date( 'Y-m-d\TH:i', (int) $timestamp ) : '';
}

function bde_get_event( $event_id ) {
	$event_id = (int) $event_id;
	return array(
		'id'           => $event_id,
		'start'        => (int) get_post_meta( $event_id, '_bde_start_ts', true ),
		'end'          => (int) get_post_meta( $event_id, '_bde_end_ts', true ),
		'venue'        => (string) get_post_meta( $event_id, '_bde_venue', true ),
		'city'         => (string) get_post_meta( $event_id, '_bde_city', true ),
		'has_form'     => bde_event_has_form( $event_id ),
		'external_url' => (string) get_post_meta( $event_id, '_bde_external_url', true ),
		'featured'     => (bool) get_post_meta( $event_id, '_bde_featured', true ),
		'manual_close' => (bool) get_post_meta( $event_id, '_bde_reg_closed', true ),
		'organisers'   => bde_get_organisers( $event_id ),
	);
}

function bde_get_organisers( $event_id ) {
	return array_values( array_unique( array_map( 'intval', get_post_meta( (int) $event_id, '_bde_organiser', false ) ) ) );
}

/**
 * An event is closed once its end time has passed, or when an admin closes registration manually.
 */
function bde_is_closed( $event_id ) {
	if ( get_post_meta( $event_id, '_bde_reg_closed', true ) ) {
		return true;
	}
	$end = (int) get_post_meta( $event_id, '_bde_end_ts', true );
	return $end > 0 && $end < time();
}

/**
 * @return string upcoming|live|closed
 */
function bde_event_state( $event_id ) {
	$end   = (int) get_post_meta( $event_id, '_bde_end_ts', true );
	$start = (int) get_post_meta( $event_id, '_bde_start_ts', true );
	$now   = time();
	if ( $end && $end < $now ) {
		return 'closed';
	}
	if ( $start && $start <= $now ) {
		return 'live';
	}
	return 'upcoming';
}

function bde_state_label( $event_id ) {
	$state = bde_event_state( $event_id );
	if ( 'closed' === $state ) {
		return __( 'Closed', 'bd-events' );
	}
	if ( bde_is_closed( $event_id ) ) {
		return __( 'Registration closed', 'bd-events' );
	}
	return 'live' === $state ? __( 'Happening now', 'bd-events' ) : __( 'Open', 'bd-events' );
}

/**
 * How the event's date was entered: "single" (one day), "multi" (several days)
 * or "tba" (date coming soon). Events saved before this choice existed get the
 * one that matches their dates.
 */
function bde_date_mode( $event_id ) {
	$mode = (string) get_post_meta( $event_id, '_bde_date_mode', true );
	if ( in_array( $mode, array( 'single', 'multi', 'tba' ), true ) ) {
		return $mode;
	}
	$e = bde_get_event( $event_id );
	if ( ! $e['start'] ) {
		return 'auto-draft' === get_post_status( $event_id ) ? 'single' : 'tba';
	}
	return ! $e['end'] || wp_date( 'Ymd', $e['start'] ) === wp_date( 'Ymd', $e['end'] ) ? 'single' : 'multi';
}

/**
 * False when no end time was given: the end is then stored as 23:59:59 on the
 * start day, so registration stays open all day, but it is not a real time to show.
 */
function bde_has_end_time( $event_id ) {
	$end = bde_get_event( $event_id )['end'];
	return $end && '23:59:59' !== wp_date( 'H:i:s', $end );
}

/**
 * Human date range, e.g. "11 Dec 2026", "11 – 12 Dec 2026", "28 Nov – 2 Dec 2026",
 * or "Date coming soon" for an event without a date yet.
 */
function bde_format_date_range( $event_id ) {
	$e = bde_get_event( $event_id );
	if ( ! $e['start'] ) {
		return __( 'Date coming soon', 'bd-events' );
	}
	$start = $e['start'];
	$end   = $e['end'] ? $e['end'] : $start;

	if ( wp_date( 'Ymd', $start ) === wp_date( 'Ymd', $end ) ) {
		return wp_date( 'j M Y', $start );
	}
	if ( wp_date( 'Ym', $start ) === wp_date( 'Ym', $end ) ) {
		return wp_date( 'j', $start ) . ' – ' . wp_date( 'j M Y', $end );
	}
	if ( wp_date( 'Y', $start ) === wp_date( 'Y', $end ) ) {
		return wp_date( 'j M', $start ) . ' – ' . wp_date( 'j M Y', $end );
	}
	return wp_date( 'j M Y', $start ) . ' – ' . wp_date( 'j M Y', $end );
}

function bde_format_time_range( $event_id ) {
	$e = bde_get_event( $event_id );
	if ( ! $e['start'] ) {
		return '';
	}
	$fmt = get_option( 'time_format', 'g:i a' );
	$out = wp_date( $fmt, $e['start'] );
	if ( bde_has_end_time( $event_id ) && wp_date( 'Ymd', $e['start'] ) === wp_date( 'Ymd', $e['end'] ) ) {
		$out .= ' – ' . wp_date( $fmt, $e['end'] );
	}
	return $out;
}

function bde_location( $event_id ) {
	$e = bde_get_event( $event_id );
	return implode( ', ', array_filter( array( $e['venue'], $e['city'] ) ) );
}

/**
 * Meta query clause for upcoming or past events. Events with their date coming
 * soon (no end saved) count as upcoming.
 */
function bde_when_meta_query( $when ) {
	if ( 'past' === $when ) {
		return array(
			'key'     => '_bde_end_ts',
			'value'   => array( 1, time() - 1 ),
			'compare' => 'BETWEEN',
			'type'    => 'NUMERIC',
		);
	}
	return array(
		'relation' => 'OR',
		array(
			'key'     => '_bde_end_ts',
			'value'   => time(),
			'compare' => '>=',
			'type'    => 'NUMERIC',
		),
		array(
			'key'     => '_bde_end_ts',
			'value'   => 0,
			'compare' => '=',
			'type'    => 'NUMERIC',
		),
	);
}

/**
 * Queries ordered by start date with 'bde_tba_last' set put events whose date
 * is coming soon (start 0) after the dated ones instead of first.
 */
function bde_tba_last_orderby( $orderby, $query ) {
	if ( $query->get( 'bde_tba_last' ) && preg_match( '/^\s*([\w.]+\.meta_value\+0)/', $orderby, $m ) ) {
		$orderby = $m[1] . ' = 0 ASC, ' . $orderby;
	}
	return $orderby;
}
add_filter( 'posts_orderby', 'bde_tba_last_orderby', 10, 2 );

/**
 * QR code linking to the event page, drawn in the browser by assets/qr.js,
 * with downloads for the code (PNG, SVG) and a print-ready flyer (PNG). Each
 * event's code is unique because it encodes that event's own permalink.
 *
 * @param bool $preview Also show a small preview of the flyer (event editor).
 */
function bde_qr_code( $event_id, $class = '', $preview = false ) {
	if ( ! wp_script_is( 'bde-qr', 'registered' ) ) {
		wp_register_script( 'bde-qrcode-lib', BDE_URL . 'assets/vendor/qrcode.min.js', array(), '1.4.4', true );
		wp_register_script( 'bde-qr', BDE_URL . 'assets/qr.js', array( 'bde-qrcode-lib' ), BDE_VERSION, true );
	}
	wp_enqueue_script( 'bde-qr' );

	$url    = get_permalink( $event_id );
	$title  = html_entity_decode( wp_strip_all_tags( get_the_title( $event_id ) ), ENT_QUOTES, 'UTF-8' );
	$name   = sanitize_title( $title );
	$e      = bde_get_event( $event_id );
	$open   = ! bde_is_closed( $event_id );
	$thumb  = (int) get_post_thumbnail_id( $event_id );
	$flyer  = array(
		'title'   => $title,
		'kicker'  => $open ? __( 'You’re invited', 'bd-events' ) : __( 'BusinessDay presents', 'bd-events' ),
		'stage'   => 'closed' === bde_event_state( $event_id ) ? __( 'Thank you', 'bd-events' ) : __( 'Save the date', 'bd-events' ),
		'brand'   => __( 'BusinessDay', 'bd-events' ),
		'sub'     => __( 'Conferences', 'bd-events' ),
		'day'     => $e['start'] ? wp_date( 'j', $e['start'] ) : '',
		'month'   => $e['start'] ? wp_date( 'M', $e['start'] ) : '',
		'year'    => $e['start'] ? wp_date( 'Y', $e['start'] ) : '',
		'date'    => ( $e['start'] ? wp_date( 'l', $e['start'] ) . ', ' : '' ) . bde_format_date_range( $event_id ),
		'time'    => bde_format_time_range( $event_id ),
		'venue'   => $e['venue'],
		'city'    => trim( preg_replace( '/,?\s*Nigeria$/i', '', $e['city'] ) ),
		'scan'    => $open ? __( 'Scan to register', 'bd-events' ) : __( 'Scan for details', 'bd-events' ),
		'cta'     => $open ? __( 'Reserve your seat', 'bd-events' ) : __( 'See the highlights', 'bd-events' ),
		'link'    => preg_replace( '#^https?://(www\.)?#', '', untrailingslashit( $url ) ),
		'image'   => $thumb ? (string) wp_get_attachment_image_url( $thumb, 'full' ) : '',
	);
	ob_start();
	?>
	<div class="bde-qr <?php echo esc_attr( $class ); ?>" data-bde-qr="<?php echo esc_url( $url ); ?>" data-bde-qr-name="<?php echo esc_attr( $name ); ?>" data-bde-flyer="<?php echo esc_attr( wp_json_encode( $flyer ) ); ?>">
		<div class="bde-qr__stage">
			<div class="bde-qr__tile">
				<div class="bde-qr__code" data-bde-qr-code role="img" aria-label="<?php echo esc_attr( sprintf( /* translators: %s: event title */ __( 'QR code linking to %s', 'bd-events' ), $title ) ); ?>"></div>
				<span class="bde-qr__corners" aria-hidden="true"><i></i><i></i><i></i><i></i></span>
			</div>
			<span class="bde-qr__chip"><?php echo esc_html( $flyer['scan'] ); ?></span>
		</div>
		<div class="bde-qr__text">
			<span class="bde-qr__eyebrow"><?php esc_html_e( 'Event pass', 'bd-events' ); ?></span>
			<strong><?php esc_html_e( 'Point. Scan. Show up.', 'bd-events' ); ?></strong>
			<small><?php esc_html_e( 'Open the camera on any phone and aim it at the code. Print the flyer for banners and handouts, or share it on WhatsApp.', 'bd-events' ); ?></small>
		</div>
		<?php if ( $preview ) : ?>
			<div class="bde-qr__preview" data-bde-flyer-preview hidden></div>
		<?php endif; ?>
		<div class="bde-qr__actions">
			<button type="button" class="bde-qr__flyer" data-bde-qr-download="flyer" hidden>
				<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 4v11M7 10l5 5 5-5M5 20h14"/></svg>
				<?php esc_html_e( 'Download flyer', 'bd-events' ); ?>
			</button>
			<button type="button" data-bde-qr-download="png" hidden><?php esc_html_e( 'QR · PNG', 'bd-events' ); ?></button>
			<button type="button" data-bde-qr-download="svg" hidden><?php esc_html_e( 'QR · SVG', 'bd-events' ); ?></button>
		</div>
	</div>
	<?php
	return ob_get_clean();
}

/**
 * "Add to calendar" links: Google Calendar and a downloadable .ics file.
 */
function bde_calendar_links( $event_id ) {
	$e = bde_get_event( $event_id );
	if ( ! $e['start'] ) {
		return array();
	}
	$end = $e['end'] ? $e['end'] : $e['start'] + HOUR_IN_SECONDS;
	return array(
		'google' => add_query_arg(
			array(
				'action'   => 'TEMPLATE',
				'text'     => rawurlencode( get_the_title( $event_id ) ),
				'dates'    => gmdate( 'Ymd\THis\Z', $e['start'] ) . '/' . gmdate( 'Ymd\THis\Z', $end ),
				'location' => rawurlencode( bde_location( $event_id ) ),
				'details'  => rawurlencode( get_permalink( $event_id ) ),
			),
			'https://calendar.google.com/calendar/render'
		),
		'ics'    => add_query_arg( 'ics', '1', get_permalink( $event_id ) ),
	);
}

/**
 * @param array $args Extra WP_Query args.
 */
function bde_query_events( $when = 'upcoming', $args = array() ) {
	$base = array(
		'post_type'      => BDE_POST_TYPE,
		'post_status'    => 'publish',
		'posts_per_page' => 6,
		'meta_key'       => '_bde_start_ts',
		'orderby'        => 'meta_value_num',
		'order'          => 'upcoming' === $when ? 'ASC' : 'DESC',
		'bde_tba_last'   => 'upcoming' === $when,
		'meta_query'     => array( bde_when_meta_query( $when ) ),
	);
	if ( isset( $args['meta_query'] ) ) {
		$base['meta_query'] = array_merge( $base['meta_query'], $args['meta_query'] );
		unset( $args['meta_query'] );
	}
	return new WP_Query( array_merge( $base, $args ) );
}

function bde_next_event_id() {
	$featured = bde_query_events(
		'upcoming',
		array(
			'posts_per_page' => 1,
			'fields'         => 'ids',
			'meta_query'     => array(
				array(
					'key'   => '_bde_featured',
					'value' => '1',
				),
			),
		)
	);
	if ( $featured->posts ) {
		return (int) $featured->posts[0];
	}
	$next = bde_query_events( 'upcoming', array( 'posts_per_page' => 1, 'fields' => 'ids' ) );
	return $next->posts ? (int) $next->posts[0] : 0;
}

/**
 * Registration form fields saved on an event (see BDE_Forms::sanitize_fields()).
 *
 * @return array[]
 */
function bde_event_fields( $event_id ) {
	$shared = bde_event_shared_form( $event_id );
	return $shared ? BDE_Forms::form_fields( $shared ) : bde_event_own_fields( $event_id );
}

/**
 * The fields built on the event itself (used when it has no shared form).
 */
function bde_event_own_fields( $event_id ) {
	$fields = json_decode( (string) get_post_meta( $event_id, '_bde_fields', true ), true );
	return is_array( $fields ) ? $fields : array();
}

/**
 * The saved form (Forms) this event takes its fields from, or 0 when it has its own.
 * A shared form that was deleted or binned falls back to the event's own fields.
 */
function bde_event_shared_form( $event_id ) {
	$form_id = (int) get_post_meta( $event_id, '_bde_shared_form', true );
	if ( ! $form_id || BDE_Forms::POST_TYPE !== get_post_type( $form_id ) || in_array( get_post_status( $form_id ), array( 'trash', 'auto-draft' ), true ) ) {
		return 0;
	}
	return $form_id;
}

/**
 * Events that use a saved form as their shared registration form.
 *
 * @return int[]
 */
function bde_events_using_form( $form_id ) {
	return get_posts(
		array(
			'post_type'   => BDE_POST_TYPE,
			'post_status' => array( 'publish', 'future', 'draft', 'pending', 'private' ),
			'numberposts' => -1,
			'fields'      => 'ids',
			'meta_key'    => '_bde_shared_form', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_query_meta_key
			'meta_value'  => (int) $form_id, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_query_meta_value
		)
	);
}

/**
 * Whether people register on the event page with the built-in form.
 */
function bde_event_has_form( $event_id ) {
	return 'form' === get_post_meta( $event_id, '_bde_reg_mode', true ) && (bool) bde_event_fields( $event_id );
}

/**
 * Registration block for an event: the form, an external link, or a closed notice.
 */
function bde_registration_form( $event_id ) {
	if ( bde_is_closed( $event_id ) ) {
		return '<div class="bde-closed-notice"><strong>' . esc_html__( 'Registration is closed', 'bd-events' ) . '</strong><p>' .
			esc_html__( 'This event has ended or is no longer accepting registrations.', 'bd-events' ) . '</p></div>';
	}
	if ( bde_event_has_form( $event_id ) ) {
		return BDE_Forms::render_event( $event_id );
	}
	$external = (string) get_post_meta( $event_id, '_bde_external_url', true );
	if ( $external ) {
		return '<a class="bde-button" href="' . esc_url( $external ) . '" target="_blank" rel="noopener">' . esc_html__( 'Register now', 'bd-events' ) . '</a>';
	}
	return '';
}

function bde_count_registrations( $event_id ) {
	global $wpdb;
	$t = bde_entries_table();
	// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	return (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM $t WHERE event_id = %d AND status <> 'trash'", $event_id ) );
}

/**
 * SQL fragment limiting registrations to some events; null means all events.
 */
function bde_event_filter_sql( $event_ids ) {
	return is_array( $event_ids ) ? ' AND event_id IN (' . implode( ',', array_map( 'intval', $event_ids ) ) . ')' : '';
}

/**
 * Latest registrations, newest first.
 *
 * @param int|null[] $event_ids Limit to these events; null for all.
 * @return array<int, array{name:string, email:string, event:int, time:int}>
 */
function bde_recent_registrations( $limit = 8, $event_ids = null ) {
	if ( is_array( $event_ids ) && ! $event_ids ) {
		return array();
	}
	global $wpdb;
	$t = bde_entries_table();
	// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	$rows = $wpdb->get_results( $wpdb->prepare( "SELECT event_id, email, first_name, last_name, created_at FROM $t WHERE event_id > 0 AND status <> 'trash'" . bde_event_filter_sql( $event_ids ) . ' ORDER BY id DESC LIMIT %d', $limit ) );
	$out  = array();
	foreach ( $rows as $row ) {
		$name  = trim( $row->first_name . ' ' . $row->last_name );
		$out[] = array(
			'name'  => $name ? $name : ( $row->email ? $row->email : __( 'Registrant', 'bd-events' ) ),
			'email' => $row->email,
			'event' => (int) $row->event_id,
			'time'  => strtotime( $row->created_at . ' UTC' ),
		);
	}
	return $out;
}

/**
 * Registrations since a timestamp.
 *
 * @param int|null[] $event_ids Limit to these events; null for all.
 */
function bde_count_registrations_since( $since, $event_ids = null ) {
	if ( is_array( $event_ids ) && ! $event_ids ) {
		return 0;
	}
	global $wpdb;
	$t = bde_entries_table();
	// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	return (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM $t WHERE event_id > 0 AND status <> 'trash' AND created_at >= %s" . bde_event_filter_sql( $event_ids ), gmdate( 'Y-m-d H:i:s', $since ) ) );
}

function bde_is_event_admin( $user_id = 0 ) {
	$user_id = $user_id ? $user_id : get_current_user_id();
	return $user_id && user_can( $user_id, 'edit_others_posts' );
}

function bde_user_can_access_event( $event_id, $user_id = 0 ) {
	$user_id = $user_id ? (int) $user_id : get_current_user_id();
	if ( ! $user_id || BDE_POST_TYPE !== get_post_type( $event_id ) ) {
		return false;
	}
	return bde_is_event_admin( $user_id ) || in_array( $user_id, bde_get_organisers( $event_id ), true );
}

/**
 * Events a user may see on the dashboard: all of them for event admins, assigned ones for organisers.
 *
 * @return WP_Post[]
 */
function bde_get_user_events( $user_id = 0 ) {
	$user_id = $user_id ? (int) $user_id : get_current_user_id();
	$args    = array(
		'post_type'   => BDE_POST_TYPE,
		'post_status' => array( 'publish', 'future', 'draft', 'pending', 'private' ),
		'numberposts' => -1,
		'meta_key'    => '_bde_start_ts',
		'orderby'     => 'meta_value_num',
		'order'       => 'DESC',
	);
	if ( ! bde_is_event_admin( $user_id ) ) {
		$args['meta_query'] = array(
			array(
				'key'   => '_bde_organiser',
				'value' => (string) $user_id,
			),
		);
	}
	return get_posts( $args );
}

function bde_dashboard_url( $args = array() ) {
	$page_id = (int) get_option( 'bde_dashboard_page_id' );
	$url     = $page_id ? get_permalink( $page_id ) : home_url( '/' );
	return $args ? add_query_arg( $args, $url ) : $url;
}

/**
 * Field ID => column label for the fields that collect data (headings are skipped).
 *
 * @param array[] $fields Form fields.
 * @return array<string, string>
 */
function bde_field_labels( array $fields ) {
	$labels = array();
	foreach ( $fields as $field ) {
		if ( 'heading' !== $field['type'] ) {
			$labels[ $field['id'] ] = '' !== $field['label'] ? $field['label'] : ucwords( str_replace( array( '_', '-' ), ' ', $field['id'] ) );
		}
	}
	return $labels;
}

/**
 * Link to download a file uploaded with a form entry (permission checked on download).
 */
function bde_file_url( $entry_id, $field_id ) {
	return add_query_arg(
		array(
			'action' => 'bde_file',
			'entry'  => (int) $entry_id,
			'field'  => $field_id,
		),
		admin_url( 'admin-post.php' )
	);
}

function bde_format_value( $value ) {
	if ( ! is_array( $value ) ) {
		return (string) $value;
	}
	if ( isset( $value['file'] ) ) {
		return isset( $value['name'] ) ? (string) $value['name'] : basename( $value['file'] );
	}
	if ( isset( $value['first'] ) || isset( $value['last'] ) ) {
		return trim( ( isset( $value['first'] ) ? $value['first'] : '' ) . ' ' . ( isset( $value['last'] ) ? $value['last'] : '' ) );
	}
	$flat = array();
	array_walk_recursive(
		$value,
		function ( $item ) use ( &$flat ) {
			if ( '' !== $item && null !== $item ) {
				$flat[] = (string) $item;
			}
		}
	);
	return implode( ', ', $flat );
}

/**
 * Entries as a flat table: one column per field (current form first, then any
 * answers to fields that have since been removed).
 *
 * @param object[] $entries Rows from the entries table.
 * @param array[]  $fields  The form's fields.
 * @return array{columns: array<string,string>, rows: array<int, array<string,mixed>>}
 */
/**
 * A sent-from address without its query string or #fragment, so one page counts once
 * however it was reached.
 */
function bde_source_key( $url ) {
	$url = (string) strtok( (string) $url, '?#' );
	return '' === $url ? '' : trailingslashit( $url );
}

/**
 * The page a form was sent from, by its title when it is one of the site's pages.
 */
function bde_source_label( $url ) {
	if ( untrailingslashit( bde_source_key( $url ) ) === untrailingslashit( home_url( '/' ) ) ) {
		return __( 'Home page', 'bd-events' );
	}
	$id = url_to_postid( $url );
	if ( $id ) {
		return get_the_title( $id );
	}
	$path = wp_parse_url( $url, PHP_URL_PATH );
	return $path ? $path : $url;
}

function bde_entries_table_data( array $entries, array $fields ) {
	$columns = bde_field_labels( $fields );
	$rows    = array();
	foreach ( $entries as $entry ) {
		$data = json_decode( (string) $entry->data, true );
		$data = is_array( $data ) ? $data : array();
		$row  = array();
		foreach ( $data as $key => $value ) {
			if ( ! isset( $columns[ $key ] ) ) {
				$columns[ $key ] = ucwords( str_replace( array( '_', '-' ), ' ', (string) $key ) );
			}
			$row[ $key ] = bde_format_value( $value );
			if ( is_array( $value ) && isset( $value['file'] ) ) {
				$row['_files'][ $key ] = bde_file_url( $entry->id, $key );
			}
		}
		$row['_id']         = (int) $entry->id;
		$row['_email']      = (string) $entry->email;
		$row['_name']       = trim( $entry->first_name . ' ' . $entry->last_name );
		$row['_registered'] = get_date_from_gmt( $entry->created_at, 'Y-m-d H:i' );
		$row['_source']     = isset( $entry->source_url ) ? (string) $entry->source_url : '';
		$rows[]             = $row;
	}
	return array(
		'columns' => $columns,
		'rows'    => $rows,
	);
}

/**
 * One cell of bde_entries_table_data() as HTML: a download link for uploads, text otherwise.
 *
 * @param int $words Shorten text to this many words (0 keeps it whole).
 */
function bde_entry_cell( array $row, $key, $words = 0 ) {
	$text = isset( $row[ $key ] ) ? (string) $row[ $key ] : '';
	if ( isset( $row['_files'][ $key ] ) ) {
		return '<a class="bde-file-link" href="' . esc_url( $row['_files'][ $key ] ) . '"><span class="dashicons dashicons-paperclip" aria-hidden="true"></span>' . esc_html( $text ) . '</a>';
	}
	return nl2br( esc_html( $words ? wp_trim_words( $text, $words ) : $text ) );
}

/**
 * Everyone registered for any of these events, as one table with the details every
 * form shares (name, email, phone, organisation, job title) and the event.
 *
 * Rows also carry _event (ID) and _state (open|closed) for the event filters.
 *
 * @param int[] $event_ids Events to include.
 * @param int[] $ids       Only these entries (empty = all).
 * @return array{columns: array<string,string>, rows: array<int, array<string,mixed>>}
 */
function bde_all_registrants( array $event_ids, array $ids = array() ) {
	global $wpdb;
	$event_ids = array_filter( array_map( 'intval', $event_ids ) );
	$columns   = array(
		'name'         => __( 'Name', 'bd-events' ),
		'event'        => __( 'Event', 'bd-events' ),
		'email'        => __( 'Email', 'bd-events' ),
		'phone'        => __( 'Phone', 'bd-events' ),
		'organisation' => __( 'Organisation', 'bd-events' ),
		'job'          => __( 'Job title', 'bd-events' ),
	);
	if ( ! $event_ids ) {
		return array(
			'columns' => $columns,
			'rows'    => array(),
		);
	}
	$t    = bde_entries_table();
	$sql  = "SELECT * FROM $t WHERE status <> 'trash' AND event_id IN (" . implode( ',', $event_ids ) . ')';
	$sql .= $ids ? ' AND id IN (' . implode( ',', array_filter( array_map( 'intval', $ids ) ) ) . ')' : '';
	$entries = $wpdb->get_results( $sql . ' ORDER BY id DESC' ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- integers only.

	// Per event: which field holds the phone, organisation and job title.
	$maps   = array();
	$events = array();
	$used   = array();
	$rows   = array();
	foreach ( $entries as $entry ) {
		$event_id = (int) $entry->event_id;
		if ( ! isset( $maps[ $event_id ] ) ) {
			$map = array();
			foreach ( bde_event_fields( $event_id ) as $field ) {
				$text = $field['label'] . ' ' . $field['id'];
				if ( 'phone' === $field['type'] || preg_match( '/phone|mobile|whatsapp|tel/i', $text ) ) {
					$map += array( 'phone' => $field['id'] );
				} elseif ( preg_match( '/compan|organi[sz]|business|employer|institution|firm|brand/i', $text ) && ! preg_match( '/name of (the )?event/i', $text ) ) {
					$map += array( 'organisation' => $field['id'] );
				} elseif ( preg_match( '/job|position|designation|role|title/i', $text ) && ! preg_match( '/name|e-?mail/i', $text ) ) {
					$map += array( 'job' => $field['id'] );
				}
			}
			$maps[ $event_id ]   = $map;
			$events[ $event_id ] = array(
				'title' => html_entity_decode( get_the_title( $event_id ), ENT_QUOTES ),
				'date'  => bde_format_date_range( $event_id ),
				'state' => 'closed' === bde_event_state( $event_id ) ? 'closed' : 'open',
			);
		}
		$data = json_decode( (string) $entry->data, true );
		$data = is_array( $data ) ? $data : array();
		$name = trim( $entry->first_name . ' ' . $entry->last_name );
		$row  = array(
			'name'  => $name,
			'email' => (string) $entry->email,
			'event' => $events[ $event_id ]['title'],
		);
		foreach ( $maps[ $event_id ] as $key => $field_id ) {
			if ( isset( $data[ $field_id ] ) ) {
				$row[ $key ]   = bde_format_value( $data[ $field_id ] );
				$used[ $key ] = ! empty( $used[ $key ] ) || '' !== $row[ $key ];
			}
		}
		$row['_id']         = (int) $entry->id;
		$row['_email']      = (string) $entry->email;
		$row['_name']       = $name;
		$row['_event']      = $event_id;
		$row['_event_date'] = $events[ $event_id ]['date'];
		$row['_state']      = $events[ $event_id ]['state'];
		$row['_registered'] = get_date_from_gmt( $entry->created_at, 'Y-m-d H:i' );
		$rows[]             = $row;
	}
	// Drop optional columns no form asked for.
	foreach ( array( 'phone', 'organisation', 'job' ) as $key ) {
		if ( empty( $used[ $key ] ) ) {
			unset( $columns[ $key ] );
		}
	}
	return array(
		'columns' => $columns,
		'rows'    => $rows,
	);
}

/**
 * Registrants for an event as a flat table, newest first.
 *
 * @return array{columns: array<string,string>, rows: array<int, array<string,mixed>>}
 */
function bde_get_registrants( $event_id ) {
	global $wpdb;
	$t = bde_entries_table();
	// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	$entries = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM $t WHERE event_id = %d AND status <> 'trash' ORDER BY id DESC", $event_id ) );
	return bde_entries_table_data( $entries, bde_event_fields( $event_id ) );
}

/**
 * Email addresses for chosen registrations of an event. Entries from other events are ignored.
 *
 * @param int   $event_id  Event.
 * @param int[] $entry_ids Entry IDs.
 * @return string[]
 */
function bde_registrant_emails( $event_id, array $entry_ids ) {
	global $wpdb;
	$entry_ids = array_filter( array_map( 'absint', $entry_ids ) );
	if ( ! $entry_ids ) {
		return array();
	}
	$t  = bde_entries_table();
	$in = implode( ',', $entry_ids );
	// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- $in is a list of absint values.
	$emails = $wpdb->get_col( $wpdb->prepare( "SELECT LOWER(email) FROM $t WHERE event_id = %d AND status <> 'trash' AND email <> '' AND id IN ($in)", $event_id ) );
	return array_values( array_unique( $emails ) );
}

/**
 * Email, name, phone and company from submitted values, using the field types
 * (and, for plain text fields, labels such as "Company" or "Your name").
 *
 * @param array[] $fields Form fields.
 * @param array   $values Field ID => cleaned value.
 * @return array{email?:string, first_name?:string, last_name?:string, phone?:string, company?:string}
 */
function bde_extract_contact( array $fields, array $values ) {
	$contact = array();
	foreach ( $fields as $field ) {
		$value = isset( $values[ $field['id'] ] ) ? $values[ $field['id'] ] : '';
		if ( '' === $value || array() === $value ) {
			continue;
		}
		switch ( $field['type'] ) {
			case 'email':
				if ( empty( $contact['email'] ) ) {
					$contact['email'] = strtolower( $value );
				}
				break;
			case 'name':
				if ( empty( $contact['first_name'] ) && is_array( $value ) ) {
					$contact['first_name'] = isset( $value['first'] ) ? $value['first'] : '';
					$contact['last_name']  = isset( $value['last'] ) ? $value['last'] : '';
				}
				break;
			case 'phone':
				if ( empty( $contact['phone'] ) ) {
					$contact['phone'] = $value;
				}
				break;
			case 'text':
				$label = $field['label'] . ' ' . $field['id'];
				if ( empty( $contact['company'] ) && preg_match( '/company|organi[sz]ation|business name/i', $label ) ) {
					$contact['company'] = $value;
				} elseif ( empty( $contact['first_name'] ) && preg_match( '/\bname\b/i', $label ) && ! preg_match( '/last|surname|company|organi[sz]ation|business|user|event|brand/i', $label ) ) {
					$parts                 = preg_split( '/\s+/', trim( $value ), 2 );
					$contact['first_name'] = $parts[0];
					$contact['last_name']  = isset( $parts[1] ) ? $parts[1] : '';
				}
				break;
		}
	}
	return $contact;
}

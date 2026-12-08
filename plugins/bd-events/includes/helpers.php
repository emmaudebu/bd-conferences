<?php
/**
 * Public helper functions used by the plugin and the theme.
 */

defined( 'ABSPATH' ) || exit;

const BDE_POST_TYPE = 'bd_event';
const BDE_TAXONOMY  = 'bd_event_type';
const BDE_ROLE      = 'bd_organiser';

function bde_table() {
	global $wpdb;
	return $wpdb->prefix . 'bde_registrations';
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
		'price'        => (string) get_post_meta( $event_id, '_bde_price', true ),
		'form_id'      => (int) get_post_meta( $event_id, '_bde_form_id', true ),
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
 * Human date range, e.g. "11 Dec 2026", "11 – 12 Dec 2026", "28 Nov – 2 Dec 2026".
 */
function bde_format_date_range( $event_id ) {
	$e = bde_get_event( $event_id );
	if ( ! $e['start'] ) {
		return '';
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
	if ( $e['end'] && wp_date( 'Ymd', $e['start'] ) === wp_date( 'Ymd', $e['end'] ) ) {
		$out .= ' – ' . wp_date( $fmt, $e['end'] );
	}
	return $out;
}

function bde_location( $event_id ) {
	$e = bde_get_event( $event_id );
	return implode( ', ', array_filter( array( $e['venue'], $e['city'] ) ) );
}

/**
 * QR code linking to the event page, drawn in the browser by assets/qr.js,
 * with PNG and SVG download buttons. Each event's code is unique because it
 * encodes that event's own permalink.
 */
function bde_qr_code( $event_id, $class = '' ) {
	if ( ! wp_script_is( 'bde-qr', 'registered' ) ) {
		wp_register_script( 'bde-qrcode-lib', BDE_URL . 'assets/vendor/qrcode.min.js', array(), '1.4.4', true );
		wp_register_script( 'bde-qr', BDE_URL . 'assets/qr.js', array( 'bde-qrcode-lib' ), BDE_VERSION, true );
	}
	wp_enqueue_script( 'bde-qr' );

	$url  = get_permalink( $event_id );
	$name = sanitize_title( get_the_title( $event_id ) ) . '-qr-code';
	ob_start();
	?>
	<div class="bde-qr <?php echo esc_attr( $class ); ?>" data-bde-qr="<?php echo esc_url( $url ); ?>" data-bde-qr-name="<?php echo esc_attr( $name ); ?>">
		<div class="bde-qr__code" data-bde-qr-code role="img" aria-label="<?php echo esc_attr( sprintf( /* translators: %s: event title */ __( 'QR code linking to %s', 'bd-events' ), get_the_title( $event_id ) ) ); ?>"></div>
		<div class="bde-qr__text">
			<strong><?php esc_html_e( 'Scan to open this event', 'bd-events' ); ?></strong>
			<small><?php esc_html_e( 'Share it, or print it on flyers and banners.', 'bd-events' ); ?></small>
			<span class="bde-qr__actions">
				<button type="button" data-bde-qr-download="png" hidden><?php esc_html_e( 'PNG', 'bd-events' ); ?></button>
				<button type="button" data-bde-qr-download="svg" hidden><?php esc_html_e( 'SVG', 'bd-events' ); ?></button>
			</span>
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
	$now  = time();
	$base = array(
		'post_type'      => BDE_POST_TYPE,
		'post_status'    => 'publish',
		'posts_per_page' => 6,
		'meta_key'       => '_bde_start_ts',
		'orderby'        => 'meta_value_num',
		'order'          => 'upcoming' === $when ? 'ASC' : 'DESC',
		'meta_query'     => array(
			array(
				'key'     => '_bde_end_ts',
				'value'   => $now,
				'compare' => 'upcoming' === $when ? '>=' : '<',
				'type'    => 'NUMERIC',
			),
		),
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
 * Registration block for an event: the Fluent Form, an external link, or a closed notice.
 */
function bde_registration_form( $event_id ) {
	$e = bde_get_event( $event_id );

	if ( bde_is_closed( $event_id ) ) {
		return '<div class="bde-closed-notice"><strong>' . esc_html__( 'Registration is closed', 'bd-events' ) . '</strong><p>' .
			esc_html__( 'This event has ended or is no longer accepting registrations.', 'bd-events' ) . '</p></div>';
	}
	if ( $e['form_id'] && shortcode_exists( 'fluentform' ) ) {
		return do_shortcode( '[fluentform id="' . $e['form_id'] . '"]' );
	}
	if ( $e['external_url'] ) {
		return '<a class="bde-button" href="' . esc_url( $e['external_url'] ) . '" target="_blank" rel="noopener">' . esc_html__( 'Register now', 'bd-events' ) . '</a>';
	}
	return '';
}

function bde_count_registrations( $event_id ) {
	global $wpdb;
	$t = bde_table();
	$s = $wpdb->prefix . 'fluentform_submissions';
	// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	return (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM $t r JOIN $s s ON s.id = r.entry_id WHERE r.event_id = %d AND s.status <> 'trashed'", $event_id ) );
}

function bde_has_submissions_table() {
	static $has = null;
	if ( null === $has ) {
		global $wpdb;
		$table = $wpdb->prefix . 'fluentform_submissions';
		$has   = $table === $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table ) );
	}
	return $has;
}

/**
 * SQL fragment limiting registrations to some events; null means all events.
 */
function bde_event_filter_sql( $event_ids ) {
	return is_array( $event_ids ) ? ' AND r.event_id IN (' . implode( ',', array_map( 'intval', $event_ids ) ) . ')' : '';
}

/**
 * Latest registrations, newest first.
 *
 * @param int|null[] $event_ids Limit to these events; null for all.
 * @return array<int, array{name:string, email:string, event:int, time:int}>
 */
function bde_recent_registrations( $limit = 8, $event_ids = null ) {
	if ( ! bde_has_submissions_table() || ( is_array( $event_ids ) && ! $event_ids ) ) {
		return array();
	}
	global $wpdb;
	$t = bde_table();
	$s = $wpdb->prefix . 'fluentform_submissions';
	// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	$rows = $wpdb->get_results( $wpdb->prepare( "SELECT r.event_id, r.created_at, s.form_id, s.response FROM $t r JOIN $s s ON s.id = r.entry_id WHERE s.status <> 'trashed'" . bde_event_filter_sql( $event_ids ) . ' ORDER BY r.id DESC LIMIT %d', $limit ) );
	$out  = array();
	foreach ( $rows as $row ) {
		$response = json_decode( (string) $row->response, true );
		$contact  = bde_extract_contact( is_array( $response ) ? $response : array(), $row->form_id );
		$name     = trim( ( isset( $contact['first_name'] ) ? $contact['first_name'] : '' ) . ' ' . ( isset( $contact['last_name'] ) ? $contact['last_name'] : '' ) );
		$out[]    = array(
			'name'  => $name ? $name : ( isset( $contact['email'] ) ? $contact['email'] : __( 'Registrant', 'bd-events' ) ),
			'email' => isset( $contact['email'] ) ? $contact['email'] : '',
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
	if ( ! bde_has_submissions_table() || ( is_array( $event_ids ) && ! $event_ids ) ) {
		return 0;
	}
	global $wpdb;
	$t = bde_table();
	$s = $wpdb->prefix . 'fluentform_submissions';
	// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	return (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM $t r JOIN $s s ON s.id = r.entry_id WHERE s.status <> 'trashed' AND r.created_at >= %s" . bde_event_filter_sql( $event_ids ), gmdate( 'Y-m-d H:i:s', $since ) ) );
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
 * Field name => label map for a Fluent Form, in form order.
 */
function bde_form_field_labels( $form_id ) {
	static $cache = array();
	$form_id = (int) $form_id;
	if ( isset( $cache[ $form_id ] ) ) {
		return $cache[ $form_id ];
	}
	global $wpdb;
	$json   = $wpdb->get_var( $wpdb->prepare( "SELECT form_fields FROM {$wpdb->prefix}fluentform_forms WHERE id = %d", $form_id ) );
	$data   = json_decode( (string) $json, true );
	$labels = array();
	bde_collect_field_labels( isset( $data['fields'] ) ? $data['fields'] : array(), $labels );
	$cache[ $form_id ] = $labels;
	return $labels;
}

function bde_collect_field_labels( $fields, &$labels ) {
	$skip = array( 'custom_html', 'section_break', 'shortcode', 'recaptcha', 'hcaptcha', 'turnstile', 'custom_submit_button', 'form_step', 'action_hook' );
	foreach ( (array) $fields as $field ) {
		if ( ! empty( $field['columns'] ) ) {
			foreach ( $field['columns'] as $column ) {
				bde_collect_field_labels( isset( $column['fields'] ) ? $column['fields'] : array(), $labels );
			}
			continue;
		}
		$element = isset( $field['element'] ) ? $field['element'] : '';
		$name    = isset( $field['attributes']['name'] ) ? $field['attributes']['name'] : '';
		if ( '' === $name || in_array( $element, $skip, true ) ) {
			continue;
		}
		$label = '';
		if ( ! empty( $field['settings']['admin_field_label'] ) ) {
			$label = $field['settings']['admin_field_label'];
		} elseif ( ! empty( $field['settings']['label'] ) ) {
			$label = $field['settings']['label'];
		} elseif ( 'input_name' === $element ) {
			$label = __( 'Name', 'bd-events' );
		}
		$labels[ $name ] = wp_strip_all_tags( $label ? $label : $name );
	}
}

function bde_format_value( $value ) {
	if ( ! is_array( $value ) ) {
		return (string) $value;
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
	$is_name = isset( $value['first_name'] ) || isset( $value['last_name'] );
	return implode( $is_name ? ' ' : ', ', $flat );
}

/**
 * Registrants for an event as a flat table.
 *
 * @return array{columns: array<string,string>, rows: array<int, array<string,string>>}
 */
function bde_get_registrants( $event_id ) {
	global $wpdb;
	$t = bde_table();
	$s = $wpdb->prefix . 'fluentform_submissions';
	// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	$entries = $wpdb->get_results( $wpdb->prepare( "SELECT s.id, s.form_id, s.serial_number, s.response, s.created_at FROM $t r JOIN $s s ON s.id = r.entry_id WHERE r.event_id = %d AND s.status <> 'trashed' ORDER BY s.id DESC", $event_id ) );

	$columns = array();
	foreach ( array_unique( wp_list_pluck( $entries, 'form_id' ) ) as $form_id ) {
		$columns += bde_form_field_labels( $form_id );
	}

	$rows = array();
	foreach ( $entries as $entry ) {
		$response = json_decode( (string) $entry->response, true );
		$response = is_array( $response ) ? $response : array();
		$row      = array();
		foreach ( $response as $key => $value ) {
			if ( 0 === strpos( (string) $key, '_' ) ) {
				continue;
			}
			if ( ! isset( $columns[ $key ] ) ) {
				$columns[ $key ] = ucwords( str_replace( array( '_', '-' ), ' ', (string) $key ) );
			}
			$row[ $key ] = bde_format_value( $value );
		}
		$row['_id']         = (int) $entry->id;
		$row['_registered'] = get_date_from_gmt( $entry->created_at, 'Y-m-d H:i' );
		$rows[]             = $row;
	}

	return array(
		'columns' => $columns,
		'rows'    => $rows,
	);
}

/**
 * Pull email and name out of a Fluent Forms response.
 *
 * Name fields are found by type (first_name / last_name) or, for plain text fields,
 * by a label such as "Your Name" or "Full name" (needs the form ID).
 */
function bde_extract_contact( array $response, $form_id = 0 ) {
	$contact = bde_extract_contact_by_key( $response );
	if ( empty( $contact['first_name'] ) && $form_id ) {
		foreach ( bde_form_field_labels( $form_id ) as $key => $label ) {
			if ( isset( $response[ $key ] ) && is_string( $response[ $key ] ) && '' !== trim( $response[ $key ] )
				&& preg_match( '/\bname\b/i', $label ) && ! preg_match( '/last|surname|company|organi[sz]ation|business|user|event|brand/i', $label ) ) {
				$parts                 = preg_split( '/\s+/', trim( sanitize_text_field( $response[ $key ] ) ), 2 );
				$contact['first_name'] = $parts[0];
				if ( empty( $contact['last_name'] ) && isset( $parts[1] ) ) {
					$contact['last_name'] = $parts[1];
				}
				break;
			}
		}
	}
	return $contact;
}

function bde_extract_contact_by_key( array $response ) {
	$contact = array();
	foreach ( $response as $key => $value ) {
		if ( is_string( $value ) && is_email( $value ) && ( empty( $contact['email'] ) || false !== stripos( $key, 'email' ) ) ) {
			$contact['email'] = sanitize_email( $value );
		}
		if ( is_array( $value ) && ( isset( $value['first_name'] ) || isset( $value['last_name'] ) ) ) {
			$contact['first_name'] = isset( $value['first_name'] ) ? sanitize_text_field( $value['first_name'] ) : '';
			$contact['last_name']  = isset( $value['last_name'] ) ? sanitize_text_field( $value['last_name'] ) : '';
		}
		if ( is_string( $value ) && '' !== $value && empty( $contact['phone'] ) && preg_match( '/phone|mobile|tel/i', (string) $key ) ) {
			$contact['phone'] = sanitize_text_field( $value );
		}
		if ( is_string( $value ) && '' !== $value && empty( $contact['company'] ) && preg_match( '/company|organi[sz]ation/i', (string) $key ) ) {
			$contact['company'] = sanitize_text_field( $value );
		}
	}
	return $contact;
}

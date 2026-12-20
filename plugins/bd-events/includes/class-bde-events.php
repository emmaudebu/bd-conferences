<?php
/**
 * Event post type, event details meta box, admin columns and auto-closing.
 */

defined( 'ABSPATH' ) || exit;

class BDE_Events {

	public static function init() {
		add_action( 'init', array( __CLASS__, 'register' ) );
		add_action( 'init', array( __CLASS__, 'setup_groups' ), 20 );
		add_action( 'save_post_' . BDE_POST_TYPE, array( __CLASS__, 'save' ), 10, 2 );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'admin_assets' ) );

		add_filter( 'manage_' . BDE_POST_TYPE . '_posts_columns', array( __CLASS__, 'columns' ) );
		add_action( 'manage_' . BDE_POST_TYPE . '_posts_custom_column', array( __CLASS__, 'column' ), 10, 2 );
		add_filter( 'manage_edit-' . BDE_POST_TYPE . '_sortable_columns', array( __CLASS__, 'sortable_columns' ) );
		add_action( 'pre_get_posts', array( __CLASS__, 'admin_sort' ) );

		add_action( 'bde_mark_closed_events', array( __CLASS__, 'mark_closed_events' ) );
		add_action( 'template_redirect', array( __CLASS__, 'ics' ) );
	}

	/**
	 * /event/slug/?ics=1 downloads the event as a calendar file.
	 */
	public static function ics() {
		if ( ! isset( $_GET['ics'] ) || ! is_singular( BDE_POST_TYPE ) ) {
			return;
		}
		$id = get_queried_object_id();
		$e  = bde_get_event( $id );
		if ( ! $e['start'] ) {
			return;
		}
		$escape = function ( $text ) {
			return addcslashes( wp_strip_all_tags( html_entity_decode( (string) $text, ENT_QUOTES ) ), ",;\\" );
		};
		$lines = array(
			'BEGIN:VCALENDAR',
			'VERSION:2.0',
			'PRODID:-//BusinessDay Conferences//BD Events//EN',
			'BEGIN:VEVENT',
			'UID:bd-event-' . $id . '@' . wp_parse_url( home_url(), PHP_URL_HOST ),
			'DTSTAMP:' . gmdate( 'Ymd\THis\Z' ),
			'DTSTART:' . gmdate( 'Ymd\THis\Z', $e['start'] ),
			'DTEND:' . gmdate( 'Ymd\THis\Z', $e['end'] ? $e['end'] : $e['start'] + HOUR_IN_SECONDS ),
			'SUMMARY:' . $escape( get_the_title( $id ) ),
			'LOCATION:' . $escape( bde_location( $id ) ),
			'URL:' . get_permalink( $id ),
			'END:VEVENT',
			'END:VCALENDAR',
		);
		nocache_headers();
		header( 'Content-Type: text/calendar; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="' . sanitize_title( get_the_title( $id ) ) . '.ics"' );
		echo implode( "\r\n", $lines ) . "\r\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- calendar file, values escaped above.
		exit;
	}

	public static function register() {
		register_post_type(
			BDE_POST_TYPE,
			array(
				'labels'        => array(
					'name'          => __( 'Events', 'bd-events' ),
					'singular_name' => __( 'Event', 'bd-events' ),
					'add_new'       => __( 'Add Event', 'bd-events' ),
					'add_new_item'  => __( 'Add New Event', 'bd-events' ),
					'edit_item'     => __( 'Edit Event', 'bd-events' ),
					'new_item'      => __( 'New Event', 'bd-events' ),
					'view_item'     => __( 'View Event', 'bd-events' ),
					'search_items'  => __( 'Search Events', 'bd-events' ),
					'not_found'     => __( 'No events found', 'bd-events' ),
					'all_items'     => __( 'All Events', 'bd-events' ),
					'menu_name'     => __( 'Events', 'bd-events' ),
				),
				'public'        => true,
				'show_in_rest'  => true,
				'menu_icon'     => 'dashicons-calendar-alt',
				'menu_position' => 5,
				'supports'      => array( 'title', 'editor', 'excerpt', 'thumbnail', 'revisions' ),
				'has_archive'   => 'events',
				'rewrite'       => array(
					'slug'       => 'event',
					'with_front' => false,
				),
			)
		);

		register_taxonomy(
			BDE_TAXONOMY,
			BDE_POST_TYPE,
			array(
				'labels'            => array(
					'name'          => __( 'Event Types', 'bd-events' ),
					'singular_name' => __( 'Event Type', 'bd-events' ),
				),
				'hierarchical'      => true,
				'show_in_rest'      => true,
				'show_admin_column' => true,
				'rewrite'           => array( 'slug' => 'event-type' ),
			)
		);

		// Where an event belongs: Lagos A-List, Lagos, Abuja, South East. One per event, picked in the event editor.
		register_taxonomy(
			BDE_GROUP_TAX,
			BDE_POST_TYPE,
			array(
				'labels'            => array(
					'name'          => __( 'Event Groups', 'bd-events' ),
					'singular_name' => __( 'Event Group', 'bd-events' ),
					'menu_name'     => __( 'Groups', 'bd-events' ),
					'all_items'     => __( 'All groups', 'bd-events' ),
					'edit_item'     => __( 'Edit group', 'bd-events' ),
					'add_new_item'  => __( 'Add group', 'bd-events' ),
				),
				'hierarchical'      => true,
				'show_in_rest'      => true,
				'show_admin_column' => true,
				'meta_box_cb'       => false,
				'rewrite'           => array(
					'slug'       => 'events/group',
					'with_front' => false,
				),
			)
		);
	}

	/**
	 * Once: create the four groups, then file existing events by their city
	 * (Abuja → Abuja, South East cities → South East, the rest → Lagos). A-List is picked by hand.
	 */
	public static function setup_groups() {
		if ( '1' === get_option( 'bde_groups_version' ) ) {
			return;
		}
		update_option( 'bde_groups_version', '1' );

		$ids = array();
		foreach ( array(
			'lagos-a-list' => __( 'Lagos A-List Events', 'bd-events' ),
			'lagos'        => __( 'Lagos Events', 'bd-events' ),
			'abuja'        => __( 'Abuja Events', 'bd-events' ),
			'south-east'   => __( 'South East Events', 'bd-events' ),
		) as $slug => $name ) {
			$term = term_exists( $slug, BDE_GROUP_TAX );
			if ( ! $term ) {
				$term = wp_insert_term( $name, BDE_GROUP_TAX, array( 'slug' => $slug ) );
			}
			if ( ! is_wp_error( $term ) ) {
				$ids[ $slug ] = (int) $term['term_id'];
				update_term_meta( $ids[ $slug ], 'bde_order', count( $ids ) );
			}
		}

		$events = get_posts(
			array(
				'post_type'   => BDE_POST_TYPE,
				'post_status' => array( 'publish', 'future', 'draft', 'pending', 'private' ),
				'numberposts' => -1,
				'fields'      => 'ids',
			)
		);
		foreach ( $events as $event_id ) {
			if ( bde_event_group( $event_id ) ) {
				continue;
			}
			$place = strtolower( get_post_meta( $event_id, '_bde_venue', true ) . ' ' . get_post_meta( $event_id, '_bde_city', true ) );
			if ( '' === trim( $place ) ) {
				continue;
			}
			if ( false !== strpos( $place, 'abuja' ) ) {
				$slug = 'abuja';
			} elseif ( preg_match( '/enugu|owerri|onitsha|awka|nnewi|\baba\b|umuahia|abakaliki|anambra|\bimo\b|abia|ebonyi|south[\s-]*east/', $place ) ) {
				$slug = 'south-east';
			} else {
				$slug = 'lagos';
			}
			if ( isset( $ids[ $slug ] ) ) {
				wp_set_object_terms( $event_id, $ids[ $slug ], BDE_GROUP_TAX );
			}
		}

		flush_rewrite_rules();
	}

	public static function admin_assets( $hook ) {
		$screen = get_current_screen();
		if ( $screen && BDE_POST_TYPE === $screen->post_type ) {
			wp_enqueue_style( 'bde-admin', BDE_URL . 'assets/admin.css', array(), BDE_VERSION );
		}
	}

	public static function save( $post_id, $post ) {
		if ( ! isset( $_POST['bde_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['bde_nonce'] ), 'bde_save_event' ) ) {
			return;
		}
		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		// One day (date + times), several days (start and end) or date coming soon (none yet).
		$mode  = isset( $_POST['bde_date_mode'] ) ? sanitize_key( wp_unslash( $_POST['bde_date_mode'] ) ) : 'multi';
		$mode  = in_array( $mode, array( 'single', 'multi', 'tba' ), true ) ? $mode : 'multi';
		$field = function ( $key ) {
			return isset( $_POST[ $key ] ) ? sanitize_text_field( wp_unslash( $_POST[ $key ] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- checked above.
		};
		$start = 0;
		$end   = 0;
		if ( 'single' === $mode && preg_match( '/^\d{4}-\d{2}-\d{2}$/', $field( 'bde_day' ) ) ) {
			$day   = $field( 'bde_day' );
			$from  = preg_match( '/^\d{2}:\d{2}$/', $field( 'bde_day_from' ) ) ? $field( 'bde_day_from' ) : '09:00';
			$start = bde_parse_local_datetime( $day . 'T' . $from );
			$end   = preg_match( '/^\d{2}:\d{2}$/', $field( 'bde_day_until' ) ) ? bde_parse_local_datetime( $day . 'T' . $field( 'bde_day_until' ) ) : 0;
		} elseif ( 'multi' === $mode ) {
			$start = bde_parse_local_datetime( $field( 'bde_start' ) );
			$end   = bde_parse_local_datetime( $field( 'bde_end' ) );
		}
		if ( $start && ( ! $end || $end <= $start ) ) {
			$end = date_create_immutable( '@' . $start )->setTimezone( wp_timezone() )->setTime( 23, 59, 59 )->getTimestamp();
		}
		if ( ! $start ) {
			$mode = 'tba';
			$end  = 0;
		}

		update_post_meta( $post_id, '_bde_date_mode', $mode );
		update_post_meta( $post_id, '_bde_start_ts', $start );
		update_post_meta( $post_id, '_bde_end_ts', $end );

		foreach ( array( 'venue', 'city' ) as $key ) {
			update_post_meta( $post_id, '_bde_' . $key, isset( $_POST[ 'bde_' . $key ] ) ? sanitize_text_field( wp_unslash( $_POST[ 'bde_' . $key ] ) ) : '' );
		}
		update_post_meta( $post_id, '_bde_external_url', isset( $_POST['bde_external_url'] ) ? esc_url_raw( wp_unslash( $_POST['bde_external_url'] ) ) : '' );

		if ( isset( $_POST['bde_reg_mode'] ) ) {
			$mode = sanitize_key( wp_unslash( $_POST['bde_reg_mode'] ) );
			update_post_meta( $post_id, '_bde_reg_mode', in_array( $mode, array( 'form', 'external', 'none' ), true ) ? $mode : 'form' );
		}
		if ( isset( $_POST['bde_form_source'] ) ) {
			$shared = 'shared' === $_POST['bde_form_source'] && isset( $_POST['bde_shared_form'] ) ? absint( $_POST['bde_shared_form'] ) : 0;
			if ( $shared && BDE_Forms::POST_TYPE === get_post_type( $shared ) ) {
				update_post_meta( $post_id, '_bde_shared_form', $shared );
			} else {
				delete_post_meta( $post_id, '_bde_shared_form' );
			}
		}
		if ( ! empty( $_POST['bde_fields_present'] ) ) {
			$fields = BDE_Forms::sanitize_fields( isset( $_POST['bde_fields'] ) ? wp_unslash( $_POST['bde_fields'] ) : '' ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitize_fields().
			update_post_meta( $post_id, '_bde_fields', wp_slash( wp_json_encode( $fields ) ) );
		}
		if ( isset( $_POST['bde_submit_label'] ) ) {
			update_post_meta( $post_id, '_bde_submit_label', sanitize_text_field( wp_unslash( $_POST['bde_submit_label'] ) ) );
		}

		self::save_flag( $post_id, '_bde_featured', ! empty( $_POST['bde_featured'] ) );
		self::save_flag( $post_id, '_bde_reg_closed', ! empty( $_POST['bde_reg_closed'] ) );

		// Reopened events (end moved into the future, or date coming soon) should be able to close again.
		if ( ! $end || $end > time() ) {
			delete_post_meta( $post_id, '_bde_closed_at' );
		}

		if ( ! empty( $_POST['bde_organisers_present'] ) ) {
			$ids = isset( $_POST['bde_organisers'] ) ? array_map( 'absint', (array) wp_unslash( $_POST['bde_organisers'] ) ) : array();
			delete_post_meta( $post_id, '_bde_organiser' );
			foreach ( array_unique( array_filter( $ids ) ) as $uid ) {
				add_post_meta( $post_id, '_bde_organiser', (string) $uid );
			}
		}

		// Confirmation popup and auto-reply wording; empty fields fall back to the defaults.
		if ( ! empty( $_POST['bde_confirm_present'] ) ) {
			update_post_meta( $post_id, '_bde_confirm_title', isset( $_POST['bde_confirm_title'] ) ? sanitize_text_field( wp_unslash( $_POST['bde_confirm_title'] ) ) : '' );
			update_post_meta( $post_id, '_bde_confirm_message', isset( $_POST['bde_confirm_message'] ) ? sanitize_textarea_field( wp_unslash( $_POST['bde_confirm_message'] ) ) : '' );
			update_post_meta( $post_id, '_bde_autoreply', empty( $_POST['bde_autoreply'] ) ? '0' : '1' );
			update_post_meta( $post_id, '_bde_autoreply_subject', isset( $_POST['bde_autoreply_subject'] ) ? sanitize_text_field( wp_unslash( $_POST['bde_autoreply_subject'] ) ) : '' );
			update_post_meta( $post_id, '_bde_autoreply_format', isset( $_POST['bde_autoreply_format'] ) && 'html' === $_POST['bde_autoreply_format'] ? 'html' : 'visual' );
			update_post_meta( $post_id, '_bde_autoreply_message', isset( $_POST['bde_autoreply_message'] ) ? wp_kses_post( wp_unslash( $_POST['bde_autoreply_message'] ) ) : '' );
			update_post_meta( $post_id, '_bde_autoreply_html', isset( $_POST['bde_autoreply_html'] ) ? BDE_Mailer::sanitize_html( wp_unslash( $_POST['bde_autoreply_html'] ) ) : '' );
		}

		// Event group: one choice, or none.
		if ( isset( $_POST['bde_group_present'] ) ) {
			$group = isset( $_POST['bde_group'] ) ? absint( $_POST['bde_group'] ) : 0;
			$valid = $group && term_exists( $group, BDE_GROUP_TAX );
			wp_set_object_terms( $post_id, $valid ? array( $group ) : array(), BDE_GROUP_TAX );
		}

		// "+ New type" field on the event screen.
		$new_type = isset( $_POST['bde_new_type'] ) ? sanitize_text_field( wp_unslash( $_POST['bde_new_type'] ) ) : '';
		if ( '' !== $new_type && current_user_can( get_taxonomy( BDE_TAXONOMY )->cap->edit_terms ) ) {
			$term = term_exists( $new_type, BDE_TAXONOMY );
			if ( ! $term ) {
				$term = wp_insert_term( $new_type, BDE_TAXONOMY );
			}
			if ( ! is_wp_error( $term ) ) {
				wp_set_object_terms( $post_id, (int) $term['term_id'], BDE_TAXONOMY, true );
			}
		}
	}

	private static function save_flag( $post_id, $key, $on ) {
		if ( $on ) {
			update_post_meta( $post_id, $key, '1' );
		} else {
			delete_post_meta( $post_id, $key );
		}
	}

	public static function columns( $columns ) {
		$new = array();
		foreach ( $columns as $key => $label ) {
			if ( 'date' === $key ) {
				continue;
			}
			if ( 'title' === $key ) {
				$new['bde_thumb'] = '<span class="screen-reader-text">' . esc_html__( 'Poster', 'bd-events' ) . '</span>';
			}
			$new[ $key ] = $label;
			if ( 'title' === $key ) {
				$new['bde_when']       = __( 'Event date', 'bd-events' );
				$new['bde_status']     = __( 'Status', 'bd-events' );
				$new['bde_organisers'] = __( 'Organisers', 'bd-events' );
				$new['bde_regs']       = __( 'Registrations', 'bd-events' );
			}
		}
		return $new;
	}

	public static function column( $column, $post_id ) {
		switch ( $column ) {
			case 'bde_thumb':
				echo has_post_thumbnail( $post_id )
					? get_the_post_thumbnail( $post_id, 'thumbnail', array( 'class' => 'bde-thumb' ) )
					: '<span class="bde-thumb bde-thumb--empty"></span>';
				break;
			case 'bde_when':
				echo esc_html( bde_format_date_range( $post_id ) );
				break;
			case 'bde_status':
				$state = bde_is_closed( $post_id ) ? 'closed' : bde_event_state( $post_id );
				printf( '<span class="bde-pill bde-pill--%s">%s</span>', esc_attr( $state ), esc_html( bde_state_label( $post_id ) ) );
				break;
			case 'bde_organisers':
				$names = array();
				foreach ( bde_get_organisers( $post_id ) as $uid ) {
					$user = get_userdata( $uid );
					if ( $user ) {
						$names[] = $user->display_name;
					}
				}
				echo esc_html( $names ? implode( ', ', $names ) : '—' );
				break;
			case 'bde_regs':
				printf(
					'<a href="%s">%d</a>',
					esc_url( bde_dashboard_url( array( 'event' => $post_id ) ) ),
					(int) bde_count_registrations( $post_id )
				);
				break;
		}
	}

	public static function sortable_columns( $columns ) {
		$columns['bde_when'] = 'bde_when';
		return $columns;
	}

	public static function admin_sort( $query ) {
		if ( ! is_admin() || ! $query->is_main_query() || BDE_POST_TYPE !== $query->get( 'post_type' ) ) {
			return;
		}
		$orderby = $query->get( 'orderby' );
		if ( 'bde_when' === $orderby || '' === $orderby ) {
			$query->set( 'meta_key', '_bde_start_ts' );
			$query->set( 'orderby', 'meta_value_num' );
			if ( '' === $orderby ) {
				$query->set( 'order', 'DESC' );
			}
		}
	}

	/**
	 * Hourly: stamp events whose end time has passed and let other code react.
	 */
	public static function mark_closed_events() {
		$ids = get_posts(
			array(
				'post_type'   => BDE_POST_TYPE,
				'post_status' => 'any',
				'numberposts' => 100,
				'fields'      => 'ids',
				'meta_query'  => array(
					array(
						'key'     => '_bde_end_ts',
						'value'   => array( 1, time() ),
						'compare' => 'BETWEEN',
						'type'    => 'NUMERIC',
					),
					array(
						'key'     => '_bde_closed_at',
						'compare' => 'NOT EXISTS',
					),
				),
			)
		);
		foreach ( $ids as $id ) {
			update_post_meta( $id, '_bde_closed_at', time() );
			do_action( 'bde_event_closed', $id );
		}
	}
}

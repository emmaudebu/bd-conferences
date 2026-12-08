<?php
/**
 * One-off import of the old Evacon theme events into BD Events. Originals are left untouched.
 */

defined( 'ABSPATH' ) || exit;

class BDE_Importer {

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_post_bde_import_evacon', array( __CLASS__, 'import' ) );
	}

	public static function menu() {
		add_submenu_page(
			'edit.php?post_type=' . BDE_POST_TYPE,
			__( 'Import old events', 'bd-events' ),
			__( 'Import old events', 'bd-events' ),
			'manage_options',
			'bde-import',
			array( __CLASS__, 'page' )
		);
	}

	private static function pending_ids() {
		global $wpdb;
		return array_map(
			'intval',
			$wpdb->get_col(
				"SELECT p.ID FROM {$wpdb->posts} p
				LEFT JOIN {$wpdb->postmeta} m ON m.post_id = p.ID AND m.meta_key = '_bde_imported_to'
				WHERE p.post_type = 'evacon_event' AND p.post_status IN ('publish','draft','future','private') AND m.meta_id IS NULL
				ORDER BY p.ID ASC"
			)
		);
	}

	public static function page() {
		$pending = self::pending_ids();
		echo '<div class="wrap"><h1>' . esc_html__( 'Import old events', 'bd-events' ) . '</h1>';
		if ( isset( $_GET['imported'] ) ) {
			/* translators: %d: number of events */
			echo '<div class="notice notice-success"><p>' . esc_html( sprintf( __( 'Imported %d events.', 'bd-events' ), absint( $_GET['imported'] ) ) ) . '</p></div>';
		}
		/* translators: %d: number of events */
		echo '<p>' . esc_html( sprintf( __( '%d events from the old Evacon theme have not been imported yet.', 'bd-events' ), count( $pending ) ) ) . '</p>';
		echo '<p>' . esc_html__( 'Title, description, featured image, dates, location, price and ticket link are copied. The original events are not changed or deleted.', 'bd-events' ) . '</p>';
		if ( $pending ) {
			echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
			echo '<input type="hidden" name="action" value="bde_import_evacon">';
			wp_nonce_field( 'bde_import_evacon' );
			submit_button( __( 'Import events', 'bd-events' ) );
			echo '</form>';
		}
		echo '</div>';
	}

	public static function import() {
		check_admin_referer( 'bde_import_evacon' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Not allowed.', 'bd-events' ) );
		}

		$count = self::run();

		wp_safe_redirect( admin_url( 'edit.php?post_type=' . BDE_POST_TYPE . '&page=bde-import&imported=' . $count ) );
		exit;
	}

	/**
	 * Copy every not-yet-imported Evacon event. Returns the number imported.
	 */
	public static function run() {
		$count = 0;
		foreach ( self::pending_ids() as $old_id ) {
			$old = get_post( $old_id );
			if ( ! $old ) {
				continue;
			}
			$new_id = wp_insert_post(
				array(
					'post_type'     => BDE_POST_TYPE,
					'post_status'   => $old->post_status,
					'post_title'    => $old->post_title,
					'post_name'     => $old->post_name,
					'post_content'  => self::clean_content( $old->post_content ),
					'post_excerpt'  => $old->post_excerpt,
					'post_date'     => $old->post_date,
					'post_date_gmt' => $old->post_date_gmt,
					'post_author'   => $old->post_author,
				),
				true
			);
			if ( is_wp_error( $new_id ) ) {
				continue;
			}

			$start = self::timestamp( get_post_meta( $old_id, 'evacon_event_start_date', true ), get_post_meta( $old_id, 'evacon_event_start_time', true ), '09:00' );
			$end   = self::timestamp( get_post_meta( $old_id, 'evacon_event_end_date', true ), get_post_meta( $old_id, 'evacon_event_end_time', true ), '23:59' );
			if ( $start && ( ! $end || $end < $start ) ) {
				$end = date_create_immutable( '@' . $start )->setTimezone( wp_timezone() )->setTime( 23, 59, 59 )->getTimestamp();
			}

			update_post_meta( $new_id, '_bde_start_ts', $start );
			update_post_meta( $new_id, '_bde_end_ts', $end );
			update_post_meta( $new_id, '_bde_city', sanitize_text_field( get_post_meta( $old_id, 'evacon_event_location', true ) ) );
			update_post_meta( $new_id, '_bde_price', sanitize_text_field( get_post_meta( $old_id, 'evacon_event_price', true ) ) );
			update_post_meta( $new_id, '_bde_external_url', esc_url_raw( get_post_meta( $old_id, 'evacon_event_buy_link', true ) ) );

			$thumb = get_post_thumbnail_id( $old_id );
			if ( $thumb ) {
				set_post_thumbnail( $new_id, $thumb );
			}

			update_post_meta( $old_id, '_bde_imported_to', $new_id );
			++$count;
		}

		return $count;
	}

	private static function timestamp( $date, $time, $default_time ) {
		$date = str_replace( '/', '-', trim( (string) $date ) );
		if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $date ) ) {
			return 0;
		}
		$time = preg_match( '/^\d{1,2}:\d{2}$/', trim( (string) $time ) ) ? trim( $time ) : $default_time;
		return bde_parse_local_datetime( $date . 'T' . str_pad( $time, 5, '0', STR_PAD_LEFT ) );
	}

	/**
	 * Old events were built with Elementor; keep the readable content and drop builder shortcodes.
	 */
	private static function clean_content( $content ) {
		return trim( strip_shortcodes( (string) $content ) );
	}
}

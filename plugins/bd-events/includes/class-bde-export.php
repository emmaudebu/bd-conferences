<?php
/**
 * CSV export of an event's registrants (and, through send_csv(), of form entries).
 */

defined( 'ABSPATH' ) || exit;

class BDE_Export {

	public static function init() {
		add_action( 'admin_post_bde_export', array( __CLASS__, 'export' ) );
		add_action( 'admin_post_bde_export_all', array( __CLASS__, 'export_all' ) );
	}

	/**
	 * Everyone across the user's events (or the rows selected / left visible in the dashboard).
	 */
	public static function export_all() {
		check_admin_referer( 'bde_export_all' );
		$events = array_map( 'intval', wp_list_pluck( bde_get_user_events(), 'ID' ) );
		if ( ! $events ) {
			wp_die( esc_html__( 'You don’t have any events yet.', 'bd-events' ), 403 );
		}
		$ids  = isset( $_REQUEST['ids'] ) ? array_filter( array_map( 'absint', explode( ',', sanitize_text_field( wp_unslash( $_REQUEST['ids'] ) ) ) ) ) : array();
		$data = bde_all_registrants( $events, $ids );

		// The event's date gets its own column in the spreadsheet.
		$columns = array();
		foreach ( $data['columns'] as $key => $label ) {
			$columns[ $key ] = $label;
			if ( 'event' === $key ) {
				$columns['_event_date'] = __( 'Event date', 'bd-events' );
			}
		}
		$data['columns'] = $columns;

		self::send_csv( 'all-registrants-' . ( $ids ? 'selection-' : '' ) . wp_date( 'Y-m-d' ) . '.csv', $data );
	}

	public static function export() {
		$event_id = isset( $_REQUEST['event'] ) ? absint( $_REQUEST['event'] ) : 0;
		check_admin_referer( 'bde_export_' . $event_id );
		if ( ! bde_user_can_access_event( $event_id ) ) {
			wp_die( esc_html__( 'You are not assigned to this event.', 'bd-events' ), 403 );
		}

		$data = bde_get_registrants( $event_id );

		// Optional: only the rows that were selected or left visible by the dashboard filters.
		$ids = isset( $_REQUEST['ids'] ) ? array_filter( array_map( 'absint', explode( ',', sanitize_text_field( wp_unslash( $_REQUEST['ids'] ) ) ) ) ) : array();
		if ( $ids ) {
			$data['rows'] = array_values(
				array_filter(
					$data['rows'],
					function ( $row ) use ( $ids ) {
						return in_array( $row['_id'], $ids, true );
					}
				)
			);
		}

		self::send_csv( sanitize_title( get_the_title( $event_id ) ) . '-registrants-' . ( $ids ? 'selection-' : '' ) . wp_date( 'Y-m-d' ) . '.csv', $data );
	}

	/**
	 * Download a table (columns + rows from bde_entries_table_data()) as CSV, oldest row first.
	 */
	public static function send_csv( $filename, array $data ) {
		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="' . $filename . '"' );

		$out = fopen( 'php://output', 'w' );
		fwrite( $out, "\xEF\xBB\xBF" ); // UTF-8 BOM so Excel reads names correctly.
		fputcsv( $out, array_merge( array_values( $data['columns'] ), array( __( 'Registered', 'bd-events' ) ) ) );
		foreach ( array_reverse( $data['rows'] ) as $row ) {
			$line = array();
			foreach ( array_keys( $data['columns'] ) as $key ) {
				// Uploads export as their download link (it asks the reader to log in).
				$line[] = isset( $row['_files'][ $key ] ) ? $row['_files'][ $key ] : self::cell( isset( $row[ $key ] ) ? $row[ $key ] : '' );
			}
			$line[] = $row['_registered'];
			fputcsv( $out, $line );
		}
		fclose( $out );
		exit;
	}

	/**
	 * Stop spreadsheet apps from treating registrant input as a formula.
	 */
	private static function cell( $value ) {
		$value = (string) $value;
		return ( '' !== $value && in_array( $value[0], array( '=', '+', '-', '@', "\t", "\r" ), true ) ) ? "'" . $value : $value;
	}
}

<?php
/**
 * CSV export of an event's registrants.
 */

defined( 'ABSPATH' ) || exit;

class BDE_Export {

	public static function init() {
		add_action( 'admin_post_bde_export', array( __CLASS__, 'export' ) );
	}

	public static function export() {
		$event_id = isset( $_GET['event'] ) ? absint( $_GET['event'] ) : 0;
		check_admin_referer( 'bde_export_' . $event_id );
		if ( ! bde_user_can_access_event( $event_id ) ) {
			wp_die( esc_html__( 'You are not assigned to this event.', 'bd-events' ), 403 );
		}

		$data     = bde_get_registrants( $event_id );
		$filename = sanitize_title( get_the_title( $event_id ) ) . '-registrants-' . wp_date( 'Y-m-d' ) . '.csv';

		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="' . $filename . '"' );

		$out = fopen( 'php://output', 'w' );
		fwrite( $out, "\xEF\xBB\xBF" ); // UTF-8 BOM so Excel reads names correctly.
		fputcsv( $out, array_merge( array_values( $data['columns'] ), array( __( 'Registered', 'bd-events' ) ) ) );
		foreach ( array_reverse( $data['rows'] ) as $row ) {
			$line = array();
			foreach ( array_keys( $data['columns'] ) as $key ) {
				$line[] = self::cell( isset( $row[ $key ] ) ? $row[ $key ] : '' );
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

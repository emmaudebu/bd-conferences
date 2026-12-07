<?php
/**
 * Activation: registrations table, organiser role, dashboard page, close-events cron.
 */

defined( 'ABSPATH' ) || exit;

class BDE_Install {

	public static function activate() {
		self::create_table();
		self::add_roles();
		self::create_dashboard_page();

		if ( ! wp_next_scheduled( 'bde_mark_closed_events' ) ) {
			wp_schedule_event( time(), 'hourly', 'bde_mark_closed_events' );
		}

		BDE_Events::register();
		flush_rewrite_rules();
	}

	public static function deactivate() {
		wp_clear_scheduled_hook( 'bde_mark_closed_events' );
		flush_rewrite_rules();
	}

	public static function maybe_upgrade() {
		if ( get_option( 'bde_db_version' ) !== BDE_DB_VERSION ) {
			self::create_table();
			self::add_roles();
		}
	}

	private static function create_table() {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$table   = bde_table();
		$charset = $wpdb->get_charset_collate();

		dbDelta(
			"CREATE TABLE $table (
				id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
				event_id BIGINT(20) UNSIGNED NOT NULL,
				form_id INT UNSIGNED NOT NULL,
				entry_id BIGINT(20) UNSIGNED NOT NULL,
				email VARCHAR(190) NOT NULL DEFAULT '',
				created_at DATETIME NOT NULL,
				PRIMARY KEY  (id),
				UNIQUE KEY entry_id (entry_id),
				KEY event_id (event_id)
			) $charset;"
		);

		update_option( 'bde_db_version', BDE_DB_VERSION );
	}

	private static function add_roles() {
		add_role(
			BDE_ROLE,
			__( 'Event Organiser', 'bd-events' ),
			array( 'read' => true )
		);
	}

	private static function create_dashboard_page() {
		$page_id = (int) get_option( 'bde_dashboard_page_id' );
		if ( $page_id && get_post( $page_id ) ) {
			return;
		}
		$page_id = wp_insert_post(
			array(
				'post_type'    => 'page',
				'post_status'  => 'publish',
				'post_title'   => __( 'Organiser Dashboard', 'bd-events' ),
				'post_name'    => 'organiser-dashboard',
				'post_content' => '[bd_organiser_dashboard]',
			)
		);
		if ( $page_id && ! is_wp_error( $page_id ) ) {
			update_option( 'bde_dashboard_page_id', $page_id );
		}
	}
}

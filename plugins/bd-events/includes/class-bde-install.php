<?php
/**
 * Activation and upgrades: database tables, organiser role, dashboard page and scheduled jobs.
 */

defined( 'ABSPATH' ) || exit;

class BDE_Install {

	public static function activate() {
		self::create_table();
		self::add_roles();
		self::create_dashboard_page();

		self::schedule();

		BDE_Events::register();
		flush_rewrite_rules();
	}

	public static function deactivate() {
		wp_clear_scheduled_hook( 'bde_mark_closed_events' );
		wp_clear_scheduled_hook( 'bde_send_queue' );
		flush_rewrite_rules();
	}

	public static function maybe_upgrade() {
		if ( get_option( 'bde_db_version' ) !== BDE_DB_VERSION ) {
			self::create_table();
			self::add_roles();
		}
		self::schedule();
	}

	/**
	 * Hourly: close ended events. Every minute: send the next batch of queued emails.
	 */
	public static function schedule() {
		if ( ! wp_next_scheduled( 'bde_mark_closed_events' ) ) {
			wp_schedule_event( time(), 'hourly', 'bde_mark_closed_events' );
		}
		if ( ! wp_next_scheduled( 'bde_send_queue' ) ) {
			wp_schedule_event( time() + 60, 'bde_minute', 'bde_send_queue' );
		}
	}

	private static function create_table() {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$charset = $wpdb->get_charset_collate();

		// Kept so the Fluent Forms importer can read the old links.
		$table = bde_table();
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

		$entries = bde_entries_table();
		dbDelta(
			"CREATE TABLE $entries (
				id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
				event_id BIGINT(20) UNSIGNED NOT NULL DEFAULT 0,
				form_id BIGINT(20) UNSIGNED NOT NULL DEFAULT 0,
				email VARCHAR(190) NOT NULL DEFAULT '',
				first_name VARCHAR(100) NOT NULL DEFAULT '',
				last_name VARCHAR(100) NOT NULL DEFAULT '',
				data LONGTEXT NOT NULL,
				status VARCHAR(20) NOT NULL DEFAULT 'new',
				source_url VARCHAR(255) NOT NULL DEFAULT '',
				ip_hash VARCHAR(64) NOT NULL DEFAULT '',
				legacy_id BIGINT(20) UNSIGNED NOT NULL DEFAULT 0,
				created_at DATETIME NOT NULL,
				PRIMARY KEY  (id),
				KEY event_id (event_id),
				KEY form_id (form_id),
				KEY email (email),
				KEY legacy_id (legacy_id)
			) $charset;"
		);

		$contacts = bde_contacts_table();
		dbDelta(
			"CREATE TABLE $contacts (
				id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
				email VARCHAR(190) NOT NULL,
				first_name VARCHAR(100) NOT NULL DEFAULT '',
				last_name VARCHAR(100) NOT NULL DEFAULT '',
				phone VARCHAR(40) NOT NULL DEFAULT '',
				company VARCHAR(190) NOT NULL DEFAULT '',
				status VARCHAR(20) NOT NULL DEFAULT 'subscribed',
				newsletter TINYINT(1) NOT NULL DEFAULT 0,
				source VARCHAR(40) NOT NULL DEFAULT '',
				token CHAR(32) NOT NULL DEFAULT '',
				created_at DATETIME NOT NULL,
				updated_at DATETIME NOT NULL,
				unsubscribed_at DATETIME NULL DEFAULT NULL,
				PRIMARY KEY  (id),
				UNIQUE KEY email (email),
				KEY status (status)
			) $charset;"
		);

		$campaigns = bde_campaigns_table();
		dbDelta(
			"CREATE TABLE $campaigns (
				id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
				event_id BIGINT(20) UNSIGNED NOT NULL DEFAULT 0,
				audience VARCHAR(20) NOT NULL DEFAULT 'event',
				subject VARCHAR(255) NOT NULL DEFAULT '',
				body LONGTEXT NOT NULL,
				format VARCHAR(10) NOT NULL DEFAULT 'visual',
				status VARCHAR(20) NOT NULL DEFAULT 'queued',
				total INT UNSIGNED NOT NULL DEFAULT 0,
				sent INT UNSIGNED NOT NULL DEFAULT 0,
				failed INT UNSIGNED NOT NULL DEFAULT 0,
				created_by BIGINT(20) UNSIGNED NOT NULL DEFAULT 0,
				legacy_ref VARCHAR(40) NOT NULL DEFAULT '',
				created_at DATETIME NOT NULL,
				finished_at DATETIME NULL DEFAULT NULL,
				PRIMARY KEY  (id),
				KEY event_id (event_id),
				KEY status (status)
			) $charset;"
		);

		$recipients = bde_recipients_table();
		dbDelta(
			"CREATE TABLE $recipients (
				id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
				campaign_id BIGINT(20) UNSIGNED NOT NULL,
				contact_id BIGINT(20) UNSIGNED NOT NULL DEFAULT 0,
				email VARCHAR(190) NOT NULL,
				status VARCHAR(10) NOT NULL DEFAULT 'pending',
				attempts TINYINT UNSIGNED NOT NULL DEFAULT 0,
				error VARCHAR(255) NOT NULL DEFAULT '',
				sent_at DATETIME NULL DEFAULT NULL,
				PRIMARY KEY  (id),
				UNIQUE KEY campaign_email (campaign_id,email),
				KEY status (status),
				KEY sent_at (sent_at)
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

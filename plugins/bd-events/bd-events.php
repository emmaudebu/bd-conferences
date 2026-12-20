<?php
/**
 * Plugin Name:       BD Events
 * Description:       Event manager for BusinessDay Conferences: events with built-in registration forms, automatic closing, organiser dashboard, CSV export, contacts and email campaigns. Developed by <a href="https://www.linkedin.com/in/ifeanyiudebu/">Ifeanyi Chukwu</a>.
 * Version:           1.13.0
 * Requires at least: 6.2
 * Requires PHP:      7.4
 * Author:            Ifeanyi Chukwu
 * Author URI:        https://www.linkedin.com/in/ifeanyiudebu/
 * Text Domain:       bd-events
 */

defined( 'ABSPATH' ) || exit;

define( 'BDE_VERSION', '1.13.0' );
define( 'BDE_DB_VERSION', '2' );
define( 'BDE_FILE', __FILE__ );
define( 'BDE_DIR', plugin_dir_path( __FILE__ ) );
define( 'BDE_URL', plugin_dir_url( __FILE__ ) );

require_once BDE_DIR . 'includes/helpers.php';
require_once BDE_DIR . 'includes/class-bde-install.php';
require_once BDE_DIR . 'includes/class-bde-events.php';
require_once BDE_DIR . 'includes/class-bde-forms.php';
require_once BDE_DIR . 'includes/class-bde-turnstile.php';
require_once BDE_DIR . 'includes/class-bde-form-style.php';
require_once BDE_DIR . 'includes/class-bde-form-builder.php';
require_once BDE_DIR . 'includes/class-bde-contacts.php';
require_once BDE_DIR . 'includes/class-bde-mail-queue.php';
require_once BDE_DIR . 'includes/class-bde-mailing-admin.php';
require_once BDE_DIR . 'includes/class-bde-migrate.php';
require_once BDE_DIR . 'includes/class-bde-organisers.php';
require_once BDE_DIR . 'includes/class-bde-dashboard.php';
require_once BDE_DIR . 'includes/class-bde-export.php';
require_once BDE_DIR . 'includes/class-bde-mailer.php';
require_once BDE_DIR . 'includes/class-bde-importer.php';
require_once BDE_DIR . 'includes/class-bde-editor.php';
require_once BDE_DIR . 'includes/class-bde-speakers.php';
require_once BDE_DIR . 'includes/class-bde-admin-ui.php';
require_once BDE_DIR . 'includes/class-bde-confirmations.php';
require_once BDE_DIR . 'includes/class-bde-email-editor.php';
require_once BDE_DIR . 'includes/class-bde-galleries.php';
require_once BDE_DIR . 'includes/class-bde-insights.php';

// The mail queue runs every minute.
add_filter(
	'cron_schedules',
	function ( $schedules ) {
		$schedules['bde_minute'] = array(
			'interval' => MINUTE_IN_SECONDS,
			'display'  => __( 'Every minute', 'bd-events' ),
		);
		return $schedules;
	}
);

register_activation_hook( __FILE__, array( 'BDE_Install', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'BDE_Install', 'deactivate' ) );

add_action(
	'plugins_loaded',
	function () {
		BDE_Install::maybe_upgrade();
		BDE_Events::init();
		BDE_Forms::init();
		BDE_Turnstile::init();
		BDE_Form_Style::init();
		BDE_Form_Builder::init();
		BDE_Contacts::init();
		BDE_Mail_Queue::init();
		BDE_Mailing_Admin::init();
		BDE_Organisers::init();
		BDE_Dashboard::init();
		BDE_Export::init();
		BDE_Mailer::init();
		BDE_Importer::init();
		BDE_Editor::init();
		BDE_Speakers::init();
		BDE_Admin_UI::init();
		BDE_Confirmations::init();
		BDE_Galleries::init();
	}
);

<?php
/**
 * Plugin Name:       BD Events
 * Description:       Event manager for BusinessDay Conferences: events with Fluent Forms registration, automatic closing, organiser dashboard, CSV export and FluentCRM email blasts.
 * Version:           1.2.1
 * Requires at least: 6.2
 * Requires PHP:      7.4
 * Author:            BusinessDay Conferences
 * Text Domain:       bd-events
 */

defined( 'ABSPATH' ) || exit;

define( 'BDE_VERSION', '1.2.1' );
define( 'BDE_DB_VERSION', '1' );
define( 'BDE_FILE', __FILE__ );
define( 'BDE_DIR', plugin_dir_path( __FILE__ ) );
define( 'BDE_URL', plugin_dir_url( __FILE__ ) );

require_once BDE_DIR . 'includes/helpers.php';
require_once BDE_DIR . 'includes/class-bde-install.php';
require_once BDE_DIR . 'includes/class-bde-events.php';
require_once BDE_DIR . 'includes/class-bde-registrations.php';
require_once BDE_DIR . 'includes/class-bde-crm.php';
require_once BDE_DIR . 'includes/class-bde-organisers.php';
require_once BDE_DIR . 'includes/class-bde-dashboard.php';
require_once BDE_DIR . 'includes/class-bde-export.php';
require_once BDE_DIR . 'includes/class-bde-mailer.php';
require_once BDE_DIR . 'includes/class-bde-importer.php';
require_once BDE_DIR . 'includes/class-bde-editor.php';
require_once BDE_DIR . 'includes/class-bde-speakers.php';
require_once BDE_DIR . 'includes/class-bde-admin-ui.php';
require_once BDE_DIR . 'includes/class-bde-confirmations.php';

register_activation_hook( __FILE__, array( 'BDE_Install', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'BDE_Install', 'deactivate' ) );

add_action(
	'plugins_loaded',
	function () {
		BDE_Install::maybe_upgrade();
		BDE_Events::init();
		BDE_Registrations::init();
		BDE_Organisers::init();
		BDE_Dashboard::init();
		BDE_Export::init();
		BDE_Mailer::init();
		BDE_Importer::init();
		BDE_Editor::init();
		BDE_Speakers::init();
		BDE_Admin_UI::init();
		BDE_Confirmations::init();
	}
);

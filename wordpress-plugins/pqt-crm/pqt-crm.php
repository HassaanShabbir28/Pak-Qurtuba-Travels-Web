<?php
/**
 * Plugin Name: Pak Qurtuba CRM
 * Description: Private lead and customer management for Pak Qurtuba Travels. Dashboards live at /crm/, separate from the public website and from wp-admin.
 * Version: 0.5.0
 * Author: Pak Qurtuba Travels
 * Requires PHP: 7.4
 * Text Domain: pqt-crm
 *
 * CRM accounts and sign-in are separate from WordPress users: a WordPress login gives no CRM access
 * and a CRM login gives no WordPress access (see includes/accounts.php).
 *
 * The public website never loads any of this code: everything runs only on /crm/ requests,
 * on login, and in admin. If this plugin is switched off, the website keeps working.
 */

defined('ABSPATH') || exit;

define('PQT_CRM_VERSION', '0.5.0');
define('PQT_CRM_DIR', plugin_dir_path(__FILE__));
define('PQT_CRM_URL', plugin_dir_url(__FILE__));
define('PQT_CRM_SLUG', 'crm'); // dashboards are served at /crm/

require_once PQT_CRM_DIR . 'includes/helpers.php';
require_once PQT_CRM_DIR . 'includes/accounts.php';
require_once PQT_CRM_DIR . 'includes/roles.php';
require_once PQT_CRM_DIR . 'includes/session.php';
require_once PQT_CRM_DIR . 'includes/tokens.php';
require_once PQT_CRM_DIR . 'includes/activity.php';
require_once PQT_CRM_DIR . 'includes/team.php';
require_once PQT_CRM_DIR . 'includes/self.php';
require_once PQT_CRM_DIR . 'includes/settings.php';
require_once PQT_CRM_DIR . 'includes/leads.php';
require_once PQT_CRM_DIR . 'includes/lead-actions.php';
require_once PQT_CRM_DIR . 'includes/router.php';
require_once PQT_CRM_DIR . 'includes/cli.php';

register_activation_hook(__FILE__, function () {
	pqt_crm_install_tables();
	pqt_crm_install_lead_tables();
	pqt_crm_add_rewrites();
	flush_rewrite_rules();
	update_option('pqt_crm_version', PQT_CRM_VERSION);
});

register_deactivation_hook(__FILE__, function () {
	flush_rewrite_rules(); // roles and data are kept, so switching it back on loses nothing
});

// Upgrades: re-run installers when the plugin version changes (copying a new folder to live is enough).
add_action('init', function () {
	if (get_option('pqt_crm_version') !== PQT_CRM_VERSION) {
		pqt_crm_install_tables();
		pqt_crm_install_lead_tables();
		pqt_crm_add_rewrites();
		flush_rewrite_rules();
		update_option('pqt_crm_version', PQT_CRM_VERSION);
	}
}, 20);

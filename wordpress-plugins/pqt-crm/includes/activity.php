<?php
/**
 * Activity log: who did what, and when. Used for security (logins) and, from Step 2, for leads.
 *
 * @package PqtCrm
 */

defined('ABSPATH') || exit;

function pqt_crm_table($name) {
	global $wpdb;
	return $wpdb->prefix . 'pqt_' . $name;
}

function pqt_crm_install_tables() {
	global $wpdb;
	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	$charset = $wpdb->get_charset_collate();
	dbDelta('CREATE TABLE ' . pqt_crm_table('activity') . " (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		user_id bigint(20) unsigned NOT NULL DEFAULT 0,
		action varchar(60) NOT NULL,
		object_type varchar(40) NOT NULL DEFAULT '',
		object_id bigint(20) unsigned NOT NULL DEFAULT 0,
		details text NULL,
		ip varchar(64) NOT NULL DEFAULT '',
		created_at datetime NOT NULL,
		PRIMARY KEY  (id),
		KEY user_id (user_id),
		KEY action (action),
		KEY created_at (created_at)
	) $charset;");
}

/** Record an action. Details are short plain text, never passwords. */
function pqt_crm_log($action, $details = '', $object_type = '', $object_id = 0, $user_id = null) {
	global $wpdb;
	$wpdb->insert(pqt_crm_table('activity'), [
		'user_id'     => $user_id === null ? get_current_user_id() : (int) $user_id,
		'action'      => substr($action, 0, 60),
		'object_type' => substr($object_type, 0, 40),
		'object_id'   => (int) $object_id,
		'details'     => wp_strip_all_tags((string) $details),
		'ip'          => pqt_crm_ip(),
		'created_at'  => current_time('mysql', true),
	]);
}

/** Latest activity rows, optionally for one user. */
function pqt_crm_recent_activity($limit = 8, $user_id = 0) {
	global $wpdb;
	$t = pqt_crm_table('activity');
	if ($user_id) return $wpdb->get_results($wpdb->prepare("SELECT * FROM $t WHERE user_id = %d ORDER BY id DESC LIMIT %d", $user_id, $limit));
	return $wpdb->get_results($wpdb->prepare("SELECT * FROM $t ORDER BY id DESC LIMIT %d", $limit));
}

/** Plain-English wording for log actions. */
function pqt_crm_activity_text($row) {
	$who = $row->user_id ? (get_userdata($row->user_id)->display_name ?? 'Deleted user') : 'Someone';
	$map = [
		'login'          => '%s signed in',
		'logout'         => '%s signed out',
		'login_failed'   => 'Failed sign-in attempt',
		'login_locked'   => 'Sign-in locked after repeated failures',
		'team_add'       => '%s added a team member',
		'team_role'      => '%s changed a role',
		'team_disable'   => '%s deactivated an account',
		'team_enable'    => '%s reactivated an account',
		'team_edit'      => '%s edited account details',
		'team_password'  => '%s set a new password',
		'team_trash'     => '%s moved an account to the Bin',
		'team_restore'   => '%s restored an account from the Bin',
		'team_purge'     => '%s deleted an account permanently',
		'password_request' => '%s asked for a new password',
		'view_as_start'  => '%s viewed a team member dashboard',
		'self_photo'     => '%s changed their profile photo',
		'self_password'  => '%s changed their own password',
		'view_as_end'    => '%s closed a team member dashboard',
	];
	$text = sprintf($map[$row->action] ?? ('%s: ' . $row->action), $who);
	return $row->details ? $text . ' · ' . $row->details : $text;
}

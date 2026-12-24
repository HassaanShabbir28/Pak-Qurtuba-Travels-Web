<?php
/**
 * Team accounts: add members, change roles, deactivate and reactivate.
 * Only users with pqt_manage_team can do any of this; every change is logged.
 *
 * New members choose their own password from an email link. Nobody else ever sees it.
 *
 * @package PqtCrm
 */

defined('ABSPATH') || exit;

/** All users with a CRM role (including WordPress Administrators). */
function pqt_crm_team_members() {
	$users = get_users(['role__in' => array_merge(['administrator'], array_keys(pqt_crm_roles())), 'orderby' => 'display_name']);
	return $users;
}

/**
 * Handle a POSTed team action. Returns [type, message] for the notice shown on the page.
 */
function pqt_crm_handle_team_action() {
	if (!current_user_can('pqt_manage_team')) return ['error', 'You do not have permission to manage the team.'];
	if (!isset($_POST['pqt_team_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['pqt_team_nonce'])), 'pqt_crm_team')) {
		return ['error', 'Your session expired. Please try again.'];
	}
	$do    = sanitize_key($_POST['do'] ?? '');
	$roles = pqt_crm_assignable_roles();

	if ($do === 'add') {
		$name  = sanitize_text_field(wp_unslash($_POST['name'] ?? ''));
		$email = sanitize_email(wp_unslash($_POST['email'] ?? ''));
		$role  = sanitize_key($_POST['role'] ?? '');
		if ($name === '' || !is_email($email)) return ['error', 'Please enter a name and a valid email address.'];
		if (!isset($roles[$role])) return ['error', 'Please choose a role.'];
		if (email_exists($email)) return ['error', 'An account with this email already exists.'];

		$base  = sanitize_user(strtolower(strtok($email, '@')), true) ?: 'member';
		$login = $base;
		for ($i = 2; username_exists($login); $i++) $login = $base . $i;

		$parts = preg_split('/\s+/', $name, 2);
		$id = wp_insert_user([
			'user_login'   => $login,
			'user_email'   => $email,
			'user_pass'    => wp_generate_password(32, true, true), // replaced by the member from the email link
			'display_name' => $name,
			'first_name'   => $parts[0] ?? '',
			'last_name'    => $parts[1] ?? '',
			'role'         => $role,
		]);
		if (is_wp_error($id)) return ['error', $id->get_error_message()];
		update_user_meta($id, 'show_admin_bar_front', 'false');
		wp_new_user_notification($id, null, 'user'); // email with a link to set their own password
		pqt_crm_log('team_add', $name . ' as ' . $roles[$role][0], 'user', $id);
		return ['success', $name . ' was added as ' . $roles[$role][0] . '. They will get an email to set their password.'];
	}

	$id   = absint($_POST['user_id'] ?? 0);
	$user = $id ? get_userdata($id) : null;
	if (!$user) return ['error', 'That team member was not found.'];
	if (!pqt_crm_can_edit_member($user)) return ['error', 'You cannot change this account. Only the Supervisor can change CRM Admins.'];

	if ($do === 'role') {
		$role = sanitize_key($_POST['role'] ?? '');
		if (!isset($roles[$role])) return ['error', 'Please choose a role.'];
		$user->set_role($role);
		pqt_crm_log('team_role', $user->display_name . ' is now ' . $roles[$role][0], 'user', $id);
		return ['success', $user->display_name . ' is now ' . $roles[$role][0] . '.'];
	}
	if ($do === 'disable') {
		update_user_meta($id, 'pqt_disabled', 1);
		WP_Session_Tokens::get_instance($id)->destroy_all(); // signs them out everywhere at once
		pqt_crm_log('team_disable', $user->display_name, 'user', $id);
		return ['success', $user->display_name . ' was deactivated and signed out of every device.'];
	}
	if ($do === 'enable') {
		delete_user_meta($id, 'pqt_disabled');
		pqt_crm_log('team_enable', $user->display_name, 'user', $id);
		return ['success', $user->display_name . ' can sign in again.'];
	}
	return ['error', 'Unknown action.'];
}

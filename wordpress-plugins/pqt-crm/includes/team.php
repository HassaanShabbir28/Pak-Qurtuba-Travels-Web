<?php
/**
 * Team accounts: add, edit, set or reset passwords, roles, deactivate, Bin.
 *
 * - The CRM Supervisor manages everyone except themselves, and is the only one who creates Admins.
 * - Admins manage Managers, Team Members and Operators. They cannot touch the Supervisor or other Admins.
 * - Nobody can read an existing password. A manager of the account can only set a new one, or email
 *   the person a single-use reset link.
 * - Deleting moves an account to the Bin first. It can be restored, or deleted for good.
 *
 * @package PqtCrm
 */

defined('ABSPATH') || exit;

/** Accounts the actor may see in the Team list (or the Bin). */
function pqt_crm_team_members($bin = false) {
	$list = pqt_crm_accounts($bin ? ['deleted'] : ['active', 'disabled']);
	return array_values(array_filter($list, fn($a) => $bin ? pqt_crm_can_manage($a) : pqt_crm_can_see_member($a)));
}

/** Password reset requests made with "Forgot password?" that this actor can act on. */
function pqt_crm_password_requests() {
	global $wpdb;
	$ids = $wpdb->get_col($wpdb->prepare('SELECT DISTINCT subject_id FROM ' . pqt_crm_table('activity') . ' WHERE action = %s AND created_at > %s AND subject_id > 0', 'password_request', gmdate('Y-m-d H:i:s', time() - DAY_IN_SECONDS)));
	$out = [];
	foreach ($ids as $id) {
		$a = pqt_crm_account($id);
		if ($a && $a->status === 'active' && pqt_crm_can_manage($a) && (!$a->pass_changed_at || $a->pass_changed_at < gmdate('Y-m-d H:i:s', time() - DAY_IN_SECONDS))) $out[] = $a;
	}
	return $out;
}

function pqt_crm_status_label($a) {
	if ($a->status === 'deleted') return 'In Bin';
	if ($a->status === 'disabled') return 'Deactivated';
	if (!pqt_crm_has_password($a)) return 'Invitation pending';
	return 'Active';
}

/**
 * Handle a POSTed team action. Returns [type, message].
 */
function pqt_crm_handle_team_action() {
	if (!pqt_crm_can('pqt_manage_team')) return ['error', 'You do not have permission to manage the team.'];
	if (!pqt_crm_csrf_ok('team')) return ['error', 'Your session expired. Please try again.'];
	$me    = pqt_crm_me();
	$do    = sanitize_key($_POST['do'] ?? '');
	$roles = pqt_crm_assignable_roles();

	if ($do === 'add') {
		$name  = sanitize_text_field(wp_unslash($_POST['name'] ?? ''));
		$email = pqt_crm_normal_email(sanitize_email(wp_unslash($_POST['email'] ?? '')));
		$login = pqt_crm_normal_username(sanitize_text_field(wp_unslash($_POST['username'] ?? '')));
		$role  = sanitize_key($_POST['role'] ?? '');
		$pw    = (string) wp_unslash($_POST['password'] ?? '');
		if ($name === '' || !is_email($email)) return ['error', 'Please enter a name and a valid email address.'];
		if (!preg_match('/^[a-z0-9._-]{3,40}$/', $login)) return ['error', 'Usernames are 3 to 40 letters, numbers, dots, dashes or underscores.'];
		if (pqt_crm_username_taken($login)) return ['error', 'That username is already taken.'];
		if (pqt_crm_email_taken($email)) return ['error', 'An account with this email already exists.'];
		if (!isset($roles[$role])) return ['error', 'Please choose a role you are allowed to give.'];
		if ($pw !== '' && ($e = pqt_crm_password_problem($pw, (object) ['username' => $login, 'email' => $email]))) return ['error', $e];

		$id = pqt_crm_create_account(['username' => $login, 'email' => $email, 'display_name' => $name, 'role' => $role, 'password' => $pw, 'created_by' => $me->id]);
		if (!is_int($id)) return ['error', $id];
		$photo = pqt_crm_save_avatar($id);
		$a = pqt_crm_account($id);
		pqt_crm_log('team_add', $name . ' as ' . $roles[$role][0], $id);
		if ($pw === '') {
			$sent = pqt_crm_send_setup($a, $me->id);
			pqt_crm_log('team_invite', $name, $id);
			return [$sent ? 'success' : 'error', $sent
				? $name . ' was added as ' . $roles[$role][0] . '. An invitation was emailed to ' . $email . ' so they can choose their own password (valid 72 hours).'
				: $name . ' was added, but the invitation email could not be sent. Open them and set a password instead, or press Resend invitation later.'];
		}
		return ['success', $name . ' was added as ' . $roles[$role][0] . '. Give them the password you typed privately (in person or a direct message). It cannot be shown again.' . ($photo ? ' Photo not saved: ' . $photo : '')];
	}

	$id = absint($_POST['user_id'] ?? 0);
	$a  = pqt_crm_account($id);
	if (!$a) return ['error', 'That team member was not found.'];
	if (!pqt_crm_can_manage($a)) return ['error', 'You cannot change this account.'];

	switch ($do) {
		case 'mfa_off':
			if (!pqt_crm_mfa_on($a)) return ['error', 'Two-step sign-in is already off for this account.'];
			pqt_crm_mfa_disable($id);
			pqt_crm_log('team_mfa_off', '', $id);
			return ['success', 'Two-step sign-in was switched off. They can sign in with the password and set it up again.'];
		case 'details':
			$name  = sanitize_text_field(wp_unslash($_POST['name'] ?? ''));
			$email = pqt_crm_normal_email(sanitize_email(wp_unslash($_POST['email'] ?? '')));
			if ($name === '' || !is_email($email)) return ['error', 'Please enter a name and a valid email address.'];
			if (pqt_crm_email_taken($email, $id)) return ['error', 'Another account already uses this email.'];
			pqt_crm_update_account($id, ['display_name' => $name, 'email' => $email]);
			if ($email !== $a->email) pqt_crm_tokens_cancel($id, ['reset', 'setup', 'email']);
			if (!empty($_POST['remove_avatar'])) pqt_crm_remove_avatar($id);
			$photo = pqt_crm_save_avatar($id);
			pqt_crm_log('team_edit', $name . ($email !== $a->email ? ' (email changed)' : ''), $id);
			return [$photo ? 'error' : 'success', $photo ? 'Details saved, but the photo was not: ' . $photo : 'Details saved.'];

		case 'password':
			$pw = (string) wp_unslash($_POST['password'] ?? '');
			if ($e = pqt_crm_password_problem($pw, $a)) return ['error', $e];
			pqt_crm_set_password($id, $pw);
			pqt_crm_log('team_password', $a->display_name, $id);
			return ['success', 'New password set for ' . $a->display_name . '. They were signed out of every device. Give them the password you typed privately.'];

		case 'reset_link':
			$fn = pqt_crm_has_password($a) ? 'pqt_crm_send_reset' : 'pqt_crm_send_setup';
			$sent = $fn($a, $me->id);
			pqt_crm_log(pqt_crm_has_password($a) ? 'team_reset_link' : 'team_invite', $a->display_name, $id);
			return [$sent ? 'success' : 'error', $sent ? 'A single-use link was emailed to ' . $a->email . '.' : 'The email could not be sent. You can set a new password instead.'];

		case 'role':
			$role = sanitize_key($_POST['role'] ?? '');
			if (!isset($roles[$role])) return ['error', 'Please choose a role you are allowed to give.'];
			if ($role === $a->role) return ['success', 'No change.'];
			pqt_crm_update_account($id, ['role' => $role]);
			pqt_crm_revoke_sessions($id); // permissions changed: sign in again
			pqt_crm_log('team_role', $a->display_name . ' is now ' . $roles[$role][0], $id);
			return ['success', $a->display_name . ' is now ' . $roles[$role][0] . '. They were signed out so the new permissions apply at once.'];

		case 'disable':
			pqt_crm_update_account($id, ['status' => 'disabled']);
			pqt_crm_revoke_sessions($id);
			pqt_crm_tokens_cancel($id, ['reset', 'setup', 'email', 'transfer']);
			pqt_crm_log('team_disable', $a->display_name, $id);
			$moved = pqt_crm_hand_back_leads($id);
			return ['success', $a->display_name . ' was deactivated and signed out of every device.' . ($moved ? ' Their ' . $moved . ' open lead' . ($moved === 1 ? ' was' : 's were') . ' moved to an Admin.' : '')];

		case 'enable':
			if ($a->status !== 'disabled') return ['error', 'This account is not deactivated.'];
			pqt_crm_update_account($id, ['status' => 'active']);
			pqt_crm_log('team_enable', $a->display_name, $id);
			return ['success', $a->display_name . ' can sign in again.'];

		case 'trash':
			pqt_crm_update_account($id, ['status' => 'deleted', 'deleted_at' => pqt_crm_now()]);
			pqt_crm_revoke_sessions($id);
			pqt_crm_tokens_cancel($id, ['reset', 'setup', 'email', 'transfer']);
			pqt_crm_log('team_trash', $a->display_name, $id);
			$moved = pqt_crm_hand_back_leads($id);
			return ['success', $a->display_name . ' was moved to the Bin. You can restore them from the Bin.' . ($moved ? ' Their ' . $moved . ' open lead' . ($moved === 1 ? ' was' : 's were') . ' moved to an Admin.' : '')];

		case 'restore':
			if ($a->status !== 'deleted') return ['error', 'This account is not in the Bin.'];
			pqt_crm_update_account($id, ['status' => 'disabled', 'deleted_at' => null]);
			pqt_crm_log('team_restore', $a->display_name . ' (deactivated until reactivated)', $id);
			return ['success', $a->display_name . ' was restored. They stay deactivated until you press Reactivate.'];

		case 'purge':
			if ($a->status !== 'deleted') return ['error', 'Move the account to the Bin first.'];
			global $wpdb;
			pqt_crm_remove_avatar($id);
			$wpdb->delete(pqt_crm_table('crm_sessions'), ['account_id' => $id]);
			$wpdb->delete(pqt_crm_table('crm_tokens'), ['account_id' => $id]);
			// Keep their history readable: the activity rows keep the name recorded at the time.
			$wpdb->update(pqt_crm_table('activity'), ['actor_name' => $a->display_name], ['user_id' => $id, 'actor_name' => '']);
			$wpdb->delete(pqt_crm_table('crm_accounts'), ['id' => $id]);
			pqt_crm_account(1, 'flush');
			pqt_crm_log('team_purge', $a->display_name . ' (@' . $a->username . ')');
			return ['success', $a->display_name . ' was deleted permanently. Their past activity stays in the log.'];
	}
	return ['error', 'Unknown action.'];
}

/* ---------- forgotten password: an emailed single-use link ---------- */

/** Handle the public "forgot password" form. Always gives the same answer, so it reveals nothing. */
function pqt_crm_handle_password_request() {
	if (!pqt_crm_form_token_ok('forgot')) return ['error', 'Your session expired. Please try again.'];
	$who = sanitize_text_field(wp_unslash($_POST['who'] ?? ''));
	$ip  = pqt_crm_ip();
	if ($who !== '' && !pqt_crm_limited('forgotip', $ip, 5)) {
		pqt_crm_limit_hit('forgotip', $ip, 60);
		$a = pqt_crm_account_by_login($who);
		if ($a && $a->status === 'active' && !pqt_crm_limited('forgotacct', (string) $a->id, 3)) {
			pqt_crm_limit_hit('forgotacct', (string) $a->id, 60);
			$fn = pqt_crm_has_password($a) ? 'pqt_crm_send_reset' : 'pqt_crm_send_setup';
			$sent = $fn($a);
			pqt_crm_log('password_request', $sent ? 'Link emailed' : 'Email could not be sent', $a->id, 0);
		}
	}
	return ['success', 'If that account exists and is active, we have emailed a link to choose a new password. It works once and expires in 1 hour. Nothing arrived? Check spam, or ask your admin.'];
}

/** The emailed link page: choose a password (reset or first setup). Returns [type, message, done]. */
function pqt_crm_handle_reset($tok) {
	$r = pqt_crm_reset_attempt($tok);
	if ($r[0] === 'error') pqt_crm_log('password_set_failed', $r[1], (int) $tok->account_id, 0);
	return $r;
}

function pqt_crm_reset_attempt($tok) {
	if (!pqt_crm_form_token_ok('reset')) return ['error', 'This page was open too long. Please press Save password again.', false];
	$pw  = (string) wp_unslash($_POST['password'] ?? '');
	$pw2 = (string) wp_unslash($_POST['password2'] ?? '');
	$a   = pqt_crm_account($tok->account_id);
	if (!$a || $a->status !== 'active') return ['error', 'This account is not active. Please ask your admin.', false];
	if ($pw !== $pw2) return ['error', 'The two passwords do not match.', false];
	if ($e = pqt_crm_password_problem($pw, $a)) return ['error', $e, false];
	if (!pqt_crm_token_use($tok->id)) return ['error', 'This link was already used. Please ask for a new one.', false];
	pqt_crm_set_password($a->id, $pw);
	pqt_crm_log($tok->type === 'setup' ? 'account_setup' : 'password_reset', '', $a->id, (int) $a->id, $a->display_name);
	return ['success', 'Your password is saved. You were signed out of other devices. Please sign in.', true];
}

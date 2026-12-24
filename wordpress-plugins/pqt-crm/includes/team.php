<?php
/**
 * Team accounts.
 *
 * - The CRM Supervisor (website administrator) manages everyone, including Admins.
 * - Admins manage staff (Manager, Team Member, Auto Leads Operator) but never the Supervisor,
 *   and cannot see the Supervisor in their lists.
 * - Whoever creates an account sets its username and password. Passwords are stored hashed by
 *   WordPress, so nobody can read an existing password; it can only be replaced with a new one.
 * - Deleting moves an account to the Bin first (it cannot sign in). It can be restored, or
 *   deleted for good from the Bin.
 *
 * @package PqtCrm
 */

defined('ABSPATH') || exit;

function pqt_crm_is_supervisor($user = null) {
	return pqt_crm_user_role($user) === 'pqt_super';
}

/** CRM accounts the current user may see. $bin = true lists the Bin instead. */
function pqt_crm_team_members($bin = false) {
	$roles = array_keys(pqt_crm_roles());
	if (pqt_crm_is_supervisor()) $roles[] = 'administrator';
	$users = get_users(['role__in' => $roles, 'orderby' => 'display_name']);
	return array_values(array_filter($users, fn($u) => (bool) get_user_meta($u->ID, 'pqt_deleted', true) === $bin));
}

/** Password reset requests waiting for an admin. */
function pqt_crm_password_requests() {
	return array_values(array_filter(pqt_crm_team_members(), fn($u) => get_user_meta($u->ID, 'pqt_pw_request', true) && pqt_crm_can_edit_member($u)));
}

/** Avatar: uploaded photo, or initials on a brand colour. */
function pqt_crm_avatar($user, $class = '') {
	$id = (int) get_user_meta($user->ID, 'pqt_avatar', true);
	$src = $id ? wp_get_attachment_image_url($id, 'thumbnail') : '';
	if ($src) return '<img class="avatar ' . esc_attr($class) . '" src="' . esc_url($src) . '" alt="" width="40" height="40" loading="lazy">';
	$palette = ['#033b8e', '#0b4bb0', '#12805c', '#b97c06', '#6b3fa0', '#c4232a'];
	$bg = $palette[$user->ID % count($palette)];
	return '<span class="avatar ' . esc_attr($class) . '" style="background:' . esc_attr($bg) . ';color:#fff">' . esc_html(pqt_crm_initials($user->display_name)) . '</span>';
}

/** Strong random password that is still easy to read out and type. */
function pqt_crm_generate_password() {
	$words = ['Kaaba', 'Madina', 'Safa', 'Marwa', 'Zamzam', 'Qurtuba', 'Falcon', 'Cedar', 'Harbor', 'Summit', 'Orbit', 'Meadow'];
	return $words[random_int(0, 11)] . '-' . $words[random_int(0, 11)] . '-' . random_int(1000, 9999) . '!' . wp_generate_password(4, false);
}

/** Password rules for passwords chosen by an admin. Returns an error or ''. */
function pqt_crm_password_problem($pw) {
	if (strlen($pw) < 10) return 'The password must be at least 10 characters.';
	if (!preg_match('/[A-Za-z]/', $pw) || !preg_match('/\d/', $pw)) return 'Use letters and numbers in the password.';
	return '';
}

/** Save an uploaded profile photo (JPG, PNG or WebP, up to 2 MB). Returns an error or ''. */
function pqt_crm_save_avatar($user_id) {
	if (empty($_FILES['avatar']['name'])) return '';
	$f = $_FILES['avatar'];
	if ($f['error'] !== UPLOAD_ERR_OK) return 'The photo could not be uploaded.';
	if ($f['size'] > 2 * MB_IN_BYTES) return 'The photo must be smaller than 2 MB.';
	$type = wp_check_filetype_and_ext($f['tmp_name'], $f['name'], ['jpg|jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp']);
	if (empty($type['type'])) return 'Please upload a JPG, PNG or WebP photo.';
	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/image.php';
	require_once ABSPATH . 'wp-admin/includes/media.php';
	$id = media_handle_upload('avatar', 0, ['post_title' => 'CRM profile photo']);
	if (is_wp_error($id)) return $id->get_error_message();
	$old = (int) get_user_meta($user_id, 'pqt_avatar', true);
	if ($old) wp_delete_attachment($old, true);
	update_user_meta($user_id, 'pqt_avatar', $id);
	return '';
}

/**
 * Handle a POSTed team action. Returns [type, message, extra] for the notice.
 * extra['password'] is shown once after a password is set, so the admin can pass it on.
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
		$login = sanitize_user(wp_unslash($_POST['username'] ?? ''), true);
		$role  = sanitize_key($_POST['role'] ?? '');
		$pw    = (string) wp_unslash($_POST['password'] ?? '');
		if ($name === '' || !is_email($email)) return ['error', 'Please enter a name and a valid email address.'];
		if ($login === '' || strlen($login) < 3) return ['error', 'Please choose a username of at least 3 letters or numbers.'];
		if (username_exists($login)) return ['error', 'That username is already taken.'];
		if (email_exists($email)) return ['error', 'An account with this email already exists.'];
		if (!isset($roles[$role])) return ['error', 'Please choose a role.'];
		if ($e = pqt_crm_password_problem($pw)) return ['error', $e];

		$parts = preg_split('/\s+/', $name, 2);
		$id = wp_insert_user([
			'user_login' => $login, 'user_email' => $email, 'user_pass' => $pw,
			'display_name' => $name, 'first_name' => $parts[0] ?? '', 'last_name' => $parts[1] ?? '', 'role' => $role,
		]);
		if (is_wp_error($id)) return ['error', $id->get_error_message()];
		update_user_meta($id, 'show_admin_bar_front', 'false');
		$photo = pqt_crm_save_avatar($id);
		pqt_crm_log('team_add', $name . ' as ' . $roles[$role][0], 'user', $id);
		return ['success', $name . ' was added as ' . $roles[$role][0] . '. Share the sign-in details below with them privately.' . ($photo ? ' Photo not saved: ' . $photo : ''),
			['username' => $login, 'password' => $pw, 'url' => pqt_crm_url('login')]];
	}

	$id   = absint($_POST['user_id'] ?? 0);
	$user = $id ? get_userdata($id) : null;
	if (!$user) return ['error', 'That team member was not found.'];
	if (!pqt_crm_can_edit_member($user)) return ['error', 'You cannot change this account.'];

	switch ($do) {
		case 'details':
			$name  = sanitize_text_field(wp_unslash($_POST['name'] ?? ''));
			$email = sanitize_email(wp_unslash($_POST['email'] ?? ''));
			if ($name === '' || !is_email($email)) return ['error', 'Please enter a name and a valid email address.'];
			$other = email_exists($email);
			if ($other && $other !== $id) return ['error', 'Another account already uses this email.'];
			$parts = preg_split('/\s+/', $name, 2);
			wp_update_user(['ID' => $id, 'display_name' => $name, 'first_name' => $parts[0] ?? '', 'last_name' => $parts[1] ?? '', 'user_email' => $email]);
			if (!empty($_POST['remove_avatar'])) {
				$old = (int) get_user_meta($id, 'pqt_avatar', true);
				if ($old) wp_delete_attachment($old, true);
				delete_user_meta($id, 'pqt_avatar');
			}
			$photo = pqt_crm_save_avatar($id);
			pqt_crm_log('team_edit', $name, 'user', $id);
			return [$photo ? 'error' : 'success', $photo ? 'Details saved, but the photo was not: ' . $photo : 'Details saved.'];

		case 'password':
			$pw = (string) wp_unslash($_POST['password'] ?? '');
			if ($e = pqt_crm_password_problem($pw)) return ['error', $e];
			wp_set_password($pw, $id); // also signs them out of every device
			delete_user_meta($id, 'pqt_pw_request');
			delete_transient('pqt_crm_fail_' . md5(strtolower($user->user_login) . '|' . pqt_crm_ip()));
			pqt_crm_log('team_password', $user->display_name, 'user', $id);
			return ['success', 'New password set for ' . $user->display_name . '. They have been signed out everywhere. Share the new details privately.',
				['username' => $user->user_login, 'password' => $pw, 'url' => pqt_crm_url('login')]];

		case 'role':
			$role = sanitize_key($_POST['role'] ?? '');
			if (!isset($roles[$role])) return ['error', 'Please choose a role.'];
			$user->set_role($role);
			pqt_crm_log('team_role', $user->display_name . ' is now ' . $roles[$role][0], 'user', $id);
			return ['success', $user->display_name . ' is now ' . $roles[$role][0] . '.'];

		case 'disable':
			update_user_meta($id, 'pqt_disabled', 1);
			WP_Session_Tokens::get_instance($id)->destroy_all();
			pqt_crm_log('team_disable', $user->display_name, 'user', $id);
			return ['success', $user->display_name . ' was deactivated and signed out of every device.'];

		case 'enable':
			delete_user_meta($id, 'pqt_disabled');
			pqt_crm_log('team_enable', $user->display_name, 'user', $id);
			return ['success', $user->display_name . ' can sign in again.'];

		case 'trash':
			update_user_meta($id, 'pqt_disabled', 1);
			update_user_meta($id, 'pqt_deleted', current_time('mysql', true));
			WP_Session_Tokens::get_instance($id)->destroy_all();
			pqt_crm_log('team_trash', $user->display_name, 'user', $id);
			return ['success', $user->display_name . ' was moved to the Bin. You can restore them from the Bin.'];

		case 'restore':
			delete_user_meta($id, 'pqt_deleted');
			pqt_crm_log('team_restore', $user->display_name . ' (still deactivated until you reactivate)', 'user', $id);
			return ['success', $user->display_name . ' was restored. They stay deactivated until you press Reactivate.'];

		case 'purge':
			if (!get_user_meta($id, 'pqt_deleted', true)) return ['error', 'Move the account to the Bin first.'];
			require_once ABSPATH . 'wp-admin/includes/user.php';
			$name = $user->display_name;
			$old = (int) get_user_meta($id, 'pqt_avatar', true);
			if ($old) wp_delete_attachment($old, true);
			wp_delete_user($id, get_current_user_id()); // anything they owned is kept and given to you
			pqt_crm_log('team_purge', $name);
			return ['success', $name . ' was deleted permanently.'];
	}
	return ['error', 'Unknown action.'];
}

/* ---------- forgotten password: a request to the admins, not an email link ---------- */

/** Handle the public "forgot password" form. Always gives the same answer, so it reveals nothing. */
function pqt_crm_handle_password_request() {
	if (!isset($_POST['pqt_forgot_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['pqt_forgot_nonce'])), 'pqt_crm_forgot')) {
		return ['error', 'Your session expired. Please try again.'];
	}
	$who  = sanitize_text_field(wp_unslash($_POST['who'] ?? ''));
	$key  = 'pqt_crm_pwreq_' . md5(pqt_crm_ip());
	$sent = (int) get_transient($key);
	if ($who !== '' && $sent < 5) {
		set_transient($key, $sent + 1, HOUR_IN_SECONDS);
		$user = is_email($who) ? get_user_by('email', $who) : get_user_by('login', $who);
		if ($user && pqt_crm_user_role($user) && !pqt_crm_is_supervisor($user) && !get_user_meta($user->ID, 'pqt_deleted', true)) {
			update_user_meta($user->ID, 'pqt_pw_request', current_time('mysql', true));
			pqt_crm_log('password_request', $user->display_name, 'user', $user->ID, $user->ID);
			// Tell the people who can reset it: the Supervisor(s), and Admins for staff accounts.
			$to = get_users(['role__in' => pqt_crm_user_role($user) === 'pqt_admin' ? ['administrator'] : ['administrator', 'pqt_admin'], 'fields' => ['user_email']]);
			$emails = array_filter(array_map(fn($u) => $u->user_email, $to));
			if ($emails) {
				wp_mail($emails, 'CRM password request: ' . $user->display_name,
					$user->display_name . ' (' . $user->user_login . ') asked for a new CRM password.' . "\n\n" .
					'Set a new one here: ' . add_query_arg('id', $user->ID, pqt_crm_url('member')) . "\n\n" .
					'If they did not ask for this, you can ignore it.');
			}
		}
	}
	return ['success', 'Request sent. Your admin will set a new password and share it with you. If it is urgent, call your admin.'];
}

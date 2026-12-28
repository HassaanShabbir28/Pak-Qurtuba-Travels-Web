<?php
/**
 * My account (always the signed-in person's own account): photo, password, email change with
 * verification, and, for the CRM Supervisor only, CRM ownership transfer.
 *
 * @package PqtCrm
 */

defined('ABSPATH') || exit;

function pqt_crm_handle_self_action() {
	if (!pqt_crm_csrf_ok('self')) return ['error', 'Your session expired. Please try again.'];
	$me = pqt_crm_me();
	$do = sanitize_key($_POST['do'] ?? '');

	if ($do === 'photo') {
		if (!empty($_POST['remove_avatar'])) {
			pqt_crm_remove_avatar($me->id);
			pqt_crm_log('self_photo', 'Removed photo', $me->id);
			return ['success', 'Your photo was removed.'];
		}
		if (empty($_FILES['avatar']['name'])) return ['error', 'Please choose a photo first.'];
		if ($e = pqt_crm_save_avatar($me->id)) return ['error', $e];
		pqt_crm_log('self_photo', 'New photo', $me->id);
		return ['success', 'Your photo was updated.'];
	}

	if ($do === 'name') {
		$name = sanitize_text_field(wp_unslash($_POST['name'] ?? ''));
		if ($name === '') return ['error', 'Please enter your name.'];
		pqt_crm_update_account($me->id, ['display_name' => $name]);
		pqt_crm_log('team_edit', 'Own name', $me->id);
		return ['success', 'Your name was saved.'];
	}

	if ($do === 'transfer_cancel') return pqt_crm_transfer_cancel($me);

	if ($do === 'mfa_enable') { // finishes a setup that was started with the password
		if (pqt_crm_mfa_on($me) || !$me->mfa_secret) return ['error', 'Please start the setup again.'];
		$r = pqt_crm_mfa_confirm($me, (string) wp_unslash($_POST['code'] ?? ''));
		if (!is_array($r)) return ['error', $r];
		set_transient('pqt_crm_mfa_show_' . $me->id, $r, 10 * MINUTE_IN_SECONDS);
		pqt_crm_log('self_mfa_on', '', $me->id);
		return ['success', 'Two-step sign-in is on. Save your backup codes below now: they are shown only once.'];
	}
	if ($do === 'mfa_cancel') {
		if (!pqt_crm_mfa_on($me)) pqt_crm_mfa_disable($me->id);
		return ['success', 'Setup cancelled.'];
	}

	// Everything below needs the current password again.
	$cur = (string) wp_unslash($_POST['current'] ?? '');
	if (!$me->pass_hash || !password_verify($cur, $me->pass_hash)) return ['error', 'Your current password is not correct.'];

	if ($do === 'password') {
		$pw = (string) wp_unslash($_POST['password'] ?? '');
		if ($pw !== (string) wp_unslash($_POST['password2'] ?? '')) return ['error', 'The two new passwords do not match.'];
		if ($e = pqt_crm_password_problem($pw, $me)) return ['error', $e];
		pqt_crm_set_password($me->id, $pw, pqt_crm_session_id()); // other devices are signed out
		pqt_crm_log('self_password', '', $me->id);
		return ['success', 'Your password was changed. Other devices have been signed out. Your website (WordPress) password is not affected.'];
	}

	if ($do === 'email') {
		$email = pqt_crm_normal_email(sanitize_email(wp_unslash($_POST['email'] ?? '')));
		if (!is_email($email)) return ['error', 'Please enter a valid email address.'];
		if ($email === $me->email) return ['error', 'That is already your email.'];
		if (pqt_crm_email_taken($email, $me->id)) return ['error', 'Another account already uses this email.'];
		$raw = pqt_crm_token_issue($me->id, 'email', ['email' => $email], $me->id);
		$sent = pqt_crm_mail($email, 'Confirm your new CRM email',
			'Assalam o alaikum ' . $me->display_name . ",\n\nPlease confirm this address for your CRM account (username " . $me->username . "):\n" .
			add_query_arg('t', $raw, pqt_crm_url('verify-email')) . "\n\nThe link works once and expires in 24 hours. Until then your old email stays in use.");
		if ($sent) pqt_crm_mail($me->email, 'Your CRM email is being changed', 'Someone signed in to your CRM account asked to change its email to ' . $email . '. If this was not you, change your password now and tell your Supervisor.');
		pqt_crm_log('self_email_start', '', $me->id);
		return [$sent ? 'success' : 'error', $sent ? 'We emailed a confirmation link to ' . $email . '. Your email changes after you open it.' : 'The confirmation email could not be sent. Please try again later.'];
	}

	if ($do === 'mfa_start') {
		if (pqt_crm_mfa_on($me)) return ['error', 'Two-step sign-in is already on.'];
		pqt_crm_mfa_start($me);
		return ['success', 'Now add the key to your authenticator app and type the code it shows.'];
	}
	if ($do === 'mfa_off') {
		if (!pqt_crm_mfa_on($me)) return ['error', 'Two-step sign-in is already off.'];
		if (pqt_crm_mfa_check($me, (string) wp_unslash($_POST['code'] ?? '')) === '') return ['error', 'That code is not right.'];
		pqt_crm_mfa_disable($me->id);
		pqt_crm_log('self_mfa_off', '', $me->id);
		return ['success', 'Two-step sign-in is off.'];
	}

	if ($do === 'transfer') return pqt_crm_transfer_start($me);
	return ['error', 'Unknown action.'];
}

/** GET /crm/verify-email/?t=... */
function pqt_crm_handle_verify_email() {
	$tok = pqt_crm_token_find((string) wp_unslash($_GET['t'] ?? ''), 'email');
	if (!$tok) return ['error', 'This link is not valid any more. Ask for a new one from My account.'];
	$a = pqt_crm_account($tok->account_id);
	$email = $tok->data['email'] ?? '';
	if (!$a || $a->status !== 'active' || !is_email($email)) return ['error', 'This link is not valid any more.'];
	if (pqt_crm_email_taken($email, $a->id)) return ['error', 'Another account now uses this email.'];
	if (!pqt_crm_token_use($tok->id)) return ['error', 'This link was already used.'];
	pqt_crm_update_account($a->id, ['email' => $email]);
	pqt_crm_tokens_cancel($a->id, ['reset', 'setup']);
	pqt_crm_log('self_email', '', $a->id, (int) $a->id, $a->display_name);
	return ['success', 'Your new email is confirmed. Use it to sign in from now on.'];
}

/* ---------- CRM ownership transfer ---------- */

/** What can happen to the current Supervisor after the transfer. */
function pqt_crm_transfer_outcomes() {
	return [
		'pqt_admin'   => 'Become Admin - PQT CRM',
		'pqt_manager' => 'Become Manager',
		'pqt_agent'   => 'Become Team Member',
		'disable'     => 'Deactivate my account (I am leaving)',
	];
}

/** Accounts that can receive ownership: active, with their own password, not the Supervisor. */
function pqt_crm_transfer_candidates() {
	return array_values(array_filter(pqt_crm_accounts(['active']), fn($a) => $a->role !== 'pqt_super' && pqt_crm_has_password($a)));
}

function pqt_crm_pending_transfer() {
	global $wpdb;
	$row = $wpdb->get_row($wpdb->prepare('SELECT * FROM ' . pqt_crm_table('crm_tokens') . ' WHERE type = %s AND used_at IS NULL AND expires_at > %s ORDER BY id DESC LIMIT 1', 'transfer', pqt_crm_now()));
	if ($row) $row->data = json_decode((string) $row->data, true) ?: [];
	return $row ?: null;
}

function pqt_crm_transfer_start($me) {
	if (!pqt_crm_is_owner($me)) return ['error', 'Only the CRM Supervisor can transfer ownership.'];
	$to  = pqt_crm_account(absint($_POST['to'] ?? 0));
	$out = sanitize_key($_POST['outcome'] ?? '');
	if (!$to || !in_array($to->id, wp_list_pluck(pqt_crm_transfer_candidates(), 'id'))) return ['error', 'Please choose an active team member with their own password.'];
	if (!isset(pqt_crm_transfer_outcomes()[$out])) return ['error', 'Please choose what happens to your account after the transfer.'];
	if (empty($_POST['confirm'])) return ['error', 'Please tick the box to confirm you understand the transfer.'];

	global $wpdb;
	$wpdb->query($wpdb->prepare('UPDATE ' . pqt_crm_table('crm_tokens') . ' SET used_at = %s WHERE type = %s AND used_at IS NULL', pqt_crm_now(), 'transfer'));
	$raw  = pqt_crm_token_issue($to->id, 'transfer', ['from' => (int) $me->id, 'outcome' => $out], $me->id);
	$sent = pqt_crm_mail($to->email, 'You have been offered CRM ownership',
		'Assalam o alaikum ' . $to->display_name . ",\n\n" . $me->display_name . ' (current CRM Supervisor) wants to make you the new CRM Supervisor (owner) of the Pak Qurtuba Travels CRM.' . "\n\n" .
		'To accept, open this link, check the details and choose a new password (works once, expires in 48 hours):' . "\n" .
		add_query_arg('t', $raw, pqt_crm_url('accept-transfer')) . "\n\n" .
		'If you do not want this, open the link and press Decline, or simply ignore this email.');
	if (!$sent) {
		pqt_crm_tokens_cancel($to->id, ['transfer']);
		return ['error', 'The email to ' . $to->display_name . ' could not be sent, so nothing was started. Please try again later.'];
	}
	pqt_crm_mail($me->email, 'CRM ownership transfer started', 'You offered CRM ownership to ' . $to->display_name . ' (' . $to->email . '). Nothing changes until they accept. You can cancel it from My account.');
	pqt_crm_log('transfer_start', 'Offered to ' . $to->display_name . ' · afterwards: ' . pqt_crm_transfer_outcomes()[$out], $to->id);
	return ['success', 'Transfer offered to ' . $to->display_name . '. They have 48 hours to accept from the emailed link. You stay Supervisor until then.'];
}

function pqt_crm_transfer_cancel($me) {
	if (!pqt_crm_is_owner($me)) return ['error', 'Only the CRM Supervisor can cancel a transfer.'];
	$p = pqt_crm_pending_transfer();
	if (!$p) return ['error', 'There is no pending transfer.'];
	pqt_crm_token_use($p->id);
	$to = pqt_crm_account($p->account_id);
	if ($to) pqt_crm_mail($to->email, 'CRM ownership transfer cancelled', $me->display_name . ' cancelled the CRM ownership transfer. Your account is unchanged.');
	pqt_crm_log('transfer_cancel', $to ? 'Offer to ' . $to->display_name : '', $p->account_id);
	return ['success', 'The transfer was cancelled. The link no longer works.'];
}

/**
 * Accept or decline at /crm/accept-transfer/?t=...  Returns [type, message, done].
 * The change happens in one database transaction under a lock, so there is always exactly one owner.
 */
function pqt_crm_handle_accept_transfer($tok) {
	if (!pqt_crm_form_token_ok('accept')) return ['error', 'Your session expired. Please try again.', false];
	$to = pqt_crm_account($tok->account_id);
	if (!$to || $to->status !== 'active') return ['error', 'This account is not active.', false];

	if (($_POST['do'] ?? '') === 'decline') {
		if (!pqt_crm_token_use($tok->id)) return ['error', 'This link was already used.', false];
		$from = pqt_crm_account($tok->data['from'] ?? 0);
		if ($from) pqt_crm_mail($from->email, 'CRM ownership transfer declined', $to->display_name . ' declined the CRM ownership transfer. You are still the Supervisor.');
		pqt_crm_log('transfer_decline', '', (int) ($tok->data['from'] ?? 0), (int) $to->id, $to->display_name);
		return ['success', 'You declined. Nothing changed.', true];
	}

	$pw  = (string) wp_unslash($_POST['password'] ?? '');
	if ($pw !== (string) wp_unslash($_POST['password2'] ?? '')) return ['error', 'The two passwords do not match.', false];
	if ($e = pqt_crm_password_problem($pw, $to)) return ['error', $e, false];
	if (empty($_POST['confirm'])) return ['error', 'Please tick the box to accept CRM ownership.', false];

	global $wpdb;
	$acc = pqt_crm_table('crm_accounts');
	if (!$wpdb->get_var("SELECT GET_LOCK('pqt_crm_owner', 10)")) return ['error', 'Another change is in progress. Please try again in a moment.', false];
	$wpdb->query('START TRANSACTION');
	$from = $wpdb->get_row($wpdb->prepare("SELECT * FROM $acc WHERE id = %d FOR UPDATE", (int) ($tok->data['from'] ?? 0)));
	$owners = (int) $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM $acc WHERE role = %s", 'pqt_super'));
	$out = $tok->data['outcome'] ?? '';
	$fail = '';
	if (!$from || $from->role !== 'pqt_super' || $from->status !== 'active' || $owners !== 1) $fail = 'The person who offered this is no longer the CRM Supervisor. Nothing changed.';
	elseif (!isset(pqt_crm_transfer_outcomes()[$out])) $fail = 'This offer is not valid. Nothing changed.';
	elseif (!pqt_crm_token_use($tok->id)) $fail = 'This link was already used.';
	if ($fail) {
		$wpdb->query('ROLLBACK');
		$wpdb->get_var("SELECT RELEASE_LOCK('pqt_crm_owner')");
		return ['error', $fail, false];
	}
	$wpdb->update($acc, ['role' => 'pqt_super'], ['id' => $to->id]);
	$wpdb->update($acc, $out === 'disable' ? ['role' => 'pqt_admin', 'status' => 'disabled'] : ['role' => $out], ['id' => $from->id]);
	pqt_crm_account(1, 'flush');
	$wpdb->query($wpdb->prepare('UPDATE ' . pqt_crm_table('crm_tokens') . ' SET used_at = %s WHERE type = %s AND used_at IS NULL', pqt_crm_now(), 'transfer'));
	$ok = (int) $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM $acc WHERE role = %s", 'pqt_super')) === 1;
	$wpdb->query($ok ? 'COMMIT' : 'ROLLBACK');
	$wpdb->get_var("SELECT RELEASE_LOCK('pqt_crm_owner')");
	if (!$ok) return ['error', 'Something went wrong. Nothing changed.', false];

	pqt_crm_set_password($to->id, $pw);   // also signs them out everywhere
	pqt_crm_revoke_sessions($from->id);    // the former owner signs in again with their new role
	pqt_crm_log('transfer_done', 'From ' . $from->display_name . ' (#' . $from->id . ') to ' . $to->display_name . ' (#' . $to->id . ') · former Supervisor: ' . pqt_crm_transfer_outcomes()[$out], (int) $from->id, (int) $to->id, $to->display_name);
	pqt_crm_mail($to->email, 'You are now the CRM Supervisor', 'The CRM ownership transfer is complete. You are now the CRM Supervisor. Sign in with your username ' . $to->username . ' and the password you just chose: ' . pqt_crm_url('login'));
	pqt_crm_mail($from->email, 'CRM ownership transferred', $to->display_name . ' accepted. They are now the CRM Supervisor. Your account: ' . pqt_crm_transfer_outcomes()[$out] . '. Your website (WordPress) account is not affected.');
	return ['success', 'Done. You are now the CRM Supervisor. Please sign in with your new password.', true];
}

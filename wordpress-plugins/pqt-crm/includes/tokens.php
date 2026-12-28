<?php
/**
 * Single-use links: invitations (setup), password resets (reset), email checks (email) and
 * ownership transfer (transfer). Only a SHA-256 hash of each link token is stored; each token
 * expires, works once, and issuing a new one of the same kind cancels the old one.
 *
 * Emails never contain passwords.
 *
 * @package PqtCrm
 */

defined('ABSPATH') || exit;

function pqt_crm_token_ttl($type) {
	$h = ['setup' => 72, 'reset' => 1, 'email' => 24, 'transfer' => 48];
	return ($h[$type] ?? 1) * HOUR_IN_SECONDS;
}

/** Create a link token. Returns the raw token (only ever placed in the emailed link). */
function pqt_crm_token_issue($account_id, $type, array $data = [], $by = 0) {
	global $wpdb;
	pqt_crm_tokens_cancel($account_id, [$type]);
	$raw = bin2hex(random_bytes(32));
	$wpdb->insert(pqt_crm_table('crm_tokens'), [
		'account_id' => (int) $account_id,
		'type'       => $type,
		'token_hash' => pqt_crm_token_hash($raw),
		'data'       => $data ? wp_json_encode($data) : null,
		'created_at' => pqt_crm_now(),
		'created_by' => (int) $by,
		'expires_at' => gmdate('Y-m-d H:i:s', time() + pqt_crm_token_ttl($type)),
	]);
	return $raw;
}

/** A valid (unused, unexpired) token row of this type, or null. */
function pqt_crm_token_find($raw, $type) {
	global $wpdb;
	if (!is_string($raw) || !preg_match('/^[a-f0-9]{64}$/', $raw)) return null;
	$row = $wpdb->get_row($wpdb->prepare('SELECT * FROM ' . pqt_crm_table('crm_tokens') . ' WHERE token_hash = %s AND type = %s AND used_at IS NULL AND expires_at > %s', pqt_crm_token_hash($raw), $type, pqt_crm_now()));
	if (!$row) return null;
	$row->data = $row->data ? (json_decode($row->data, true) ?: []) : [];
	return $row;
}

/** Mark a token used. Returns false if someone else used it first. */
function pqt_crm_token_use($id) {
	global $wpdb;
	return 1 === (int) $wpdb->query($wpdb->prepare('UPDATE ' . pqt_crm_table('crm_tokens') . ' SET used_at = %s WHERE id = %d AND used_at IS NULL', pqt_crm_now(), (int) $id));
}

/** Cancel open tokens of these types for an account. */
function pqt_crm_tokens_cancel($account_id, array $types) {
	global $wpdb;
	foreach ($types as $type) {
		$wpdb->query($wpdb->prepare('UPDATE ' . pqt_crm_table('crm_tokens') . ' SET used_at = %s WHERE account_id = %d AND type = %s AND used_at IS NULL', pqt_crm_now(), (int) $account_id, $type));
	}
}

/** The open token of a type for an account (for showing "invitation pending" and so on). */
function pqt_crm_token_open($account_id, $type) {
	global $wpdb;
	$row = $wpdb->get_row($wpdb->prepare('SELECT * FROM ' . pqt_crm_table('crm_tokens') . ' WHERE account_id = %d AND type = %s AND used_at IS NULL AND expires_at > %s ORDER BY id DESC LIMIT 1', (int) $account_id, $type, pqt_crm_now()));
	if ($row) $row->data = $row->data ? (json_decode($row->data, true) ?: []) : [];
	return $row ?: null;
}

/* ---------- emails ---------- */

function pqt_crm_mail($to, $subject, $body) {
	$body .= "\n\n--\nPak Qurtuba Travels CRM\n" . pqt_crm_url() . "\nThis is an automatic message. We never ask for your password by email or phone.";
	return wp_mail($to, '[PQT CRM] ' . $subject, $body);
}

/** Invitation to set a password (new accounts, and the owner's first setup). */
function pqt_crm_send_setup($a, $by = 0) {
	$raw = pqt_crm_token_issue($a->id, 'setup', [], $by);
	return pqt_crm_mail($a->email, 'Set your CRM password',
		'Assalam o alaikum ' . $a->display_name . ",\n\n" .
		'An account was created for you on the Pak Qurtuba Travels CRM (' . pqt_crm_role_label($a->role) . ').' . "\n" .
		'Your username: ' . $a->username . "\n\n" .
		'Choose your password here (the link works once and expires in 72 hours):' . "\n" .
		add_query_arg('t', $raw, pqt_crm_url('reset')) . "\n\n" .
		'If you were not expecting this, you can ignore this email.');
}

function pqt_crm_send_reset($a, $by = 0) {
	$raw = pqt_crm_token_issue($a->id, 'reset', [], $by);
	return pqt_crm_mail($a->email, 'Reset your CRM password',
		'Assalam o alaikum ' . $a->display_name . ",\n\n" .
		'Someone asked to reset the password for your CRM account (username ' . $a->username . ').' . "\n\n" .
		'Choose a new password here (the link works once and expires in 1 hour):' . "\n" .
		add_query_arg('t', $raw, pqt_crm_url('reset')) . "\n\n" .
		'If you did not ask for this, ignore this email: your password stays the same.');
}

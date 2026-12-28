<?php
/**
 * Two-step sign-in (TOTP, RFC 6238): a 6-digit code from an authenticator app (Google Authenticator,
 * Microsoft Authenticator, Authy...) after the password. Recommended for the Supervisor and Admins.
 *
 * - The app secret is stored encrypted (same key as connection keys) and is never shown again after
 *   setup. Each code works once (the last used time-step is remembered), with one step of clock drift.
 * - 8 single-use backup codes are shown once at setup and stored only as HMAC hashes.
 * - Between password and code the browser holds a short-lived random token (5 minutes, 5 tries);
 *   no CRM session exists until the code is right.
 * - Lost phone and backup codes: the Supervisor switches it off for that person (Team › Manage), or
 *   on the server: wp pqt-crm mfa-reset --email=<email> --yes
 *
 * @package PqtCrm
 */

defined('ABSPATH') || exit;

const PQT_CRM_MFA_COOKIE = 'pqtcrm_mfa';

function pqt_crm_install_mfa_columns() {
	global $wpdb;
	$t = pqt_crm_table('crm_accounts');
	$cols = $wpdb->get_col("SHOW COLUMNS FROM $t");
	if (!in_array('mfa_secret', $cols, true)) $wpdb->query("ALTER TABLE $t ADD mfa_secret varchar(255) NULL, ADD mfa_enabled tinyint(1) NOT NULL DEFAULT 0, ADD mfa_last_step bigint(20) NOT NULL DEFAULT 0, ADD mfa_backup text NULL");
}

/* ---------- small crypto helpers (encrypted values in the database) ---------- */

function pqt_crm_encrypt($plain) {
	$nonce = random_bytes(SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
	return base64_encode($nonce . sodium_crypto_secretbox((string) $plain, $nonce, pqt_crm_secret_key()));
}

function pqt_crm_decrypt($b64) {
	$raw = base64_decode((string) $b64, true);
	if ($raw === false || strlen($raw) <= SODIUM_CRYPTO_SECRETBOX_NONCEBYTES) return '';
	foreach (pqt_crm_secret_keys() as $k) {
		$p = sodium_crypto_secretbox_open(substr($raw, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES), substr($raw, 0, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES), $k);
		if ($p !== false) return $p;
	}
	return '';
}

/* ---------- TOTP ---------- */

function pqt_crm_base32_encode($bin) {
	$a = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
	$bits = '';
	foreach (str_split($bin) as $c) $bits .= str_pad(decbin(ord($c)), 8, '0', STR_PAD_LEFT);
	$out = '';
	foreach (str_split($bits, 5) as $chunk) $out .= $a[bindec(str_pad($chunk, 5, '0'))];
	return $out;
}

function pqt_crm_base32_decode($s) {
	$a = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
	$s = strtoupper(preg_replace('/[^A-Za-z2-7]/', '', (string) $s));
	$bits = '';
	foreach (str_split($s) as $c) $bits .= str_pad(decbin(strpos($a, $c)), 5, '0', STR_PAD_LEFT);
	$out = '';
	foreach (str_split($bits, 8) as $b) if (strlen($b) === 8) $out .= chr(bindec($b));
	return $out;
}

function pqt_crm_totp($secret_b32, $step) {
	$key = pqt_crm_base32_decode($secret_b32);
	$h = hash_hmac('sha1', pack('N*', 0) . pack('N*', $step), $key, true);
	$o = ord($h[19]) & 0xf;
	$n = ((ord($h[$o]) & 0x7f) << 24 | (ord($h[$o + 1]) & 0xff) << 16 | (ord($h[$o + 2]) & 0xff) << 8 | (ord($h[$o + 3]) & 0xff)) % 1000000;
	return str_pad((string) $n, 6, '0', STR_PAD_LEFT);
}

/** The matching time-step for $code (±1 step), or 0. */
function pqt_crm_totp_match($secret_b32, $code, $after_step = 0) {
	$code = preg_replace('/\D/', '', (string) $code);
	if (strlen($code) !== 6) return 0;
	$now = (int) floor(time() / 30);
	foreach ([$now, $now - 1, $now + 1] as $st) {
		if ($st > $after_step && hash_equals(pqt_crm_totp($secret_b32, $st), $code)) return $st;
	}
	return 0;
}

/* ---------- account state ---------- */

function pqt_crm_mfa_on($a) {
	return $a && !empty($a->mfa_enabled) && !empty($a->mfa_secret);
}

function pqt_crm_mfa_disable($account_id) {
	pqt_crm_update_account($account_id, ['mfa_enabled' => 0, 'mfa_secret' => null, 'mfa_backup' => null, 'mfa_last_step' => 0]);
}

function pqt_crm_backup_hash($code) {
	return hash_hmac('sha256', strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string) $code)), wp_salt('auth'));
}

/**
 * Check a code (app code or backup code) for an account and consume it. Returns 'app', 'backup' or ''.
 */
function pqt_crm_mfa_check($a, $code) {
	$secret = pqt_crm_decrypt($a->mfa_secret);
	if ($secret !== '') {
		$st = pqt_crm_totp_match($secret, $code, (int) $a->mfa_last_step);
		if ($st) {
			pqt_crm_update_account($a->id, ['mfa_last_step' => $st]);
			return 'app';
		}
	}
	$list = json_decode((string) $a->mfa_backup, true) ?: [];
	$h = pqt_crm_backup_hash($code);
	foreach ($list as $i => $stored) {
		if (hash_equals($stored, $h)) {
			unset($list[$i]);
			pqt_crm_update_account($a->id, ['mfa_backup' => wp_json_encode(array_values($list))]);
			return 'backup';
		}
	}
	return '';
}

/* ---------- the step between password and code ---------- */

/** Called by sign-in after a correct password. Sets the short-lived cookie and redirects. */
function pqt_crm_mfa_begin($a, $remember, $redirect) {
	$raw = bin2hex(random_bytes(32));
	set_transient('pqt_crm_mfa_' . hash('sha256', $raw), ['id' => (int) $a->id, 'remember' => (bool) $remember, 'to' => $redirect, 'tries' => 0], 5 * MINUTE_IN_SECONDS);
	if (!headers_sent()) setcookie(PQT_CRM_MFA_COOKIE, $raw, ['expires' => 0, 'path' => '/', 'secure' => is_ssl(), 'httponly' => true, 'samesite' => 'Strict']);
	wp_safe_redirect(pqt_crm_url('verify-code'));
	exit;
}

function pqt_crm_mfa_pending() {
	$raw = (string) ($_COOKIE[PQT_CRM_MFA_COOKIE] ?? '');
	if (!preg_match('/^[a-f0-9]{64}$/', $raw)) return null;
	$k = 'pqt_crm_mfa_' . hash('sha256', $raw);
	$p = get_transient($k);
	return is_array($p) ? ['key' => $k] + $p : null;
}

function pqt_crm_mfa_end($k) {
	delete_transient($k);
	if (!headers_sent()) setcookie(PQT_CRM_MFA_COOKIE, '', ['expires' => time() - 3600, 'path' => '/', 'secure' => is_ssl(), 'httponly' => true, 'samesite' => 'Strict']);
}

/** POST /crm/verify-code/: returns an error message, or signs in and redirects. */
function pqt_crm_handle_mfa_verify() {
	$p = pqt_crm_mfa_pending();
	if (!$p) return 'This step timed out. Please sign in again.';
	if (!pqt_crm_form_token_ok('mfa')) return 'This page was open too long. Please try again.';
	$a = pqt_crm_account($p['id']);
	if (!$a || $a->status !== 'active' || !pqt_crm_mfa_on($a)) { pqt_crm_mfa_end($p['key']); return 'Please sign in again.'; }
	$how = pqt_crm_mfa_check($a, (string) wp_unslash($_POST['code'] ?? ''));
	if ($how === '') {
		$p['tries']++;
		if ($p['tries'] >= 5) {
			pqt_crm_mfa_end($p['key']);
			pqt_crm_log('login_mfa_failed', '5 wrong codes', (int) $a->id, 0);
			return 'Too many wrong codes. Please sign in again.';
		}
		set_transient($p['key'], array_diff_key($p, ['key' => 1]), 5 * MINUTE_IN_SECONDS);
		return 'That code is not right. Check the time on your phone and try the newest code.';
	}
	pqt_crm_mfa_end($p['key']);
	pqt_crm_session_start($a, $p['remember']);
	pqt_crm_log('login', $how === 'backup' ? 'With a backup code (' . count(json_decode((string) pqt_crm_account($a->id, true)->mfa_backup, true) ?: []) . ' left)' : 'With two-step code', 0, (int) $a->id, $a->display_name);
	wp_safe_redirect(pqt_crm_safe_return((string) $p['to']));
	exit;
}

/* ---------- setup from My account ---------- */

/** Start setup: a new secret, kept until confirmed with a code. Returns the secret (shown once). */
function pqt_crm_mfa_start($a) {
	$secret = pqt_crm_base32_encode(random_bytes(20));
	pqt_crm_update_account($a->id, ['mfa_secret' => pqt_crm_encrypt($secret), 'mfa_enabled' => 0, 'mfa_last_step' => 0]);
	return $secret;
}

function pqt_crm_mfa_uri($a, $secret) {
	$label = rawurlencode('Pak Qurtuba CRM:' . $a->username);
	return 'otpauth://totp/' . $label . '?secret=' . $secret . '&issuer=' . rawurlencode('Pak Qurtuba CRM') . '&digits=6&period=30';
}

/** Confirm setup with a code. Returns backup codes (shown once) or an error string. */
function pqt_crm_mfa_confirm($a, $code) {
	$secret = pqt_crm_decrypt($a->mfa_secret);
	if ($secret === '') return 'Please start the setup again.';
	$st = pqt_crm_totp_match($secret, $code);
	if (!$st) return 'That code is not right. Make sure the app shows "Pak Qurtuba CRM" and try the newest code.';
	$codes = [];
	$hashes = [];
	for ($i = 0; $i < 8; $i++) {
		$c = strtoupper(substr(pqt_crm_base32_encode(random_bytes(5)), 0, 4) . '-' . substr(pqt_crm_base32_encode(random_bytes(5)), 0, 4));
		$codes[] = $c;
		$hashes[] = pqt_crm_backup_hash($c);
	}
	pqt_crm_update_account($a->id, ['mfa_enabled' => 1, 'mfa_last_step' => $st, 'mfa_backup' => wp_json_encode($hashes)]);
	return $codes;
}

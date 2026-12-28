<?php
/**
 * CRM sign-in sessions, separate from WordPress.
 *
 * - The browser holds a random 256-bit token in an HttpOnly, Secure, SameSite=Lax cookie
 *   (__Host- prefixed on HTTPS, so it is bound to this exact host and path /).
 * - The database holds only the SHA-256 hash of that token, its expiry and whether it was revoked.
 * - A new token is issued at every sign-in (no session fixation). Sign-out, deactivation, password
 *   changes and role changes revoke sessions on the server.
 * - The WordPress login cookie is never read here.
 *
 * @package PqtCrm
 */

defined('ABSPATH') || exit;

const PQT_CRM_SESSION_HOURS  = 12;   // normal sign-in
const PQT_CRM_REMEMBER_DAYS  = 14;   // "keep me signed in"
const PQT_CRM_IDLE_MINUTES   = 120;  // normal sign-in ends after 2 hours without use
const PQT_CRM_MAX_FAILS      = 5;    // per username + IP
const PQT_CRM_MAX_IP_FAILS   = 20;   // per IP, any username
const PQT_CRM_LOCK_MIN       = 15;

function pqt_crm_cookie_name() {
	return is_ssl() ? '__Host-pqtcrm_sid' : 'pqtcrm_sid';
}

function pqt_crm_set_cookie($value, $expires) {
	if (headers_sent()) return;
	setcookie(pqt_crm_cookie_name(), $value, ['expires' => $expires, 'path' => '/', 'secure' => is_ssl(), 'httponly' => true, 'samesite' => 'Lax']);
}

function pqt_crm_token_hash($raw) {
	return hash('sha256', (string) $raw);
}

/** The signed-in session and account, or null. Re-checked against the database on every request. */
function pqt_crm_session() {
	static $cache = false;
	if ($cache !== false) return $cache;
	$cache = null;
	$raw = isset($_COOKIE[pqt_crm_cookie_name()]) ? (string) $_COOKIE[pqt_crm_cookie_name()] : '';
	if (!preg_match('/^[a-f0-9]{64}$/', $raw)) return null;

	global $wpdb;
	$s = $wpdb->get_row($wpdb->prepare('SELECT * FROM ' . pqt_crm_table('crm_sessions') . ' WHERE token_hash = %s AND revoked_at IS NULL', pqt_crm_token_hash($raw)));
	if (!$s) return null;
	$now = time();
	if (strtotime($s->expires_at . ' UTC') < $now || ($s->idle_limit && strtotime($s->last_seen_at . ' UTC') + $s->idle_limit < $now)) {
		pqt_crm_revoke_session((int) $s->id);
		return null;
	}
	$a = pqt_crm_account($s->account_id);
	if (!$a || $a->status !== 'active' || !isset(pqt_crm_roles()[$a->role])) {
		pqt_crm_revoke_session((int) $s->id);
		return null;
	}
	if (strtotime($s->last_seen_at . ' UTC') < $now - 300) {
		$wpdb->update(pqt_crm_table('crm_sessions'), ['last_seen_at' => pqt_crm_now()], ['id' => $s->id]);
	}
	return $cache = ['session' => $s, 'account' => $a];
}

/** The person actually signed in to the CRM (the "actor"), or null. */
function pqt_crm_me() {
	$s = pqt_crm_session();
	return $s ? $s['account'] : null;
}

function pqt_crm_session_id() {
	$s = pqt_crm_session();
	return $s ? (int) $s['session']->id : 0;
}

/** Start a fresh session for an account and set the cookie. */
function pqt_crm_session_start($a, $remember) {
	global $wpdb;
	// Drop whatever session this browser had before.
	$old = isset($_COOKIE[pqt_crm_cookie_name()]) ? (string) $_COOKIE[pqt_crm_cookie_name()] : '';
	if (preg_match('/^[a-f0-9]{64}$/', $old)) {
		$wpdb->update(pqt_crm_table('crm_sessions'), ['revoked_at' => pqt_crm_now()], ['token_hash' => pqt_crm_token_hash($old)]);
	}
	$raw = bin2hex(random_bytes(32));
	$exp = time() + ($remember ? PQT_CRM_REMEMBER_DAYS * DAY_IN_SECONDS : PQT_CRM_SESSION_HOURS * HOUR_IN_SECONDS);
	$wpdb->insert(pqt_crm_table('crm_sessions'), [
		'account_id'   => (int) $a->id,
		'token_hash'   => pqt_crm_token_hash($raw),
		'created_at'   => pqt_crm_now(),
		'last_seen_at' => pqt_crm_now(),
		'expires_at'   => gmdate('Y-m-d H:i:s', $exp),
		'idle_limit'   => $remember ? 0 : PQT_CRM_IDLE_MINUTES * 60,
		'ip'           => pqt_crm_ip(),
		'user_agent'   => substr(sanitize_text_field(wp_unslash($_SERVER['HTTP_USER_AGENT'] ?? '')), 0, 255),
	]);
	pqt_crm_set_cookie($raw, $remember ? $exp : 0);
	pqt_crm_update_account($a->id, ['last_login_at' => pqt_crm_now()]);
	// Tidy: drop sessions that ended more than 30 days ago.
	$wpdb->query($wpdb->prepare('DELETE FROM ' . pqt_crm_table('crm_sessions') . ' WHERE expires_at < %s OR revoked_at < %s', gmdate('Y-m-d H:i:s', time() - 30 * DAY_IN_SECONDS), gmdate('Y-m-d H:i:s', time() - 30 * DAY_IN_SECONDS)));
}

function pqt_crm_revoke_session($id) {
	global $wpdb;
	$wpdb->update(pqt_crm_table('crm_sessions'), ['revoked_at' => pqt_crm_now()], ['id' => (int) $id]);
}

/** Sign an account out of every device, optionally keeping one session. */
function pqt_crm_revoke_sessions($account_id, $except = 0) {
	global $wpdb;
	$wpdb->query($wpdb->prepare('UPDATE ' . pqt_crm_table('crm_sessions') . ' SET revoked_at = %s WHERE account_id = %d AND id <> %d AND revoked_at IS NULL', pqt_crm_now(), (int) $account_id, (int) $except));
}

/* ---------- CSRF: per-session tokens for every form and state-changing link ---------- */

function pqt_crm_csrf($action) {
	$s = pqt_crm_session();
	return $s ? hash_hmac('sha256', $action . '|' . $s['session']->token_hash, wp_salt('nonce')) : '';
}

function pqt_crm_csrf_field($action) {
	return '<input type="hidden" name="_csrf" value="' . esc_attr(pqt_crm_csrf($action)) . '">';
}

function pqt_crm_csrf_ok($action, $value = null) {
	$value = $value ?? (string) wp_unslash($_POST['_csrf'] ?? '');
	$want = pqt_crm_csrf($action);
	return $want !== '' && is_string($value) && hash_equals($want, $value);
}

/** Forms shown before signing in (login, forgot, reset, accept): a short-lived signed form token. */
function pqt_crm_form_token($action) {
	$t = time();
	return $t . '.' . hash_hmac('sha256', $action . '|' . $t, wp_salt('nonce'));
}

function pqt_crm_form_token_field($action) {
	return '<input type="hidden" name="_ft" value="' . esc_attr(pqt_crm_form_token($action)) . '">';
}

function pqt_crm_form_token_ok($action) {
	$v = (string) wp_unslash($_POST['_ft'] ?? '');
	$p = explode('.', $v, 2);
	if (count($p) !== 2 || !ctype_digit($p[0]) || (int) $p[0] < time() - 2 * HOUR_IN_SECONDS) return false;
	return hash_equals(hash_hmac('sha256', $action . '|' . $p[0], wp_salt('nonce')), $p[1]);
}

/* ---------- rate limits ---------- */

function pqt_crm_limit_key($kind, $id) {
	return 'pqt_crm_rl_' . $kind . '_' . md5($id);
}

function pqt_crm_limited($kind, $id, $max) {
	return (int) get_transient(pqt_crm_limit_key($kind, $id)) >= $max;
}

function pqt_crm_limit_hit($kind, $id, $minutes) {
	$k = pqt_crm_limit_key($kind, $id);
	set_transient($k, (int) get_transient($k) + 1, $minutes * MINUTE_IN_SECONDS);
}

function pqt_crm_limit_clear($kind, $id) {
	delete_transient(pqt_crm_limit_key($kind, $id));
}

/* ---------- sign in / sign out ---------- */

/** Handle the sign-in form. Returns an error message, or redirects on success. */
function pqt_crm_handle_login() {
	if (!pqt_crm_form_token_ok('login')) return 'Your session expired. Please try again.';
	$login    = sanitize_text_field(wp_unslash($_POST['log'] ?? ''));
	$password = (string) wp_unslash($_POST['pwd'] ?? ''); // checked, never stored or logged
	if ($login === '' || $password === '') return 'Please enter your email or username and your password.';

	$ip  = pqt_crm_ip();
	$uid = strtolower($login) . '|' . $ip;
	if (pqt_crm_limited('login', $uid, PQT_CRM_MAX_FAILS) || pqt_crm_limited('loginip', $ip, PQT_CRM_MAX_IP_FAILS)) {
		return 'Too many attempts. Please wait ' . PQT_CRM_LOCK_MIN . ' minutes and try again.';
	}

	$a = pqt_crm_account_by_login($login);
	// Always run one hash check so the time taken does not reveal whether the account exists.
	$hash = ($a && $a->pass_hash) ? $a->pass_hash : pqt_crm_hash_password(bin2hex(random_bytes(8)));
	$ok   = password_verify($password, $hash) && $a && $a->pass_hash && $a->status === 'active';

	if (!$ok) {
		pqt_crm_limit_hit('login', $uid, PQT_CRM_LOCK_MIN);
		pqt_crm_limit_hit('loginip', $ip, 60);
		$locked = pqt_crm_limited('login', $uid, PQT_CRM_MAX_FAILS);
		pqt_crm_log($locked ? 'login_locked' : 'login_failed', 'Sign-in name entered: ' . mb_substr($login, 0, 60), $a ? (int) $a->id : 0, 0);
		return 'That email/username and password do not match, or the account is not active.';
	}
	pqt_crm_limit_clear('login', $uid);
	if (pqt_crm_needs_rehash($a->pass_hash)) pqt_crm_update_account($a->id, ['pass_hash' => pqt_crm_hash_password($password)]);

	$to = (string) wp_unslash($_POST['redirect_to'] ?? '');
	if (pqt_crm_mfa_on($a)) pqt_crm_mfa_begin($a, !empty($_POST['rememberme']), $to); // exits

	pqt_crm_session_start($a, !empty($_POST['rememberme']));
	pqt_crm_log('login', '', 0, (int) $a->id, $a->display_name);

	wp_safe_redirect(pqt_crm_safe_return($to));
	exit;
}

/** Only CRM pages on this site are allowed as a return address after sign-in. */
function pqt_crm_safe_return($to) {
	$base = pqt_crm_url();
	if ($to !== '' && strpos($to, $base) === 0 && strpos($to, pqt_crm_url('logout')) !== 0 && !preg_match('/[\r\n]/', $to)) return $to;
	return $base;
}

function pqt_crm_handle_logout() {
	$me = pqt_crm_me();
	if ($me && pqt_crm_csrf_ok('logout', (string) wp_unslash($_GET['t'] ?? ''))) {
		pqt_crm_log('logout', '');
		pqt_crm_revoke_session(pqt_crm_session_id());
		pqt_crm_set_cookie('', time() - 3600);
		wp_safe_redirect(add_query_arg('signed_out', '1', pqt_crm_url('login')));
		exit;
	}
	wp_safe_redirect(pqt_crm_url());
	exit;
}

function pqt_crm_logout_url() {
	return add_query_arg('t', pqt_crm_csrf('logout'), pqt_crm_url('logout'));
}

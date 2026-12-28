<?php
/**
 * CRM accounts: stored in the CRM's own tables, separate from WordPress users.
 *
 * - {prefix}pqt_crm_accounts  one row per CRM person (username, email, password hash, role, status)
 * - {prefix}pqt_crm_sessions  signed-in devices (only a SHA-256 hash of each session token is stored)
 * - {prefix}pqt_crm_tokens    single-use links: invitations, password resets, email checks, ownership transfer
 * - {prefix}pqt_activity      the activity log (kept from earlier versions)
 *
 * A WordPress login never gives CRM access, and a CRM login never gives WordPress access.
 * Passwords are hashed with PHP's password_hash (Argon2id when the server has it, otherwise bcrypt)
 * and can never be read back by anyone.
 *
 * @package PqtCrm
 */

defined('ABSPATH') || exit;

function pqt_crm_table($name) {
	global $wpdb;
	return $wpdb->prefix . 'pqt_' . $name;
}

function pqt_crm_now() {
	return current_time('mysql', true); // UTC
}

function pqt_crm_install_tables() {
	global $wpdb;
	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	$c = $wpdb->get_charset_collate();
	dbDelta('CREATE TABLE ' . pqt_crm_table('crm_accounts') . " (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		username varchar(40) NOT NULL,
		email varchar(190) NOT NULL,
		display_name varchar(100) NOT NULL DEFAULT '',
		pass_hash varchar(255) NULL,
		role varchar(20) NOT NULL,
		status varchar(12) NOT NULL DEFAULT 'active',
		avatar_id bigint(20) unsigned NOT NULL DEFAULT 0,
		created_at datetime NOT NULL,
		created_by bigint(20) unsigned NOT NULL DEFAULT 0,
		last_login_at datetime NULL,
		pass_changed_at datetime NULL,
		deleted_at datetime NULL,
		legacy_wp_id bigint(20) unsigned NOT NULL DEFAULT 0,
		PRIMARY KEY  (id),
		UNIQUE KEY username (username),
		UNIQUE KEY email (email),
		KEY role (role),
		KEY status (status)
	) $c;");
	dbDelta('CREATE TABLE ' . pqt_crm_table('crm_sessions') . " (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		account_id bigint(20) unsigned NOT NULL,
		token_hash char(64) NOT NULL,
		created_at datetime NOT NULL,
		last_seen_at datetime NOT NULL,
		expires_at datetime NOT NULL,
		idle_limit int(10) unsigned NOT NULL DEFAULT 0,
		revoked_at datetime NULL,
		ip varchar(64) NOT NULL DEFAULT '',
		user_agent varchar(255) NOT NULL DEFAULT '',
		PRIMARY KEY  (id),
		UNIQUE KEY token_hash (token_hash),
		KEY account_id (account_id)
	) $c;");
	dbDelta('CREATE TABLE ' . pqt_crm_table('crm_tokens') . " (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		account_id bigint(20) unsigned NOT NULL,
		type varchar(16) NOT NULL,
		token_hash char(64) NOT NULL,
		data text NULL,
		created_at datetime NOT NULL,
		created_by bigint(20) unsigned NOT NULL DEFAULT 0,
		expires_at datetime NOT NULL,
		used_at datetime NULL,
		PRIMARY KEY  (id),
		UNIQUE KEY token_hash (token_hash),
		KEY account_type (account_id,type)
	) $c;");
	dbDelta('CREATE TABLE ' . pqt_crm_table('activity') . " (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		user_id bigint(20) unsigned NOT NULL DEFAULT 0,
		actor_name varchar(100) NOT NULL DEFAULT '',
		subject_id bigint(20) unsigned NOT NULL DEFAULT 0,
		legacy tinyint(1) NOT NULL DEFAULT 0,
		action varchar(60) NOT NULL,
		object_type varchar(40) NOT NULL DEFAULT '',
		object_id bigint(20) unsigned NOT NULL DEFAULT 0,
		details text NULL,
		ip varchar(64) NOT NULL DEFAULT '',
		created_at datetime NOT NULL,
		PRIMARY KEY  (id),
		KEY user_id (user_id),
		KEY subject_id (subject_id),
		KEY action (action),
		KEY created_at (created_at)
	) $c;");
}

/* ---------- reading accounts ---------- */

/** One account by id. Cached for the request (lists and timelines look up the same people often). */
function pqt_crm_account($id, $fresh = false) {
	global $wpdb;
	static $cache = [];
	$id = (int) $id;
	if ($id <= 0) return null;
	if ($fresh === 'flush') { $cache = []; return null; }
	// Only web requests cache: the worker and server commands run longer and must see changes at once.
	if (!$fresh && PHP_SAPI !== 'cli' && array_key_exists($id, $cache)) return $cache[$id] ? clone $cache[$id] : null;
	$row = $wpdb->get_row($wpdb->prepare('SELECT * FROM ' . pqt_crm_table('crm_accounts') . ' WHERE id = %d', $id)) ?: null;
	$cache[$id] = $row;
	return $row ? clone $row : null;
}

function pqt_crm_normal_username($u) {
	return strtolower(trim((string) $u));
}

function pqt_crm_normal_email($e) {
	return strtolower(trim((string) $e));
}

/** Find by email or username (case-insensitive). */
function pqt_crm_account_by_login($login) {
	global $wpdb;
	$login = trim((string) $login);
	if ($login === '') return null;
	$t = pqt_crm_table('crm_accounts');
	return $wpdb->get_row(is_email($login)
		? $wpdb->prepare("SELECT * FROM $t WHERE email = %s", pqt_crm_normal_email($login))
		: $wpdb->prepare("SELECT * FROM $t WHERE username = %s", pqt_crm_normal_username($login))) ?: null;
}

function pqt_crm_username_taken($u, $except = 0) {
	global $wpdb;
	return (bool) $wpdb->get_var($wpdb->prepare('SELECT id FROM ' . pqt_crm_table('crm_accounts') . ' WHERE username = %s AND id <> %d', pqt_crm_normal_username($u), (int) $except));
}

function pqt_crm_email_taken($e, $except = 0) {
	global $wpdb;
	return (bool) $wpdb->get_var($wpdb->prepare('SELECT id FROM ' . pqt_crm_table('crm_accounts') . ' WHERE email = %s AND id <> %d', pqt_crm_normal_email($e), (int) $except));
}

/** Accounts by status, sorted by name. */
function pqt_crm_accounts(array $statuses = ['active', 'disabled']) {
	global $wpdb;
	$in = implode(',', array_fill(0, count($statuses), '%s'));
	return $wpdb->get_results($wpdb->prepare('SELECT * FROM ' . pqt_crm_table('crm_accounts') . " WHERE status IN ($in) ORDER BY display_name", $statuses));
}

/** The one active CRM Supervisor (owner), or null. */
function pqt_crm_owner() {
	global $wpdb;
	return $wpdb->get_row($wpdb->prepare('SELECT * FROM ' . pqt_crm_table('crm_accounts') . " WHERE role = %s AND status = 'active' ORDER BY id LIMIT 1", 'pqt_super')) ?: null;
}

/** Has the person set a password yet (an invitation may still be open)? */
function pqt_crm_has_password($a) {
	return !empty($a->pass_hash);
}

/* ---------- writing accounts ---------- */

function pqt_crm_update_account($id, array $fields) {
	global $wpdb;
	$ok = false !== $wpdb->update(pqt_crm_table('crm_accounts'), $fields, ['id' => (int) $id]);
	pqt_crm_account(1, 'flush');
	// Keep the signed-in account in step, so the page drawn after a save shows the new values.
	$me = $ok && function_exists('pqt_crm_me') ? pqt_crm_me() : null;
	if ($me && (int) $me->id === (int) $id) foreach ($fields as $k => $v) $me->$k = $v;
	return $ok;
}

/** Create an account. Returns the new id or an error message. */
function pqt_crm_create_account(array $d) {
	global $wpdb;
	$ok = $wpdb->insert(pqt_crm_table('crm_accounts'), [
		'username'     => pqt_crm_normal_username($d['username']),
		'email'        => pqt_crm_normal_email($d['email']),
		'display_name' => $d['display_name'],
		'pass_hash'    => isset($d['password']) && $d['password'] !== '' ? pqt_crm_hash_password($d['password']) : null,
		'role'         => $d['role'],
		'status'       => $d['status'] ?? 'active',
		'avatar_id'    => (int) ($d['avatar_id'] ?? 0),
		'created_at'   => $d['created_at'] ?? pqt_crm_now(),
		'created_by'   => (int) ($d['created_by'] ?? 0),
		'pass_changed_at' => isset($d['password']) && $d['password'] !== '' ? pqt_crm_now() : null,
		'legacy_wp_id' => (int) ($d['legacy_wp_id'] ?? 0),
	]);
	return $ok ? (int) $wpdb->insert_id : 'The account could not be saved.';
}

/* ---------- passwords ---------- */

function pqt_crm_hash_password($pw) {
	return password_hash($pw, defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_DEFAULT);
}

function pqt_crm_needs_rehash($hash) {
	return password_needs_rehash($hash, defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_DEFAULT);
}

/** Password rules. Returns an error or ''. */
function pqt_crm_password_problem($pw, $account = null) {
	if (strlen($pw) < 10) return 'The password must be at least 10 characters.';
	if (strlen($pw) > 200) return 'The password is too long.';
	if (!preg_match('/[A-Za-z]/', $pw) || !preg_match('/\d/', $pw)) return 'Use letters and numbers in the password.';
	if ($account && (strtolower($pw) === $account->username || strtolower($pw) === $account->email)) return 'The password cannot be your username or email.';
	return '';
}

/**
 * Save a new password. Signs the person out everywhere (except $keep_session) and cancels any open
 * reset or invitation links.
 */
function pqt_crm_set_password($id, $pw, $keep_session = 0) {
	pqt_crm_update_account($id, ['pass_hash' => pqt_crm_hash_password($pw), 'pass_changed_at' => pqt_crm_now()]);
	pqt_crm_revoke_sessions($id, $keep_session);
	pqt_crm_tokens_cancel($id, ['reset', 'setup']);
}

/* ---------- avatars ---------- */

function pqt_crm_avatar($a, $class = '') {
	$src = !empty($a->avatar_id) ? wp_get_attachment_image_url((int) $a->avatar_id, 'thumbnail') : '';
	if ($src) return '<img class="avatar ' . esc_attr($class) . '" src="' . esc_url($src) . '" alt="" width="40" height="40" loading="lazy">';
	$palette = ['#033b8e', '#0b4bb0', '#12805c', '#b97c06', '#6b3fa0', '#c4232a'];
	$bg = $palette[((int) ($a->id ?? 0)) % count($palette)];
	return '<span class="avatar ' . esc_attr($class) . '" style="background:' . esc_attr($bg) . ';color:#fff">' . esc_html(pqt_crm_initials($a->display_name ?? '')) . '</span>';
}

/** Save an uploaded profile photo (JPG, PNG or WebP, up to 2 MB). Returns an error or ''. */
function pqt_crm_save_avatar($account_id) {
	if (empty($_FILES['avatar']['name'])) return '';
	$f = $_FILES['avatar'];
	if ($f['error'] !== UPLOAD_ERR_OK) return 'The photo could not be uploaded.';
	if ($f['size'] > 2 * MB_IN_BYTES) return 'The photo must be smaller than 2 MB.';
	$type = wp_check_filetype_and_ext($f['tmp_name'], $f['name'], ['jpg|jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp']);
	if (empty($type['type'])) return 'Please upload a JPG, PNG or WebP photo.';
	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/image.php';
	require_once ABSPATH . 'wp-admin/includes/media.php';
	$id = media_handle_upload('avatar', 0, ['post_title' => 'CRM profile photo'], ['test_form' => false, 'mimes' => ['jpg|jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp']]);
	if (is_wp_error($id)) return $id->get_error_message();
	pqt_crm_remove_avatar($account_id);
	pqt_crm_update_account($account_id, ['avatar_id' => $id]);
	return '';
}

function pqt_crm_remove_avatar($account_id) {
	$a = pqt_crm_account($account_id);
	if ($a && $a->avatar_id) wp_delete_attachment((int) $a->avatar_id, true);
	pqt_crm_update_account($account_id, ['avatar_id' => 0]);
}

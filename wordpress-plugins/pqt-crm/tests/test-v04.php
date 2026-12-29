<?php
defined('ABSPATH') || exit; // run with: wp eval-file (staging only)
/**
 * PQT CRM v0.4 regression tests (staging only). Run: wp eval-file t.php
 * Creates temporary test accounts with random passwords (never printed), runs HTTP and in-process
 * checks, then removes every test account and restores the real Supervisor.
 */
global $wpdb, $R, $PW, $IDS, $base;
if (strpos(home_url(), 'staging.') === false) { echo "STAGING ONLY\n"; return; }
add_filter('pre_wp_mail', fn() => true); // no real emails from in-process tests

$R = []; $PW = []; $IDS = [];
function ok($name, $cond, $info = '') { global $R; $R[] = [$name, (bool) $cond]; echo ($cond ? 'PASS ' : 'FAIL ') . $name . ($info && !$cond ? ' :: ' . $info : '') . "\n"; }
$base = home_url();

$acc = pqt_crm_table('crm_accounts');
$owner0 = pqt_crm_owner();

function http($method, $path, $body = [], $jar = []) {
	global $base;
	$cookies = [];
	foreach ($jar as $k => $v) $cookies[] = new WP_Http_Cookie(['name' => $k, 'value' => $v]);
	$r = wp_remote_request(strpos($path, 'http') === 0 ? $path : $base . $path, ['method' => $method, 'body' => $body ?: null, 'cookies' => $cookies, 'redirection' => 0, 'timeout' => 30, 'sslverify' => false]);
	if (is_wp_error($r)) return ['code' => 0, 'body' => $r->get_error_message(), 'loc' => '', 'set' => [], 'raw' => []];
	$set = [];
	foreach (wp_remote_retrieve_cookies($r) as $c) $set[$c->name] = $c->value;
	return ['code' => wp_remote_retrieve_response_code($r), 'body' => wp_remote_retrieve_body($r), 'loc' => wp_remote_retrieve_header($r, 'location'), 'set' => $set, 'raw' => wp_remote_retrieve_headers($r)];
}
function field($html, $name) { return preg_match('/name="' . preg_quote($name, '/') . '" value="([^"]*)"/', $html, $m) ? html_entity_decode($m[1]) : ''; }
function login($user, $pw) {
	$g = http('GET', '/crm/login/');
	$r = http('POST', '/crm/login/', ['log' => $user, 'pwd' => $pw, '_ft' => field($g['body'], '_ft'), 'redirect_to' => '']);
	return $r;
}
function sid($r) { return $r['set']['__Host-pqtcrm_sid'] ?? ''; }
function jar($sid) { return ['__Host-pqtcrm_sid' => $sid]; }
function mk($u, $role, $name) {
	global $PW, $IDS;
	$pw = 'T' . bin2hex(random_bytes(9)) . '7x';
	$id = pqt_crm_create_account(['username' => $u, 'email' => $u . '@example.test', 'display_name' => $name, 'role' => $role, 'password' => $pw]);
	$PW[$u] = $pw; $IDS[$u] = $id;
	return $id;
}

try {
	// ---------- setup: temporary owner for testing (the real Supervisor is set aside, then restored) ----------
	$wpdb->update($acc, ['role' => 'pqt_admin'], ['id' => $owner0->id]);
	mk('t-owner', 'pqt_super', 'Tara Owner');
	mk('t-admin', 'pqt_admin', 'Adil Admin');
	mk('t-admin2', 'pqt_admin', 'Asma Admin');
	mk('t-manager', 'pqt_manager', 'Maha Manager');
	mk('t-agent', 'pqt_agent', 'Ali Agent');
	mk('t-agent2', 'pqt_agent', 'Bilal Agent');
	ok('setup: exactly one owner', (int) $wpdb->get_var("SELECT COUNT(*) FROM $acc WHERE role='pqt_super'") === 1);

	// ---------- 1. WordPress admin login gives no CRM access ----------
	$exp = time() + 3600;
	$wpj = [LOGGED_IN_COOKIE => wp_generate_auth_cookie(1, $exp, 'logged_in'), SECURE_AUTH_COOKIE => wp_generate_auth_cookie(1, $exp, 'secure_auth')];
	$r = http('GET', '/crm/', [], $wpj);
	ok('WP admin cookie: /crm/ redirects to CRM login', $r['code'] === 302 && strpos($r['loc'], '/crm/login/') !== false, $r['code'] . ' ' . $r['loc']);
	$r = http('GET', '/crm/team/', [], $wpj);
	ok('WP admin cookie: /crm/team/ redirects to CRM login', $r['code'] === 302 && strpos($r['loc'], '/crm/login/') !== false);
	$r = http('POST', '/crm/team/', ['do' => 'add'], $wpj);
	ok('WP admin cookie: POST /crm/team/ gets 401', $r['code'] === 401);
	$r = http('GET', '/crm/member-dashboard/?id=' . $IDS['t-agent'], [], $wpj);
	ok('WP admin cookie: preview URL redirects to CRM login', $r['code'] === 302);
	ok('WP admin role has no CRM capability', !user_can(1, 'pqt_access') && !get_role('pqt_admin'));
	ok('No WordPress user has an old CRM role', count(get_users(['role__in' => ['pqt_admin', 'pqt_manager', 'pqt_agent', 'pqt_auto'], 'fields' => 'ID'])) === 0);

	// ---------- 2. CRM login, cookie and headers ----------
	$r = login('t-owner', $PW['t-owner']);
	$own = sid($r);
	ok('Owner CRM login succeeds', $r['code'] === 302 && $own !== '', $r['code']);
	$sc = implode(' ', (array) ($r['raw']['set-cookie'] ?? []));
	ok('Session cookie is __Host-, Secure, HttpOnly, SameSite=Lax', stripos($sc, '__Host-pqtcrm_sid') !== false && stripos($sc, 'secure') !== false && stripos($sc, 'httponly') !== false && stripos($sc, 'samesite=lax') !== false, $sc);
	ok('Database stores only a hash of the session token', (int) $wpdb->get_var($wpdb->prepare('SELECT COUNT(*) FROM ' . pqt_crm_table('crm_sessions') . ' WHERE token_hash = %s', $own)) === 0 && (int) $wpdb->get_var($wpdb->prepare('SELECT COUNT(*) FROM ' . pqt_crm_table('crm_sessions') . ' WHERE token_hash = %s', hash('sha256', $own))) === 1);
	$r = http('GET', '/crm/', [], jar($own));
	ok('Owner sees own overview', $r['code'] === 200 && strpos($r['body'], 'Tara') !== false && strpos($r['body'], 'CRM Supervisor') !== false);
	ok('CRM page is no-store', stripos((string) ($r['raw']['cache-control'] ?? ''), 'no-store') !== false);
	$r = http('GET', '/wp-admin/', [], jar($own));
	ok('CRM session gives no wp-admin access', $r['code'] === 302 && strpos($r['loc'], 'wp-login.php') !== false, $r['code'] . ' ' . $r['loc']);
	$r = login('t-owner', 'wrong-password-1');
	ok('Wrong password: generic error', strpos($r['body'], 'do not match') !== false);
	$r = login('nobody-here', 'x1234567890');
	ok('Unknown user: same generic error', strpos($r['body'], 'do not match') !== false);
	for ($i = 0; $i < 6; $i++) $r = login('lock-test-user', 'bad-pass-123');
	ok('Rate limit: locked after 5 failures', strpos($r['body'], 'Too many attempts') !== false);
	ok('Login with the WP admin username does not work', strpos(login(get_userdata(1)->user_login, 'x1234567890')['body'], 'do not match') !== false);

	// ---------- 3. Preview is read-only and scoped to one page ----------
	$r = http('GET', '/crm/member-dashboard/?id=' . $IDS['t-agent'], [], jar($own));
	$b = $r['body'];
	ok('Owner preview: 200 with "Viewing Ali Agent\'s dashboard"', $r['code'] === 200 && strpos($b, "Viewing Ali Agent's dashboard") !== false, substr(strip_tags($b), 0, 200));
	ok('Preview shows "Read-only preview" label', strpos($b, 'Read-only preview') !== false);
	ok('Preview header still shows the owner', strpos($b, 'role-badge--pqt_super') !== false && strpos($b, 't-owner@example.test') !== false);
	ok('Preview has no forms or actions', stripos($b, '<form method="post"') === false && strpos($b, 'name="do"') === false);
	ok('Preview does not greet as the member', strpos($b, 'Good morning, Ali') === false && strpos($b, 'Good afternoon, Ali') === false && strpos($b, 'Good evening, Ali') === false);
	ok('Preview sets no cookie', empty($r['raw']['set-cookie']));
	$r = http('GET', '/crm/account/', [], jar($own));
	$prof = substr($r['body'], (int) strpos($r['body'], 'class="profile"'), 1500);
	ok('After preview, My account is the owner\'s own', strpos($prof, 't-owner@example.test') !== false && strpos($prof, 'Ali Agent') === false && strpos($r['body'], 'Read-only preview') === false);
	$r = http('GET', '/crm/', [], jar($own));
	ok('After preview, Overview is the owner\'s own', strpos($r['body'], 'Tara') !== false && strpos($r['body'], 'Read-only preview') === false);
	$r = http('GET', '/crm/activity/', [], jar($own));
	ok('After preview, Activity log has no preview banner', $r['code'] === 200 && strpos($r['body'], 'Read-only preview') === false && strpos($r['body'], 'opened a read-only dashboard preview') !== false);
	$r = http('GET', '/crm/bin/', [], jar($own));
	ok('After preview, Bin is the owner\'s', $r['code'] === 200 && strpos($r['body'], 'Read-only preview') === false);
	$csrf = field(http('GET', '/crm/member/?id=' . $IDS['t-agent'], [], jar($own))['body'], '_csrf');
	$r = http('POST', '/crm/member-dashboard/?id=' . $IDS['t-agent'], ['do' => 'trash', 'user_id' => $IDS['t-agent'], '_csrf' => $csrf], jar($own));
	ok('POST to preview is rejected (405) and changes nothing', $r['code'] === 405 && pqt_crm_account($IDS['t-agent'])->status === 'active');
	$r = http('GET', '/crm/member-dashboard/?id=' . $IDS['t-agent2'], [], jar($own));
	ok('Switching to a second member shows only that member', strpos($r['body'], 'Bilal Agent') !== false && strpos($r['body'], 'Ali Agent') === false);
	$r = http('GET', '/crm/member-dashboard/?id=' . $IDS['t-owner'], [], jar($own));
	ok('Cannot preview yourself', $r['code'] === 403);
	$r = http('GET', '/crm/member-dashboard/?id=999999', [], jar($own));
	ok('Unknown id: denied, no fallback', $r['code'] === 403 && strpos($r['body'], 'not available') !== false);
	$r = http('GET', '/crm/member-dashboard/', [], jar($own));
	ok('Missing id: denied, no fallback', $r['code'] === 403);
	$r = http('GET', '/crm/return/', [], jar($own));
	ok('Old /crm/return/ route is gone', $r['code'] === 404);

	echo 'CHK own ' . http('GET', '/crm/', [], jar($own))['code'] . "\n";
	// ---------- 4. Admin scope ----------
	$adm = sid(login('t-admin', $PW['t-admin']));
	ok('Admin login', $adm !== '');
	ok('Admin can preview a Manager', http('GET', '/crm/member-dashboard/?id=' . $IDS['t-manager'], [], jar($adm))['code'] === 200);
	ok('Admin cannot preview the Supervisor', http('GET', '/crm/member-dashboard/?id=' . $IDS['t-owner'], [], jar($adm))['code'] === 403);
	ok('Admin cannot preview another Admin', http('GET', '/crm/member-dashboard/?id=' . $IDS['t-admin2'], [], jar($adm))['code'] === 403);
	$r = http('GET', '/crm/member/?id=' . $IDS['t-owner'], [], jar($adm));
	ok('Admin cannot open the Supervisor\'s management page', strpos($r['body'], 'You do not have access') !== false);
	$tc = field(http('GET', '/crm/team/', [], jar($adm))['body'], '_csrf');
	$r = http('POST', '/crm/member/?id=' . $IDS['t-owner'], ['do' => 'role', 'role' => 'pqt_agent', 'user_id' => $IDS['t-owner'], '_csrf' => $tc], jar($adm));
	ok('Admin cannot change the Supervisor\'s role', pqt_crm_account($IDS['t-owner'])->role === 'pqt_super' && strpos($r['body'], 'cannot change this account') !== false);
	foreach (['disable', 'trash', 'password'] as $d) http('POST', '/crm/member/', ['do' => $d, 'password' => 'Abcdefgh1234', 'user_id' => $IDS['t-owner'], '_csrf' => $tc], jar($adm));
	$o = pqt_crm_account($IDS['t-owner']);
	ok('Admin cannot deactivate, delete or reset the Supervisor', $o->status === 'active' && password_verify($PW['t-owner'], $o->pass_hash));
	http('POST', '/crm/member/', ['do' => 'disable', 'user_id' => $IDS['t-admin2'], '_csrf' => $tc], jar($adm));
	ok('Admin cannot deactivate another Admin', pqt_crm_account($IDS['t-admin2'])->status === 'active');
	$r = http('POST', '/crm/team/', ['do' => 'add', 'name' => 'X', 'email' => 'x1@example.test', 'username' => 'x-one', 'role' => 'pqt_admin', 'password' => 'Abcdefgh1234', '_csrf' => $tc], jar($adm));
	ok('Admin can create another Admin', (bool) pqt_crm_account_by_login('x-one'));
	$r = http('POST', '/crm/team/', ['do' => 'add', 'name' => 'X', 'email' => 'x2@example.test', 'username' => 'x-two', 'role' => 'pqt_super', 'password' => 'Abcdefgh1234', '_csrf' => $tc], jar($adm));
	ok('Admin cannot create a Supervisor', !pqt_crm_account_by_login('x-two'));
	$r = http('POST', '/crm/member/', ['do' => 'role', 'role' => 'pqt_super', 'user_id' => $IDS['t-agent'], '_csrf' => $tc], jar($adm));
	ok('Admin cannot promote anyone to Supervisor', pqt_crm_account($IDS['t-agent'])->role === 'pqt_agent');
	$r = http('POST', '/crm/member/', ['do' => 'role', 'role' => 'pqt_manager', 'user_id' => $IDS['t-agent'], '_csrf' => 'bad'], jar($adm));
	ok('CSRF: bad token is refused', pqt_crm_account($IDS['t-agent'])->role === 'pqt_agent' && strpos($r['body'], 'session expired') !== false);
	$oc = field(http('GET', '/crm/team/', [], jar($own))['body'], '_csrf');
	$r = http('POST', '/crm/member/', ['do' => 'role', 'role' => 'pqt_manager', 'user_id' => $IDS['t-agent'], '_csrf' => $oc], jar($adm));
	ok('CSRF: another user\'s token is refused', pqt_crm_account($IDS['t-agent'])->role === 'pqt_agent');

	echo 'CHK own ' . http('GET', '/crm/', [], jar($own))['code'] . "\n";
	// ---------- 5. Manager and Team Member scope ----------
	$man = sid(login('t-manager', $PW['t-manager']));
	$r = http('GET', '/crm/team/', [], jar($man));
	ok('Manager: Team list shows Preview but no Manage or Add', $r['code'] === 200 && strpos($r['body'], 'Ali Agent') !== false && strpos($r['body'], '/crm/member/?id=') === false && strpos($r['body'], 'Add a team member') === false);
	ok('Manager: list hides higher roles', strpos($r['body'], 'Adil Admin') === false && strpos($r['body'], 'Tara Owner') === false);
	ok('Manager can preview a Team Member', http('GET', '/crm/member-dashboard/?id=' . $IDS['t-agent'], [], jar($man))['code'] === 200);
	ok('Manager cannot preview an Admin', http('GET', '/crm/member-dashboard/?id=' . $IDS['t-admin'], [], jar($man))['code'] === 403);
	ok('Manager cannot open member management', http('GET', '/crm/member/?id=' . $IDS['t-agent'], [], jar($man))['code'] === 403);
	ok('Manager cannot open Bin', http('GET', '/crm/bin/', [], jar($man))['code'] === 403);
	$mc = field(http('GET', '/crm/account/', [], jar($man))['body'], '_csrf');
	http('POST', '/crm/team/', ['do' => 'disable', 'user_id' => $IDS['t-agent'], '_csrf' => $mc], jar($man));
	ok('Manager cannot deactivate by direct POST', pqt_crm_account($IDS['t-agent'])->status === 'active');
	$ag = sid(login('t-agent', $PW['t-agent']));
	ok('Team Member: Team page denied', http('GET', '/crm/team/', [], jar($ag))['code'] === 403);
	ok('Team Member: cannot preview a peer', http('GET', '/crm/member-dashboard/?id=' . $IDS['t-agent2'], [], jar($ag))['code'] === 403);
	ok('Team Member: activity log denied', http('GET', '/crm/activity/', [], jar($ag))['code'] === 403);
	ok('Team Member: own account works', strpos(http('GET', '/crm/account/', [], jar($ag))['body'], 't-agent') !== false);

	echo 'CHK own ' . http('GET', '/crm/', [], jar($own))['code'] . "\n";
	// ---------- 6. No password is ever revealed ----------
	$pages = ['/crm/', '/crm/team/', '/crm/account/', '/crm/activity/', '/crm/bin/', '/crm/member/?id=' . $IDS['t-agent'], '/crm/member-dashboard/?id=' . $IDS['t-agent']];
	$leak = false;
	foreach ($pages as $p) { $h = http('GET', $p, [], jar($own))['body']; foreach ($PW as $pw) if (strpos($h, $pw) !== false) $leak = true; if (preg_match('/type="password"[^>]*readonly|readonly[^>]*type="password"|\$argon2|\$2y\$/', $h)) $leak = true; }
	ok('No page shows any password or hash', !$leak);
	ok('No reversible password copies remain', (int) $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM $wpdb->usermeta WHERE meta_key = %s", 'pqt_pw_vault')) === 0);
	$logs = $wpdb->get_col('SELECT details FROM ' . pqt_crm_table('activity'));
	$leak = false; foreach ($logs as $l) foreach ($PW as $pw) if (strpos((string) $l, $pw) !== false) $leak = true;
	ok('Activity log contains no passwords', !$leak);
	ok('Hashes are Argon2id', strpos(pqt_crm_account($IDS['t-agent'])->pass_hash, '$argon2id$') === 0);

	echo 'CHK own ' . http('GET', '/crm/', [], jar($own))['code'] . "\n";
	// ---------- 7. Role change and deactivation end sessions ----------
	$r = http('POST', '/crm/member/', ['do' => 'role', 'role' => 'pqt_auto', 'user_id' => $IDS['t-agent'], '_csrf' => $oc], jar($own));
	ok('Owner changes a role', pqt_crm_account($IDS['t-agent'])->role === 'pqt_auto');
	ok('Role change signs that person out', http('GET', '/crm/', [], jar($ag))['code'] === 302);
	$a2 = sid(login('t-agent2', $PW['t-agent2']));
	http('POST', '/crm/member/', ['do' => 'disable', 'user_id' => $IDS['t-agent2'], '_csrf' => $oc], jar($own));
	ok('Deactivation signs out at once', http('GET', '/crm/', [], jar($a2))['code'] === 302);
	ok('Deactivated account cannot sign in', sid(login('t-agent2', $PW['t-agent2'])) === '');
	ok('Deactivated member cannot be previewed', http('GET', '/crm/member-dashboard/?id=' . $IDS['t-agent2'], [], jar($own))['code'] === 403);

	echo 'CHK own ' . http('GET', '/crm/', [], jar($own))['code'] . "\n";
	// ---------- 8. Password reset links ----------
	$ag = sid(login('t-agent', $PW['t-agent']));
	$raw = pqt_crm_token_issue($IDS['t-agent'], 'reset');
	$g = http('GET', '/crm/reset/?t=' . $raw);
	ok('Reset link opens the form', strpos($g['body'], 'name="password2"') !== false);
	$new = 'N' . bin2hex(random_bytes(8)) . '9q';
	$r = http('POST', '/crm/reset/?t=' . $raw, ['password' => $new, 'password2' => $new, '_ft' => field($g['body'], '_ft')]);
	ok('Reset link saves a new password', strpos($r['body'], 'Your password is saved') !== false && password_verify($new, pqt_crm_account($IDS['t-agent'])->pass_hash));
	$r = http('POST', '/crm/reset/?t=' . $raw, ['password' => $new . 'b', 'password2' => $new . 'b', '_ft' => field($g['body'], '_ft')]);
	ok('Reset link cannot be used twice', !password_verify($new . 'b', pqt_crm_account($IDS['t-agent'])->pass_hash));
	ok('Reset signs out old sessions', http('GET', '/crm/', [], jar($ag))['code'] === 302);
	$PW['t-agent'] = $new;
	ok('Login with the new password works', sid(login('t-agent', $new)) !== '');
	$raw2 = pqt_crm_token_issue($IDS['t-agent'], 'reset');
	$wpdb->query($wpdb->prepare('UPDATE ' . pqt_crm_table('crm_tokens') . ' SET expires_at = %s WHERE token_hash = %s', gmdate('Y-m-d H:i:s', time() - 60), hash('sha256', $raw2)));
	ok('Expired reset link is refused', strpos(http('GET', '/crm/reset/?t=' . $raw2)['body'], 'expired or was already used') !== false);
	$raw3 = pqt_crm_token_issue($IDS['t-agent'], 'reset'); $raw4 = pqt_crm_token_issue($IDS['t-agent'], 'reset');
	ok('A newer reset link cancels the older one', !pqt_crm_token_find($raw3, 'reset') && pqt_crm_token_find($raw4, 'reset'));
	$g = http('GET', '/crm/forgot/');
	$r1 = http('POST', '/crm/forgot/', ['who' => 'nobody-at-all', '_ft' => field($g['body'], '_ft')]);
	ok('Forgot password: generic answer for unknown accounts', strpos($r1['body'], 'If that account exists') !== false);
	$_SERVER['REMOTE_ADDR'] = '198.51.100.7'; $_POST = ['who' => 't-manager', '_ft' => pqt_crm_form_token('forgot')];
	$n = pqt_crm_handle_password_request();
	ok('Forgot password: same answer for real accounts, link issued', strpos($n[1], 'If that account exists') === 0 && pqt_crm_token_open($IDS['t-manager'], 'reset'));

	echo 'CHK own ' . http('GET', '/crm/', [], jar($own))['code'] . "\n";
	// ---------- 9. Own password change keeps this device only ----------
	$m1 = sid(login('t-manager', $PW['t-manager'])); $m2 = sid(login('t-manager', $PW['t-manager']));
	$c = field(http('GET', '/crm/account/', [], jar($m1))['body'], '_csrf');
	$np = 'M' . bin2hex(random_bytes(8)) . '4z';
	$r = http('POST', '/crm/account/', ['do' => 'password', 'current' => 'wrong', 'password' => $np, 'password2' => $np, '_csrf' => $c], jar($m1));
	ok('Own password change needs the current password', strpos($r['body'], 'current password is not correct') !== false);
	$r = http('POST', '/crm/account/', ['do' => 'password', 'current' => $PW['t-manager'], 'password' => $np, 'password2' => $np, '_csrf' => $c], jar($m1));
	ok('Own password change works', password_verify($np, pqt_crm_account($IDS['t-manager'])->pass_hash));
	ok('...this device stays signed in', http('GET', '/crm/', [], jar($m1))['code'] === 200);
	ok('...other devices are signed out', http('GET', '/crm/', [], jar($m2))['code'] === 302);
	ok('CRM password change does not touch WordPress users', (int) $wpdb->get_var("SELECT COUNT(*) FROM $wpdb->users") > 0 && !get_user_by('login', 't-manager'));

	echo 'CHK own ' . http('GET', '/crm/', [], jar($own))['code'] . "\n";
	// ---------- 10. Ownership transfer ----------
	$c = field(http('GET', '/crm/account/', [], jar($own))['body'], '_csrf');
	$r = http('POST', '/crm/account/', ['do' => 'transfer', 'to' => $IDS['t-admin'], 'outcome' => 'pqt_admin', 'confirm' => 1, 'current' => 'wrong-pass-1', '_csrf' => $c], jar($own));
	ok('Transfer needs the owner to re-enter their password', strpos($r['body'], 'current password is not correct') !== false && !pqt_crm_pending_transfer());
	$r = http('GET', '/crm/account/', [], jar($own));
	ok('Owner sees the Transfer CRM ownership section', strpos($r['body'], 'Transfer CRM ownership') !== false && strpos($r['body'], 'Adil Admin') !== false);
	ok('Non-owners do not see the transfer section', strpos(http('GET', '/crm/account/', [], jar($m1))['body'], 'Transfer CRM ownership') === false);
	$o2 = pqt_crm_account($IDS['t-owner']);
	$GLOBALS['__me'] = $o2;
	$_POST = ['to' => $IDS['t-admin'], 'outcome' => 'pqt_admin', 'confirm' => 1];
	$n = pqt_crm_transfer_start($o2);
	ok('Transfer start (owner)', $n[0] === 'success', $n[1]);
	$tok = pqt_crm_pending_transfer();
	$_POST = ['to' => $IDS['t-admin'], 'outcome' => 'pqt_admin', 'confirm' => 1];
	ok('Non-owner cannot start a transfer', pqt_crm_transfer_start(pqt_crm_account($IDS['t-admin']))[0] === 'error');
	ok('Owner is unchanged while pending', pqt_crm_account($IDS['t-owner'])->role === 'pqt_super' && pqt_crm_account($IDS['t-admin'])->role === 'pqt_admin');
	// accept over HTTP (link page)
	$traw = pqt_crm_token_issue($IDS['t-admin'], 'transfer', ['from' => (int) $IDS['t-owner'], 'outcome' => 'pqt_admin'], $IDS['t-owner']);
	ok('Issuing a new offer cancels the previous one', !pqt_crm_token_find('x', 'transfer') && (int) $wpdb->get_var($wpdb->prepare('SELECT COUNT(*) FROM ' . pqt_crm_table('crm_tokens') . ' WHERE type=%s AND used_at IS NULL', 'transfer')) === 1);
	$g = http('GET', '/crm/accept-transfer/?t=' . $traw);
	ok('Accept page shows who offers and what happens', strpos($g['body'], 'Tara Owner') !== false && strpos($g['body'], 'Become Admin - PQT CRM') !== false);
	$tp = 'O' . bin2hex(random_bytes(8)) . '3k';
	$r = http('POST', '/crm/accept-transfer/?t=' . $traw, ['do' => 'accept', 'password' => $tp, 'password2' => $tp, '_ft' => field($g['body'], '_ft')]);
	ok('Accept without ticking confirm is refused', pqt_crm_account($IDS['t-admin'])->role === 'pqt_admin');
	$r = http('POST', '/crm/accept-transfer/?t=' . $traw, ['do' => 'accept', 'password' => $tp, 'password2' => $tp, 'confirm' => 1, '_ft' => field($g['body'], '_ft')]);
	ok('Transfer accepted', strpos($r['body'], 'You are now the CRM Supervisor') !== false, substr(strip_tags($r['body']), 0, 300));
	ok('Exactly one owner after transfer (the recipient)', (int) $wpdb->get_var("SELECT COUNT(*) FROM $acc WHERE role='pqt_super'") === 1 && pqt_crm_account($IDS['t-admin'])->role === 'pqt_super');
	ok('Former owner got the chosen role', pqt_crm_account($IDS['t-owner'])->role === 'pqt_admin');
	ok('Former owner\'s session was revoked', http('GET', '/crm/', [], jar($own))['code'] === 302);
	ok('Recipient\'s old session was revoked', http('GET', '/crm/', [], jar($adm))['code'] === 302);
	ok('Recipient signs in with the password they chose', sid(login('t-admin', $tp)) !== '');
	$PW['t-admin'] = $tp;
	$r = http('POST', '/crm/accept-transfer/?t=' . $traw, ['do' => 'accept', 'password' => $tp, 'password2' => $tp, 'confirm' => 1, '_ft' => field($g['body'], '_ft')]);
	ok('Transfer link cannot be reused', strpos($r['body'], 'expired, was cancelled or was already used') !== false);
	ok('Transfer is in the audit log with both ids', (bool) $wpdb->get_var($wpdb->prepare('SELECT id FROM ' . pqt_crm_table('activity') . ' WHERE action=%s AND user_id=%d AND subject_id=%d', 'transfer_done', $IDS['t-admin'], $IDS['t-owner'])));
	// cancel
	$n2 = pqt_crm_account($IDS['t-admin']);
	$_POST = ['to' => $IDS['t-manager'], 'outcome' => 'pqt_manager', 'confirm' => 1];
	pqt_crm_transfer_start($n2);
	$pend = pqt_crm_pending_transfer();
	pqt_crm_transfer_cancel($n2);
	ok('Cancelled transfer leaves no open link', !pqt_crm_pending_transfer() && pqt_crm_account($IDS['t-manager'])->role === 'pqt_manager');
	// race: owner changed before acceptance
	$raw5 = pqt_crm_token_issue($IDS['t-manager'], 'transfer', ['from' => (int) $IDS['t-owner'], 'outcome' => 'pqt_admin']);
	$_SERVER['REMOTE_ADDR'] = '198.51.100.8';
	$_POST = ['do' => 'accept', 'password' => 'Zz' . bin2hex(random_bytes(6)) . '1', 'confirm' => 1, '_ft' => pqt_crm_form_token('accept')]; $_POST['password2'] = $_POST['password'];
	$res = pqt_crm_handle_accept_transfer(pqt_crm_token_find($raw5, 'transfer'));
	ok('Offer from someone who is no longer owner fails safely', $res[0] === 'error' && (int) $wpdb->get_var("SELECT COUNT(*) FROM $acc WHERE role='pqt_super'") === 1);
	// decline
	$_POST = ['to' => $IDS['t-manager'], 'outcome' => 'pqt_admin', 'confirm' => 1];
	pqt_crm_transfer_start($n2);
	$dt = pqt_crm_token_issue($IDS['t-manager'], 'transfer', ['from' => (int) $IDS['t-admin'], 'outcome' => 'pqt_admin']);
	$_POST = ['do' => 'decline', '_ft' => pqt_crm_form_token('accept')];
	$res = pqt_crm_handle_accept_transfer(pqt_crm_token_find($dt, 'transfer'));
	ok('Decline leaves ownership unchanged', $res[0] === 'success' && pqt_crm_account($IDS['t-admin'])->role === 'pqt_super');

	// ---------- 11. Website still normal ----------
	ok('Public homepage still loads', http('GET', '/')['code'] === 200);
	ok('CRM login page loads', http('GET', '/crm/login/')['code'] === 200);
} catch (Throwable $e) {
	ok('No crash', false, $e->getMessage() . ' @' . $e->getFile() . ':' . $e->getLine());
} finally {
	// ---------- cleanup: remove test accounts and their data, restore the real Supervisor ----------
	$IDS = $wpdb->get_col("SELECT id FROM $acc WHERE email LIKE '%@example.test'");
	$ids = implode(',', array_map('intval', $IDS)) ?: '0';
	$wpdb->query('DELETE FROM ' . pqt_crm_table('crm_sessions') . " WHERE account_id IN ($ids)");
	$wpdb->query('DELETE FROM ' . pqt_crm_table('crm_tokens') . " WHERE account_id IN ($ids)");
	$wpdb->query("DELETE FROM " . pqt_crm_table('activity') . " WHERE legacy = 0 AND (user_id IN ($ids) OR subject_id IN ($ids) OR action IN ('login_failed','login_locked','password_request'))");
	$wpdb->query("DELETE FROM $acc WHERE id IN ($ids)");
	$wpdb->query("DELETE FROM " . pqt_crm_table('crm_accounts') . " WHERE username IN ('x-one','x-two')");
	$wpdb->update($acc, ['role' => 'pqt_super', 'status' => 'active'], ['id' => $owner0->id]);
	$wpdb->query("DELETE FROM $wpdb->options WHERE option_name LIKE '\\_transient%pqt\\_crm\\_rl\\_%'");
	$pass = count(array_filter($R, fn($x) => $x[1]));
	echo "\nRESULT: $pass / " . count($R) . " passed\n";
	echo 'Owners now: ' . (int) $wpdb->get_var("SELECT COUNT(*) FROM $acc WHERE role='pqt_super'") . ' · accounts: ' . (int) $wpdb->get_var("SELECT COUNT(*) FROM $acc") . "\n";
}

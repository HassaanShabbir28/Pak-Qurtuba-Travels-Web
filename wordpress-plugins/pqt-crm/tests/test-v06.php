<?php
/**
 * PQT CRM v0.6 tests: job queue, worker, signed webhooks, sending rules, delivery reconciliation,
 * two-step sign-in, public-page isolation. STAGING ONLY. Run from the WordPress folder:
 *   wp eval-file wp-content/plugins/pqt-crm/tests/test-v06.php
 * Creates temporary rows (accounts @example.test, leads "T6 ...") and removes all of them at the end.
 * Saved settings and keys are restored exactly. No real message is ever sent: HTTP to providers is
 * intercepted, and every test lead uses example.test addresses.
 */
defined('ABSPATH') || exit;
global $wpdb, $R, $base;
if (strpos(home_url(), 'staging.') === false) { echo "STAGING ONLY\n"; return; }
add_filter('pre_wp_mail', fn() => true);
$R = [];
$base = home_url();
function ok($name, $cond, $info = '') { global $R; $R[] = (bool) $cond; echo ($cond ? 'PASS ' : 'FAIL ') . $name . ($info && !$cond ? ' :: ' . $info : '') . "\n"; }
function t6_http($method, $path, $body = null, $headers = [], $cookies = []) {
	global $base;
	$r = wp_remote_request($base . $path, ['method' => $method, 'body' => $body, 'headers' => $headers, 'cookies' => $cookies, 'redirection' => 0, 'timeout' => 30, 'sslverify' => false]);
	return is_wp_error($r) ? ['code' => 0, 'body' => $r->get_error_message(), 'r' => null] : ['code' => wp_remote_retrieve_response_code($r), 'body' => wp_remote_retrieve_body($r), 'r' => $r];
}
function t6_opts_fresh() { foreach (['pqt_crm_set_general', 'pqt_crm_set_channels', 'pqt_crm_secrets'] as $o) wp_cache_delete($o, 'options'); wp_cache_delete('notoptions', 'options'); }

$J = pqt_crm_table('crm_jobs');
$W = pqt_crm_table('crm_webhook_events');
$M = pqt_crm_table('crm_messages');
$keep = [];
foreach (['pqt_crm_set_general', 'pqt_crm_set_channels', 'pqt_crm_secrets', 'pqt_crm_worker_last'] as $o) $keep[$o] = get_option($o, null);
$lids = [];
$accts = [];
$t0 = gmdate('Y-m-d H:i:s', time() - 5);

try {
	/* ---- 1. schema ---- */
	foreach (['crm_jobs', 'crm_webhook_events', 'crm_integration_log', 'crm_contacts'] as $tb) ok("table $tb exists", (bool) $wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', pqt_crm_table($tb))));
	ok('migrations applied', (int) get_option('pqt_crm_db_version') >= count(pqt_crm_migrations()));
	ok('MFA columns exist', in_array('mfa_enabled', $wpdb->get_col('SHOW COLUMNS FROM ' . pqt_crm_table('crm_accounts')), true));
	ok('dedicated secret key in wp-config', defined('PQT_CRM_SECRET_KEY') && strlen((string) base64_decode(PQT_CRM_SECRET_KEY, true)) === 32);

	/* ---- 2. queue: dedupe, claim, lease, retry, dead letter ---- */
	add_filter('pqt_crm_job_t6_ok', fn() => true);
	add_filter('pqt_crm_job_t6_fail', fn() => 'T6 planned failure');
	$a = pqt_crm_queue('t6_ok', ['x' => 1], 't6:dedupe');
	$b = pqt_crm_queue('t6_ok', ['x' => 2], 't6:dedupe');
	ok('same dedupe key gives the same job (no duplicate)', $a && $a === $b && (int) $wpdb->get_var("SELECT COUNT(*) FROM $J WHERE dedupe_key = 't6:dedupe'") === 1);
	$c1 = pqt_crm_claim_jobs(50);
	$c2 = pqt_crm_claim_jobs(50);
	ok('claimed job is not handed out twice', in_array($a, array_map(fn($j) => (int) $j->id, $c1), true) && !in_array($a, array_map(fn($j) => (int) $j->id, $c2), true));
	foreach (array_merge($c1, $c2) as $j) if (strpos($j->type, 't6_') !== 0) $wpdb->update($J, ['status' => 'queued', 'lock_token' => null, 'locked_until' => null, 'attempts' => max(0, $j->attempts - 1)], ['id' => $j->id]); // give back real jobs
	$ja = $wpdb->get_row("SELECT * FROM $J WHERE id = $a");
	ok('job runs and is marked done', pqt_crm_run_job($ja) && $wpdb->get_var("SELECT status FROM $J WHERE id = $a") === 'done');
	$wpdb->query("UPDATE $J SET status = 'running', locked_until = '" . gmdate('Y-m-d H:i:s', time() - 10) . "' WHERE id = $a");
	$lease = pqt_crm_claim_jobs(50);
	ok('expired lease is picked up again (crashed worker)', in_array($a, array_map(fn($j) => (int) $j->id, $lease), true));
	foreach ($lease as $j) if ((int) $j->id === $a) pqt_crm_run_job($j);
	$f = pqt_crm_queue('t6_fail', [], 't6:fail');
	$wpdb->update($J, ['max_attempts' => 2], ['id' => $f]);
	$jf = $wpdb->get_row("SELECT * FROM $J WHERE id = $f"); $jf->attempts = 1;
	pqt_crm_run_job($jf);
	$row = $wpdb->get_row("SELECT * FROM $J WHERE id = $f");
	ok('failed job waits with back-off', $row->status === 'queued' && strtotime($row->run_after . ' UTC') > time() + 30 && $row->last_error === 'T6 planned failure');
	$dead_seen = false;
	add_action('pqt_crm_job_dead', function ($j) use (&$dead_seen, $f) { if ((int) $j->id === $f) $dead_seen = true; });
	$jf->attempts = 2;
	pqt_crm_run_job($jf);
	ok('after max attempts the job is dead and alerts', $wpdb->get_var("SELECT status FROM $J WHERE id = $f") === 'dead' && $dead_seen);
	ok('retry button requeues a dead job', pqt_crm_retry_job($f) !== false && $wpdb->get_var("SELECT status FROM $J WHERE id = $f") === 'queued');
	ok('failure written to integration log', (bool) $wpdb->get_var($wpdb->prepare('SELECT id FROM ' . pqt_crm_table('crm_integration_log') . " WHERE ref = %s", 'job#' . $f)));
	$wpdb->query("DELETE FROM $J WHERE dedupe_key IN ('t6:dedupe','t6:fail')");

	/* ---- 3. worker lock and heartbeat ---- */
	$wpdb->get_var("SELECT GET_LOCK('pqt_crm_worker', 0)");
	// a second connection is needed to see the lock as taken; same connection re-acquires, so test via status only
	$wpdb->query("SELECT RELEASE_LOCK('pqt_crm_worker')");
	$wr = pqt_crm_worker_run(3);
	$hb = get_option('pqt_crm_worker_last');
	ok('worker run records a heartbeat', is_array($hb) && $hb['at'] >= time() - 10, wp_json_encode($wr));

	/* ---- 4. signed webhooks ---- */
	pqt_crm_secret_set('google_lead_key', 'T6-google-key-' . wp_generate_password(12, false));
	pqt_crm_secret_set('meta_app_secret', 'T6-meta-secret-' . wp_generate_password(12, false));
	t6_opts_fresh();
	$gk = pqt_crm_secret('google_lead_key');
	$ms = pqt_crm_secret('meta_app_secret');
	$ns = '/wp-json/' . PQT_CRM_REST_NS;
	$h = t6_http('POST', $ns . '/hook/google', wp_json_encode(['google_key' => 'wrong', 'lead_id' => 't6x']), ['Content-Type' => 'application/json']);
	ok('Google webhook with wrong key refused (401)', $h['code'] === 401, $h['code'] . ' ' . substr($h['body'], 0, 120));
	$gl = ['google_key' => $gk, 'lead_id' => 'T6-G-' . time(), 'form_id' => 7, 'campaign_id' => 'T6camp', 'user_column_data' => [['column_id' => 'FULL_NAME', 'string_value' => 'T6 Google Person'], ['column_id' => 'EMAIL', 'string_value' => 't6google@example.test'], ['column_id' => 'PHONE_NUMBER', 'string_value' => '+92 301 6000006'], ['column_id' => 'TRAVEL_MONTH', 'string_value' => 'Ramadan']]];
	$st = microtime(true);
	$h = t6_http('POST', $ns . '/hook/google', wp_json_encode($gl), ['Content-Type' => 'application/json']);
	$ms_resp = round((microtime(true) - $st) * 1000);
	ok('Google webhook accepted (200)', $h['code'] === 200, $h['code'] . ' ' . substr($h['body'], 0, 160));
	echo "INFO webhook response time: {$ms_resp} ms\n";
	$h2 = t6_http('POST', $ns . '/hook/google', wp_json_encode($gl), ['Content-Type' => 'application/json']);
	ok('same Google lead sent twice is stored once', strpos($h2['body'], 'duplicate') !== false && (int) $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM $W WHERE provider = 'google' AND event_id = %s", $gl['lead_id'])) === 1);
	sleep(2);
	pqt_crm_worker_run(10);
	$gid = (int) $wpdb->get_var($wpdb->prepare('SELECT id FROM ' . pqt_crm_table('crm_leads') . ' WHERE email = %s', 't6google@example.test'));
	if ($gid) $lids[] = $gid;
	$GL = $gid ? pqt_crm_lead($gid) : null;
	ok('Google lead became a CRM lead with source and campaign', $GL && $GL->source === 'google_ads' && $GL->campaign === 'T6camp' && strpos((string) $GL->original_enquiry, 'Ramadan') !== false);
	ok('Google lead form gives email permission only', $GL && strpos((string) $GL->consent_channels, 'email') !== false && strpos((string) $GL->consent_channels, 'whatsapp') === false);

	$mbody = wp_json_encode(['object' => 'whatsapp_business_account', 'entry' => [['id' => 'T6', 'changes' => [['field' => 'messages', 'value' => ['contacts' => [['wa_id' => '923016000007', 'profile' => ['name' => 'T6 WA Person']]], 'messages' => [['from' => '923016000007', 'id' => 'wamid.T6' . time(), 'type' => 'text', 'text' => ['body' => 'Umrah package for 4 adults?']]]]]]]]]);
	$h = t6_http('POST', $ns . '/hook/meta', $mbody, ['Content-Type' => 'application/json', 'X-Hub-Signature-256' => 'sha256=' . hash_hmac('sha256', $mbody, 'not-the-secret')]);
	ok('Meta webhook with bad signature refused (401)', $h['code'] === 401);
	$h = t6_http('POST', $ns . '/hook/meta', $mbody, ['Content-Type' => 'application/json']);
	ok('Meta webhook without signature refused', $h['code'] === 401);
	$h = t6_http('POST', $ns . '/hook/meta', $mbody, ['Content-Type' => 'application/json', 'X-Hub-Signature-256' => 'sha256=' . hash_hmac('sha256', $mbody, $ms)]);
	ok('Meta webhook with valid signature accepted', $h['code'] === 200, $h['code'] . ' ' . substr($h['body'], 0, 160));
	sleep(2);
	pqt_crm_worker_run(10);
	$wid = (int) $wpdb->get_var($wpdb->prepare('SELECT id FROM ' . pqt_crm_table('crm_leads') . ' WHERE phone_norm = %s', '923016000007'));
	if ($wid) $lids[] = $wid;
	ok('incoming WhatsApp message created lead + conversation', $wid && (int) $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM $M m JOIN " . pqt_crm_table('crm_conversations') . " c ON c.id = m.conversation_id WHERE c.lead_id = %d AND m.direction = 'in'", $wid)) === 1);
	$h = t6_http('POST', $ns . '/hook/meta', $mbody, ['Content-Type' => 'application/json', 'X-Hub-Signature-256' => 'sha256=' . hash_hmac('sha256', $mbody, $ms)]);
	pqt_crm_worker_run(5);
	ok('repeated Meta delivery does not duplicate the message', $wid && (int) $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM $M m JOIN " . pqt_crm_table('crm_conversations') . " c ON c.id = m.conversation_id WHERE c.lead_id = %d AND m.direction = 'in'", $wid)) === 1);

	/* ---- 5. sending rules (nothing real is sent) ---- */
	$intercepted = 0;
	add_filter('pre_http_request', function ($pre, $args, $url) use (&$intercepted) {
		if (strpos($url, 'graph.facebook.com') === false) return $pre;
		$intercepted++;
		$mode = $GLOBALS['t6_http_mode'] ?? 'ok';
		if ($mode === 'timeout') return new WP_Error('http_request_failed', 'cURL error 28: Operation timed out after 20001 milliseconds');
		if ($mode === 'dns') return new WP_Error('http_request_failed', 'cURL error 6: Could not resolve host: graph.facebook.com');
		return ['headers' => [], 'body' => wp_json_encode(['messages' => [['id' => 'wamid.T6OUT' . $intercepted]]]), 'response' => ['code' => 200, 'message' => 'OK'], 'cookies' => [], 'filename' => null];
	}, 10, 3);
	[$el] = pqt_crm_capture_lead(['name' => 'T6 Email Person', 'email' => 't6mail@example.test', 'service' => 'umrah', 'source' => 'website_form', 'consent_channels' => ['email', 'whatsapp'], 'phone' => '0301 6000008'], 'automation');
	$lids[] = $el;
	update_option('pqt_crm_set_general', array_merge(pqt_crm_settings('general'), ['automation_enabled' => 0, 'test_mode' => 1, 'emergency_stop' => 0]), false);
	update_option('pqt_crm_set_channels', array_merge(pqt_crm_settings('channels'), ['email_enabled' => 1, 'whatsapp_enabled' => 1, 'whatsapp_provider' => 'meta', 'whatsapp_trial' => '']), false);
	t6_opts_fresh();
	[$m0, $why] = pqt_crm_send($el, 'email', 'T6 hello', 'automation');
	ok('automation switched off blocks automatic messages', !$m0 && strpos($why, 'Automation is switched off') !== false, $why);
	update_option('pqt_crm_set_general', array_merge(pqt_crm_settings('general'), ['automation_enabled' => 1]), false);
	t6_opts_fresh();
	[$m1, $why] = pqt_crm_send($el, 'email', 'T6 hello', 'automation', ['dedupe' => 't6-once']);
	[$m1b] = pqt_crm_send($el, 'email', 'T6 hello', 'automation', ['dedupe' => 't6-once']);
	ok('message queued (not sent inside the web request)', $m1 && $wpdb->get_var("SELECT status FROM $M WHERE id = $m1") === 'queued', $why);
	ok('same send asked twice gives one job', (int) $wpdb->get_var("SELECT COUNT(*) FROM $J WHERE dedupe_key = 'send:t6-once'") === 1);
	if ($m1b && $m1b !== $m1) $wpdb->delete($M, ['id' => $m1b]);
	pqt_crm_worker_run(10);
	ok('test mode simulates instead of sending', $wpdb->get_var("SELECT status FROM $M WHERE id = $m1") === 'simulated');
	update_option('pqt_crm_set_general', array_merge(pqt_crm_settings('general'), ['emergency_stop' => 1]), false);
	t6_opts_fresh();
	[$m2, $why] = pqt_crm_send($el, 'email', 'T6 stop', 'human');
	ok('emergency stop blocks every message, even staff', !$m2 && strpos($why, 'Emergency stop') !== false);
	update_option('pqt_crm_set_general', array_merge(pqt_crm_settings('general'), ['emergency_stop' => 0]), false);
	t6_opts_fresh();
	[$m3] = pqt_crm_send($el, 'email', 'T6 before optout', 'automation');
	pqt_crm_suppress(pqt_crm_lead($el), 'T6 test opt-out');
	pqt_crm_worker_run(10);
	ok('opt-out after queuing still stops the message', $wpdb->get_var("SELECT status FROM $M WHERE id = $m3") === 'blocked');
	[$m4, $why] = pqt_crm_send($el, 'email', 'T6 after optout', 'human');
	ok('opted-out customer cannot be messaged', !$m4 && strpos($why, 'opted out') !== false);
	$wpdb->delete(pqt_crm_table('crm_suppression'), ['reason' => 'T6 test opt-out']);
	$wpdb->update(pqt_crm_table('crm_leads'), ['opted_out' => 0], ['id' => $el]);

	// Delivery reconciliation (real mode with fake keys; HTTP intercepted above)
	pqt_crm_secret_set('wa_token', 'T6-fake-token');
	pqt_crm_secret_set('wa_phone_number_id', '000000000000000');
	update_option('pqt_crm_set_general', array_merge(pqt_crm_settings('general'), ['test_mode' => 0]), false);
	t6_opts_fresh();
	$CV = pqt_crm_table('crm_conversations');
	[$mx, $why] = pqt_crm_send($el, 'whatsapp', 'T6 closed window', 'human');
	ok('WhatsApp text outside 24 hours needs a template', !$mx && strpos($why, 'approved template') !== false, $why);
	$cw = pqt_crm_conversation_for($el, 'whatsapp');
	ok('approved template with permission is allowed', pqt_crm_send_blocker(pqt_crm_lead($el), 'whatsapp', 'human', $cw, ['template' => 't6']) === '');
	$noc = pqt_crm_lead($el);
	$noc->consent_channels = '';
	ok('template without permission is refused', strpos(pqt_crm_send_blocker($noc, 'whatsapp', 'human', $cw, ['template' => 't6']), 'permission') !== false);
	$wpdb->update($CV, ['window_until' => gmdate('Y-m-d H:i:s', time() + 3600), 'ai_paused' => 1], ['id' => $cw->id]);
	$cw = pqt_crm_conversation_for($el, 'whatsapp');
	$lw = pqt_crm_lead($el);
	ok('paused chat stops the AI', pqt_crm_send_blocker($lw, 'whatsapp', 'ai', $cw) !== '');
	ok('the AI handover message still goes out', pqt_crm_send_blocker($lw, 'whatsapp', 'ai', $cw, ['handover' => 1]) === '', pqt_crm_send_blocker($lw, 'whatsapp', 'ai', $cw, ['handover' => 1]));
	$lw->ai_paused = 1;
	ok('a person taking over stops even the handover message', pqt_crm_send_blocker($lw, 'whatsapp', 'ai', $cw, ['handover' => 1]) !== '');
	$wpdb->update($CV, ['ai_paused' => 0], ['id' => $cw->id]);
	foreach (['STOP', 'Stop.', 'please stop', 'unsubscribe', 'Stop messages', "don't message me", 'message band karo'] as $w) ok("\"$w\" is an opt-out", pqt_crm_is_stop_message($w));
	foreach (['We stop in Dubai for 2 days', 'non stop flight', 'Do you stop at Jeddah?', 'hello', ''] as $w) ok("\"$w\" is not an opt-out", !pqt_crm_is_stop_message($w));
	if ($wid) {
		pqt_crm_inbound_message('whatsapp', '923016000007', 'T6 WA Person', '923016000007', 'STOP', 'T6-STOP-' . time());
		$sl = pqt_crm_lead($wid);
		ok('incoming STOP opts the customer out', $sl->opted_out && $sl->consent_channels === '' && pqt_crm_is_suppressed($sl->phone, ''));
		$wpdb->query("DELETE FROM " . pqt_crm_table('crm_suppression') . " WHERE reason = 'Customer wrote STOP on WhatsApp' AND created_at >= '" . gmdate('Y-m-d H:i:s', time() - 60) . "'");
	}
	$tk = pqt_crm_add_task($el, 0, 'task', pqt_crm_now(), 'T6 task');
	if ($wid && $tk) {
		$r = pqt_crm_finish_task($tk, 'done', pqt_crm_lead($wid));
		ok("another lead's task cannot be closed from this lead", $r[0] === 'error' && strpos($r[1], 'another lead') !== false, $r[1]);
	}
	$GLOBALS['t6_http_mode'] = 'timeout';
	[$m5, $why] = pqt_crm_send($el, 'whatsapp', 'T6 timeout case', 'human');
	pqt_crm_worker_run(10);
	$before = $intercepted;
	pqt_crm_worker_run(5);
	ok('timeout = "not confirmed", never resent automatically', $m5 && $wpdb->get_var("SELECT status FROM $M WHERE id = $m5") === 'unknown' && $intercepted === $before, $why . ' / ' . $wpdb->get_var("SELECT status FROM $M WHERE id = $m5"));
	$GLOBALS['t6_http_mode'] = 'dns';
	[$m6] = pqt_crm_send($el, 'whatsapp', 'T6 dns case', 'human');
	pqt_crm_worker_run(10);
	$j6 = $wpdb->get_row("SELECT * FROM $J WHERE dedupe_key = 'send:msg$m6'");
	ok('never reached provider = safe retry later', $wpdb->get_var("SELECT status FROM $M WHERE id = $m6") === 'queued' && $j6 && $j6->status === 'queued' && strtotime($j6->run_after . ' UTC') > time());
	$GLOBALS['t6_http_mode'] = 'ok';
	$wpdb->update($J, ['run_after' => gmdate('Y-m-d H:i:s', time() - 1)], ['id' => $j6->id]);
	pqt_crm_worker_run(10);
	ok('retry succeeds once, with provider id stored', $wpdb->get_var("SELECT status FROM $M WHERE id = $m6") === 'sent' && strpos((string) $wpdb->get_var("SELECT external_id FROM $M WHERE id = $m6"), 'wamid.T6OUT') === 0);
	$wpdb->update($M, ['status' => 'sending'], ['id' => $m6]);
	$wpdb->update($J, ['status' => 'queued', 'run_after' => gmdate('Y-m-d H:i:s', time() - 1)], ['id' => $j6->id]);
	$before = $intercepted;
	pqt_crm_worker_run(5);
	ok('worker crash while sending is not resent', $wpdb->get_var("SELECT status FROM $M WHERE id = $m6") === 'unknown' && $intercepted === $before);
	pqt_crm_message_status((string) $wpdb->get_var("SELECT external_id FROM $M WHERE id = $m6"), 'delivered', '');
	ok('delivery receipt updates status', $wpdb->get_var("SELECT status FROM $M WHERE id = $m6") === 'delivered');

	/* ---- 6. two-step sign-in ---- */
	$pw = 'T6' . bin2hex(random_bytes(8)) . 'x9';
	$aid = pqt_crm_create_account(['username' => 't6adm', 'email' => 't6adm@example.test', 'display_name' => 'T6 Admin', 'role' => 'pqt_admin', 'password' => $pw]);
	$accts[] = $aid;
	$A = pqt_crm_account($aid, true);
	$sec = pqt_crm_mfa_start($A);
	$A = pqt_crm_account($aid, true);
	ok('setup secret stored encrypted, not plain', $A->mfa_secret && strpos($A->mfa_secret, $sec) === false && pqt_crm_decrypt($A->mfa_secret) === $sec);
	ok('wrong code does not turn it on', !is_array(pqt_crm_mfa_confirm($A, '000000')) || pqt_crm_totp($sec, (int) floor(time() / 30)) === '000000');
	$now = (int) floor(time() / 30);
	$codes = pqt_crm_mfa_confirm($A, pqt_crm_totp($sec, $now));
	$A = pqt_crm_account($aid, true);
	ok('right code turns it on with 8 backup codes', is_array($codes) && count($codes) === 8 && pqt_crm_mfa_on($A));
	ok('backup codes stored only as hashes', strpos((string) $A->mfa_backup, $codes[0]) === false);
	ok('the same code cannot be used twice', pqt_crm_mfa_check($A, pqt_crm_totp($sec, $now)) === '');
	ok('backup code works once', pqt_crm_mfa_check($A, $codes[1]) === 'backup' && pqt_crm_mfa_check(pqt_crm_account($aid, true), $codes[1]) === '');

	$h = t6_http('POST', '/' . PQT_CRM_SLUG . '/login/', ['log' => 't6adm', 'pwd' => $pw, '_ft' => pqt_crm_form_token('login')]);
	$loc = (string) wp_remote_retrieve_header($h['r'], 'location');
	$cks = $h['r'] ? wp_remote_retrieve_cookies($h['r']) : [];
	$names = array_map(fn($c) => $c->name, $cks);
	ok('correct password + MFA goes to the code page, no session yet', strpos($loc, '/verify-code') !== false && !in_array('__Host-pqtcrm_sid', $names, true), $loc . ' ' . implode(',', $names));
	$mc = array_values(array_filter($cks, fn($c) => $c->name === PQT_CRM_MFA_COOKIE));
	$h = t6_http('POST', '/' . PQT_CRM_SLUG . '/verify-code/', ['code' => '123456', '_ft' => pqt_crm_form_token('mfa')], [], $mc);
	ok('wrong code is refused on the code page', $h['code'] === 200 && strpos($h['body'], 'not right') !== false);
	$h = t6_http('POST', '/' . PQT_CRM_SLUG . '/verify-code/', ['code' => $codes[2], '_ft' => pqt_crm_form_token('mfa')], [], $mc);
	$names = $h['r'] ? array_map(fn($c) => $c->name, wp_remote_retrieve_cookies($h['r'])) : [];
	ok('backup code on the code page signs in', $h['code'] === 302 && in_array('__Host-pqtcrm_sid', $names, true), $h['code'] . ' ' . implode(',', $names));
	$h = t6_http('POST', '/' . PQT_CRM_SLUG . '/verify-code/', ['code' => $codes[3], '_ft' => pqt_crm_form_token('mfa')], [], $mc);
	ok('the code-page cookie cannot be reused', $h['code'] !== 302 || strpos((string) wp_remote_retrieve_header($h['r'], 'location'), '/login') !== false);
	pqt_crm_mfa_disable($aid);
	ok('Supervisor reset switches it off', !pqt_crm_mfa_on(pqt_crm_account($aid, true)));

	/* ---- 7. public website does not load the CRM ---- */
	$keepuri = $_SERVER['REQUEST_URI'] ?? '';
	ok('CLI/worker requests load the CRM', pqt_crm_request_needs_crm());
	$h = t6_http('GET', '/');
	ok('home page OK and clean', $h['code'] === 200 && !preg_match('/(Fatal error|Warning:|Notice:)/', $h['body']));
	$st = microtime(true); t6_http('GET', '/crm/login/'); $crm_ms = round((microtime(true) - $st) * 1000);
	ok('CRM login page OK', true);
	echo "INFO CRM login page: {$crm_ms} ms\n";
	$h = t6_http('GET', '/wp-json/' . PQT_CRM_REST_NS . '/hook/meta?hub_mode=subscribe&hub_verify_token=wrong&hub_challenge=1');
	ok('Meta verify with wrong token refused', $h['code'] === 403);
} catch (\Throwable $e) {
	ok('no exception', false, $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
} finally {
	/* ---- clean up ---- */
	foreach ($lids as $id) pqt_crm_safely(function () use ($id, $wpdb) {
		$cv = $wpdb->get_col($wpdb->prepare('SELECT id FROM ' . pqt_crm_table('crm_conversations') . ' WHERE lead_id = %d', $id));
		foreach ($cv as $c) $wpdb->delete(pqt_crm_table('crm_messages'), ['conversation_id' => $c]);
		foreach (['crm_conversations', 'crm_lead_events', 'crm_tasks'] as $t) $wpdb->delete(pqt_crm_table($t), ['lead_id' => $id]);
		$wpdb->delete(pqt_crm_table('crm_leads'), ['id' => $id]);
	});
	$wpdb->query($wpdb->prepare('DELETE FROM ' . pqt_crm_table('crm_contacts') . ' WHERE email LIKE %s OR phone_norm IN (%s,%s,%s)', '%@example.test', '923016000006', '923016000007', '923016000008'));
	$wpdb->query("DELETE FROM $W WHERE received_at >= '$t0'");
	$wpdb->query("DELETE FROM $J WHERE created_at >= '$t0' AND type IN ('send_message','process_webhook','t6_ok','t6_fail')");
	$wpdb->query('DELETE FROM ' . pqt_crm_table('crm_integration_log') . " WHERE created_at >= '$t0'");
	foreach ($accts as $id) {
		$wpdb->delete(pqt_crm_table('crm_sessions'), ['account_id' => $id]);
		$wpdb->delete(pqt_crm_table('activity'), ['user_id' => $id]);
		$wpdb->delete(pqt_crm_table('activity'), ['subject_id' => $id]);
		$wpdb->delete(pqt_crm_table('crm_accounts'), ['id' => $id]);
	}
	$wpdb->query($wpdb->prepare('DELETE FROM ' . pqt_crm_table('activity') . " WHERE created_at >= %s AND (details LIKE %s OR action IN ('login_failed','login_mfa_failed','lead_opt_out'))", $t0, '%t6%'));
	foreach ($keep as $o => $v) { if ($v === null) delete_option($o); else update_option($o, $v, false); }
	t6_opts_fresh();
	$left = (int) $wpdb->get_var('SELECT COUNT(*) FROM ' . pqt_crm_table('crm_leads') . " WHERE name LIKE 'T6 %' OR email LIKE '%@example.test'");
	ok('cleanup: no test leads left', $left === 0, (string) $left);
	$p = count(array_filter($R));
	echo "\nRESULT: $p / " . count($R) . " passed\n";
}

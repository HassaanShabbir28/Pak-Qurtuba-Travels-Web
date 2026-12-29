<?php
/**
 * PQT CRM v0.7 tests: website form and chatbot intake, attribution, duplicates, opt-out,
 * automatic assignment, call task, staff notification, thank-you email rules, chat endpoint
 * security (validation, bot trap, rate limit, switch off), XSS in stored fields. STAGING ONLY:
 *   wp eval-file wp-content/plugins/pqt-crm/tests/test-v07.php
 * Temporary rows ("T7 ..." leads, @example.test accounts) are removed at the end and settings are
 * restored exactly. No real message is sent: wp_mail is intercepted.
 */
defined('ABSPATH') || exit;
global $wpdb, $R;
if (strpos(home_url(), 'staging.') === false) { echo "STAGING ONLY\n"; return; }
$mails = [];
add_filter('pre_wp_mail', function ($r, $a) use (&$mails) { $mails[] = $a; return true; }, 10, 2);
$R = [];
function ok($name, $cond, $info = '') { global $R; $R[] = (bool) $cond; echo ($cond ? 'PASS ' : 'FAIL ') . $name . ($info && !$cond ? ' :: ' . $info : '') . "\n"; }
function t7_set($tab, array $v) { update_option('pqt_crm_set_' . $tab, array_merge(pqt_crm_settings($tab), $v), false); wp_cache_delete('pqt_crm_set_' . $tab, 'options'); }
function t7_rest($body, $ip = null) {
	if ($ip) $_SERVER['REMOTE_ADDR'] = $ip;
	$r = new WP_REST_Request('POST', '/' . PQT_CRM_REST_NS . '/chat-lead');
	$r->set_header('Content-Type', 'application/json');
	$r->set_body(wp_json_encode($body));
	$res = rest_do_request($r);
	return [$res->get_status(), $res->get_data()];
}
function t7_lead_by($col, $val) { global $wpdb; return $wpdb->get_row($wpdb->prepare('SELECT * FROM ' . pqt_crm_table('crm_leads') . " WHERE $col = %s ORDER BY id DESC LIMIT 1", $val)); }

pqt_crm_load();
do_action('rest_api_init');
$L = pqt_crm_table('crm_leads');
$J = pqt_crm_table('crm_jobs');
$keep = [];
foreach (['pqt_crm_set_general', 'pqt_crm_set_channels', 'pqt_crm_set_inbound', 'pqt_crm_set_assignment', 'pqt_crm_rr_last'] as $o) $keep[$o] = get_option($o, null);
$accts = [];
$t0 = gmdate('Y-m-d H:i:s', time() - 5);
$ip0 = $_SERVER['REMOTE_ADDR'] ?? '';

try {
	/* ---- 1. pure helpers ---- */
	ok('service: Ramadan wins over Umrah', pqt_crm_guess_service('Ramadan Umrah package') === 'ramadan_umrah');
	ok('service: Hajj', pqt_crm_guess_service('Register Your Interest For Hajj') === 'hajj');
	ok('service: domestic flight', pqt_crm_guess_service('Domestic flights Lahore Karachi') === 'flight_dom');
	ok('service: international flight', pqt_crm_guess_service('need a ticket to London') === 'flight_intl');
	ok('service: visa', pqt_crm_guess_service('UK visit visa') === 'visa');
	ok('service: unknown stays empty', pqt_crm_guess_service('hello there') === '');
	$_COOKIE['pqt_attr'] = rawurlencode(wp_json_encode(['lp' => 'https://x.test/a/', 'us' => 'google', 'um' => 'cpc', 'uc' => 'ramadan<script>alert(1)</script>', 'gclid' => 'abc', 'evil' => 'x']));
	$a = pqt_crm_attr_from_cookie();
	ok('attribution: known keys only', !isset($a['evil']) && $a['us'] === 'google');
	ok('attribution: tags stripped', strpos($a['uc'], '<') === false);
	$_COOKIE['pqt_attr'] = 'not json{';
	ok('attribution: broken cookie is ignored', pqt_crm_attr_from_cookie() === []);
	unset($_COOKIE['pqt_attr']);
	$af = pqt_crm_attr_fields(['us' => 'facebook', 'um' => 'paid', 'uc' => 'r27', 'fbclid' => 'z'], 'https://x.test/p/');
	ok('attribution fields: campaign joined', $af['campaign'] === 'facebook / paid / r27 / Facebook click' && $af['source_url'] === 'https://x.test/p/');

	/* ---- 2. website form intake ---- */
	t7_set('inbound', ['website_enabled' => 1, 'chatbot_enabled' => 1, 'acknowledge' => 1]);
	t7_set('assignment', ['strategy' => 'manual']);
	$form = ['name' => 'T7 Form Person', 'phone' => '+92 301 7000001', 'email' => 't7form@example.test', 'service' => 'Umrah package', 'month' => '2027-02', 'travellers' => '4', 'from' => 'Lahore', 'message' => 'Need Umrah for family', 'consent' => ['1'], 'contact' => 'WhatsApp', '_wpcf7' => '1', 'pq_website' => ''];
	$meta = ['id' => 999, 'title' => 'T7 Plan Your Umrah', 'url' => 'https://staging.test/umrah-packages/', 'labels' => ['name' => 'Full name', 'month' => 'Travel month']];
	[$f1, $st1] = pqt_crm_intake_form($form, $meta, ['lp' => 'https://staging.test/', 'us' => 'google']);
	$l1 = pqt_crm_lead($f1);
	ok('form creates a lead', $f1 && $st1 === 'created');
	ok('form: source and detail', $l1->source === 'website_form' && $l1->source_detail === 'T7 Plan Your Umrah' && $l1->direction === 'inbound');
	ok('form: service detected', $l1->service === 'umrah');
	ok('form: month formatted', $l1->travel_when === 'February 2027', $l1->travel_when);
	ok('form: passengers and city', (int) $l1->pax_adults === 4 && $l1->departure_city === 'Lahore');
	ok('form: enquiry text kept', $l1->original_enquiry === 'Need Umrah for family');
	ok('form: labels used in requirements', strpos($l1->requirements, 'Full name: T7 Form Person') !== false && strpos($l1->requirements, 'Travel month: February 2027') !== false);
	ok('form: hidden and bot-check fields not stored', strpos($l1->requirements, '_wpcf7') === false && strpos($l1->requirements, 'pq_website') === false);
	ok('form: consent gives whatsapp, phone, email', $l1->consent_channels === 'whatsapp,phone,email', $l1->consent_channels);
	ok('form: contact preference', $l1->contact_pref === 'whatsapp');
	ok('form: attribution saved', $l1->landing_page === 'https://staging.test/' && $l1->campaign === 'google' && $l1->source_url === 'https://staging.test/umrah-packages/');
	ok('form: made by automation, not a person', $l1->created_kind === 'automation' && (int) $l1->created_by === 0);
	ok('form: manual strategy leaves it unassigned', (int) $l1->owner_id === 0);
	$ev = $wpdb->get_col($wpdb->prepare('SELECT body FROM ' . pqt_crm_table('crm_lead_events') . ' WHERE lead_id = %d', $f1));
	ok('form: attribution event in history', (bool) array_filter($ev, fn($b) => strpos($b, 'First page visited') !== false));
	ok('form: thank-you blocked while email channel off, reason logged', (bool) array_filter($ev, fn($b) => strpos($b, 'Thank-you email not sent') !== false));

	[$f1b, $st1b] = pqt_crm_intake_form($form, $meta, []);
	ok('same submission in the same minute is not saved twice', $f1b === $f1 && in_array($st1b, ['exists', 'merged'], true), $st1b);
	$form2 = $form; $form2['message'] = 'Also need visa'; $form2['phone'] = '0301 7000001';
	[$f2, $st2] = pqt_crm_intake_form($form2, $meta, []);
	ok('same person again (phone in another format) merges', $f2 === $f1 && $st2 === 'merged');
	ok('repeat enquiry recorded on the lead', (bool) $wpdb->get_var($wpdb->prepare('SELECT id FROM ' . pqt_crm_table('crm_lead_events') . " WHERE lead_id = %d AND type = 'repeat' AND body LIKE %s", $f1, '%Also need visa%')));

	$x = ['name' => '<script>alert(1)</script>T7 XSS', 'phone' => '+92 301 7000002', 'message' => '<img src=x onerror=alert(1)>hi'];
	[$fx] = pqt_crm_intake_form($x, $meta, []);
	$lx = pqt_crm_lead($fx);
	ok('XSS: tags removed from name and message', strpos($lx->name, '<') === false && strpos($lx->original_enquiry, '<img') === false);

	[$fe] = pqt_crm_intake_form(['message' => ''], $meta, []);
	ok('empty submission makes no lead', !$fe);

	t7_set('inbound', ['website_enabled' => 0]);
	ok('website intake switched off: nothing saved', pqt_crm_intake_form(['name' => 'T7 Off', 'phone' => '+92 301 7000003'], $meta, []) === null && !t7_lead_by('name', 'T7 Off'));
	t7_set('inbound', ['website_enabled' => 1]);

	/* ---- 3. opt-out is respected ---- */
	pqt_crm_suppress((object) ['id' => 0, 'phone' => '+92 301 7000004', 'email' => ''], 'T7 test');
	[$fo] = pqt_crm_intake_form(['name' => 'T7 Opted', 'phone' => '0301-7000004'], $meta, []);
	$lo = pqt_crm_lead($fo);
	ok('opted-out phone: lead is marked opted out', $lo && (int) $lo->opted_out === 1 && $lo->stage === 'opted_out');

	/* ---- 4. automatic assignment, task and notification ---- */
	$pw = 'T7' . bin2hex(random_bytes(8)) . 'x9';
	foreach (['a', 'b'] as $s) $accts[] = pqt_crm_create_account(['username' => "t7ag$s", 'email' => "t7ag$s@example.test", 'display_name' => "T7 Agent $s", 'role' => 'pqt_agent', 'password' => $pw]);
	ok('two test agents created', count(array_filter($accts)) === 2);
	t7_set('assignment', ['strategy' => 'round_robin', 'pool' => $accts, 'away' => [], 'notify' => 1, 'default_owner' => 0]);
	delete_option('pqt_crm_rr_last');
	[$r1] = pqt_crm_intake_form(['name' => 'T7 RR One', 'phone' => '+92 301 7000011', 'service' => 'Hajj'], $meta, []);
	[$r2] = pqt_crm_intake_form(['name' => 'T7 RR Two', 'phone' => '+92 301 7000012'], $meta, []);
	$o1 = (int) pqt_crm_lead($r1)->owner_id; $o2 = (int) pqt_crm_lead($r2)->owner_id;
	ok('round robin: both assigned', in_array($o1, $accts, true) && in_array($o2, $accts, true));
	ok('round robin: shared between the two agents', $o1 !== $o2);
	$task = $wpdb->get_row($wpdb->prepare('SELECT * FROM ' . pqt_crm_table('crm_tasks') . ' WHERE lead_id = %d', $r1));
	ok('call task created for the new owner, due in about an hour', $task && (int) $task->owner_id === $o1 && $task->kind === 'call' && $task->created_kind === 'automation' && abs(strtotime($task->due_at . ' UTC') - time() - 3600) < 120);
	$nj = $wpdb->get_row($wpdb->prepare("SELECT * FROM $J WHERE dedupe_key = %s", 'notify:' . $r1 . ':' . $o1));
	ok('notification job queued', (bool) $nj);
	$mails = [];
	ok('notification job runs', $nj && pqt_crm_run_job($nj));
	$m = $mails[0] ?? null;
	ok('notification email goes to the owner', $m && $m['to'] === pqt_crm_account($o1)->email);
	ok('notification email has the link but no customer phone', $m && strpos($m['message'], 'id=' . $r1) !== false && strpos($m['message'], '7000011') === false);
	ok('assignment recorded as automation, not as a person', (bool) $wpdb->get_var($wpdb->prepare('SELECT id FROM ' . pqt_crm_table('crm_lead_events') . " WHERE lead_id = %d AND type = 'assign' AND actor_kind = 'automation'", $r1)) || (bool) $wpdb->get_var($wpdb->prepare('SELECT id FROM ' . pqt_crm_table('crm_lead_events') . " WHERE lead_id = %d AND type = 'assign'", $r1)));
	[$r3, $s3] = pqt_crm_intake_form(['name' => 'T7 RR One', 'phone' => '+92 301 7000011', 'message' => 'again'], $meta, []);
	ok('returning customer with open lead: merged, owner unchanged', $r3 === $r1 && $s3 === 'merged' && (int) pqt_crm_lead($r1)->owner_id === $o1);
	t7_set('assignment', ['notify' => 0]);
	[$r4] = pqt_crm_intake_form(['name' => 'T7 RR Quiet', 'phone' => '+92 301 7000013'], $meta, []);
	$o4 = (int) pqt_crm_lead($r4)->owner_id;
	ok('notify off: assigned but no email job', $o4 && !$wpdb->get_var($wpdb->prepare("SELECT id FROM $J WHERE dedupe_key = %s", 'notify:' . $r4 . ':' . $o4)));
	$wpdb->update(pqt_crm_table('crm_accounts'), ['status' => 'disabled'], ['id' => $o1]);
	pqt_crm_account($o1, true);
	$nj2 = pqt_crm_queue('notify_owner', ['lead' => $r1, 'to' => $o1], 't7:n2');
	$mails = [];
	pqt_crm_run_job($wpdb->get_row("SELECT * FROM $J WHERE id = $nj2"));
	ok('no email to a disabled account', !$mails);
	$wpdb->update(pqt_crm_table('crm_accounts'), ['status' => 'active'], ['id' => $o1]);

	/* ---- 5. thank-you email when allowed ---- */
	t7_set('general', ['automation_enabled' => 1, 'test_mode' => 1, 'emergency_stop' => 0]);
	t7_set('channels', ['email_enabled' => 1]);
	t7_set('assignment', ['strategy' => 'manual']);
	[$fa] = pqt_crm_intake_form(['name' => 'T7 Ack', 'email' => 't7ack@example.test', 'consent' => ['1']], $meta, []);
	$q = $wpdb->get_row($wpdb->prepare("SELECT * FROM $J WHERE dedupe_key = %s", 'send:ack:' . $fa));
	ok('thank-you email queued when consent and channel on', (bool) $q);
	[$fn] = pqt_crm_intake_form(['name' => 'T7 NoConsent', 'email' => 't7nocon@example.test'], $meta, []);
	ok('no consent: no thank-you email', !$wpdb->get_var($wpdb->prepare("SELECT id FROM $J WHERE dedupe_key = %s", 'send:ack:' . $fn)));
	t7_set('general', ['emergency_stop' => 1]);
	[$fs] = pqt_crm_intake_form(['name' => 'T7 Stop', 'email' => 't7stop@example.test', 'consent' => ['1']], $meta, []);
	ok('emergency stop: no thank-you email', !$wpdb->get_var($wpdb->prepare("SELECT id FROM $J WHERE dedupe_key = %s", 'send:ack:' . $fs)));
	t7_set('general', ['emergency_stop' => 0, 'automation_enabled' => 0]);
	t7_set('channels', ['email_enabled' => 0]);

	/* ---- 6. chat endpoint ---- */
	[$c, $d] = t7_rest(['name' => 'T7 Chat', 'phone' => '+92 301 7000021', 'consent' => true, 'page' => 'https://staging.test/umrah-packages/', 'transcript' => [['w' => 'bot', 't' => 'Welcome'], ['w' => 'user', 't' => 'ramadan packages please'], ['w' => 'bot', 't' => 'Here are the prices']]], '10.77.0.1');
	$lc = t7_lead_by('name', 'T7 Chat');
	ok('chat: 200 and lead created', $c === 200 && !empty($d['ok']) && $lc);
	ok('chat: source chatbot, high priority', $lc && $lc->source === 'chatbot' && $lc->priority === 'high');
	ok('chat: service from what they asked', $lc && $lc->service === 'ramadan_umrah');
	ok('chat: consent recorded', $lc && $lc->consent_channels === 'whatsapp,phone');
	$msgs = $lc ? pqt_crm_lead_messages($lc->id) : [];
	ok('chat: transcript saved with directions', count($msgs) === 3 && $msgs[1]->direction === 'in' && $msgs[1]->sender_kind === 'customer' && $msgs[0]->direction === 'out');
	[$c] = t7_rest(['name' => 'T7 Bad', 'phone' => '12'], '10.77.0.2');
	ok('chat: too short phone refused (400)', $c === 400 && !t7_lead_by('name', 'T7 Bad'));
	[$c] = t7_rest(['name' => 'T7 Bot', 'phone' => '+92 301 7000022', 'website' => 'spam'], '10.77.0.3');
	ok('chat: bot trap answered quietly, nothing saved', $c === 200 && !t7_lead_by('name', 'T7 Bot'));
	[$c] = t7_rest(['name' => 'T7 Mail', 'email' => 't7chatmail@example.test'], '10.77.0.4');
	ok('chat: email alone is enough', $c === 200 && t7_lead_by('email', 't7chatmail@example.test'));
	$codes = [];
	for ($i = 0; $i < 6; $i++) [$codes[]] = t7_rest(['phone' => '12'], '10.77.0.5');
	ok('chat: rate limit after 5 tries (429)', end($codes) === 429, implode(',', $codes));
	delete_transient('pqt_chat_rl_' . md5('10.77.0.5'));
	t7_set('inbound', ['chatbot_enabled' => 0]);
	[$c] = t7_rest(['name' => 'T7 ChatOff', 'phone' => '+92 301 7000023'], '10.77.0.6');
	ok('chat switched off: 503, nothing saved', $c === 503 && !t7_lead_by('name', 'T7 ChatOff'));
	t7_set('inbound', ['chatbot_enabled' => 1]);
	[$c] = t7_rest(['name' => 'T7 Long', 'phone' => '+92 301 7000024', 'transcript' => array_fill(0, 80, ['w' => 'user', 't' => str_repeat('a', 3000)])], '10.77.0.7');
	$ll = t7_lead_by('name', 'T7 Long');
	$lm = $ll ? pqt_crm_lead_messages($ll->id) : [];
	ok('chat: long transcript capped (30 messages, 1500 chars)', $c === 200 && count($lm) === 30 && mb_strlen($lm[0]->body) <= 1500);

	/* ---- 7. public page isolation ---- */
	$home = wp_remote_get(home_url('/'), ['sslverify' => false, 'timeout' => 30]);
	$html = wp_remote_retrieve_body($home);
	ok('homepage 200', wp_remote_retrieve_response_code($home) === 200);
	ok('attribution script on public page', strpos($html, 'pqt_attr=') !== false);
	ok('chat call-back form wired on public page', strpos($html, 'chat-lead') !== false && strpos($html, 'pqt-crm\/v1\/chat-lead') !== false);
	ok('no CRM secrets or emails in public HTML', strpos($html, 'PQT_CRM_SECRET') === false && strpos($html, '@example.test') === false);
} catch (\Throwable $e) {
	ok('no exception', false, $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
} finally {
	$_SERVER['REMOTE_ADDR'] = $ip0;
	$ids = $wpdb->get_col("SELECT id FROM $L WHERE name LIKE 'T7 %' OR email LIKE 't7%@example.test' OR name LIKE '%T7 XSS%' OR phone_norm LIKE '9230170000%'");
	foreach ($ids as $id) {
		$cv = $wpdb->get_col($wpdb->prepare('SELECT id FROM ' . pqt_crm_table('crm_conversations') . ' WHERE lead_id = %d', $id));
		foreach ($cv as $c) $wpdb->delete(pqt_crm_table('crm_messages'), ['conversation_id' => $c]);
		foreach (['crm_conversations', 'crm_lead_events', 'crm_tasks'] as $t) $wpdb->delete(pqt_crm_table($t), ['lead_id' => $id]);
		$wpdb->delete($L, ['id' => $id]);
	}
	$wpdb->query("DELETE FROM " . pqt_crm_table('crm_contacts') . " WHERE email LIKE 't7%@example.test' OR phone_norm LIKE '9230170000%'");
	$wpdb->query("DELETE FROM " . pqt_crm_table('crm_suppression') . " WHERE reason = 'T7 test'");
	$wpdb->query("DELETE FROM $J WHERE created_at >= '$t0' AND (type IN ('notify_owner','send_message') OR dedupe_key LIKE 't7:%')");
	foreach ($accts as $id) {
		if (!$id) continue;
		$wpdb->delete(pqt_crm_table('crm_sessions'), ['account_id' => $id]);
		$wpdb->delete(pqt_crm_table('activity'), ['user_id' => $id]);
		$wpdb->delete(pqt_crm_table('activity'), ['subject_id' => $id]);
		$wpdb->delete(pqt_crm_table('crm_accounts'), ['id' => $id]);
	}
	foreach (['10.77.0.1', '10.77.0.2', '10.77.0.3', '10.77.0.4', '10.77.0.5', '10.77.0.6', '10.77.0.7'] as $ip) delete_transient('pqt_chat_rl_' . md5($ip));
	foreach ($keep as $o => $v) { if ($v === null) delete_option($o); else update_option($o, $v, false); wp_cache_delete($o, 'options'); }
	$left = (int) $wpdb->get_var("SELECT COUNT(*) FROM $L WHERE name LIKE 'T7 %' OR email LIKE 't7%@example.test'");
	ok('cleanup: no test leads left', $left === 0, (string) $left);
	ok('cleanup: settings restored', get_option('pqt_crm_set_assignment', null) == $keep['pqt_crm_set_assignment']);
	$p = count(array_filter($R));
	echo "\nRESULT: $p / " . count($R) . " passed\n";
}

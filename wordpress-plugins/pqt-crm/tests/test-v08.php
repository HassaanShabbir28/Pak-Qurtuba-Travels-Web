<?php
/**
 * PQT CRM v0.7.0 tests: WhatsApp through YCloud (signature, customer messages, hidden numbers, replies
 * from the office phone, old contacts, media, sending, trial numbers, staff reply). STAGING ONLY:
 *   wp eval-file wp-content/plugins/pqt-crm/tests/test-v08.php
 * Every call to YCloud is intercepted: nothing real is sent. Temporary rows and settings are restored.
 */
defined('ABSPATH') || exit;
global $wpdb, $R;
if (strpos(home_url(), 'staging.') === false) { echo "STAGING ONLY\n"; return; }
$R = [];
function ok($name, $cond, $info = '') { global $R; $R[] = (bool) $cond; echo ($cond ? 'PASS ' : 'FAIL ') . $name . ($info !== '' && !$cond ? ' :: ' . $info : '') . "\n"; }
function t8_set($tab, array $v) { update_option('pqt_crm_set_' . $tab, array_merge(pqt_crm_settings($tab), $v), false); }
pqt_crm_load();
add_filter('pre_wp_mail', '__return_true');
$calls = [];
$GLOBALS['t8_mode'] = 'ok';
add_filter('pre_http_request', function ($pre, $a, $url) use (&$calls) {
	if (strpos($url, 'ycloud.com') === false && strpos($url, 'graph.facebook.com') === false) return $pre;
	$calls[] = ['url' => $url, 'h' => $a['headers'], 'b' => is_string($a['body'] ?? null) ? json_decode($a['body'], true) : []];
	$res = fn($code, $b) => ['headers' => [], 'body' => wp_json_encode($b), 'response' => ['code' => $code, 'message' => ''], 'cookies' => [], 'filename' => null];
	if (strpos($url, 'phoneNumbers')) return $res(200, ['items' => [['phoneNumber' => '+923009990000', 'verifiedName' => 'T8 Travels', 'status' => 'CONNECTED']]]);
	if ($GLOBALS['t8_mode'] === 'nobalance') return $res(403, ['error' => ['status' => 403, 'code' => 'BALANCE_INSUFFICIENT', 'message' => 'Insufficient balance']]);
	if ($GLOBALS['t8_mode'] === 'timeout') return new WP_Error('http_request_failed', 'cURL error 28: Operation timed out');
	return $res(200, ['id' => 'T8OUT' . count($calls), 'status' => 'accepted']);
}, 10, 3);
$n = 0;
$run = substr(md5(uniqid('', true)), 0, 8);
$in = function ($from, $type, $body, $uid = '', $extra = []) use (&$n, $run) { $n++; return ['id' => "t8evt-$run-$n", 'type' => 'whatsapp.inbound_message.received', 'whatsappInboundMessage' => array_filter(['id' => "t8m-$run-$n", 'wamid' => "wamid.T8-$run-$n", 'from' => $from, 'fromUserId' => $uid, 'customerProfile' => ['name' => 'T8 Person'], 'type' => $type, $type => $body]) + $extra]; };
$echo = function ($to, $text, $uid = '') use (&$n, $run) { $n++; return ['id' => "t8evt-$run-$n", 'type' => 'whatsapp.smb.message.echoes', 'whatsappMessage' => ['id' => "t8e-$run-$n", 'wamid' => "wamid.T8E-$run-$n", 'to' => $to, 'toUserId' => $uid, 'type' => 'text', 'text' => ['body' => $text]]]; };
$hook = function (array $d, $secret, $t = null, $raw = null) {
	$raw = $raw ?? wp_json_encode($d); $t = $t ?? time();
	$r = new WP_REST_Request('POST', '/' . PQT_CRM_REST_NS . '/hook/ycloud');
	$r->set_header('YCloud-Signature', 't=' . $t . ',s=' . hash_hmac('sha256', $t . '.' . $raw, $secret));
	$r->set_body($raw);
	return rest_do_request($r)->get_status();
};
$L = pqt_crm_table('crm_leads'); $M = pqt_crm_table('crm_messages'); $C = pqt_crm_table('crm_conversations'); $K = pqt_crm_table('crm_wa_known'); $J = pqt_crm_table('crm_jobs'); $W = pqt_crm_table('crm_webhook_events');
$lead = fn($phone) => $wpdb->get_row($wpdb->prepare("SELECT * FROM $L WHERE phone_norm = %s AND deleted_at IS NULL ORDER BY id DESC LIMIT 1", $phone));
$last = fn($id, $dir) => $wpdb->get_row($wpdb->prepare("SELECT m.* FROM $M m JOIN $C c ON c.id = m.conversation_id WHERE c.lead_id = %d AND m.direction = %s ORDER BY m.id DESC LIMIT 1", $id, $dir));
$keep = [];
foreach (['pqt_crm_set_general', 'pqt_crm_set_channels', 'pqt_crm_set_ai', 'pqt_crm_set_assignment', 'pqt_crm_secrets', 'pqt_crm_verified_ycloud', 'pqt_crm_rr_last'] as $o) $keep[$o] = get_option($o, null);
$lead0 = (int) $wpdb->get_var("SELECT MAX(id) FROM $L"); $job0 = (int) $wpdb->get_var("SELECT MAX(id) FROM $J"); $t0 = pqt_crm_now();
$known0 = $wpdb->get_col("SELECT who FROM $K");
$lids = [];
try {
	do_action('rest_api_init');
	ok('table and column exist', $wpdb->get_var("SHOW TABLES LIKE '$K'") === $K && (bool) $wpdb->get_results("SHOW COLUMNS FROM $C LIKE 'wa_user'"));
	t8_set('general', ['automation_enabled' => 1, 'test_mode' => 0, 'emergency_stop' => 0]);
	t8_set('channels', ['whatsapp_enabled' => 1, 'whatsapp_provider' => 'ycloud', 'whatsapp_number' => '+92 300 9990000', 'whatsapp_trial' => '', 'whatsapp_new_only' => 1]);
	t8_set('ai', ['enabled' => 1, 'provider' => '']);
	t8_set('assignment', ['strategy' => 'manual', 'notify' => 0]);
	$sec = 'whsec_t8_' . bin2hex(random_bytes(8));

	/* signature */
	pqt_crm_secret_set('ycloud_hook_secret', '');
	ok('no secret saved: refused (503)', $hook(['id' => 'x', 'type' => 'y'], $sec) === 503);
	pqt_crm_secret_set('ycloud_hook_secret', $sec); pqt_crm_secret_set('ycloud_key', 'T8KEY');
	ok('wrong secret refused (401)', $hook(['id' => 'x', 'type' => 'y'], 'other') === 401);
	ok('two-day-old signature refused', $hook(['id' => 'x', 'type' => 'y'], $sec, time() - 2 * DAY_IN_SECONDS) === 401);
	ok('unknown event type accepted and ignored', $hook(['id' => "t8evt-$run-u", 'type' => 'contact.created'], $sec) === 200 && !$wpdb->get_var("SELECT id FROM $W WHERE event_id = 't8evt-$run-u'"));

	/* new customer → lead, AI answer, sent through YCloud */
	$e = $in('+923019990001', 'text', ['body' => 'Umrah package ka rate kya hai?'], 'PK.T8ONE');
	ok('customer message accepted', $hook($e, $sec) === 200);
	ok('same event again is stored once', $hook($e, $sec) === 200 && (int) $wpdb->get_var("SELECT COUNT(*) FROM $W WHERE event_id = '{$e['id']}'") === 1);
	pqt_crm_worker_run(10);
	$a = $lead('923019990001');
	ok('new customer became a WhatsApp lead', $a && $a->source === 'whatsapp', wp_json_encode($a));
	$o = $a ? $last($a->id, 'out') : null;
	ok('AI answered and it was sent', $o && $o->sender_kind === 'ai' && $o->status === 'sent', wp_json_encode($o));
	$c = end($calls);
	ok('YCloud request is right', $c && strpos($c['url'], 'api.ycloud.com/v2/whatsapp/messages') && $c['h']['X-API-Key'] === 'T8KEY' && !isset($c['h']['Authorization']) && $c['b']['from'] === '+923009990000' && $c['b']['to'] === '+923019990001' && $c['b']['text']['body'] !== '' && $c['b']['externalId'] === 'pqt-' . $o->id, wp_json_encode($c['b'] ?? ''));
	ok('first answer greets', $o && mb_strpos($o->body, 'Assalamualaikum') === 0);
	pqt_crm_process_ycloud($in('+923019990001', 'text', ['body' => '4 log, Lahore se'], 'PK.T8ONE')); pqt_crm_worker_run(10);
	$o2 = $last($a->id, 'out');
	ok('second answer does not greet again', $o2->id !== $o->id && mb_strpos($o2->body, 'Assalamualaikum') === false, $o2->body);
	ok('details filled from the chat', (int) $lead('923019990001')->pax_adults === 4 && $lead('923019990001')->departure_city === 'Lahore');

	/* receipts */
	$st = fn($s) => ['id' => 'x', 'type' => 'whatsapp.message.updated', 'whatsappMessage' => ['id' => $o->external_id, 'status' => $s]];
	pqt_crm_process_ycloud($st('read')); pqt_crm_process_ycloud($st('delivered'));
	ok('late receipt does not go backwards', $wpdb->get_var("SELECT status FROM $M WHERE id = {$o->id}") === 'read');

	/* staff answers from the phone → AI stops */
	$note = pqt_crm_process_ycloud($ev = $echo('+923019990001', 'Main Ahmed bol raha hun', 'PK.T8ONE'));
	$o3 = $last($a->id, 'out');
	ok('reply from the phone is saved as a person', $o3->sender_kind === 'human' && $o3->body === 'Main Ahmed bol raha hun', $note);
	ok('AI paused for this customer', (int) $lead('923019990001')->ai_paused === 1);
	pqt_crm_process_ycloud($ev);
	ok('same phone message twice is saved once', (int) $last($a->id, 'out')->id === (int) $o3->id);
	$b4 = count($calls);
	pqt_crm_process_ycloud($in('+923019990001', 'text', ['body' => 'theek hai, price?'], 'PK.T8ONE')); pqt_crm_worker_run(10);
	ok('AI stays quiet after staff replied', count($calls) === $b4);

	/* old contacts */
	$h = ['id' => "t8evt-$run-h", 'type' => 'whatsapp.smb.history', 'whatsappInboundMessage' => ['from' => '+923019990002', 'fromUserId' => 'PK.T8OLD', 'type' => 'text', 'text' => ['body' => 'PRIVATE OLD CHAT']]];
	ok('old chat accepted', $hook($h, $sec) === 200);
	ok('old chat text is not stored', !$wpdb->get_var("SELECT id FROM $W WHERE payload LIKE '%PRIVATE OLD CHAT%'") && !$lead('923019990002'));
	ok('old contact is remembered without the number', pqt_crm_wa_is_old('+923019990002', '') && pqt_crm_wa_is_old('', 'PK.T8OLD') && !$wpdb->get_var("SELECT who FROM $K WHERE who LIKE '%9990002%'"));
	pqt_crm_process_ycloud($in('+923019990002', 'text', ['body' => 'Bhai kal dukan par milte hain']));
	ok('old contact, ordinary chat: no lead', !$lead('923019990002'));
	$b4 = count($calls);
	pqt_crm_process_ycloud($in('+923019990002', 'text', ['body' => 'Mujhe Umrah package chahiye'])); pqt_crm_worker_run(10);
	$old = $lead('923019990002');
	ok('old contact asking about Umrah: lead for the team, no AI', $old && (int) $old->ai_paused === 1 && count($calls) === $b4);
	pqt_crm_process_ycloud($echo('+923019990003', 'Salam, kal payment bhej den'));
	ok('staff wrote first: remembered, no lead', !$lead('923019990003') && pqt_crm_wa_is_old('+923019990003', ''));

	/* hidden number */
	pqt_crm_process_ycloud($in('', 'text', ['body' => 'I need Umrah package for 2 persons'], 'PK.T8HIDDEN')); pqt_crm_worker_run(10);
	$hid = $wpdb->get_row("SELECT l.*, c.id cid FROM $L l JOIN $C c ON c.lead_id = l.id WHERE c.wa_user = 'PK.T8HIDDEN'");
	$c = end($calls);
	ok('customer with a hidden number becomes a lead and is answered', $hid && $hid->phone === '' && ($c['b']['recipient'] ?? '') === 'PK.T8HIDDEN' && !isset($c['b']['to']), wp_json_encode($c['b']));
	pqt_crm_process_ycloud($in('+923019990004', 'text', ['body' => 'Lahore se'], 'PK.T8HIDDEN'));
	ok('number shown later joins the same lead', $hid && ($x = $lead('923019990004')) && (int) $x->id === (int) $hid->id);

	/* voice note, reaction, STOP */
	pqt_crm_process_ycloud($in('+923019990005', 'audio', ['id' => '1', 'link' => 'https://x'])); pqt_crm_worker_run(10);
	$v = $lead('923019990005');
	ok('voice note: honest answer, and the AI stays on until a person writes', $v && strpos($last($v->id, 'in')->body, '[Voice note]') === 0 && strpos((string) $last($v->id, 'out')->body, 'automatic assistant') !== false && $last($v->id, 'out')->status === 'sent' && $wpdb->get_var("SELECT ai_paused FROM $C WHERE lead_id = {$v->id}") === '0' && !$v->ai_paused, wp_json_encode($v ? $last($v->id, 'out') : null));
	ok('reaction is ignored', strpos(pqt_crm_process_ycloud($in('+923019990006', 'reaction', ['emoji' => 'x'])), 'ignored') !== false && !$lead('923019990006'));
	pqt_crm_process_ycloud($in('+923019990007', 'text', ['body' => 'Hajj package?'])); pqt_crm_worker_run(10);
	pqt_crm_process_ycloud($in('+923019990007', 'text', ['body' => 'STOP'])); $b4 = count($calls); pqt_crm_worker_run(10);
	ok('STOP opts out and nothing more is sent', (int) $lead('923019990007')->opted_out === 1 && count($calls) === $b4);

	/* ad click */
	pqt_crm_process_ycloud($in('+923019990008', 'text', ['body' => 'Umrah info'], '', ['referral' => ['headline' => 'Ramadan offer', 'source_url' => 'https://fb.me/t8', 'source_type' => 'ad']]));
	ok('ad that opened the chat is recorded', ($x = $lead('923019990008')) && $x->source_detail === 'Ad: Ramadan offer', $x->source_detail ?? '');

	/* trial numbers */
	t8_set('channels', ['whatsapp_trial' => "+92 301 9990010\n0301 9990011"]);
	pqt_crm_process_ycloud($in('+923019990009', 'text', ['body' => 'Umrah package?'])); $b4 = count($calls); pqt_crm_worker_run(10);
	ok('trial: other customers get no automatic message', $lead('923019990009') && count($calls) === $b4);
	pqt_crm_process_ycloud($in('+923019990011', 'text', ['body' => 'Umrah package?'])); pqt_crm_worker_run(10);
	ok('trial: the listed number is answered', count($calls) === $b4 + 1);

	$e = $in('+923019990012', 'text', ['body' => 'PRIVATE PERSONAL CHAT']);
	ok('trial on staging: other people are not stored at all', $hook($e, $sec) === 200 && !$wpdb->get_var("SELECT id FROM $W WHERE event_id = '{$e['id']}'"));
	$e = $echo('+923019990012', 'PRIVATE PERSONAL REPLY');
	ok('trial on staging: my replies to other people are not stored', $hook($e, $sec) === 200 && !$wpdb->get_var("SELECT id FROM $W WHERE event_id = '{$e['id']}'") && !pqt_crm_wa_is_old('+923019990012', ''));
	$e = $in('+923019990010', 'text', ['body' => 'Salam']);
	pqt_crm_wa_remember('+923019990010', '', 'history');
	ok('trial number with an old chat is still answered', $hook($e, $sec) === 200 && (bool) $wpdb->get_var("SELECT id FROM $W WHERE event_id = '{$e['id']}'") && !pqt_crm_wa_is_old('+923019990010', ''));
	pqt_crm_worker_run(10);
	ok('trial number with an old chat becomes a lead', ($x = $lead('923019990010')) && !(int) $x->ai_paused);

	/* staff reply and failures */
	[$m1, $why] = pqt_crm_send($lead('923019990009')->id, 'whatsapp', 'T8 staff reply', 'human'); pqt_crm_worker_run(10);
	ok('staff can reply from the CRM inside 24 hours', $m1 && $wpdb->get_var("SELECT status FROM $M WHERE id = $m1") === 'sent', $why);
	$GLOBALS['t8_mode'] = 'nobalance';
	[$m2] = pqt_crm_send($lead('923019990009')->id, 'whatsapp', 'T8 no balance', 'human'); pqt_crm_worker_run(5);
	ok('no balance: not marked as sent, reason kept', $wpdb->get_var("SELECT status FROM $M WHERE id = $m2") === 'queued' && strpos($wpdb->get_var("SELECT error FROM $M WHERE id = $m2"), 'balance') !== false);
	$GLOBALS['t8_mode'] = 'timeout';
	[$m3] = pqt_crm_send($lead('923019990009')->id, 'whatsapp', 'T8 timeout', 'human'); pqt_crm_worker_run(5);
	ok('timeout is "not confirmed"', $wpdb->get_var("SELECT status FROM $M WHERE id = $m3") === 'unknown');
	pqt_crm_process_ycloud(['id' => 'y', 'type' => 'whatsapp.message.updated', 'whatsappMessage' => ['id' => "T8LATE$run", 'externalId' => "pqt-$m3", 'status' => 'delivered']]);
	ok('receipt settles an unconfirmed message', $wpdb->get_var("SELECT status FROM $M WHERE id = $m3") === 'delivered');
	$GLOBALS['t8_mode'] = 'ok';
	[$good, $msg] = pqt_crm_ycloud_check();
	ok('connection check finds the number', $good && strpos($msg, 'T8 Travels') !== false, $msg);
	t8_set('channels', ['whatsapp_number' => '+92 300 1112223']);
	ok('connection check: wrong number is reported', !pqt_crm_ycloud_check()[0]);
} catch (Throwable $x) { ok('no error', false, $x->getMessage() . ' ' . basename($x->getFile()) . ':' . $x->getLine()); }
finally {
	$wpdb->query("DELETE FROM $J WHERE id > $job0");
	foreach ($wpdb->get_col("SELECT id FROM $L WHERE id > $lead0 AND (phone_norm LIKE '9230199900%' OR name = 'T8 Person')") as $id) {
		$wpdb->query("DELETE FROM $M WHERE conversation_id IN (SELECT id FROM $C WHERE lead_id = $id)");
		foreach (['crm_conversations', 'crm_lead_events', 'crm_tasks'] as $t) $wpdb->delete(pqt_crm_table($t), ['lead_id' => $id]);
		$wpdb->delete(pqt_crm_table('crm_suppression'), ['lead_id' => $id]);
		$wpdb->delete($L, ['id' => $id]);
	}
	$wpdb->query('DELETE FROM ' . pqt_crm_table('crm_contacts') . " WHERE created_at >= '$t0' AND name = 'T8 Person'");
	$wpdb->query("DELETE FROM $W WHERE event_id LIKE 't8evt-$run%'");
	foreach (array_diff($wpdb->get_col("SELECT who FROM $K"), $known0) as $w) $wpdb->delete($K, ['who' => $w]);
	$wpdb->query('DELETE FROM ' . pqt_crm_table('crm_integration_log') . " WHERE created_at >= '$t0'");
	$wpdb->query('DELETE FROM ' . pqt_crm_table('activity') . " WHERE created_at >= '$t0' AND action = 'lead_opt_out'");
	foreach ($keep as $o => $v) { if ($v === null) delete_option($o); else update_option($o, $v, false); }
	ok('cleanup: no test leads left', !(int) $wpdb->get_var("SELECT COUNT(*) FROM $L WHERE phone_norm LIKE '9230199900%'"));
	echo "\nRESULT: " . count(array_filter($R)) . ' / ' . count($R) . " passed\n";
}

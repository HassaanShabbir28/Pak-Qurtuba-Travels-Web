<?php
/**
 * PQT CRM v0.7.1 tests: one WhatsApp message after a form. STAGING ONLY:
 *   wp eval-file wp-content/plugins/pqt-crm/tests/test-v09.php
 * Every call to YCloud and Meta is intercepted. Temporary rows and settings are restored.
 */
defined('ABSPATH') || exit;
global $wpdb, $R;
if (strpos(home_url(), 'staging.') === false) { echo "STAGING ONLY\n"; return; }
$R = [];
function ok($name, $cond, $info = '') { global $R; $R[] = (bool) $cond; echo ($cond ? 'PASS ' : 'FAIL ') . $name . ($info !== '' && !$cond ? ' :: ' . $info : '') . "\n"; }
function t9_set($tab, array $v) { update_option('pqt_crm_set_' . $tab, array_merge(pqt_crm_settings($tab), $v), false); }
pqt_crm_load();
add_filter('pre_wp_mail', '__return_true');
$calls = []; $GLOBALS['t9_status'] = 'PENDING';
add_filter('pre_http_request', function ($pre, $a, $url) use (&$calls) {
	if (strpos($url, 'ycloud.com') === false && strpos($url, 'graph.facebook.com') === false) return $pre;
	$b = is_string($a['body'] ?? null) ? json_decode($a['body'], true) : [];
	$res = fn($x) => ['headers' => [], 'body' => wp_json_encode($x), 'response' => ['code' => 200, 'message' => ''], 'cookies' => [], 'filename' => null];
	if (strpos($url, 'graph.facebook.com')) return $res(['ad_name' => 'T9 ad', 'field_data' => [['name' => 'full_name', 'values' => ['Tnine Person']], ['name' => 'phone_number', 'values' => ['+923029990007']]]]);
	if (strpos($url, 'phoneNumbers')) return $res(['items' => [['phoneNumber' => '+923009990000', 'wabaId' => 'T9WABA']]]);
	if (strpos($url, 'whatsapp/templates')) { $calls[] = ['tpl', $a['method'], $url, $b]; return $res(['status' => $GLOBALS['t9_status'], 'category' => 'UTILITY']); }
	$calls[] = ['send', $a['method'], $url, $b];
	return $res(['id' => 'T9OUT' . uniqid(), 'status' => 'accepted']);
}, 10, 3);
$L = pqt_crm_table('crm_leads'); $M = pqt_crm_table('crm_messages'); $C = pqt_crm_table('crm_conversations'); $K = pqt_crm_table('crm_wa_known'); $J = pqt_crm_table('crm_jobs'); $E = pqt_crm_table('crm_lead_events');
$keep = [];
foreach (['pqt_crm_set_general', 'pqt_crm_set_channels', 'pqt_crm_set_ai', 'pqt_crm_set_assignment', 'pqt_crm_set_inbound', 'pqt_crm_secrets', 'pqt_crm_verified_ycloud', 'pqt_crm_form_tpl', 'pqt_crm_rr_last'] as $o) $keep[$o] = get_option($o, null);
$lead0 = (int) $wpdb->get_var("SELECT MAX(id) FROM $L"); $job0 = (int) $wpdb->get_var("SELECT MAX(id) FROM $J"); $t0 = pqt_crm_now(); $known0 = $wpdb->get_col("SELECT who FROM $K");
$lead = fn($p) => $wpdb->get_row($wpdb->prepare("SELECT * FROM $L WHERE phone_norm = %s AND deleted_at IS NULL ORDER BY id DESC LIMIT 1", $p));
$sent = function () use (&$calls) { return count(array_filter($calls, fn($c) => $c[0] === 'send')); };
$form = function ($phone, $extra = [], $title = 'T9 Umrah form') { delete_transient('pqt_formwa_ip_' . md5(pqt_crm_ip() . wp_salt('auth'))); return pqt_crm_intake_form($extra + ['name' => 'Tnine Person', 'phone' => $phone, 'consent' => 'on'], ['id' => strpos($title, 'T9') === 0 ? 0 : 999999, 'title' => $title, 'url' => home_url('/umrah-packages/')], []); };
$run = function () use ($wpdb, $J, $job0) { $wpdb->query("UPDATE $J SET run_after = '2020-01-01' WHERE id > $job0 AND type = 'form_whatsapp' AND status = 'queued'"); pqt_crm_worker_run(10); pqt_crm_worker_run(10); };
$why = fn($id) => (string) $wpdb->get_var($wpdb->prepare("SELECT body FROM $E WHERE lead_id = %d AND body LIKE 'Automatic WhatsApp message%%' ORDER BY id DESC LIMIT 1", $id));
try {
	t9_set('general', ['automation_enabled' => 1, 'test_mode' => 0, 'emergency_stop' => 0]);
	t9_set('channels', ['whatsapp_enabled' => 1, 'whatsapp_provider' => 'ycloud', 'whatsapp_number' => '+92 300 9990000', 'whatsapp_trial' => '', 'whatsapp_new_only' => 1]);
	t9_set('ai', ['enabled' => 1, 'provider' => '']);
	t9_set('assignment', ['strategy' => 'manual', 'notify' => 0]);
	t9_set('inbound', ['website_enabled' => 1, 'acknowledge' => 0, 'form_whatsapp' => 0, 'form_wa_daily' => 50, 'ads_wa_optin' => 0]);
	pqt_crm_secret_set('ycloud_key', 'T9KEY'); pqt_crm_secret_set('meta_page_token', 'T9TOK'); pqt_crm_secret_set('ycloud_hook_secret', 'x');
	delete_option('pqt_crm_form_tpl');

	$form('0302 9990001'); $run();
	ok('switched off: lead is made, no message', $lead('923029990001') && $sent() === 0);

	t9_set('inbound', ['form_whatsapp' => 1]);
	$form('0302 9990002'); $run();
	ok('text not approved: nothing is sent, reason in the history', $sent() === 0 && strpos($why($lead('923029990002')->id), 'not approved') !== false, $why($lead('923029990002')->id));

	[$good, $msg] = pqt_crm_form_tpl_submit();
	$c = end($calls);
	ok('text is sent for approval once', $good && $c[1] === 'POST' && $c[3]['wabaId'] === 'T9WABA' && $c[3]['category'] === 'UTILITY' && strpos($c[3]['components'][0]['text'], '{{2}}') !== false, $msg);
	$n = count(array_filter($calls, fn($c) => $c[1] === 'POST' && $c[0] === 'tpl')); pqt_crm_form_tpl_submit();
	ok('pressing again does not send it twice', $n === count(array_filter($calls, fn($c) => $c[1] === 'POST' && $c[0] === 'tpl')));
	$GLOBALS['t9_status'] = 'APPROVED';
	ok('approval is noticed', pqt_crm_form_tpl_status(false, true) === 'APPROVED');

	$form('0302 9990003');
	$d = (int) $wpdb->get_var("SELECT TIMESTAMPDIFF(SECOND, UTC_TIMESTAMP(), run_after) FROM $J WHERE id > $job0 AND type = 'form_whatsapp' ORDER BY id DESC LIMIT 1");
	ok('waits about 2 minutes first', $d > 90 && $d <= 121, (string) $d);
	$run(); $a = $lead('923029990003'); $c = end($calls);
	ok('form → approved message with name and service', $sent() === 1 && $c[3]['to'] === '+923029990003' && $c[3]['type'] === 'template' && $c[3]['template']['name'] === PQT_CRM_FORM_TPL && array_column($c[3]['template']['components'][0]['parameters'], 'text') === ['Tnine', 'Umrah'], wp_json_encode($c[3]));
	$m = $wpdb->get_row("SELECT m.* FROM $M m JOIN $C c ON c.id = m.conversation_id WHERE c.lead_id = {$a->id}");
	ok('the chat shows the real text, by Automation', $m && $m->sender_kind === 'automation' && $m->status === 'sent' && strpos($m->body, 'Umrah enquiry') !== false);
	ok('lead stays New, so the team still calls', $lead('923029990003')->stage === 'captured', $lead('923029990003')->stage);
	$form('0302 9990003', ['message' => 'again']); $run();
	ok('second form from the same person: no second message', $sent() === 1);

	pqt_crm_wa_remember('+923029990003', '', 'history'); // also an old contact
	pqt_crm_process_ycloud(['type' => 'whatsapp.inbound_message.received', 'whatsappInboundMessage' => ['id' => 't9a', 'wamid' => 't9a' . uniqid(), 'from' => '+923029990003', 'customerProfile' => ['name' => 'T9'], 'type' => 'text', 'text' => ['body' => '4 log, March mein']]]); $run();
	$o = $wpdb->get_row("SELECT m.*, c.external_id x FROM $M m JOIN $C c ON c.id = m.conversation_id WHERE c.lead_id = {$a->id} ORDER BY m.id DESC LIMIT 1");
	ok('the reply joins the same lead and the AI answers, also for an old contact', $o && $o->sender_kind === 'ai' && $o->status === 'sent' && $o->x === '923029990003' && $sent() === 2, wp_json_encode($o));
	ok('the AI does not greet again', $o && mb_strpos($o->body, 'Assalamualaikum') === false, $o->body ?? '');

	$form('0302 9990004');
	pqt_crm_process_ycloud(['type' => 'whatsapp.inbound_message.received', 'whatsappInboundMessage' => ['id' => 't9b', 'wamid' => 't9b' . uniqid(), 'from' => '+923029990004', 'customerProfile' => ['name' => 'T9'], 'type' => 'text', 'text' => ['body' => 'Umrah package enquiry']]]);
	$n = $sent(); $run();
	ok('customer pressed "Send on WhatsApp": only the AI answers', $sent() === $n + 1 && end($calls)[3]['type'] === 'text', wp_json_encode(end($calls)[3]));

	$n = $sent();
	$form('0302 9990005', ['consent' => '']); $run();
	ok('no permission: no message', $sent() === $n);
	$form('0302 9990005'); $run();
	ok('same person agrees later: message goes', $sent() === $n + 1);
	ok('consent note of a form with a sentence instead of a box', (function () use ($form, $lead) { $form('0302 9990011', ['consent' => 'notice'], 'T9 Contact'); $x = $lead('923029990011'); return $x && strpos($x->consent_channels, 'whatsapp') !== false && strpos($x->consent_note, 'which says') !== false; })()); $run();
	$n = $sent();
	$form('04235760000'); $form('07123456789'); $run();
	ok('landline and number without country code: no message', $sent() === $n);
	$form('+44 7123 456789'); $run();
	ok('UK number with country code works', $sent() === $n + 1 && end($calls)[3]['to'] === '+447123456789');
	$n = $sent();
	$form('0302 9990006', [], 'My bookings'); $run();
	ok('booking status form: no enquiry message', $sent() === $n);

	pqt_crm_fetch_meta_lead('t9lead1', 'facebook_ads'); $run();
	ok('ad lead form without the setting: lead only', $lead('923029990007') && $sent() === $n);
	t9_set('inbound', ['ads_wa_optin' => 1]);
	pqt_crm_fetch_meta_lead('t9lead2', 'facebook_ads'); $run();
	ok('ad lead form with the setting: message goes', $sent() === $n + 1 && end($calls)[3]['to'] === '+923029990007');

	$n = $sent();
	t9_set('inbound', ['form_wa_daily' => 1]); $form('0302 9990008'); $run();
	ok('daily limit stops more messages', $sent() === $n && strpos($why($lead('923029990008')->id), 'daily limit') !== false, $why($lead('923029990008')->id));
	t9_set('inbound', ['form_wa_daily' => 50]); t9_set('channels', ['whatsapp_trial' => '+92 302 9990099']);
	$form('0302 9990009'); $run();
	ok('trial: other numbers get nothing', $sent() === $n);
	t9_set('channels', ['whatsapp_trial' => '']);
	set_transient('pqt_formwa_ip_' . md5('9.9.9.9' . wp_salt('auth')), [-1, -2, -3, -4, -5], 60);
	ok('one visitor cannot enter many numbers', pqt_crm_form_wa_queue($lead('923029990009')->id, '9.9.9.9') === 0);
	delete_transient('pqt_formwa_ip_' . md5('9.9.9.9' . wp_salt('auth')));
	t9_set('general', ['emergency_stop' => 1]); $form('0302 9990010'); $run();
	ok('emergency stop stops it', $sent() === $n);
	$hp = 'Hero (Hajj and Umrah Packages and Flights)'; $sv = fn($d, $c, $t, $u = '/') => pqt_crm_form_service($d, $c, $t, home_url($u));
	ok('service: home page tabs', [$sv(['from' => 'Lahore', 'hotel' => 'x'], '', $hp), $sv(['year' => 'Hajj 2027'], 'Standard', $hp), $sv(['depart' => 'x'], '', $hp), $sv(['nationality' => 'x', 'destination' => 'Turkey'], '', $hp), $sv(['checkin' => 'x'], '', $hp), $sv(['nights' => 'x'], '', $hp)] === ['umrah', 'hajj', 'flight_intl', 'visa', 'hotel', 'tour']);
	ok('service: the customer choice wins over the page name', $sv([], 'Umrah package', 'Get A Quote (Hajj and Umrah Packages and Flights)') === 'umrah' && $sv([], 'Hotel reservation', 'Send An Enquiry (Contact Us for Umrah)', '/contact/') === 'hotel' && $sv([], 'Group travel', 'Get A Quote (Hajj and Umrah Packages and Flights)') === '');
	ok('service: form and page name', $sv([], '', 'Ask About Your Visa (Visa Services and Visa Assistance)', '/visa-services/') === 'visa' && $sv([], 'Gold', 'Umrah Package Enquiry (all Umrah package pages)', '/ramadan-umrah-gold/') === 'ramadan_umrah' && $sv([], '', 'Request A Domestic Flight Quote (Domestic Flights Across Pakistan)', '/domestic-flights/') === 'flight_dom' && $sv([], '', 'T9 Umrah form', '/umrah-packages/') === 'umrah');
	ok('name is cleaned for the template', pqt_crm_form_wa_params((object) ['name' => "http://x.com\n1", 'service' => ''])[1] === 'travel' && pqt_crm_form_wa_params((object) ['name' => '12', 'service' => 'visa']) === ['Sir/Madam', 'visa']);
} catch (Throwable $x) { ok('no error', false, $x->getMessage() . ' ' . basename($x->getFile()) . ':' . $x->getLine()); }
finally {
	$wpdb->query("DELETE FROM $J WHERE id > $job0");
	foreach ($wpdb->get_col("SELECT id FROM $L WHERE id > $lead0 AND name IN ('Tnine Person','T9')") as $id) {
		$wpdb->query("DELETE FROM $M WHERE conversation_id IN (SELECT id FROM $C WHERE lead_id = $id)");
		foreach (['crm_conversations', 'crm_lead_events', 'crm_tasks'] as $t) $wpdb->delete(pqt_crm_table($t), ['lead_id' => $id]);
		$wpdb->delete($L, ['id' => $id]);
	}
	$wpdb->query('DELETE FROM ' . pqt_crm_table('crm_contacts') . " WHERE created_at >= '$t0' AND name IN ('Tnine Person','T9')");
	foreach (array_diff($wpdb->get_col("SELECT who FROM $K"), $known0) as $w) $wpdb->delete($K, ['who' => $w]);
	$wpdb->query('DELETE FROM ' . pqt_crm_table('crm_integration_log') . " WHERE created_at >= '$t0'");
	delete_transient('pqt_formwa_ip_' . md5(pqt_crm_ip() . wp_salt('auth')));
	foreach ($keep as $o => $v) { if ($v === null) delete_option($o); else update_option($o, $v, false); }
	ok('cleanup: no test leads left', !(int) $wpdb->get_var("SELECT COUNT(*) FROM $L WHERE id > $lead0 AND name IN ('Tnine Person','T9')"));
	echo "\nRESULT: " . count(array_filter($R)) . ' / ' . count($R) . " passed\n";
}

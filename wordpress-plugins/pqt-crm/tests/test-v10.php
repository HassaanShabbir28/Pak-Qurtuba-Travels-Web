<?php
/**
 * PQT CRM v0.7.2 tests: layout of the assistant's replies, and the greeting of the phone app. STAGING ONLY:
 *   wp eval-file wp-content/plugins/pqt-crm/tests/test-v10.php
 * Nothing is sent: YCloud is intercepted, test rows and settings are restored.
 */
defined('ABSPATH') || exit;
global $wpdb, $R;
if (strpos(home_url(), 'staging.') === false) { echo "STAGING ONLY\n"; return; }
$R = [];
function ok($name, $cond, $info = '') { global $R; $R[] = (bool) $cond; echo ($cond ? 'PASS ' : 'FAIL ') . $name . ($info !== '' && !$cond ? ' :: ' . $info : '') . "\n"; }
pqt_crm_load();
add_filter('pre_wp_mail', '__return_true');
add_filter('pre_http_request', fn($pre, $a, $url) => strpos($url, 'ycloud.com') === false ? $pre : ['headers' => [], 'body' => wp_json_encode(['id' => 'TXOUT' . uniqid(), 'status' => 'accepted']), 'response' => ['code' => 200, 'message' => ''], 'cookies' => [], 'filename' => null], 10, 3);
$new = (object) ['service' => '', 'pax_adults' => 0, 'travel_when' => '', 'departure_city' => ''];
$say = fn($t, $first = true, $lead = null) => pqt_crm_ai_mock($lead ?: $new, $t, $first);
$has = function ($r, ...$xs) { foreach ($xs as $x) if (mb_strpos($r, $x) === false) return false; return true; };

$a = $say('Ramadan umrah package 2027 ?')['reply'];
echo "---- sample: Ramadan list\n$a\n----\n";
ok('Ramadan question: all four packages with hotels and room prices', $has($a, '*Value*', '*Gold*', '*Diamond*', '*Platinum*', 'Hibah Hijra 6', '305,000', '725,000', '14 March 2027', 'How many passengers'));
ok('no January package in a Ramadan answer', !$has($a, 'Package 1'));
ok('greeting first, question last', mb_strpos($a, 'Assalamualaikum') === 0 && mb_strpos($a, 'How many') > mb_strpos($a, 'Platinum'));
$b = $say('Umrah package rates batao')['reply'];
ok('general Umrah question: both seasons, short, in Roman Urdu', $has($b, 'Ramadan', '*Package 1*', '*Package 6*', 'Kitne log') && mb_strlen($b) < 2500, $b);
$c = $say('January umrah package')['reply'];
echo "---- sample: January list\n$c\n----\n";
ok('January question: only January packages, all departure dates', $has($c, '*Package 1*', '18, 19, 21 and 22 January 2027') && !$has($c, 'Ramadan'));
$d = $say('Gold package ki detail', false)['reply'];
echo "---- sample: one package\n$d\n----\n";
ok('a named package: full detail', $has($d, '*Ramadan 2027 Gold*', '335,000', '480,000', 'Shaza Wassam', 'packages/ramadan-umrah-2027-gold') && $has($d, 'Kitne log', 'Masjid Nabawi') && !$has($d, 'Diamond') && mb_strpos($d, 'Assalamualaikum') === false);
ok('package 3 is the January one', $has($say('package 3 ka rate', false)['reply'], '*Umrah 2026 Package 3*'));
ok('"package 4 log" is four people, not package 4', !$has($x = $say('umrah package 4 log')['reply'], '*Umrah 2026 Package 4*') && !$has($x, 'Kitne log'), $x);
ok('"package 2027" is a year', pqt_crm_reply_named('ramadan package 2027') === null);
ok('Hajj and flights: no Umrah prices', !preg_match('/\d{3},000/', $say('Hajj package price')['reply'] . $say('flight ticket to dubai rate')['reply']));
ok('short answers do not repeat the list', !preg_match('/\d{3},000/', $say('4 log, Lahore se', false, (object) (['service' => 'ramadan_umrah'] + (array) $new))['reply']));
$e = $say('lahore', false, (object) ['service' => 'ramadan_umrah', 'pax_adults' => 4, 'travel_when' => 'Ramadan', 'departure_city' => '']);
ok('everything known: recap and quotation question', $has($e['reply'], 'quotation', ': 4', 'Lahore') && $e['qualification'] === 'ready_quote', $e['reply']);
ok('"Ramadan pkg?" gets the Ramadan packages', $has($x = $say('Ramadan pkg?')['reply'], '*Gold*', 'How many passengers') && !$has($x, 'Which service'), $x);
ok('"more info on this" about a Ramadan ad', $has($say('Hello! Can I get more info on this?', true, (object) (['service' => 'ramadan_umrah'] + (array) $new))['reply'], '*Diamond*', 'How many passengers'));
ok('the service of an ad', [pqt_crm_ad_service('Performing Umrah in Ramadan is equal to performing Hajj with me. #UmrahPackage'), pqt_crm_ad_service('Umrah is like Hajj. Umrah 2026'), pqt_crm_ad_service('Hajj 2027 booking. Hajj and Umrah'), pqt_crm_ad_service('Cheap airline tickets')] === ['ramadan_umrah', 'umrah', 'hajj', 'flight_intl']);
ok('Urdu answer', $has($say('رمضان عمرہ پیکج کی قیمت')['reply'], 'السلام', '305,000', 'فی کس'));
foreach ([$a, $b, $c, $d] as $i => $t) ok('reply ' . ($i + 1) . ' passes the safety check', pqt_crm_ai_validate($t, 3500) === '', pqt_crm_ai_validate($t, 3500));
$bad = 0; $all = pq_calc_packages(true); $nums = [];
foreach ($all as $p) foreach ($p['rooms'] as $r) $nums[number_format($r['price'])] = 1;
foreach ([$a, $b, $c, $d] as $t) { preg_match_all('/\b\d{3},\d{3}\b/', $t, $m); foreach ($m[0] as $n) if (empty($nums[$n])) $bad++; }
ok('every price shown is in the calculator', !$bad);

$L = pqt_crm_table('crm_leads'); $M = pqt_crm_table('crm_messages'); $C = pqt_crm_table('crm_conversations'); $K = pqt_crm_table('crm_wa_known'); $J = pqt_crm_table('crm_jobs');
$keep = []; foreach (['pqt_crm_set_general', 'pqt_crm_set_channels', 'pqt_crm_set_ai', 'pqt_crm_set_assignment', 'pqt_crm_secrets', 'pqt_crm_wa_auto_texts', 'pqt_crm_rr_last'] as $o) $keep[$o] = get_option($o, null);
$lead0 = (int) $wpdb->get_var("SELECT MAX(id) FROM $L"); $job0 = (int) $wpdb->get_var("SELECT MAX(id) FROM $J"); $t0 = pqt_crm_now(); $known0 = $wpdb->get_col("SELECT who FROM $K");
$set = fn($tab, $v) => update_option('pqt_crm_set_' . $tab, array_merge(pqt_crm_settings($tab), $v), false);
$in = function ($from, $text) { pqt_crm_process_ycloud(['type' => 'whatsapp.inbound_message.received', 'whatsappInboundMessage' => ['id' => uniqid('tx'), 'wamid' => uniqid('tx'), 'from' => $from, 'customerProfile' => ['name' => 'TX10'], 'type' => 'text', 'text' => ['body' => $text]]]); };
$echo = fn($to, $text) => pqt_crm_process_ycloud(['type' => 'whatsapp.smb.message.echoes', 'whatsappMessage' => ['id' => uniqid('tx'), 'wamid' => uniqid('tx'), 'to' => $to, 'type' => 'text', 'text' => ['body' => $text]]]);
$lead = fn($p) => $wpdb->get_row($wpdb->prepare("SELECT * FROM $L WHERE phone_norm = %s AND deleted_at IS NULL ORDER BY id DESC LIMIT 1", $p));
$ai = fn($p) => (int) $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM $M m JOIN $C c ON c.id = m.conversation_id WHERE c.external_id = %s AND m.sender_kind = 'ai' AND m.status = 'sent'", $p));
$go = function () { pqt_crm_worker_run(5); pqt_crm_worker_run(5); };
$hello = "Assalam o Alikum\n\nThank you for contacting TX10. We received your message and will reply soon.";
try {
	$set('general', ['automation_enabled' => 1, 'test_mode' => 0, 'emergency_stop' => 0]);
	$set('channels', ['whatsapp_enabled' => 1, 'whatsapp_provider' => 'ycloud', 'whatsapp_number' => '+92 300 9990000', 'whatsapp_trial' => '', 'whatsapp_new_only' => 1]);
	$set('ai', ['enabled' => 1, 'provider' => '']); $set('assignment', ['strategy' => 'manual', 'notify' => 0, 'default_owner' => (int) pqt_crm_owner()->id]);
	pqt_crm_secret_set('ycloud_key', 'TXKEY'); pqt_crm_secret_set('ycloud_hook_secret', 'x'); delete_option('pqt_crm_wa_auto_texts');

	$in('+923029990031', 'Ramadan umrah package'); $echo('+923029990031', $hello); $go();
	ok('app greeting after the first message: AI answers and is not stopped', $ai('923029990031') === 1 && !$lead('923029990031')->ai_paused);
	$in('+923029990031', '4 log'); $go();
	ok('the AI answers the next message too', $ai('923029990031') === 2);
	$echo('+923029990032', $hello); $in('+923029990032', 'Umrah package price'); $go();
	ok('greeting arrives before the customer message: still a new customer', $lead('923029990032') && $ai('923029990032') === 1);
	$o = $wpdb->get_var("SELECT m.body FROM $M m JOIN $C c ON c.id = m.conversation_id WHERE c.external_id = '923029990032' AND m.sender_kind = 'ai'");
	ok('and the AI still greets', mb_strpos((string) $o, 'Assalamualaikum') === 0);
	pqt_crm_wa_remember('+923029990033', '', 'history');
	foreach (['+923029990033', '+923029990034'] as $p) pqt_crm_process_ycloud(['type' => 'whatsapp.inbound_message.received', 'whatsappInboundMessage' => ['id' => uniqid('tx'), 'wamid' => uniqid('tx'), 'from' => $p, 'customerProfile' => ['name' => 'TX10'], 'type' => 'text', 'text' => ['body' => 'Hello! Can I get more info on this?'], 'referral' => ['source_url' => 'https://fb.me/x', 'headline' => 'Pak Qurtuba Travels', 'body' => 'Umrah in Ramadan #umrah']]]);
	$go();
	$o = (string) $wpdb->get_var("SELECT m.body FROM $M m JOIN $C c ON c.id = m.conversation_id WHERE c.external_id = '923029990034' AND m.sender_kind = 'ai'");
	ok('ad click with the default text: lead for the service of the ad, packages sent', $lead('923029990034')->service === 'ramadan_umrah' && strpos($o, '*Gold*') !== false, $o);
	ok('an old contact from an ad becomes a lead for the team', $lead('923029990033') && $ai('923029990033') === 0);
	$n = $ai('923029990034');
	foreach (['discount mil jayega?', 'discount please', 'Gold package ki detail'] as $q) { $in('+923029990034', $q); $go(); }
	ok('asking for a discount makes one call task and the AI keeps answering', $ai('923029990034') === $n + 3 && (int) $wpdb->get_var('SELECT COUNT(*) FROM ' . pqt_crm_table('crm_tasks') . ' WHERE lead_id = ' . (int) $lead('923029990034')->id . " AND note LIKE 'AI handed over%'") === 1, $n . ' -> ' . $ai('923029990034'));
	$echo('+923029990031', 'Ji'); 
	ok('a short quick reply from staff stops the AI', (int) $lead('923029990031')->ai_paused === 1);
	$wpdb->query("UPDATE $M SET created_at = DATE_SUB(created_at, INTERVAL 60 SECOND) WHERE conversation_id = (SELECT id FROM $C WHERE external_id = '923029990032' LIMIT 1)");
	$echo('+923029990032', 'Walaikum assalam, Gold package ke liye main aap ko abhi call karta hun, number on rakhein.');
	ok('a long staff reply a minute later stops the AI', (int) $lead('923029990032')->ai_paused === 1);
} catch (Throwable $x) { ok('no error', false, $x->getMessage() . ' ' . basename($x->getFile()) . ':' . $x->getLine()); }
finally {
	$wpdb->query("DELETE FROM $J WHERE id > $job0");
	foreach ($wpdb->get_col("SELECT id FROM $L WHERE id > $lead0 AND name = 'TX10'") as $id) {
		$wpdb->query("DELETE FROM $M WHERE conversation_id IN (SELECT id FROM $C WHERE lead_id = $id)");
		foreach (['crm_conversations', 'crm_lead_events', 'crm_tasks'] as $t) $wpdb->delete(pqt_crm_table($t), ['lead_id' => $id]);
		$wpdb->delete($L, ['id' => $id]);
	}
	$wpdb->query('DELETE FROM ' . pqt_crm_table('crm_contacts') . " WHERE created_at >= '$t0' AND name = 'TX10'");
	foreach (array_diff($wpdb->get_col("SELECT who FROM $K"), $known0) as $w) $wpdb->delete($K, ['who' => $w]);
	$wpdb->query('DELETE FROM ' . pqt_crm_table('crm_integration_log') . " WHERE created_at >= '$t0'");
	foreach ($keep as $o => $v) { if ($v === null) delete_option($o); else update_option($o, $v, false); }
	ok('cleanup: no test leads left', !(int) $wpdb->get_var("SELECT COUNT(*) FROM $L WHERE id > $lead0 AND name = 'TX10'"));
	echo "\nRESULT: " . count(array_filter($R)) . ' / ' . count($R) . " passed\n";
}

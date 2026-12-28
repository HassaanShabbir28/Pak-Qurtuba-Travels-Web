<?php
defined('ABSPATH') || exit; // run with: wp eval-file (staging only)
/**
 * PQT CRM v0.5 lead foundation tests (staging only). Run: wp eval-file t5.php
 * Uses temporary accounts (@example.test) and temporary sessions, then removes every test row.
 */
global $wpdb, $R, $base;
if (strpos(home_url(), 'staging.') === false) { echo "STAGING ONLY\n"; return; }
add_filter('pre_wp_mail', fn() => true);
$R = [];
$base = home_url();
function ok($name, $cond, $info = '') { global $R; $R[] = (bool) $cond; echo ($cond ? 'PASS ' : 'FAIL ') . $name . ($info && !$cond ? ' :: ' . $info : '') . "\n"; }
function mk($u, $role) {
	$id = pqt_crm_create_account(['username' => $u, 'email' => $u . '@example.test', 'display_name' => 'T5 ' . $u, 'role' => $role, 'password' => 'T' . bin2hex(random_bytes(9)) . '7x']);
	return pqt_crm_account($id);
}
function sess($a) {
	global $wpdb;
	$raw = bin2hex(random_bytes(32));
	$wpdb->insert(pqt_crm_table('crm_sessions'), ['account_id' => $a->id, 'token_hash' => hash('sha256', $raw), 'created_at' => pqt_crm_now(), 'last_seen_at' => pqt_crm_now(), 'expires_at' => gmdate('Y-m-d H:i:s', time() + 3600), 'idle_limit' => 0]);
	return $raw;
}
function csrf($raw, $action) { return hash_hmac('sha256', $action . '|' . hash('sha256', $raw), wp_salt('nonce')); }
function http($method, $path, $raw, $body = []) {
	global $base;
	$r = wp_remote_request($base . $path, ['method' => $method, 'body' => $body ?: null, 'cookies' => [new WP_Http_Cookie(['name' => '__Host-pqtcrm_sid', 'value' => $raw])], 'redirection' => 0, 'timeout' => 30, 'sslverify' => false]);
	return is_wp_error($r) ? ['code' => 0, 'body' => $r->get_error_message()] : ['code' => wp_remote_retrieve_response_code($r), 'body' => wp_remote_retrieve_body($r)];
}
function clean_body($b) { return !preg_match('/(Fatal error|Warning:|Notice:|Deprecated:|Parse error)/', $b); }

$saved_assign = get_option('pqt_crm_set_assignment', null);
$saved_rr = get_option('pqt_crm_rr_last', null);
$saved_secrets = get_option('pqt_crm_secrets', null);

$ag1 = mk('t5agent1', 'pqt_agent');
$ag2 = mk('t5agent2', 'pqt_agent');
$mgr = mk('t5mgr', 'pqt_manager');
$op  = mk('t5op', 'pqt_auto');
$adm = mk('t5adm', 'pqt_admin');
$owner = pqt_crm_owner();
$lids = [];

try {
	/* ---- capture, duplicates, idempotency ---- */
	[$l1, $h1] = pqt_crm_capture_lead(['name' => 'T5 Customer', 'phone' => '0300 1234567', 'service' => 'umrah', 'source' => 'website_form', 'original_enquiry' => 'Need Umrah for 4', 'event_key' => 't5-evt-1'], 'automation');
	$lids[] = $l1;
	ok('capture creates lead', $l1 && $h1 === 'created');
	[$l1b, $h1b] = pqt_crm_capture_lead(['phone' => '+92 300 1234567', 'source' => 'whatsapp', 'original_enquiry' => 'again'], 'automation');
	ok('same phone (other format) merges into open lead', $l1b === $l1 && $h1b === 'merged');
	[$l1c, $h1c] = pqt_crm_capture_lead(['name' => 'X', 'phone' => '0300 9999999', 'event_key' => 't5-evt-1'], 'automation');
	ok('same webhook event key never makes a second lead', $l1c === $l1 && $h1c === 'exists');
	ok('repeat enquiry recorded in history', (bool) $wpdb->get_var($wpdb->prepare('SELECT id FROM ' . pqt_crm_table('crm_lead_events') . " WHERE lead_id = %d AND type = 'repeat'", $l1)));
	[$bad, $err] = pqt_crm_capture_lead([], 'automation');
	ok('empty lead refused', $bad === 0 && is_string($err));
	$ev = $wpdb->get_row($wpdb->prepare('SELECT * FROM ' . pqt_crm_table('crm_lead_events') . " WHERE lead_id = %d AND type = 'created'", $l1));
	ok('automation is not attributed to an employee', $ev && (int) $ev->actor_id === 0 && $ev->actor_kind === 'automation' && $ev->actor_name === 'Automation');
	$L1 = pqt_crm_lead($l1);
	ok('inbound direction from source', $L1->direction === 'inbound');

	/* ---- automatic assignment ---- */
	update_option('pqt_crm_set_assignment', ['strategy' => 'round_robin', 'pool' => [(int) $ag1->id, (int) $ag2->id], 'away' => [], 'specialists' => [], 'default_owner' => 0, 'notify' => 1], false);
	delete_option('pqt_crm_rr_last');
	[$l2] = pqt_crm_capture_lead(['name' => 'T5 RR one', 'phone' => '0311 0000001', 'source' => 'website_form'], 'automation'); $lids[] = $l2;
	[$l3] = pqt_crm_capture_lead(['name' => 'T5 RR two', 'phone' => '0311 0000002', 'source' => 'website_form'], 'automation'); $lids[] = $l3;
	$o2 = (int) pqt_crm_lead($l2)->owner_id; $o3 = (int) pqt_crm_lead($l3)->owner_id;
	ok('round robin assigns automatically', $o2 && $o3);
	ok('round robin alternates between people', $o2 !== $o3, "$o2 $o3");
	pqt_crm_touch_lead($l2, ['stage' => 'lost']);
	[$l4] = pqt_crm_capture_lead(['name' => 'T5 RR return', 'phone' => '0311 0000001', 'source' => 'chatbot'], 'automation'); $lids[] = $l4;
	ok('returning customer goes to previous owner', (int) pqt_crm_lead($l4)->owner_id === $o2);
	update_option('pqt_crm_set_assignment', ['strategy' => 'manual'], false);
	[$l5] = pqt_crm_capture_lead(['name' => 'T5 Manual', 'phone' => '0311 0000005', 'source' => 'website_form'], 'automation'); $lids[] = $l5;
	ok('manual strategy leaves lead unassigned', (int) pqt_crm_lead($l5)->owner_id === 0);

	/* ---- permissions ---- */
	$A = pqt_crm_lead($l2); $own = pqt_crm_account($o2); $other = (int) $own->id === (int) $ag1->id ? $ag2 : $ag1;
	ok('owner can view own lead', pqt_crm_can_view_lead($A, $own));
	ok('other team member cannot open it', !pqt_crm_can_view_lead($A, $other));
	ok('other team member cannot hand it over', !pqt_crm_can_assign_lead($A, $other));
	ok('owner can hand it over', pqt_crm_can_assign_lead($A, $own));
	ok('manager sees and assigns every lead', pqt_crm_can_view_lead($A, $mgr) && pqt_crm_can_assign_lead($A, $mgr));
	$U = pqt_crm_lead($l5);
	ok('anyone working leads can take an unassigned lead', pqt_crm_can_assign_lead($U, $other));
	ok('operator can open unassigned leads', pqt_crm_can_view_lead($U, $op));
	ok('operator cannot open someone else\'s lead', !pqt_crm_can_view_lead($A, $op));
	ok('operator has outbound discovery, agent does not', pqt_crm_can('pqt_auto_leads', $op) && !pqt_crm_can('pqt_auto_leads', $ag1));
	ok('only Supervisor/Admin change settings', pqt_crm_can('pqt_manage_settings', $adm) && !pqt_crm_can('pqt_manage_settings', $mgr));

	/* ---- assignment records ---- */
	$err = pqt_crm_assign_lead($A, (int) $other->id, 'T5 handover comment', 'automation');
	ok('handover works', $err === '' && (int) pqt_crm_lead($l2)->owner_id === (int) $other->id);
	$hev = $wpdb->get_var($wpdb->prepare('SELECT body FROM ' . pqt_crm_table('crm_lead_events') . " WHERE lead_id = %d AND type = 'assign' ORDER BY id DESC LIMIT 1", $l2));
	ok('handover comment saved in history', strpos((string) $hev, 'T5 handover comment') !== false);
	ok('cannot give lead to disabled person', pqt_crm_assign_lead(pqt_crm_lead($l2), 999999) !== '');

	/* ---- eligibility and opt-out ---- */
	$E = pqt_crm_eligibility(pqt_crm_lead($l1));
	ok('no automatic channel without permission and switch', !$E['whatsapp'][0] && !$E['email'][0] && !$E['messenger'][0]);
	pqt_crm_lead_opt_out(pqt_crm_lead($l1), 'T5 test');
	ok('opt-out closes lead', pqt_crm_lead($l1)->stage === 'opted_out');
	ok('opted-out phone is suppressed', pqt_crm_is_suppressed('03001234567'));
	[$l6] = pqt_crm_capture_lead(['name' => 'T5 again', 'phone' => '0300-1234567', 'source' => 'website_form'], 'automation'); $lids[] = $l6;
	ok('new lead from opted-out phone stays opted out', pqt_crm_lead($l6)->opted_out == 1);
	$E6 = pqt_crm_eligibility(pqt_crm_lead($l6));
	ok('opted-out lead blocked on every channel', !array_filter(array_column($E6, 0)));
	ok('suppression list stores no plain phone', !$wpdb->get_var("SELECT id FROM " . pqt_crm_table('crm_suppression') . " WHERE value_hash LIKE '%1234567%'"));

	/* ---- messages idempotency ---- */
	$conv = pqt_crm_conversation_for($l3, 'whatsapp');
	$m1 = pqt_crm_add_message($conv, 'in', 'customer', 'Salam', 'received', 't5-wamid-1');
	$m2 = pqt_crm_add_message($conv, 'in', 'customer', 'Salam', 'received', 't5-wamid-1');
	ok('duplicate webhook message stored once', $m1 === $m2);
	ok('customer message opens 24h window', (bool) $wpdb->get_var($wpdb->prepare('SELECT window_until FROM ' . pqt_crm_table('crm_conversations') . ' WHERE id = %d', $conv->id)));

	/* ---- discoveries ---- */
	[$d1, $dh] = pqt_crm_add_discovery(['source' => 'reddit', 'source_url' => 'https://example.test/t5/post?utm=1', 'enquiry' => 'Looking for Ramadan Umrah for 4 adults from Lahore'], 'automation');
	[$d2, $dh2] = pqt_crm_add_discovery(['source' => 'reddit', 'source_url' => 'https://example.test/t5/post', 'enquiry' => 'same'], 'automation');
	ok('discovery saved', $d1 && $dh === 'created');
	ok('same link not saved twice', $d2 === $d1 && $dh2 === 'duplicate');

	/* ---- secrets ---- */
	pqt_crm_secret_set('t5_key', 'sk-test-SECRET-123');
	ok('secret decrypts server-side', pqt_crm_secret('t5_key') === 'sk-test-SECRET-123');
	ok('secret not stored in plain text', strpos(serialize(get_option('pqt_crm_secrets')), 'SECRET-123') === false);

	/* ---- HTTP: pages and access ---- */
	$rs = sess($owner); $r1 = sess($own); $r2 = sess($other); $ro = sess($op); $rm = sess($mgr);
	foreach (['leads', 'tasks', 'inbox', 'discovery', 'settings', '', 'activity'] as $pg) {
		$h = http('GET', '/crm/' . ($pg ? $pg . '/' : ''), $rs);
		ok("supervisor opens /crm/$pg", $h['code'] === 200 && clean_body($h['body']), $h['code'] . ' ' . substr(strip_tags($h['body']), 0, 200));
	}
	foreach (['general', 'inbound', 'outbound', 'channels', 'ai', 'followups', 'assignment', 'security'] as $tb) {
		$h = http('GET', '/crm/settings/?tab=' . $tb, $rs);
		ok("settings tab $tb renders", $h['code'] === 200 && clean_body($h['body']) && strpos($h['body'], 'settings__link is-active') !== false);
	}
	$h = http('GET', '/crm/lead/?id=' . $l2, $rs);
	ok('lead page renders with pipeline', $h['code'] === 200 && strpos($h['body'], 'class="pipe"') !== false && clean_body($h['body']));
	$h = http('GET', '/crm/lead/?id=' . $l2, $r2);
	ok('current owner opens lead', strpos($h['body'], 'class="pipe"') !== false);
	$h = http('GET', '/crm/lead/?id=' . $l2, $r1);
	ok('previous owner (now other person) gets no access', strpos($h['body'], 'You do not have access') !== false && strpos($h['body'], '0311 0000001') === false);
	$h = http('GET', '/crm/leads/?view=open', $r1);
	ok('team overview shows other people\'s leads with masked phone', $h['code'] === 200 && strpos($h['body'], '0311 0000002') === false && strpos($h['body'], 'T5 RR two') !== false && strpos($h['body'], '•••') !== false);
	$h = http('POST', '/crm/lead/', $r1, ['_csrf' => csrf($r1, 'lead'), 'lead_id' => $l2, 'do' => 'note', 'type' => 'note', 'body' => 'T5 sneaky']);
	ok('POST to someone else\'s lead is refused', strpos($h['body'], 'T5 sneaky') === false && !$wpdb->get_var("SELECT id FROM " . pqt_crm_table('crm_lead_events') . " WHERE body = 'T5 sneaky'"));
	$h = http('POST', '/crm/lead/', $r1, ['_csrf' => csrf($r1, 'lead'), 'lead_id' => $l2, 'do' => 'assign', 'to' => $ag1->id, 'comment' => 'steal']);
	ok('cannot grab someone else\'s lead by handover', (int) pqt_crm_lead($l2)->owner_id === (int) $other->id);
	$h = http('POST', '/crm/lead/', $r2, ['_csrf' => 'wrong', 'lead_id' => $l2, 'do' => 'note', 'type' => 'note', 'body' => 'T5 nocsrf']);
	ok('missing CSRF refused', !$wpdb->get_var("SELECT id FROM " . pqt_crm_table('crm_lead_events') . " WHERE body = 'T5 nocsrf'"));
	$h = http('POST', '/crm/lead/', $r2, ['_csrf' => csrf($r2, 'lead'), 'lead_id' => $l2, 'do' => 'note', 'type' => 'call', 'body' => 'T5 call ok']);
	ok('owner can add call note', (bool) $wpdb->get_var("SELECT id FROM " . pqt_crm_table('crm_lead_events') . " WHERE body = 'T5 call ok' AND actor_id = " . (int) $other->id));
	$h = http('POST', '/crm/lead/', $r2, ['_csrf' => csrf($r2, 'lead'), 'lead_id' => $l2, 'do' => 'assign', 'to' => $mgr->id, 'comment' => '']);
	ok('handover without comment refused', (int) pqt_crm_lead($l2)->owner_id === (int) $other->id);
	$h = http('POST', '/crm/lead/', $r2, ['_csrf' => csrf($r2, 'lead'), 'lead_id' => $l2, 'do' => 'assign', 'to' => $adm->id, 'comment' => 'T5 please quote']);
	ok('team member hands own lead to an admin with comment', (int) pqt_crm_lead($l2)->owner_id === (int) $adm->id);
	$h = http('POST', '/crm/lead/', $r1, ['_csrf' => csrf($r1, 'lead'), 'lead_id' => $l5, 'do' => 'take']);
	ok('team member takes an unassigned lead', (int) pqt_crm_lead($l5)->owner_id === (int) $own->id);
	$h = http('POST', '/crm/lead/', $r1, ['_csrf' => csrf($r1, 'lead'), 'lead_id' => $l5, 'do' => 'task', 'kind' => 'callback', 'due' => wp_date('Y-m-d\TH:i', time() + 7200), 'note' => 'T5 callback']);
	ok('schedule a callback', (bool) $wpdb->get_var("SELECT id FROM " . pqt_crm_table('crm_tasks') . " WHERE note = 'T5 callback'") && pqt_crm_lead($l5)->next_action_at);
	$h = http('GET', '/crm/tasks/', $r1);
	ok('task shows in My tasks', strpos($h['body'], 'T5 callback') !== false);
	$h = http('POST', '/crm/lead/', $r1, ['_csrf' => csrf($r1, 'lead'), 'lead_id' => $l5, 'do' => 'stage', 'stage' => 'lost', 'reason' => '']);
	ok('closing as lost needs a reason', pqt_crm_lead($l5)->stage !== 'lost');
	$h = http('POST', '/crm/lead/', $r1, ['_csrf' => csrf($r1, 'lead'), 'lead_id' => $l5, 'do' => 'stage', 'stage' => 'quoted']);
	ok('stage change saved', pqt_crm_lead($l5)->stage === 'quoted');
	$h = http('POST', '/crm/lead/', $r1, ['_csrf' => csrf($r1, 'lead'), 'lead_id' => $l5, 'do' => 'delete']);
	ok('team member cannot delete a lead', pqt_crm_lead($l5) !== null);
	$h = http('POST', '/crm/leads/', $r1, ['_csrf' => csrf($r1, 'leads'), 'do' => 'add', 'name' => 'T5 Walk in', 'phone' => '0322 7777777', 'source' => 'walk_in', 'service' => 'hajj', 'owner_id' => $mgr->id]);
	$nl = (int) $wpdb->get_var("SELECT id FROM " . pqt_crm_table('crm_leads') . " WHERE name = 'T5 Walk in'"); if ($nl) $lids[] = $nl;
	ok('team member adds lead by hand (kept as owner)', $nl && (int) pqt_crm_lead($nl)->owner_id === (int) $own->id);
	$h = http('GET', '/crm/discovery/', $r1);
	ok('team member cannot open outbound discovery', $h['code'] === 403);
	$h = http('GET', '/crm/discovery/', $ro);
	ok('operator opens outbound discovery', $h['code'] === 200 && strpos($h['body'], 'Looking for Ramadan Umrah') !== false);
	$h = http('POST', '/crm/discovery/', $ro, ['_csrf' => csrf($ro, 'discovery'), 'do' => 'convert', 'discovery_id' => $d1, 'name' => 'T5 Reddit', 'phone' => '']);
	$dl = (int) pqt_crm_discovery($d1)->lead_id; if ($dl) $lids[] = $dl;
	ok('operator converts discovery to outbound lead', $dl && pqt_crm_lead($dl)->direction === 'outbound' && pqt_crm_discovery($d1)->status === 'converted');
	$h = http('GET', '/crm/settings/', $rm);
	ok('manager cannot open settings', $h['code'] === 403);
	$h = http('POST', '/crm/settings/', $rm, ['_csrf' => csrf($rm, 'settings'), 'tab' => 'general', 'emergency' => 'on']);
	wp_cache_delete('pqt_crm_set_general', 'options'); wp_cache_delete('notoptions', 'options');
	ok('manager cannot press emergency stop via POST', empty(pqt_crm_settings('general')['emergency_stop']));
	$ra = sess($adm);
	$h = http('POST', '/crm/settings/', $ra, ['_csrf' => csrf($ra, 'settings'), 'tab' => 'channels', 'secrets' => 1, 'secret_ai_key' => 'sk-admin-try']);
	ok('admin cannot set connection keys', pqt_crm_secret('ai_key') !== 'sk-admin-try');
	$g0 = get_option('pqt_crm_set_general', null);
	$h = http('POST', '/crm/settings/', $rs, ['_csrf' => csrf($rs, 'settings'), 'tab' => 'general', 'emergency' => 'on']);
	wp_cache_delete('pqt_crm_set_general', 'options'); wp_cache_delete('notoptions', 'options');
	ok('supervisor emergency stop on', !empty(pqt_crm_settings('general')['emergency_stop']) && !pqt_crm_automation_live());
	$h = http('GET', '/crm/settings/?tab=channels', $rs);
	ok('saved key never shown in page', strpos($h['body'], 'sk-test-SECRET-123') === false);
	$g0 === null ? delete_option('pqt_crm_set_general') : update_option('pqt_crm_set_general', $g0, false);
	$h = http('GET', '/', $rs);
	ok('public website still loads', $h['code'] === 200);
} finally {
	/* ---- cleanup ---- */
	$ids = array_filter(array_map('intval', $lids));
	$ids = array_merge($ids, array_map('intval', $wpdb->get_col("SELECT id FROM " . pqt_crm_table('crm_leads') . " WHERE name LIKE 'T5 %'")));
	$ids = array_unique($ids);
	if ($ids) {
		$in = implode(',', $ids);
		$conv = $wpdb->get_col("SELECT id FROM " . pqt_crm_table('crm_conversations') . " WHERE lead_id IN ($in)");
		if ($conv) $wpdb->query("DELETE FROM " . pqt_crm_table('crm_messages') . " WHERE conversation_id IN (" . implode(',', array_map('intval', $conv)) . ")");
		foreach (['crm_conversations', 'crm_tasks', 'crm_lead_events', 'crm_suppression'] as $t) $wpdb->query("DELETE FROM " . pqt_crm_table($t) . " WHERE lead_id IN ($in)");
		$wpdb->query("DELETE FROM " . pqt_crm_table('crm_leads') . " WHERE id IN ($in)");
	}
	$wpdb->query("DELETE FROM " . pqt_crm_table('crm_discoveries') . " WHERE source_url LIKE 'https://example.test/t5/%'");
	$test = $wpdb->get_col("SELECT id FROM " . pqt_crm_table('crm_accounts') . " WHERE email LIKE 't5%@example.test'");
	if ($test) {
		$in = implode(',', array_map('intval', $test));
		$wpdb->query("DELETE FROM " . pqt_crm_table('crm_sessions') . " WHERE account_id IN ($in)");
		$wpdb->query("DELETE FROM " . pqt_crm_table('crm_tasks') . " WHERE owner_id IN ($in)");
		$wpdb->query("DELETE FROM " . pqt_crm_table('activity') . " WHERE user_id IN ($in) OR subject_id IN ($in)");
		$wpdb->query("DELETE FROM " . pqt_crm_table('crm_accounts') . " WHERE id IN ($in)");
	}
	$wpdb->query($wpdb->prepare("DELETE FROM " . pqt_crm_table('crm_sessions') . " WHERE account_id = %d AND user_agent = ''", $owner->id));
	$wpdb->query("DELETE FROM " . pqt_crm_table('activity') . " WHERE details LIKE '%T5 %' OR (action IN ('settings_emergency','settings_secrets') AND created_at > '" . gmdate('Y-m-d H:i:s', time() - 900) . "')");
	$saved_assign === null ? delete_option('pqt_crm_set_assignment') : update_option('pqt_crm_set_assignment', $saved_assign, false);
	$saved_rr === null ? delete_option('pqt_crm_rr_last') : update_option('pqt_crm_rr_last', $saved_rr, false);
	$saved_secrets === null ? delete_option('pqt_crm_secrets') : update_option('pqt_crm_secrets', $saved_secrets, false);
	$left = (int) $wpdb->get_var("SELECT COUNT(*) FROM " . pqt_crm_table('crm_leads') . " WHERE name LIKE 'T5 %'") + (int) $wpdb->get_var("SELECT COUNT(*) FROM " . pqt_crm_table('crm_accounts') . " WHERE email LIKE 't5%@example.test'");
	echo "cleanup leftovers: $left\n";
	echo 'RESULT: ' . count(array_filter($R)) . '/' . count($R) . " PASS\n";
}

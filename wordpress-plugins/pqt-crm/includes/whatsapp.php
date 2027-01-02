<?php
/**
 * WhatsApp on the company number, through YCloud (an official WhatsApp partner).
 *
 * The number stays in the WhatsApp Business app on the office phone and is connected to the API at the
 * same time ("coexistence"). That gives three kinds of events on /hook/ycloud:
 *
 *   whatsapp.inbound_message.received   a customer wrote              → lead + conversation + AI
 *   whatsapp.smb.message.echoes         staff replied from the phone  → saved, and the AI stops there
 *   whatsapp.message.updated            delivery status of our message
 *   whatsapp.smb.history                old chats, sent once after connecting
 *
 * People the company already chats with (old customers, suppliers, friends) share this number. They must
 * not get AI replies, so everyone in the old chats, and everyone staff write to first, is remembered as an
 * existing contact. Only a keyed hash of the number is kept: the old chats themselves are never stored.
 *
 * @package PqtCrm
 */

defined('ABSPATH') || exit;

define('PQT_CRM_YCLOUD', 'https://api.ycloud.com/v2/');

/** Which service carries WhatsApp: 'ycloud' or 'meta' (Meta Cloud API directly). */
function pqt_crm_wa_provider() {
	return (pqt_crm_settings('channels')['whatsapp_provider'] ?? 'ycloud') === 'meta' ? 'meta' : 'ycloud';
}

/* ---------- reading a message ---------- */

/**
 * Readable text of a WhatsApp message (Meta and YCloud use the same shape). null = nothing a person
 * wrote (reactions, system notices, unsupported types), so it is ignored.
 */
function pqt_crm_wa_text(array $m) {
	$type = (string) ($m['type'] ?? '');
	$b = (array) ($m[$type] ?? []);
	$cap = trim((string) ($b['caption'] ?? ''));
	$with = fn($label) => '[' . $label . ']' . ($cap !== '' ? ' ' . $cap : '');
	switch ($type) {
		case 'text':     $t = trim((string) ($b['body'] ?? '')); return $t !== '' ? $t : null;
		case 'button':   return trim((string) ($b['text'] ?? '')) ?: null;
		case 'interactive':
			foreach (['button_reply', 'list_reply', 'buttonReply', 'listReply'] as $k) if (!empty($b[$k]['title'])) return (string) $b[$k]['title'];
			return null;
		case 'audio':
		case 'voice':    return '[Voice note]';
		case 'image':    return $with('Picture');
		case 'video':    return $with('Video');
		case 'document': return $with('Document' . (!empty($b['filename']) ? ': ' . mb_substr((string) $b['filename'], 0, 100) : ''));
		case 'sticker':  return '[Sticker]';
		case 'location': return '[Location]' . (!empty($b['name']) ? ' ' . $b['name'] : '');
		case 'contacts': return '[Contact card]';
	}
	return null;
}

/** A message the AI cannot read (voice note, picture, file...): a person has to open it on the phone. */
function pqt_crm_wa_is_media($text) {
	return (bool) preg_match('/^\[(Voice note|Picture|Video|Document|Sticker|Location|Contact card)\b/', (string) $text);
}

/* ---------- existing contacts ---------- */

function pqt_crm_wa_hashes($phone, $user_id) {
	return array_values(array_filter([pqt_crm_suppress_hash('phone', $phone), pqt_crm_suppress_hash('wa', $user_id)]));
}

function pqt_crm_wa_remember($phone, $user_id, $source) {
	global $wpdb;
	foreach (pqt_crm_wa_hashes($phone, $user_id) as $h) $wpdb->query($wpdb->prepare('INSERT IGNORE INTO ' . pqt_crm_table('crm_wa_known') . ' (who, source, created_at) VALUES (%s, %s, %s)', $h, $source, pqt_crm_now()));
}

/** Numbers in Settings › Trial numbers. */
function pqt_crm_wa_trial() {
	return array_values(array_filter(array_map('pqt_crm_norm_phone', preg_split('/[,\n]+/', (string) (pqt_crm_settings('channels')['whatsapp_trial'] ?? '')))));
}

/**
 * Staging trial on a number that also has private chats: events about anyone outside the trial list are
 * dropped before anything is stored. The live site never drops a customer.
 */
function pqt_crm_wa_outside_trial(array $d) {
	$trial = pqt_crm_wa_trial();
	if (!$trial || strpos((string) wp_parse_url(home_url(), PHP_URL_HOST), 'staging.') !== 0) return false;
	$who = $d['whatsappInboundMessage']['from'] ?? $d['whatsappMessage']['to'] ?? '';
	return !in_array(pqt_crm_norm_phone($who), $trial, true);
}

/** Someone the company already knew before this chat (old chat on the phone, or a booked customer). */
function pqt_crm_wa_is_old($phone, $user_id) {
	global $wpdb;
	if ($phone !== '' && in_array(pqt_crm_norm_phone($phone), pqt_crm_wa_trial(), true)) return false; // a trial number is tested as a new customer
	$h = pqt_crm_wa_hashes($phone, $user_id);
	if ($h && $wpdb->get_var($wpdb->prepare('SELECT who FROM ' . pqt_crm_table('crm_wa_known') . ' WHERE who IN (' . implode(',', array_fill(0, count($h), '%s')) . ') LIMIT 1', $h))) return true;
	$pn = pqt_crm_norm_phone($phone);
	return $pn !== '' && (bool) $wpdb->get_var($wpdb->prepare('SELECT id FROM ' . pqt_crm_table('crm_leads') . " WHERE phone_norm = %s AND stage = 'booked' AND deleted_at IS NULL LIMIT 1", $pn));
}

/** Does this message ask about something we sell? */
function pqt_crm_wa_is_enquiry($text) {
	return pqt_crm_discovery_analyse($text)['service'] !== '' || (bool) preg_match('/\b(packages?|pkgs?|tickets?|flights?|quotation|booking|hotels?)\b|پیکج|ٹکٹ/iu', (string) $text);
}

/** Conversation of this WhatsApp user: by phone number, or by WhatsApp user id when the number is hidden. */
function pqt_crm_wa_conversation($external, $user_id, $channel = 'whatsapp') {
	global $wpdb;
	$t = pqt_crm_table('crm_conversations');
	$c = $wpdb->get_row($wpdb->prepare("SELECT * FROM $t WHERE channel = %s AND external_id = %s ORDER BY id DESC LIMIT 1", $channel, $external));
	if (!$c && $user_id !== '') $c = $wpdb->get_row($wpdb->prepare("SELECT * FROM $t WHERE channel = %s AND wa_user = %s ORDER BY id DESC LIMIT 1", $channel, $user_id));
	return $c ?: null;
}

/* ---------- a person replies: the AI steps back ---------- */

function pqt_crm_human_took_over($lead, $how, $kind = 'human') {
	if (!$lead || $lead->ai_paused) return;
	pqt_crm_touch_lead($lead->id, ['ai_paused' => 1]);
	pqt_crm_lead_event($lead->id, 'takeover', $how . ' Automatic replies are paused for this customer.', [], $kind);
}

/* The WhatsApp Business app can send its own greeting or away message. It arrives here exactly like a message
   a person typed on the phone, and must not stop the AI. It is recognised by speed (a long text within seconds
   of the customer's message) and then remembered by its text. */
function pqt_crm_wa_auto_hash($text) {
	return md5(mb_strtolower(trim((string) preg_replace('/\s+/u', ' ', (string) $text))));
}
function pqt_crm_wa_is_auto($text) {
	return in_array(pqt_crm_wa_auto_hash($text), (array) get_option('pqt_crm_wa_auto_texts', []), true);
}
function pqt_crm_wa_learn_auto($conv, $text) {
	global $wpdb;
	if (!$conv || mb_strlen(trim((string) $text)) < 40) return false;
	$in = $wpdb->get_var($wpdb->prepare('SELECT MAX(created_at) FROM ' . pqt_crm_table('crm_messages') . " WHERE conversation_id = %d AND direction = 'in'", $conv->id));
	if (!$in || abs(time() - strtotime($in . ' UTC')) > 10) return false;
	$all = array_slice((array) get_option('pqt_crm_wa_auto_texts', []), -19);
	$all[] = pqt_crm_wa_auto_hash($text);
	update_option('pqt_crm_wa_auto_texts', array_values(array_unique($all)), false);
	return true;
}

/** Staff sent a message from the WhatsApp Business app on the phone. */
function pqt_crm_wa_echo($to, $user_id, $text, $wamid) {
	global $wpdb;
	$phone = preg_replace('/\D+/', '', (string) $to);
	$external = $phone !== '' ? $phone : $user_id;
	if ($external === '') return 'phone message without receiver ignored';
	$conv = pqt_crm_wa_conversation($external, $user_id);
	$lead = $conv ? pqt_crm_lead($conv->lead_id) : null;
	$auto = pqt_crm_wa_is_auto($text) || pqt_crm_wa_learn_auto($conv, $text);
	if (!$lead && $auto) return 'automatic greeting of the phone app ignored';
	if (!$lead && ($lead = $phone !== '' ? pqt_crm_find_duplicate($phone, '') : null)) {
		$conv = pqt_crm_conversation_for($lead->id, 'whatsapp');
		$wpdb->update(pqt_crm_table('crm_conversations'), ['external_id' => $external, 'wa_user' => $user_id], ['id' => $conv->id]);
	}
	if (!$lead) { // staff started this chat themselves: not a new enquiry
		pqt_crm_wa_remember($phone, $user_id, 'phone');
		return 'staff wrote to someone who is not a lead: nothing saved';
	}
	$key = $wamid !== '' ? 'whatsapp:' . $wamid : null;
	if ($key && $wpdb->get_var($wpdb->prepare('SELECT id FROM ' . pqt_crm_table('crm_messages') . ' WHERE external_id = %s', $key))) return 'phone message already saved';
	pqt_crm_add_message($conv, 'out', $auto ? 'automation' : 'human', $text, 'sent', $key);
	if ($auto) return 'automatic greeting of the phone app saved, the AI continues → ' . pqt_crm_lead_ref($lead);
	pqt_crm_human_took_over($lead, 'A team member replied from the office phone.', 'automation');
	if (in_array($lead->stage, ['captured', 'eligibility'], true)) pqt_crm_touch_lead($lead->id, ['stage' => 'contacted']);
	return 'reply from the phone saved → ' . pqt_crm_lead_ref($lead);
}

/* ---------- webhook ---------- */

add_action('rest_api_init', function () {
	register_rest_route(PQT_CRM_REST_NS, '/hook/ycloud', [['methods' => 'POST', 'callback' => 'pqt_crm_hook_ycloud', 'permission_callback' => '__return_true']]);
});

/** Header "t=UNIX,s=HEX"; s = HMAC-SHA256(t + "." + raw body, endpoint secret). */
function pqt_crm_ycloud_signature_ok($raw, $header, $secret) {
	if ($secret === '' || !preg_match('/(?:^|,)\s*t=(\d{9,12})\s*(?:,|$)/', $header, $t) || !preg_match_all('/(?:^|,)\s*s=([a-f0-9]{64})/i', $header, $s)) return false;
	if (abs(time() - (int) $t[1]) > DAY_IN_SECONDS) return false; // late retries are fine: each event id is accepted once
	$want = hash_hmac('sha256', $t[1] . '.' . $raw, $secret);
	foreach ($s[1] as $x) if (hash_equals($want, strtolower($x))) return true;
	return false;
}

function pqt_crm_hook_ycloud(WP_REST_Request $r) {
	$raw = (string) $r->get_body();
	if (strlen($raw) > 1048576) return pqt_crm_hook_reject('ycloud', 413, 'Body too large');
	$secret = pqt_crm_secret('ycloud_hook_secret');
	if ($secret === '') return pqt_crm_hook_reject('ycloud', 503, 'Webhook secret not saved');
	if (!pqt_crm_ycloud_signature_ok($raw, (string) $r->get_header('ycloud_signature'), $secret)) return pqt_crm_hook_reject('ycloud', 401, 'Bad signature');
	$d = json_decode($raw, true);
	if (!is_array($d) || empty($d['id']) || empty($d['type'])) return pqt_crm_hook_reject('ycloud', 400, 'Not an event');
	if (pqt_crm_wa_outside_trial($d)) return new WP_REST_Response(['ok' => true, 'ignored' => true], 200);
	if ($d['type'] === 'whatsapp.smb.history') { // old chats: remember who, never what was said
		$in = (array) ($d['whatsappInboundMessage'] ?? []);
		$out = (array) ($d['whatsappMessage'] ?? []);
		pqt_crm_wa_remember((string) ($in['from'] ?? $out['to'] ?? ''), (string) ($in['fromUserId'] ?? $out['toUserId'] ?? ''), 'history');
		return new WP_REST_Response(['ok' => true], 200);
	}
	if (!in_array($d['type'], ['whatsapp.inbound_message.received', 'whatsapp.smb.message.echoes', 'whatsapp.message.updated'], true)) return new WP_REST_Response(['ok' => true, 'ignored' => true], 200);
	return pqt_crm_hook_accept('ycloud', (string) $d['id'], $raw);
}

/** Worker: one stored YCloud event. */
function pqt_crm_process_ycloud(array $d) {
	$type = (string) ($d['type'] ?? '');
	if ($type === 'whatsapp.inbound_message.received') {
		$m = (array) ($d['whatsappInboundMessage'] ?? []);
		$text = pqt_crm_wa_text($m);
		if ($text === null) return 'whatsapp ' . sanitize_key($m['type'] ?? '') . ' ignored';
		$phone = preg_replace('/\D+/', '', (string) ($m['from'] ?? ''));
		$uid = (string) ($m['fromUserId'] ?? '');
		$p = (array) ($m['customerProfile'] ?? []);
		$ref = (array) ($m['referral'] ?? []);
		return pqt_crm_inbound_message('whatsapp', $phone !== '' ? $phone : $uid, (string) ($p['name'] ?? '') ?: (string) ($p['username'] ?? ''), $phone !== '' ? '+' . $phone : '', $text, (string) ($m['wamid'] ?? $m['id'] ?? ''), [
			'user_id' => $uid,
			'detail'  => $ref ? trim('Ad: ' . ($ref['headline'] ?? $ref['source_id'] ?? '')) : '',
			'url'     => (string) ($ref['source_url'] ?? ''),
			'ad'      => $ref ? trim(($ref['headline'] ?? '') . ' ' . ($ref['body'] ?? '')) ?: 'ad' : '',
		]);
	}
	$m = (array) ($d['whatsappMessage'] ?? []);
	if ($type === 'whatsapp.smb.message.echoes') {
		$text = pqt_crm_wa_text($m);
		return $text === null ? 'phone ' . sanitize_key($m['type'] ?? '') . ' ignored' : pqt_crm_wa_echo($m['to'] ?? '', (string) ($m['toUserId'] ?? ''), $text, (string) ($m['wamid'] ?? $m['id'] ?? ''));
	}
	// A send that timed out on our side has no provider id yet: our own reference finds it.
	if (preg_match('/^pqt-(\d+)$/', (string) ($m['externalId'] ?? ''), $x) && !empty($m['id'])) {
		global $wpdb;
		$wpdb->query($wpdb->prepare('UPDATE ' . pqt_crm_table('crm_messages') . ' SET external_id = %s WHERE id = %d AND external_id IS NULL', $m['id'], (int) $x[1]));
	}
	pqt_crm_message_status((string) ($m['id'] ?? ''), (string) ($m['status'] ?? ''), (string) ($m['errorMessage'] ?? $m['whatsappApiError']['message'] ?? ''));
	return 'message ' . sanitize_key($m['status'] ?? '');
}

/* ---------- connection check (reads only, sends nothing) ---------- */

/** [ok, message] for the "Check connection" button. */
function pqt_crm_ycloud_check() {
	$key = pqt_crm_secret('ycloud_key');
	if ($key === '') return [false, 'Save the YCloud API key first.'];
	$r = wp_remote_get(PQT_CRM_YCLOUD . 'whatsapp/phoneNumbers?limit=100', ['timeout' => 10, 'headers' => ['X-API-Key' => $key]]);
	$code = is_wp_error($r) ? 0 : (int) wp_remote_retrieve_response_code($r);
	pqt_crm_ilog('whatsapp', 'connection_check', $code === 200, $code, is_wp_error($r) ? $r->get_error_message() : '');
	if ($code === 401) return [false, 'YCloud did not accept the API key. Copy it again from YCloud › Developers › API Keys.'];
	if ($code !== 200) return [false, 'YCloud did not answer (HTTP ' . $code . '). Try again in a minute.'];
	$want = pqt_crm_norm_phone(pqt_crm_settings('channels')['whatsapp_number']);
	foreach ((array) (json_decode((string) wp_remote_retrieve_body($r), true)['items'] ?? []) as $n) {
		if ($want === '' || pqt_crm_norm_phone($n['phoneNumber'] ?? '') !== $want) continue;
		update_option('pqt_crm_verified_ycloud', time(), false);
		return [true, 'Connected. YCloud has the company number' . (!empty($n['verifiedName']) ? ' as "' . sanitize_text_field($n['verifiedName']) . '"' : '') . (!empty($n['status']) ? ', status ' . sanitize_text_field($n['status']) : '') . '.'];
	}
	return [false, $want === '' ? 'The key works. Now save the company WhatsApp number above.' : 'The key works, but this number is not connected in YCloud yet.'];
}

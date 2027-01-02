<?php
/**
 * One WhatsApp message after an enquiry (website form, chat, calculator, and ad lead forms).
 *
 * WhatsApp allows a first message only from a template Meta has approved, and only to people who agreed
 * to be contacted. So each enquiry gets at most one message, a little after the form was sent:
 *
 *   enquiry → lead → job after 2 minutes → still needed? → approved template on WhatsApp → AI answers replies
 *
 * It is skipped when the customer already wrote to us (the AI or the team is answering), opted out, left no
 * usable mobile number, or a daily limit is reached. The limits stop someone from filling forms with other
 * people's numbers, which could get the company number reported. Every send and skip is in the lead history.
 *
 * @package PqtCrm
 */

defined('ABSPATH') || exit;

define('PQT_CRM_FORM_TPL', 'enquiry_received_v1');
define('PQT_CRM_FORM_TPL_LANG', 'en');

/** The approved text. Changing it needs a new template name and a new approval. */
function pqt_crm_form_wa_text($name = '{{1}}', $service = '{{2}}') {
	return "Assalamualaikum $name! Thank you for your $service enquiry with Pak Qurtuba Travels. We have received your details and our team will contact you.\n\n"
		. "To get your quotation sooner, reply here with your travel dates and the number of travellers.\n\n"
		. 'Reply STOP if you do not want messages from us.';
}

/** [first name, service] for the template. WhatsApp refuses empty values and line breaks. */
function pqt_crm_form_wa_params($lead) {
	$name = preg_replace('/[^\p{L}\p{M}\'’ -]+/u', '', (string) strtok(trim((string) $lead->name), " \t\n"));
	$words = ['hajj' => 'Hajj', 'umrah' => 'Umrah', 'ramadan_umrah' => 'Ramadan Umrah', 'flight_intl' => 'flight', 'flight_dom' => 'flight', 'visa' => 'visa', 'hotel' => 'hotel', 'transport' => 'transport', 'tour' => 'holiday'];
	return [mb_strlen($name) >= 2 ? mb_substr($name, 0, 30) : 'Sir/Madam', $words[$lead->service] ?? 'travel'];
}

/** Can this number be a mobile with a country code? 0300... and +44... can; a bare foreign local number cannot. */
function pqt_crm_form_wa_phone_ok($phone) {
	$pn = pqt_crm_norm_phone($phone);
	if (strpos($pn, '92') === 0) return (bool) preg_match('/^923\d{9}$/', $pn);
	return strlen($pn) >= 10 && strlen($pn) <= 15 && preg_match('/^\s*(\+|00)/', (string) $phone);
}

/** Called after every enquiry. $ip limits how many different people one visitor can enter. */
function pqt_crm_form_wa_queue($lead_id, $ip = '') {
	$in = pqt_crm_settings('inbound');
	if (empty($in['form_whatsapp']) || !$lead_id) return 0;
	if ($ip !== '') {
		$k = 'pqt_formwa_ip_' . md5($ip . wp_salt('auth'));
		$ids = (array) get_transient($k);
		if (!in_array((int) $lead_id, $ids, true)) {
			if (count(array_filter($ids)) >= 5) { pqt_crm_lead_event($lead_id, 'system', 'Automatic WhatsApp message not sent: too many enquiries from the same visitor today.', [], 'automation'); return 0; }
			$ids[] = (int) $lead_id;
			set_transient($k, array_filter($ids), DAY_IN_SECONDS);
		}
	}
	return pqt_crm_queue('form_whatsapp', ['lead_id' => (int) $lead_id], 'formwa:' . (int) $lead_id, 2 * MINUTE_IN_SECONDS, 3);
}

/** Why the message should not go out now, or ''. */
function pqt_crm_form_wa_skip($lead) {
	global $wpdb;
	$in = pqt_crm_settings('inbound');
	if (empty($in['form_whatsapp'])) return 'it is switched off in Settings.';
	if (in_array($lead->stage, ['booked', 'lost', 'closed', 'opted_out'], true)) return 'the lead is already finished.';
	if (!pqt_crm_form_wa_phone_ok($lead->phone)) return 'the phone number is missing, not a mobile, or has no country code.';
	$c = pqt_crm_table('crm_conversations');
	$m = pqt_crm_table('crm_messages');
	if ($wpdb->get_var($wpdb->prepare("SELECT m.id FROM $m m JOIN $c c ON c.id = m.conversation_id WHERE c.lead_id = %d AND c.channel = 'whatsapp' AND m.created_at > %s LIMIT 1", $lead->id, gmdate('Y-m-d H:i:s', time() - DAY_IN_SECONDS)))) return 'the WhatsApp chat with this customer is already open.';
	$sent = (int) $wpdb->get_var($wpdb->prepare('SELECT COUNT(*) FROM ' . pqt_crm_table('crm_lead_events') . " WHERE type = 'form_message' AND created_at > %s", gmdate('Y-m-d H:i:s', time() - DAY_IN_SECONDS)));
	if ($sent >= max(1, (int) $in['form_wa_daily'])) return 'the daily limit (' . (int) $in['form_wa_daily'] . ') is reached.';
	if (empty(pqt_crm_settings('general')['test_mode']) && pqt_crm_form_tpl_status(true) !== 'APPROVED') return 'WhatsApp has not approved the message text yet.';
	return '';
}

add_filter('pqt_crm_job_form_whatsapp', function ($res, $p) {
	$lead = pqt_crm_lead((int) ($p['lead_id'] ?? 0));
	if (!$lead) return true;
	$why = pqt_crm_form_wa_skip($lead);
	if ($why === '') {
		$v = pqt_crm_form_wa_params($lead);
		[$mid, $why] = pqt_crm_send($lead->id, 'whatsapp', pqt_crm_form_wa_text($v[0], $v[1]), 'automation', ['template' => PQT_CRM_FORM_TPL, 'template_lang' => PQT_CRM_FORM_TPL_LANG, 'template_params' => $v, 'dedupe' => 'formwa:' . $lead->id]);
		if ($mid) { pqt_crm_lead_event($lead->id, 'form_message', 'Automatic WhatsApp message for the enquiry.', [], 'automation'); return true; }
	}
	pqt_crm_lead_event($lead->id, 'system', 'Automatic WhatsApp message not sent: ' . lcfirst($why), [], 'automation');
	return true;
}, 10, 2);

/** Did we write first to this lead on WhatsApp? Then their reply belongs to the enquiry, also for an old contact. */
function pqt_crm_form_wa_wrote($lead_id) {
	global $wpdb;
	return (bool) $wpdb->get_var($wpdb->prepare('SELECT m.id FROM ' . pqt_crm_table('crm_messages') . ' m JOIN ' . pqt_crm_table('crm_conversations') . " c ON c.id = m.conversation_id WHERE c.lead_id = %d AND c.channel = 'whatsapp' AND m.direction = 'out' AND m.sender_kind = 'automation' AND m.status IN ('sent','delivered','read','simulated','unknown') LIMIT 1", $lead_id));
}

/* ---------- approval of the text by WhatsApp ---------- */

function pqt_crm_form_tpl_api($method, $path, array $body = []) {
	$a = ['method' => $method, 'timeout' => 15, 'headers' => ['X-API-Key' => pqt_crm_secret('ycloud_key'), 'Content-Type' => 'application/json']];
	if ($body) $a['body'] = wp_json_encode($body);
	$r = wp_remote_request(PQT_CRM_YCLOUD . $path, $a);
	return [is_wp_error($r) ? 0 : (int) wp_remote_retrieve_response_code($r), is_wp_error($r) ? [] : (json_decode((string) wp_remote_retrieve_body($r), true) ?: [])];
}

/** WhatsApp Business account id that owns the company number, or ''. */
function pqt_crm_form_tpl_waba() {
	[$code, $j] = pqt_crm_form_tpl_api('GET', 'whatsapp/phoneNumbers?limit=100');
	$want = pqt_crm_norm_phone(pqt_crm_settings('channels')['whatsapp_number']);
	foreach ($code === 200 && $want !== '' ? (array) ($j['items'] ?? []) : [] as $n) if (pqt_crm_norm_phone($n['phoneNumber'] ?? '') === $want) return (string) ($n['wabaId'] ?? '');
	return '';
}

/** '', PENDING, APPROVED, REJECTED, PAUSED... Saved for 10 minutes ($refresh asks again after that). */
function pqt_crm_form_tpl_status($refresh = false, $force = false) {
	$s = (array) get_option('pqt_crm_form_tpl', []);
	if (($s['name'] ?? '') !== PQT_CRM_FORM_TPL) return '';
	if ($force || ($refresh && time() - (int) ($s['at'] ?? 0) > 10 * MINUTE_IN_SECONDS)) {
		[$code, $j] = pqt_crm_form_tpl_api('GET', 'whatsapp/templates/' . rawurlencode($s['waba']) . '/' . PQT_CRM_FORM_TPL . '/' . PQT_CRM_FORM_TPL_LANG);
		if ($code === 200 && !empty($j['status'])) {
			$s = array_merge($s, ['status' => sanitize_text_field($j['status']), 'category' => sanitize_text_field($j['category'] ?? ''), 'reason' => sanitize_text_field((string) ($j['reason'] ?? '')), 'at' => time()]);
			update_option('pqt_crm_form_tpl', $s, false);
		}
	}
	return (string) ($s['status'] ?? '');
}

/** Ask WhatsApp to approve the text. [ok, message] */
function pqt_crm_form_tpl_submit() {
	if (pqt_crm_wa_provider() !== 'ycloud' || pqt_crm_secret('ycloud_key') === '') return [false, 'Connect WhatsApp through YCloud first (Messaging channels).'];
	if (in_array(pqt_crm_form_tpl_status(false, true), ['PENDING', 'APPROVED'], true)) return [true, 'The text was already sent for approval. Status: ' . strtolower(pqt_crm_form_tpl_status()) . '.'];
	$waba = pqt_crm_form_tpl_waba();
	if ($waba === '') return [false, 'The company WhatsApp number is not connected in YCloud yet.'];
	[$code, $j] = pqt_crm_form_tpl_api('POST', 'whatsapp/templates', ['wabaId' => $waba, 'name' => PQT_CRM_FORM_TPL, 'language' => PQT_CRM_FORM_TPL_LANG, 'category' => 'UTILITY', 'components' => [['type' => 'BODY', 'text' => pqt_crm_form_wa_text(), 'example' => ['body_text' => [['Ahmed', 'Umrah']]]]]]);
	pqt_crm_ilog('whatsapp', 'template_submit', $code === 200, $code, (string) ($j['error']['message'] ?? ''));
	if ($code !== 200) return [false, 'WhatsApp did not accept the text' . (!empty($j['error']['message']) ? ': ' . sanitize_text_field($j['error']['message']) : ' (HTTP ' . $code . ')') . '.'];
	update_option('pqt_crm_form_tpl', ['name' => PQT_CRM_FORM_TPL, 'waba' => $waba, 'status' => sanitize_text_field($j['status'] ?? 'PENDING'), 'category' => sanitize_text_field($j['category'] ?? 'UTILITY'), 'at' => time()], false);
	return [true, 'Sent to WhatsApp for approval. Press "Check approval" later to see the answer.'];
}

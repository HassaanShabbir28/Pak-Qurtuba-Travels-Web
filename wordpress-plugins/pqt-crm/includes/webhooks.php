<?php
/**
 * Incoming webhooks (REST): /wp-json/pqt-crm/v1/hook/meta and /wp-json/pqt-crm/v1/hook/google
 *
 * Each endpoint only: checks the request really comes from the provider, stores the raw event once
 * (unique per provider event id), queues a "process_webhook" job and answers 200 at once. The job
 * runs right after the response, and the cron worker retries it if anything fails, so no enquiry is
 * lost when processing breaks. Requests that fail the check are refused and never stored.
 *
 * Meta (WhatsApp Cloud API, Messenger, Instagram, Lead Ads): GET verification with the verify token,
 * POST signed with X-Hub-Signature-256 = HMAC-SHA256(raw body, app secret).
 * Google Ads lead forms: JSON body carrying google_key, compared with the saved webhook key.
 *
 * @package PqtCrm
 */

defined('ABSPATH') || exit;

add_action('rest_api_init', function () {
	register_rest_route(PQT_CRM_REST_NS, '/hook/meta', [
		['methods' => 'GET', 'callback' => 'pqt_crm_hook_meta_verify', 'permission_callback' => '__return_true'],
		['methods' => 'POST', 'callback' => 'pqt_crm_hook_meta', 'permission_callback' => '__return_true'],
	]);
	register_rest_route(PQT_CRM_REST_NS, '/hook/google', [
		['methods' => 'POST', 'callback' => 'pqt_crm_hook_google', 'permission_callback' => '__return_true'],
	]);
});

function pqt_crm_hook_reject($provider, $code, $why) {
	// Log refusals at most once a minute per provider, so a flood cannot fill the log.
	$k = 'pqt_crm_hook_rej_' . $provider;
	if (!get_transient($k)) { set_transient($k, 1, MINUTE_IN_SECONDS); pqt_crm_ilog($provider, 'webhook_refused', false, $code, $why); }
	return new WP_REST_Response(['ok' => false], $code);
}

/** Store once, queue, process after the response. */
function pqt_crm_hook_accept($provider, $event_id, $raw) {
	global $wpdb;
	$t = pqt_crm_table('crm_webhook_events');
	$wpdb->query($wpdb->prepare("INSERT IGNORE INTO $t (provider, event_id, payload, status, received_at) VALUES (%s, %s, %s, 'received', %s)", $provider, substr($event_id, 0, 190), $raw, pqt_crm_now()));
	$id = (int) $wpdb->insert_id;
	if (!$id) return new WP_REST_Response(['ok' => true, 'duplicate' => true], 200); // a retry of an event we already have
	$job = pqt_crm_queue('process_webhook', ['event' => $id], 'wh:' . $id, 0, 2);
	pqt_crm_run_after_response($job);
	return new WP_REST_Response(['ok' => true], 200);
}

function pqt_crm_hook_meta_verify(WP_REST_Request $r) {
	$want = pqt_crm_secret('meta_verify');
	if ($want === '' || $r->get_param('hub_mode') !== 'subscribe' || !hash_equals($want, (string) $r->get_param('hub_verify_token'))) return pqt_crm_hook_reject('meta', 403, 'Verification token did not match');
	pqt_crm_ilog('meta', 'webhook_verified', true, 200);
	$res = new WP_REST_Response(null, 200);
	add_filter('rest_pre_serve_request', function ($served) use ($r) {
		header('Content-Type: text/plain');
		echo preg_replace('/[^0-9A-Za-z_-]/', '', (string) $r->get_param('hub_challenge')); // phpcs:ignore -- digits only
		return true;
	});
	return $res;
}

function pqt_crm_hook_meta(WP_REST_Request $r) {
	$raw = (string) $r->get_body();
	if (strlen($raw) > 512000) return pqt_crm_hook_reject('meta', 413, 'Body too large');
	$secret = pqt_crm_secret('meta_app_secret');
	if ($secret === '') return pqt_crm_hook_reject('meta', 503, 'App secret not saved');
	$sig = (string) $r->get_header('x_hub_signature_256');
	if ($sig === '' || !hash_equals('sha256=' . hash_hmac('sha256', $raw, $secret), $sig)) return pqt_crm_hook_reject('meta', 401, 'Bad signature');
	return pqt_crm_hook_accept('meta', hash('sha256', $raw), $raw);
}

function pqt_crm_hook_google(WP_REST_Request $r) {
	$raw = (string) $r->get_body();
	if (strlen($raw) > 256000) return pqt_crm_hook_reject('google', 413, 'Body too large');
	$want = pqt_crm_secret('google_lead_key');
	$data = json_decode($raw, true);
	if ($want === '') return pqt_crm_hook_reject('google', 503, 'Webhook key not saved');
	if (!is_array($data) || !hash_equals($want, (string) ($data['google_key'] ?? ''))) return pqt_crm_hook_reject('google', 401, 'Bad key');
	$id = (string) ($data['lead_id'] ?? hash('sha256', $raw));
	return pqt_crm_hook_accept('google', $id, $raw);
}

/* ---------- processing (worker) ---------- */

add_filter('pqt_crm_job_process_webhook', function ($res, $p) {
	global $wpdb;
	$t = pqt_crm_table('crm_webhook_events');
	$ev = $wpdb->get_row($wpdb->prepare("SELECT * FROM $t WHERE id = %d", (int) ($p['event'] ?? 0)));
	if (!$ev || $ev->status === 'processed') return true;
	$data = json_decode((string) $ev->payload, true);
	if (!is_array($data)) { $wpdb->update($t, ['status' => 'invalid', 'processed_at' => pqt_crm_now()], ['id' => $ev->id]); return true; }
	$note = $ev->provider === 'google' ? pqt_crm_process_google($data) : ($ev->provider === 'ycloud' ? pqt_crm_process_ycloud($data) : pqt_crm_process_meta($data));
	$wpdb->update($t, ['status' => 'processed', 'note' => mb_substr($note, 0, 255), 'processed_at' => pqt_crm_now()], ['id' => $ev->id]);
	pqt_crm_ilog($ev->provider, 'webhook_processed', true, 200, '', mb_substr($note, 0, 190));
	return true;
}, 10, 2);

/** Channels an ad lead agreed to. WhatsApp only when Settings says the ad forms mention it. */
function pqt_crm_ad_consent($email, $phone) {
	return array_values(array_filter([$email !== '' ? 'email' : '', $phone !== '' && !empty(pqt_crm_settings('inbound')['ads_wa_optin']) ? 'whatsapp' : '']));
}

/** One WhatsApp message to someone who sent an ad lead form. */
function pqt_crm_ad_message($lead_id, $email, $phone) {
	$ch = pqt_crm_ad_consent($email, $phone);
	pqt_crm_intake_consent($lead_id, ['consent_channels' => $ch, 'consent_note' => 'Submitted an ad lead form asking to be contacted.']);
	if (in_array('whatsapp', $ch, true)) pqt_crm_form_wa_queue($lead_id);
}

/** Google Ads lead form → lead. */
function pqt_crm_process_google(array $d) {
	$f = [];
	foreach ((array) ($d['user_column_data'] ?? []) as $c) $f[strtoupper((string) ($c['column_id'] ?? ''))] = (string) ($c['string_value'] ?? '');
	$name = $f['FULL_NAME'] ?? trim(($f['FIRST_NAME'] ?? '') . ' ' . ($f['LAST_NAME'] ?? ''));
	$known = ['FULL_NAME', 'FIRST_NAME', 'LAST_NAME', 'EMAIL', 'PHONE_NUMBER', 'CITY', 'COUNTRY'];
	$extra = [];
	foreach ($f as $k => $v) if (!in_array($k, $known, true) && $v !== '') $extra[] = ucfirst(strtolower(str_replace('_', ' ', $k))) . ': ' . $v;
	[$id, $how] = pqt_crm_capture_lead([
		'name'             => $name,
		'phone'            => $f['PHONE_NUMBER'] ?? '',
		'email'            => $f['EMAIL'] ?? '',
		'city'             => $f['CITY'] ?? '',
		'country'          => $f['COUNTRY'] ?? '',
		'source'           => 'google_ads',
		'source_detail'    => 'Lead form ' . ($d['form_id'] ?? ''),
		'campaign'         => (string) ($d['campaign_id'] ?? ''),
		'original_enquiry' => implode("\n", $extra),
		'consent_channels' => pqt_crm_ad_consent($f['EMAIL'] ?? '', $f['PHONE_NUMBER'] ?? ''),
		'consent_note'     => 'Submitted a Google Ads lead form asking to be contacted.',
		'event_key'        => 'google:' . ($d['lead_id'] ?? ''),
	], 'automation');
	if ($id && $how !== 'exists') pqt_crm_ad_message($id, $f['EMAIL'] ?? '', $f['PHONE_NUMBER'] ?? '');
	return $id ? "Google lead → L-$id ($how)" : 'Google lead not saved: ' . $how;
}

/** Meta webhook → leads, messages and delivery statuses. */
function pqt_crm_process_meta(array $d) {
	$out = [];
	$object = (string) ($d['object'] ?? '');
	foreach ((array) ($d['entry'] ?? []) as $entry) {
		// WhatsApp Cloud API
		foreach ((array) ($entry['changes'] ?? []) as $ch) {
			$v = (array) ($ch['value'] ?? []);
			if ($object === 'whatsapp_business_account') {
				$names = [];
				foreach ((array) ($v['contacts'] ?? []) as $c) $names[(string) ($c['wa_id'] ?? '')] = (string) ($c['profile']['name'] ?? '');
				foreach ((array) ($v['messages'] ?? []) as $m) {
					$from = (string) ($m['from'] ?? '');
					$text = pqt_crm_wa_text($m);
					if ($text === null) continue;
					$out[] = pqt_crm_inbound_message('whatsapp', $from, $names[$from] ?? '', $from, $text, (string) ($m['id'] ?? ''));
				}
				foreach ((array) ($v['statuses'] ?? []) as $st) pqt_crm_message_status((string) ($st['id'] ?? ''), (string) ($st['status'] ?? ''), (string) ($st['errors'][0]['title'] ?? ''));
			} elseif (($ch['field'] ?? '') === 'leadgen') {
				$out[] = pqt_crm_fetch_meta_lead((string) ($v['leadgen_id'] ?? ''), $object === 'instagram' ? 'instagram_ads' : 'facebook_ads');
			} elseif (in_array($ch['field'] ?? '', ['feed', 'comments'], true)) {
				$out[] = 'comment received (comment replies are added in the messaging step)';
			}
		}
		// Messenger and Instagram Direct
		foreach ((array) ($entry['messaging'] ?? []) as $m) {
			if (empty($m['message']) || !empty($m['message']['is_echo'])) continue;
			$channel = $object === 'instagram' ? 'instagram' : 'messenger';
			$out[] = pqt_crm_inbound_message($channel, (string) ($m['sender']['id'] ?? ''), '', '', (string) ($m['message']['text'] ?? '[attachment]'), (string) ($m['message']['mid'] ?? ''));
		}
	}
	return $out ? implode('; ', array_slice($out, 0, 5)) : 'nothing to do';
}

/**
 * A customer wrote to us. Find their conversation (or lead by phone), create the lead if new, store
 * the message once, and open the 24-hour reply window.
 */
/** True when the whole message only asks us to stop writing ("STOP", "unsubscribe", "message band karo"). */
function pqt_crm_is_stop_message($text) {
	$t = trim(preg_replace('/[^a-z]+/', ' ', strtolower((string) $text)));
	$t = trim(preg_replace('/^(please|plz|pls) | (please|plz|pls)$/', '', $t));
	return (bool) preg_match('/^(stop|stop all|unsubscribe|opt out|optout|stop (the |all |your |sending )*(messages?|messaging|texts?|texting)( me)?|(do not|don t|dont) (message|contact|text) me( again| anymore)?|(mujhe )?(messages?|msgs?) (band|na) (karo|karein|karen|kar do|kar dein|kar den|bhejo|bhejein))$/', $t);
}

function pqt_crm_inbound_message($channel, $external, $name, $phone, $text, $mid, array $opts = []) {
	global $wpdb;
	if ($external === '') return 'message without sender ignored';
	$uid = (string) ($opts['user_id'] ?? '');
	$conv = pqt_crm_wa_conversation($external, $uid, $channel);
	$lead = $conv ? pqt_crm_lead($conv->lead_id) : null;
	if (!$lead && $channel === 'whatsapp' && $phone !== '' && ($asked = pqt_crm_find_duplicate($phone, '')) && pqt_crm_form_wa_wrote($asked->id)) { // answers our message after a form
		$lead = $asked;
		$wpdb->update(pqt_crm_table('crm_conversations'), ['external_id' => $external, 'wa_user' => $uid], ['id' => pqt_crm_conversation_for($lead->id, 'whatsapp')->id]);
		$conv = pqt_crm_conversation_for($lead->id, 'whatsapp');
	}
	$stop = pqt_crm_is_stop_message($text);
	// The company number also serves old customers and suppliers. Someone already known is not answered by
	// the AI, and becomes a lead only when they ask about travel; other chats stay on the phone.
	$fin = $lead && in_array($lead->stage, ['booked', 'lost', 'closed'], true);
	$old = $channel === 'whatsapp' && !$stop && (!$lead || $fin) && !empty(pqt_crm_settings('channels')['whatsapp_new_only']) && pqt_crm_wa_is_old($phone, $uid);
	if ($old && empty($opts['ad']) && !pqt_crm_wa_is_enquiry($text)) {
		if ($lead) pqt_crm_add_message($conv, 'in', 'customer', $text, 'received', $mid !== '' ? $channel . ':' . $mid : null);
		return 'existing contact, not an enquiry: left to the phone';
	}
	// A finished lead that writes again starts a new one, except when the customer only says STOP.
	$ad_service = !empty($opts['ad']) && pqt_crm_discovery_analyse($text)['service'] === '' ? pqt_crm_ad_service((string) $opts['ad']) : ''; // "more info on this?" is about the ad
	if (!$lead || (!$stop && in_array($lead->stage, ['booked', 'lost', 'closed'], true))) {
		$src = ['whatsapp' => 'whatsapp', 'messenger' => 'messenger', 'instagram' => 'instagram_dm'][$channel];
		[$lid, $how] = pqt_crm_capture_lead(['name' => $name, 'phone' => $phone, 'source' => $src, 'original_enquiry' => $text, 'service' => $ad_service, 'contact_pref' => $channel === 'instagram' ? 'instagram' : $channel, 'source_detail' => $opts['detail'] ?? '', 'source_url' => $opts['url'] ?? ''], 'automation');
		if (!$lid) return 'message not saved: ' . $how;
		$lead = pqt_crm_lead($lid);
		$conv = pqt_crm_conversation_for($lid, $channel);
		if ($conv->external_id === '') $wpdb->update(pqt_crm_table('crm_conversations'), ['external_id' => $external, 'wa_user' => $uid], ['id' => $conv->id]);
		$conv = pqt_crm_conversation_for($lid, $channel);
		if ($old && !$lead->ai_paused) {
			pqt_crm_human_took_over($lead, 'This person was already in contact with us on the company number, so a team member should answer.', 'automation');
			$lead = pqt_crm_lead($lid);
		}
	}
	if ($ad_service !== '' && (string) $lead->service === '') pqt_crm_touch_lead($lead->id, ['service' => $ad_service]);
	pqt_crm_add_message($conv, 'in', 'customer', $text, 'received', $mid !== '' ? $channel . ':' . $mid : null);
	if ($uid !== '' && $conv->wa_user !== $uid) $wpdb->update(pqt_crm_table('crm_conversations'), ['wa_user' => $uid], ['id' => $conv->id]);
	if ($phone !== '' && $lead->phone_norm === '') pqt_crm_touch_lead($lead->id, ['phone' => $phone, 'phone_norm' => pqt_crm_norm_phone($phone)]); // the number was hidden before
	if ($stop) { // no reply, no follow-up, no AI
		if (!$lead->opted_out) pqt_crm_lead_opt_out($lead, 'Customer wrote STOP on ' . (pqt_crm_channels()[$channel] ?? $channel), 'automation');
		return "$channel message: opted out " . pqt_crm_lead_ref($lead);
	}
	if (in_array($lead->stage, ['captured', 'eligibility', 'contacted'], true)) pqt_crm_touch_lead($lead->id, ['stage' => 'responded']);
	do_action('pqt_crm_customer_message', (int) $lead->id, $channel, (int) $conv->id);
	return "$channel message → " . pqt_crm_lead_ref($lead);
}

/** What an ad or post is about, from its text. Umrah ads often quote Hajj (and the other way round): the word used more wins. */
function pqt_crm_ad_service($text) {
	$t = mb_strtolower((string) $text);
	$u = preg_match_all('/umrah|umra\b|عمرہ/u', $t);
	$h = preg_match_all('/hajj|حج/u', $t);
	if ($u && $u >= $h) return preg_match('/rama[dz]an|ramzan|رمضان/u', $t) ? 'ramadan_umrah' : 'umrah';
	return $h ? 'hajj' : pqt_crm_guess_service($t);
}

/** Delivery / read receipts from WhatsApp. */
function pqt_crm_message_status($provider_id, $status, $error) {
	global $wpdb;
	if ($provider_id === '' || !in_array($status, ['sent', 'delivered', 'read', 'failed'], true)) return;
	// Receipts can arrive out of order: never go back from read to delivered, or from delivered to failed.
	$rank = ['sent' => 1, 'failed' => 2, 'delivered' => 3, 'read' => 4];
	$now = (string) $wpdb->get_var($wpdb->prepare('SELECT status FROM ' . pqt_crm_table('crm_messages') . ' WHERE external_id = %s', $provider_id));
	if (($rank[$now] ?? 0) >= $rank[$status]) return;
	$wpdb->update(pqt_crm_table('crm_messages'), array_filter(['status' => $status, 'error' => $error !== '' ? mb_substr($error, 0, 255) : null]), ['external_id' => $provider_id]);
	if ($status === 'failed') pqt_crm_ilog('whatsapp', 'delivery_failed', false, 0, $error, $provider_id);
}

/** Lead Ads send only an id; the answers are fetched with the Page token. */
function pqt_crm_fetch_meta_lead($leadgen_id, $source) {
	if ($leadgen_id === '') return 'lead without id';
	$token = pqt_crm_secret('meta_page_token');
	if ($token === '') throw new Exception('Page access token not saved; lead ' . $leadgen_id . ' waits until it is.'); // retried later
	$r = wp_remote_get(PQT_CRM_GRAPH . rawurlencode($leadgen_id) . '?fields=field_data,ad_name,campaign_name,form_id,created_time', ['timeout' => 20, 'headers' => ['Authorization' => 'Bearer ' . $token]]);
	$code = is_wp_error($r) ? 0 : (int) wp_remote_retrieve_response_code($r);
	pqt_crm_ilog('meta', 'lead_fetch', $code === 200, $code, is_wp_error($r) ? $r->get_error_message() : '', $leadgen_id);
	if ($code !== 200) throw new Exception('Could not fetch Meta lead ' . $leadgen_id . ' (HTTP ' . $code . ').');
	$j = json_decode((string) wp_remote_retrieve_body($r), true) ?: [];
	$f = [];
	foreach ((array) ($j['field_data'] ?? []) as $x) $f[strtolower((string) ($x['name'] ?? ''))] = (string) (($x['values'] ?? [''])[0] ?? '');
	$known = ['full_name', 'first_name', 'last_name', 'email', 'phone_number', 'city', 'country'];
	$extra = [];
	foreach ($f as $k => $v) if (!in_array($k, $known, true) && $v !== '') $extra[] = ucfirst(str_replace('_', ' ', $k)) . ': ' . $v;
	[$id, $how] = pqt_crm_capture_lead([
		'name'             => $f['full_name'] ?? trim(($f['first_name'] ?? '') . ' ' . ($f['last_name'] ?? '')),
		'phone'            => $f['phone_number'] ?? '',
		'email'            => $f['email'] ?? '',
		'city'             => $f['city'] ?? '',
		'source'           => $source,
		'source_detail'    => (string) ($j['ad_name'] ?? ''),
		'campaign'         => (string) ($j['campaign_name'] ?? ''),
		'original_enquiry' => implode("\n", $extra),
		'consent_channels' => pqt_crm_ad_consent($f['email'] ?? '', $f['phone_number'] ?? ''),
		'consent_note'     => 'Submitted a ' . ($source === 'instagram_ads' ? 'Instagram' : 'Facebook') . ' lead form asking to be contacted.',
		'event_key'        => 'meta:' . $leadgen_id,
	], 'automation');
	if ($id && $how !== 'exists') pqt_crm_ad_message($id, $f['email'] ?? '', $f['phone_number'] ?? '');
	return $id ? "Meta lead → L-$id ($how)" : 'Meta lead not saved: ' . $how;
}

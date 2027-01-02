<?php
/**
 * Messaging channels behind one interface. Every outgoing message goes through pqt_crm_send():
 *
 *   1. it is stored in the conversation first (status "queued"),
 *   2. a "send_message" job is queued with a dedupe key, so the same reply is never sent twice,
 *   3. the worker re-checks everything right before sending: emergency stop, automation switch,
 *      opt-out, channel switch, contact permission, messaging window, and test mode,
 *   4. in test mode the message is marked "simulated" and never leaves the server,
 *   5. the result (sent / failed, with the provider's id) is written back and logged.
 *
 * Staff messages (sender "human") do not need the automation switch, but still respect opt-out, the
 * channel switch, the emergency stop and the platforms' messaging windows.
 *
 * Real API calls for WhatsApp, Messenger and Instagram are written to the providers' documented
 * endpoints but stay unverified until the company's accounts are approved and keys are saved: the
 * connection shows "Saved, not yet verified" until a real call succeeds.
 *
 * @package PqtCrm
 */

defined('ABSPATH') || exit;

define('PQT_CRM_GRAPH', 'https://graph.facebook.com/v21.0/');

abstract class PQT_CRM_Channel {
	/** Settings key, e.g. "whatsapp". */
	abstract public function key();
	/** Credential group in pqt_crm_secret_fields(), or '' when none is needed. */
	public function secret_group() { return ''; }
	/** Are the needed keys saved? */
	public function configured() {
		$g = $this->secret_group();
		if ($g === '') return true;
		foreach (array_keys(pqt_crm_secret_fields()[$g][1]) as $f) if (pqt_crm_secret($f) === '' && $this->needs($f)) return false;
		return true;
	}
	/** Which keys of the group this channel really needs. */
	protected function needs($field) { return true; }
	/** Where to send: phone, email, or the customer's id on the platform. '' when unknown. */
	abstract public function address($lead, $conv);
	/** Is a free-form message allowed now (e.g. within 24 h of the customer's last message)? */
	public function window_open($conv) {
		return $conv->window_until && strtotime($conv->window_until . ' UTC') > time();
	}
	/**
	 * Send for real. Return ['ok' => bool, 'id' => provider id, 'error' => text, 'http' => code,
	 * 'retry_in' => seconds when rate-limited].
	 */
	abstract public function deliver($to, $body, array $opts);

	/** Shared HTTP helper: JSON POST, never logs the token. */
	protected function post_json($url, array $body, $token, array $auth = []) {
		$r = wp_remote_post($url, ['timeout' => 20, 'headers' => ($auth ?: ['Authorization' => 'Bearer ' . $token]) + ['Content-Type' => 'application/json'], 'body' => wp_json_encode($body)]);
		if (is_wp_error($r)) {
			$e = $r->get_error_message();
			// Never reached the provider (DNS / refused / TLS): safe to try again. Anything else (timeout,
			// connection dropped) may have been accepted, so it must not be resent automatically.
			$before = (bool) preg_match('/resolve host|could not resolve|failed to connect|connection refused|ssl certificate|SSL connect/i', $e);
			return ['ok' => false, 'error' => $e, 'http' => 0, 'unknown' => !$before];
		}
		$code = (int) wp_remote_retrieve_response_code($r);
		$json = json_decode((string) wp_remote_retrieve_body($r), true) ?: [];
		if ($code >= 200 && $code < 300) return ['ok' => true, 'http' => $code, 'json' => $json];
		$err = $json['error']['message'] ?? ('HTTP ' . $code);
		$out = ['ok' => false, 'http' => $code, 'error' => $err, 'unknown' => $code >= 500];
		if ($code === 429 || in_array((int) ($json['error']['code'] ?? 0), [4, 17, 32, 613, 80007, 130429, 131056], true)) $out['retry_in'] = max(60, (int) wp_remote_retrieve_header($r, 'retry-after'));
		return $out;
	}
}

class PQT_CRM_Channel_WhatsApp extends PQT_CRM_Channel {
	public function key() { return 'whatsapp'; }
	public function secret_group() { return pqt_crm_wa_provider() === 'ycloud' ? 'ycloud' : 'whatsapp'; }
	protected function needs($f) { return $f !== 'wa_business_id'; }
	public function configured() { return parent::configured() && (pqt_crm_wa_provider() !== 'ycloud' || pqt_crm_norm_phone(pqt_crm_settings('channels')['whatsapp_number']) !== ''); }
	/** The phone number, or the WhatsApp user id ("PK.123") of customers who hide their number. */
	public function address($lead, $conv) {
		if ($lead->phone_norm !== '') return $lead->phone_norm;
		return pqt_crm_wa_provider() === 'ycloud' ? ($conv->wa_user ?: $conv->external_id) : '';
	}
	public function deliver($to, $body, array $opts) {
		$ycloud = pqt_crm_wa_provider() === 'ycloud';
		$msg = $ycloud
			? ['from' => '+' . pqt_crm_norm_phone(pqt_crm_settings('channels')['whatsapp_number'])] + (strpos($to, '.') !== false ? ['recipient' => $to] : ['to' => '+' . $to]) + (!empty($opts['msg_id']) ? ['externalId' => 'pqt-' . (int) $opts['msg_id']] : [])
			: ['messaging_product' => 'whatsapp', 'to' => $to];
		if (!empty($opts['template'])) {
			$msg['type'] = 'template';
			$msg['template'] = ['name' => $opts['template'], 'language' => ['code' => $opts['template_lang'] ?? 'en']];
			if (!empty($opts['template_params'])) $msg['template']['components'] = [['type' => 'body', 'parameters' => array_map(fn($v) => ['type' => 'text', 'text' => (string) $v], array_values((array) $opts['template_params']))]];
		} else {
			$msg['type'] = 'text';
			$msg['text'] = ['body' => $body, 'preview_url' => true];
		}
		if ($ycloud) {
			$r = $this->post_json(PQT_CRM_YCLOUD . 'whatsapp/messages', $msg, '', ['X-API-Key' => pqt_crm_secret('ycloud_key')]);
			if ($r['ok']) $r['id'] = (string) ($r['json']['id'] ?? '');
			return $r;
		}
		$r = $this->post_json(PQT_CRM_GRAPH . rawurlencode(pqt_crm_secret('wa_phone_number_id')) . '/messages', $msg, pqt_crm_secret('wa_token'));
		if ($r['ok']) $r['id'] = $r['json']['messages'][0]['id'] ?? '';
		return $r;
	}
}

class PQT_CRM_Channel_Messenger extends PQT_CRM_Channel {
	public function key() { return 'messenger'; }
	public function secret_group() { return 'meta'; }
	protected function needs($f) { return $f === 'meta_page_token'; }
	public function address($lead, $conv) { return $conv->external_id; } // page-scoped id of the customer
	public function deliver($to, $body, array $opts) {
		$r = $this->post_json(PQT_CRM_GRAPH . 'me/messages', ['recipient' => ['id' => $to], 'messaging_type' => 'RESPONSE', 'message' => ['text' => $body]], pqt_crm_secret('meta_page_token'));
		if ($r['ok']) $r['id'] = $r['json']['message_id'] ?? '';
		return $r;
	}
}

class PQT_CRM_Channel_Instagram extends PQT_CRM_Channel_Messenger {
	public function key() { return 'instagram'; }
}

class PQT_CRM_Channel_Email extends PQT_CRM_Channel {
	public function key() { return 'email'; }
	public function address($lead, $conv) { return $lead->email; }
	public function window_open($conv) { return true; } // email has no messaging window; permission is checked instead
	public function deliver($to, $body, array $opts) {
		$from = pqt_crm_settings('channels')['email_from'] ?: get_option('admin_email');
		$ok = wp_mail($to, $opts['subject'] ?? 'Pak Qurtuba Travels', $body, ['From: Pak Qurtuba Travels <' . $from . '>', 'Reply-To: ' . $from]);
		return $ok ? ['ok' => true, 'id' => 'mail-' . wp_generate_uuid4()] : ['ok' => false, 'error' => 'The mail server did not accept the message.'];
	}
}

/** Registered channels: key => instance. */
function pqt_crm_channel($key) {
	static $map = null;
	if ($map === null) {
		$map = apply_filters('pqt_crm_channel_classes', [
			'whatsapp'  => new PQT_CRM_Channel_WhatsApp(),
			'messenger' => new PQT_CRM_Channel_Messenger(),
			'instagram' => new PQT_CRM_Channel_Instagram(),
			'email'     => new PQT_CRM_Channel_Email(),
		]);
	}
	return $map[$key] ?? null;
}

/**
 * Queue a message to a lead. $sender: human | ai | automation.
 * Returns [message_id, ''] or [0, reason it cannot be sent].
 */
function pqt_crm_send($lead_id, $channel, $body, $sender = 'automation', array $opts = []) {
	$lead = pqt_crm_lead($lead_id);
	$ch = pqt_crm_channel($channel);
	if (!$lead || !$ch) return [0, 'Unknown lead or channel.'];
	$body = trim((string) $body);
	if ($body === '' && empty($opts['template'])) return [0, 'The message is empty.'];
	$why = pqt_crm_send_blocker($lead, $channel, $sender, pqt_crm_conversation_for($lead->id, $channel), $opts);
	if ($why !== '') return [0, $why];
	$conv = pqt_crm_conversation_for($lead->id, $channel);
	$me = $sender === 'human' ? pqt_crm_me() : null;
	$mid = pqt_crm_add_message($conv, 'out', $sender, $body !== '' ? $body : '[Template: ' . $opts['template'] . ']', 'queued', null, $me ? (int) $me->id : 0);
	$dedupe = isset($opts['dedupe']) ? 'send:' . $opts['dedupe'] : 'send:msg' . $mid;
	$job = pqt_crm_queue('send_message', ['message_id' => $mid, 'lead_id' => (int) $lead->id, 'channel' => $channel, 'sender' => $sender, 'opts' => array_intersect_key($opts, array_flip(['template', 'template_lang', 'template_params', 'subject', 'handover']))], $dedupe, 0, $sender === 'human' ? 1 : 4);
	if ($job && in_array($sender, ['human', 'ai'], true)) pqt_crm_run_after_response($job); // a live chat should not wait for the next minute
	return [$mid, ''];
}

/** Why a message may not be sent now ('' = allowed). Checked when queuing and again right before sending. */
function pqt_crm_send_blocker($lead, $channel, $sender, $conv, array $opts = []) {
	$g = pqt_crm_settings('general');
	$c = pqt_crm_settings('channels');
	if (!empty($g['emergency_stop'])) return 'Emergency stop is on.';
	if ($lead->opted_out || pqt_crm_is_suppressed($lead->phone, $lead->email)) return 'The customer opted out.';
	if (empty($c[$channel . '_enabled'])) return 'This channel is switched off in Automation settings.';
	if ($sender !== 'human') {
		if (empty($g['automation_enabled'])) return 'Automation is switched off.';
		// The AI's own goodbye ("a consultant will contact you") still goes out: handing over pauses only this
		// chat. A person taking over pauses the lead, and that always stops it.
		if ($lead->ai_paused || ($conv->ai_paused && empty($opts['handover']))) return 'A team member has taken over this conversation.';
	}
	// Trial: automatic WhatsApp messages go only to the numbers listed in Settings.
	if ($sender !== 'human' && $channel === 'whatsapp' && trim((string) ($c['whatsapp_trial'] ?? '')) !== '') {
		if (!in_array($lead->phone_norm, pqt_crm_wa_trial(), true)) return 'Trial: automatic WhatsApp messages go only to the trial numbers in Settings.';
	}
	$ch = pqt_crm_channel($channel);
	if ($ch->address($lead, $conv) === '') return 'No address for this customer on ' . pqt_crm_channels()[$channel] . '.';
	$open = $ch->window_open($conv);
	$consent = in_array($channel, array_filter(explode(',', (string) $lead->consent_channels)), true);
	if (in_array($channel, ['messenger', 'instagram'], true) && !$open) return 'The customer has not messaged us in the last 24 hours, so Meta does not allow a message now.';
	if ($channel === 'whatsapp' && !$open && !$consent) return 'No WhatsApp permission recorded and no open 24-hour window.';
	if ($channel === 'whatsapp' && !$open && empty($opts['template'])) return 'The customer has not messaged us in the last 24 hours, so WhatsApp only accepts an approved template now.';
	if ($channel === 'email' && !$consent && $sender !== 'human') return 'No email permission recorded.';
	return '';
}

/** Worker: actually send (or simulate) a queued message. */
add_filter('pqt_crm_job_send_message', function ($res, $p) {
	global $wpdb;
	$mt = pqt_crm_table('crm_messages');
	$msg = $wpdb->get_row($wpdb->prepare("SELECT * FROM $mt WHERE id = %d", (int) ($p['message_id'] ?? 0)));
	if ($msg && $msg->status === 'sending') { // a previous run died while sending: the provider may have it
		$wpdb->update($mt, ['status' => 'unknown', 'error' => 'Sending was interrupted. Check with the customer before sending again.'], ['id' => $msg->id]);
		return true;
	}
	if (!$msg || $msg->status !== 'queued') return true; // already handled, never send twice
	$lead = pqt_crm_lead((int) $p['lead_id']);
	$ch = pqt_crm_channel((string) $p['channel']);
	$conv = $wpdb->get_row($wpdb->prepare('SELECT * FROM ' . pqt_crm_table('crm_conversations') . ' WHERE id = %d', $msg->conversation_id));
	if (!$lead || !$ch || !$conv) { $wpdb->update($mt, ['status' => 'failed', 'error' => 'Lead or channel no longer exists.'], ['id' => $msg->id]); return true; }

	$why = pqt_crm_send_blocker($lead, $ch->key(), (string) $p['sender'], $conv, (array) ($p['opts'] ?? []));
	if ($why !== '') { $wpdb->update($mt, ['status' => 'blocked', 'error' => mb_substr($why, 0, 255)], ['id' => $msg->id]); return true; }

	if (!empty(pqt_crm_settings('general')['test_mode'])) {
		$wpdb->update($mt, ['status' => 'simulated'], ['id' => $msg->id]);
		pqt_crm_ilog($ch->key(), 'send_simulated', true, 0, '', 'msg#' . $msg->id);
		return true;
	}
	if (!$ch->configured()) { $wpdb->update($mt, ['status' => 'failed', 'error' => 'Channel keys are not saved.'], ['id' => $msg->id]); return true; }

	// Claim the message for this one attempt (atomic), so two workers can never both send it.
	if (!$wpdb->query($wpdb->prepare("UPDATE $mt SET status = 'sending' WHERE id = %d AND status = 'queued'", $msg->id))) return true;
	$r = $ch->deliver($ch->address($lead, $conv), (string) $msg->body, ['msg_id' => (int) $msg->id] + (array) ($p['opts'] ?? []));
	pqt_crm_ilog($ch->key(), 'send', !empty($r['ok']), (int) ($r['http'] ?? 0), (string) ($r['error'] ?? ''), 'msg#' . $msg->id);
	if (!empty($r['ok'])) {
		$wpdb->update($mt, ['status' => 'sent', 'external_id' => ($r['id'] ?? '') !== '' ? $r['id'] : null], ['id' => $msg->id]);
		$grp = $ch->secret_group();
		if ($grp !== '') update_option('pqt_crm_verified_' . $grp, time(), false);
		return true;
	}
	if (!empty($r['unknown'])) { // accepted or not? Do not guess, do not resend: staff check (status webhooks may still confirm)
		$wpdb->update($mt, ['status' => 'unknown', 'error' => mb_substr('Not confirmed: ' . (string) ($r['error'] ?? ''), 0, 255)], ['id' => $msg->id]);
		do_action('pqt_crm_delivery_unknown', $msg->id);
		return true;
	}
	$wpdb->update($mt, ['status' => 'queued', 'error' => mb_substr((string) ($r['error'] ?? 'Failed'), 0, 255)], ['id' => $msg->id]); // definitely not sent
	if (!empty($r['retry_in'])) return ['retry_in' => (int) $r['retry_in'], 'reason' => 'Rate limited by provider'];
	return (string) ($r['error'] ?? 'Sending failed'); // retried with backoff, then dead
}, 10, 2);

/** When a send job dies, mark its message as failed so staff see it. */
add_action('pqt_crm_job_dead', function ($job) {
	if ($job->type !== 'send_message') return;
	$p = json_decode((string) $job->payload, true) ?: [];
	global $wpdb;
	$wpdb->update(pqt_crm_table('crm_messages'), ['status' => 'failed'], ['id' => (int) ($p['message_id'] ?? 0), 'status' => 'queued']);
});

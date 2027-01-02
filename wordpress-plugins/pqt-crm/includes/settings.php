<?php
/**
 * Automation settings (Supervisor and Admins): one option per tab, plus encrypted credentials.
 *
 * Credentials (API keys, access tokens, app secrets) are encrypted with libsodium. The key is the
 * constant PQT_CRM_SECRET_KEY in wp-config.php (32 random bytes, base64), kept separate from the
 * WordPress salts so rotating the salts does not lose the saved keys. Without that constant the key
 * is derived from the salts (older installs); values saved that way are still readable and are
 * re-encrypted with the new key the next time they are saved. They are write-only in the interface (a saved key is never shown again,
 * only "Saved"), and are never written to logs. Only the CRM Supervisor can change them.
 *
 * @package PqtCrm
 */

defined('ABSPATH') || exit;

/** Tabs: slug => [label, help]. */
function pqt_crm_settings_tabs() {
	return [
		'general'    => ['General', 'Switch automation on or off, test mode, business hours and language.'],
		'inbound'    => ['Inbound sources', 'Where enquiries come from: the website, ads and the chatbot.'],
		'outbound'   => ['Outbound discovery', 'What to search for in public enquiries, and how often.'],
		'channels'   => ['Messaging channels', 'WhatsApp, Messenger, Instagram and email connections.'],
		'ai'         => ['AI assistant', 'What the assistant knows, how it talks and when it hands over.'],
		'followups'  => ['Follow-ups', 'When to follow up, how often and when to stop.'],
		'assignment' => ['Lead assignment', 'Who receives new leads automatically.'],
		'security'   => ['Security & health', 'Emergency stop, connection health, errors and opt-outs.'],
	];
}

/** Defaults. Everything that sends anything starts switched off. */
function pqt_crm_settings_defaults() {
	return [
		'general' => [
			'automation_enabled' => 0,
			'test_mode'          => 1,
			'emergency_stop'     => 0,
			'hours_start'        => '10:00',
			'hours_end'          => '21:00',
			'work_days'          => ['mon', 'tue', 'wed', 'thu', 'fri', 'sat'],
			'language'           => 'auto',
		],
		'inbound' => [
			'website_enabled'   => 1,
			'chatbot_enabled'   => 1,
			'google_ads_enabled'=> 0,
			'meta_ads_enabled'  => 0,
			'acknowledge'       => 1,
			'form_whatsapp'     => 0,
			'form_wa_daily'     => 50,
			'ads_wa_optin'      => 0,
		],
		'outbound' => [
			'enabled'        => 0,
			'keywords'       => "Looking for an Umrah package\nNeed a Ramadan Umrah package\nAffordable Umrah package\nBest Umrah travel agency in Lahore\nLooking for Hajj packages\nNeed Umrah visa\nUmrah package for family\nRecommend an Umrah travel agent\nNeed airline tickets\nUmrah package from Pakistan\numrah package chahiye\numrah jana hai\nkoi reasonable umrah package\nhajj package bata",
			'exclude'        => "job\nvisa scam\nfree umrah giveaway",
			'areas'          => 'Pakistan, United Kingdom, United States, United Arab Emirates, Turkey',
			'frequency'      => 'daily',
			'freshness_days' => 14,
			'min_relevance'  => 60,
			'review_required'=> 1,
			'provider'       => 'mock',
			'sites'          => "facebook.com\ninstagram.com\nx.com\nthreads.net\nreddit.com\nquora.com\nlinkedin.com/posts\ntiktok.com",
			'competitors'    => '',
			'reddit_search'  => 0,
			'per_run'        => 3,
			'daily_limit'    => 20,
		],
		'channels' => [
			'whatsapp_enabled'  => 0,
			'messenger_enabled' => 0,
			'instagram_enabled' => 0,
			'email_enabled'     => 0,
			'comments_enabled'  => 0,
			'email_from'        => '',
			'whatsapp_number'   => '',
			'whatsapp_provider' => 'ycloud',
			'whatsapp_trial'    => '',
			'whatsapp_new_only' => 1,
		],
		'ai' => [
			'enabled'      => 0,
			'provider'     => '',
			'tone'         => 'Warm, polite and brief. Greet with Assalamualaikum. Never pretend to be a person.',
			'languages'    => ['en', 'ur', 'roman_ur'],
			'questions'    => "Which service do you need: Hajj, Umrah or something else?\nWhen are you planning to travel?\nHow many adults, children and infants?\nWhich city will you depart from?\nWhich hotel category do you prefer?\nWhat is your approximate budget?\nWould you like to speak with a travel consultant?",
			'handover'     => ['call_request', 'booking', 'discount', 'missing_price', 'complex', 'complaint', 'ready'],
			'disclaimer'   => 'Prices and availability are confirmed by our team before booking.',
			'model'        => 'claude-haiku-5-5',
			'daily_limit'  => 200,
		],
		'followups' => [
			'enabled'       => 0,
			'first_after_h' => 24,
			'then_every_h'  => 72,
			'max'           => 3,
			'quiet_hours'   => 1,
			'customer_enabled' => 0,
			'customer_text'    => 'Assalamualaikum {name}! This is Pak Qurtuba Travels following up on your enquiry. Do you still need help with it? Reply here and our team will assist you. Reply STOP to stop these messages.',
			'wa_template'      => '',
		],
		'assignment' => [
			'strategy'      => 'manual',
			'pool'          => [],
			'away'          => [],
			'specialists'   => [],
			'default_owner' => 0,
			'notify'        => 1,
			'remind'        => 1,
			'remind_after_h'   => 2,
			'escalate_after_h' => 24,
		],
		'security' => [
			'log_retention_days' => 365,
		],
	];
}

function pqt_crm_settings($tab) {
	$def = pqt_crm_settings_defaults()[$tab] ?? [];
	$saved = get_option('pqt_crm_set_' . $tab, []);
	return array_merge($def, is_array($saved) ? $saved : []);
}

function pqt_crm_save_settings($tab, array $values) {
	update_option('pqt_crm_set_' . $tab, $values, false);
}

/* ---------- credentials ---------- */

/** Credential fields per connection: key => [label, help]. Values are never shown after saving. */
function pqt_crm_secret_fields() {
	return [
		'ycloud' => ['WhatsApp (YCloud)', [
			'ycloud_key'         => ['API key', 'From YCloud › Developers › API Keys.'],
			'ycloud_hook_secret' => ['Webhook secret', 'From YCloud › Developers › Webhook, after adding our webhook address (Security & health tab).'],
		]],
		'whatsapp' => ['WhatsApp (Meta direct)', [
			'wa_phone_number_id' => ['Phone number ID', 'From Meta WhatsApp Manager > API setup.'],
			'wa_business_id'     => ['WhatsApp Business account ID', 'From Meta Business settings.'],
			'wa_token'           => ['Permanent access token', 'A system user token with whatsapp_business_messaging permission.'],
		]],
		'meta' => ['Facebook & Instagram (Meta app)', [
			'meta_app_id'      => ['App ID', 'From developers.facebook.com > your app.'],
			'meta_app_secret'  => ['App secret', 'Used to check that webhooks really come from Meta.'],
			'meta_page_token'  => ['Page access token', 'For Messenger, Instagram DMs, comments and Lead Ads.'],
			'meta_verify'      => ['Webhook verify token', 'Any long random text; the same text goes into the Meta app.'],
		]],
		'google' => ['Google Ads lead forms', [
			'google_lead_key' => ['Lead form webhook key', 'The key you enter in Google Ads > lead form > webhook.'],
		]],
		'search' => ['Outbound search', [
			'serper_key'      => ['Serper.dev API key', 'Google results through Serper.dev. From serper.dev > API key. Free 2,500 searches, no card.'],
			'brave_key'       => ['Brave Search API key', 'For automatic outbound search through Brave (has a free monthly quota).'],
			'google_cse_key'  => ['Search API key', 'For outbound discovery through Google Programmable Search (free daily quota).'],
			'google_cse_cx'   => ['Search engine ID', 'The cx value of the Programmable Search engine.'],
		]],
		'ai' => ['AI model', [
			'ai_key' => ['AI API key', 'From the AI provider. Usage is billed by the provider; add it only after approval.'],
		]],
	];
}

/** Encryption keys: [current, older ones still accepted for reading]. */
function pqt_crm_secret_keys() {
	$legacy = sodium_crypto_generichash('pqt-crm-secrets|' . wp_salt('auth') . wp_salt('secure_auth'), '', SODIUM_CRYPTO_SECRETBOX_KEYBYTES);
	if (defined('PQT_CRM_SECRET_KEY')) {
		$k = base64_decode((string) PQT_CRM_SECRET_KEY, true);
		if ($k !== false && strlen($k) === SODIUM_CRYPTO_SECRETBOX_KEYBYTES) return [$k, $legacy];
	}
	return [$legacy];
}

function pqt_crm_secret_key() {
	return pqt_crm_secret_keys()[0];
}

function pqt_crm_secret_set($name, $value) {
	$all = get_option('pqt_crm_secrets', []);
	if (!is_array($all)) $all = [];
	if ($value === '') {
		unset($all[$name]);
	} else {
		$nonce = random_bytes(SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
		$all[$name] = ['v' => base64_encode($nonce . sodium_crypto_secretbox($value, $nonce, pqt_crm_secret_key())), 'at' => time()];
	}
	update_option('pqt_crm_secrets', $all, false);
}

/** Decrypted value for server-side use only. Never echo this. */
function pqt_crm_secret($name) {
	$all = get_option('pqt_crm_secrets', []);
	if (empty($all[$name]['v'])) return '';
	$raw = base64_decode($all[$name]['v'], true);
	if ($raw === false || strlen($raw) <= SODIUM_CRYPTO_SECRETBOX_NONCEBYTES) return '';
	foreach (pqt_crm_secret_keys() as $key) {
		$plain = sodium_crypto_secretbox_open(substr($raw, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES), substr($raw, 0, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES), $key);
		if ($plain !== false) return $plain;
	}
	return '';
}

/** Saved but cannot be decrypted (e.g. the key in wp-config.php changed): must be entered again. */
function pqt_crm_secret_unreadable($name) {
	return pqt_crm_secret_saved_at($name) > 0 && pqt_crm_secret($name) === '';
}

function pqt_crm_secret_saved_at($name) {
	$all = get_option('pqt_crm_secrets', []);
	return !empty($all[$name]['at']) ? (int) $all[$name]['at'] : 0;
}

/**
 * Connection health, honest: a connection is "Waiting for credentials" until its keys are saved,
 * and "Saved, not yet verified" until a real test call succeeds (added with each integration).
 */
function pqt_crm_connection_status($group) {
	$fields = array_keys(pqt_crm_secret_fields()[$group][1] ?? []);
	$have = array_filter($fields, fn($f) => pqt_crm_secret_saved_at($f) > 0);
	if (!$have) return ['Waiting for credentials', 'off'];
	foreach ($have as $f) if (pqt_crm_secret_unreadable($f)) return ['A saved key cannot be read: enter it again', 'off'];
	if (count($have) < count($fields)) return ['Partly set up', 'warn'];
	$ok = get_option('pqt_crm_verified_' . $group);
	return $ok ? ['Connected', 'on'] : ['Saved, not yet verified', 'warn'];
}

/* ---------- saving from the Settings page ---------- */

function pqt_crm_handle_settings_action() {
	if (!pqt_crm_can('pqt_manage_settings')) return ['error', 'You do not have permission to change settings.'];
	if (!pqt_crm_csrf_ok('settings')) return ['error', 'Your session expired. Please try again.'];
	$tab = sanitize_key($_POST['tab'] ?? '');
	$tabs = pqt_crm_settings_tabs();
	if (!isset($tabs[$tab])) return ['error', 'Unknown settings section.'];
	$p = wp_unslash($_POST);
	$cur = pqt_crm_settings($tab);
	$on = fn($k) => !empty($p[$k]) ? 1 : 0;
	$txt = fn($k, $max = 2000) => mb_substr(sanitize_textarea_field((string) ($p[$k] ?? '')), 0, $max);
	$line = fn($k, $max = 190) => mb_substr(sanitize_text_field((string) ($p[$k] ?? '')), 0, $max);
	$int = fn($k, $min, $max) => max($min, min($max, (int) ($p[$k] ?? $min)));
	$time = fn($k, $def) => preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', (string) ($p[$k] ?? '')) ? $p[$k] : $def;

	// Retry a background job that stopped retrying (Security tab).
	if (isset($p['retry_job'])) {
		$ok = pqt_crm_retry_job((int) $p['retry_job']);
		if ($ok) pqt_crm_log('job_retry', 'Background job #' . (int) $p['retry_job'] . ' queued again');
		return $ok ? ['success', 'The job will run again within a minute.'] : ['error', 'That job is not waiting for a retry.'];
	}

	// Outbound: run one search now (works even when the schedule is off).
	if (isset($p['run_discovery'])) {
		$r = pqt_crm_run_discovery(true);
		pqt_crm_log('discovery_run', 'Ran outbound search by hand: ' . $r['added'] . ' added');
		$msg = 'Searched ' . $r['searched'] . ' phrase(s): ' . $r['found'] . ' results, ' . $r['added'] . ' new for review, ' . $r['duplicate'] . ' already seen, ' . $r['low'] . ' not relevant.';
		return [$r['error'] && !$r['searched'] ? 'error' : 'success', $msg . ($r['error'] ? ' Note: ' . $r['error'] : '')];
	}

	// WhatsApp: read-only connection check.
	if (isset($p['wa_check'])) {
		[$ok, $msg] = pqt_crm_ycloud_check();
		return [$ok ? 'success' : 'error', $msg];
	}

	// Automatic message after a form: approval of its text by WhatsApp.
	if (isset($p['form_tpl'])) {
		if ($p['form_tpl'] === 'submit') {
			[$ok, $msg] = pqt_crm_form_tpl_submit();
			if ($ok) pqt_crm_log('settings_change', 'Sent the form message text to WhatsApp for approval');
			return [$ok ? 'success' : 'error', $msg];
		}
		$st = pqt_crm_form_tpl_status(false, true);
		return [$st === 'APPROVED' ? 'success' : 'error', $st === '' ? 'The text was not sent for approval yet.' : 'WhatsApp says: ' . strtolower($st) . '.'];
	}

	// AI: try a customer message without sending anything.
	if (isset($p['ai_test'])) {
		$q = $txt('ai_test', 1000);
		if ($q === '') return ['error', 'Type a customer message to test.'];
		$o = pqt_crm_ai_process(0, true, $q);
		if (!empty($o['error'])) return ['error', $o['error']];
		$req = [];
		foreach ((array) $o['requirements'] as $k => $v) if ($v) $req[] = $k . ': ' . (is_scalar($v) ? $v : '');
		return ['success', 'AI reply (' . $o['engine'] . ', ' . $o['language'] . '): "' . $o['reply'] . '" | Found: ' . ($req ? implode(', ', $req) : 'nothing') . ' | Status: ' . pqt_crm_label(pqt_crm_qualifications(), $o['qualification']) . ($o['handover'] ? ' | Hands over to a person: ' . ($o['handover_reason'] ?: 'yes') : '') . ($o['rejected'] ? ' | Safety check replaced the reply: ' . $o['rejected'] : '') . ' | Nothing was sent.'];
	}

	// The emergency stop has its own button and works from any tab.
	if (isset($p['emergency'])) {
		$g = pqt_crm_settings('general');
		$g['emergency_stop'] = $p['emergency'] === 'on' ? 1 : 0;
		pqt_crm_save_settings('general', $g);
		pqt_crm_log('settings_emergency', $g['emergency_stop'] ? 'Emergency stop switched ON: all automatic outreach paused' : 'Emergency stop switched off');
		return ['success', $g['emergency_stop'] ? 'Emergency stop is on. No automatic message will be sent until you switch it off.' : 'Emergency stop is off. Automation follows the other settings again.'];
	}

	if ($tab === 'channels' && isset($p['secrets'])) {
		if (!pqt_crm_is_owner()) return ['error', 'Only the CRM Supervisor can change connection keys.'];
		$changed = [];
		foreach (pqt_crm_secret_fields() as $group => [, $fields]) {
			foreach ($fields as $key => [$label]) {
				if (!empty($p['clear_' . $key])) { pqt_crm_secret_set($key, ''); $changed[] = $label . ' removed'; delete_option('pqt_crm_verified_' . $group); continue; }
				$v = trim((string) ($p['secret_' . $key] ?? ''));
				if ($v === '') continue; // empty means "keep the saved value"
				pqt_crm_secret_set($key, mb_substr($v, 0, 2000));
				delete_option('pqt_crm_verified_' . $group);
				$changed[] = $label;
			}
		}
		if (!$changed) return ['error', 'Nothing was entered, so nothing changed.'];
		pqt_crm_log('settings_secrets', 'Connection keys changed: ' . implode(', ', $changed)); // names only, never values
		return ['success', 'Saved. Keys are stored encrypted and are never shown again.'];
	}

	switch ($tab) {
		case 'general':
			$days = array_values(array_intersect((array) ($p['work_days'] ?? []), ['mon', 'tue', 'wed', 'thu', 'fri', 'sat', 'sun']));
			$new = ['automation_enabled' => $on('automation_enabled'), 'test_mode' => $on('test_mode'), 'emergency_stop' => $cur['emergency_stop'],
				'hours_start' => $time('hours_start', '10:00'), 'hours_end' => $time('hours_end', '21:00'), 'work_days' => $days,
				'language' => in_array($p['language'] ?? '', ['auto', 'en', 'ur', 'roman_ur'], true) ? $p['language'] : 'auto'];
			break;
		case 'inbound':
			$new = ['website_enabled' => $on('website_enabled'), 'chatbot_enabled' => $on('chatbot_enabled'), 'google_ads_enabled' => $on('google_ads_enabled'), 'meta_ads_enabled' => $on('meta_ads_enabled'), 'acknowledge' => $on('acknowledge'),
				'form_whatsapp' => $on('form_whatsapp'), 'form_wa_daily' => $int('form_wa_daily', 1, 500), 'ads_wa_optin' => $on('ads_wa_optin')];
			break;
		case 'outbound':
			$new = ['enabled' => $on('enabled'), 'keywords' => $txt('keywords', 12000), 'exclude' => $txt('exclude', 6000), 'areas' => $line('areas', 300),
				'frequency' => in_array($p['frequency'] ?? '', ['30min', 'hourly', '2hours', 'twicedaily', 'daily'], true) ? $p['frequency'] : 'daily',
				'freshness_days' => $int('freshness_days', 1, 90), 'min_relevance' => $int('min_relevance', 0, 100), 'review_required' => $on('review_required'),
				'provider' => isset(pqt_crm_search_providers()[$p['provider'] ?? '']) ? $p['provider'] : 'mock', 'per_run' => $int('per_run', 1, 10), 'sites' => $txt('sites', 1000), 'competitors' => $txt('competitors', 2000), 'reddit_search' => $on('reddit_search'), 'daily_limit' => $int('daily_limit', 1, 500)];
			break;
		case 'channels':
			$new = ['whatsapp_enabled' => $on('whatsapp_enabled'), 'messenger_enabled' => $on('messenger_enabled'), 'instagram_enabled' => $on('instagram_enabled'),
				'email_enabled' => $on('email_enabled'), 'comments_enabled' => $on('comments_enabled'), 'email_from' => sanitize_email((string) ($p['email_from'] ?? '')),
				'whatsapp_number' => preg_replace('/[^0-9+ ]/', '', (string) ($p['whatsapp_number'] ?? '')),
				'whatsapp_provider' => ($p['whatsapp_provider'] ?? '') === 'meta' ? 'meta' : 'ycloud', 'whatsapp_trial' => preg_replace('/[^0-9+ ,\n]/', '', $txt('whatsapp_trial', 500)), 'whatsapp_new_only' => $on('whatsapp_new_only')];
			break;
		case 'ai':
			$new = ['enabled' => $on('enabled'), 'provider' => in_array($p['provider'] ?? '', ['', 'anthropic', 'openai', 'google'], true) ? $p['provider'] : '',
				'tone' => $txt('tone', 600), 'languages' => array_values(array_intersect((array) ($p['languages'] ?? []), ['en', 'ur', 'roman_ur'])),
				'questions' => $txt('questions', 3000), 'handover' => array_values(array_intersect((array) ($p['handover'] ?? []), array_keys(pqt_crm_handover_reasons()))),
				'disclaimer' => $txt('disclaimer', 400), 'model' => preg_replace('/[^a-z0-9.\-]/', '', (string) ($p['model'] ?? '')) ?: 'claude-haiku-5-5', 'daily_limit' => $int('daily_limit', 1, 5000)];
			break;
		case 'followups':
			$new = ['enabled' => $on('enabled'), 'first_after_h' => $int('first_after_h', 1, 720), 'then_every_h' => $int('then_every_h', 12, 720), 'max' => $int('max', 0, 5), 'quiet_hours' => $on('quiet_hours'),
				'customer_enabled' => $on('customer_enabled'), 'customer_text' => $txt('customer_text', 700), 'wa_template' => $line('wa_template', 80)];
			break;
		case 'assignment':
			$ids = array_map('intval', (array) ($p['pool'] ?? []));
			$valid = array_map(fn($a) => (int) $a->id, pqt_crm_lead_assignees());
			$spec = [];
			foreach (pqt_crm_services() as $svc => $l) $spec[$svc] = array_values(array_intersect(array_map('intval', (array) (($p['spec'] ?? [])[$svc] ?? [])), $valid));
			$away = [];
			foreach ((array) ($p['away'] ?? []) as $id) if (in_array((int) $id, $valid, true)) $away[(int) $id] = 1;
			$def = (int) ($p['default_owner'] ?? 0);
			$new = ['strategy' => in_array($p['strategy'] ?? '', ['admins', 'manual', 'round_robin', 'service'], true) ? $p['strategy'] : 'manual',
				'pool' => array_values(array_intersect($ids, $valid)), 'away' => $away, 'specialists' => $spec,
				'default_owner' => in_array($def, $valid, true) ? $def : 0, 'notify' => $on('notify'),
				'remind' => $on('remind'), 'remind_after_h' => $int('remind_after_h', 1, 48), 'escalate_after_h' => $int('escalate_after_h', 4, 168)];
			break;
		case 'security':
			$new = ['log_retention_days' => $int('log_retention_days', 30, 3650)];
			break;
	}
	pqt_crm_save_settings($tab, $new);
	pqt_crm_log('settings_save', 'Changed settings: ' . $tabs[$tab][0]);
	return ['success', $tabs[$tab][0] . ' settings saved.'];
}

function pqt_crm_handover_reasons() {
	return [
		'call_request'  => 'Customer asks for a phone call',
		'booking'       => 'Customer wants to confirm a booking',
		'discount'      => 'Customer asks for a discount',
		'missing_price' => 'A price or detail is not in the approved data',
		'complex'       => 'Complex or group arrangement',
		'complaint'     => 'Complaint or unhappy customer',
		'ready'         => 'Customer is ready to proceed',
		'human'         => 'Customer asks for a person',
	];
}

/** Is automation allowed to send anything right now? Every sender checks this first. */
function pqt_crm_automation_live() {
	$g = pqt_crm_settings('general');
	if (!empty($g['emergency_stop']) || empty($g['automation_enabled'])) return false;
	return true;
}

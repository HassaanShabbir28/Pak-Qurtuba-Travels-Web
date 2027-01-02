<?php
/**
 * Inbound intake: website forms (Contact Form 7) and the website chatbot become CRM leads.
 *
 * - Website forms: pqt-crm.php hooks CF7 on public pages and hands the submission here through
 *   pqt_crm_safely(), so a CRM problem never stops the form (the theme still saves its own copy
 *   and the email still goes out).
 * - Chatbot: POST /wp-json/pqt-crm/v1/chat-lead when a visitor leaves their details in the chat.
 * - Attribution: first landing page, referrer and UTM / click ids come from the "pqt_attr" cookie
 *   set by a small script on public pages (pqt-crm.php).
 * - Every new lead is assigned by Settings › Assignment; the person gets a call task and an email.
 * - A thank-you email goes only when the visitor ticked the consent box and the email channel and
 *   automation are switched on (pqt_crm_send checks this again before sending).
 *
 * @package PqtCrm
 */

defined('ABSPATH') || exit;

/** Guess the CRM service key from free text (form title, chosen service, page, message). */
function pqt_crm_guess_service($text) {
	$t = strtolower((string) $text);
	$map = [
		'ramadan_umrah' => ['ramadan', 'ramzan', 'ramazan'],
		'hajj'          => ['hajj'],
		'umrah'         => ['umrah'],
		'flight_dom'    => ['domestic'],
		'flight_intl'   => ['international flight', 'flight', 'ticket', 'airline'],
		'visa'          => ['visa'],
		'hotel'         => ['hotel'],
		'transport'     => ['transport', 'transfer', 'car hire', 'driver'],
		'tour'          => ['holiday', 'tour', 'hunza', 'skardu', 'dubai', 'turkey', 'baku', 'malaysia'],
	];
	foreach ($map as $key => $words) foreach ($words as $w) if (strpos($t, $w) !== false) return $key;
	return '';
}

/**
 * The service of a form: what the customer chose, else the fields of the home page form's tabs, else the
 * form and page name. Form titles end with the page title in brackets ("Hero (Hajj and Umrah ...)"), which
 * names several services, so that part is not used.
 */
function pqt_crm_form_service(array $data, $choice, $title, $url) {
	$s = pqt_crm_guess_service($choice);
	if ($s === '' && strpos($title, 'Hero') === 0) {
		if (isset($data['nationality'])) $s = 'visa';
		elseif (isset($data['checkin'])) $s = 'hotel';
		elseif (isset($data['depart'])) $s = 'flight_intl';
		elseif (isset($data['nights'])) $s = 'tour';
		elseif (isset($data['year'])) $s = 'hajj';
		elseif (isset($data['hotel'])) $s = 'umrah';
	}
	$form = trim((string) preg_replace('/\s*\(.*$/s', '', $title)) . ' ' . (string) wp_parse_url($url, PHP_URL_PATH);
	if ($s === '') $s = pqt_crm_guess_service($form);
	return $s === 'umrah' && pqt_crm_guess_service($form) === 'ramadan_umrah' ? 'ramadan_umrah' : $s;
}

/** Attribution read from the cookie written by pqt_crm_attr_script(). */
function pqt_crm_attr_from_cookie() {
	$raw = isset($_COOKIE['pqt_attr']) ? wp_unslash($_COOKIE['pqt_attr']) : ''; // phpcs:ignore
	$a = json_decode(rawurldecode((string) $raw), true);
	if (!is_array($a)) return [];
	$out = [];
	foreach (['lp', 'ref', 'us', 'um', 'uc', 'ut', 'gclid', 'fbclid'] as $k) if (isset($a[$k]) && is_string($a[$k])) $out[$k] = mb_substr(sanitize_text_field($a[$k]), 0, 300);
	return $out;
}

/** Common attribution fields for pqt_crm_capture_lead(). */
function pqt_crm_attr_fields(array $attr, $page_url) {
	$camp = array_filter([$attr['us'] ?? '', $attr['um'] ?? '', $attr['uc'] ?? '']);
	if (!empty($attr['gclid'])) $camp[] = 'Google click';
	if (!empty($attr['fbclid'])) $camp[] = 'Facebook click';
	return [
		'source_url'   => $page_url,
		'landing_page' => $attr['lp'] ?? '',
		'campaign'     => implode(' / ', $camp),
		'referrer'     => $attr['ref'] ?? '',
	];
}

/**
 * A Contact Form 7 submission. $data = posted fields, $meta = [id, title, url, page, labels].
 * Returns [lead_id, status] or null when website intake is switched off.
 */
function pqt_crm_intake_form(array $data, array $meta, array $attr) {
	$in = pqt_crm_settings('inbound');
	if (empty($in['website_enabled'])) return null;
	$v = function (...$keys) use ($data) {
		foreach ($keys as $k) {
			if (!isset($data[$k])) continue;
			$x = is_array($data[$k]) ? implode(', ', array_filter(array_map('strval', $data[$k]))) : (string) $data[$k];
			if (trim($x) !== '') return trim($x);
		}
		return '';
	};
	$labels = (array) ($meta['labels'] ?? []);
	$lines = [];
	foreach ($data as $k => $x) {
		if (strpos((string) $k, '_') === 0 || strpos((string) $k, 'pq_') === 0 || in_array($k, ['consent', 'message'], true)) continue;
		$x = is_array($x) ? implode(', ', array_filter(array_map('strval', $x))) : (string) $x;
		if (trim($x) === '') continue;
		if (preg_match('/^\d{4}-\d{2}$/', $x)) $x = date('F Y', strtotime($x . '-01'));
		$lines[] = ($labels[$k] ?? ucwords(str_replace(['_', '-'], ' ', (string) $k))) . ': ' . $x;
	}
	$phone = $v('phone', 'whatsapp', 'mobile');
	$email = $v('email');
	$consent = $v('consent') !== '';
	$pref = strtolower($v('contact'));
	$pref = strpos($pref, 'whatsapp') !== false ? 'whatsapp' : (strpos($pref, 'email') !== false ? 'email' : (strpos($pref, 'call') !== false || strpos($pref, 'phone') !== false ? 'phone' : ''));
	$when = $v('month', 'date', 'depart', 'checkin', 'year');
	if (preg_match('/^\d{4}-\d{2}$/', $when)) $when = date('F Y', strtotime($when . '-01'));
	$d = [
		'name'             => $v('name', 'full_name', 'your-name', 'first'),
		'phone'            => $phone,
		'email'            => $email,
		'city'             => $v('city'),
		'country'          => $v('country', 'residence'),
		'service'          => pqt_crm_form_service($data, $v('service', 'package', 'trip'), (string) ($meta['title'] ?? ''), (string) ($meta['url'] ?? '')),
		'package_ref'      => $v('package'),
		'travel_when'      => $when,
		'departure_city'   => $v('from', 'departure', 'city'),
		'pax_adults'       => (int) $v('travellers', 'passengers'),
		'original_enquiry' => $v('message'),
		'requirements'     => implode("\n", $lines),
		'source'           => 'website_form',
		'source_detail'    => mb_substr((string) ($meta['title'] ?? 'Website form'), 0, 120),
		'contact_pref'     => $pref,
		'consent_channels' => $consent ? array_filter([$phone !== '' ? 'whatsapp' : '', $phone !== '' ? 'phone' : '', $email !== '' ? 'email' : '']) : [],
		'consent_note'     => !$consent ? '' : ($v('consent') === 'notice' ? 'Sent the website form "' . ($meta['title'] ?? '') . '", which says we will contact them by WhatsApp or phone.' : 'Ticked the consent box on the website form "' . ($meta['title'] ?? '') . '".'),
		'event_key'        => 'cf7:' . md5(($meta['id'] ?? '') . '|' . wp_json_encode($data) . '|' . gmdate('YmdHi')),
	] + pqt_crm_attr_fields($attr, (string) ($meta['url'] ?? ''));
	if (pqt_crm_is_booking_form($meta)) return pqt_crm_booking_status_request($d, $lines);
	return pqt_crm_intake_finish($d);
}

/** Is this the website's "My bookings" form (Theme Options), used by customers who already booked? */
function pqt_crm_is_booking_form(array $meta) {
	$id = (int) ($meta['id'] ?? 0);
	if (!$id) return false;
	$opt = function_exists('get_field') ? get_field('bookings_form', 'option') : null;
	if (is_object($opt) && isset($opt->ID)) $opt = $opt->ID;
	if (is_array($opt)) $opt = $opt['ID'] ?? ($opt['id'] ?? 0);
	if (is_string($opt) && !ctype_digit($opt) && preg_match('/id="?(\d+)/', $opt, $m)) $opt = $m[1];
	$hash = is_string($opt) && !ctype_digit($opt) ? $opt : '';
	if ((int) $opt === $id) return true;
	if ($hash !== '' && get_post_meta($id, '_hash', true) && strpos((string) get_post_meta($id, '_hash', true), $hash) === 0) return true;
	return (bool) preg_match('/my bookings?|booking status/i', (string) ($meta['title'] ?? ''));
}

/**
 * A customer asks about a booking they already have. This is not a new sales enquiry: it joins the
 * customer's existing lead (any stage) with a reply task for its owner. Only when the number is not
 * in the CRM yet is a lead made, marked "Booking status request" so the team can look it up.
 */
function pqt_crm_booking_status_request(array $d, array $lines) {
	global $wpdb;
	$t = pqt_crm_table('crm_leads');
	$pn = pqt_crm_norm_phone((string) ($d['phone'] ?? ''));
	$em = strtolower(sanitize_email((string) ($d['email'] ?? '')));
	$key = (string) ($d['event_key'] ?? '');
	$body = "Booking status request from the website (My bookings).\n" . implode("\n", $lines);
	$lead = null;
	if ($pn !== '' || $em !== '') {
		$w = []; $a = [];
		if ($pn !== '') { $w[] = 'phone_norm = %s'; $a[] = $pn; }
		if ($em !== '') { $w[] = 'email = %s'; $a[] = $em; }
		$lead = $wpdb->get_row($wpdb->prepare("SELECT * FROM $t WHERE (" . implode(' OR ', $w) . ") AND deleted_at IS NULL ORDER BY (stage = 'booked') DESC, id DESC LIMIT 1", $a));
	}
	if ($lead) {
		if ($key !== '' && get_transient('pqt_bk_' . md5($key))) return [(int) $lead->id, 'exists'];
		if ($key !== '') set_transient('pqt_bk_' . md5($key), 1, DAY_IN_SECONDS);
		pqt_crm_lead_event($lead->id, 'repeat', $body, ['source' => 'website_form', 'detail' => 'Booking status request'], 'automation');
		$owner = $lead->owner_id ? pqt_crm_account($lead->owner_id) : null;
		if ($owner && $owner->status === 'active') {
			$open = (int) $wpdb->get_var($wpdb->prepare('SELECT COUNT(*) FROM ' . pqt_crm_table('crm_tasks') . " WHERE lead_id = %d AND owner_id = %d AND status = 'open' AND kind = 'callback'", $lead->id, $owner->id));
			if (!$open) pqt_crm_add_task($lead->id, $owner->id, 'callback', pqt_crm_now(), 'Booking status request from the website: send the customer their booking status.', 'automation');
		} else {
			$wpdb->update($t, ['next_action_at' => pqt_crm_now()], ['id' => $lead->id]);
			pqt_crm_auto_assign($lead->id);
		}
		return [(int) $lead->id, 'merged'];
	}
	$d['source_detail'] = 'Booking status request';
	$d['original_enquiry'] = trim($body . "\n" . (string) ($d['original_enquiry'] ?? ''));
	$d['requirements'] = '';
	return pqt_crm_intake_finish($d);
}

/** Create or merge the lead, record attribution and send the acknowledgement. */
function pqt_crm_intake_finish(array $d) {
	[$id, $status] = pqt_crm_capture_lead($d, 'automation');
	if (!$id) return [0, $status];
	if ($status !== 'exists') {
		$bits = array_filter([
			!empty($d['landing_page']) ? 'First page visited: ' . $d['landing_page'] : '',
			!empty($d['referrer']) ? 'Came from: ' . $d['referrer'] : '',
			!empty($d['campaign']) ? 'Campaign: ' . $d['campaign'] : '',
			!empty($d['source_url']) ? 'Sent from: ' . $d['source_url'] : '',
		]);
		if ($bits) pqt_crm_lead_event($id, 'system', implode("\n", $bits), [], 'automation');
	}
	if ($status === 'merged') pqt_crm_intake_consent($id, $d);
	if ($status === 'created') pqt_crm_intake_ack($id);
	if ($status !== 'exists' && in_array('whatsapp', (array) ($d['consent_channels'] ?? []), true) && ($d['source_detail'] ?? '') !== 'Booking status request') pqt_crm_form_wa_queue($id, pqt_crm_ip());
	return [$id, $status];
}

/** The same person enquired again and agreed to be contacted: add that permission to the lead. */
function pqt_crm_intake_consent($lead_id, array $d) {
	$lead = pqt_crm_lead($lead_id);
	$new = array_filter((array) ($d['consent_channels'] ?? []));
	if (!$lead || $lead->opted_out || !$new) return;
	$have = array_filter(explode(',', (string) $lead->consent_channels));
	$all = array_values(array_unique(array_merge($have, $new)));
	if (count($all) > count($have)) pqt_crm_touch_lead($lead->id, ['consent_channels' => implode(',', $all), 'consent_note' => mb_substr((string) ($d['consent_note'] ?? ''), 0, 255), 'consent_at' => pqt_crm_now()]);
}

/** Thank-you email for a new website or chat lead (only with consent and the channel switched on). */
function pqt_crm_intake_ack($lead_id) {
	$in = pqt_crm_settings('inbound');
	$lead = pqt_crm_lead($lead_id);
	if (empty($in['acknowledge']) || !$lead || $lead->email === '') return;
	$name = $lead->name !== '' ? strtok($lead->name, ' ') : '';
	$service = $lead->service ? strtolower(pqt_crm_label(pqt_crm_services(), $lead->service)) : 'travel';
	$body = 'Assalamualaikum' . ($name ? ' ' . $name : '') . ",\n\n"
		. "Thank you for contacting Pak Qurtuba Travels about your $service enquiry. We have received your details and a member of our team will contact you during office hours (Monday to Saturday, 10:00 to 21:00 Pakistan time).\n\n"
		. "If you would like to add anything, simply reply to this email.\n\n"
		. "Pak Qurtuba Travels\n" . home_url('/') . "\n\n"
		. 'You are receiving this because you sent us an enquiry. Reply STOP and we will not email you again.';
	[$mid, $why] = pqt_crm_send($lead_id, 'email', $body, 'automation', ['subject' => 'We received your enquiry', 'dedupe' => 'ack:' . $lead_id]);
	if (!$mid) pqt_crm_lead_event($lead_id, 'system', 'Thank-you email not sent: ' . $why, [], 'automation');
}

/* ---------- chatbot ---------- */

add_action('rest_api_init', function () {
	register_rest_route(PQT_CRM_REST_NS, '/chat-lead', [
		'methods' => 'POST', 'callback' => 'pqt_crm_chat_lead', 'permission_callback' => '__return_true',
	]);
});

function pqt_crm_chat_lead(WP_REST_Request $r) {
	$no = fn($msg, $code = 400) => new WP_REST_Response(['ok' => false, 'message' => $msg], $code);
	$in = pqt_crm_settings('inbound');
	if (empty($in['chatbot_enabled'])) return $no('Please contact us on WhatsApp.', 503);
	if ((string) $r->get_param('website') !== '') return new WP_REST_Response(['ok' => true], 200); // bot trap, answer quietly

	// at most 5 requests an hour from one address
	$k = 'pqt_chat_rl_' . md5(pqt_crm_ip());
	$n = (int) get_transient($k);
	if ($n >= 5) return $no('Too many requests. Please message us on WhatsApp instead.', 429);
	set_transient($k, $n + 1, HOUR_IN_SECONDS);

	$s = fn($p, $max = 190) => mb_substr(sanitize_text_field((string) $r->get_param($p)), 0, $max);
	$name = $s('name', 120);
	$phone = $s('phone', 40);
	$email = strtolower(sanitize_email((string) $r->get_param('email')));
	$msg = mb_substr(sanitize_textarea_field((string) $r->get_param('message')), 0, 2000);
	if (strlen(preg_replace('/\D/', '', $phone)) < 7 && $email === '') return $no('Please enter a phone number or email so our team can reach you.');
	$consent = (bool) $r->get_param('consent');
	$page = esc_url_raw((string) $r->get_param('page'));
	$transcript = array_slice(array_filter((array) $r->get_param('transcript'), 'is_array'), -30);
	$asked = implode(' ', array_map(fn($m) => (string) ($m['t'] ?? ''), array_filter($transcript, fn($m) => ($m['w'] ?? '') === 'user')));

	$d = [
		'name' => $name, 'phone' => $phone, 'email' => $email,
		'service' => pqt_crm_guess_service($asked . ' ' . $msg . ' ' . $page),
		'original_enquiry' => $msg,
		'source' => 'chatbot', 'source_detail' => 'Asked to talk to a person',
		'contact_pref' => $phone !== '' ? 'whatsapp' : 'email',
		'consent_channels' => $consent ? array_filter([$phone !== '' ? 'whatsapp' : '', $phone !== '' ? 'phone' : '', $email !== '' ? 'email' : '']) : [],
		'consent_note' => $consent ? 'Left their number in the website chat, which says we will contact them by WhatsApp or phone.' : '',
		'priority' => 'high',
	] + pqt_crm_attr_fields(pqt_crm_attr_from_cookie(), $page);
	[$id, $status] = pqt_crm_intake_finish($d);
	if (!$id) return $no('Sorry, that did not work. Please message us on WhatsApp.', 500);

	// keep the chat, so the team sees what was already asked and answered
	if ($transcript) {
		$conv = pqt_crm_conversation_for($id, 'chat');
		foreach ($transcript as $m) {
			$t = mb_substr(trim(sanitize_textarea_field((string) ($m['t'] ?? ''))), 0, 1500);
			if ($t === '') continue;
			pqt_crm_add_message($conv, ($m['w'] ?? '') === 'user' ? 'in' : 'out', ($m['w'] ?? '') === 'user' ? 'customer' : 'automation', $t, 'received');
		}
	}
	return new WP_REST_Response(['ok' => true], 200);
}

/* ---------- WhatsApp and call clicks on the website ---------- */

add_action('rest_api_init', function () {
	register_rest_route(PQT_CRM_REST_NS, '/click', [
		'methods' => 'POST', 'callback' => 'pqt_crm_click', 'permission_callback' => '__return_true',
	]);
});

/** Count one WhatsApp or call button click: day, kind, page and place only. */
function pqt_crm_click(WP_REST_Request $r) {
	$kind = (string) $r->get_param('k');
	if (!in_array($kind, ['wa', 'call'], true)) return new WP_REST_Response(null, 204);
	$k = 'pqt_click_rl_' . md5(pqt_crm_ip());
	$n = (int) get_transient($k);
	if ($n >= 60) return new WP_REST_Response(null, 204); // at most 60 an hour from one address
	set_transient($k, $n + 1, HOUR_IN_SECONDS);
	$path = '/' . trim(preg_replace('~[^a-z0-9/_-]~i', '', (string) $r->get_param('p')), '/');
	$path = mb_substr($path === '/' ? '/' : $path . '/', 0, 190);
	$place = (string) $r->get_param('w');
	$place = in_array($place, ['popup', 'header', 'footer', 'chat', 'page'], true) ? $place : 'page';
	global $wpdb;
	$wpdb->query($wpdb->prepare('INSERT INTO ' . pqt_crm_table('crm_clicks') . ' (day, kind, path, place, n) VALUES (%s, %s, %s, %s, 1) ON DUPLICATE KEY UPDATE n = n + 1', wp_date('Y-m-d', null, new DateTimeZone('Asia/Karachi')), $kind, $path, $place));
	return new WP_REST_Response(null, 204);
}

/** Click totals for the last $days days: ['wa' => n, 'call' => n, 'pages' => [[path, wa, call], ...]]. */
function pqt_crm_click_stats($days = 7) {
	global $wpdb;
	$t = pqt_crm_table('crm_clicks');
	$from = wp_date('Y-m-d', time() - ($days - 1) * DAY_IN_SECONDS, new DateTimeZone('Asia/Karachi'));
	$tot = ['wa' => 0, 'call' => 0];
	foreach ($wpdb->get_results($wpdb->prepare("SELECT kind, SUM(n) n FROM $t WHERE day >= %s GROUP BY kind", $from)) as $x) $tot[$x->kind] = (int) $x->n;
	$pages = $wpdb->get_results($wpdb->prepare("SELECT path, SUM(CASE WHEN kind = 'wa' THEN n ELSE 0 END) wa, SUM(CASE WHEN kind = 'call' THEN n ELSE 0 END) calls FROM $t WHERE day >= %s GROUP BY path ORDER BY SUM(n) DESC LIMIT 6", $from));
	$today = wp_date('Y-m-d', null, new DateTimeZone('Asia/Karachi'));
	$tw = (int) $wpdb->get_var($wpdb->prepare("SELECT SUM(n) FROM $t WHERE day = %s AND kind = 'wa'", $today));
	return $tot + ['pages' => $pages, 'today_wa' => $tw];
}

/* ---------- package calculator ---------- */

add_action('rest_api_init', function () {
	register_rest_route(PQT_CRM_REST_NS, '/calc-lead', [
		'methods' => 'POST', 'callback' => 'pqt_crm_calc_lead', 'permission_callback' => '__return_true',
	]);
});

/** The package calculator: a visitor who leaves a number with their estimate becomes a lead. */
function pqt_crm_calc_lead(WP_REST_Request $r) {
	$no = fn($msg, $code = 400) => new WP_REST_Response(['ok' => false, 'message' => $msg], $code);
	$in = pqt_crm_settings('inbound');
	if (empty($in['website_enabled'])) return $no('Please contact us on WhatsApp.', 503);
	if ((string) $r->get_param('website') !== '') return new WP_REST_Response(['ok' => true], 200); // bot trap

	$k = 'pqt_calc_rl_' . md5(pqt_crm_ip());
	$n = (int) get_transient($k);
	if ($n >= 5) return $no('Too many requests. Please message us on WhatsApp instead.', 429);
	set_transient($k, $n + 1, HOUR_IN_SECONDS);

	$s = fn($p, $max = 190) => mb_substr(sanitize_text_field((string) $r->get_param($p)), 0, $max);
	$name = $s('name', 120);
	$phone = $s('phone', 40);
	if (strlen(preg_replace('/\D/', '', $phone)) < 7) return $no('Please enter a phone or WhatsApp number.');
	$consent = (bool) $r->get_param('consent');
	$pkg = $s('package', 190);
	$est = mb_substr(sanitize_textarea_field((string) $r->get_param('estimate')), 0, 4000);
	$page = esc_url_raw((string) $r->get_param('page'));
	$pax = fn($p) => max(0, min(99, (int) $r->get_param($p)));

	$d = [
		'name' => $name, 'phone' => $phone,
		'service' => pqt_crm_guess_service($pkg . ' ' . $est) ?: 'umrah',
		'package_ref' => $pkg,
		'pax_adults' => $pax('adults'), 'pax_children' => $pax('children'), 'pax_infants' => $pax('infants'),
		'original_enquiry' => ($r->get_param('booking') ? "Booking request from the package calculator\n" : "Estimate from the package calculator\n") . $est,
		'source' => 'website_form', 'source_detail' => $r->get_param('booking') ? 'Package calculator: booking request' : 'Package calculator',
		'contact_pref' => 'whatsapp',
		'consent_channels' => $consent ? ['whatsapp', 'phone'] : [],
		'consent_note' => $consent ? 'Left their number in the package calculator, which says we will contact them by WhatsApp or phone.' : '',
		'priority' => 'high',
	] + pqt_crm_attr_fields(pqt_crm_attr_from_cookie(), $page);
	[$id] = pqt_crm_intake_finish($d);
	if (!$id) return $no('Sorry, that did not work. Please message us on WhatsApp.', 500);
	return new WP_REST_Response(['ok' => true], 200);
}

/* ---------- tell the assigned person ---------- */

add_action('pqt_crm_lead_assigned', function ($lead_id, $to, $kind) {
	if (!$to) return;
	$set = pqt_crm_settings('assignment');
	$lead = pqt_crm_lead($lead_id);
	if (!$lead || in_array($lead->stage, ['booked', 'lost', 'closed', 'opted_out'], true)) return;
	global $wpdb;
	$tt = pqt_crm_table('crm_tasks');
	// Open calls and follow-ups on this lead move with it, so the new person sees them in My tasks.
	$moved = $wpdb->query($wpdb->prepare("UPDATE $tt SET owner_id = %d WHERE lead_id = %d AND status = 'open' AND owner_id <> %d", $to, $lead_id, $to));
	$has = (int) $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM $tt WHERE lead_id = %d AND owner_id = %d AND status = 'open'", $lead_id, $to));
	if (!$has) {
		if ($kind === 'human') {
			$me = pqt_crm_me();
			$self = $me && (int) $me->id === (int) $to;
			$note = $self ? 'You took this lead: contact the customer.' : 'Given to you' . ($me ? ' by ' . $me->display_name : '') . ': contact the customer.';
			$due = pqt_crm_now();
		} else {
			$note = 'New ' . pqt_crm_label(pqt_crm_sources(), $lead->source) . ' lead: contact the customer.';
			$due = gmdate('Y-m-d H:i:s', time() + HOUR_IN_SECONDS);
		}
		pqt_crm_add_task($lead_id, $to, 'call', $due, $note, $kind === 'human' ? 'human' : 'automation');
	} elseif ($moved) {
		pqt_crm_refresh_next_action($lead_id);
	}
	if ($kind === 'human') return; // the person handing over already left a comment the receiver sees
	if (!empty($set['notify'])) pqt_crm_queue('notify_owner', ['lead' => (int) $lead_id, 'to' => (int) $to], 'notify:' . $lead_id . ':' . $to, 0, 3);
}, 10, 3);

add_filter('pqt_crm_job_notify_owner', function ($res, $p) {
	$lead = pqt_crm_lead((int) ($p['lead'] ?? 0));
	$acc = pqt_crm_account((int) ($p['to'] ?? 0));
	if (!$lead || !$acc || $acc->status !== 'active' || (int) $lead->owner_id !== (int) $acc->id) return true; // nothing to tell any more
	$svc = $lead->service ? pqt_crm_label(pqt_crm_services(), $lead->service) : 'Not stated';
	$body = "A new lead has been given to you.\n\n"
		. 'Lead: ' . pqt_crm_lead_ref($lead) . ' ' . ($lead->name ?: '(no name)') . "\n"
		. 'Source: ' . pqt_crm_label(pqt_crm_sources(), $lead->source) . ($lead->source_detail ? ' (' . $lead->source_detail . ')' : '') . "\n"
		. "Service: $svc\n\n"
		. "Open it in the CRM to see the contact details and what the customer asked:\n" . add_query_arg('id', (int) $lead->id, pqt_crm_url('lead'));
	return pqt_crm_mail($acc->email, 'New lead ' . pqt_crm_lead_ref($lead), $body) ? true : 'The email could not be sent.';
}, 10, 2);

<?php
/**
 * Automation engines:
 *  A) Scheduled outbound search (mock in test mode, Brave or Google Programmable Search with a key).
 *  B) AI sales assistant (free rule-based "mock" engine, or Anthropic Claude with a key).
 *  C) Automatic customer follow-up messages (through pqt_crm_send, so every send rule still applies).
 *
 * Nothing here sends anything unless the Supervisor switches it on. Found public posts always go
 * to the review list; they are never answered automatically.
 */
defined('ABSPATH') || exit;

/* =================== A) outbound search =================== */

function pqt_crm_search_providers() {
	return [
		'serper'     => 'Google results through Serper.dev (free 2,500 searches, no card)',
		'mock'       => 'Demo posts only (fake sample posts to see how it works, no real search)',
		'brave'      => 'Brave: real internet search (needs a free Brave key)',
		'google_cse' => 'Google Programmable Search (closed to new users by Google)',
	];
}

/** Map a result link to a source name for the Outbound list. */
function pqt_crm_source_from_url($url) {
	$h = strtolower((string) wp_parse_url($url, PHP_URL_HOST));
	$p = strtolower((string) wp_parse_url($url, PHP_URL_PATH));
	if (strpos($h, 'facebook.') !== false) return strpos($p, '/groups/') !== false ? 'facebook_group' : 'facebook_page';
	foreach (['instagram.' => 'instagram', 'threads.' => 'threads', 'tiktok.' => 'tiktok', 'linkedin.' => 'linkedin', 'reddit.' => 'reddit', 'quora.' => 'quora', 'twitter.' => 'x'] as $k => $v) if (strpos($h, $k) !== false) return $v;
	if ($h === 'x.com' || substr($h, -6) === '.x.com') return 'x';
	if ($h === '' || strpos($h, 'example.') !== false) return 'test';
	return 'forum';
}

/** Run one search. Returns [results[], error]. Each result: url, title, snippet, published, source. */
function pqt_crm_search($provider, $q, $days) {
	if ($provider === 'mock') {
		if (empty(pqt_crm_settings('general')['test_mode'])) return [[], 'Test data can only be used while test mode is on.'];
		$file = PQT_CRM_DIR . 'data/mock-search.json';
		$all = file_exists($file) ? (array) json_decode((string) file_get_contents($file), true) : [];
		$words = array_filter(preg_split('/\s+/', mb_strtolower($q)), fn($w) => mb_strlen($w) > 3);
		$out = [];
		foreach ($all as $r) {
			$t = mb_strtolower(($r['title'] ?? '') . ' ' . ($r['snippet'] ?? ''));
			foreach ($words as $w) if (mb_strpos($t, $w) !== false) { $r['published'] = gmdate('Y-m-d', time() - (int) ($r['age_days'] ?? 1) * DAY_IN_SECONDS); $r['source'] = 'test'; $out[] = $r; break; }
		}
		return [$out, ''];
	}
	if ($provider === 'serper') {
		$key = pqt_crm_secret('serper_key');
		if ($key === '') return [[], 'No Serper key saved.'];
		$sites = array_filter(array_map('trim', explode("\n", (string) (pqt_crm_settings('outbound')['sites'] ?? ''))));
		$qq = $q . ($sites ? ' (' . implode(' OR ', array_map(fn($s) => 'site:' . $s, $sites)) . ')' : '');
		$tbs = $days <= 1 ? 'qdr:d' : ($days <= 14 ? 'qdr:w' : ($days <= 31 ? 'qdr:m' : 'qdr:y')); // Google's date is when the page changed, so keep it tight
		$res = wp_remote_post('https://google.serper.dev/search', ['timeout' => 12, 'headers' => ['X-API-KEY' => $key, 'Content-Type' => 'application/json'], 'body' => wp_json_encode(['q' => $qq, 'num' => 10, 'tbs' => $tbs])]);
		$code = (int) wp_remote_retrieve_response_code($res);
		pqt_crm_ilog('search', 'serper_search', $code === 200, $code, is_wp_error($res) ? $res->get_error_message() : ($code === 200 ? '' : 'HTTP ' . $code), '');
		if ($code !== 200) return [[], 'Serper did not answer (HTTP ' . $code . ').'];
		$j = json_decode(wp_remote_retrieve_body($res), true);
		$out = [];
		foreach ((array) ($j['organic'] ?? []) as $r) $out[] = ['url' => $r['link'] ?? '', 'title' => $r['title'] ?? '', 'snippet' => $r['snippet'] ?? '', 'published' => $r['date'] ?? '', 'source' => pqt_crm_source_from_url($r['link'] ?? '')];
		return [$out, ''];
	}
	if ($provider === 'brave') {
		$key = pqt_crm_secret('brave_key');
		if ($key === '') return [[], 'No Brave Search key saved.'];
		$fresh = $days <= 1 ? 'pd' : ($days <= 7 ? 'pw' : 'pm');
		$res = wp_remote_get(add_query_arg(['q' => $q, 'count' => 10, 'freshness' => $fresh], 'https://api.search.brave.com/res/v1/web/search'), ['timeout' => 12, 'headers' => ['X-Subscription-Token' => $key, 'Accept' => 'application/json']]);
		$code = (int) wp_remote_retrieve_response_code($res);
		pqt_crm_ilog('search', 'brave_search', $code === 200, $code, is_wp_error($res) ? $res->get_error_message() : ($code === 200 ? '' : 'HTTP ' . $code), '');
		if ($code !== 200) return [[], 'Brave Search did not answer (HTTP ' . $code . ').'];
		$j = json_decode(wp_remote_retrieve_body($res), true);
		$out = [];
		foreach ((array) ($j['web']['results'] ?? []) as $r) $out[] = ['url' => $r['url'] ?? '', 'title' => $r['title'] ?? '', 'snippet' => wp_strip_all_tags($r['description'] ?? ''), 'published' => $r['page_age'] ?? '', 'source' => pqt_crm_source_from_url($r['url'] ?? '')];
		return [$out, ''];
	}
	if ($provider === 'google_cse') {
		$key = pqt_crm_secret('google_cse_key');
		$cx = pqt_crm_secret('google_cse_cx');
		if ($key === '' || $cx === '') return [[], 'No Google search key or engine id saved.'];
		$res = wp_remote_get(add_query_arg(['key' => $key, 'cx' => $cx, 'q' => $q, 'num' => 10, 'dateRestrict' => 'd' . max(1, (int) $days)], 'https://www.googleapis.com/customsearch/v1'), ['timeout' => 12]);
		$code = (int) wp_remote_retrieve_response_code($res);
		pqt_crm_ilog('search', 'google_search', $code === 200, $code, is_wp_error($res) ? $res->get_error_message() : ($code === 200 ? '' : 'HTTP ' . $code), '');
		if ($code !== 200) return [[], 'Google search did not answer (HTTP ' . $code . ').'];
		$j = json_decode(wp_remote_retrieve_body($res), true);
		$out = [];
		foreach ((array) ($j['items'] ?? []) as $r) $out[] = ['url' => $r['link'] ?? '', 'title' => $r['title'] ?? '', 'snippet' => $r['snippet'] ?? '', 'published' => '', 'source' => pqt_crm_source_from_url($r['link'] ?? '')];
		return [$out, ''];
	}
	return [[], 'No search service chosen.'];
}

/**
 * One discovery run: takes the next few search phrases in turn, searches, scores each result with
 * pqt_crm_discovery_analyse() and stores the relevant ones for review. Returns a summary array.
 */
function pqt_crm_run_discovery($manual = false) {
	$set = pqt_crm_settings('outbound');
	$sum = ['searched' => 0, 'found' => 0, 'added' => 0, 'duplicate' => 0, 'low' => 0, 'error' => ''];
	if (!$manual && empty($set['enabled'])) { $sum['error'] = 'Automatic search is off.'; return $sum; }
	$prov = $set['provider'] ?? 'mock';
	$kws = array_values(array_filter(array_map('trim', explode("\n", (string) $set['keywords']))));
	// Pakistan first: phrases in Urdu or Roman Urdu, or naming Pakistan or its cities, come up twice as often.
	$pk = '/pakistan|lahore|karachi|islamabad|rawalpindi|multan|faisalabad|peshawar|\b(hai|chahiye|chahye|batao|bata dein|karwana|karwani|lagwana|jana)\b|[\x{0600}-\x{06FF}]/u';
	$weighted = [];
	foreach ($kws as $k) { $weighted[] = $k; if (preg_match($pk, mb_strtolower($k)) && !preg_match('/[\x{0621}-\x{064A}]{2,}\s(عن|إلى|في)\b/u', $k)) $weighted[] = $k; }
	$kws = $weighted;
	if (!$kws) { $sum['error'] = 'No search phrases.'; return $sum; }
	$usage = get_option('pqt_crm_search_usage', ['day' => '', 'n' => 0, 'pos' => 0]);
	if (($usage['day'] ?? '') !== gmdate('Y-m-d')) { $usage['day'] = gmdate('Y-m-d'); $usage['n'] = 0; }
	$limit = max(1, (int) ($set['daily_limit'] ?? 20));
	$per = max(1, min(10, (int) ($set['per_run'] ?? 3)));
	for ($i = 0; $i < $per; $i++) {
		if ($prov !== 'mock' && $usage['n'] >= $limit) { $sum['error'] = 'Daily search limit reached (' . $limit . ').'; break; }
		$q = $kws[(int) $usage['pos'] % count($kws)];
		$usage['pos'] = ((int) $usage['pos'] + 1) % count($kws);
		$usage['n']++;
		$sum['searched']++;
		[$res, $err] = pqt_crm_search($prov, $q, (int) $set['freshness_days']);
		if ($err) { $sum['error'] = $err; break; }
		foreach ($res as $r) {
			$sum['found']++;
			$text = trim(($r['title'] ?? '') . "\n" . ($r['snippet'] ?? ''));
			if (($full = pqt_crm_reddit_post((string) ($r['url'] ?? ''))) !== null) { $text = $full['text']; $r['author'] = $full['author']; if (!empty($full['published'])) $r['published'] = $full['published']; }
			$a = pqt_crm_discovery_analyse($text, (string) ($r['published'] ?? ''));
			// Adverts and spam are kept in "Filtered out" so the team can check the filter; other weak matches are skipped.
			$ad = in_array($a['intent'] ?? '', ['agency_ad', 'competitor', 'spam'], true) && $a['service'] !== '';
			if (!$ad && ($a['excluded'] || $a['relevance'] < (int) $set['min_relevance'])) { $sum['low']++; continue; }
			if ($ad) $sum['filtered'] = ($sum['filtered'] ?? 0) + 1;
			[$id, $st] = pqt_crm_add_discovery([
				'source' => $r['source'] ?? 'forum', 'source_url' => $r['url'] ?? '', 'enquiry' => ($prov === 'mock' ? '[Mock test data] ' : '') . $text,
				'published_at' => $r['published'] ?? '', 'author' => $r['author'] ?? '', 'keyword' => $q, 'channels' => 'Reply on the post (by a person)',
			], 'automation');
			if ($st === 'created') $sum['added']++; elseif ($st === 'duplicate') $sum['duplicate']++;
		}
	}
	// Reddit's own search: free, does not use the Serper quota. One phrase per run, gently (Reddit limits busy callers).
	if ($prov !== 'mock' && !empty($set['reddit_search'])) {
		$en = array_values(array_unique(array_filter($kws, fn($k) => !preg_match('/[\x{0600}-\x{06FF}]/u', $k))));
		if ($en) {
			$q = $en[(int) ($usage['rpos'] ?? 0) % count($en)];
			$usage['rpos'] = ((int) ($usage['rpos'] ?? 0) + 1) % count($en);
			[$res, $err] = pqt_crm_reddit_search($q, (int) $set['freshness_days']);
			$sum['reddit'] = count($res);
			if ($err) $sum['error'] = trim($sum['error'] . ' ' . $err);
			foreach ($res as $r) {
				$sum['found']++;
				$a = pqt_crm_discovery_analyse($r['text'], $r['published']);
				$ad = in_array($a['intent'] ?? '', ['agency_ad', 'competitor', 'spam'], true) && $a['service'] !== '';
				if (!$ad && ($a['excluded'] || $a['relevance'] < (int) $set['min_relevance'])) { $sum['low']++; continue; }
				if ($ad) $sum['filtered'] = ($sum['filtered'] ?? 0) + 1;
				[$id, $st] = pqt_crm_add_discovery(['source' => 'reddit', 'source_url' => $r['url'], 'enquiry' => $r['text'], 'published_at' => $r['published'], 'keyword' => $q . ' (Reddit search)', 'channels' => 'Reply on the post (by a person)'], 'automation');
				if ($st === 'created') $sum['added']++; elseif ($st === 'duplicate') $sum['duplicate']++;
			}
		}
	}
	update_option('pqt_crm_search_usage', $usage, false);
	update_option('pqt_crm_discovery_last', ['at' => time(), 'manual' => (bool) $manual, 'provider' => $prov] + $sum, false);
	pqt_crm_ilog('search', 'discovery_run', $sum['error'] === '', 0, $sum['error'], $sum['added'] . ' added');
	return $sum;
}

/**
 * Reddit posts: search results only show a line or two, so read the whole public post from Reddit's
 * own JSON view (public posts only, one request per new post, cached for a day). Facebook and the
 * others are never fetched: only the search snippet is used there.
 */
function pqt_crm_reddit_search($q, $days) {
	$t = $days <= 1 ? 'day' : ($days <= 7 ? 'week' : ($days <= 31 ? 'month' : 'year'));
	$res = wp_remote_get('https://www.reddit.com/search.json?' . http_build_query(['q' => $q, 'sort' => 'new', 't' => $t, 'limit' => 15, 'type' => 'link', 'raw_json' => 1]), ['timeout' => 10, 'user-agent' => 'web:pqt-crm:1.0 (travel enquiry reader)']);
	$code = (int) wp_remote_retrieve_response_code($res);
	pqt_crm_ilog('search', 'reddit_search', $code === 200, $code, is_wp_error($res) ? $res->get_error_message() : ($code === 200 ? '' : 'HTTP ' . $code), '');
	if ($code !== 200) return [[], 'Reddit did not answer (HTTP ' . $code . ').'];
	$j = json_decode(wp_remote_retrieve_body($res), true);
	$out = [];
	foreach ((array) ($j['data']['children'] ?? []) as $c) {
		$p = $c['data'] ?? [];
		if (!empty($p['over_18']) || ($p['removed_by_category'] ?? null) !== null || empty($p['permalink'])) continue;
		$out[] = ['url' => 'https://www.reddit.com' . $p['permalink'], 'text' => trim((string) ($p['title'] ?? '') . "\n" . mb_substr((string) ($p['selftext'] ?? ''), 0, 2000)), 'published' => !empty($p['created_utc']) ? gmdate('Y-m-d H:i:s', (int) $p['created_utc']) : ''];
	}
	return [$out, ''];
}

function pqt_crm_reddit_post($url) {
	if (!preg_match('~^https?://(www\.|old\.)?reddit\.com/r/[^/]+/comments/[a-z0-9]+~i', $url, $m)) return null;
	$key = 'pqt_rd_' . md5($m[0]);
	$c = get_transient($key); if ($c !== false) return $c ?: null;
	$res = wp_remote_get($m[0] . '/.json?limit=1&raw_json=1', ['timeout' => 8, 'user-agent' => 'web:pqt-crm:1.0 (travel enquiry reader)']);
	$out = '';
	if (!is_wp_error($res) && wp_remote_retrieve_response_code($res) === 200) {
		$j = json_decode(wp_remote_retrieve_body($res), true);
		$p = $j[0]['data']['children'][0]['data'] ?? null;
		if ($p && empty($p['over_18']) && ($p['removed_by_category'] ?? null) === null) {
			$body = trim((string) ($p['title'] ?? '') . "\n" . mb_substr((string) ($p['selftext'] ?? ''), 0, 2000));
			$out = ['text' => $body, 'author' => '', 'published' => !empty($p['created_utc']) ? gmdate('Y-m-d H:i:s', (int) $p['created_utc']) : ''];
		}
	}
	set_transient($key, $out, DAY_IN_SECONDS);
	return $out ?: null;
}

add_filter('pqt_crm_job_discover', function () { pqt_crm_run_discovery(false); return true; }, 10, 3);

add_action('pqt_crm_schedule_periodic', function () {
	$set = pqt_crm_settings('outbound');
	if (empty($set['enabled'])) return;
	$f = $set['frequency'] ?? 'daily';
	$bucket = $f === '30min' ? gmdate('Y-m-d-H-') . intdiv((int) gmdate('i'), 30) : ($f === '2hours' ? gmdate('Y-m-d-') . intdiv((int) gmdate('G'), 2) : null);
	if ($bucket === null) $bucket = $f === 'hourly' ? gmdate('Y-m-d-H') : ($f === 'twicedaily' ? gmdate('Y-m-d-') . intdiv((int) gmdate('G'), 12) : gmdate('Y-m-d'));
	pqt_crm_queue('discover', [], 'discover-' . $bucket, 0, 7);
});

/* =================== B) AI sales assistant =================== */

/** Detect the customer's language: ur (Urdu script), roman_ur or en. */
function pqt_crm_detect_lang($text) {
	if (preg_match('/[\x{0600}-\x{06FF}]/u', $text)) return 'ur';
	return preg_match('/\b(hai|hain|chahiye|chahye|kitna|kitne|kya|kia|mein|mujhe|hum|ap|aap|bata|jana|krna|karna|kab|wala|ki|ka|ke|liye|batao|log)\b/i', $text) ? 'roman_ur' : 'en';
}

/** Approved package facts, read from the website calculator. Never typed in twice. */
function pqt_crm_ai_knowledge() {
	$lines = [];
	if (function_exists('pq_calc_packages')) {
		foreach (pq_calc_packages(true) as $p) {
			$r = [];
			foreach ((array) ($p['rooms'] ?? []) as $room => $x) if (!empty($x['available'])) $r[] = $room . ' PKR ' . number_format((float) $x['price']);
			if ($r) $lines[] = ($p['title'] ?? '') . ': ' . implode(', ', $r) . ' per person';
		}
	}
	return $lines;
}

/** Which handover reason, if any, this customer message triggers. */
function pqt_crm_ai_handover_reason($text) {
	$t = mb_strtolower($text);
	$map = [
		'call_request' => ['call me', 'call kr', 'call kar', 'phone kr', 'phone kar', 'baat kr', 'baat kar'],
		'booking'      => ['book kr', 'book kar', 'confirm', 'booking kr', 'booking kar', 'i want to book'],
		'discount'     => ['discount', 'kam kr', 'kam kar', 'rate kam', 'less price'],
		'complaint'    => ['complaint', 'shikayat', 'bad service', 'refund', 'not happy'],
		'human'        => ['real person', 'human', 'agent', 'insaan', 'banda', 'consultant'],
		'ready'        => ['ready to pay', 'payment kr', 'payment kar', 'advance'],
		'complex'      => ['group of', 'group booking', '20 log', '30 log', 'corporate'],
	];
	$on = (array) pqt_crm_settings('ai')['handover'];
	foreach ($map as $k => $ws) foreach ($ws as $w) if (in_array($k, $on, true) && mb_strpos($t, $w) !== false) return $k;
	return '';
}

/** Free rule-based engine. Same output shape as the Claude engine. */
function pqt_crm_ai_mock($lead, $text, $first = true) {
	$lang = pqt_crm_detect_lang($text);
	$a = pqt_crm_discovery_analyse($text);
	$req = [];
	if ($a['service'] !== '') $req['service'] = $a['service'];
	if (preg_match('/(\d+)\s*(adults?|log|afrad|persons?|people|passengers?)/i', $text, $m)) $req['pax_adults'] = (int) $m[1];
	elseif (preg_match('/\b(four|char)\b/i', $text)) $req['pax_adults'] = 4;
	if (preg_match('/\b(jan(uary)?|feb(ruary)?|mar(ch)?|apr(il)?|may|june?|july?|aug(ust)?|sep(tember)?|oct(ober)?|nov(ember)?|dec(ember)?|ramadan|ramzan)\b/i', $text, $m)) $req['travel_when'] = ucfirst(strtolower($m[1]));
	if (preg_match('/\b(lahore|karachi|islamabad|peshawar|multan|faisalabad|sialkot|quetta|london|manchester|dubai)\b/i', $text, $m)) $req['departure_city'] = ucfirst(strtolower($m[1]));
	if (empty($req['service']) && empty($lead->service) && ($named = pqt_crm_reply_named($text))) $req['service'] = stripos($named['season'], 'ramadan') !== false ? 'ramadan_umrah' : 'umrah';
	if (empty($req['service']) && empty($lead->service) && preg_match('/rama[dz]an|ramzan|رمضان/iu', $text)) $req['service'] = 'ramadan_umrah';
	$why = pqt_crm_ai_handover_reason($text);
	$have = array_merge(array_filter(['service' => $lead->service ?? '', 'pax_adults' => (int) ($lead->pax_adults ?? 0), 'travel_when' => $lead->travel_when ?? '', 'departure_city' => $lead->departure_city ?? '']), $req);
	$ask = [
		'service'        => ['en' => 'Which service do you need: Hajj, Umrah or a flight?', 'roman_ur' => 'Aap ko kaunsi service chahiye: Hajj, Umrah ya flight?', 'ur' => 'آپ کو کون سی سروس چاہیے: حج، عمرہ یا فلائٹ؟'],
		'pax_adults'     => ['en' => 'How many passengers will travel (adults, children, infants)?', 'roman_ur' => 'Kitne log travel karenge (adults, bachay, infants)?', 'ur' => 'کتنے مسافر سفر کریں گے؟'],
		'travel_when'    => ['en' => 'When are you planning to travel?', 'roman_ur' => 'Aap kab travel karna chahte hain?', 'ur' => 'آپ کب سفر کرنا چاہتے ہیں؟'],
		'departure_city' => ['en' => 'Which city will you depart from?', 'roman_ur' => 'Aap kis shehar se jayenge?', 'ur' => 'آپ کس شہر سے روانہ ہوں گے؟'],
	];
	$hi = ['en' => 'Assalamualaikum! Thank you for contacting Pak Qurtuba Travels.', 'roman_ur' => 'Assalamualaikum! Pak Qurtuba Travels se rabta karne ka shukriya.', 'ur' => 'السلام علیکم! پاک قرطبہ ٹریولز سے رابطہ کرنے کا شکریہ۔'];
	if (!$first) $hi = ['en' => '', 'roman_ur' => '', 'ur' => '']; // greet once, not in every message
	if ($why) {
		$hand = ['en' => 'A travel consultant from our team will contact you shortly to help with this.', 'roman_ur' => 'Hamari team ka travel consultant jald aap se rabta karega.', 'ur' => 'ہماری ٹیم کا ٹریول کنسلٹنٹ جلد آپ سے رابطہ کرے گا۔'];
		return ['reply' => trim($hi[$lang] . ' ' . $hand[$lang]), 'language' => $lang, 'requirements' => $req, 'qualification' => 'ready_consult', 'handover' => true, 'handover_reason' => $why];
	}
	$missing = array_diff_key($ask, $have);
	// Greeting, packages when asked for (or on a first message about Umrah), then one question.
	$service = (string) ($have['service'] ?? '');
	$ask_price = (bool) preg_match('/price|rate|kitna|kitne|kitni|cost|qeemat|قیمت|charges|package|\bpkgs?\b|\binfo|detail|tafseel|maloomat|پیکج|معلومات|تفصیل/iu', $text);
	$parts = [$hi[$lang], pqt_crm_reply_packages($text, $service, $lang, $ask_price || ($first && in_array($service, ['umrah', 'ramadan_umrah'], true)))];
	if ($missing) $parts[] = '👉 ' . reset($missing)[$lang];
	else {
		$parts[] = pqt_crm_reply_recap($have, $lang);
		$parts[] = ['en' => 'Thank you, we have your details. Would you like a quotation from our consultant?', 'roman_ur' => 'Shukriya, aap ki details mil gayi hain. Kya aap consultant se quotation lena chahenge?', 'ur' => 'شکریہ، آپ کی تفصیلات مل گئی ہیں۔ کیا آپ کوٹیشن چاہیں گے؟'][$lang];
	}
	$reply = implode("\n\n", array_filter($parts));
	$q = $missing ? (count($missing) < 4 ? 'partial' : 'interested') : 'ready_quote';
	return ['reply' => trim($reply), 'language' => $lang, 'requirements' => $req, 'qualification' => $q, 'handover' => false, 'handover_reason' => ''];
}

/** The AI cannot open voice notes, pictures or files: say so and pass the chat to a person. */
function pqt_crm_ai_media_reply($history, $first) {
	$lang = 'roman_ur';
	foreach (array_reverse($history) as $m) if ($m->direction === 'in' && !pqt_crm_wa_is_media($m->body)) { $lang = pqt_crm_detect_lang($m->body); break; }
	$hi = $first ? ($lang === 'ur' ? 'السلام علیکم! ' : 'Assalamualaikum! ') : '';
	$t = ['en' => 'Thank you, we received it. I am the automatic assistant and cannot open it, so a team member will check it and reply to you.', 'roman_ur' => 'Shukriya, aap ka message mil gaya. Main automatic assistant hun aur isay khol nahi sakta, is liye hamari team isay dekh kar aap ko jawab degi.', 'ur' => 'شکریہ، آپ کا پیغام مل گیا۔ میں خودکار اسسٹنٹ ہوں اور اسے کھول نہیں سکتا، اس لیے ہماری ٹیم اسے دیکھ کر آپ کو جواب دے گی۔'];
	return ['reply' => $hi . $t[$lang], 'language' => $lang, 'requirements' => [], 'qualification' => '', 'handover' => true, 'handover_reason' => 'media'];
}

/** Claude engine. Returns the same shape, or null on any failure (the caller then uses the safe reply). */
function pqt_crm_ai_claude($lead, $text, $history) {
	$key = pqt_crm_secret('ai_key');
	if ($key === '') return null;
	$set = pqt_crm_settings('ai');
	$sys = "You are the automated sales assistant of Pak Qurtuba Travels (Pakistan, since 2002). You are an AI, never claim to be a person.\n"
		. 'Tone: ' . $set['tone'] . "\nReply in the customer's language: English, Urdu or Roman Urdu. Never use Hindi words.\n"
		. "Only use these approved prices, never invent prices, dates, discounts or availability:\n" . implode("\n", pqt_crm_ai_knowledge()) . "\n"
		. "Never confirm a booking. Ask one qualification question at a time from:\n" . $set['questions'] . "\n"
		. "Hand over to a person when: " . implode(', ', (array) $set['handover']) . ".\n"
		. 'Answer ONLY with JSON: {"reply":"","language":"en|ur|roman_ur","requirements":{"service":"","pax_adults":0,"travel_when":"","departure_city":"","budget":""},"qualification":"' . implode('|', array_keys(pqt_crm_qualifications())) . '","handover":false,"handover_reason":""}';
	$msgs = [];
	foreach (array_slice($history, -10) as $m) $msgs[] = ['role' => $m->direction === 'in' ? 'user' : 'assistant', 'content' => (string) $m->body];
	if (!$msgs || end($msgs)['role'] !== 'user') $msgs[] = ['role' => 'user', 'content' => $text];
	while ($msgs && $msgs[0]['role'] !== 'user') array_shift($msgs);
	$res = wp_remote_post('https://api.anthropic.com/v1/messages', ['timeout' => 20, 'headers' => ['x-api-key' => $key, 'anthropic-version' => '2023-06-01', 'content-type' => 'application/json'],
		'body' => wp_json_encode(['model' => $set['model'] ?: 'claude-haiku-5-5', 'max_tokens' => 600, 'system' => $sys, 'messages' => $msgs])]);
	$code = (int) wp_remote_retrieve_response_code($res);
	pqt_crm_ilog('ai', 'ai_reply', $code === 200, $code, is_wp_error($res) ? $res->get_error_message() : ($code === 200 ? '' : 'HTTP ' . $code), '');
	if ($code !== 200) return null;
	$j = json_decode(wp_remote_retrieve_body($res), true);
	$raw = (string) ($j['content'][0]['text'] ?? '');
	if (preg_match('/\{.*\}/s', $raw, $m)) $raw = $m[0];
	$o = json_decode($raw, true);
	return is_array($o) && !empty($o['reply']) ? $o : null;
}

/** Safety check on any AI reply. Returns '' when fine, or why it was rejected. */
function pqt_crm_ai_validate($reply, $max = 1200) {
	if (mb_strlen($reply) > $max) return 'Reply too long.';
	if (preg_match('/booking (is )?confirmed|your seat is confirmed|booking confirm ho gayi/i', $reply)) return 'Reply confirmed a booking.';
	$known = implode(' ', pqt_crm_ai_knowledge());
	if (preg_match_all('/(?:PKR|Rs\.?)\s*([\d,]{4,})/i', $reply, $m)) foreach ($m[1] as $n) if (strpos($known, $n) === false) return 'Reply has a price that is not in the approved data.';
	return '';
}

/** Today's AI calls, for the daily cap. */
function pqt_crm_ai_usage($add = 0) {
	$u = get_option('pqt_crm_ai_usage', ['day' => '', 'n' => 0]);
	if (($u['day'] ?? '') !== gmdate('Y-m-d')) $u = ['day' => gmdate('Y-m-d'), 'n' => 0];
	if ($add) { $u['n'] += $add; update_option('pqt_crm_ai_usage', $u, false); }
	return (int) $u['n'];
}

/**
 * Work out the AI answer for a conversation. $dry = true only returns it (Test AI response).
 * Otherwise: fills empty lead fields, sets qualification, writes an AI event, hands over when
 * needed (adds a call task, the AI goes on) and sends the reply through pqt_crm_send().
 */
function pqt_crm_ai_process($conv_id, $dry = false, $text = '') {
	global $wpdb;
	$set = pqt_crm_settings('ai');
	$conv = $conv_id ? $wpdb->get_row($wpdb->prepare('SELECT * FROM ' . pqt_crm_table('crm_conversations') . ' WHERE id = %d', $conv_id)) : null;
	$lead = $conv ? pqt_crm_lead($conv->lead_id) : (object) ['service' => '', 'pax_adults' => 0, 'travel_when' => '', 'departure_city' => ''];
	$history = $conv ? $wpdb->get_results($wpdb->prepare('SELECT * FROM ' . pqt_crm_table('crm_messages') . ' WHERE conversation_id = %d ORDER BY id', $conv->id)) : [];
	$history = array_values(array_filter($history, fn($m) => $m->direction === 'in' || !pqt_crm_wa_is_auto($m->body))); // the phone app's own greeting is not an answer
	if ($text === '' && $history) { $last = end($history); if ($last->direction === 'in') $text = (string) $last->body; }
	if ($text === '') return ['error' => 'No customer message to answer.'];
	$first = !array_filter($history, fn($m) => $m->direction === 'out');
	$engine = $set['provider'] === 'anthropic' ? 'anthropic' : 'mock';
	$out = null;
	if (pqt_crm_wa_is_media($text)) { $engine = 'built-in'; $out = pqt_crm_ai_media_reply($history, $first); }
	elseif ($engine === 'anthropic') {
		if (pqt_crm_ai_usage() >= max(1, (int) ($set['daily_limit'] ?? 200))) $engine = 'mock (daily AI limit reached)';
		else { $out = pqt_crm_ai_claude($lead, $text, $history); pqt_crm_ai_usage(1); if (!$out) $engine = 'mock (AI service failed)'; }
	}
	if (!$out) $out = pqt_crm_ai_mock($lead, $text, $first);
	if ($conv && $conv->channel !== 'whatsapp') $out['reply'] = str_replace('*', '', (string) $out['reply']);
	$bad = pqt_crm_ai_validate((string) $out['reply'], $engine === 'anthropic' ? 1200 : 3500); // WhatsApp allows 4096
	if ($bad) $out = ['reply' => 'Assalamualaikum! Thank you for your message. A travel consultant from our team will confirm the details and contact you shortly.', 'language' => $out['language'] ?? 'en', 'requirements' => $out['requirements'] ?? [], 'qualification' => 'ready_consult', 'handover' => true, 'handover_reason' => 'missing_price'];
	$out['engine'] = $engine;
	$out['rejected'] = $bad;
	if ($dry || !$conv || !$lead) return $out;

	// Fill only empty lead fields.
	$up = [];
	foreach ((array) $out['requirements'] as $f => $v) {
		if (!in_array($f, ['service', 'pax_adults', 'travel_when', 'departure_city', 'budget'], true) || !$v) continue;
		if ($f === 'service' && !isset(pqt_crm_services()[$v])) continue;
		if (empty($lead->$f)) $up[$f] = $f === 'pax_adults' ? (int) $v : mb_substr(sanitize_text_field((string) $v), 0, 80);
	}
	if (isset(pqt_crm_qualifications()[$out['qualification'] ?? ''])) $up['qualification'] = $out['qualification'];
	if ($lead->stage === 'contacted' || $lead->stage === 'captured') $up['stage'] = 'responded';
	if ($up) pqt_crm_touch_lead($lead->id, $up);
	pqt_crm_lead_event($lead->id, 'ai', 'AI read the message' . ($up ? ' and updated: ' . implode(', ', array_keys($up)) : '') . '.', ['engine' => $engine], 'ai');

	// A handover makes a call task for the team. The AI keeps answering until a person writes or presses Take over.
	$mid = $history ? (int) end($history)->id : 0;
	[$sent, $why] = pqt_crm_send($lead->id, $conv->channel, (string) $out['reply'], 'ai', ['dedupe' => 'ai:' . $conv->id . ':' . $mid, 'handover' => !empty($out['handover'])]);
	$out['sent'] = $sent;
	$out['blocked'] = $why;
	if (!empty($out['handover'])) {
		$owner = (int) $lead->owner_id ?: (int) pqt_crm_settings('assignment')['default_owner'];
		if (!$lead->owner_id) pqt_crm_auto_assign($lead->id);
		$lead = pqt_crm_lead($lead->id);
		$reason = ($out['handover_reason'] ?? '') === 'media' ? 'Customer sent a voice note, picture or file. Open it on the office phone' : pqt_crm_handover_reasons()[$out['handover_reason'] ?? ''] ?? 'Customer needs a person';
		$note = 'AI handed over: ' . $reason . '.';
		$open = (int) $wpdb->get_var($wpdb->prepare('SELECT COUNT(*) FROM ' . pqt_crm_table('crm_tasks') . " WHERE lead_id = %d AND status = 'open' AND note LIKE %s", $lead->id, $wpdb->esc_like($note) . '%'));
		if (!$open && ($lead->owner_id ?: $owner)) pqt_crm_add_task($lead->id, (int) ($lead->owner_id ?: $owner), 'call', pqt_crm_now(), $note . ' The AI keeps answering until you reply.', 'automation');
		pqt_crm_lead_event($lead->id, 'ai', 'AI asked for a person: ' . $reason . '. It keeps answering until someone replies.', [], 'ai');
	}
	return $out;
}

add_filter('pqt_crm_job_ai_reply', function ($res, $p) {
	pqt_crm_ai_process((int) ($p['conversation_id'] ?? 0));
	return true;
}, 10, 2);

/** A customer wrote: queue an AI reply if the assistant is on and this chat is not paused. */
add_action('pqt_crm_customer_message', function ($lead_id, $channel, $conv_id) {
	if (empty(pqt_crm_settings('ai')['enabled']) || !pqt_crm_automation_live()) return;
	global $wpdb;
	$c = $wpdb->get_row($wpdb->prepare('SELECT ai_paused FROM ' . pqt_crm_table('crm_conversations') . ' WHERE id = %d', $conv_id));
	if (!$c || $c->ai_paused) return;
	$last = (int) $wpdb->get_var($wpdb->prepare('SELECT MAX(id) FROM ' . pqt_crm_table('crm_messages') . ' WHERE conversation_id = %d', $conv_id));
	$job = pqt_crm_queue('ai_reply', ['conversation_id' => (int) $conv_id], 'ai-' . $conv_id . '-' . $last, 0, 2);
	if ($job) pqt_crm_run_after_response($job);
}, 10, 3);

/* =================== C) customer follow-up messages =================== */

/** Pick the channel for a follow-up: the customer's last chat, then their preference. '' if none. */
function pqt_crm_followup_channel($lead) {
	global $wpdb;
	$c = $wpdb->get_var($wpdb->prepare('SELECT channel FROM ' . pqt_crm_table('crm_conversations') . " WHERE lead_id = %d AND channel IN ('whatsapp','messenger','instagram','email') ORDER BY last_message_at DESC LIMIT 1", $lead->id));
	if ($c) return $c;
	if (in_array($lead->contact_pref, ['whatsapp', 'email'], true)) return $lead->contact_pref;
	return $lead->phone_norm !== '' ? 'whatsapp' : ($lead->email !== '' ? 'email' : '');
}

/** Called by the follow-up job for each due lead. Returns '' when queued, or why not. */
function pqt_crm_followup_message($lead_id, $k) {
	$set = pqt_crm_settings('followups');
	if (empty($set['customer_enabled'])) return 'Customer messages are off.';
	$lead = pqt_crm_lead($lead_id);
	if (!$lead) return 'No lead.';
	$ch = pqt_crm_followup_channel($lead);
	if ($ch === '') return 'No contact channel.';
	$name = trim(explode(' ', (string) $lead->name)[0]);
	$body = str_replace('{name}', $name !== '' ? $name : 'there', (string) $set['customer_text']);
	$opts = ['dedupe' => 'fu:' . $lead->id . ':' . $k, 'subject' => 'Your enquiry with Pak Qurtuba Travels'];
	if ($ch === 'whatsapp' && !empty($set['wa_template'])) $opts['template'] = $set['wa_template'];
	[$mid, $why] = pqt_crm_send($lead->id, $ch, $body, 'automation', $opts);
	pqt_crm_lead_event($lead->id, 'system', $mid ? "Follow-up message $k queued on $ch." : "Follow-up message $k not sent: $why", [], 'automation');
	return $mid ? '' : $why;
}

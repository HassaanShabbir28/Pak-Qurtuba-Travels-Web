<?php
/**
 * Chat assistant: package answers built from the calculator data (Theme Options > Package Calculator).
 *
 * The scripted assistant (assets/js/data/chatbot-script.js) answers general questions. This adds
 * answers for every live package: prices per room, hotels, distances, dates, inclusions and links.
 * There is one source for prices, so a price changed in ACF is what the assistant says, and expired
 * or switched-off packages drop out by themselves. Replies are built here and escaped; nothing the
 * visitor types is ever put into HTML.
 *
 * @package PakQurtubaTravels
 */

defined('ABSPATH') || exit;

/** Intents for the scripted chat engine: [id, keywords[], reply (HTML), chips[], action?]. */
function pq_chat_package_intents() {
	if (!function_exists('pq_calc_packages')) return [];
	$all = pq_calc_packages(true);
	if (!$all) return [];
	$rooms = pq_calc_rooms();
	$e = 'esc_html';
	$calc = pq_calc_url();
	$link = fn($url, $text) => '<a href="' . esc_url($url) . '">' . esc_html($text) . '</a>';
	$hotel = fn($h) => $e($h['hotel']) . ($h['distance'] ? ' (' . $e($h['distance']) . ' from the Haram)' : '') . ($h['shuttle'] ? ' with shuttle service' : '');
	$note = '<p><small>' . $e(pq_calc('calc_disclaimer', 'Prices are per person estimates. Our team confirms the final price and availability before you book.')) . '</small></p>';
	$out = [];
	$hotel_index = [];

	foreach (pq_calc_by_season($all) as $g) {
		$season = $g['season'];
		$s = strtolower($season);
		$list = '';
		$chips = [];
		foreach ($g['packages'] as $p) {
			$list .= '<li><strong>' . $e($p['title']) . '</strong>' . ($p['from'] !== null ? ' from ' . $e(pq_calc_money($p['from'])) : '') . '<br><small>' . $e($p['makkah']['hotel'] . ' · ' . $p['madinah']['hotel']) . '</small></li>';
			$chips[] = $p['title'];
		}
		$first = reset($g['packages']);
		$dates = $first['out']['date'] ? '<p>' . $e(trim($first['airline'] . ' ' . $first['out']['route'])) . ' from ' . $e($first['out']['date']) . '.</p>' : '';
		$kw = [$s, $s . ' package', $s . ' packages', $s . ' umrah', $s . ' prices'];
		if (strpos($s, 'ramadan') !== false) array_push($kw, 'ramzan', 'ramazan', 'ramadan', 'ramadan package', 'ramadan packages', 'ramadan umrah', 'ramadan umrah package', 'ramzan package', 'ramazan package', 'ramzan umrah', 'ramazan umrah', 'ramadan price', 'ramadan prices');
		if (strpos($s, 'umrah 2026') !== false) array_push($kw, 'january umrah', 'january package', 'january packages', 'umrah january', 'jan umrah', 'january wala package', 'umrah 2026 packages');
		$out[] = [
			'id' => 'season-' . $g['anchor'],
			'keywords' => array_values(array_unique($kw)),
			'reply' => '<p><strong>' . $e($g['title']) . '</strong> (prices per person):</p><ul>' . $list . '</ul>' . $dates . '<p>Pick a package to see all room prices, or ' . $link(home_url('/umrah-packages/#' . $g['anchor']), 'compare them here') . '.</p>',
			'chips' => array_merge(array_slice($chips, 0, 6), ['Package Calculator']),
		];

		foreach ($g['packages'] as $p) {
			$prices = '';
			foreach ($p['rooms'] as $code => $r) $prices .= '<li>' . $e($rooms[$code]['label'] ?? ucfirst($code)) . ': ' . ($r['available'] ? '<strong>' . $e(pq_calc_money($r['price'])) . '</strong>' : 'not available') . '</li>';
			$t = strtolower($p['title']);
			$kw = [$t, str_replace(['-', '_'], ' ', $p['code'])];
			if (preg_match('/(value|gold|diamond|platinum)$/', $t, $m)) array_push($kw, $s . ' ' . $m[1], $m[1] . ' package', $m[1]);
			if (preg_match('/package (\d+)$/', $t, $m)) array_push($kw, 'package ' . $m[1] . ' ' . $s, $s . ' package ' . $m[1], 'january package ' . $m[1]);
			$reply = '<p><strong>' . $e($p['title']) . '</strong></p>'
				. '<p>Makkah: ' . $hotel($p['makkah']) . '<br>Madinah: ' . $hotel($p['madinah']) . '</p>'
				. ($prices ? '<p>Price per person:</p><ul>' . $prices . '</ul>' : '')
				. ($p['out']['date'] ? '<p>' . $e(trim($p['airline'] . ': ' . $p['out']['route'] . ' ' . $p['out']['date'] . ', ' . $p['ret']['route'] . ' ' . $p['ret']['date'])) . '.</p>' : '')
				. ($p['inclusions'] ? '<p>Includes: ' . $e(implode(', ', array_map('lcfirst', $p['inclusions']))) . '.</p>' : '')
				. '<p>' . ($p['url'] ? $link($p['url'], 'Full package details') . ' · ' : '') . $link(pq_calc_url($p['code']), 'Calculate for your family') . '</p>' . $note;
			$out[] = ['id' => 'pkg-' . $p['code'], 'keywords' => array_values(array_unique($kw)), 'reply' => $reply, 'chips' => ['Package Calculator', $season . ' packages', 'Talk to a person']];
			foreach (['makkah', 'madinah'] as $city) {
				foreach (preg_split('#\s+/\s+#', preg_replace('/\s*\(.*\)$/', '', $p[$city]['hotel'])) as $h) {
					$h = strtolower(trim($h));
					if (strlen($h) > 3) $hotel_index['h:' . $h][$p['code']] = $p; // prefix: a numeric name must stay a string key
				}
			}
		}
	}

	// A hotel name: which packages use it (several packages can share one hotel).
	foreach ($hotel_index as $h => $pk) {
		$h = substr($h, 2);
		$items = '';
		foreach ($pk as $p) $items .= '<li>' . $e($p['title']) . ($p['from'] !== null ? ' from ' . $e(pq_calc_money($p['from'])) : '') . '</li>';
		$out[] = [
			'id' => 'hotel-' . sanitize_title($h),
			'keywords' => [$h, $h . ' hotel'],
			'reply' => '<p>' . $e(ucwords($h)) . ' is in ' . (count($pk) === 1 ? 'this package' : 'these packages') . ':</p><ul>' . $items . '</ul>',
			'chips' => array_merge(array_values(array_map(fn($p) => $p['title'], $pk)), ['Talk to a person']),
		];
	}

	// Cheapest packages first, and hotels closest to the Haram first (from the live package data).
	$priced = array_values(array_filter($all, fn($p) => $p['from'] !== null));
	usort($priced, fn($a, $b) => $a['from'] <=> $b['from']);
	if ($priced) {
		$items = '';
		foreach (array_slice($priced, 0, 5) as $p) $items .= '<li><strong>' . $e($p['title']) . '</strong> from ' . $e(pq_calc_money($p['from'])) . '<br><small>' . $e($p['makkah']['hotel'] . ' · ' . $p['madinah']['hotel']) . '</small></li>';
		$out[] = [
			'id' => 'cheapest',
			'keywords' => ['cheapest', 'cheap package', 'cheap umrah', 'lowest price', 'low price', 'low budget', 'budget package', 'economy package', 'sasta', 'sasti', 'sab se sasta', 'sabse sasta', 'kam budget', 'kam qeemat', 'kam price', 'affordable', 'reasonable package', 'kam paison'],
			'reply' => '<p>Our lowest prices right now, per person (Sharing room):</p><ul>' . $items . '</ul><p>' . $link($calc, 'Calculate the total for your family') . '.</p>' . $note,
			'chips' => array_merge(array_map(fn($p) => $p['title'], array_slice($priced, 0, 3)), ['Talk to a person']),
		];
	}
	$metres = function ($d) {
		if (!preg_match('/([\d.,]+)\s*(km|kilomet|m\b|met|meter|metre)?/i', (string) $d, $m)) return null;
		$v = (float) str_replace(',', '', $m[1]);
		return (isset($m[2]) && stripos($m[2], 'k') === 0) ? $v * 1000 : $v;
	};
	$near = array_values(array_filter($all, fn($p) => $metres($p['makkah']['distance']) !== null));
	usort($near, fn($a, $b) => $metres($a['makkah']['distance']) <=> $metres($b['makkah']['distance']));
	if ($near) {
		$items = '';
		foreach (array_slice($near, 0, 5) as $p) $items .= '<li><strong>' . $e($p['title']) . '</strong>' . ($p['from'] !== null ? ' from ' . $e(pq_calc_money($p['from'])) : '') . '<br><small>Makkah: ' . $hotel($p['makkah']) . '</small></li>';
		$out[] = [
			'id' => 'closest-hotel',
			'keywords' => ['closest hotel', 'nearest hotel', 'near haram', 'near the haram', 'close to haram', 'close to the haram', 'walking distance', 'haram ke qareeb', 'haram ke kareeb', 'haram ke paas', 'haram k pas', 'qareeb hotel', 'kareeb hotel', 'nazdeek hotel', 'distance from haram', 'hotel distance'],
			'reply' => '<p>Packages with the Makkah hotel closest to the Haram:</p><ul>' . $items . '</ul><p>Distances are as given by the hotels. Ask us for the Madinah hotel distances too.</p>',
			'chips' => array_merge(array_map(fn($p) => $p['title'], array_slice($near, 0, 3)), ['Talk to a person']),
		];
	}

	// General price questions (English and Roman Urdu): every live package with its lowest price.
	$seasons = array_map(fn($g) => $g['season'] . ' packages', pq_calc_by_season($all));
	$body = '';
	foreach (pq_calc_by_season($all) as $g) {
		$body .= '<p><strong>' . $e($g['title']) . '</strong></p><ul>';
		foreach ($g['packages'] as $p) $body .= '<li>' . $e($p['title']) . ': ' . ($p['from'] !== null ? 'from <strong>' . $e(pq_calc_money($p['from'])) . '</strong>' : 'price on request') . '<br><small>' . $e($p['makkah']['hotel'] . ' · ' . $p['madinah']['hotel']) . '</small></li>';
		$body .= '</ul>';
	}
	$out[] = [
		'id' => 'package-prices',
		'keywords' => ['price', 'prices', 'rate', 'rates', 'cost', 'how much', 'tell me prices', 'tell me the prices', 'package price', 'package prices', 'umrah price', 'umrah prices', 'umrah package price', 'umrah rate', 'umrah rates', 'kitna kharcha', 'kitne ka', 'kitne', 'kitna', 'qeemat', 'kimat', 'keemat', 'price kya', 'rate kya', 'price please', 'packages', 'all packages', 'fare'],
		'reply' => '<p>Current package prices, per person (Sharing room, the lowest rate). Pick a package to see Quad, Triple and Double prices.</p>' . $body . '<p>' . $link($calc, 'Calculate the total for your family') . '.</p>' . $note,
		'chips' => array_merge($seasons, ['Package Calculator', 'Talk to a person']),
	];
	$out[] = [
		'id' => 'calculator',
		'keywords' => ['package calculator', 'calculator', 'calculate', 'estimate', 'total cost'],
		'reply' => '<p>The package calculator works out the total for your group: choose a package, the room type and the number of adults, children and infants. You can print the estimate or send it to us on WhatsApp.</p>',
		'chips' => ['Open the calculator', 'Talk to a person'],
		'action' => ['label' => 'Open the calculator', 'href' => trim((string) wp_parse_url($calc, PHP_URL_PATH), '/')] // PQ.url() adds the site address and trailing slash,
	];
	return $out;
}


/**
 * Everyday customer questions (English and Roman Urdu). Answers use only company details from
 * Theme Options and the calculator settings; anything not on the website goes to the team.
 */
function pq_chat_common_intents() {
	$c = pq_contact();
	$e = 'esc_html';
	$pk = function_exists('pq_calc_packages') ? pq_calc_packages(true) : [];
	$wa = '<a href="' . esc_url($c['whatsapp_href']) . '" target="_blank" rel="noopener">WhatsApp ' . $e($c['whatsapp_display']) . '</a>';
	$tel = '<a href="' . esc_url($c['phone_href']) . '">' . $e($c['phone_display']) . '</a>';
	$team = '<p>Our team can confirm this for you on ' . $wa . ' or by phone on ' . $tel . ' (' . $e($c['hours']) . ').</p>';
	$opt = fn($n, $d = '') => function_exists('pq_calc') ? (string) pq_calc($n, $d) : $d;
	$airlines = array_values(array_unique(array_filter(array_column($pk, 'airline'))));
	$routes = array_values(array_unique(array_filter(array_map(fn($p) => $p['out']['route'], $pk))));
	$dates = [];
	foreach (function_exists('pq_calc_by_season') ? pq_calc_by_season($pk) : [] as $g) { $f = reset($g['packages']); if ($f['out']['date']) $dates[] = '<li><strong>' . $e($g['season']) . ':</strong> ' . $e($f['out']['date'] . ' to ' . $f['ret']['date']) . '</li>'; }
	$inc = [];
	foreach ($pk as $p) foreach ($p['inclusions'] as $i) $inc[$i] = true;
	$chips = ['Umrah packages', 'Package prices', 'Talk to a person'];
	$I = fn($id, $kw, $reply, $ch = null) => ['id' => 'faq-' . $id, 'keywords' => $kw, 'reply' => $reply, 'chips' => $ch ?: $chips];

	return [
		$I('office', ['office', 'address', 'location', 'where are you', 'kahan', 'kidhar', 'office kahan', 'office address', 'visit office', 'daftar'],
			'<p>Our office: ' . $e(trim($c['address'] . ($c['address'] ? ', ' : '') . $c['city'])) . '.</p><p>Office hours: ' . $e($c['hours']) . '. Please call before visiting so the right person is available.</p>', ['Office hours', 'Talk to a person']),
		$I('hours', ['timing', 'timings', 'office hours', 'hours', 'opening', 'kab khulta', 'sunday', 'kab tak'],
			'<p>We are open ' . $e($c['hours']) . '. You can send a WhatsApp message at any time and we reply in office hours.</p>' . $team),
		$I('contact', ['number', 'phone number', 'contact number', 'mobile', 'call you', 'email', 'whatsapp number', 'raabta', 'rabta', 'number do', 'number dein'],
			'<p>Phone: ' . $tel . '<br>WhatsApp: ' . $wa . '<br>Email: <a href="' . esc_url($c['email_href']) . '">' . $e($c['email']) . '</a></p><p>Hours: ' . $e($c['hours']) . '.</p>', ['Office address', 'Umrah packages']),
		$I('trust', ['trusted', 'genuine', 'real company', 'fraud', 'scam', 'reliable', 'experience', 'how old', 'since when', 'bharosa', 'asli', 'registered', 'licence', 'license'],
			'<p>Pak Qurtuba Travels has arranged travel since ' . $e($c['founded']) . ', from our office in ' . $e($c['city']) . '. You are welcome to visit the office, call us or read our ' . '<a href="' . esc_url(home_url('/testimonials/')) . '">customer reviews</a>.</p><p>Always pay only to the company accounts our team gives you, and ask for a receipt.</p>' . $team, ['Office address', 'Talk to a person']),
		$I('booking', ['how to book', 'how do i book', 'book now', 'booking process', 'booking kaise', 'book kaise', 'book karna', 'reserve', 'confirm booking', 'seat book'],
			'<p>Booking is simple:</p><ol><li>Choose a package and room type (the calculator shows the total).</li><li>Send us your details on WhatsApp or by phone.</li><li>Our team checks seats and confirms the final price.</li><li>You share passports and pay, and we process the visa and tickets.</li></ol><p>' . $e($opt('calc_terms_booking', 'A booking is confirmed only after our team confirms it and payment is received.')) . '</p>', ['Package Calculator', 'Payment', 'Talk to a person']),
		$I('payment', ['payment', 'advance', 'installment', 'instalment', 'qist', 'qistein', 'bank transfer', 'paisay', 'paise', 'payment kaise', 'easypaisa', 'jazzcash', 'refund', 'cancel', 'cancellation', 'wapsi paisay'],
			'<p>Package terms on our website:</p><ul>' . implode('', array_map(fn($t) => '<li>' . $e($t) . '</li>', array_slice(array_values(array_unique(array_merge([], ...array_values(array_map(fn($p) => (array) ($p['terms'] ?? []), $pk ?: [['terms' => []]]))))), 0, 6))) . '</ul><p>For payment methods, installments or cancellation of a particular booking, please ask our team before you pay.</p>' . $team, ['How to book', 'Talk to a person']),
		$I('includes', ['included', 'include', 'includes', 'inclusions', 'what is included', 'kya shamil', 'shamil', 'kya kya milega', 'package mein kya', 'what do i get'],
			'<p>Our current Umrah packages include:</p><ul>' . implode('', array_map(fn($i) => '<li>' . $e($i) . '</li>', array_keys($inc))) . '</ul><p>Meals, personal shopping and extra ziyarat are not part of the package unless our team says so.</p>', ['Meals', 'Package prices', 'Talk to a person']),
		$I('meals', ['meal', 'meals', 'food', 'khana', 'breakfast', 'nashta', 'dinner', 'lunch'],
			'<p>Meals are not listed in our current Umrah package inclusions. Many hotels have restaurants nearby and some offer breakfast for a charge. Ask us if you want meals added; we will tell you the extra cost before you book.</p>' . $team),
		$I('ziyarat', ['ziyarat', 'ziarat', 'ziyaraat', 'tour of makkah', 'madinah tour', 'historical places'],
			'<p>Ziyarat (visits to the historical places in Makkah and Madinah) is not part of the standard package. We can arrange it for you; our team will tell you the cost.</p>' . $team),
		$I('children', ['child', 'children', 'kids', 'baby', 'infant', 'bacha', 'bachay', 'bachon', 'bachon ka', 'bache'],
			'<p>' . $e($opt('calc_age_child', 'Child: 2 to 11 years.')) . ' ' . $e($opt('calc_age_infant', 'Infant: under 2 years.')) . '</p><p>At the moment children and infants are charged the same as adults for the room they stay in. If special child prices are announced, the calculator will show them.</p>', ['Package Calculator', 'Talk to a person']),
		$I('rooms', ['sharing', 'quad', 'triple', 'double', 'room type', 'room types', 'kamra', 'kamray', 'room sharing', 'family room', 'separate room', 'alag kamra'],
			'<p>Room types, prices per person:</p><ul><li><strong>Sharing:</strong> a bed in a room shared with other travellers, the lowest price</li><li><strong>Quad:</strong> four people in one room</li><li><strong>Triple:</strong> three people in one room</li><li><strong>Double:</strong> two people in one room, more privacy</li></ul><p>Your family can also mix room types in the calculator.</p>', ['Package Calculator', 'Package prices']),
		$I('flights', ['which airline', 'airline', 'saudia', 'flight from', 'departure city', 'karachi', 'islamabad', 'peshawar', 'multan', 'faisalabad', 'sialkot', 'from lahore', 'kis shehar', 'direct flight'],
			'<p>Our current packages fly ' . $e($airlines ? implode(', ', $airlines) : 'with the airline shown on each package') . ($routes ? ' (' . $e(implode(', ', $routes)) . ')' : '') . '.</p><p>Travelling from another city? Tell us your city and we will check flights and the price difference.</p>' . $team),
		$I('dates', ['dates', 'departure', 'departure date', 'kab jana', 'rawangi', 'ravangi', 'wapsi', 'return date', 'kitne din', 'how many days', 'duration', 'nights'],
			($dates ? '<p>Current package dates:</p><ul>' . implode('', $dates) . '</ul>' : '<p>Please message us for the next departure dates.</p>') . '<p>Each package page shows the nights in Makkah and Madinah. Other dates can be arranged on request.</p>', ['Umrah packages', 'Talk to a person']),
		$I('visa-time', ['visa time', 'visa kitne din', 'how long visa', 'visa processing', 'visa kab', 'visa milega', 'umrah visa time', 'visa days'],
			'<p>The Umrah visa is included in our packages. Processing time depends on the Saudi system at the time, so please book early, especially for Ramadan.</p>' . $team, ['Umrah visa documents', 'Talk to a person']),
		$I('passport', ['passport', 'cnic', 'id card', 'nicop', 'photo', 'pictures', 'documents required', 'kaghzat', 'kagzat', 'documents chahiye'],
			'<p>For Umrah we usually need a valid passport and a recent photo. Our team sends you the exact checklist for your visa type, and checks your documents before submitting.</p>' . $team, ['Umrah visa documents', 'Talk to a person']),
		$I('women', ['mahram', 'woman alone', 'women alone', 'ladies', 'female', 'aurat', 'khawateen', 'akeli', 'without mahram'],
			'<p>Rules for women travelling for Umrah are set by the Saudi authorities and can change. Tell us who is travelling and our team will explain the current rules for your group.</p>' . $team),
		$I('elderly', ['elderly', 'old age', 'wheelchair', 'senior', 'buzurg', 'walk nahi', 'disabled', 'patient', 'sick'],
			'<p>Travelling with elderly parents or someone who finds walking hard? Choose a hotel close to the Haram (each package shows the distance) and tell us in advance so we can help with a wheelchair and suitable rooms.</p>' . $team, ['Hotel distances', 'Talk to a person']),
		$I('group', ['group', 'group booking', 'big family', 'large family', 'bulk', 'corporate', 'jamaat', 'sath log', 'zyada log'],
			'<p>We arrange Umrah for families and groups. For a group, send us the number of people, dates and preferred package; our team will share a quotation.</p>' . $team, ['Package Calculator', 'Talk to a person']),
		$I('insurance', ['insurance', 'medical', 'hospital', 'doctor', 'emergency'],
			'<p>Travel insurance is included in our current Umrah packages. In an emergency during the trip, contact our team and the hotel reception.</p>' . $team),
		$I('discount', ['discount', 'kam karo', 'kam kar do', 'koi discount', 'rate kam', 'offer', 'deal', 'concession'],
			($pk ? '<p>Our lowest current price is from <strong>' . $e(pq_calc_money(min(array_filter(array_column($pk, 'from'), 'is_int') ?: [0]))) . '</strong> per person (Sharing room). Choose Sharing or Quad rooms and a hotel with a shuttle service for the lowest cost.</p>' : '') . '<p>For any discount or special price, please talk to our team.</p>' . $team, ['Package prices', 'Talk to a person']),
		$I('hajj-price', ['hajj price', 'hajj package price', 'hajj cost', 'hajj kitne', 'hajj ka kharcha', 'hajj 2027 price'],
			'<p>Hajj prices depend on the official quota and rules announced each year. Register your interest and our team will share the confirmed packages and prices when they are released.</p>' . $team, ['Register interest', 'Talk to a person']),
		$I('ticket-change', ['date change', 'change date', 'reschedule', 'ticket change', 'tarikh badal', 'date badalni', 'ticket cancel', 'cancel ticket', 'refund ticket', 'no show'],
			'<p>Most airline tickets can be changed or refunded, but each fare has its own rules and fees. Send us your ticket number or booking name and our team will check what your fare allows before changing anything.</p>' . $team, ['Flights', 'Talk to a person']),
		$I('baggage', ['baggage', 'luggage', 'kg allowance', 'saman', 'samaan', 'bag allowance', 'zamzam', 'hand carry'],
			'<p>Baggage allowance depends on the airline and the fare. It is written on your ticket, and our team can confirm it before you fly. For Umrah flights, ask us about Zamzam allowance on your airline.</p>' . $team, ['Flights', 'Talk to a person']),
		$I('flight-quote', ['ticket price', 'ticket kitne', 'fare kitna', 'flight price', 'cheap flight', 'sasti ticket', 'lahore to', 'to london', 'to dubai', 'to jeddah', 'to manchester', 'to toronto', 'to new york', 'return ticket', 'one way'],
			'<p>Fares change every day, so we check them live for you. Send us:</p><ul><li>From and to (city)</li><li>Travel date, and return date if any</li><li>Number of adults, children and infants</li></ul><p>Our team replies with the best options we find. See ' . '<a href="' . esc_url(home_url('/international-flights/')) . '">international flights</a> and <a href="' . esc_url(home_url('/domestic-flights/')) . '">domestic flights</a>.</p>' . $team, ['Talk to a person']),
		$I('hotel', ['hotel booking', 'hotel book', 'only hotel', 'sirf hotel', 'hotel chahiye', 'hotel reservation', 'makkah hotel', 'madinah hotel', 'dubai hotel', 'room booking'],
			'<p>We book hotels on their own as well, in Makkah, Madinah, the UAE, Turkey and other countries. Tell us the city, dates, number of rooms and your budget, and our team will share options. More on <a href="' . esc_url(home_url('/hotel-reservations/')) . '">hotel reservations</a>.</p>' . $team, ['Hotel distances', 'Talk to a person']),
		$I('transport', ['transport', 'transfer', 'airport pickup', 'pick up', 'pickup', 'airport drop', 'gari chahiye', 'gaari chahiye', 'car hire', 'rent a car', 'bus booking', 'coaster', 'jeddah to makkah', 'makkah to madinah', 'haramain train'],
			'<p>We arrange airport pickups and transport between Jeddah, Makkah and Madinah, and car hire in Pakistan. Our Umrah packages include the transport listed on each package. See <a href="' . esc_url(home_url('/transportation/')) . '">transportation services</a>.</p>' . $team, ['Umrah packages', 'Talk to a person']),
		$I('tours', ['tour package', 'tours', 'holiday', 'honeymoon', 'family trip', 'hunza', 'skardu', 'naran', 'swat', 'murree', 'dubai tour', 'turkey tour', 'istanbul', 'baku', 'malaysia', 'thailand', 'sair', 'ghoomna'],
			'<p>We plan holidays in Pakistan (Hunza, Skardu, Swat and more) and abroad (Dubai, Turkey, Azerbaijan, Malaysia and others), for families, couples and groups. Tell us where, when and how many people, and we will suggest a plan with a price. See <a href="' . esc_url(home_url('/holiday-packages/')) . '">holiday packages</a>.</p>' . $team, ['Talk to a person']),
		$I('visit-visa', ['visit visa', 'tourist visa', 'dubai visa', 'uae visa', 'uk visa', 'schengen', 'turkey visa', 'baku visa', 'azerbaijan visa', 'malaysia visa', 'saudi visit visa', 'visa lagwana', 'visa chahiye'],
			'<p>We help with visit visas for the UAE, Turkey, Azerbaijan, Malaysia, Saudi Arabia, the UK, Schengen countries and others. Each country has its own documents and processing time. Tell us the country and your travel date, and we send you the exact checklist. The final decision is always made by the embassy. See <a href="' . esc_url(home_url('/visa-services/')) . '">visa services</a>.</p>' . $team, ['Talk to a person']),
		$I('hajj-register', ['hajj registration', 'hajj apply', 'hajj form', 'government hajj', 'private hajj', 'hajj scheme', 'hajj kab', 'hajj balloting', 'hajj quota'],
			'<p>Each year the Ministry of Religious Affairs announces the Hajj policy, the dates to apply and the private quota. Register your interest with us and we will contact you when the details are out, and explain the steps and documents. See <a href="' . esc_url(home_url('/hajj-packages/')) . '">Hajj packages</a>.</p>' . $team, ['Register interest', 'Talk to a person']),
		$I('prepare', ['ihram', 'ehram', 'what to pack', 'packing', 'kya le jayen', 'kya saath', 'tayyari', 'preparation', 'umrah guide', 'umrah tips', 'how to perform umrah', 'umrah ka tareeqa'],
			'<p>Before Umrah, pack light: Ihram for men, comfortable shoes, your medicines with a prescription, a small bag for the Haram, and copies of your passport and visa. Our <a href="' . esc_url(home_url('/blog/')) . '">travel guides</a> explain the steps of Umrah, and our team briefs every group before departure.</p>', ['Umrah packages', 'Talk to a person']),
		$I('money', ['riyal', 'currency', 'exchange', 'money change', 'kitne paise le', 'card chalega', 'atm card', 'dollars', 'pounds'],
			'<p>Saudi Arabia uses the Saudi riyal. Cards and ATMs work widely in Makkah and Madinah, but keep some cash for small shops. Exchange money only at licensed exchange companies or banks.</p>', ['Umrah packages', 'Talk to a person']),
		$I('sim', ['sim card', 'saudi sim', 'internet', 'mobile data', 'roaming', 'wifi'],
			'<p>You can buy a Saudi SIM at the airport with your passport, or turn on roaming with your Pakistani network before you leave. Most hotels also have Wi-Fi.</p>'),
		$I('overseas', ['from uk', 'from usa', 'from america', 'from dubai', 'from uae', 'from canada', 'overseas', 'abroad', 'bahar se', 'london se', 'nicop', 'british passport', 'foreign passport'],
			'<p>We help customers living in the UK, the USA, the UAE, Turkey and other countries. You can book from abroad on WhatsApp, and we arrange Umrah from your city or from Pakistan. Visa rules depend on your passport, so tell us which passport you hold.</p>' . $team, ['Umrah packages', 'Talk to a person']),
		$I('booking-status', ['my booking', 'booking status', 'ticket status', 'visa status', 'mera ticket', 'meri booking', 'visa aaya', 'visa lag gaya', 'e ticket', 'invoice', 'receipt'],
			'<p>Already booked with us? Use <strong>My bookings</strong> at the top of the website, or send us your name and travel date on ' . $wa . '. Our team will share your booking status, tickets and invoices.</p>', ['Talk to a person']),
		$I('complaint', ['complaint', 'shikayat', 'not happy', 'bad service', 'speak to manager'],
			'<p>We are sorry something went wrong. Please send us your name, booking details and what happened on ' . $wa . ' or call ' . $tel . '. A senior member of our team will look into it.</p>'),
		$I('jobs', ['job at', 'jobs', 'naukri', 'vacancy', 'career', 'hiring', 'send cv'],
			'<p>Thank you for your interest in working with us. Please send your CV to <a href="' . esc_url($c['email_href']) . '">' . $e($c['email']) . '</a>. We contact candidates when there is an opening.</p>'),
		$I('greeting', ['hello', 'salam', 'assalam', 'assalamualaikum', 'good morning'],
			'<p>Walaikum assalam! Welcome to Pak Qurtuba Travels. Ask me about Umrah packages and prices, dates, hotels, visas or how to book.</p>', ['Ramadan 2027 packages', 'Umrah 2026 packages', 'Package prices', 'Talk to a person']),
		$I('bye', ['bye', 'allah hafiz', 'khuda hafiz', 'ok thanks', 'theek hai'],
			'<p>Allah Hafiz! If you need anything else, we are on ' . $wa . '.</p>', ['Umrah packages']),
	];
}

add_action('wp_footer', function () {
	if (is_admin()) return;
	$intents = array_merge(pq_chat_package_intents(), pq_chat_common_intents());
	$seasons = array_values(array_unique(array_map(fn($p) => $p['season'] . ' packages', pq_calc_packages(true))));
	$json = wp_json_encode(['intents' => $intents, 'seasons' => $seasons], JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE);
	// Runs on DOMContentLoaded, after the deferred site.js; the chat is created later, on first open.
	echo '<script>document.addEventListener("DOMContentLoaded",function(){var c=window.PQ&&PQ.data&&PQ.data.chat;if(!c)return;var d=' . $json . ';'
		. 'c.intents.forEach(function(i){if(i.id==="umrah"||i.id==="ramadan"||i.id==="quote")i.chips=d.seasons.concat(["Package Calculator"]).concat(i.chips.filter(function(x){return x!=="Ramadan Umrah"})).slice(0,5);});'
		. 'var pr=d.intents.filter(function(i){return i.id==="package-prices"})[0];c.intents.forEach(function(i){if(i.id==="quote"&&pr){i.reply=pr.reply+i.reply;i.chips=pr.chips;}});'
		. 'var rs=d.intents.filter(function(i){return /^season-ramadan/.test(i.id)})[0];c.intents.forEach(function(i){if(i.id==="ramadan"&&rs){i.reply=rs.reply+i.reply;i.chips=rs.chips;}});'
		. 'c.greeting.chips=d.seasons.slice(0,2).concat(c.greeting.chips.filter(function(x){return x!=="Umrah packages"})).slice(0,6);'
		. 'd.intents.forEach(function(i){i.keywords=i.keywords.map(String)});Array.prototype.push.apply(c.intents,d.intents);});</script>' . "\n";
}, 20);


/**
 * Chat to CRM: when the CRM plugin is active, "Talk to a person" also offers a short call-back form
 * in the chat. It posts to the CRM (pqt-crm/v1/chat-lead) with the chat so far; the CRM makes the lead.
 */
add_action('wp_footer', function () {
	if (is_admin() || !function_exists('pqt_crm_safely')) return;
	$form = '<form class="chat-lead" novalidate><p class="chat-lead__title">Or leave your number and our team will call or WhatsApp you back:</p>'
		. '<label><span class="visually-hidden">Your name</span><input name="name" autocomplete="name" placeholder="Your name" maxlength="120"></label>'
		. '<label><span class="visually-hidden">Phone or WhatsApp number</span><input name="phone" type="tel" autocomplete="tel" inputmode="tel" placeholder="Phone or WhatsApp number" maxlength="40" required></label>'
		. '<label class="visually-hidden">Leave empty<input name="website" tabindex="-1" autocomplete="off"></label>'
		. '<label class="chat-lead__consent"><input type="checkbox" name="consent" value="1" checked> Pak Qurtuba Travels may contact me about this enquiry.</label>'
		. '<button type="submit" class="btn btn--gold btn--sm">Request a call back</button><p class="chat-lead__note" role="status"></p></form>';
	$cfg = wp_json_encode(['url' => rest_url('pqt-crm/v1/chat-lead'), 'form' => $form], JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE);
	?>
<script>document.addEventListener("DOMContentLoaded",function(){var c=window.PQ&&PQ.data&&PQ.data.chat;if(!c)return;var cfg=<?php echo $cfg; // phpcs:ignore ?>;
c.intents.forEach(function(i){if(i.id==="human"){i.reply='<p>Of course. You can reach our team directly:</p><p><a href="{whatsapp}" target="_blank" rel="noopener">WhatsApp us</a> or call <a href="{phone}">{phoneDisplay}</a>.</p>'+cfg.form;}});
c.intents.push({id:"callback",keywords:["call me","call back","callback","call me back","mujhe call","call karein","call kar do","rabta karein","contact me","number de raha","my number"],reply:"<p>Happy to arrange that.</p>"+cfg.form,chips:["Umrah packages"]});
document.addEventListener("submit",function(e){var f=e.target;if(!f.classList||!f.classList.contains("chat-lead"))return;e.preventDefault();var note=f.querySelector(".chat-lead__note"),btn=f.querySelector("button"),ph=f.phone.value.trim();
if(ph.replace(/\D/g,"").length<7){note.textContent="Please enter a phone or WhatsApp number.";f.phone.focus();return;}
var log=f.closest(".chat__log"),tr=[];if(log)log.querySelectorAll(".msg").forEach(function(m){if(m.classList.contains("msg--typing")||m.contains(f)||m.querySelector(".chat-lead"))return;var t=(m.innerText||"").trim();if(t)tr.push({w:m.classList.contains("msg--user")?"user":"bot",t:t.slice(0,1500)});});
btn.disabled=true;note.textContent="Sending…";
fetch(cfg.url,{method:"POST",headers:{"Content-Type":"application/json"},body:JSON.stringify({name:f.name.value.trim(),phone:ph,consent:f.consent.checked,website:f.website.value,page:location.href,transcript:tr.slice(-30)})})
.then(function(r){return r.json().then(function(j){return{ok:r.ok&&j.ok,j:j}})}).then(function(x){if(x.ok){f.innerHTML='<p class="chat-lead__done">Thank you. Our team will contact you during office hours (Monday to Saturday, 10:00 to 21:00). For anything urgent, message us on WhatsApp.</p>';}else{btn.disabled=false;note.textContent=(x.j&&x.j.message)||"Sorry, that did not work. Please message us on WhatsApp.";}})
.catch(function(){btn.disabled=false;note.textContent="Sorry, that did not work. Please message us on WhatsApp.";});});});</script>
	<?php
}, 21);

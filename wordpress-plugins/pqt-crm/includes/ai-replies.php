<?php
/**
 * The text of the free built-in assistant: package lists and details, laid out for WhatsApp.
 *
 * Every price, hotel and date comes from the website calculator (pq_calc_packages), so a change there is
 * what customers get. *Stars* make bold text on WhatsApp; other channels get them removed.
 *
 * @package PqtCrm
 */

defined('ABSPATH') || exit;

/** Words used in the replies. */
function pqt_crm_reply_words($lang) {
	$w = [
		'en' => ['per' => 'Prices are per person, in PKR', 'from' => 'from', 'haram' => '%s from Haram', 'nabawi' => '%s from Masjid Nabawi', 'shuttle' => 'with shuttle', 'travel' => 'Travel', 'depart' => 'Departures', 'inc' => 'Included', 'more' => 'Full details', 'pick' => 'Reply with a package name to see all its room prices.', 'note' => 'Our team confirms the final price and availability before you book.',
			'got' => 'Your enquiry', 'service' => 'Service', 'pax' => 'Travellers', 'when' => 'When', 'city' => 'From', 'head' => 'Our current packages'],
		'roman_ur' => ['per' => 'Rates fi kas hain, PKR mein', 'from' => 'shuru', 'haram' => 'Haram se %s', 'nabawi' => 'Masjid Nabawi se %s', 'shuttle' => 'shuttle ke saath', 'travel' => 'Safar', 'depart' => 'Rawangi', 'inc' => 'Package mein shamil', 'more' => 'Mukammal tafseel', 'pick' => 'Kisi bhi package ka naam likh dein, us ke tamam rooms ke rates mil jayenge.', 'note' => 'Booking se pehle final price aur availability hamari team confirm karegi.',
			'got' => 'Aap ki enquiry', 'service' => 'Service', 'pax' => 'Musafir', 'when' => 'Kab', 'city' => 'Shehar', 'head' => 'Hamare mojooda packages'],
		'ur' => ['per' => 'قیمتیں فی کس، پاکستانی روپے میں', 'from' => 'شروع', 'haram' => 'حرم سے %s', 'nabawi' => 'مسجد نبوی سے %s', 'shuttle' => 'شٹل کے ساتھ', 'travel' => 'سفر', 'depart' => 'روانگی', 'inc' => 'پیکج میں شامل', 'more' => 'مکمل تفصیل', 'pick' => 'کسی بھی پیکج کا نام لکھ دیں، اس کے تمام کمروں کی قیمتیں مل جائیں گی۔', 'note' => 'بکنگ سے پہلے حتمی قیمت اور دستیابی ہماری ٹیم بتائے گی۔',
			'got' => 'آپ کی انکوائری', 'service' => 'سروس', 'pax' => 'مسافر', 'when' => 'کب', 'city' => 'شہر', 'head' => 'ہمارے موجودہ پیکجز'],
	];
	return $w[$lang] ?? $w['en'];
}

/** Packages with at least one available room. */
function pqt_crm_reply_all() {
	if (!function_exists('pq_calc_packages')) return [];
	return array_filter(pq_calc_packages(true), fn($p) => (bool) array_filter($p['rooms'], fn($r) => $r['available']));
}

/** The one package this message names ("gold", "package 3"), or null. */
function pqt_crm_reply_named($text, $service = '') {
	$end = '';
	if (preg_match('/\b(value|gold|diamond|platinum)\b/i', $text, $m)) $end = strtolower($m[1]);
	elseif (preg_match('/\bpackage\s*(?:no\.?|number|#)?\s*(\d{1,2})\b(?!\s*(?:log|adult|person|people|pax|afrad|bande|passenger|din|day|night))/i', $text, $m)) $end = 'package ' . (int) $m[1];
	if ($end === '') return null;
	$hits = array_filter(pqt_crm_reply_all(), fn($p) => substr(strtolower($p['title']), -strlen($end) - 1) === ' ' . $end);
	if (count($hits) > 1) { // the same name in two seasons: only when the customer's season decides it
		$ram = $service === 'ramadan_umrah' || preg_match('/rama[dz]an|ramzan/i', $text);
		$hits = array_filter($hits, fn($p) => (stripos($p['season'], 'ramadan') !== false) === (bool) $ram);
	}
	return count($hits) === 1 ? reset($hits) : null;
}

/** Packages that fit what the customer asked for. Services without calculator prices give none. */
function pqt_crm_reply_matching($text, $service) {
	if (!in_array($service, ['', 'umrah', 'ramadan_umrah'], true)) return [];
	$ram = fn($p) => stripos($p['season'], 'ramadan') !== false;
	$all = pqt_crm_reply_all();
	if ($service === 'ramadan_umrah' || preg_match('/rama[dz]an|ramzan|رمضان/iu', $text)) return array_filter($all, $ram);
	if (preg_match('/\bjan(uary)?\b|جنوری/iu', $text)) return array_filter($all, fn($p) => !$ram($p));
	return $all;
}

function pqt_crm_reply_hotel(array $h, array $w, $city = 'haram') {
	$x = array_filter([$h['distance'] !== '' ? sprintf($w[$city], str_replace(' meters', 'm', $h['distance'])) : '', $h['shuttle'] ? $w['shuttle'] : '']);
	return $h['hotel'] . ($x ? ' (' . implode(', ', $x) . ')' : '');
}

/** "22 February 2027 to 14 March 2027", or the list of departures when a package has several. */
function pqt_crm_reply_dates(array $p, array $w) {
	$air = trim($p['airline'] . ($p['out']['route'] !== '' ? ', ' . $p['out']['route'] : ''), ', ');
	if (preg_match('/Departures ([^.]+?),? returning/i', $p['summary'], $m)) return '✈️ ' . $w['depart'] . ': ' . $m[1] . ($air !== '' ? "\n" . $air : '');
	if ($p['out']['date'] === '') return $air !== '' ? '✈️ ' . $air : '';
	return '✈️ ' . $w['travel'] . ': ' . $p['out']['date'] . ($p['ret']['date'] !== '' ? ' - ' . $p['ret']['date'] : '') . ($air !== '' ? "\n" . $air : '');
}

function pqt_crm_reply_rooms(array $p, $sep) {
	$names = function_exists('pq_calc_rooms') ? pq_calc_rooms() : [];
	$r = [];
	foreach ($p['rooms'] as $code => $x) if ($x['available']) $r[] = ($names[$code]['label'] ?? ucfirst($code)) . ' ' . number_format((float) $x['price']);
	return implode($sep, $r);
}

/** One package in full. */
function pqt_crm_reply_detail(array $p, $lang) {
	$w = pqt_crm_reply_words($lang);
	return implode("\n\n", array_filter([
		'*' . $p['title'] . '*',
		'🕋 Makkah: ' . pqt_crm_reply_hotel($p['makkah'], $w) . "\n🕌 Madinah: " . pqt_crm_reply_hotel($p['madinah'], $w, 'nabawi'),
		'*' . $w['per'] . "*\n• " . pqt_crm_reply_rooms($p, "\n• "),
		pqt_crm_reply_dates($p, $w),
		$p['inclusions'] ? '*' . $w['inc'] . "*\n✅ " . implode("\n✅ ", $p['inclusions']) : '',
		$p['url'] !== '' ? $w['more'] . ': ' . $p['url'] : '',
		$w['note'],
	]));
}

/** A list of packages. Up to four get hotels and all room prices, more get one short entry each. */
function pqt_crm_reply_list(array $pkgs, $lang) {
	$w = pqt_crm_reply_words($lang);
	$groups = pq_calc_by_season($pkgs);
	$full = count($pkgs) <= 4;
	$out = [];
	foreach ($groups as $g) {
		$first = reset($g['packages']);
		$out[] = '*' . $g['title'] . "*\n" . pqt_crm_reply_dates($first, $w) . ($out ? '' : "\n" . $w['per']);
		$items = [];
		foreach ($g['packages'] as $p) {
			$name = trim(str_ireplace($g['season'], '', $p['title'])) ?: $p['title'];
			if ($full) $items[] = '*' . $name . "*\n🕋 " . pqt_crm_reply_hotel($p['makkah'], $w) . "\n🕌 " . pqt_crm_reply_hotel($p['madinah'], $w, 'nabawi') . "\n" . implode("\n", array_map(fn($x) => implode(' | ', $x), array_chunk(explode('|', pqt_crm_reply_rooms($p, '|')), 2)));
			else {
				$from = min(array_column(array_filter($p['rooms'], fn($r) => $r['available']), 'price'));
				$items[] = '*' . $name . '*: ' . ($lang === 'en' ? $w['from'] . ' ' . number_format($from) : number_format($from) . ' ' . $w['from']) . "\n" . $p['makkah']['hotel'] . ' + ' . $p['madinah']['hotel'];
			}
		}
		$out[] = implode("\n\n", $items);
	}
	$inc = reset($pkgs)['inclusions'];
	$same = count(array_unique(array_map(fn($p) => implode('|', $p['inclusions']), $pkgs))) === 1;
	if ($full && $same && $inc) $out[] = '*' . $w['inc'] . "*\n✅ " . implode("\n✅ ", $inc);
	if (!$full) $out[] = $w['pick'];
	$out[] = $w['note'];
	return implode("\n\n", $out);
}

/** What we know so far, shown when nothing is missing. */
function pqt_crm_reply_recap(array $have, $lang) {
	$w = pqt_crm_reply_words($lang);
	$l = ['*' . $w['got'] . '*'];
	if (!empty($have['service'])) $l[] = '• ' . $w['service'] . ': ' . pqt_crm_label(pqt_crm_services(), $have['service']);
	if (!empty($have['pax_adults'])) $l[] = '• ' . $w['pax'] . ': ' . (int) $have['pax_adults'];
	if (!empty($have['travel_when'])) $l[] = '• ' . $w['when'] . ': ' . $have['travel_when'];
	if (!empty($have['departure_city'])) $l[] = '• ' . $w['city'] . ': ' . $have['departure_city'];
	return implode("\n", $l);
}

/** Package part of a reply, or ''. $ask = the customer asked about prices or packages, or just arrived. */
function pqt_crm_reply_packages($text, $service, $lang, $ask) {
	$one = pqt_crm_reply_named($text, $service);
	if ($one) return pqt_crm_reply_detail($one, $lang);
	$list = $ask ? pqt_crm_reply_matching($text, $service) : [];
	return $list ? pqt_crm_reply_list($list, $lang) : '';
}

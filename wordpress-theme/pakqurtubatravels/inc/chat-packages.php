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

	// General price questions, also in Roman Urdu.
	$seasons = array_map(fn($g) => $g['season'] . ' packages', pq_calc_by_season($all));
	$out[] = [
		'id' => 'package-prices',
		'keywords' => ['package price', 'package prices', 'umrah price', 'umrah prices', 'umrah package price', 'umrah rate', 'umrah rates', 'kitna kharcha', 'kitne ka', 'qeemat', 'kimat', 'price kya', 'rate kya', 'price please', 'packages'],
		'reply' => '<p>Our current Umrah packages, per person:</p><ul>' . implode('', array_map(fn($g) => '<li><strong>' . $e($g['title']) . '</strong>' . (($m = min(array_filter(array_column($g['packages'], 'from'), 'is_int') ?: [0])) ? ' from ' . $e(pq_calc_money($m)) : '') . '</li>', pq_calc_by_season($all))) . '</ul><p>Which one would you like to see? You can also ' . $link($calc, 'calculate the total for your family') . '.</p>',
		'chips' => array_merge($seasons, ['Package Calculator']),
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

add_action('wp_footer', function () {
	if (is_admin()) return;
	$intents = pq_chat_package_intents();
	if (!$intents) return;
	$seasons = array_values(array_unique(array_map(fn($p) => $p['season'] . ' packages', pq_calc_packages(true))));
	$json = wp_json_encode(['intents' => $intents, 'seasons' => $seasons], JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE);
	// Runs on DOMContentLoaded, after the deferred site.js; the chat is created later, on first open.
	echo '<script>document.addEventListener("DOMContentLoaded",function(){var c=window.PQ&&PQ.data&&PQ.data.chat;if(!c)return;var d=' . $json . ';'
		. 'c.intents.forEach(function(i){if(i.id==="umrah"||i.id==="ramadan"||i.id==="quote")i.chips=d.seasons.concat(["Package Calculator"]).concat(i.chips.filter(function(x){return x!=="Ramadan Umrah"})).slice(0,5);});'
		. 'var rs=d.intents.filter(function(i){return /^season-ramadan/.test(i.id)})[0];c.intents.forEach(function(i){if(i.id==="ramadan"&&rs){i.reply=rs.reply+i.reply;i.chips=rs.chips;}});'
		. 'c.greeting.chips=d.seasons.slice(0,2).concat(c.greeting.chips.filter(function(x){return x!=="Umrah packages"})).slice(0,6);'
		. 'd.intents.forEach(function(i){i.keywords=i.keywords.map(String)});Array.prototype.push.apply(c.intents,d.intents);});</script>' . "\n";
}, 20);

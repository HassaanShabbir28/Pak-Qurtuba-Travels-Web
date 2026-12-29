<?php
/**
 * Seeds the Umrah 2026 packages (poster with 6 packages, Saudia departures 18-22 January 2027):
 * poster image, six package pages, calculator rows (package, prices, child rules), package seasons,
 * and adds the poster to the homepage popup carousel after the Ramadan 2027 poster.
 *
 * Safe to run again: rows are added only when their code is missing, so prices changed by the
 * office are never overwritten. Ramadan 2027 data is not touched.
 *
 * Run: wp eval-file seed-umrah-2026.php <folder with the WebP poster>
 */

defined('ABSPATH') || exit;
$media_dir = rtrim($args[0] ?? __DIR__ . '/media/umrah-2026', '/');
$log = fn($m) => print($m . "\n");

require_once ABSPATH . 'wp-admin/includes/file.php';
require_once ABSPATH . 'wp-admin/includes/image.php';
require_once ABSPATH . 'wp-admin/includes/media.php';

/* 1. Field group (adds "Package seasons"). */
$json = json_decode(file_get_contents(get_template_directory() . '/acf-json/group_pq_calculator.json'), true);
$existing = acf_get_field_group('group_pq_calculator');
if ($existing) $json['ID'] = $existing['ID'];
acf_import_field_group($json);
$log('field group updated');

/* 2. Poster. */
$file = 'umrah-packages-2026-january-departures.webp';
$found = get_posts(['post_type' => 'attachment', 'meta_key' => '_pq_source', 'meta_value' => 'umrah-2026/' . $file, 'numberposts' => 1, 'fields' => 'ids']);
if ($found) {
	$poster = $found[0];
} else {
	$tmp = wp_tempnam($file);
	copy("$media_dir/$file", $tmp);
	$poster = media_handle_sideload(['name' => $file, 'tmp_name' => $tmp], 0, 'umrah-packages-2026-january-departures');
	if (is_wp_error($poster)) { $log('image error: ' . $poster->get_error_message()); return; }
	update_post_meta($poster, '_wp_attachment_image_alt', 'Pak Qurtuba Travels Umrah packages 2026 poster: six packages from PKR 282,000 per person, Saudia departures from Lahore 18 to 22 January');
	update_post_meta($poster, '_pq_source', 'umrah-2026/' . $file);
	wp_update_post(['ID' => $poster, 'post_name' => 'umrah-packages-2026-january-departures-poster']);
	$log("image #$poster");
}

/* 3. Packages: [key, title, slug, makkah, m.dist, m.shuttle, madinah, d.dist, d.shuttle, prices S/Q/T/D, out, ret, summary] */
$P = [
	['1', 'Umrah 2026 Package 1', 'umrah-2026-hiba-hijrah-jood-al-marjan', 'Hiba Hijrah 6', '', 1, 'Jood Al Marjan', '', 1, [282000, 292000, 306000, 332000],
		'Our lowest January price. Hiba Hijrah 6 in Makkah and Jood Al Marjan in Madinah, both with a shuttle service to the Haram.'],
	['2', 'Umrah 2026 Package 2', 'umrah-2026-qila-ajyad-marina-zahbi', 'Qila Ajyad / Diyar Mather', '1200 meters', 0, 'Marina Zahbi', '800 meters', 0, [296000, 308000, 325000, 361000],
		'Qila Ajyad or Diyar Mather in Makkah about 1200 meters from the Haram, and Marina Zahbi in Madinah about 800 meters from Masjid an Nabawi.'],
	['3', 'Umrah 2026 Package 3', 'umrah-2026-shaza-wassam-nida-taiba', 'Shaza Wassam 3/4 (Shahrah Ajyad side)', '650 meters', 0, 'Nida Taiba / Shams Al Madina', '600 meters', 0, [312000, 328000, 355000, 403000],
		'Shaza Wassam on the Ajyad side in Makkah about 650 meters from the Haram, and Nida Taiba or Shams Al Madina about 600 meters from Masjid an Nabawi.'],
	['4', 'Umrah 2026 Package 4', 'umrah-2026-fawad-nassa-rua-al-khair', 'Fawad Nassa', '600 meters', 0, 'Rua Al Khair / Burj Mukhtara (Bab Al Salam side)', '350 meters', 0, [354000, 377000, 417000, 498000],
		'Fawad Nassa in Makkah about 600 meters from the Haram, and Rua Al Khair or Burj Mukhtara on the Bab Al Salam side, about 350 meters from Masjid an Nabawi.'],
	['5', 'Umrah 2026 Package 5', 'umrah-2026-badar-al-massa-rua-al-khair', 'Badar Al Massa (Ibrahim Khalil Road)', '600 meters', 0, 'Rua Al Khair / Burj Mukhtara (Bab Al Salam side)', '350 meters', 0, [365000, 393000, 438000, 531000],
		'Badar Al Massa on Ibrahim Khalil Road about 600 meters from the Haram, and Rua Al Khair or Burj Mukhtara about 350 meters from Masjid an Nabawi.'],
	['6', 'Umrah 2026 Package 6', 'umrah-2026-badar-al-massa-rua-luxury', 'Badar Al Massa (Ibrahim Khalil Road)', '600 meters', 0, 'Rua Luxury (Markazia)', '50 meters', 0, [390000, 424000, 481000, 594000],
		'Our closest Madinah hotel this season. Badar Al Massa in Makkah about 600 meters from the Haram, and Rua Luxury in the Markazia area, 50 meters from Masjid an Nabawi.'],
];

$hero = 0;
$premium = get_page_by_path('premium-umrah', OBJECT, 'package');
if ($premium) $hero = (int) get_field('hero_image', $premium->ID) ?: (int) get_post_thumbnail_id($premium->ID);
if (!term_exists('umrah', 'package_type')) wp_insert_term('Umrah', 'package_type', ['slug' => 'umrah']);

$short = ['1' => 'Hiba Hijrah 6 & Jood Al Marjan', '2' => 'Qila Ajyad & Marina Zahbi', '3' => 'Shaza Wassam & Nida Taiba', '4' => 'Fawad Nassa & Rua Al Khair', '5' => 'Badar Al Massa & Rua Al Khair', '6' => 'Badar Al Massa & Rua Luxury'];
$ids = [];
foreach ($P as $i => [$k, $title, $slug, $mh, $md, $ms, $dh, $dd, $ds, $pr, $sum]) {
	$p = get_posts(['post_type' => 'package', 'name' => $slug, 'post_status' => 'any', 'numberposts' => 1]);
	$full = $title . ': ' . $short[$k];
	$id = $p ? $p[0]->ID : wp_insert_post(['post_type' => 'package', 'post_status' => 'publish', 'post_title' => $full, 'post_name' => $slug, 'menu_order' => 20 + $i]);
	if ($p && $p[0]->post_title !== $full) wp_update_post(['ID' => $id, 'post_title' => $full]);
	wp_set_object_terms($id, 'umrah', 'package_type');
	if ($hero) { set_post_thumbnail($id, $hero); update_field('hero_image', $hero, $id); }
	$t = $full;
	update_post_meta($id, '_pq_crumbs', wp_slash(wp_json_encode([['Home', '/'], ['Umrah packages', '/umrah-packages/'], [$t, null]])));
	update_post_meta($id, '_pq_body_class', 'has-overlay-header page-package');
	$seo_t = "Umrah Package 2026 No. $k from PKR " . number_format($pr[0]) . ' | Pak Qurtuba';
	$seo_d = "Umrah 2026 package $k: " . strtok($mh, '(') . 'in Makkah and ' . strtok($dh, '(') . 'in Madinah. Saudia from Lahore, 18 to 22 January, 21 days, from PKR ' . number_format($pr[0]) . '.';
	$seo_d = preg_replace('/\s+/', ' ', $seo_d);
	if (mb_strlen($seo_d) < 140) $seo_d = rtrim($seo_d, '.') . ' per person.';
	update_post_meta($id, '_yoast_wpseo_title', $seo_t);
	update_post_meta($id, '_yoast_wpseo_metadesc', $seo_d);
	update_post_meta($id, '_yoast_wpseo_opengraph-image-id', $poster);
	$ids[$k] = $id;
	$log(sprintf('package %s #%d "%s" seo title %d desc %d', $slug, $id, $t, mb_strlen($seo_t), mb_strlen($seo_d)));
}

/* 4. Calculator rows. */
$S = PQ_CALC_ID;
$set = fn($name, $v) => update_field('field_pqc_' . $name, $v, $S);
$inc = "Return flights with Saudia from Lahore\nUmrah visa\nHotel stay in Makkah (12 nights) and Madinah (8 nights)\nTransport\nTravel insurance";
$terms = implode("\n", [
	'Prices are per person in Pakistani Rupees and are confirmed by our team before booking.',
	'Packages are priced in Saudi Riyals, so a change in the exchange rate can change the final price.',
	'Any new tax from the Government of Pakistan or the Government of Saudi Arabia is added to the package price.',
	'The flight schedule can change. If the air fare goes up, the difference is charged per ticket.',
	'Hotels marked with two names: our team confirms which of the two hotels you stay in when you book.',
]);
$flights = 'Saudia from Lahore. Departures 18, 19, 21 and 22 January 2027, returning 7, 8, 10 and 11 February 2027 (21 days). Our team confirms your flight date.';

$packages = (array) get_field('calc_packages', $S);
$have = array_column($packages, 'code');
foreach ($P as [$k, $title, , $mh, $md, $ms, $dh, $dd, $ds, , $sum]) {
	$code = 'umrah-2026-' . $k;
	if (in_array($code, $have, true)) continue;
	$packages[] = [
		'title' => $title, 'code' => $code, 'season' => 'Umrah 2026', 'status' => 'active', 'in_calculator' => 1,
		'valid_from' => '', 'valid_to' => '20270122', 'package_page' => $ids[$k], 'summary' => $sum . ' ' . $flights,
		'poster' => $poster, 'poster_outdated' => 0,
		'makkah_hotel' => $mh, 'makkah_distance' => $md, 'makkah_shuttle' => $ms,
		'madinah_hotel' => $dh, 'madinah_distance' => $dd, 'madinah_shuttle' => $ds,
		'airline' => 'Saudia', 'out_route' => 'Lahore to Jeddah', 'out_date' => '20270118', 'ret_route' => 'Jeddah to Lahore', 'ret_date' => '20270207',
		'inclusions' => $inc, 'exclusions' => '', 'terms' => $terms,
	];
}
$set('calc_packages', $packages);

$prices = (array) get_field('calc_prices', $S);
$have = array_column($prices, 'package');
foreach ($P as [$k, , , , , , , , , $pr]) {
	$code = 'umrah-2026-' . $k;
	if (in_array($code, $have, true)) continue;
	$prices[] = ['package' => $code, 'sharing' => $pr[0], 'quad' => $pr[1], 'triple' => $pr[2], 'double' => $pr[3], 'sold_out' => []];
}
$set('calc_prices', $prices);

$kids = (array) get_field('calc_child_rules', $S);
$have = array_column($kids, 'package');
foreach ($P as [$k]) {
	$code = 'umrah-2026-' . $k;
	if (in_array($code, $have, true)) continue;
	$kids[] = ['package' => $code, 'child_bed_mode' => 'adult', 'child_bed_price' => '', 'child_nobed_mode' => 'adult', 'child_nobed_price' => '', 'infant_mode' => 'adult', 'infant_price' => ''];
}
$set('calc_child_rules', $kids);

if (!get_field('calc_seasons', $S)) {
	$set('calc_seasons', [
		['season' => 'Ramadan 2027', 'anchor' => 'ramadan-2027', 'eyebrow' => (string) pq_calc('calc_list_eyebrow', 'Ramadan 2027'), 'title' => (string) pq_calc('calc_list_title', 'Ramadan Umrah packages 2027'), 'text' => (string) pq_calc('calc_list_text', '')],
		['season' => 'Umrah 2026', 'anchor' => 'umrah-2026', 'eyebrow' => 'Umrah 2026 · January 2027 departures', 'title' => 'Umrah packages 2026',
			'text' => 'Six 21 day packages with 12 nights in Makkah and 8 nights in Madinah. Saudia departures from Lahore on 18, 19, 21 and 22 January 2027.'],
	]);
	$log('seasons saved');
}
$log('calculator rows saved');

/* 5. Popup carousel: Ramadan poster first, then this one. */
$imgs = array_map('intval', (array) get_field('popup_images', 'option'));
if (!in_array((int) $poster, $imgs, true)) {
	$imgs[] = (int) $poster;
	update_field('field_pqpop_popup_images', $imgs, 'option');
	$log('popup images: ' . implode(',', $imgs));
}
// The popup now shows both posters, so its hidden title names both.
if (get_field('popup_title', 'option') === 'Ramadan Umrah Packages 2027') update_field('field_pqpop_popup_title', 'Umrah Packages 2026 and Ramadan Umrah 2027', 'option');
// Owner, 29 Dec 2026: Ramadan stays highlighted (Ramadan is coming), so the main button still opens the Ramadan packages.
$log('done');

<?php
/**
 * Seeds the Package Calculator: field groups, posters, the four Ramadan 2027 packages,
 * the calculator page, Theme Options values, the homepage popup and menu links.
 *
 * Safe to run again: existing items are updated, not duplicated. Prices are only written
 * when the price table is empty, so a re-run never overwrites prices changed by the office.
 *
 * Run: wp eval-file seed-calculator.php <folder with the WebP posters>
 */

defined('ABSPATH') || exit;
$media_dir = rtrim($args[0] ?? __DIR__ . '/media/ramadan-2027', '/');
$log = fn($m) => print($m . "\n");

require_once ABSPATH . 'wp-admin/includes/file.php';
require_once ABSPATH . 'wp-admin/includes/image.php';
require_once ABSPATH . 'wp-admin/includes/media.php';
require_once ABSPATH . 'wp-admin/includes/nav-menu.php';

/* 1. Field groups into the database so they show under ACF > Field Groups. */
foreach (['group_pq_calculator', 'group_pq_theme_options'] as $g) {
	$json = json_decode(file_get_contents(get_template_directory() . "/acf-json/$g.json"), true);
	$existing = acf_get_field_group($g);
	if ($existing) $json['ID'] = $existing['ID'];
	acf_import_field_group($json);
	$log("field group: $g");
}

/* 2. Posters. */
$posters = [
	'all'     => ['ramadan-umrah-packages-2027-all.webp', 'Pak Qurtuba Travels Ramadan Umrah packages 2027 poster with Value, Gold, Diamond and Platinum prices'],
	'value'   => ['ramadan-umrah-2027-value.webp', 'Ramadan Umrah 2027 Value package poster: Hibah Hijra 6 and Jood Al Marjan, from PKR 305,000'],
	'gold'    => ['ramadan-umrah-2027-gold.webp', 'Ramadan Umrah 2027 Gold package poster: Shaza Wassam and Ajial 2, from PKR 335,000'],
	'diamond' => ['ramadan-umrah-2027-diamond.webp', 'Ramadan Umrah 2027 Diamond package poster: Badar Al Massa and Rua Al Khair, from PKR 405,000'],
];
$img = [];
foreach ($posters as $k => [$file, $alt]) {
	$found = get_posts(['post_type' => 'attachment', 'meta_key' => '_pq_source', 'meta_value' => 'ramadan-2027/' . $file, 'numberposts' => 1, 'fields' => 'ids']);
	if ($found) { $img[$k] = $found[0]; continue; }
	$tmp = wp_tempnam($file);
	copy("$media_dir/$file", $tmp);
	$id = media_handle_sideload(['name' => $file, 'tmp_name' => $tmp], 0, preg_replace('/\.webp$/', '', $file));
	if (is_wp_error($id)) { $log('image error: ' . $id->get_error_message()); continue; }
	update_post_meta($id, '_wp_attachment_image_alt', $alt);
	update_post_meta($id, '_pq_source', 'ramadan-2027/' . $file);
	wp_update_post(['ID' => $id, 'post_name' => preg_replace('/\.webp$/', '', $file) . '-poster']);
	$img[$k] = $id;
	$log("image: $file #$id");
}

/* 3. Package pages. The hero photo is the one already used on the Premium Umrah page. */
$hero = 0;
$premium = get_page_by_path('premium-umrah', OBJECT, 'package');
if ($premium) $hero = (int) get_field('hero_image', $premium->ID) ?: (int) get_post_thumbnail_id($premium->ID);
if (!term_exists('ramadan', 'package_type')) wp_insert_term('Ramadan', 'package_type', ['slug' => 'ramadan']);

$pk = [
	'value' => ['Ramadan Umrah 2027 Value Package', 'ramadan-umrah-2027-value',
		'Ramadan Umrah 2027 Value Package | Pak Qurtuba Travels',
		'Ramadan Umrah 2027 Value package from PKR 305,000 per person. Saudia flights from Lahore, visa, Makkah and Madinah hotels with shuttle service and transport.'],
	'gold' => ['Ramadan Umrah 2027 Gold Package', 'ramadan-umrah-2027-gold',
		'Ramadan Umrah 2027 Gold Package | Pak Qurtuba Travels',
		'Ramadan Umrah 2027 Gold package from PKR 335,000 per person. Shaza Wassam Makkah, Ajial 2 Madinah, Saudia flights from Lahore, visa and bus transport.'],
	'diamond' => ['Ramadan Umrah 2027 Diamond Package', 'ramadan-umrah-2027-diamond',
		'Ramadan Umrah 2027 Diamond Package | Pak Qurtuba Travels',
		'Ramadan Umrah 2027 Diamond package from PKR 405,000 per person. Badar Al Massa 600m in Makkah, Rua Al Khair 300m in Madinah, flights, visa and transport.'],
	'platinum' => ['Ramadan Umrah 2027 Platinum Package', 'ramadan-umrah-2027-platinum',
		'Ramadan Umrah 2027 Platinum Package | Pak Qurtuba Travels',
		'Ramadan Umrah 2027 Platinum package. Areej Al Wafa 300m from the Haram, Rua Luxury 50m from Masjid an Nabawi, Saudia flights, visa and transport from Lahore.'],
];
$post_ids = [];
$i = 10;
foreach ($pk as $k => [$title, $slug, $seo_t, $seo_d]) {
	$p = get_posts(['post_type' => 'package', 'name' => $slug, 'post_status' => 'any', 'numberposts' => 1]);
	$id = $p ? $p[0]->ID : wp_insert_post(['post_type' => 'package', 'post_status' => 'publish', 'post_title' => $title, 'post_name' => $slug, 'menu_order' => $i++]);
	wp_set_object_terms($id, 'ramadan', 'package_type');
	if ($hero) { set_post_thumbnail($id, $hero); update_field('hero_image', $hero, $id); }
	update_post_meta($id, '_pq_crumbs', wp_slash(wp_json_encode([['Home', '/'], ['Umrah packages', '/umrah-packages/'], [$title, null]])));
	update_post_meta($id, '_pq_body_class', 'has-overlay-header page-package');
	update_post_meta($id, '_yoast_wpseo_title', $seo_t);
	update_post_meta($id, '_yoast_wpseo_metadesc', $seo_d);
	if (!empty($img[$k])) update_post_meta($id, '_yoast_wpseo_opengraph-image-id', $img[$k]);
	$post_ids[$k] = $id;
	$log(sprintf('package: %s #%d title %d desc %d', $slug, $id, mb_strlen($seo_t), mb_strlen($seo_d)));
}

/* 4. Calculator page. */
$calc = get_page_by_path('package-calculator');
$calc_id = $calc ? $calc->ID : wp_insert_post(['post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'Package Calculator', 'post_name' => 'package-calculator']);
update_post_meta($calc_id, '_wp_page_template', 'templates/page-package-calculator.php');
update_post_meta($calc_id, '_pq_body_class', 'has-overlay-header page-calculator');
update_post_meta($calc_id, '_pq_crumbs', wp_slash(wp_json_encode([['Home', '/'], ['Umrah packages', '/umrah-packages/'], ['Package Calculator', null]])));
$ct = 'Umrah Package Calculator: Estimate Your Cost | Pak Qurtuba';
$cd = 'Work out the cost of your Umrah package in seconds. Pick a package, add adults, children and infants, choose rooms and get a printable estimate in PKR.';
update_post_meta($calc_id, '_yoast_wpseo_title', $ct);
update_post_meta($calc_id, '_yoast_wpseo_metadesc', $cd);
if (!empty($img['all'])) update_post_meta($calc_id, '_yoast_wpseo_opengraph-image-id', $img['all']);
$log(sprintf('calculator page #%d title %d desc %d', $calc_id, mb_strlen($ct), mb_strlen($cd)));

/* 5. Calculator settings. */
$S = PQ_CALC_ID;
$set = fn($name, $v) => update_field('field_pqc_' . $name, $v, $S);
$common_inc = "Return flights with Saudia from Lahore\nUmrah visa\nHotel stay in Makkah and Madinah\nTransport by bus\nTravel insurance";
$common_terms = implode("\n", [
	'Packages are priced in Saudi Riyals.',
	'The full amount is paid at the time of booking. The company is not responsible for any loss caused by a late payment.',
	'Once booked, packages cannot be changed or refunded.',
	'Any new tax from the Government of Pakistan or the Government of Saudi Arabia is added to the package price without prior notice.',
	'The package includes the Umrah visa, accommodation, Umrah transport and insurance.',
	'The flight schedule can change. If the air fare goes up for any reason, the difference is charged per ticket.',
]);
$rows = [
	['value', 'Ramadan 2027 Value', 'Our most affordable Ramadan package. Hibah Hijra 6 in Makkah and Jood Al Marjan in Madinah, both with a shuttle service to the Haram.', 'Hibah Hijra 6', '', 1, 'Jood Al Marjan', '', 1, 'value'],
	['gold', 'Ramadan 2027 Gold', 'More comfort and a shorter walk. Shaza Wassam 3/4 in Makkah about 700 meters from the Haram, and Ajial 2 in Madinah about 650 meters away.', 'Shaza Wassam 3/4', '700 meters', 1, 'Ajial 2', '650 meters', 1, 'gold'],
	['diamond', 'Ramadan 2027 Diamond', 'Closer to the Haram for the busy last nights of Ramadan. Badar Al Massa in Makkah about 600 meters away, and Rua Al Khair in Madinah about 300 meters away.', 'Badar Al Massa', '600 meters', 0, 'Rua Al Khair', '300 meters', 0, 'diamond'],
	['platinum', 'Ramadan 2027 Platinum', 'Our closest hotels. Areej Al Wafa in Makkah about 300 meters from the Haram, and Rua Luxury in Madinah only 50 meters from Masjid an Nabawi.', 'Areej Al Wafa', '300 meters', 0, 'Rua Luxury', '50 meters', 0, 'all'],
];
$current = (array) get_field('calc_packages', $S);
foreach ($current as &$row) { $k = str_replace('ramadan-2027-', '', (string) ($row['code'] ?? '')); if (isset($post_ids[$k])) $row['package_page'] = $post_ids[$k]; }
unset($row);
$have = array_column($current, 'code');
$packages = $current;
foreach ($rows as [$k, $t, $sum, $mh, $md, $ms, $dh, $dd, $ds, $poster]) {
	$code = 'ramadan-2027-' . $k;
	if (in_array($code, $have, true)) continue;
	$packages[] = [
		'title' => $t, 'code' => $code, 'season' => 'Ramadan 2027', 'status' => 'active', 'in_calculator' => 1,
		'valid_from' => '', 'valid_to' => '20270314', 'package_page' => $post_ids[$k], 'summary' => $sum,
		'poster' => $img[$poster] ?? 0, 'poster_outdated' => 0,
		'makkah_hotel' => $mh, 'makkah_distance' => $md, 'makkah_shuttle' => $ms,
		'madinah_hotel' => $dh, 'madinah_distance' => $dd, 'madinah_shuttle' => $ds,
		'airline' => 'Saudia', 'out_route' => 'Lahore to Jeddah', 'out_date' => '20270222', 'ret_route' => 'Jeddah to Lahore', 'ret_date' => '20270314',
		'inclusions' => $common_inc, 'exclusions' => '', 'terms' => $common_terms,
	];
}
$set('calc_packages', $packages);

if (!get_field('calc_prices', $S)) {
	$set('calc_prices', [
		['package' => 'ramadan-2027-value', 'sharing' => 305000, 'quad' => 320000, 'triple' => 340000, 'double' => 385000, 'sold_out' => []],
		['package' => 'ramadan-2027-gold', 'sharing' => 335000, 'quad' => 370000, 'triple' => 395000, 'double' => 480000, 'sold_out' => []],
		['package' => 'ramadan-2027-diamond', 'sharing' => 405000, 'quad' => 440000, 'triple' => 500000, 'double' => 635000, 'sold_out' => []],
		['package' => 'ramadan-2027-platinum', 'sharing' => 340000, 'quad' => 480000, 'triple' => 565000, 'double' => 725000, 'sold_out' => []],
	]);
	$log('prices written');
}
if (!get_field('calc_child_rules', $S)) {
	// Owner, 28 Dec 2026: no child prices yet, so children and infants pay the adult rate for now.
	$set('calc_child_rules', array_map(fn($k) => ['package' => 'ramadan-2027-' . $k, 'child_bed_mode' => 'adult', 'child_bed_price' => '', 'child_nobed_mode' => 'adult', 'child_nobed_price' => '', 'infant_mode' => 'adult', 'infant_price' => ''], array_keys($pk)));
}
if (!get_field('calc_rooms', $S)) {
	$set('calc_rooms', [
		['code' => 'sharing', 'label' => 'Sharing', 'beds' => 0, 'explain' => 'A bed in a room shared with other travellers. The lowest price. Our team confirms who shares the room.'],
		['code' => 'quad', 'label' => 'Quad', 'beds' => 4, 'explain' => 'Four people share one room. A good choice for families of four.'],
		['code' => 'triple', 'label' => 'Triple', 'beds' => 3, 'explain' => 'Three people share one room.'],
		['code' => 'double', 'label' => 'Double', 'beds' => 2, 'explain' => 'Two people share one room. Suits couples who want more privacy.'],
	]);
}
if (!get_field('calc_faq', $S)) {
	$set('calc_faq', [
		['question' => 'Is the price per person?', 'answer' => 'Yes. Every price is per person in Pakistani Rupees. Two people in Double pay twice the Double price.'],
		['question' => 'What is Sharing accommodation?', 'answer' => 'You get a bed in a room shared with other travellers. It is the lowest price. Our team confirms the room sharing when you book.'],
		['question' => 'What are Quad, Triple and Double rooms?', 'answer' => 'Quad is four people in one room, Triple is three and Double is two. Fewer people in a room costs more per person.'],
		['question' => 'Can my family choose different room types?', 'answer' => 'Yes. In the calculator choose "Different room types". For example, parents can stay in Double and the rest of the family in Quad.'],
		['question' => 'How are children and infants charged?', 'answer' => 'For now children and infants are charged the same as adults for the room they stay in. If special child prices are announced, the calculator will show them.'],
		['question' => 'What is included in the package?', 'answer' => 'Return Saudia flights from Lahore, the Umrah visa, hotels in Makkah and Madinah, transport by bus and insurance.'],
		['question' => 'Which hotels and distances?', 'answer' => 'Each package lists its Makkah and Madinah hotel, the distance from the Haram where confirmed, and whether a shuttle service runs. See the comparison table on this page.'],
		['question' => 'Are the prices final?', 'answer' => 'No. The calculator gives an estimate. Packages are priced in Saudi Riyals, so exchange rates, new government taxes or air fare changes can change the final price. Our team confirms the final price before you pay.'],
		['question' => 'How do I confirm my booking?', 'answer' => 'Send your estimate to us on WhatsApp or call our office. We check availability and confirm the final price. The full amount is paid at the time of booking.'],
		['question' => 'What if prices or availability change?', 'answer' => 'We tell you before you book. Once a package is booked it cannot be changed or refunded, so please check the details with our team first.'],
	]);
}
foreach ([
	'calc_enabled' => 1, 'calc_page' => $calc_id, 'calc_mode_same' => 1, 'calc_mode_mixed' => 1,
	'calc_cat_child_bed' => 1, 'calc_cat_child_nobed' => 1, 'calc_cat_infant' => 1,
	'calc_print_enabled' => 1, 'calc_wa_enabled' => 1, 'calc_home_show' => 1, 'calc_pkg_show' => 1, 'calc_list_show' => 1,
] as $k => $v) if (get_field($k, $S) === null) $set($k, $v);
// Text fields: write the defaults once so the office sees and can edit them.
$group = json_decode(file_get_contents(get_template_directory() . '/acf-json/group_pq_calculator.json'), true);
foreach ($group['fields'] as $f) {
	if (!in_array($f['type'], ['text', 'textarea', 'number', 'select'], true) || $f['name'] === '' || ($f['default_value'] ?? '') === '') continue;
	if (get_option($S . '_' . $f['name'], null) === null) $set($f['name'], $f['default_value']);
}
$log('calculator settings saved');

/* 6. Popup (Theme Options). Combined poster only: the single posters repeat the same prices. */
if (!empty($img['all']) && !get_field('popup_images', 'option')) {
	update_field('field_pqpop_popup_images', [$img['all']], 'option');
	update_field('field_pqpop_popup_enabled', 1, 'option');
	update_field('field_pqpop_popup_delay', 5, 'option');
	update_field('field_pqpop_popup_frequency', 'session', 'option');
	update_field('field_pqpop_popup_title', 'Ramadan Umrah Packages 2027', 'option');
	update_field('field_pqpop_popup_end', '2027-03-14 23:59:00', 'option');
	update_field('field_pqpop_popup_button', ['url' => '/umrah-packages/#ramadan-2027', 'title' => 'View Ramadan Packages', 'target' => ''], 'option');
	update_field('field_pqpop_popup_button_2', ['url' => '/package-calculator/', 'title' => 'Calculate Package Estimate', 'target' => ''], 'option');
	$log('popup saved');
}

/* 7. Menus: header, mobile and footer "Packages" column. */
$url = get_permalink($calc_id);
foreach (['primary' => 'Contact', 'drawer' => 'Contact', 'footer_packages' => ''] as $loc => $before) {
	$menu = get_nav_menu_locations()[$loc] ?? 0;
	if (!$menu) continue;
	$items = wp_get_nav_menu_items($menu);
	if (array_filter($items, fn($it) => untrailingslashit($it->url) === untrailingslashit($url))) continue;
	$order = count($items) + 1;
	foreach ($items as $it) if ($before && $it->title === $before && !$it->menu_item_parent) { $order = $it->menu_order; }
	if ($before) foreach ($items as $it) if ($it->menu_order >= $order) wp_update_nav_menu_item($menu, $it->ID, ['menu-item-object-id' => $it->object_id, 'menu-item-object' => $it->object, 'menu-item-type' => $it->type, 'menu-item-title' => $it->title, 'menu-item-url' => $it->url, 'menu-item-parent-id' => $it->menu_item_parent, 'menu-item-status' => 'publish', 'menu-item-position' => $it->menu_order + 1, 'menu-item-classes' => implode(' ', (array) $it->classes)]);
	wp_update_nav_menu_item($menu, 0, ['menu-item-object-id' => $calc_id, 'menu-item-object' => 'page', 'menu-item-type' => 'post_type', 'menu-item-title' => 'Package Calculator', 'menu-item-status' => 'publish', 'menu-item-position' => $order, 'menu-item-classes' => $loc === 'footer_packages' ? '' : 'nav-highlight']);
	$log("menu: $loc");
}
$log('done');

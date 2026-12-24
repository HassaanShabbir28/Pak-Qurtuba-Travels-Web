<?php
/**
 * Seeds the WordPress site with the static site's content.
 *
 * Usage: php tools/seed.php "E:/xampp/htdocs/pakqurtubatravels"
 *
 * Safe to run again: everything is matched by slug or by a "_pq_key" meta and updated in place.
 * Run "node tools/media.mjs" and "node tools/convert.mjs" first.
 */

if (PHP_SAPI !== 'cli') exit("CLI only\n");
$wp_root = rtrim($argv[1] ?? 'E:/xampp/htdocs/pakqurtubatravels', '/\\');
$_SERVER['HTTP_HOST'] = 'localhost';
$_SERVER['REQUEST_URI'] = '/';
$_SERVER['SERVER_NAME'] = 'localhost';
define('WP_ADMIN', false);
require $wp_root . '/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/image.php';
require_once ABSPATH . 'wp-admin/includes/file.php';
require_once ABSPATH . 'wp-admin/includes/media.php';
require_once ABSPATH . 'wp-admin/includes/post.php';
require_once ABSPATH . 'wp-admin/includes/nav-menu.php';

$admins = get_users(['role' => 'administrator', 'number' => 1]);
wp_set_current_user($admins ? $admins[0]->ID : 1);

function say($m) { echo $m . "\n"; }

/* ---------- theme ---------- */
require_once ABSPATH . 'wp-admin/includes/plugin.php';
foreach (['advanced-custom-fields-pro/acf.php', 'contact-form-7/wp-contact-form-7.php', 'svg-support/svg-support.php', 'classic-editor/classic-editor.php', 'wordpress-seo/wp-seo.php', 'wp-super-cache/wp-cache.php', 'wp-mail-smtp/wp_mail_smtp.php'] as $pl) if (file_exists(WP_PLUGIN_DIR . '/' . $pl) && !is_plugin_active($pl)) activate_plugin($pl);
if (get_stylesheet() !== 'pakqurtubatravels') {
	switch_theme('pakqurtubatravels');
	exit("Theme activated. Run the seeder again so the theme's post types load.\n");
}
foreach (['ACF' => 'ACF Pro', 'WPCF7' => 'Contact Form 7'] as $class => $label) {
	if (!class_exists($class)) exit("$label is not active.\n");
}

$HERE = __DIR__;
$THEME = get_template_directory();
$data = json_decode(file_get_contents($HERE . '/data/pages.json'), true);
$site = json_decode(file_get_contents(dirname($HERE, 2) . '/static-frontend/src/data/site.json'), true);
$manifest = json_decode(file_get_contents($THEME . '/assets/img/manifest.json'), true);
$media_names = [];
preg_match_all("~'([a-z-]+/[a-z-]+)': '([a-z0-9-]+)'~", file_get_contents($HERE . '/media.mjs'), $mm, PREG_SET_ORDER);
foreach ($mm as $m) $media_names[$m[1]] = $m[2];

/* ---------- settings ---------- */
update_option('permalink_structure', '/%postname%/');
update_option('blogname', 'Pak Qurtuba Travels');
update_option('blogdescription', 'Hajj, Umrah, flights, visas, hotels and holidays since 2002');
update_option('timezone_string', 'Asia/Karachi');
update_option('date_format', 'j F Y');
update_option('default_comment_status', 'closed');
update_option('default_ping_status', 'closed');
update_option('uploads_use_yearmonth_folders', 0);

/* ---------- images ---------- */
$IMG = [];
function pq_seed_image($key) {
	global $IMG, $manifest, $media_names, $HERE;
	if (isset($IMG[$key])) return $IMG[$key];
	$found = get_posts(['post_type' => 'attachment', 'post_status' => 'inherit', 'meta_key' => '_pq_key', 'meta_value' => $key, 'numberposts' => 1, 'fields' => 'ids']);
	if ($found) return $IMG[$key] = $found[0];
	$name = $media_names[$key] ?? basename($key);
	$src = $HERE . '/media/' . $name . '.webp';
	if (!file_exists($src)) { say("  missing media $src"); return 0; }
	$tmp = wp_tempnam($name . '.webp');
	copy($src, $tmp);
	$id = media_handle_sideload(['name' => $name . '.webp', 'tmp_name' => $tmp], 0, ucwords(str_replace('-', ' ', $name)));
	if (is_wp_error($id)) { say('  upload failed ' . $id->get_error_message()); return 0; }
	update_post_meta($id, '_pq_key', $key);
	if (!empty($manifest[$key]['color'])) update_post_meta($id, '_pq_color', $manifest[$key]['color']);
	say("  uploaded $name.webp");
	return $IMG[$key] = $id;
}
/** First non empty alt text for each image. */
$alts = [];
$collect_alts = function ($v) use (&$collect_alts, &$alts) {
	if (!is_array($v)) return;
	if (isset($v['$image'])) { if (!empty($v['alt']) && empty($alts[$v['$image']])) $alts[$v['$image']] = $v['alt']; return; }
	foreach ($v as $x) $collect_alts($x);
};
$collect_alts($data);
say('Images');
foreach (array_keys($media_names) as $key) {
	$id = pq_seed_image($key);
	if ($id && !empty($alts[$key])) update_post_meta($id, '_wp_attachment_image_alt', $alts[$key]);
}

/* ---------- Contact Form 7 forms ---------- */
$FORMS = [];
function pq_seed_form($def) {
	global $FORMS;
	$existing = get_posts(['post_type' => 'wpcf7_contact_form', 'meta_key' => '_pq_key', 'meta_value' => $def['key'], 'numberposts' => 1, 'post_status' => 'any']);
	$form = $existing ? wpcf7_contact_form($existing[0]->ID) : WPCF7_ContactForm::get_template();
	$body = $def['body'];
	// mail body: one line per field, labelled as on the form
	preg_match_all('~<(input|select|textarea)\b[^>]*\bname="([^"]+)"[^>]*>~i', $body, $ins, PREG_SET_ORDER);
	$ids = [];
	$names = [];
	foreach ($ins as $in) {
		if (preg_match('~type="(hidden|submit|button)"~', $in[0])) continue;
		if (!in_array($in[2], $names, true)) $names[] = $in[2];
		if (preg_match('~\bid="([^"]+)"~', $in[0], $i)) $ids[$i[1]] = $in[2];
	}
	$labels = [];
	preg_match_all('~<label[^>]*\bfor="([^"]+)"[^>]*>(.*?)</label>~is', $body, $ls, PREG_SET_ORDER);
	foreach ($ls as $l) if (isset($ids[$l[1]]) && !isset($labels[$ids[$l[1]]])) $labels[$ids[$l[1]]] = trim(wp_strip_all_tags($l[2]));
	$lines = [];
	foreach ($names as $n) $lines[] = ($labels[$n] ?? ucwords(str_replace(['_', '-'], ' ', $n))) . ': [' . $n . ']';
	$mail = [
		'active' => true,
		'subject' => 'Website enquiry: ' . $def['title'],
		'sender' => 'Pak Qurtuba Travels <wordpress@' . preg_replace('/^www\./', '', (string) wp_parse_url(home_url(), PHP_URL_HOST)) . '>',
		'recipient' => 'pakqurtubatravels@gmail.com',
		'body' => "New enquiry from the website.\n\nForm: " . $def['title'] . "\nPage: [_url]\nReceived: [_date] [_time]\n\n" . implode("\n", $lines) . "\n\nThis enquiry is also saved under Leads in the dashboard.",
		'additional_headers' => in_array('email', $names, true) ? 'Reply-To: [email]' : '',
		'attachments' => '',
		'use_html' => false,
		'exclude_blank' => true,
	];
	$form->set_title($def['title']);
	$props = $form->get_properties();
	$props['form'] = $body;
	$props['mail'] = $mail;
	$props['mail_2'] = array_merge($props['mail_2'] ?? [], ['active' => false]);
	$props['messages'] = array_merge($props['messages'] ?? [], ['mail_sent_ok' => 'Thank you. Our team will reply during office hours.']);
	$form->set_properties($props);
	$id = $form->save();
	update_post_meta($id, '_pq_key', $def['key']);
	update_post_meta($id, '_pq_form_attrs', wp_slash(wp_json_encode($def['attrs'])));
	return $FORMS[$def['key']] = $id;
}
say('Forms');
foreach (array_merge($data['pages'], $data['packages']) as $pg) foreach ($pg['forms'] as $f) { pq_seed_form($f); say('  ' . $f['title']); }
// bookings popup form, from the static partial
$modal = file_get_contents(dirname($HERE, 2) . '/static-frontend/src/partials/account-modal.html');
preg_match('~<form\b([^>]*)>(.*?)</form>~s', $modal, $mf);
preg_match_all('~([a-z-]+)(?:="([^"]*)")?~', $mf[1], $ma, PREG_SET_ORDER);
// remove forms this seeder made earlier that are no longer used
foreach (get_posts(['post_type' => 'wpcf7_contact_form', 'numberposts' => -1, 'meta_key' => '_pq_key']) as $old) {
	$k = get_post_meta($old->ID, '_pq_key', true);
	if ($k !== 'bookings-popup' && !isset($FORMS[$k])) { wp_delete_post($old->ID, true); say("  removed unused form {$old->post_title}"); }
}
foreach (get_posts(['post_type' => 'wpcf7_contact_form', 'numberposts' => -1, 'title' => 'Contact form 1']) as $old) if (!get_post_meta($old->ID, '_pq_key', true)) wp_delete_post($old->ID, true);
pq_seed_form(['key' => 'bookings-popup', 'title' => 'Booking Status Request (My Bookings popup, all pages)', 'attrs' => array_map(fn($a) => [$a[1], isset($a[2]) ? $a[2] : null], $ma), 'body' => trim($mf[2])]);

/* ---------- ACF field groups (into the database so they show under ACF > Field Groups) ---------- */
say('Field groups');
foreach (glob($THEME . '/acf-json/*.json') as $file) {
	$group = json_decode(file_get_contents($file), true);
	$post = acf_get_field_group_post($group['key']);
	if ($post) $group['ID'] = $post->ID;
	acf_import_field_group($group);
	say('  ' . $group['title']);
}
acf_get_store('field-groups')->reset();
acf_get_store('fields')->reset();

/* ---------- values ---------- */
function pq_seed_value($v) {
	global $FORMS;
	if (!is_array($v)) return $v;
	if (isset($v['$image'])) return pq_seed_image($v['$image']);
	if (isset($v['$form'])) return $FORMS[$v['$form']] ?? 0;
	return array_map('pq_seed_value', $v);
}
/** Field keys of a group by name (names repeat across groups, so values are saved by key). */
function pq_group_keys($group_key) {
	static $cache = [];
	if (isset($cache[$group_key])) return $cache[$group_key];
	$keys = [];
	foreach (acf_get_fields($group_key) ?: [] as $f) if ($f['name'] !== '') $keys[$f['name']] = $f['key'];
	return $cache[$group_key] = $keys;
}
function pq_seed_fields($post_id, $values, $group_key = null) {
	$keys = $group_key ? pq_group_keys($group_key) : [];
	foreach ($values as $name => $value) {
		$ok = update_field($keys[$name] ?? $name, pq_seed_value($value), $post_id);
		if ($ok === false && $value !== '' && $value !== []) {
			// update_field returns false when the value did not change, so check the field exists
			if (!acf_get_field($name)) say("  ! no field $name on $post_id");
		}
	}
}
function pq_seed_post($type, $slug, $title, $extra = []) {
	$existing = get_page_by_path($slug, OBJECT, $type);
	$post = array_merge(['post_type' => $type, 'post_name' => $slug, 'post_title' => $title, 'post_status' => 'publish'], $extra);
	if ($existing) $post['ID'] = $existing->ID;
	kses_remove_filters();
	$id = wp_insert_post(wp_slash($post), true);
	kses_init_filters();
	if (is_wp_error($id)) exit($id->get_error_message() . "\n");
	return $id;
}
function pq_seed_seo($id, $title, $desc) {
	update_post_meta($id, '_yoast_wpseo_title', $title);
	update_post_meta($id, '_yoast_wpseo_metadesc', $desc);
}

$TITLES = [
	'home' => 'Home', 'about' => 'About Us', 'services' => 'Our Services', 'umrah-packages' => 'Umrah Packages', 'hajj-packages' => 'Hajj Packages',
	'international-flights' => 'International Flights', 'domestic-flights' => 'Domestic Flights', 'visa-services' => 'Visa Services',
	'hotel-reservations' => 'Hotel Reservations', 'transportation' => 'Transportation', 'holiday-packages' => 'Holiday and Tour Packages',
	'testimonials' => 'Customer Reviews', 'gallery' => 'Photo and Video Gallery', 'faq' => 'FAQs', 'blog' => 'Travel Guides', 'contact' => 'Contact Us',
	'privacy-policy' => 'Privacy Policy', 'terms-and-conditions' => 'Terms and Conditions',
];
$ORDER = array_flip(array_keys($TITLES));

say('Pages');
$PAGE = [];
// WordPress' own privacy page uses the same slug: reuse it
foreach ($data['pages'] as $pg) {
	$id = pq_seed_post('page', $pg['slug'], $TITLES[$pg['slug']] ?? ucwords(str_replace('-', ' ', $pg['slug'])), ['menu_order' => $ORDER[$pg['slug']] ?? 0, 'post_content' => '']);
	$PAGE[$pg['slug']] = $id;
	update_post_meta($id, '_wp_page_template', $pg['template']);
	update_post_meta($id, '_pq_body_class', $pg['bodyClass']);
	update_post_meta($id, '_pq_crumbs', $pg['crumbs'] ? wp_slash(wp_json_encode($pg['crumbs'])) : '');
	pq_seed_seo($id, $pg['title'], $pg['description']);
	pq_seed_fields($id, $pg['values'], $pg['groupKey']);
	say('  ' . get_the_title($id));
}
update_option('show_on_front', 'page');
update_option('page_on_front', $PAGE['home']);
update_option('page_for_posts', 0);
update_option('wp_page_for_privacy_policy', $PAGE['privacy-policy']);

/* ---------- package types and packages ---------- */
say('Packages');
foreach (['umrah' => 'Umrah', 'hajj' => 'Hajj'] as $slug => $name) {
	if (!term_exists($slug, 'package_type')) wp_insert_term($name, 'package_type', ['slug' => $slug]);
}
$cards = [];
foreach (['umrah-packages:packages_cards', 'hajj-packages:packages_cards'] as $k) foreach ($data['moved'][$k] as $i => $row) $cards[$row['title']['url']] = $row + ['order' => $i];
foreach ($data['packages'] as $pk) {
	$url = '/packages/' . $pk['slug'] . '/';
	$card = $cards[$url] ?? null;
	$title = end($pk['crumbs'])[0];
	$id = pq_seed_post('package', $pk['slug'], $title, ['menu_order' => $card['order'] ?? 0]);
	$type = stripos($pk['crumbs'][1][0], 'hajj') !== false ? 'hajj' : 'umrah';
	wp_set_object_terms($id, $type, 'package_type');
	foreach ($pk['meta'] as $k => $v) update_post_meta($id, $k, wp_slash($v));
	update_post_meta($id, '_pq_body_class', $pk['bodyClass']);
	update_post_meta($id, '_pq_crumbs', wp_slash(wp_json_encode($pk['crumbs'])));
	pq_seed_seo($id, $pk['title'], $pk['description']);
	if ($card) {
		set_post_thumbnail($id, pq_seed_image($card['image']['$image']));
		update_field('package_card_kicker', $card['kicker'], $id);
		update_field('package_card_text', $card['text'], $id);
	}
	pq_seed_fields($id, $pk['values'], 'group_pq_package');
	say("  $title ($type)");
}

/* ---------- reviews ---------- */
say('Reviews');
$slider = $data['moved']['home:testimonials_cards'];
$list = $data['moved']['testimonials:their_words_reviews'];
foreach ($slider as $i => $r) {
	$service = trim(preg_replace('/\s*customer$/', '', wp_strip_all_tags($r['text'])));
	$link = '';
	if (!empty($list[$i]['caption']) && preg_match('~href="([^"]+)"~', $list[$i]['caption'], $m)) $link = $m[1];
	$id = pq_seed_post('review', 'review-' . ($i + 1), $service . ' customer', ['menu_order' => $i]);
	update_field('review_text', $r['quote'], $id);
	update_field('review_service', $service, $id);
	update_field('review_service_link', $link ? ['url' => $link, 'title' => $service, 'target' => ''] : null, $id);
	update_field('review_icon', $r['icon'], $id);
	say("  $service");
}

/* ---------- travel guides (posts) ---------- */
say('Travel guides');
$guide_cards = [];
foreach ($data['moved']['blog:all_guides_cards'] as $row) $guide_cards[$row['title']['url']] = $row;
foreach ($data['posts'] as $p) {
	$card = $guide_cards['/' . $p['slug'] . '/'] ?? [];
	$cat_name = $card ? trim(explode('·', $card['kicker'])[0]) : 'Travel';
	$cat = term_exists($cat_name, 'category') ?: wp_insert_term($cat_name, 'category');
	$title = wp_strip_all_tags($p['heading']);
	$id = pq_seed_post('post', $p['slug'], $card ? wp_strip_all_tags($card['title']['title']) : $title, [
		'post_content' => $p['content'],
		'post_excerpt' => $card['text'] ?? '',
		'post_date' => $p['date'] . ' 09:00:00',
		'post_category' => [is_array($cat) ? (int) $cat['term_id'] : (int) $cat],
	]);
	set_post_thumbnail($id, pq_seed_image($p['image']['$image']));
	update_post_meta($id, '_pq_crumbs', wp_slash(wp_json_encode($p['crumbs'])));
	pq_seed_seo($id, $p['title'], $p['description']);
	pq_seed_fields($id, [
		'guide_heading' => $p['heading'], 'guide_author' => 'Pak Qurtuba Travels team',
		'guide_card_kicker' => $card['kicker'] ?? '', 'guide_card_title' => $card['title']['title'] ?? '',
		'guide_side_title' => $p['side_title'], 'guide_side_text' => $p['side_text'], 'guide_side_button' => $p['side_button'],
		'guide_cta_title' => $p['cta_title'], 'guide_cta_text' => $p['cta_text'], 'guide_cta_button' => $p['cta_button'], 'guide_cta_button_2' => $p['cta_button_2'],
	], 'group_pq_guide');
	say('  ' . get_the_title($id));
}
// WordPress sample content
foreach ([['hello-world', 'post'], ['sample-page', 'page']] as [$s, $t]) {
	$x = get_page_by_path($s, OBJECT, $t);
	if ($x) { wp_trash_post($x->ID); say("  moved sample $t \"$s\" to trash"); }
}

/* ---------- Theme Options ---------- */
say('Theme options');
$o = [
	'header_brand_name' => 'PAK QURTUBA', 'header_brand_subtitle' => 'TRAVELS',
	'header_topbar_text' => 'Arranging travel since 2002 for customers in', 'header_market_codes' => 'PK UK US AE TR',
	'header_markets_label' => 'Pakistan, United Kingdom, United States, United Arab Emirates and Turkey', 'header_bookings_label' => 'My bookings',
	'header_quote_button' => ['url' => '/#enquire', 'title' => 'Get a quote', 'target' => ''], 'header_drawer_whatsapp_label' => 'WhatsApp us',
	'header_promo_image' => pq_seed_image('madinah/madinah-courtyard'), 'header_promo_title' => 'Umrah packages for every budget',
	'header_promo_text' => 'Hotels by walking distance, visa and transfers included', 'header_promo_link' => ['url' => '/umrah-packages/', 'title' => 'Umrah packages', 'target' => ''],
	'footer_about_text' => 'Hajj, Umrah, flights, visas, hotels and holidays, arranged by our team since 2002.',
	'footer_packages_title' => 'Packages', 'footer_services_title' => 'Services', 'footer_company_title' => 'Company', 'footer_contact_title' => 'Get in touch',
	'footer_countries' => 'Pakistan, United Kingdom, United States, UAE, Turkey', 'footer_copyright_text' => 'All rights reserved.', 'footer_watermark_text' => 'Pak Qurtuba Travels',
	'contact_phone_number' => $site['phone']['display'], 'contact_whatsapp_number' => $site['whatsapp']['display'], 'contact_email' => $site['email']['display'],
	'contact_hours' => $site['hours'], 'contact_address' => $site['address']['line1'], 'contact_city' => $site['address']['city'], 'contact_founded' => (string) $site['founded'],
	'social_facebook' => $site['social']['facebook'], 'social_instagram' => '#', 'social_youtube' => '#', 'social_tiktok' => '#',
	'chat_title' => 'Qurtuba travel assistant', 'chat_subtitle' => 'Usually connects you to our team',
	'chat_notice' => 'Quick answers to common questions. For a quote, our team replies on WhatsApp.', 'chat_placeholder' => 'Ask about Umrah, visas, flights…', 'chat_button_hint' => 'Questions? Ask our assistant',
	'bookings_title' => 'Your bookings', 'bookings_text' => 'Our team keeps every booking on file. Send your name and travel date and we will share your booking status, tickets and invoices.',
	'bookings_form' => $FORMS['bookings-popup'], 'bookings_note' => 'Prefer to talk? Call ' . $site['phone']['display'] . ', ' . $site['hours'] . '.',
	'error_eyebrow' => 'Error 404', 'error_title' => 'This page has <em>not landed yet</em>',
	'error_text' => 'The link may be old or mistyped. Try one of the pages below, or message us and we will point you the right way.',
	'error_button' => ['url' => '/', 'title' => 'Back to the homepage', 'target' => ''], 'error_button_2' => ['url' => '{whatsapp}', 'title' => 'Ask us on WhatsApp', 'target' => '_blank'],
];
$opt_keys = pq_group_keys('group_pq_theme_options');
foreach ($o as $k => $v) update_field($opt_keys[$k] ?? $k, $v, 'option');

/* ---------- menus ---------- */
say('Menus');
function pq_menu($name, $location, $items) {
	$menu = wp_get_nav_menu_object($name);
	$menu_id = $menu ? $menu->term_id : wp_create_nav_menu($name);
	foreach (wp_get_nav_menu_items($menu_id) ?: [] as $old) wp_delete_post($old->ID, true);
	$add = function ($items, $parent = 0) use (&$add, $menu_id) {
		foreach ($items as $pos => $it) {
			[$title, $target] = $it;
			$args = ['menu-item-title' => $title, 'menu-item-status' => 'publish', 'menu-item-parent-id' => $parent, 'menu-item-position' => $pos + 1,
				'menu-item-description' => $it['desc'] ?? '', 'menu-item-classes' => $it['class'] ?? ''];
			global $PAGE;
			if (is_string($target) && isset($PAGE[$target])) {
				$args += ['menu-item-type' => 'post_type', 'menu-item-object' => 'page', 'menu-item-object-id' => $PAGE[$target]];
			} else {
				$args += ['menu-item-type' => 'custom', 'menu-item-url' => $target === '#' ? '#' : home_url($target)];
			}
			$id = wp_update_nav_menu_item($menu_id, 0, $args);
			if (!empty($it['icon'])) update_field('menu_icon', $it['icon'], $id);
			if (!empty($it['kids'])) $add($it['kids'], $id);
		}
	};
	$add($items);
	$locs = get_theme_mod('nav_menu_locations', []);
	$locs[$location] = $menu_id;
	set_theme_mod('nav_menu_locations', $locs);
	say("  $name");
}
pq_menu('Header menu', 'primary', [
	['Umrah', 'umrah-packages'],
	['Hajj', 'hajj-packages'],
	['Flights', '#', 'kids' => [
		['International flights', 'international-flights', 'icon' => 'globe', 'desc' => 'Saudi Arabia, the Gulf, UK, Europe, North America and Asia'],
		['Domestic flights', 'domestic-flights', 'icon' => 'plane', 'desc' => 'Between major cities and northern areas of Pakistan'],
	]],
	['Services', '#', 'class' => 'mega', 'kids' => [
		['Visa services', 'visa-services', 'icon' => 'passport', 'desc' => 'Checklists, forms and submission support'],
		['Hotel reservations', 'hotel-reservations', 'icon' => 'bed', 'desc' => 'Near the Haram and in cities worldwide'],
		['Transportation', 'transportation', 'icon' => 'car', 'desc' => 'Airport pickups, intercity transfers, ziyarat'],
		['Holiday and tour packages', 'holiday-packages', 'icon' => 'map', 'desc' => 'Turkey, Dubai, Azerbaijan, Malaysia and more'],
		['Group travel', '/services/#group-travel', 'icon' => 'users', 'desc' => 'Families, mosque groups and companies'],
		['Northern Pakistan', '/domestic-flights/#northern-tours', 'icon' => 'mountain', 'desc' => 'Hunza, Skardu and the valleys'],
		['See all services', 'services', 'class' => 'mega__all'],
	]],
	['Company', '#', 'kids' => [
		['About us', 'about', 'icon' => 'shield', 'desc' => 'Our story since 2002 and how we work'],
		['Testimonials', 'testimonials', 'icon' => 'chat', 'desc' => 'What our travellers say'],
		['Photo and video gallery', 'gallery', 'icon' => 'play', 'desc' => 'Groups, journeys and places'],
		['Travel guides', 'blog', 'icon' => 'file', 'desc' => 'Practical advice before you travel'],
		['FAQs', 'faq', 'icon' => 'info', 'desc' => 'Answers to common questions'],
	]],
	['Contact', 'contact'],
]);
pq_menu('Mobile menu', 'drawer', [
	['Umrah packages', 'umrah-packages'],
	['Hajj packages', 'hajj-packages'],
	['Flights', '#', 'kids' => [['International flights', 'international-flights'], ['Domestic flights', 'domestic-flights']]],
	['Services', '#', 'kids' => [['All services', 'services'], ['Visa services', 'visa-services'], ['Hotel reservations', 'hotel-reservations'], ['Transportation', 'transportation'], ['Holiday and tour packages', 'holiday-packages'], ['Group travel', '/services/#group-travel']]],
	['Company', '#', 'kids' => [['About us', 'about'], ['Testimonials', 'testimonials'], ['Photo and video gallery', 'gallery'], ['Travel guides', 'blog'], ['FAQs', 'faq']]],
	['Contact', 'contact'],
]);
pq_menu('Footer: Packages', 'footer_packages', [['Umrah packages', 'umrah-packages'], ['Hajj packages', 'hajj-packages'], ['Holiday and tour packages', 'holiday-packages'], ['Group travel', '/services/#group-travel']]);
pq_menu('Footer: Services', 'footer_services', [['International flights', 'international-flights'], ['Domestic flights', 'domestic-flights'], ['Visa services', 'visa-services'], ['Hotel reservations', 'hotel-reservations'], ['Transportation', 'transportation']]);
pq_menu('Footer: Company', 'footer_company', [['About us', 'about'], ['Testimonials', 'testimonials'], ['Gallery', 'gallery'], ['Travel guides', 'blog'], ['FAQs', 'faq'], ['Contact', 'contact']]);
pq_menu('Footer: Legal', 'footer_legal', [['Privacy policy', 'privacy-policy'], ['Terms and conditions', 'terms-and-conditions']]);
pq_menu('404: Popular pages', 'error_links', [['Umrah packages', 'umrah-packages'], ['Hajj packages', 'hajj-packages'], ['Flights', 'international-flights'], ['Visas', 'visa-services'], ['Contact', 'contact']]);

/* ---------- Yoast SEO ---------- */
if (class_exists('WPSEO_Options')) {
	say('Yoast SEO');
	WPSEO_Options::set('company_or_person', 'company');
	WPSEO_Options::set('company_name', 'Pak Qurtuba Travels');
	// Organization schema needs the logo in the Media Library
	$logo = get_posts(['post_type' => 'attachment', 'post_status' => 'inherit', 'meta_key' => '_pq_key', 'meta_value' => 'brand-logo', 'numberposts' => 1, 'fields' => 'ids']);
	$logo = $logo ? $logo[0] : 0;
	if (!$logo) {
		$tmp = wp_tempnam('pak-qurtuba-travels-logo.png');
		copy(get_template_directory() . '/assets/img/brand/icon-512.png', $tmp);
		$logo = media_handle_sideload(['name' => 'pak-qurtuba-travels-logo.png', 'tmp_name' => $tmp], 0, 'Pak Qurtuba Travels logo');
		if (!is_wp_error($logo)) { update_post_meta($logo, '_pq_key', 'brand-logo'); update_post_meta($logo, '_wp_attachment_image_alt', 'Pak Qurtuba Travels logo'); } else $logo = 0;
	}
	WPSEO_Options::set('company_logo', $logo ? wp_get_attachment_url($logo) : get_template_directory_uri() . '/assets/img/brand/icon-512.png');
	if ($logo) WPSEO_Options::set('company_logo_id', $logo);
	WPSEO_Options::set('website_name', 'Pak Qurtuba Travels');
	WPSEO_Options::set('disable-attachment', true);
	WPSEO_Options::set('disable-author', true);
	WPSEO_Options::set('disable-date', true);
	WPSEO_Options::set('noindex-tax-post_tag', true);
	WPSEO_Options::set('og_default_image', get_template_directory_uri() . '/assets/img/brand/og-image.jpg');
	WPSEO_Options::set('opengraph', true);
	WPSEO_Options::set('separator', 'sc-pipe');
}

flush_rewrite_rules();
if (function_exists('wp_cache_clear_cache')) wp_cache_clear_cache(); // WP Super Cache: show the new content right away
say('Done. Site: ' . home_url('/'));

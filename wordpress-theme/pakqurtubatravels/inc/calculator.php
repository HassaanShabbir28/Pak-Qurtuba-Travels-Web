<?php
/**
 * Package Calculator: settings page, the single source of package data, and the homepage popup.
 *
 * Every price, hotel, date and text comes from Theme Options > Package Calculator
 * (field group "Package Calculator Settings", stored under the options id "pq_calc").
 * Package pages, the comparison table, the calculator, printed estimates and WhatsApp
 * messages all read the same data through pq_calc_packages().
 *
 * @package PakQurtubaTravels
 */

defined('ABSPATH') || exit;

const PQ_CALC_ID = 'pq_calc';
const PQ_CALC_ROOMS = ['sharing', 'quad', 'triple', 'double'];

add_action('acf/init', function () {
	if (!function_exists('acf_add_options_sub_page')) return;
	acf_add_options_sub_page([
		'page_title'  => 'Package Calculator',
		'menu_title'  => 'Package Calculator',
		'menu_slug'   => 'pq-package-calculator',
		'parent_slug' => 'pq-theme-options',
		'capability'  => 'edit_theme_options',
		'post_id'     => PQ_CALC_ID,
		'autoload'    => false,
		'update_button'   => 'Save calculator settings',
		'updated_message' => 'Calculator settings saved. The new prices now show everywhere on the website.',
	]);
});

/** A calculator setting, with a default when it is empty. */
function pq_calc($name, $default = '') {
	if (!function_exists('get_field')) return $default;
	$v = get_field($name, PQ_CALC_ID);
	return ($v === null || $v === '' || $v === false) ? $default : $v;
}

/** Switches default to on: an unsaved true/false field must not hide anything. */
function pq_calc_on($name) {
	if (!function_exists('get_field')) return true;
	$v = get_field($name, PQ_CALC_ID);
	return $v === null ? true : (bool) $v;
}

/* ---------- Admin: package choices in the pricing tabs ---------- */

/** Package codes and names from the Package Management rows (raw options, so it also works while ACF loads). */
function pq_calc_package_choices() {
	$n = (int) get_option(PQ_CALC_ID . '_calc_packages');
	$out = [];
	for ($i = 0; $i < $n; $i++) {
		$code = (string) get_option(PQ_CALC_ID . "_calc_packages_{$i}_code");
		if ($code !== '') $out[$code] = (string) get_option(PQ_CALC_ID . "_calc_packages_{$i}_title") ?: $code;
	}
	return $out;
}

add_filter('acf/load_field/key=field_pqc_calc_prices__package', 'pq_calc_choices_field');
add_filter('acf/load_field/key=field_pqc_calc_child_rules__package', 'pq_calc_choices_field');
add_filter('acf/load_field/key=field_pqc_calc_default_package', function ($f) { $f['choices'] = ['' => 'No package'] + pq_calc_package_choices(); return $f; });
add_filter('acf/load_field/key=field_pqc_calc_charges__package', function ($f) { $f['choices'] = ['all' => 'All packages'] + pq_calc_package_choices(); return $f; });
function pq_calc_choices_field($f) {
	$c = pq_calc_package_choices();
	$f['choices'] = $c ?: ['' => 'Add a package under Package Management first'];
	return $f;
}

/* Validation: codes are unique and safe; a package has one price row and one child row. */
add_filter('acf/validate_value/key=field_pqc_calc_packages__code', function ($valid, $value) {
	if ($valid !== true) return $valid;
	if (!preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', (string) $value)) return 'Use lowercase letters, numbers and dashes only, for example ramadan-2027-gold.';
	return true;
}, 10, 2);
add_action('acf/validate_save_post', function () {
	if (($_POST['_acf_post_id'] ?? '') !== PQ_CALC_ID || empty($_POST['acf'])) return;
	$acf = $_POST['acf'];
	$codes = array_map(fn($r) => $r['field_pqc_calc_packages__code'] ?? '', (array) ($acf['field_pqc_calc_packages'] ?? []));
	if (count($codes) !== count(array_unique($codes))) acf_add_validation_error('', 'Two packages have the same package code. Each package needs its own code.');
	foreach (['field_pqc_calc_prices' => 'Prices per person', 'field_pqc_calc_child_rules' => 'Child and infant prices'] as $rep => $label) {
		$p = array_map(fn($r) => $r[$rep . '__package'] ?? '', (array) ($acf[$rep] ?? []));
		if (count($p) !== count(array_unique($p))) acf_add_validation_error('', $label . ': a package is listed twice. Keep one row per package.');
	}
});

/* ---------- Data ---------- */

function pq_calc_date($ymd) {
	$t = $ymd ? strtotime((string) $ymd) : false;
	return $t ? wp_date('j F Y', $t) : '';
}

/** Price field: null when empty (unknown), never 0 by accident. */
function pq_calc_amount($v) {
	if ($v === null || $v === '' || $v === false || !is_numeric($v)) return null;
	$v = (int) round((float) $v);
	return $v < 0 ? null : $v;
}

function pq_calc_lines($text) {
	return array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', (string) $text))));
}

/**
 * All packages, merged with their prices, child rules and charges.
 *
 * @param bool $live Only active packages inside their dates that are shown in the calculator.
 */
function pq_calc_packages($live = true) {
	static $cache = [];
	if (isset($cache[(int) $live])) return $cache[(int) $live];

	$prices = [];
	foreach ((array) pq_calc('calc_prices', []) as $r) if (!empty($r['package'])) $prices[$r['package']] = $r;
	$kids = [];
	foreach ((array) pq_calc('calc_child_rules', []) as $r) if (!empty($r['package'])) $kids[$r['package']] = $r;
	$charges = array_values(array_filter((array) pq_calc('calc_charges', []), fn($c) => !empty($c['enabled']) && pq_calc_amount($c['amount'] ?? null) !== null));

	$today = (int) wp_date('Ymd');
	$out = [];
	foreach ((array) pq_calc('calc_packages', []) as $r) {
		$code = (string) ($r['code'] ?? '');
		if ($code === '') continue;
		$expired = !empty($r['valid_to']) && (int) $r['valid_to'] < $today;
		$early   = !empty($r['valid_from']) && (int) $r['valid_from'] > $today;
		$active  = ($r['status'] ?? 'active') === 'active' && !$expired && !$early;
		if ($live && (!$active || empty($r['in_calculator']))) continue;

		$pr = $prices[$code] ?? [];
		$sold = (array) ($pr['sold_out'] ?? []);
		$rooms = [];
		foreach (PQ_CALC_ROOMS as $room) {
			$amt = pq_calc_amount($pr[$room] ?? null);
			if ($amt === null) continue;
			$rooms[$room] = ['price' => $amt, 'available' => !in_array($room, $sold, true)];
		}
		$k = $kids[$code] ?? [];
		$cat = function ($c) use ($k) {
			$mode = $k[$c . '_mode'] ?? 'adult';
			return ['mode' => $mode, 'price' => $mode === 'fixed' ? pq_calc_amount($k[$c . '_price'] ?? null) : null];
		};
		$page = !empty($r['package_page']) ? get_permalink((int) $r['package_page']) : '';
		$out[$code] = [
			'code' => $code,
			'title' => (string) $r['title'],
			'season' => (string) ($r['season'] ?? ''),
			'active' => $active,
			'expired' => $expired,
			'summary' => (string) ($r['summary'] ?? ''),
			'poster' => (!empty($r['poster']) && empty($r['poster_outdated'])) ? (int) $r['poster'] : 0,
			'page_id' => (int) ($r['package_page'] ?? 0),
			'url' => $page ?: '',
			'makkah' => ['hotel' => (string) ($r['makkah_hotel'] ?? ''), 'distance' => (string) ($r['makkah_distance'] ?? ''), 'shuttle' => !empty($r['makkah_shuttle'])],
			'madinah' => ['hotel' => (string) ($r['madinah_hotel'] ?? ''), 'distance' => (string) ($r['madinah_distance'] ?? ''), 'shuttle' => !empty($r['madinah_shuttle'])],
			'airline' => (string) ($r['airline'] ?? ''),
			'out' => ['route' => (string) ($r['out_route'] ?? ''), 'date' => pq_calc_date($r['out_date'] ?? '')],
			'ret' => ['route' => (string) ($r['ret_route'] ?? ''), 'date' => pq_calc_date($r['ret_date'] ?? '')],
			'inclusions' => pq_calc_lines($r['inclusions'] ?? ''),
			'exclusions' => pq_calc_lines($r['exclusions'] ?? ''),
			'terms' => pq_calc_lines($r['terms'] ?? ''),
			'rooms' => $rooms,
			'from' => $rooms ? min(array_column($rooms, 'price')) : null,
			'kids' => ['child_bed' => $cat('child_bed'), 'child_nobed' => $cat('child_nobed'), 'infant' => $cat('infant')],
			'charges' => array_values(array_map(fn($c) => [
				'name' => (string) $c['name'], 'description' => (string) ($c['description'] ?? ''), 'amount' => pq_calc_amount($c['amount']),
				'applies' => $c['applies'] ?? 'all', 'basis' => $c['basis'] ?? 'person', 'type' => $c['type'] ?? 'optional',
			], array_filter($charges, fn($c) => ($c['package'] ?? 'all') === 'all' || $c['package'] === $code))),
		];
	}
	return $cache[(int) $live] = $out;
}

/**
 * Packages grouped by season, in the order of Package Management > Package seasons.
 * Each item: ['season', 'anchor', 'eyebrow', 'title', 'text', 'packages' => [...]].
 */
function pq_calc_by_season(array $pkgs) {
	$meta = [];
	foreach ((array) pq_calc('calc_seasons', []) as $r) {
		$name = trim((string) ($r['season'] ?? ''));
		if ($name !== '') $meta[$name] = $r;
	}
	$groups = [];
	foreach ($meta as $name => $r) $groups[$name] = null;
	foreach ($pkgs as $code => $p) {
		$name = $p['season'] !== '' ? $p['season'] : 'Umrah packages';
		if (empty($groups[$name])) {
			$r = $meta[$name] ?? [];
			$groups[$name] = [
				'season'   => $name,
				'anchor'   => sanitize_title($r['anchor'] ?? '') ?: sanitize_title($name),
				'eyebrow'  => (string) ($r['eyebrow'] ?? '') ?: $name,
				'title'    => (string) ($r['title'] ?? '') ?: $name . ' packages',
				'text'     => (string) ($r['text'] ?? ''),
				'packages' => [],
			];
		}
		$groups[$name]['packages'][$code] = $p;
	}
	return array_values(array_filter($groups));
}

/** The calculator package shown on a package page, or null. */
function pq_calc_package_for_post($post_id) {
	foreach (pq_calc_packages(false) as $p) if ($p['page_id'] === (int) $post_id) return $p;
	return null;
}

/** Room types with their names and explanations. */
function pq_calc_rooms() {
	$defaults = [
		'sharing' => ['Sharing', 0, ''], 'quad' => ['Quad', 4, ''], 'triple' => ['Triple', 3, ''], 'double' => ['Double', 2, ''],
	];
	$out = [];
	foreach ($defaults as $c => [$l, $b, $e]) $out[$c] = ['code' => $c, 'label' => $l, 'beds' => $b, 'explain' => $e];
	foreach ((array) pq_calc('calc_rooms', []) as $r) {
		$c = $r['code'] ?? '';
		if (!isset($out[$c])) continue;
		$out[$c] = ['code' => $c, 'label' => (string) ($r['label'] ?: $out[$c]['label']), 'beds' => (int) $r['beds'], 'explain' => (string) ($r['explain'] ?? '')];
	}
	return $out;
}

function pq_calc_money($n) {
	return pq_calc('calc_currency', 'PKR') . ' ' . number_format((float) $n);
}

/** Calculator page URL, optionally with a package already selected. */
function pq_calc_url($code = '') {
	$page = (int) pq_calc('calc_page', 0);
	$url = $page ? get_permalink($page) : home_url('/package-calculator/');
	return $code ? add_query_arg('pkg', rawurlencode($code), $url) : $url;
}

/* ---------- Assets ---------- */

add_action('wp_enqueue_scripts', function () {
	$calc_page = (int) pq_calc('calc_page', 0);
	$is_calc = $calc_page && is_page($calc_page);
	$needs_css = $is_calc || is_front_page() || is_singular('package') || is_page_template('templates/page-umrah-packages.php');
	$asset = function ($rel) {
		$min = preg_replace('/\.(css|js)$/', '.min.$1', $rel);
		$use = file_exists(PQ_DIR . '/' . $min) ? $min : $rel;
		return [PQ_URI . '/' . $use, (string) filemtime(PQ_DIR . '/' . $use)];
	};
	if ($needs_css) {
		[$u, $v] = $asset('assets/wp/calculator.css');
		wp_enqueue_style('pq-calculator', $u, ['pq-site'], $v);
	}
	if ($is_calc) {
		[$u, $v] = $asset('assets/wp/calculator.js');
		wp_enqueue_script('pq-calculator', $u, [], $v, ['strategy' => 'defer', 'in_footer' => true]);
	}
	if (is_front_page() && pq_popup_active()) {
		[$u, $v] = $asset('assets/wp/popup.js');
		wp_enqueue_script('pq-popup', $u, [], $v, ['strategy' => 'defer', 'in_footer' => true]);
	}
}, 30);

/* ---------- Homepage popup ---------- */

function pq_popup_active() {
	if (!function_exists('get_field') || !pq_opt('popup_enabled', true)) return false;
	if (!get_field('popup_images', 'option')) return false;
	$now = current_time('timestamp');
	$start = (string) get_field('popup_start', 'option');
	$end = (string) get_field('popup_end', 'option');
	if ($start && strtotime($start) > $now) return false;
	if ($end && strtotime($end) < $now) return false;
	return true;
}

add_action('wp_footer', function () {
	if (!is_front_page() || !pq_popup_active()) return;
	get_template_part('template-parts/calculator/popup');
}, 5);

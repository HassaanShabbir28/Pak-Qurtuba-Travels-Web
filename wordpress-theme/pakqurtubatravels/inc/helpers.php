<?php
/**
 * Template helpers used by the section parts.
 *
 * @package PakQurtubaTravels
 */

defined('ABSPATH') || exit;

/** ACF value of the current page/post (falls back to null when ACF is not active). */
function pq_f($prefix, $name, $post_id = false) {
	if (!function_exists('get_field')) return null;
	return get_field($prefix . $name, $post_id, false === strpos($name, 'content') ? true : false);
}

/** Theme Options value. */
function pq_opt($name, $default = '') {
	if (!function_exists('get_field')) return $default;
	$v = get_field($name, 'option');
	return ($v === null || $v === '' || $v === false) ? $default : $v;
}

/** Section show / hide toggle (sections are shown unless switched off). */
function pq_section_on($prefix) {
	if (!function_exists('get_field')) return true;
	$v = get_field('show_' . $prefix . '_section');
	return $v === null || (bool) $v;
}

/** Repeater rows as an array. */
function pq_rows($v) {
	return is_array($v) ? array_values($v) : [];
}

/** Contact details from Theme Options. */
function pq_contact() {
	static $c = null;
	if ($c !== null) return $c;
	$phone = (string) pq_opt('contact_phone_number', '+92 3111276454');
	$wa    = (string) pq_opt('contact_whatsapp_number', $phone);
	$email = (string) pq_opt('contact_email', 'pakqurtubatravels@gmail.com');
	$c = [
		'phone_display'    => $phone,
		'phone_href'       => 'tel:' . preg_replace('/[^0-9+]/', '', $phone),
		'whatsapp_display' => $wa,
		'whatsapp_href'    => 'https://wa.me/' . preg_replace('/[^0-9]/', '', $wa),
		'email'            => $email,
		'email_href'       => 'mailto:' . $email,
		'hours'            => (string) pq_opt('contact_hours', 'Mon to Sat, 10am to 9pm PKT'),
		'address'          => (string) pq_opt('contact_address', ''),
		'maps_url'         => (string) pq_opt('contact_google_maps_url', 'https://maps.google.com/?cid=16635197781772578031'),
		'maps_label'       => (string) pq_opt('contact_google_maps_label', 'Find us on Google'),
		'city'             => (string) pq_opt('contact_city', 'Lahore, Pakistan'),
		'founded'          => (string) pq_opt('contact_founded', '2002'),
		'facebook'         => (string) pq_opt('social_facebook', '#'),
		'instagram'        => (string) pq_opt('social_instagram', '#'),
		'youtube'          => (string) pq_opt('social_youtube', '#'),
		'tiktok'           => (string) pq_opt('social_tiktok', '#'),
	];
	return $c;
}

/**
 * Turns a stored URL into a real one:
 *   {whatsapp} {phone} {email} {facebook} ... use Theme Options
 *   /umrah-packages/ is relative to the site home (works in sub folders and after moving domains)
 */
function pq_url($url) {
	$url = trim((string) $url);
	if ($url === '') return '';
	$c = pq_contact();
	$map = [
		'{whatsapp}'  => $c['whatsapp_href'],
		'{phone}'     => $c['phone_href'],
		'{email}'     => $c['email_href'],
		'{facebook}'  => $c['facebook'],
		'{instagram}' => $c['instagram'],
		'{youtube}'   => $c['youtube'],
		'{tiktok}'    => $c['tiktok'],
	];
	if (isset($map[$url])) return $map[$url];
	if ($url[0] === '/' && (strlen($url) < 2 || $url[1] !== '/')) return home_url($url);
	return $url;
}

/** Root relative links inside stored HTML become full URLs. */
function pq_fix_links($html) {
	return preg_replace_callback('~href="(/[^/"][^"]*|/|\{[a-z]+\})"~', fn($m) => 'href="' . esc_url(pq_url($m[1])) . '"', (string) $html);
}

/** Echo text or inline HTML from a field. */
function pq_h($v) {
	if (is_array($v)) return;
	echo pq_fix_links(wp_kses_post((string) $v)); // phpcs:ignore
}

/** Echo plain text. */
function pq_t($v) {
	echo esc_html((string) $v);
}

/** href / target / rel attributes for an ACF link array. */
function pq_link_attrs($link) {
	$url = is_array($link) ? ($link['url'] ?? '') : (string) $link;
	echo ' href="' . esc_url(pq_url($url)) . '"';
	if (is_array($link) && !empty($link['target'])) echo ' target="' . esc_attr($link['target']) . '" rel="noopener"';
}

/** Link text. */
function pq_link_title($link) {
	if (is_array($link)) pq_h($link['title'] ?? '');
}

/**
 * Responsive <picture> with the same markup as the static build.
 * $o: sizes, loading, fetchpriority, class, picture-class, alt (only when the image is decorative).
 */
function pq_picture($id, $o = []) {
	$id = (int) $id;
	if (!$id) return;
	$meta = wp_get_attachment_metadata($id);
	if (!$meta) return;
	$sizes   = $o['sizes'] ?? '100vw';
	$loading = !empty($o['loading']) ? $o['loading'] : 'lazy';
	$srcset  = wp_get_attachment_image_srcset($id, 'full');
	$src     = wp_get_attachment_image_url($id, 'pq-1200') ?: wp_get_attachment_image_url($id, 'full');
	$alt     = array_key_exists('alt', $o) ? $o['alt'] : get_post_meta($id, '_wp_attachment_image_alt', true);
	$color   = get_post_meta($id, '_pq_color', true);
	$pc      = !empty($o['picture-class']) ? ' class="' . esc_attr($o['picture-class']) . '"' : '';
	echo '<picture' . $pc . '>';
	if ($srcset) echo '<source type="image/webp" srcset="' . esc_attr($srcset) . '" sizes="' . esc_attr($sizes) . '">';
	echo '<img src="' . esc_url($src) . '" alt="' . esc_attr($alt) . '" width="' . (int) $meta['width'] . '" height="' . (int) $meta['height'] . '"'
		. ' loading="' . esc_attr($loading) . '" decoding="' . ($loading === 'eager' ? 'sync' : 'async') . '"'
		. (!empty($o['fetchpriority']) ? ' fetchpriority="' . esc_attr($o['fetchpriority']) . '"' : '')
		. (!empty($o['class']) ? ' class="' . esc_attr($o['class']) . '"' : '')
		. ($color ? ' style="background-color:' . esc_attr($color) . '"' : '')
		. '>';
	echo '</picture>';
}

/** Attachment id of the page's hero image (for the preload hint). */
function pq_hero_image_id() {
	if (!is_singular() || !function_exists('get_field')) return 0;
	$id = get_queried_object_id();
	if (is_singular('post')) return (int) get_post_thumbnail_id($id);
	$slides = get_field('hero_slides', $id);
	if (is_array($slides) && !empty($slides[0]['image'])) return (int) $slides[0]['image'];
	return (int) get_field('hero_image', $id);
}

/** Breadcrumbs in the static markup. Uses the trail saved for the page, else Home > parent > title. */
function pq_breadcrumbs() {
	$trail = [];
	$id = get_queried_object_id();
	$saved = $id ? get_post_meta($id, '_pq_crumbs', true) : '';
	if ($saved) $trail = json_decode($saved, true) ?: [];
	if (!$trail) {
		$trail[] = ['Home', '/'];
		if (is_singular('post')) $trail[] = ['Travel guides', '/blog/'];
		if (is_singular('package')) {
			$type = get_the_terms($id, 'package_type');
			if ($type && !is_wp_error($type)) $trail[] = [$type[0]->name . ' packages', '/' . sanitize_title($type[0]->slug) . '-packages/'];
		}
		$trail[] = [get_the_title($id), null];
	}
	echo '<nav class="breadcrumbs" aria-label="Breadcrumb"><ol>';
	foreach ($trail as [$label, $url]) {
		echo $url
			? '<li><a href="' . esc_url(pq_url($url)) . '">' . esc_html($label) . '</a></li>'
			: '<li><span aria-current="page">' . esc_html($label) . '</span></li>';
	}
	echo '</ol></nav>';
}

/** Contact Form 7 form, printed with the static form markup (see inc/forms.php). */
function pq_form($form_id, $vars = []) {
	$form_id = (int) $form_id;
	if (!$form_id || !shortcode_exists('contact-form-7')) return;
	$GLOBALS['pq_form_vars'] = $vars;
	echo do_shortcode('[contact-form-7 id="' . $form_id . '"]'); // phpcs:ignore
	$GLOBALS['pq_form_vars'] = [];
}

/** Package pages: some sections have an Umrah and a Hajj layout. */
function pq_package_section($prefix, $default_part, $default_args = []) {
	$id   = get_the_ID();
	$part = get_post_meta($id, '_pq_part_' . $prefix, true) ?: $default_part;
	$args = json_decode((string) get_post_meta($id, '_pq_args_' . $prefix, true), true) ?: $default_args;
	$real = get_post_meta($id, '_pq_prefix_' . $prefix, true) ?: $prefix;
	get_template_part('template-parts/sections/' . sanitize_file_name($part), null, ['prefix' => $real, 'a' => $args]);
}

/** Reviews (Review post type) as rows for the slider on the homepage or the list on the reviews page. */
function pq_review_rows($mode = 'slider') {
	$q = get_posts(['post_type' => 'review', 'numberposts' => -1, 'orderby' => 'menu_order date', 'order' => 'ASC', 'suppress_filters' => false]);
	$n = count($q);
	$rows = [];
	foreach ($q as $i => $post) {
		$service = (string) get_field('review_service', $post->ID);
		$link    = get_field('review_service_link', $post->ID);
		$text    = (string) get_field('review_text', $post->ID);
		$icon    = (string) get_field('review_icon', $post->ID) ?: 'chat';
		if ($mode === 'slider') {
			$rows[] = ['figure_aria_label' => ($i + 1) . ' of ' . $n, 'quote' => $text, 'icon' => $icon, 'text' => $service . ' customer'];
		} else {
			$url = is_array($link) ? ($link['url'] ?? '') : '';
			$rows[] = ['quote' => $text, 'caption' => ($url ? '<a href="' . esc_attr($url) . '">' . esc_html($service) . '</a>' : esc_html($service)) . ' customer'];
		}
	}
	return $rows;
}

/** Packages of one type (Umrah or Hajj) as card rows. */
function pq_package_rows($type) {
	$q = get_posts([
		'post_type' => 'package', 'numberposts' => -1, 'orderby' => 'menu_order', 'order' => 'ASC', 'suppress_filters' => false,
		'tax_query' => [['taxonomy' => 'package_type', 'field' => 'slug', 'terms' => $type]],
	]);
	$rows = [];
	foreach ($q as $post) {
		$rows[] = [
			'image'  => get_post_thumbnail_id($post),
			'kicker' => (string) get_field('package_card_kicker', $post->ID),
			'title'  => ['url' => get_permalink($post), 'title' => get_the_title($post), 'target' => ''],
			'text'   => (string) get_field('package_card_text', $post->ID),
		];
	}
	return $rows;
}

/** Travel guides (posts) as card rows. */
function pq_post_rows($exclude = 0, $limit = -1) {
	$q = get_posts(['post_type' => 'post', 'numberposts' => $limit, 'orderby' => 'date', 'order' => 'DESC', 'exclude' => $exclude ? [$exclude] : [], 'suppress_filters' => false]);
	$rows = [];
	foreach ($q as $post) {
		$rows[] = [
			'image'  => get_post_thumbnail_id($post),
			'kicker' => (string) get_field('guide_card_kicker', $post->ID),
			'title'  => ['url' => get_permalink($post), 'title' => (string) (get_field('guide_card_title', $post->ID) ?: get_the_title($post)), 'target' => ''],
			'text'   => get_the_excerpt($post),
		];
	}
	return $rows;
}

/** Site icon sprite (inline SVG symbols used by every page). */
function pq_icons() {
	$file = PQ_DIR . '/template-parts/icons.svg.php';
	if (file_exists($file)) include $file;
}

/** Icons (inline <svg><use>) are allowed inside text fields, as in the design. */
add_filter('wp_kses_allowed_html', function ($tags, $context) {
	if ($context !== 'post') return $tags;
	$tags['svg'] = ['class' => true, 'aria-hidden' => true, 'viewbox' => true, 'focusable' => true];
	$tags['use'] = ['href' => true];
	return $tags;
}, 10, 2);

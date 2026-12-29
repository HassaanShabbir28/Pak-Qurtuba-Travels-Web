<?php
/**
 * SEO: Yoast SEO handles titles, meta descriptions, canonicals, Open Graph, sitemap and schema
 * (Organization, WebSite, BreadcrumbList, Article). This file only adds what the theme owns.
 *
 * @package PakQurtubaTravels
 */

defined('ABSPATH') || exit;

/** Organization schema as a travel agency, with the founding year and countries served. */
add_filter('wpseo_schema_organization', function ($data) {
	$data['@type'] = ['Organization', 'TravelAgency'];
	$data['foundingDate'] = pq_contact()['founded'];
	$data['areaServed'] = ['Pakistan', 'United Kingdom', 'United States', 'United Arab Emirates', 'Turkey'];
	$c = pq_contact();
	$data['telephone'] = $c['phone_display'];
	$data['email'] = $c['email'];
	if ($c['address']) {
		$data['address'] = ['@type' => 'PostalAddress', 'streetAddress' => $c['address'], 'addressLocality' => 'Lahore', 'addressCountry' => 'PK'];
	}
	if ($c['maps_url']) {
		$data['hasMap'] = $c['maps_url'];
		$data['sameAs'] = array_values(array_unique(array_merge((array) ($data['sameAs'] ?? []), [$c['maps_url']])));
	}
	return $data;
});

/** Minimal fallback when Yoast is not active. */
add_action('wp_head', function () {
	if (defined('WPSEO_VERSION') || !is_singular()) return;
	$id = get_queried_object_id();
	$desc = (string) get_post_meta($id, '_yoast_wpseo_metadesc', true);
	if ($desc) printf('<meta name="description" content="%s">' . "\n", esc_attr($desc));
	printf('<link rel="canonical" href="%s">' . "\n", esc_url(get_permalink($id)));
}, 5);
add_filter('pre_get_document_title', function ($title) {
	if (defined('WPSEO_VERSION') || !is_singular()) return $title;
	return (string) get_post_meta(get_queried_object_id(), '_yoast_wpseo_title', true) ?: $title;
});

/** Theme 404 page and internal pages stay out of the index. */
add_filter('wpseo_robots_array', function ($robots) {
	if (is_404() || is_search()) { $robots['index'] = 'noindex'; }
	return $robots;
});

/** Author and attachment archives are not used: send them to the right place. */
add_action('template_redirect', function () {
	if (is_author()) { wp_safe_redirect(home_url('/blog/'), 301); exit; }
	if (is_attachment()) {
		$parent = wp_get_post_parent_id(get_queried_object_id());
		wp_safe_redirect($parent ? get_permalink($parent) : home_url('/'), 301);
		exit;
	}
});

/**
 * FAQPage schema on the FAQ page, built from the questions in its ACF accordion rows,
 * so it always matches what visitors see.
 */
add_filter('wpseo_schema_graph', function ($graph, $context) {
	if (!is_page('faq') || !function_exists('get_fields')) return $graph;
	$qa = [];
	$walk = function ($v) use (&$walk, &$qa) {
		if (!is_array($v)) return;
		if (isset($v['question'], $v['accordion_body']) && is_string($v['question'])) {
			$qa[] = ['@type' => 'Question', 'name' => wp_strip_all_tags($v['question']), 'acceptedAnswer' => ['@type' => 'Answer', 'text' => wp_strip_all_tags($v['accordion_body'])]];
			return;
		}
		foreach ($v as $x) $walk($x);
	};
	$walk(get_fields(get_queried_object_id()) ?: []);
	if ($qa) $graph[] = ['@type' => 'FAQPage', '@id' => get_permalink() . '#faq', 'mainEntity' => $qa];
	return $graph;
}, 10, 2);


/**
 * Google tag (Google Analytics 4 through the Google tag container), loaded asynchronously so it
 * does not slow the page. Printed only when the site is open to search engines, so staging and
 * local copies send no visits. Change the ID with the "pq_google_tag_id" filter.
 */
add_action('wp_head', function () {
	if (!get_option('blog_public') || is_user_logged_in()) return;
	$id = apply_filters('pq_google_tag_id', 'G-N0FEFVL9C3');
	if (!preg_match('/^G-[A-Z0-9]+$/', $id)) return;
	printf(
		"<script async src=\"https://www.googletagmanager.com/gtag/js?id=%1\$s\"></script>\n<script>window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments);}gtag('js',new Date());gtag('config','%1\$s');</script>\n",
		esc_attr($id)
	);
}, 1);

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

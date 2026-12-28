<?php
/**
 * Single package (Umrah and Hajj package details). Content is edited in the
 * "Package Details" field group on each package.
 *
 * @package PakQurtubaTravels
 */
defined('ABSPATH') || exit;
get_header();
while (have_posts()) :
	the_post();
	// Packages managed in Theme Options > Package Calculator use their own layout (one source of prices).
	$calc_pkg = pq_calc_package_for_post(get_the_ID());
	if ($calc_pkg) {
		get_template_part('template-parts/calculator/package-detail', null, ['pkg' => $calc_pkg]);
		continue;
	}
	get_template_part('template-parts/sections/shared-page-hero-hero-4', null, ['prefix' => 'hero', 'a' => ['a0' => 'page-hero']]);
	pq_package_section('at_glance', 'family-umrah-at-glance', ['a0' => 'section', 'a1' => 'glance-title', 'a2' => 'glance-title']);
	get_template_part('template-parts/sections/package-day-by-day', null, ['prefix' => 'day_by_day', 'a' => ['a0' => 'section section--alt', 'a1' => 'itin-title', 'a2' => 'itin-title']]);
	get_template_part('template-parts/sections/package-inclusions', null, ['prefix' => 'inclusions', 'a' => ['a0' => 'section', 'a1' => 'inc-title', 'a2' => 'inc-title']]);
	get_template_part('template-parts/sections/package-hotels', null, ['prefix' => 'hotels', 'a' => ['a0' => 'section section--alt', 'a1' => 'hotel-title', 'a2' => 'hotel-title']]);
	get_template_part('template-parts/sections/package-documents', null, ['prefix' => 'documents', 'a' => ['a0' => 'section', 'a1' => 'docs-title', 'a2' => 'docs-title']]);
	pq_package_section('enquiry', 'shared-section-register-interest-hajj', ['a0' => 'section section--alt', 'a1' => 'enquire', 'a2' => 'enquire-title', 'a3' => 'faf']);
	get_template_part('template-parts/sections/package-compare', null, ['prefix' => 'compare', 'a' => ['a0' => 'section', 'a1' => 'rel-title', 'a2' => 'rel-title']]);
	get_template_part('template-parts/sections/shared-section-questions-about-hajj', null, ['prefix' => 'cta', 'a' => ['a0' => 'section', 'a1' => 'cta-title', 'a2' => 'cta-title']]);
endwhile;
get_footer();

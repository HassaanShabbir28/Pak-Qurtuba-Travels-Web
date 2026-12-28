<?php
/**
 * Template Name: Umrah Packages
 * Template Post Type: page
 *
 * Sections are edited in the "Page: Umrah Packages" field group (one tab per section).
 *
 * @package PakQurtubaTravels
 */
defined('ABSPATH') || exit;
get_header();
while (have_posts()) :
	the_post();
	get_template_part('template-parts/sections/shared-page-hero-hero-4', null, ['prefix' => 'hero', 'a' => ['a0' => 'page-hero']]);
	get_template_part('template-parts/calculator/ramadan-list');
	get_template_part('template-parts/sections/umrah-packages-packages', null, ['prefix' => 'packages', 'a' => ['a0' => 'section', 'a1' => 'packages', 'a2' => 'pk-title', 'a3' => 'pk-title']]);
	get_template_part('template-parts/sections/umrah-packages-hotel-distance', null, ['prefix' => 'hotel_distance', 'a' => ['a0' => 'section section--alt', 'a1' => 'dist-title', 'a2' => 'dist-title']]);
	get_template_part('template-parts/sections/shared-section-preparation', null, ['prefix' => 'included', 'a' => ['a0' => 'section', 'a1' => 'inc-title', 'a2' => 'inc-title']]);
	get_template_part('template-parts/sections/umrah-packages-when-go', null, ['prefix' => 'when_go', 'a' => ['a0' => 'section section--alt', 'a1' => 'season-title', 'a2' => 'season-title']]);
	get_template_part('template-parts/sections/umrah-packages-where-travel-from', null, ['prefix' => 'where_travel_from', 'a' => ['a0' => 'section', 'a1' => 'from-title', 'a2' => 'from-title']]);
	get_template_part('template-parts/sections/umrah-packages-visa', null, ['prefix' => 'visa', 'a' => ['a0' => 'section section--alt', 'a1' => 'visa-title', 'a2' => 'visa-title']]);
	get_template_part('template-parts/sections/shared-section-works-2', null, ['prefix' => 'works', 'a' => ['a0' => 'section', 'a1' => 'steps-title', 'a2' => 'steps-title']]);
	get_template_part('template-parts/sections/umrah-packages-rawdah-nusuk', null, ['prefix' => 'rawdah_nusuk', 'a' => ['a0' => 'section section--alt', 'a1' => 'rawdah-title', 'a2' => 'rawdah-title']]);
	get_template_part('template-parts/sections/umrah-packages-questions', null, ['prefix' => 'questions', 'a' => ['a0' => 'section', 'a1' => 'faq-title', 'a2' => 'faq-title']]);
	get_template_part('template-parts/sections/shared-section-register-interest-hajj', null, ['prefix' => 'plan_umrah', 'a' => ['a0' => 'section section--alt', 'a1' => 'enquire', 'a2' => 'enquire-title', 'a3' => 'uf']]);
	get_template_part('template-parts/sections/shared-section-questions-about-hajj', null, ['prefix' => 'not_sure_which', 'a' => ['a0' => 'section', 'a1' => 'cta-title', 'a2' => 'cta-title']]);
endwhile;
get_footer();

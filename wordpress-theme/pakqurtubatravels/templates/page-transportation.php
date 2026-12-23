<?php
/**
 * Template Name: Transportation
 * Template Post Type: page
 *
 * Sections are edited in the "Page: Transportation" field group (one tab per section).
 *
 * @package PakQurtubaTravels
 */
defined('ABSPATH') || exit;
get_header();
while (have_posts()) :
	the_post();
	get_template_part('template-parts/sections/shared-page-hero-hero-5', null, ['prefix' => 'hero', 'a' => ['a0' => 'page-hero']]);
	get_template_part('template-parts/sections/transportation-arrange', null, ['prefix' => 'arrange', 'a' => ['a0' => 'section', 'a1' => 't-services-title', 'a2' => 't-services-title']]);
	get_template_part('template-parts/sections/transportation-between-holy-cities', null, ['prefix' => 'between_holy_cities', 'a' => ['a0' => 'section section--alt', 'a1' => 'mm-title', 'a2' => 'mm-title']]);
	get_template_part('template-parts/sections/transportation-ziyarat', null, ['prefix' => 'ziyarat', 'a' => ['a0' => 'section', 'a1' => 'ziyarat-title', 'a2' => 'ziyarat-title']]);
	get_template_part('template-parts/sections/transportation-vehicles', null, ['prefix' => 'vehicles', 'a' => ['a0' => 'section section--alt', 'a1' => 'vehicles-title', 'a2' => 'vehicles-title']]);
	get_template_part('template-parts/sections/shared-section-tailor-made-trips', null, ['prefix' => 'works', 'a' => ['a0' => 'section', 'a1' => 't-process-title', 'a2' => 't-process-title']]);
	get_template_part('template-parts/sections/transportation-questions', null, ['prefix' => 'questions', 'a' => ['a0' => 'section section--alt', 'a1' => 't-faq-title', 'a2' => 't-faq-title']]);
	get_template_part('template-parts/sections/shared-section-holiday-enquiry', null, ['prefix' => 'transport_enquiry', 'a' => ['a0' => 'section', 'a1' => 'transport-enquiry', 'a2' => 't-form-title', 'a3' => 't-form-title', 'a4' => 't']]);
endwhile;
get_footer();

<?php
/**
 * Template Name: Holiday Packages
 * Template Post Type: page
 *
 * Sections are edited in the "Page: Holiday Packages" field group (one tab per section).
 *
 * @package PakQurtubaTravels
 */
defined('ABSPATH') || exit;
get_header();
while (have_posts()) :
	the_post();
	get_template_part('template-parts/sections/shared-page-hero-hero-5', null, ['prefix' => 'hero', 'a' => ['a0' => 'page-hero']]);
	get_template_part('template-parts/sections/holiday-packages-destinations', null, ['prefix' => 'destinations', 'a' => ['a0' => 'section', 'a1' => 'dest-title', 'a2' => 'dest-title']]);
	get_template_part('template-parts/sections/holiday-packages-northern-pakistan', null, ['prefix' => 'northern_pakistan', 'a' => ['a0' => 'section section--alt', 'a1' => 'northern-pakistan', 'a2' => 'north-title', 'a3' => 'north-title']]);
	get_template_part('template-parts/sections/holiday-packages-ways-travel', null, ['prefix' => 'ways_travel', 'a' => ['a0' => 'section', 'a1' => 'types-title', 'a2' => 'types-title']]);
	get_template_part('template-parts/sections/holiday-packages-included', null, ['prefix' => 'included', 'a' => ['a0' => 'section section--alt', 'a1' => 'includes-title', 'a2' => 'includes-title']]);
	get_template_part('template-parts/sections/shared-section-tailor-made-trips', null, ['prefix' => 'tailor_made_trips', 'a' => ['a0' => 'section', 'a1' => 'h-process-title', 'a2' => 'h-process-title']]);
	get_template_part('template-parts/sections/holiday-packages-questions', null, ['prefix' => 'questions', 'a' => ['a0' => 'section section--alt', 'a1' => 'h-faq-title', 'a2' => 'h-faq-title']]);
	get_template_part('template-parts/sections/shared-section-holiday-enquiry', null, ['prefix' => 'holiday_enquiry', 'a' => ['a0' => 'section', 'a1' => 'holiday-enquiry', 'a2' => 'h-form-title', 'a3' => 'h-form-title', 'a4' => 'v']]);
endwhile;
get_footer();

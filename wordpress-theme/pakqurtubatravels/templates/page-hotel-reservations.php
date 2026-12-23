<?php
/**
 * Template Name: Hotel Reservations
 * Template Post Type: page
 *
 * Sections are edited in the "Page: Hotel Reservations" field group (one tab per section).
 *
 * @package PakQurtubaTravels
 */
defined('ABSPATH') || exit;
get_header();
while (have_posts()) :
	the_post();
	get_template_part('template-parts/sections/shared-page-hero-hero-5', null, ['prefix' => 'hero', 'a' => ['a0' => 'page-hero']]);
	get_template_part('template-parts/sections/hotel-reservations-makkah-madinah', null, ['prefix' => 'makkah_madinah', 'a' => ['a0' => 'section', 'a1' => 'haram-title', 'a2' => 'haram-title']]);
	get_template_part('template-parts/sections/hotel-reservations-beyond-haram', null, ['prefix' => 'beyond_haram', 'a' => ['a0' => 'section section--alt', 'a1' => 'world-title', 'a2' => 'world-title']]);
	get_template_part('template-parts/sections/shared-section-tailor-made-trips', null, ['prefix' => 'works', 'a' => ['a0' => 'section', 'a1' => 'how-title', 'a2' => 'how-title']]);
	get_template_part('template-parts/sections/hotel-reservations-special-requests', null, ['prefix' => 'special_requests', 'a' => ['a0' => 'section section--alt', 'a1' => 'special-title', 'a2' => 'special-title']]);
	get_template_part('template-parts/sections/hotel-reservations-questions', null, ['prefix' => 'questions', 'a' => ['a0' => 'section', 'a1' => 'hotel-faq-title', 'a2' => 'hotel-faq-title']]);
	get_template_part('template-parts/sections/shared-section-holiday-enquiry', null, ['prefix' => 'hotel_enquiry', 'a' => ['a0' => 'section section--alt', 'a1' => 'hotel-enquiry', 'a2' => 'hotel-form-title', 'a3' => 'hotel-form-title', 'a4' => 'h']]);
endwhile;
get_footer();

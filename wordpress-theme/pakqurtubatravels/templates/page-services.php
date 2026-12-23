<?php
/**
 * Template Name: Services
 * Template Post Type: page
 *
 * Sections are edited in the "Page: Services" field group (one tab per section).
 *
 * @package PakQurtubaTravels
 */
defined('ABSPATH') || exit;
get_header();
while (have_posts()) :
	the_post();
	get_template_part('template-parts/sections/shared-page-hero-hero', null, ['prefix' => 'hero', 'a' => ['a0' => 'page-hero', 'a1' => 'services-title', 'a2' => 'services-title']]);
	get_template_part('template-parts/sections/services-arrange', null, ['prefix' => 'arrange', 'a' => ['a0' => 'section', 'a1' => 'all-title', 'a2' => 'all-title']]);
	get_template_part('template-parts/sections/services-individual-group-travel', null, ['prefix' => 'individual_group_travel', 'a' => ['a0' => 'section section--alt', 'a1' => 'group-travel', 'a2' => 'group-title', 'a3' => 'group-title']]);
	get_template_part('template-parts/sections/services-booking-works', null, ['prefix' => 'booking_works', 'a' => ['a0' => 'section', 'a1' => 'process-title', 'a2' => 'process-title']]);
	get_template_part('template-parts/sections/services-questions', null, ['prefix' => 'questions', 'a' => ['a0' => 'section section--alt', 'a1' => 'sfaq-title', 'a2' => 'sfaq-title']]);
	get_template_part('template-parts/sections/services-get-quote', null, ['prefix' => 'get_quote', 'a' => ['a0' => 'section', 'a1' => 'services-enquiry', 'a2' => 'senq-title', 'a3' => 'senq-title', 'a4' => 's']]);
endwhile;
get_footer();

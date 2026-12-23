<?php
/**
 * Template Name: Visa Services
 * Template Post Type: page
 *
 * Sections are edited in the "Page: Visa Services" field group (one tab per section).
 *
 * @package PakQurtubaTravels
 */
defined('ABSPATH') || exit;
get_header();
while (have_posts()) :
	the_post();
	get_template_part('template-parts/sections/shared-page-hero-hero-3', null, ['prefix' => 'hero', 'a' => ['a0' => 'page-hero']]);
	get_template_part('template-parts/sections/visa-services-visa-types', null, ['prefix' => 'visa_types', 'a' => ['a0' => 'section']]);
	get_template_part('template-parts/sections/visa-services-do', null, ['prefix' => 'do', 'a' => ['a0' => 'section section--alt']]);
	get_template_part('template-parts/sections/visa-services-documents', null, ['prefix' => 'documents', 'a' => ['a0' => 'section']]);
	get_template_part('template-parts/sections/shared-section-works', null, ['prefix' => 'process', 'a' => ['a0' => 'section section--alt']]);
	get_template_part('template-parts/sections/visa-services-note', null, ['prefix' => 'note', 'a' => ['a0' => 'section']]);
	get_template_part('template-parts/sections/visa-services-questions', null, ['prefix' => 'questions', 'a' => ['a0' => 'section section--alt']]);
	get_template_part('template-parts/sections/visa-services-ask-about-visa', null, ['prefix' => 'ask_about_visa', 'a' => ['a0' => 'section', 'a1' => 'visa-enquiry', 'a2' => 'vs']]);
endwhile;
get_footer();

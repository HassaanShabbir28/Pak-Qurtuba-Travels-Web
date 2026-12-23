<?php
/**
 * Template Name: Contact
 * Template Post Type: page
 *
 * Sections are edited in the "Page: Contact" field group (one tab per section).
 *
 * @package PakQurtubaTravels
 */
defined('ABSPATH') || exit;
get_header();
while (have_posts()) :
	the_post();
	get_template_part('template-parts/sections/contact-hero', null, ['prefix' => 'hero', 'a' => ['a0' => 'page-hero']]);
	get_template_part('template-parts/sections/contact-ways-reach-us', null, ['prefix' => 'ways_reach_us', 'a' => ['a0' => 'section', 'a1' => 'ways-title', 'a2' => 'ways-title']]);
	get_template_part('template-parts/sections/contact-send-enquiry', null, ['prefix' => 'send_enquiry', 'a' => ['a0' => 'section section--alt', 'a1' => 'enquiry', 'a2' => 'form-title', 'a3' => 'form-title', 'a4' => 'c']]);
	get_template_part('template-parts/sections/contact-customers-abroad', null, ['prefix' => 'customers_abroad', 'a' => ['a0' => 'section', 'a1' => 'abroad-title', 'a2' => 'abroad-title']]);
	get_template_part('template-parts/sections/contact-questions', null, ['prefix' => 'questions', 'a' => ['a0' => 'section section--alt', 'a1' => 'contact-faq-title', 'a2' => 'contact-faq-title']]);
	get_template_part('template-parts/sections/contact-looking-ideas-first', null, ['prefix' => 'looking_ideas_first', 'a' => ['a0' => 'section', 'a1' => 'contact-cta-title', 'a2' => 'contact-cta-title']]);
endwhile;
get_footer();

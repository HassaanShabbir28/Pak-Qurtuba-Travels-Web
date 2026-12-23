<?php
/**
 * Template Name: Customer Reviews
 * Template Post Type: page
 *
 * Sections are edited in the "Page: Customer Reviews" field group (one tab per section).
 *
 * @package PakQurtubaTravels
 */
defined('ABSPATH') || exit;
get_header();
while (have_posts()) :
	the_post();
	get_template_part('template-parts/sections/testimonials-hero', null, ['prefix' => 'hero', 'a' => ['a0' => 'page-hero', 'a1' => 'exp-title', 'a2' => 'exp-title']]);
	get_template_part('template-parts/sections/testimonials-their-words', null, ['prefix' => 'their_words', 'a' => ['a0' => 'section', 'a1' => 'reviews-title', 'a2' => 'reviews-title']]);
	get_template_part('template-parts/sections/testimonials-commitments', null, ['prefix' => 'commitments', 'a' => ['a0' => 'section section--alt', 'a1' => 'promise-title', 'a2' => 'promise-title']]);
	get_template_part('template-parts/sections/testimonials-when-plans-change', null, ['prefix' => 'when_plans_change', 'a' => ['a0' => 'section', 'a1' => 'situations-title', 'a2' => 'situations-title']]);
	get_template_part('template-parts/sections/testimonials-travelled-us', null, ['prefix' => 'travelled_us', 'a' => ['a0' => 'section section--alt', 'a1' => 'feedback', 'a2' => 'feedback-title', 'a3' => 'feedback-title', 'a4' => 'f']]);
	get_template_part('template-parts/sections/shared-section-seen-somewhere-would', null, ['prefix' => 'ready_next_trip', 'a' => ['a0' => 'section']]);
endwhile;
get_footer();

<?php
/**
 * Template Name: Terms And Conditions
 * Template Post Type: page
 *
 * Sections are edited in the "Page: Terms And Conditions" field group (one tab per section).
 *
 * @package PakQurtubaTravels
 */
defined('ABSPATH') || exit;
get_header();
while (have_posts()) :
	the_post();
	get_template_part('template-parts/sections/shared-page-hero-hero-2', null, ['prefix' => 'hero', 'a' => ['a0' => 'page-hero']]);
	get_template_part('template-parts/sections/shared-section-policy-content', null, ['prefix' => 'policy_content', 'a' => ['a0' => 'section']]);
endwhile;
get_footer();

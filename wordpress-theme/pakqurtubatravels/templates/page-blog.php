<?php
/**
 * Template Name: Travel Guides
 * Template Post Type: page
 *
 * Sections are edited in the "Page: Travel Guides" field group (one tab per section).
 *
 * @package PakQurtubaTravels
 */
defined('ABSPATH') || exit;
get_header();
while (have_posts()) :
	the_post();
	get_template_part('template-parts/sections/shared-page-hero-hero-2', null, ['prefix' => 'hero', 'a' => ['a0' => 'page-hero']]);
	get_template_part('template-parts/sections/blog-featured-guide', null, ['prefix' => 'featured_guide', 'a' => ['a0' => 'section', 'a1' => 'featured-title', 'a2' => 'featured-title']]);
	get_template_part('template-parts/sections/blog-all-guides', null, ['prefix' => 'all_guides', 'a' => ['a0' => 'section section--alt', 'a1' => 'all-title', 'a2' => 'all-title']]);
	get_template_part('template-parts/sections/blog-ready-plan-trip', null, ['prefix' => 'ready_plan_trip', 'a' => ['a0' => 'section', 'a1' => 'blog-cta-title', 'a2' => 'blog-cta-title']]);
endwhile;
get_footer();

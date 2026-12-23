<?php
/**
 * Template Name: About
 * Template Post Type: page
 *
 * Sections are edited in the "Page: About" field group (one tab per section).
 *
 * @package PakQurtubaTravels
 */
defined('ABSPATH') || exit;
get_header();
while (have_posts()) :
	the_post();
	get_template_part('template-parts/sections/shared-page-hero-hero', null, ['prefix' => 'hero', 'a' => ['a0' => 'page-hero', 'a1' => 'about-title', 'a2' => 'about-title']]);
	get_template_part('template-parts/sections/about-story', null, ['prefix' => 'story', 'a' => ['a0' => 'section', 'a1' => 'story-title', 'a2' => 'story-title']]);
	get_template_part('template-parts/sections/about-work', null, ['prefix' => 'work', 'a' => ['a0' => 'section section--alt', 'a1' => 'how-title', 'a2' => 'how-title']]);
	get_template_part('template-parts/sections/about-stand', null, ['prefix' => 'stand', 'a' => ['a0' => 'section', 'a1' => 'values-title', 'a2' => 'values-title']]);
	get_template_part('template-parts/sections/about-where-customers-live', null, ['prefix' => 'where_customers_live', 'a' => ['a0' => 'section section--alt', 'a1' => 'countries-title', 'a2' => 'countries-title']]);
	get_template_part('template-parts/sections/about-have-grown', null, ['prefix' => 'have_grown', 'a' => ['a0' => 'section', 'a1' => 'growth-title', 'a2' => 'growth-title']]);
	get_template_part('template-parts/sections/about-why-people-choose', null, ['prefix' => 'why_people_choose', 'a' => ['a0' => 'section section--alt', 'a1' => 'why-title', 'a2' => 'why-title']]);
	get_template_part('template-parts/sections/about-planning-trip-let', null, ['prefix' => 'planning_trip_let', 'a' => ['a0' => 'section']]);
endwhile;
get_footer();

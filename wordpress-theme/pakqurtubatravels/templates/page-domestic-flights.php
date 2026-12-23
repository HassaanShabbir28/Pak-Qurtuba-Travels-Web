<?php
/**
 * Template Name: Domestic Flights
 * Template Post Type: page
 *
 * Sections are edited in the "Page: Domestic Flights" field group (one tab per section).
 *
 * @package PakQurtubaTravels
 */
defined('ABSPATH') || exit;
get_header();
while (have_posts()) :
	the_post();
	get_template_part('template-parts/sections/shared-page-hero-hero-3', null, ['prefix' => 'hero', 'a' => ['a0' => 'page-hero']]);
	get_template_part('template-parts/sections/domestic-flights-routes', null, ['prefix' => 'routes', 'a' => ['a0' => 'section']]);
	get_template_part('template-parts/sections/domestic-flights-northern-areas', null, ['prefix' => 'northern_areas', 'a' => ['a0' => 'section section--alt', 'a1' => 'northern-tours']]);
	get_template_part('template-parts/sections/domestic-flights-why-book-us', null, ['prefix' => 'why_book_us', 'a' => ['a0' => 'section']]);
	get_template_part('template-parts/sections/domestic-flights-baggage-check', null, ['prefix' => 'baggage_check', 'a' => ['a0' => 'section section--alt']]);
	get_template_part('template-parts/sections/shared-section-works', null, ['prefix' => 'works', 'a' => ['a0' => 'section']]);
	get_template_part('template-parts/sections/domestic-flights-questions', null, ['prefix' => 'questions', 'a' => ['a0' => 'section section--alt']]);
	get_template_part('template-parts/sections/domestic-flights-request-domestic-flight', null, ['prefix' => 'request_domestic_flight', 'a' => ['a0' => 'section', 'a1' => 'domestic-enquiry', 'a2' => 'df']]);
endwhile;
get_footer();

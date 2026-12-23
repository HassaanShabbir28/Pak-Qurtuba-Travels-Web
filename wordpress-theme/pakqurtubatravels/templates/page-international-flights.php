<?php
/**
 * Template Name: International Flights
 * Template Post Type: page
 *
 * Sections are edited in the "Page: International Flights" field group (one tab per section).
 *
 * @package PakQurtubaTravels
 */
defined('ABSPATH') || exit;
get_header();
while (have_posts()) :
	the_post();
	get_template_part('template-parts/sections/shared-page-hero-hero-3', null, ['prefix' => 'hero', 'a' => ['a0' => 'page-hero']]);
	get_template_part('template-parts/sections/international-flights-popular-routes', null, ['prefix' => 'popular_routes', 'a' => ['a0' => 'section']]);
	get_template_part('template-parts/sections/international-flights-search', null, ['prefix' => 'search', 'a' => ['a0' => 'section section--alt']]);
	get_template_part('template-parts/sections/international-flights-ticket-types', null, ['prefix' => 'ticket_types', 'a' => ['a0' => 'section']]);
	get_template_part('template-parts/sections/international-flights-good-know', null, ['prefix' => 'good_know', 'a' => ['a0' => 'section section--alt']]);
	get_template_part('template-parts/sections/international-flights-changes-cancellations', null, ['prefix' => 'changes_cancellations', 'a' => ['a0' => 'section']]);
	get_template_part('template-parts/sections/shared-section-works', null, ['prefix' => 'works', 'a' => ['a0' => 'section section--alt']]);
	get_template_part('template-parts/sections/international-flights-questions', null, ['prefix' => 'questions', 'a' => ['a0' => 'section']]);
	get_template_part('template-parts/sections/international-flights-request-flight-quote', null, ['prefix' => 'request_flight_quote', 'a' => ['a0' => 'section section--alt', 'a1' => 'flight-enquiry', 'a2' => 'if']]);
	get_template_part('template-parts/sections/international-flights-need-hotel-or', null, ['prefix' => 'need_hotel_or', 'a' => ['a0' => 'section']]);
endwhile;
get_footer();

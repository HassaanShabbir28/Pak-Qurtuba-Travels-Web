<?php
/**
 * Template Name: Home
 * Template Post Type: page
 *
 * Sections are edited in the "Page: Home" field group (one tab per section).
 *
 * @package PakQurtubaTravels
 */
defined('ABSPATH') || exit;
get_header();
while (have_posts()) :
	the_post();
	get_template_part('template-parts/sections/home-hero', null, ['prefix' => 'hero', 'a' => ['a0' => 'hero', 'a1' => 'hero-title', 'a2' => 'hero-title', 'a3' => 'quick-quote', 'a4' => 'airports', 'a5' => 'hotel-cities']]);
	get_template_part('template-parts/sections/home-pak-qurtuba-travels', null, ['prefix' => 'pak_qurtuba_travels', 'a' => ['a0' => 'facts']]);
	get_template_part('template-parts/sections/home-arrange', null, ['prefix' => 'arrange', 'a' => ['a0' => 'section services-index', 'a1' => 'services-title', 'a2' => 'services-title', 'a3' => 'sx-hajj', 'a4' => 'sx-umrah', 'a5' => 'sx-intl', 'a6' => 'sx-domestic', 'a7' => 'sx-visa', 'a8' => 'sx-hotel', 'a9' => 'sx-transport', 'a10' => 'sx-holiday', 'a11' => 'sx-group']]);
	get_template_part('template-parts/sections/home-hajj-umrah', null, ['prefix' => 'hajj_umrah', 'a' => ['a0' => 'section on-dark packages', 'a1' => 'packages-title', 'a2' => 'packages-title', 'a3' => 'pk-umrah', 'a4' => 'pk-tab-umrah', 'a5' => 'pk-hajj', 'a6' => 'pk-tab-hajj']]);
	get_template_part('template-parts/calculator/home-section');
	get_template_part('template-parts/sections/home-booking-works', null, ['prefix' => 'booking_works', 'a' => ['a0' => 'section steps', 'a1' => 'steps-title', 'a2' => 'steps-title']]);
	get_template_part('template-parts/sections/home-flights', null, ['prefix' => 'flights', 'a' => ['a0' => 'section on-dark routes', 'a1' => 'routes-title', 'a2' => 'routes-title']]);
	get_template_part('template-parts/sections/home-holidays-tours', null, ['prefix' => 'holidays_tours', 'a' => ['a0' => 'section destinations', 'a1' => 'dest-title', 'a2' => 'dest-title']]);
	get_template_part('template-parts/sections/home-visa-services', null, ['prefix' => 'visa_services', 'a' => ['a0' => 'section section--alt visa-band', 'a1' => 'visa-title', 'a2' => 'visa-title']]);
	get_template_part('template-parts/sections/home-about-pak-qurtuba', null, ['prefix' => 'about_pak_qurtuba', 'a' => ['a0' => 'section story', 'a1' => 'story-title', 'a2' => 'story-title']]);
	get_template_part('template-parts/sections/home-testimonials', null, ['prefix' => 'testimonials', 'a' => ['a0' => 'section section--alt testimonials', 'a1' => 'reviews-title', 'a2' => 'reviews-title']]);
	get_template_part('template-parts/sections/home-travel-guides', null, ['prefix' => 'travel_guides', 'a' => ['a0' => 'section guides', 'a1' => 'guides-title', 'a2' => 'guides-title']]);
	get_template_part('template-parts/sections/home-questions', null, ['prefix' => 'questions', 'a' => ['a0' => 'section section--alt faq-home', 'a1' => 'faq-title', 'a2' => 'faq-title']]);
	get_template_part('template-parts/sections/home-get-quote', null, ['prefix' => 'get_quote', 'a' => ['a0' => 'section enquire', 'a1' => 'enquire', 'a2' => 'enquire-title', 'a3' => 'enquire-title', 'a4' => 'e']]);
endwhile;
get_footer();

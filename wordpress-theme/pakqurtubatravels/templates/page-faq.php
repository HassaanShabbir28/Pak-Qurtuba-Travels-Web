<?php
/**
 * Template Name: FAQ
 * Template Post Type: page
 *
 * Sections are edited in the "Page: FAQ" field group (one tab per section).
 *
 * @package PakQurtubaTravels
 */
defined('ABSPATH') || exit;
get_header();
while (have_posts()) :
	the_post();
	get_template_part('template-parts/sections/faq-hero', null, ['prefix' => 'hero', 'a' => ['a0' => 'page-hero']]);
	get_template_part('template-parts/sections/faq-browse-by-topic', null, ['prefix' => 'browse_by_topic', 'a' => ['a0' => 'section', 'a1' => 'faq-topics-title', 'a2' => 'faq-topics-title', 'a3' => 'faq-topics-title', 'a4' => 'booking', 'a5' => 'booking-title', 'a6' => 'booking-title', 'a7' => 'umrah', 'a8' => 'umrah-title', 'a9' => 'umrah-title', 'a10' => 'hajj', 'a11' => 'hajj-title', 'a12' => 'hajj-title', 'a13' => 'flights', 'a14' => 'flights-title', 'a15' => 'flights-title', 'a16' => 'visas', 'a17' => 'visas-title', 'a18' => 'visas-title', 'a19' => 'hotels', 'a20' => 'hotels-title', 'a21' => 'hotels-title', 'a22' => 'changes', 'a23' => 'changes-title', 'a24' => 'changes-title']]);
	get_template_part('template-parts/sections/faq-read-more', null, ['prefix' => 'read_more', 'a' => ['a0' => 'section section--alt', 'a1' => 'faq-more-title', 'a2' => 'faq-more-title']]);
	get_template_part('template-parts/sections/faq-still-have-question', null, ['prefix' => 'still_have_question', 'a' => ['a0' => 'section', 'a1' => 'faq-cta-title', 'a2' => 'faq-cta-title']]);
endwhile;
get_footer();

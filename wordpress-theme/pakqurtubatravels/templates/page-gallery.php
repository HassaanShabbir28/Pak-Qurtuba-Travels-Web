<?php
/**
 * Template Name: Gallery
 * Template Post Type: page
 *
 * Sections are edited in the "Page: Gallery" field group (one tab per section).
 *
 * @package PakQurtubaTravels
 */
defined('ABSPATH') || exit;
get_header();
while (have_posts()) :
	the_post();
	get_template_part('template-parts/sections/gallery-hero', null, ['prefix' => 'hero', 'a' => ['a0' => 'page-hero', 'a1' => 'gallery-title', 'a2' => 'gallery-title']]);
	get_template_part('template-parts/sections/gallery-photos', null, ['prefix' => 'photos', 'a' => ['a0' => 'section', 'a1' => 'photos-title', 'a2' => 'photos-title']]);
	get_template_part('template-parts/sections/gallery-videos', null, ['prefix' => 'videos', 'a' => ['a0' => 'section section--alt', 'a1' => 'videos-title', 'a2' => 'videos-title']]);
	get_template_part('template-parts/sections/shared-section-seen-somewhere-would', null, ['prefix' => 'seen_somewhere_would', 'a' => ['a0' => 'section']]);
endwhile;
get_footer();

<?php
/**
 * Template Name: Hajj Packages
 * Template Post Type: page
 *
 * Sections are edited in the "Page: Hajj Packages" field group (one tab per section).
 *
 * @package PakQurtubaTravels
 */
defined('ABSPATH') || exit;
get_header();
while (have_posts()) :
	the_post();
	get_template_part('template-parts/sections/shared-page-hero-hero-4', null, ['prefix' => 'hero', 'a' => ['a0' => 'page-hero']]);
	get_template_part('template-parts/sections/hajj-packages-routes-hajj', null, ['prefix' => 'routes_hajj', 'a' => ['a0' => 'section', 'a1' => 'types-title', 'a2' => 'types-title']]);
	get_template_part('template-parts/sections/hajj-packages-packages', null, ['prefix' => 'packages', 'a' => ['a0' => 'section section--alt', 'a1' => 'pk-title', 'a2' => 'pk-title']]);
	get_template_part('template-parts/sections/hajj-packages-days-hajj', null, ['prefix' => 'days_hajj', 'a' => ['a0' => 'section', 'a1' => 'days-title', 'a2' => 'days-title']]);
	get_template_part('template-parts/sections/shared-section-preparation', null, ['prefix' => 'preparation', 'a' => ['a0' => 'section section--alt', 'a1' => 'prep-title', 'a2' => 'prep-title']]);
	get_template_part('template-parts/sections/hajj-packages-documents', null, ['prefix' => 'documents', 'a' => ['a0' => 'section', 'a1' => 'docs-title', 'a2' => 'docs-title']]);
	get_template_part('template-parts/sections/shared-section-works-2', null, ['prefix' => 'works', 'a' => ['a0' => 'section section--alt', 'a1' => 'steps-title', 'a2' => 'steps-title']]);
	get_template_part('template-parts/sections/hajj-packages-questions', null, ['prefix' => 'questions', 'a' => ['a0' => 'section', 'a1' => 'faq-title', 'a2' => 'faq-title']]);
	get_template_part('template-parts/sections/shared-section-register-interest-hajj', null, ['prefix' => 'register_interest_hajj', 'a' => ['a0' => 'section section--alt', 'a1' => 'enquire', 'a2' => 'enquire-title', 'a3' => 'hf']]);
	get_template_part('template-parts/sections/shared-section-questions-about-hajj', null, ['prefix' => 'questions_about_hajj', 'a' => ['a0' => 'section', 'a1' => 'cta-title', 'a2' => 'cta-title']]);
endwhile;
get_footer();

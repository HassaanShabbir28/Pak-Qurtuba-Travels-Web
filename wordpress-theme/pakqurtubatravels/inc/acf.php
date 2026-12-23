<?php
/**
 * ACF Pro: Theme Options page and field group storage.
 *
 * Field groups live in the database (so they show and can be edited under ACF > Field Groups)
 * and are also saved as JSON in /acf-json for version control.
 *
 * @package PakQurtubaTravels
 */

defined('ABSPATH') || exit;

add_filter('acf/settings/save_json', fn() => PQ_DIR . '/acf-json');
add_filter('acf/settings/load_json', function ($paths) {
	$paths[] = PQ_DIR . '/acf-json';
	return $paths;
});

add_action('acf/init', function () {
	if (!function_exists('acf_add_options_page')) return;
	acf_add_options_page([
		'page_title' => 'Theme Options',
		'menu_title' => 'Theme Options',
		'menu_slug'  => 'pq-theme-options',
		'capability' => 'edit_theme_options',
		'icon_url'   => 'dashicons-admin-customizer',
		'position'   => 59,
		'redirect'   => false,
		'post_id'    => 'option',
		'autoload'   => true,
		'update_button' => 'Save options',
	]);
});

/** Notice when ACF Pro or Contact Form 7 is missing. */
add_action('admin_notices', function () {
	$missing = [];
	if (!class_exists('ACF')) $missing[] = 'Advanced Custom Fields Pro';
	if (!defined('WPCF7_VERSION')) $missing[] = 'Contact Form 7';
	if ($missing) printf('<div class="notice notice-error"><p><strong>Pak Qurtuba Travels theme:</strong> please activate %s.</p></div>', esc_html(implode(' and ', $missing)));
});

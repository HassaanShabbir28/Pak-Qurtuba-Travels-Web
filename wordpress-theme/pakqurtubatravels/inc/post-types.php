<?php
/**
 * Post types: Packages (with Package Types), Reviews and Leads.
 *
 * @package PakQurtubaTravels
 */

defined('ABSPATH') || exit;

add_action('init', function () {
	register_post_type('package', [
		'labels' => [
			'name' => 'Packages', 'singular_name' => 'Package', 'add_new_item' => 'Add new package', 'edit_item' => 'Edit package',
			'all_items' => 'All packages', 'menu_name' => 'Packages', 'view_item' => 'View package', 'search_items' => 'Search packages',
		],
		'description'   => 'Umrah and Hajj package detail pages.',
		'public'        => true,
		'has_archive'   => false,
		'rewrite'       => ['slug' => 'packages', 'with_front' => false],
		'menu_icon'     => 'dashicons-palmtree',
		'menu_position' => 21,
		'supports'      => ['title', 'thumbnail', 'page-attributes', 'revisions'],
		'show_in_rest'  => true,
	]);

	register_taxonomy('package_type', ['package'], [
		'labels' => ['name' => 'Package Types', 'singular_name' => 'Package Type', 'menu_name' => 'Package Types', 'add_new_item' => 'Add package type'],
		'public'            => false,
		'show_ui'           => true,
		'show_admin_column' => true,
		'hierarchical'      => true,
		'rewrite'           => false,
		'show_in_rest'      => true,
	]);

	register_post_type('review', [
		'labels' => [
			'name' => 'Reviews', 'singular_name' => 'Review', 'add_new_item' => 'Add new review', 'edit_item' => 'Edit review',
			'all_items' => 'All reviews', 'menu_name' => 'Reviews',
		],
		'description'         => 'Customer reviews shown on the homepage and the Customer Reviews page.',
		'public'              => false,
		'show_ui'             => true,
		'menu_icon'           => 'dashicons-format-quote',
		'menu_position'       => 22,
		'supports'            => ['title', 'page-attributes'],
		'exclude_from_search' => true,
	]);

	register_post_type('pq_lead', [
		'labels' => [
			'name' => 'Leads', 'singular_name' => 'Lead', 'all_items' => 'All leads', 'menu_name' => 'Leads', 'edit_item' => 'Lead details',
			'search_items' => 'Search leads', 'not_found' => 'No leads yet. Every website form submission appears here.',
		],
		'description'         => 'Every form submitted on the website, with all details.',
		'public'              => false,
		'show_ui'             => true,
		'menu_icon'           => 'dashicons-groups',
		'menu_position'       => 3,
		'supports'            => ['title'],
		'capability_type'     => 'post',
		'capabilities'        => ['create_posts' => 'do_not_allow'],
		'map_meta_cap'        => true,
		'exclude_from_search' => true,
	]);
});

/** Review list: show the service and the order. */
add_filter('manage_review_posts_columns', fn($c) => ['cb' => $c['cb'], 'title' => 'Review', 'service' => 'Service', 'menu_order' => 'Order']);
add_action('manage_review_posts_custom_column', function ($col, $id) {
	if ($col === 'service') echo esc_html((string) get_field('review_service', $id));
	if ($col === 'menu_order') echo (int) get_post_field('menu_order', $id);
}, 10, 2);

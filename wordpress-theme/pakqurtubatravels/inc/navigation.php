<?php
/**
 * Menus printed with the static header, drawer and footer markup.
 *
 * Header menu: top level items with sub items become dropdowns. Give a top level item the CSS
 * class "mega" for the wide Services dropdown (it shows the promo from Theme Options > Header),
 * and a sub item the class "mega__all" for the "See all" link. Icons come from the "Menu Icon"
 * field and the small grey line from the menu item's Description.
 *
 * @package PakQurtubaTravels
 */

defined('ABSPATH') || exit;

/** Menu items of a location, as a tree. */
function pq_menu_tree($location) {
	$locations = get_nav_menu_locations();
	if (empty($locations[$location])) return [];
	$items = wp_get_nav_menu_items($locations[$location]) ?: [];
	_wp_menu_item_classes_by_context($items);
	$by = [];
	foreach ($items as $item) {
		$item->kids = [];
		$by[$item->ID] = $item;
	}
	$tree = [];
	foreach ($items as $item) {
		if ($item->menu_item_parent && isset($by[$item->menu_item_parent])) $by[$item->menu_item_parent]->kids[] = $item;
		else $tree[] = $item;
	}
	return $tree;
}

function pq_menu_current($item) {
	return $item->current || in_array('current-menu-item', (array) $item->classes, true) ? ' aria-current="page"' : '';
}

function pq_menu_icon($item) {
	$icon = function_exists('get_field') ? get_field('menu_icon', $item) : '';
	return $icon ? '<svg class="icon" aria-hidden="true"><use href="#i-' . esc_attr($icon) . '"/></svg>' : '';
}

function pq_menu_target($item) {
	return $item->target ? ' target="' . esc_attr($item->target) . '" rel="noopener"' : '';
}

/** Desktop navigation. */
function pq_primary_nav() {
	echo '<ul class="nav__list" role="list">';
	foreach (pq_menu_tree('primary') as $item) {
		if (!$item->kids) {
			printf('<li class="nav__item"><a class="nav__link%s" href="%s"%s%s>%s</a></li>', in_array('nav-highlight', (array) $item->classes, true) ? ' nav__link--highlight' : '', esc_url($item->url), pq_menu_current($item), pq_menu_target($item), esc_html($item->title));
			continue;
		}
		$id = 'dd-' . sanitize_title($item->title);
		$mega = in_array('mega', (array) $item->classes, true);
		echo '<li class="nav__item">';
		printf('<button class="nav__trigger" type="button" aria-expanded="false" aria-controls="%s"> %s <svg class="icon" aria-hidden="true"><use href="#i-chevron-down"/></svg></button>', esc_attr($id), esc_html($item->title));
		printf('<div class="dropdown%s" id="%s">', $mega ? ' dropdown--mega' : '', esc_attr($id));
		$all = null;
		foreach ($item->kids as $kid) {
			if (in_array('mega__all', (array) $kid->classes, true)) { $all = $kid; continue; }
			printf(
				'<a class="dropdown__link" href="%s"%s%s>%s<span class="dropdown__title">%s</span><span class="dropdown__desc">%s</span></a>',
				esc_url($kid->url), pq_menu_current($kid), pq_menu_target($kid), pq_menu_icon($kid), esc_html($kid->title), esc_html($kid->description)
			);
		}
		if ($mega) {
			$link = pq_opt('header_promo_link');
			if ($link) {
				echo '<a class="mega__promo"'; pq_link_attrs($link); echo '>';
				pq_picture(pq_opt('header_promo_image'), ['alt' => '', 'sizes' => '250px']);
				echo '<span class="mega__promo-body"><strong>'; pq_h(pq_opt('header_promo_title')); echo '</strong><span>'; pq_h(pq_opt('header_promo_text')); echo '</span></span></a>';
			}
		}
		if ($all) printf('<a class="mega__all" href="%s"%s>%s <svg class="icon" aria-hidden="true"><use href="#i-arrow-right"/></svg></a>', esc_url($all->url), pq_menu_current($all), esc_html($all->title));
		echo '</div></li>';
	}
	echo '</ul>';
}

/** Mobile drawer navigation. */
function pq_drawer_nav() {
	foreach (pq_menu_tree('drawer') as $item) {
		if (!$item->kids) {
			printf('<a class="drawer__link%s" href="%s"%s>%s</a>', in_array('nav-highlight', (array) $item->classes, true) ? ' drawer__link--highlight' : '', esc_url($item->url), pq_menu_target($item), esc_html($item->title));
			continue;
		}
		printf('<details class="drawer__group"><summary>%s <svg class="icon" aria-hidden="true"><use href="#i-chevron-down"/></svg></summary><div class="drawer__sub">', esc_html($item->title));
		foreach ($item->kids as $kid) printf('<a href="%s"%s>%s</a>', esc_url($kid->url), pq_menu_target($kid), esc_html($kid->title));
		echo '</div></details>';
	}
}

/** Simple list of links (footer columns, legal links). */
function pq_menu_list($location) {
	foreach (pq_menu_tree($location) as $item) {
		printf('<li><a href="%s"%s>%s</a></li>', esc_url($item->url), pq_menu_target($item), esc_html($item->title));
	}
}

/** Plain links (404 popular pages). */
function pq_menu_links($location) {
	foreach (pq_menu_tree($location) as $item) printf('<a href="%s">%s</a>', esc_url($item->url), esc_html($item->title));
}

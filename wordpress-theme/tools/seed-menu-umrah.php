<?php
// 28 Dec 2026 (owner): calculator moves from the menu to a header button; "Umrah" becomes a dropdown
// with the Umrah packages page, the Ramadan 2027 packages and the calculator. Popup shows on every load.
$calc = get_page_by_path('package-calculator');
$umrah = get_page_by_path('umrah-packages');
$pk = [];
foreach (['value' => 'Value', 'gold' => 'Gold', 'diamond' => 'Diamond', 'platinum' => 'Platinum'] as $k => $n) {
	$p = get_posts(['post_type' => 'package', 'name' => 'ramadan-umrah-2027-' . $k, 'numberposts' => 1]);
	if ($p) $pk[$n] = $p[0]->ID;
}
$desc = ['Value' => 'From PKR 305,000 per person', 'Gold' => 'From PKR 335,000 per person', 'Diamond' => 'From PKR 405,000 per person', 'Platinum' => 'Our closest hotels to the Haram'];
foreach (['primary', 'drawer'] as $loc) {
	$menu = get_nav_menu_locations()[$loc] ?? 0;
	if (!$menu) continue;
	$items = wp_get_nav_menu_items($menu);
	foreach ($items as $it) if (in_array('nav-highlight', (array) $it->classes, true)) { wp_delete_post($it->ID, true); echo "$loc: removed calculator item\n"; }
	$top = null;
	foreach ($items as $it) if (!$it->menu_item_parent && in_array($it->title, ['Umrah', 'Umrah packages'], true)) $top = $it;
	if (!$top) continue;
	if (array_filter($items, fn($i) => (int) $i->menu_item_parent === $top->ID)) { echo "$loc: dropdown exists\n"; continue; }
	wp_update_nav_menu_item($menu, $top->ID, ['menu-item-title' => $top->title, 'menu-item-type' => 'custom', 'menu-item-url' => '#', 'menu-item-status' => 'publish', 'menu-item-position' => $top->menu_order]);
	$kids = [['All Umrah packages', 'page', $umrah->ID, 'Family, premium and essential Umrah packages', 'kaaba']];
	foreach ($pk as $n => $id) $kids[] = ["Ramadan 2027 $n", 'package', $id, $desc[$n], 'mosque'];
	$kids[] = ['Package Calculator', 'page', $calc->ID, 'Work out the cost for your family', 'ticket'];
	foreach ($kids as $i => [$title, $obj, $oid, $d, $icon]) {
		$nid = wp_update_nav_menu_item($menu, 0, ['menu-item-title' => $title, 'menu-item-type' => 'post_type', 'menu-item-object' => $obj, 'menu-item-object-id' => $oid, 'menu-item-parent-id' => $top->ID, 'menu-item-description' => $d, 'menu-item-status' => 'publish', 'menu-item-position' => $top->menu_order + $i + 1]);
		if (function_exists('update_field') && !is_wp_error($nid)) update_field('menu_icon', $icon, $nid);
	}
	echo "$loc: Umrah dropdown made\n";
}
update_field('field_pqpop_popup_frequency', 'always', 'option');
echo "popup: every load\n";

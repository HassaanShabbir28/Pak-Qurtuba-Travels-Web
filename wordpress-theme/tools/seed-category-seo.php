<?php
/**
 * Yoast titles and descriptions for the blog categories (editable later in wp-admin > Posts > Categories).
 * Run once per site: wp eval-file seed-category-seo.php. Values someone already typed are kept.
 */
defined('ABSPATH') || exit;
$seo = [
	'umrah'   => ['Umrah Travel Guides and Planning Tips', 'Practical Umrah guides from our travel team: how to perform each step, what to pack, when to travel and how to choose a package that suits your family.'],
	'visas'   => ['Visa Guides and Document Checklists', 'Clear visa guides for travellers from Pakistan: which documents to prepare, how long processing can take and the common mistakes that delay applications.'],
	'flights' => ['Flight Booking Guides and Fare Tips', 'Helpful advice on booking flights from Pakistan: when to buy, how fares and baggage rules work and what to check before you confirm your airline ticket.'],
	'hotels'  => ['Hotel Guides for Makkah and Madinah', 'Hotel guides for Makkah and Madinah: how walking distance, room type and travel season affect your stay, and the questions to ask before you book a room.'],
];
foreach ($seo as $slug => [$title, $desc]) {
	$t = get_term_by('slug', $slug, 'category');
	if (!$t) { echo "missing $slug\n"; continue; }
	$full = strlen("$title | Pak Qurtuba Travels");
	if ($full < 50 || $full > 60 || strlen($desc) < 140 || strlen($desc) > 160) { echo "length $slug $full " . strlen($desc) . "\n"; continue; }
	$old = (array) WPSEO_Taxonomy_Meta::get_term_meta($t, 'category');
	$new = [];
	if (empty($old['wpseo_title'])) $new['wpseo_title'] = "$title %%page%% | Pak Qurtuba Travels";
	if (empty($old['wpseo_desc'])) $new['wpseo_desc'] = $desc;
	if ($new) {
		WPSEO_Taxonomy_Meta::set_values($t->term_id, 'category', $new);
		do_action('edited_term', $t->term_id, $t->term_taxonomy_id, 'category', []); // refreshes Yoast's index
	}
	echo "$slug " . ($new ? 'saved' : 'kept') . " $full " . strlen($desc) . "\n";
}

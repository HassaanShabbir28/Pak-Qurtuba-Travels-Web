<?php
// One-off clean up (28 Dec 2026): the first seed run treated poster attachments 2791-2793 as packages.
foreach ([2791, 2792, 2793] as $id) {
	if (get_post_type($id) !== 'attachment') continue;
	foreach (['_pq_crumbs', '_pq_body_class', '_yoast_wpseo_title', '_yoast_wpseo_metadesc', '_yoast_wpseo_opengraph-image-id', '_thumbnail_id', 'hero_image', '_hero_image'] as $k) delete_post_meta($id, $k);
	wp_delete_object_term_relationships($id, 'package_type');
	$src = basename((string) get_post_meta($id, '_pq_source', true), '.webp');
	wp_update_post(['ID' => $id, 'post_name' => $src . '-poster']);
	echo "cleaned $id\n";
}

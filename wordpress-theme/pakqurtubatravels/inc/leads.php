<?php
/**
 * Leads: every website form submission is saved with all its details, the form name,
 * the page it came from and the time. A repeat submission is saved as a new lead.
 *
 * @package PakQurtubaTravels
 */

defined('ABSPATH') || exit;

/** Field labels of a CF7 form, read from its <label for> tags: [input name => label]. */
function pq_form_labels($form) {
	$html = $form->prop('form');
	$ids = [];
	preg_match_all('~<(?:input|select|textarea)\b[^>]*>~i', $html, $tags);
	foreach ($tags[0] as $t) {
		if (preg_match('~\bid="([^"]+)"~', $t, $i) && preg_match('~\bname="([^"]+)"~', $t, $n)) $ids[$i[1]] = $n[1];
	}
	$labels = [];
	preg_match_all('~<label[^>]*\bfor="([^"]+)"[^>]*>(.*?)</label>~is', $html, $ls, PREG_SET_ORDER);
	foreach ($ls as $l) {
		if (isset($ids[$l[1]]) && !isset($labels[$ids[$l[1]]])) $labels[$ids[$l[1]]] = trim(wp_strip_all_tags($l[2]));
	}
	preg_match_all('~aria-label="([^"]+)"[^>]*>\s*(?:<[^>]+>\s*)*<input[^>]*name="([^"]+)"~is', $html, $groups, PREG_SET_ORDER);
	foreach ($groups as $g) if (!isset($labels[$g[2]])) $labels[$g[2]] = $g[1];
	return $labels;
}

add_action('wpcf7_before_send_mail', function ($form) {
	$sub = WPCF7_Submission::get_instance();
	if (!$sub) return;
	$data = $sub->get_posted_data();
	$labels = pq_form_labels($form);
	$fields = [];
	foreach ($data as $name => $value) {
		$value = is_array($value) ? implode(', ', array_filter(array_map('strval', $value))) : (string) $value;
		if ($value === '' || strpos((string) $name, 'pq_') === 0) continue; // bot-check fields, not customer data
		if (preg_match('/^\d{4}-\d{2}$/', $value)) $value = date('F Y', strtotime($value . '-01'));
		$label = $labels[$name] ?? ucwords(str_replace(['_', '-'], ' ', $name));
		if (isset($fields[$label])) $label .= ' (' . $name . ')';
		$fields[$label] = sanitize_textarea_field($value);
	}
	$page_id = (int) $sub->get_meta('container_post_id');
	$url     = (string) $sub->get_meta('url');
	$name    = $data['name'] ?? $data['full_name'] ?? $data['your-name'] ?? '';
	$phone   = $data['phone'] ?? $data['whatsapp'] ?? '';
	$email   = $data['email'] ?? '';

	$lead = wp_insert_post([
		'post_type'   => 'pq_lead',
		'post_status' => 'publish',
		'post_title'  => trim(($name ?: 'Website enquiry') . ' · ' . $form->title()),
	]);
	if (!$lead || is_wp_error($lead)) return;
	update_post_meta($lead, '_pq_form_id', $form->id());
	update_post_meta($lead, '_pq_form_title', $form->title());
	update_post_meta($lead, '_pq_page_id', $page_id);
	update_post_meta($lead, '_pq_page_title', $page_id ? get_the_title($page_id) : '');
	update_post_meta($lead, '_pq_page_url', $url ?: ($page_id ? get_permalink($page_id) : ''));
	update_post_meta($lead, '_pq_name', sanitize_text_field((string) $name));
	update_post_meta($lead, '_pq_phone', sanitize_text_field((string) $phone));
	update_post_meta($lead, '_pq_email', sanitize_email((string) $email));
	update_post_meta($lead, '_pq_fields', $fields);
	update_post_meta($lead, '_pq_ip', sanitize_text_field((string) $sub->get_meta('remote_ip')));
});

/* ---------- admin list ---------- */

add_filter('manage_pq_lead_posts_columns', fn() => [
	'cb' => '<input type="checkbox">', 'title' => 'Lead', 'pq_phone' => 'Phone', 'pq_email' => 'Email', 'pq_form' => 'Form', 'pq_page' => 'Page', 'pq_date' => 'Received',
]);
add_action('manage_pq_lead_posts_custom_column', function ($col, $id) {
	switch ($col) {
		case 'pq_phone':
			$p = get_post_meta($id, '_pq_phone', true);
			if ($p) printf('<a href="tel:%s">%s</a>', esc_attr(preg_replace('/[^0-9+]/', '', $p)), esc_html($p));
			break;
		case 'pq_email':
			$e = get_post_meta($id, '_pq_email', true);
			if ($e) printf('<a href="mailto:%1$s">%1$s</a>', esc_html($e));
			break;
		case 'pq_form':
			echo esc_html(get_post_meta($id, '_pq_form_title', true));
			break;
		case 'pq_page':
			$u = get_post_meta($id, '_pq_page_url', true);
			$t = get_post_meta($id, '_pq_page_title', true) ?: $u;
			if ($u) printf('<a href="%s" target="_blank" rel="noopener">%s</a>', esc_url($u), esc_html($t));
			break;
		case 'pq_date':
			echo esc_html(get_the_date('j M Y, g:i a', $id));
			break;
	}
}, 10, 2);
add_filter('manage_edit-pq_lead_sortable_columns', fn($c) => $c + ['pq_date' => 'date']);

/** Filter leads by form. */
add_action('restrict_manage_posts', function ($type) {
	if ($type !== 'pq_lead') return;
	$forms = get_posts(['post_type' => 'wpcf7_contact_form', 'numberposts' => -1, 'orderby' => 'title', 'order' => 'ASC']);
	$cur = (int) ($_GET['pq_form'] ?? 0); // phpcs:ignore
	echo '<select name="pq_form"><option value="">All forms</option>';
	foreach ($forms as $f) printf('<option value="%d"%s>%s</option>', $f->ID, selected($cur, $f->ID, false), esc_html($f->post_title));
	echo '</select>';
	printf(' <a class="button" href="%s">Export CSV</a>', esc_url(wp_nonce_url(admin_url('admin-post.php?action=pq_leads_csv' . ($cur ? '&pq_form=' . $cur : '')), 'pq_leads_csv')));
});
add_action('pre_get_posts', function ($q) {
	if (!is_admin() || !$q->is_main_query() || $q->get('post_type') !== 'pq_lead') return;
	if (!empty($_GET['pq_form'])) $q->set('meta_query', [['key' => '_pq_form_id', 'value' => (int) $_GET['pq_form']]]); // phpcs:ignore
	if (!$q->get('orderby')) { $q->set('orderby', 'date'); $q->set('order', 'DESC'); }
});

/** Lead details box. */
add_action('add_meta_boxes_pq_lead', function () {
	add_meta_box('pq-lead', 'Lead details', function ($post) {
		$fields = (array) get_post_meta($post->ID, '_pq_fields', true);
		echo '<table class="widefat striped"><tbody>';
		$rows = [
			'Form' => get_post_meta($post->ID, '_pq_form_title', true),
			'Page' => get_post_meta($post->ID, '_pq_page_url', true),
			'Received' => get_the_date('j F Y, g:i a', $post),
		] + $fields;
		foreach ($rows as $k => $v) printf('<tr><th style="width:220px">%s</th><td>%s</td></tr>', esc_html($k), nl2br(esc_html((string) $v)));
		echo '</tbody></table>';
	}, 'pq_lead', 'normal', 'high');
	remove_meta_box('submitdiv', 'pq_lead', 'side');
});

/** New leads count in the menu. */
add_action('admin_menu', function () {
	global $menu;
	$since = (int) get_user_meta(get_current_user_id(), 'pq_leads_seen', true);
	$count = (int) (new WP_Query(['post_type' => 'pq_lead', 'date_query' => [['after' => gmdate('Y-m-d H:i:s', $since ?: 0), 'column' => 'post_date_gmt']], 'fields' => 'ids', 'posts_per_page' => 99]))->found_posts;
	if (!$count) return;
	foreach ($menu as &$item) {
		if (($item[2] ?? '') === 'edit.php?post_type=pq_lead') $item[0] .= ' <span class="awaiting-mod">' . $count . '</span>';
	}
}, 99);
add_action('load-edit.php', function () {
	if (($_GET['post_type'] ?? '') === 'pq_lead') update_user_meta(get_current_user_id(), 'pq_leads_seen', time()); // phpcs:ignore
});

/** CSV export. */
add_action('admin_post_pq_leads_csv', function () {
	if (!current_user_can('edit_posts') || !check_admin_referer('pq_leads_csv')) wp_die('Not allowed');
	$args = ['post_type' => 'pq_lead', 'numberposts' => -1, 'orderby' => 'date', 'order' => 'DESC'];
	if (!empty($_GET['pq_form'])) $args['meta_query'] = [['key' => '_pq_form_id', 'value' => (int) $_GET['pq_form']]];
	$leads = get_posts($args);
	$keys = [];
	foreach ($leads as $l) $keys += array_flip(array_keys((array) get_post_meta($l->ID, '_pq_fields', true)));
	$keys = array_keys($keys);
	header('Content-Type: text/csv; charset=utf-8');
	header('Content-Disposition: attachment; filename=leads-' . gmdate('Y-m-d') . '.csv');
	$out = fopen('php://output', 'w');
	fputcsv($out, array_merge(['Received', 'Form', 'Page'], $keys));
	foreach ($leads as $l) {
		$f = (array) get_post_meta($l->ID, '_pq_fields', true);
		fputcsv($out, array_merge([get_the_date('Y-m-d H:i', $l), get_post_meta($l->ID, '_pq_form_title', true), get_post_meta($l->ID, '_pq_page_url', true)], array_map(fn($k) => $f[$k] ?? '', $keys)));
	}
	exit;
});

/* ---------- link to the CRM (only where the CRM plugin is active) ---------- */

/** The CRM leads page. */
function pq_crm_leads_url() {
	return home_url('/' . PQT_CRM_SLUG . '/leads/');
}

/** CRM search link for one saved enquiry: by email, otherwise by name. */
function pq_lead_crm_link($id) {
	if (!defined('PQT_CRM_SLUG')) return '';
	$q = get_post_meta($id, '_pq_email', true) ?: get_the_title($id);
	return add_query_arg(['view' => 'all', 'q' => $q], pq_crm_leads_url());
}

/** Notice on the Leads screens: these are copies, the work happens in the CRM. */
add_action('admin_notices', function () {
	if (!defined('PQT_CRM_SLUG')) return;
	$s = function_exists('get_current_screen') ? get_current_screen() : null;
	if (!$s || $s->post_type !== 'pq_lead') return;
	printf('<div class="notice notice-info"><p><strong>These are backup copies of website enquiries.</strong> Changes here do not reach the CRM. Assign, call, update and book leads in the <a href="%s">CRM</a>.</p></div>', esc_url(pq_crm_leads_url()));
});

/** "Open in CRM" link in the list and in the lead details box. */
add_filter('post_row_actions', function ($actions, $post) {
	if ($post->post_type === 'pq_lead' && ($u = pq_lead_crm_link($post->ID))) $actions['pq_crm'] = sprintf('<a href="%s">Open in CRM</a>', esc_url($u));
	return $actions;
}, 10, 2);
add_action('add_meta_boxes_pq_lead', function () {
	if (!defined('PQT_CRM_SLUG')) return;
	add_meta_box('pq-lead-crm', 'CRM', function ($post) {
		printf('<p>This is a backup copy. Work on this customer in the CRM.</p><p><a class="button button-primary" href="%s">Open in CRM</a></p>', esc_url(pq_lead_crm_link($post->ID)));
	}, 'pq_lead', 'side', 'high');
});

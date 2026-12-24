<?php
/**
 * Small shared helpers.
 *
 * @package PqtCrm
 */

defined('ABSPATH') || exit;

/** Full URL of a CRM page, e.g. pqt_crm_url('team'). */
function pqt_crm_url($page = '') {
	return home_url('/' . PQT_CRM_SLUG . '/' . ($page ? trim($page, '/') . '/' : ''));
}

/** Visitor IP, for rate limiting and the activity log. */
function pqt_crm_ip() {
	return sanitize_text_field(wp_unslash($_SERVER['REMOTE_ADDR'] ?? ''));
}

/** Escape and echo. */
function pqt_e($text) {
	echo esc_html($text);
}

/** Load a template with variables. */
function pqt_crm_view($name, array $vars = []) {
	extract($vars, EXTR_SKIP); // phpcs:ignore
	include PQT_CRM_DIR . 'templates/' . $name . '.php';
}

/** Initials for avatars. */
function pqt_crm_initials($name) {
	$parts = preg_split('/\s+/', trim((string) $name));
	$i = strtoupper(substr($parts[0] ?? '', 0, 1) . substr($parts[1] ?? '', 0, 1));
	return $i ?: '?';
}

/** Time in the site's timezone, human friendly. */
function pqt_crm_when($mysql_gmt) {
	if (!$mysql_gmt) return 'Never';
	$ts = strtotime($mysql_gmt . ' UTC');
	$diff = time() - $ts;
	if ($diff < 60) return 'Just now';
	if ($diff < 3600) return floor($diff / 60) . ' min ago';
	if ($diff < 86400) return floor($diff / 3600) . ' h ago';
	return wp_date('j M Y, g:i a', $ts);
}

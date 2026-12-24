<?php
/**
 * "View their dashboard": the Supervisor can open anyone's CRM dashboard; Admins can open anyone's
 * except the Supervisor's. A banner shows while viewing, with a button to return.
 *
 * The way back is a signed, short-lived cookie tied to both accounts, so it cannot be forged or
 * reused for another account. Start and return are both logged.
 *
 * @package PqtCrm
 */

defined('ABSPATH') || exit;

const PQT_CRM_VIEWAS_COOKIE = 'pqt_crm_viewas';
const PQT_CRM_VIEWAS_TTL    = 2 * HOUR_IN_SECONDS;

function pqt_crm_can_view_as(WP_User $target) {
	$actor = pqt_crm_user_role();
	if (!in_array($actor, ['pqt_super', 'pqt_admin'], true)) return false;
	if ($target->ID === get_current_user_id()) return false;
	$r = pqt_crm_user_role($target);
	if ($r === '' || $r === 'pqt_super') return false;
	return !get_user_meta($target->ID, 'pqt_deleted', true) && !get_user_meta($target->ID, 'pqt_disabled', true);
}

function pqt_crm_viewas_sign($actor, $target, $exp) {
	return hash_hmac('sha256', $actor . '|' . $target . '|' . $exp, wp_salt('auth'));
}

/** The original account while viewing as someone else, or null. */
function pqt_crm_viewing_as() {
	$raw = isset($_COOKIE[PQT_CRM_VIEWAS_COOKIE]) ? sanitize_text_field(wp_unslash($_COOKIE[PQT_CRM_VIEWAS_COOKIE])) : '';
	$p = explode('|', $raw);
	if (count($p) !== 4) return null;
	[$actor, $target, $exp, $sig] = $p;
	if ((int) $exp < time() || (int) $target !== get_current_user_id()) return null;
	if (!hash_equals(pqt_crm_viewas_sign((int) $actor, (int) $target, (int) $exp), $sig)) return null;
	$u = get_userdata((int) $actor);
	return $u ?: null;
}

function pqt_crm_viewas_cookie($value, $exp) {
	setcookie(PQT_CRM_VIEWAS_COOKIE, $value, ['expires' => $exp, 'path' => COOKIEPATH ?: '/', 'domain' => COOKIE_DOMAIN ?: '', 'secure' => is_ssl(), 'httponly' => true, 'samesite' => 'Lax']);
}

/** POST from the member page. */
function pqt_crm_start_view_as() {
	if (!isset($_POST['pqt_team_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['pqt_team_nonce'])), 'pqt_crm_team')) return 'Your session expired. Please try again.';
	$target = get_userdata(absint($_POST['user_id'] ?? 0));
	if (!$target || !pqt_crm_can_view_as($target)) return 'You cannot view this dashboard.';
	$actor = get_current_user_id();
	$exp = time() + PQT_CRM_VIEWAS_TTL;
	pqt_crm_log('view_as_start', 'Viewing as ' . $target->display_name, 'user', $target->ID, $actor);
	wp_clear_auth_cookie();
	wp_set_auth_cookie($target->ID, false, is_ssl());
	pqt_crm_viewas_cookie($actor . '|' . $target->ID . '|' . $exp . '|' . pqt_crm_viewas_sign($actor, $target->ID, $exp), $exp);
	wp_safe_redirect(pqt_crm_url());
	exit;
}

/** GET /crm/return/ : back to your own account. */
function pqt_crm_end_view_as() {
	$orig = pqt_crm_viewing_as();
	$target = get_current_user_id();
	if (!$orig || !isset($_GET['_wpnonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_GET['_wpnonce'])), 'pqt_crm_return')) {
		wp_safe_redirect(pqt_crm_url());
		exit;
	}
	wp_clear_auth_cookie();
	wp_set_auth_cookie($orig->ID, false, is_ssl());
	pqt_crm_viewas_cookie('', time() - 3600);
	pqt_crm_log('view_as_end', 'Returned from ' . (get_userdata($target)->display_name ?? 'an account'), 'user', $target, $orig->ID);
	wp_safe_redirect(add_query_arg('id', $target, pqt_crm_url('member')));
	exit;
}

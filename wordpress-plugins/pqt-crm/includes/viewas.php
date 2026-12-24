<?php
/**
 * "View their dashboard" (read only). The Supervisor can view anyone's CRM dashboard; Admins can
 * view anyone's except the Supervisor's. The viewer stays signed in as themselves: nothing is done
 * as the other person, and forms are switched off while viewing.
 *
 * Which dashboard is being viewed is held in a short-lived cookie signed for the viewer, so it
 * cannot be forged or reused by another account. Start and return are both logged.
 *
 * @package PqtCrm
 */

defined('ABSPATH') || exit;

const PQT_CRM_VIEWAS_COOKIE = 'pqt_crm_viewas';
const PQT_CRM_VIEWAS_TTL    = 2 * HOUR_IN_SECONDS;

function pqt_crm_can_view_as(WP_User $target) {
	$actor = pqt_crm_user_role(wp_get_current_user());
	if (!in_array($actor, ['pqt_super', 'pqt_admin'], true)) return false;
	if ($target->ID === get_current_user_id()) return false;
	$r = pqt_crm_user_role($target);
	if ($r === '' || $r === 'pqt_super') return false;
	return !get_user_meta($target->ID, 'pqt_deleted', true);
}

function pqt_crm_viewas_sign($actor, $target, $exp) {
	return hash_hmac('sha256', $actor . '|' . $target . '|' . $exp, wp_salt('auth'));
}

/** The member whose dashboard is being viewed, or null. */
function pqt_crm_viewed_user() {
	static $cache = false;
	if ($cache !== false) return $cache;
	$cache = null;
	$raw = isset($_COOKIE[PQT_CRM_VIEWAS_COOKIE]) ? sanitize_text_field(wp_unslash($_COOKIE[PQT_CRM_VIEWAS_COOKIE])) : '';
	$p = explode('|', $raw);
	if (count($p) !== 3 || !is_user_logged_in()) return null;
	[$target, $exp, $sig] = $p;
	if ((int) $exp < time()) return null;
	if (!hash_equals(pqt_crm_viewas_sign(get_current_user_id(), (int) $target, (int) $exp), $sig)) return null;
	$u = get_userdata((int) $target);
	if (!$u || !pqt_crm_can_view_as($u)) return null;
	return $cache = $u;
}

/** The account whose dashboard is shown: the viewed member, or yourself. */
function pqt_crm_subject() {
	return pqt_crm_viewed_user() ?: wp_get_current_user();
}

/** Capability check for what the dashboard shows (the viewed member's permissions while viewing). */
function pqt_crm_subject_can($cap) {
	$v = pqt_crm_viewed_user();
	return $v ? user_can($v, $cap) : current_user_can($cap);
}

function pqt_crm_viewas_cookie($value, $exp) {
	setcookie(PQT_CRM_VIEWAS_COOKIE, $value, ['expires' => $exp, 'path' => '/', 'secure' => is_ssl(), 'httponly' => true, 'samesite' => 'Lax']);
}

/** POST from the member page. */
function pqt_crm_start_view_as() {
	if (!isset($_POST['pqt_team_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['pqt_team_nonce'])), 'pqt_crm_team')) return 'Your session expired. Please try again.';
	$target = get_userdata(absint($_POST['user_id'] ?? 0));
	if (!$target || !pqt_crm_can_view_as($target)) return 'You cannot view this dashboard.';
	$exp = time() + PQT_CRM_VIEWAS_TTL;
	pqt_crm_log('view_as_start', 'Viewing ' . $target->display_name, 'user', $target->ID);
	pqt_crm_viewas_cookie($target->ID . '|' . $exp . '|' . pqt_crm_viewas_sign(get_current_user_id(), $target->ID, $exp), $exp);
	wp_safe_redirect(pqt_crm_url());
	exit;
}

/** GET /crm/return/ : stop viewing. */
function pqt_crm_end_view_as() {
	$v = pqt_crm_viewed_user();
	pqt_crm_viewas_cookie('', time() - 3600);
	if ($v) {
		pqt_crm_log('view_as_end', 'Stopped viewing ' . $v->display_name, 'user', $v->ID);
		wp_safe_redirect(add_query_arg('id', $v->ID, pqt_crm_url('member')));
	} else {
		wp_safe_redirect(pqt_crm_url());
	}
	exit;
}

/* Old sign-in based viewing is gone: drop any leftover cookie value in the old format. */

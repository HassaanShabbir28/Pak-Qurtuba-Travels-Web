<?php
/**
 * Serves /crm/ pages with their own light layout (no theme, no page builder).
 * Every CRM response is private: no caching, no indexing.
 *
 * Pages: register more in pqt_crm_pages() as later steps add them.
 *
 * @package PqtCrm
 */

defined('ABSPATH') || exit;

function pqt_crm_add_rewrites() {
	add_rewrite_rule('^' . PQT_CRM_SLUG . '/?$', 'index.php?pqt_crm=overview', 'top');
	add_rewrite_rule('^' . PQT_CRM_SLUG . '/([a-z0-9-]+)/?$', 'index.php?pqt_crm=$matches[1]', 'top');
}
add_action('init', 'pqt_crm_add_rewrites');
add_filter('query_vars', fn($v) => array_merge($v, ['pqt_crm']));

/**
 * CRM pages: slug => [menu label, icon, capability, view, short description for the assistant].
 */
function pqt_crm_pages() {
	return apply_filters('pqt_crm_pages', [
		'overview' => ['Overview', 'home', 'pqt_access', 'overview', 'Your start page: your role, what you can do, and recent activity.'],
		'team'     => ['Team', 'users', 'pqt_manage_team', 'team', 'Add team members, change roles and deactivate accounts.'],
		'activity' => ['Activity log', 'log', 'pqt_view_reports', 'activity', 'Every sign-in and change, with who did it and when.'],
		'account'  => ['My account', 'user', 'pqt_access', 'account', 'Your details, your role and how to change your password.'],
	]);
}

/** Private, uncached, not indexed. LiteSpeed and the CDN must never store these pages. */
function pqt_crm_private_headers() {
	nocache_headers();
	header('X-Robots-Tag: noindex, nofollow, noarchive', true);
	header('X-LiteSpeed-Cache-Control: no-cache', true);
	header('X-Frame-Options: DENY', true);
	header('Referrer-Policy: same-origin', true);
	do_action('litespeed_control_set_nocache', 'pqt crm');
	if (!defined('DONOTCACHEPAGE')) define('DONOTCACHEPAGE', true);
}

add_action('template_redirect', function () {
	$page = get_query_var('pqt_crm');
	if (!$page) return;
	pqt_crm_private_headers();

	if ($page === 'logout') pqt_crm_handle_logout();

	if ($page === 'login') {
		if (is_user_logged_in() && pqt_crm_user_role()) {
			wp_safe_redirect(pqt_crm_url());
			exit;
		}
		$error = ('POST' === $_SERVER['REQUEST_METHOD']) ? pqt_crm_handle_login() : '';
		pqt_crm_view('login', ['error' => $error]);
		exit;
	}

	if (!is_user_logged_in()) {
		wp_safe_redirect(pqt_crm_url('login'));
		exit;
	}
	if (!pqt_crm_user_role() || !current_user_can('pqt_access')) {
		pqt_crm_view('layout', ['page' => 'denied', 'view' => 'denied', 'title' => 'No access', 'notice' => null]);
		exit;
	}

	$pages = pqt_crm_pages();
	if (!isset($pages[$page])) {
		status_header(404);
		pqt_crm_view('layout', ['page' => '404', 'view' => 'not-found', 'title' => 'Page not found', 'notice' => null]);
		exit;
	}
	[$label, , $cap, $view] = $pages[$page];
	if (!current_user_can($cap)) {
		status_header(403);
		pqt_crm_view('layout', ['page' => $page, 'view' => 'denied', 'title' => 'No access', 'notice' => null]);
		exit;
	}

	$notice = null;
	if ($page === 'team' && 'POST' === $_SERVER['REQUEST_METHOD']) $notice = pqt_crm_handle_team_action();

	pqt_crm_view('layout', ['page' => $page, 'view' => $view, 'title' => $label, 'notice' => $notice]);
	exit;
}, 0);

/* Keep /crm/ out of Yoast sitemaps and canonical redirects. */
add_filter('redirect_canonical', fn($r) => get_query_var('pqt_crm') ? false : $r);

/** Assets, versioned by file time so updates show at once. */
function pqt_crm_asset($file) {
	$path = PQT_CRM_DIR . 'assets/' . $file;
	return PQT_CRM_URL . 'assets/' . $file . '?v=' . (file_exists($path) ? filemtime($path) : PQT_CRM_VERSION);
}

/** The theme's self-hosted fonts and logo, so the CRM matches the website. */
function pqt_crm_theme_asset($rel) {
	return get_template_directory_uri() . '/assets/' . ltrim($rel, '/');
}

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
 * CRM pages: slug => [menu label, icon, capability, view, short description for the assistant, in menu].
 */
function pqt_crm_pages() {
	return apply_filters('pqt_crm_pages', [
		'overview' => ['Overview', 'home', 'pqt_access', 'overview', 'Your start page: your role, what you can do, and recent activity.', true],
		'team'     => ['Team', 'users', 'pqt_manage_team', 'team', 'Add team members with their username and password, change roles, deactivate, and handle password requests.', true],
		'member'   => ['Team member', 'user', 'pqt_manage_team', 'member', 'One member: details, photo, new password, role, deactivate, Bin, and view their dashboard.', false],
		'bin'      => ['Bin', 'trash', 'pqt_manage_team', 'bin', 'Deleted accounts. Restore them, or delete them for good.', true],
		'activity' => ['Activity log', 'log', 'pqt_view_reports', 'activity', 'Every sign-in and change, with who did it and when. Filter by team member.', true],
		'account'  => ['My account', 'user', 'pqt_access', 'account', 'Your details, photo, password and role.', true],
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
	if ($page === 'return') pqt_crm_end_view_as();

	if ($page === 'forgot') {
		$notice = ('POST' === $_SERVER['REQUEST_METHOD']) ? pqt_crm_handle_password_request() : null;
		pqt_crm_view('forgot', ['notice' => $notice]);
		exit;
	}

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
	if (!pqt_crm_subject_can($cap)) {
		status_header(403);
		pqt_crm_view('layout', ['page' => $page, 'view' => 'denied', 'title' => 'No access', 'notice' => null]);
		exit;
	}

	$notice = null;
	if ('POST' === $_SERVER['REQUEST_METHOD'] && pqt_crm_viewed_user()) {
		$notice = ['error', 'This dashboard is open read only. Press Return to my dashboard to make changes.'];
	} elseif ($page === 'account' && 'POST' === $_SERVER['REQUEST_METHOD']) {
		$notice = pqt_crm_handle_self_action();
	} elseif (in_array($page, ['team', 'member', 'bin'], true) && 'POST' === $_SERVER['REQUEST_METHOD']) {
		if (($_POST['do'] ?? '') === 'viewas') {
			$notice = ['error', pqt_crm_start_view_as()];
		} else {
			$notice = pqt_crm_handle_team_action();
			// After a permanent delete there is no member page to show.
			if ($page === 'member' && ($_POST['do'] ?? '') === 'purge' && $notice[0] === 'success') $page = $view = 'bin';
		}
	}

	pqt_crm_view('layout', ['page' => $page, 'view' => $view, 'title' => $pages[$page][0], 'notice' => $notice]);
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

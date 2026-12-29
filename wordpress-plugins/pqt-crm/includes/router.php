<?php
/**
 * Serves /crm/ pages with their own light layout (no theme, no page builder).
 * Every CRM response is private: no caching, no indexing. Authorization uses only the CRM session
 * (never the WordPress login) and is checked on every request for the person actually signed in.
 *
 * @package PqtCrm
 */

defined('ABSPATH') || exit;

// URL rules and the query var are registered in pqt-crm.php, so they exist on every request.

/**
 * Signed-in CRM pages: slug => [menu label, icon, capability, view, short description for the assistant, in menu].
 */
function pqt_crm_pages() {
	return apply_filters('pqt_crm_pages', [
		'overview'         => ['Overview', 'home', 'pqt_access', 'overview', 'Your start page: your leads, tasks for today and recent activity.', true],
		'leads'            => ['Leads', 'target', 'pqt_own_leads', 'leads', 'All enquiries with filters (mine, unassigned, inbound, outbound, qualified). Add a lead by hand here.', true],
		'lead'             => ['Lead', 'target', 'pqt_own_leads', 'lead', 'One lead: details, pipeline stage, contact permission, conversation, notes, calls, follow-ups and handover.', false],
		'tasks'            => ['My tasks', 'calendar', 'pqt_own_leads', 'tasks', 'Your calls, callbacks and follow-ups, with overdue ones first.', true],
		'inbox'            => ['Inbox', 'chat', 'pqt_own_leads', 'inbox', 'Customer conversations from WhatsApp, Messenger, Instagram, email and the website chat.', true],
		'discovery'        => ['Outbound discovery', 'search', 'pqt_auto_leads', 'discovery', 'Public enquiries found online, to review, answer and turn into leads.', true],
		'team'             => ['Team', 'users', 'pqt_preview_members', 'team', 'Team members, their roles and status. Admins add and manage accounts here.', true],
		'member'           => ['Team member', 'user', 'pqt_manage_team', 'member', 'One member: details, photo, new password or reset link, role, deactivate, Bin.', false],
		'member-dashboard' => ['Dashboard preview', 'eye', 'pqt_preview_members', 'member-dashboard', 'A read-only preview of one team member\'s dashboard.', false],
		'bin'              => ['Bin', 'trash', 'pqt_manage_team', 'bin', 'Deleted accounts. Restore them, or delete them for good.', true],
		'reports'          => ['Reports', 'chart', 'pqt_view_reports', 'reports', 'Management numbers: inbound and outbound enquiries, pipeline, bookings, sources, website clicks and team performance.', true],
		'activity'         => ['Activity log', 'log', 'pqt_view_reports', 'activity', 'Every sign-in and change, with who did it and when. Filter by team member.', true],
		'settings'         => ['Automation settings', 'settings', 'pqt_manage_settings', 'settings', 'Automation on/off, test mode, emergency stop, channels, AI assistant, follow-ups and lead assignment.', true],
		'account'          => ['My account', 'user', 'pqt_access', 'account', 'Your details, photo, email and password.', true],
	]);
}

/** Private, uncached, not indexed. LiteSpeed and the CDN must never store these pages. */
function pqt_crm_private_headers() {
	nocache_headers();
	header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0, private', true);
	header('X-Robots-Tag: noindex, nofollow, noarchive', true);
	header('X-LiteSpeed-Cache-Control: no-cache', true);
	header('X-Frame-Options: DENY', true);
	header('X-Content-Type-Options: nosniff', true);
	header('Referrer-Policy: no-referrer', true);
	do_action('litespeed_control_set_nocache', 'pqt crm');
	if (!defined('DONOTCACHEPAGE')) define('DONOTCACHEPAGE', true);
}

function pqt_crm_is_post() {
	return 'POST' === ($_SERVER['REQUEST_METHOD'] ?? 'GET');
}

add_action('template_redirect', function () {
	$page = get_query_var('pqt_crm');
	if (!$page) return;
	pqt_crm_private_headers();

	/* ---------- pages that work without signing in ---------- */
	if ($page === 'logout') pqt_crm_handle_logout();

	if ($page === 'login') {
		if (pqt_crm_me()) {
			wp_safe_redirect(pqt_crm_url());
			exit;
		}
		$error = pqt_crm_is_post() ? pqt_crm_handle_login() : '';
		pqt_crm_view('login', ['error' => $error]);
		exit;
	}
	if ($page === 'verify-code') {
		if (!pqt_crm_mfa_pending()) { wp_safe_redirect(pqt_crm_url('login')); exit; }
		$error = pqt_crm_is_post() ? pqt_crm_handle_mfa_verify() : '';
		if ($error && !pqt_crm_mfa_pending()) { pqt_crm_view('login', ['error' => $error]); exit; }
		pqt_crm_view('verify-code', ['error' => $error]);
		exit;
	}
	if ($page === 'forgot') {
		$notice = pqt_crm_is_post() ? pqt_crm_handle_password_request() : null;
		pqt_crm_view('forgot', ['notice' => $notice]);
		exit;
	}
	if ($page === 'reset') {
		$tok = pqt_crm_token_find((string) wp_unslash($_GET['t'] ?? ''), 'reset') ?: pqt_crm_token_find((string) wp_unslash($_GET['t'] ?? ''), 'setup');
		$notice = ($tok && pqt_crm_is_post()) ? pqt_crm_handle_reset($tok) : null;
		pqt_crm_view('reset', ['tok' => $tok, 'notice' => $notice]);
		exit;
	}
	if ($page === 'verify-email') {
		pqt_crm_view('message', ['title' => 'Confirm email', 'notice' => pqt_crm_handle_verify_email()]);
		exit;
	}
	if ($page === 'accept-transfer') {
		$tok = pqt_crm_token_find((string) wp_unslash($_GET['t'] ?? ''), 'transfer');
		$notice = ($tok && pqt_crm_is_post()) ? pqt_crm_handle_accept_transfer($tok) : null;
		pqt_crm_view('accept', ['tok' => $tok, 'notice' => $notice]);
		exit;
	}

	/* ---------- everything else needs a CRM session ---------- */
	$me = pqt_crm_me();
	if (!$me) {
		if (pqt_crm_is_post()) {
			status_header(401);
			pqt_crm_view('login', ['error' => 'Please sign in to the CRM first.']);
			exit;
		}
		$back = home_url(add_query_arg([], wp_unslash($_SERVER['REQUEST_URI'] ?? '/')));
		wp_safe_redirect(add_query_arg('redirect_to', rawurlencode(pqt_crm_safe_return($back)), pqt_crm_url('login')));
		exit;
	}

	$pages = pqt_crm_pages();
	if (!isset($pages[$page])) {
		status_header(404);
		pqt_crm_view('layout', ['page' => '404', 'view' => 'not-found', 'title' => 'Page not found', 'notice' => null]);
		exit;
	}
	[$label, , $cap, $view] = $pages[$page];
	if (!pqt_crm_can($cap)) {
		status_header(403);
		pqt_crm_view('layout', ['page' => $page, 'view' => 'denied', 'title' => 'No access', 'notice' => null]);
		exit;
	}

	$notice = null;
	if (pqt_crm_is_post()) {
		if ($page === 'member-dashboard') {
			// Previews are read only: nothing can be changed from here, whatever is sent.
			status_header(405);
			$notice = ['error', 'This is a read-only preview. Nothing was changed.'];
		} elseif ($page === 'leads') {
			$notice = pqt_crm_handle_leads_action();
			if (!empty($notice[2])) { $view = 'lead'; $_GET['id'] = $notice[2]; }
		} elseif ($page === 'lead') {
			$notice = pqt_crm_handle_lead_action();
			if (($notice[2] ?? '') === 'deleted') $view = 'leads';
		} elseif ($page === 'tasks') {
			$notice = pqt_crm_handle_tasks_action();
		} elseif ($page === 'discovery') {
			$notice = pqt_crm_handle_discovery_action();
			if (!empty($notice[2])) { $view = 'lead'; $_GET['id'] = $notice[2]; }
		} elseif ($page === 'settings') {
			$notice = pqt_crm_handle_settings_action();
		} elseif ($page === 'account') {
			$notice = pqt_crm_handle_self_action();
		} elseif (in_array($page, ['team', 'member', 'bin'], true)) {
			$notice = pqt_crm_handle_team_action();
			if ($page === 'member' && ($_POST['do'] ?? '') === 'purge' && $notice[0] === 'success') $view = 'bin';
		} else {
			status_header(405);
			$notice = ['error', 'Nothing to save on this page.'];
		}
	}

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

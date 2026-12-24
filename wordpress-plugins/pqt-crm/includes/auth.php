<?php
/**
 * Sign in, sign out, lockouts and keeping CRM-only users out of wp-admin.
 *
 * Passwords are checked by WordPress itself (hashed, never stored in plain text).
 * Repeated failures lock that username and IP for 15 minutes.
 *
 * @package PqtCrm
 */

defined('ABSPATH') || exit;

const PQT_CRM_MAX_FAILS = 5;
const PQT_CRM_LOCK_MIN  = 15;

function pqt_crm_lock_key($login) {
	return 'pqt_crm_fail_' . md5(strtolower(trim((string) $login)) . '|' . pqt_crm_ip());
}

/**
 * Handle the sign-in form. Returns an error message, or redirects on success.
 */
function pqt_crm_handle_login() {
	if (!isset($_POST['pqt_login_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['pqt_login_nonce'])), 'pqt_crm_login')) {
		return 'Your session expired. Please try again.';
	}
	$login    = sanitize_text_field(wp_unslash($_POST['log'] ?? ''));
	$password = (string) wp_unslash($_POST['pwd'] ?? ''); // passed straight to WordPress, never stored or logged
	if ($login === '' || $password === '') return 'Please enter your email or username and your password.';

	$key   = pqt_crm_lock_key($login);
	$fails = (int) get_transient($key);
	if ($fails >= PQT_CRM_MAX_FAILS) {
		return 'Too many attempts. Please wait ' . PQT_CRM_LOCK_MIN . ' minutes, or ask your admin to help.';
	}

	$user = wp_signon(['user_login' => $login, 'user_password' => $password, 'remember' => !empty($_POST['rememberme'])], is_ssl());
	if (is_wp_error($user)) {
		$fails++;
		set_transient($key, $fails, PQT_CRM_LOCK_MIN * MINUTE_IN_SECONDS);
		pqt_crm_log($fails >= PQT_CRM_MAX_FAILS ? 'login_locked' : 'login_failed', 'Username entered: ' . $login, '', 0, 0);
		if ($user->get_error_code() === 'pqt_disabled') return $user->get_error_message();
		return 'That email/username and password do not match.';
	}
	delete_transient($key);

	if (!pqt_crm_user_role($user)) {
		wp_logout();
		return 'This account does not have CRM access. Please speak to your admin.';
	}
	wp_safe_redirect(pqt_crm_url());
	exit;
}

/** Deactivated team members cannot sign in anywhere (CRM or wp-login). */
add_filter('authenticate', function ($user) {
	if ($user instanceof WP_User && get_user_meta($user->ID, 'pqt_disabled', true)) {
		return new WP_Error('pqt_disabled', 'This account has been deactivated. Please speak to your admin.');
	}
	return $user;
}, 99);

add_action('wp_login', function ($login, $user) {
	if (!pqt_crm_user_role($user)) return;
	update_user_meta($user->ID, 'pqt_last_login', current_time('mysql', true));
	pqt_crm_log('login', '', 'user', $user->ID, $user->ID);
}, 10, 2);

/** Sign out from the CRM. */
function pqt_crm_handle_logout() {
	if (!isset($_GET['_wpnonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_GET['_wpnonce'])), 'pqt_crm_logout')) {
		wp_safe_redirect(pqt_crm_url());
		exit;
	}
	if (is_user_logged_in()) pqt_crm_log('logout', '', 'user', get_current_user_id());
	wp_logout();
	wp_safe_redirect(add_query_arg('signed_out', '1', pqt_crm_url('login')));
	exit;
}

/* CRM-only users: no wp-admin, no admin bar, land on the CRM after any WordPress login. */
add_action('admin_init', function () {
	if (wp_doing_ajax() || (defined('DOING_CRON') && DOING_CRON)) return;
	if (pqt_crm_is_crm_only()) {
		wp_safe_redirect(pqt_crm_url());
		exit;
	}
});
add_filter('show_admin_bar', fn($show) => pqt_crm_is_crm_only() ? false : $show);
add_filter('login_redirect', function ($to, $requested, $user) {
	return ($user instanceof WP_User && pqt_crm_is_crm_only($user)) ? pqt_crm_url() : $to;
}, 10, 3);

/* After setting a new password from the email link, send team members to the CRM sign-in page. */
add_action('after_password_reset', function ($user) {
	if (pqt_crm_is_crm_only($user)) {
		add_filter('login_message', fn() => '<p class="message">Password saved. <a href="' . esc_url(pqt_crm_url('login')) . '">Go to the CRM sign-in page</a>.</p>');
	}
});

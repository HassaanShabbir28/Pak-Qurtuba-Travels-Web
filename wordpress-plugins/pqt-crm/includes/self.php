<?php
/**
 * My account: every user can change their own photo and password.
 *
 * @package PqtCrm
 */

defined('ABSPATH') || exit;

function pqt_crm_handle_self_action() {
	if (!isset($_POST['pqt_self_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['pqt_self_nonce'])), 'pqt_crm_self')) {
		return ['error', 'Your session expired. Please try again.'];
	}
	$user = wp_get_current_user();
	$do   = sanitize_key($_POST['do'] ?? '');

	if ($do === 'photo') {
		if (!empty($_POST['remove_avatar'])) {
			$old = (int) get_user_meta($user->ID, 'pqt_avatar', true);
			if ($old) wp_delete_attachment($old, true);
			delete_user_meta($user->ID, 'pqt_avatar');
			pqt_crm_log('self_photo', 'Removed photo');
			return ['success', 'Your photo was removed.'];
		}
		if (empty($_FILES['avatar']['name'])) return ['error', 'Please choose a photo first.'];
		$e = pqt_crm_save_avatar($user->ID);
		if ($e) return ['error', $e];
		pqt_crm_log('self_photo', 'New photo');
		return ['success', 'Your photo was updated.'];
	}

	if ($do === 'password') {
		$cur = (string) wp_unslash($_POST['current'] ?? '');
		$pw  = (string) wp_unslash($_POST['password'] ?? '');
		if (!wp_check_password($cur, $user->user_pass, $user->ID)) return ['error', 'Your current password is not correct.'];
		if ($e = pqt_crm_password_problem($pw)) return ['error', $e];
		wp_set_password($pw, $user->ID);          // signs out every device...
		wp_set_auth_cookie($user->ID, false, is_ssl()); // ...except this one
		wp_set_current_user($user->ID);
		delete_user_meta($user->ID, 'pqt_pw_request');
		pqt_crm_log('self_password', 'Changed own password');
		return ['success', 'Your password was changed. Other devices have been signed out.'];
	}
	return ['error', 'Unknown action.'];
}

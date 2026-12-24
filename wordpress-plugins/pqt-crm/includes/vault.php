<?php
/**
 * Password vault (owner decision: CRM accounts belong to the agency, so the Supervisor and CRM Admins
 * may see a member's password, and each member may see their own).
 *
 * WordPress still checks sign-ins against its normal one-way hash. Alongside it, a copy of the
 * password is kept encrypted (AES-256-GCM, key derived from this site's secret salts in wp-config.php),
 * so a database leak alone does not reveal it. Website administrator passwords are never stored here.
 * Passwords set before this was added are unknown until they are next set or changed.
 *
 * @package PqtCrm
 */

defined('ABSPATH') || exit;

function pqt_crm_vault_key() {
	return hash('sha256', wp_salt('secure_auth') . '|pqt-crm-vault', true);
}

function pqt_crm_vault_put($user_id, $pw) {
	$u = get_userdata($user_id);
	if (!$u || in_array('administrator', (array) $u->roles, true) || !pqt_crm_user_role($u)) {
		delete_user_meta($user_id, 'pqt_pw_vault');
		return;
	}
	$iv  = random_bytes(12);
	$tag = '';
	$ct  = openssl_encrypt($pw, 'aes-256-gcm', pqt_crm_vault_key(), OPENSSL_RAW_DATA, $iv, $tag);
	if ($ct !== false) update_user_meta($user_id, 'pqt_pw_vault', base64_encode($iv . $tag . $ct));
}

/** The member's password, or '' when it is not known. */
function pqt_crm_vault_get($user_id) {
	$raw = base64_decode((string) get_user_meta($user_id, 'pqt_pw_vault', true), true);
	if (!$raw || strlen($raw) < 29) return '';
	$pw = openssl_decrypt(substr($raw, 28), 'aes-256-gcm', pqt_crm_vault_key(), OPENSSL_RAW_DATA, substr($raw, 0, 12), substr($raw, 12, 16));
	return $pw === false ? '' : $pw;
}

/** May the signed-in person see this member's password? Themselves, or a Supervisor/Admin who manages them. */
function pqt_crm_can_see_password(WP_User $m) {
	if (pqt_crm_viewed_user()) return false;
	if ($m->ID === get_current_user_id()) return true;
	return current_user_can('pqt_manage_team') && pqt_crm_can_edit_member($m);
}

add_action('wp_set_password', fn($pw, $user_id) => pqt_crm_vault_put($user_id, $pw), 10, 2);
add_action('user_register', function ($user_id, $data = []) {
	if (!empty($data['user_pass'])) pqt_crm_vault_put($user_id, $data['user_pass']);
}, 20, 2);
add_action('set_user_role', fn($user_id) => in_array('administrator', (array) get_userdata($user_id)->roles, true) ? delete_user_meta($user_id, 'pqt_pw_vault') : null);

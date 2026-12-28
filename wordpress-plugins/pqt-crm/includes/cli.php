<?php
/**
 * Server commands (WP-CLI). These need hosting shell access, so they are the company-controlled
 * way to set up or recover the CRM Supervisor. They never print or accept passwords: the person
 * always chooses their own password from an emailed single-use link.
 *
 *   wp pqt-crm status
 *   wp pqt-crm migrate --owner-email=<email> [--yes]
 *   wp pqt-crm recover-owner --email=<email> --yes
 *   wp pqt-crm worker [--seconds=50]
 *   wp pqt-crm mfa-reset --email=<email> --yes
 *
 * @package PqtCrm
 */

defined('ABSPATH') || exit;
if (!defined('WP_CLI') || !WP_CLI) return;

WP_CLI::add_command('pqt-crm', new class {

	/**
	 * Run the background worker once (same as the cron job).
	 *
	 * ## OPTIONS
	 * [--seconds=<n>]
	 * : Stop after this many seconds. Default 50.
	 */
	public function worker($args, $assoc) {
		$r = pqt_crm_worker_run((int) ($assoc['seconds'] ?? 50));
		WP_CLI::line(wp_json_encode($r));
		WP_CLI::line('Queue: ' . wp_json_encode(pqt_crm_queue_stats()));
	}

	/**
	 * Switch off two-step sign-in for one account (lost phone and lost backup codes).
	 *
	 * ## OPTIONS
	 * --email=<email>
	 * : The account's email.
	 * --yes
	 * : Do it.
	 */
	public function mfa_reset($args, $assoc) {
		$a = pqt_crm_account_by_login((string) ($assoc['email'] ?? ''));
		if (!$a) WP_CLI::error('No CRM account with that email.');
		if (empty($assoc['yes'])) WP_CLI::error('Add --yes to switch off two-step sign-in for ' . $a->display_name . '.');
		pqt_crm_mfa_disable($a->id);
		pqt_crm_revoke_sessions($a->id);
		pqt_crm_log('mfa_reset', 'Two-step sign-in switched off from the server (recovery)', (int) $a->id, 0, 'Server command');
		WP_CLI::success('Two-step sign-in is off for ' . $a->display_name . '. They should set it up again after signing in.');
	}

	/** Show accounts, roles and the owner. */
	public function status() {
		pqt_crm_install_tables();
		$owner = pqt_crm_owner();
		WP_CLI::line('CRM version: ' . PQT_CRM_VERSION . ' · password hash: ' . (defined('PASSWORD_ARGON2ID') ? 'Argon2id' : 'bcrypt'));
		WP_CLI::line('Supervisor: ' . ($owner ? $owner->display_name . ' (@' . $owner->username . ', #' . $owner->id . ', ' . (pqt_crm_has_password($owner) ? 'password set' : 'invitation pending') . ')' : 'none'));
		foreach (pqt_crm_accounts(['active', 'disabled', 'deleted']) as $a) {
			WP_CLI::line(sprintf('  #%d %-18s %-20s %s', $a->id, '@' . $a->username, pqt_crm_role_label($a->role), pqt_crm_status_label($a)));
		}
		global $wpdb;
		WP_CLI::line('Old reversible password copies left: ' . (int) $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM $wpdb->usermeta WHERE meta_key = %s", 'pqt_pw_vault')));
		WP_CLI::line('WordPress users with old CRM roles: ' . count(get_users(['role__in' => ['pqt_admin', 'pqt_manager', 'pqt_agent', 'pqt_auto'], 'fields' => 'ID'])));
	}

	/**
	 * Move from WordPress-user CRM accounts to separate CRM accounts.
	 *
	 * ## OPTIONS
	 * --owner-email=<email>
	 * : Email of the WordPress user who becomes the CRM Supervisor.
	 * [--yes]
	 * : Do it. Without this, only shows what would happen.
	 */
	public function migrate($args, $assoc) {
		global $wpdb;
		pqt_crm_install_tables();
		$email = pqt_crm_normal_email($assoc['owner-email'] ?? '');
		$go    = !empty($assoc['yes']);
		if (!is_email($email)) WP_CLI::error('Please give --owner-email.');
		if (pqt_crm_owner()) WP_CLI::error('A CRM Supervisor already exists. Use recover-owner instead.');

		$wp_owner = get_user_by('email', $email);
		$crm_roles = ['pqt_admin', 'pqt_manager', 'pqt_agent', 'pqt_auto'];
		$old_users = get_users(['role__in' => $crm_roles]);
		WP_CLI::line('Supervisor will be: ' . ($wp_owner ? $wp_owner->display_name . ' (@' . $wp_owner->user_login . ')' : 'NOT FOUND'));
		foreach ($old_users as $u) {
			$only = !array_diff((array) $u->roles, $crm_roles);
			WP_CLI::line(sprintf('  WordPress user #%d @%s: %s', $u->ID, $u->user_login, $only ? 'CRM-only, will be deleted (demo accounts are not carried over)' : 'keeps its other website roles; CRM role removed'));
		}
		if (!$wp_owner) WP_CLI::error('No WordPress user has that email.');
		if (!$go) { WP_CLI::line('Dry run. Add --yes to do it.'); return; }

		// 1. Keep the old log readable: snapshot names, mark rows as old-system.
		$t = pqt_crm_table('activity');
		foreach ($wpdb->get_col("SELECT DISTINCT user_id FROM $t WHERE legacy = 0 AND user_id > 0") as $uid) {
			$u = get_userdata($uid);
			$wpdb->update($t, ['actor_name' => $u ? $u->display_name : 'Deleted user'], ['user_id' => $uid, 'legacy' => 0]);
		}
		$wpdb->query("UPDATE $t SET legacy = 1 WHERE legacy = 0");

		// 2. The Supervisor account (no password: they choose one from the emailed link).
		$login = strtolower($wp_owner->user_login);
		if (!preg_match('/^[a-z0-9._-]{3,40}$/', $login)) $login = preg_replace('/[^a-z0-9._-]/', '', strtolower(strstr($email, '@', true)));
		$id = pqt_crm_create_account([
			'username' => $login, 'email' => $email, 'display_name' => $wp_owner->display_name, 'role' => 'pqt_super',
			'avatar_id' => (int) get_user_meta($wp_owner->ID, 'pqt_avatar', true), 'created_at' => $wp_owner->user_registered, 'legacy_wp_id' => $wp_owner->ID,
		]);
		if (!is_int($id)) WP_CLI::error($id);

		// 3. Remove the reversible password copies and other old CRM data from WordPress users.
		$removed = (int) $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM $wpdb->usermeta WHERE meta_key = %s", 'pqt_pw_vault'));
		foreach (['pqt_pw_vault', 'pqt_last_login', 'pqt_disabled', 'pqt_deleted', 'pqt_pw_request'] as $k) delete_metadata('user', 0, $k, '', true);
		$wpdb->query($wpdb->prepare("DELETE FROM $wpdb->usermeta WHERE meta_key = %s AND user_id <> %d", 'pqt_avatar', $wp_owner->ID));
		delete_metadata('user', 0, 'pqt_avatar', '', true); // the owner's photo now belongs to the CRM account

		// 4. Old CRM-only WordPress users go; anyone with other website roles keeps them.
		require_once ABSPATH . 'wp-admin/includes/user.php';
		$keeper = get_users(['role' => 'administrator', 'number' => 1, 'fields' => 'ID']);
		foreach ($old_users as $u) {
			if (!array_diff((array) $u->roles, $crm_roles)) {
				wp_delete_user($u->ID, $keeper ? (int) $keeper[0] : null);
			} else {
				foreach ($crm_roles as $r) $u->remove_role($r);
			}
		}

		// 5. No more WordPress roles or capabilities for the CRM.
		foreach ($crm_roles as $r) remove_role($r);
		foreach (get_option($wpdb->prefix . 'user_roles', []) as $slug => $def) {
			$role = get_role($slug);
			if ($role) foreach (array_keys(pqt_crm_caps()) as $cap) $role->remove_cap($cap);
		}
		WP_CLI::line('Reversible password copies removed: ' . $removed);

		$owner = pqt_crm_account($id);
		pqt_crm_log('migrated', count($old_users) . ' old WordPress CRM accounts handled', 0, 0, 'Server');
		pqt_crm_log('owner_setup', $owner->display_name . ' (@' . $owner->username . ')', $id, 0, 'Server');
		$sent = pqt_crm_send_setup($owner);
		WP_CLI::success('Migrated. Supervisor #' . $id . ' @' . $owner->username . '. Setup email ' . ($sent ? 'sent' : 'NOT sent (check mail settings, then run recover-owner)') . '.');
	}

	/**
	 * Company-authorized recovery when the Supervisor is unavailable. Makes an existing CRM account
	 * the Supervisor (the current one becomes Admin) and emails it a link to choose a new password.
	 *
	 * ## OPTIONS
	 * --email=<email>
	 * : The CRM account that becomes Supervisor.
	 * --yes
	 * : Confirm.
	 */
	public function recover_owner($args, $assoc) {
		global $wpdb;
		$a = pqt_crm_account_by_login(pqt_crm_normal_email($assoc['email'] ?? ''));
		if (!$a || $a->status === 'deleted') WP_CLI::error('No CRM account with that email (create it first).');
		if (empty($assoc['yes'])) WP_CLI::error('Add --yes to confirm.');
		$acc = pqt_crm_table('crm_accounts');
		$wpdb->get_var("SELECT GET_LOCK('pqt_crm_owner', 10)");
		$wpdb->query('START TRANSACTION');
		$old = $wpdb->get_col($wpdb->prepare("SELECT id FROM $acc WHERE role = %s AND id <> %d FOR UPDATE", 'pqt_super', $a->id));
		foreach ($old as $oid) $wpdb->update($acc, ['role' => 'pqt_admin'], ['id' => $oid]);
		$wpdb->update($acc, ['role' => 'pqt_super', 'status' => 'active', 'deleted_at' => null], ['id' => $a->id]);
		pqt_crm_account(1, 'flush');
		$wpdb->query('COMMIT');
		$wpdb->get_var("SELECT RELEASE_LOCK('pqt_crm_owner')");
		foreach (array_merge($old, [$a->id]) as $oid) pqt_crm_revoke_sessions($oid);
		$wpdb->query($wpdb->prepare('UPDATE ' . pqt_crm_table('crm_tokens') . ' SET used_at = %s WHERE type = %s AND used_at IS NULL', pqt_crm_now(), 'transfer'));
		$a = pqt_crm_account($a->id);
		$sent = pqt_crm_has_password($a) ? pqt_crm_send_reset($a) : pqt_crm_send_setup($a);
		pqt_crm_log('owner_recovered', $a->display_name . ' (@' . $a->username . ')' . ($old ? ' · former Supervisor now Admin' : ''), $a->id, 0, 'Server');
		WP_CLI::success($a->display_name . ' is now the CRM Supervisor. Password link email ' . ($sent ? 'sent' : 'NOT sent') . '.');
	}
});

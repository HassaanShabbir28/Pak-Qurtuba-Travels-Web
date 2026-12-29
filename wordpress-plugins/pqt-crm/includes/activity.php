<?php
/**
 * Activity log: who did what, and when. "Who" is always the person actually signed in (the actor);
 * the account an action was about is the subject. Never stores passwords, session tokens or link tokens.
 *
 * Rows from before v0.4 (when CRM accounts were WordPress users) are marked legacy and keep the
 * name that was recorded at migration time.
 *
 * @package PqtCrm
 */

defined('ABSPATH') || exit;

/**
 * Record an action.
 *
 * @param string   $action     short code, e.g. team_add
 * @param string   $details    plain text, never secrets
 * @param int      $subject_id the account the action was about
 * @param int|null $actor_id   default: the signed-in person
 */
function pqt_crm_log($action, $details = '', $subject_id = 0, $actor_id = null, $actor_name = null) {
	global $wpdb;
	if ($actor_id === null) {
		$me = pqt_crm_me();
		$actor_id = $me ? (int) $me->id : 0;
		$actor_name = $me ? $me->display_name : '';
	} elseif ($actor_name === null) {
		$a = pqt_crm_account($actor_id);
		$actor_name = $a ? $a->display_name : '';
	}
	$wpdb->insert(pqt_crm_table('activity'), [
		'user_id'     => (int) $actor_id,
		'actor_name'  => mb_substr((string) $actor_name, 0, 100),
		'subject_id'  => (int) $subject_id,
		'action'      => substr($action, 0, 60),
		'object_type' => $subject_id ? 'account' : '',
		'object_id'   => (int) $subject_id,
		'details'     => mb_substr(wp_strip_all_tags((string) $details), 0, 500),
		'ip'          => pqt_crm_ip(),
		'created_at'  => pqt_crm_now(),
	]);
}

/** Latest rows: everyone, or actions done by one account ($actor). */
function pqt_crm_recent_activity($limit = 8, $actor = 0, $work_only = false) {
	global $wpdb;
	$t = pqt_crm_table('activity');
	// $work_only leaves out sign-ins and sign-outs, so the overview shows real work.
	$noise = $work_only ? " AND action NOT IN ('login','logout','login_failed','login_mfa_failed')" : '';
	if ($actor) return $wpdb->get_results($wpdb->prepare("SELECT * FROM $t WHERE user_id = %d AND legacy = 0$noise ORDER BY id DESC LIMIT %d", $actor, $limit));
	return $wpdb->get_results($wpdb->prepare("SELECT * FROM $t WHERE 1=1$noise ORDER BY id DESC LIMIT %d", $limit));
}

/** Plain-English wording for log actions. */
function pqt_crm_activity_text($row) {
	if ($row->legacy) {
		$who = ($row->actor_name ?: 'Someone') . ' (old system)';
	} elseif ($row->user_id) {
		$a = pqt_crm_account($row->user_id);
		$who = $a ? $a->display_name : ($row->actor_name ?: 'Deleted account');
	} else {
		$who = 'Someone';
	}
	$map = [
		'login'            => '%s signed in',
		'logout'           => '%s signed out',
		'login_failed'     => 'Failed sign-in attempt',
		'login_locked'     => 'Sign-in paused after repeated failures',
		'team_add'         => '%s added a team member',
		'team_invite'      => '%s sent an invitation',
		'team_role'        => '%s changed a role',
		'team_disable'     => '%s deactivated an account',
		'team_enable'      => '%s reactivated an account',
		'team_edit'        => '%s edited account details',
		'team_password'    => '%s set a new password for someone',
		'team_reset_link'  => '%s sent a password reset link',
		'team_trash'       => '%s moved an account to the Bin',
		'team_restore'     => '%s restored an account from the Bin',
		'team_purge'       => '%s deleted an account permanently',
		'password_request' => 'Password reset requested',
		'password_reset'   => '%s set a new password from an emailed link',
		'password_set_failed' => 'Choosing a password from an emailed link did not work',
		'account_setup'    => '%s set their password and activated their account',
		'member_preview'   => '%s opened a read-only dashboard preview',
		'view_as_start'    => '%s viewed a team member dashboard',
		'view_as_end'      => '%s closed a team member dashboard',
		'self_photo'       => '%s changed their profile photo',
		'self_password'    => '%s changed their own password',
		'self_mfa_on'      => '%s turned on two-step sign-in',
		'self_mfa_off'     => '%s turned off two-step sign-in',
		'team_mfa_off'     => '%s switched off two-step sign-in for a team member',
		'login_mfa_failed' => 'Sign-in stopped after 5 wrong two-step codes',
		'self_email_start' => '%s asked to change their email',
		'self_email'       => '%s confirmed a new email address',
		'transfer_start'   => '%s started a CRM ownership transfer',
		'transfer_cancel'  => '%s cancelled a CRM ownership transfer',
		'transfer_decline' => '%s declined a CRM ownership transfer',
		'transfer_done'    => '%s accepted and completed a CRM ownership transfer',
		'owner_setup'      => 'CRM Supervisor set up from the server',
		'owner_recovered'  => 'CRM Supervisor recovered from the server',
		'migrated'         => 'CRM accounts moved to the separate CRM sign-in',
		'lead_add'         => '%s added a lead',
		'lead_assign'      => '%s handed over a lead',
		'lead_stage'       => '%s moved a lead to a new step',
		'lead_opt_out'     => '%s marked a customer as "do not contact"',
		'lead_delete'      => '%s deleted a lead',
		'discovery_add'    => '%s added an online enquiry',
		'discovery_status' => '%s updated an online enquiry',
		'settings_save'    => '%s changed CRM settings',
		'settings_secrets' => '%s changed connection keys',
		'settings_emergency' => '%s used the emergency stop',
		'job_retry'        => '%s retried a failed background job',
		'mfa_reset'        => 'Two-step sign-in reset from the server',
	];
	$text = sprintf($map[$row->action] ?? ('%s: ' . $row->action), $who);
	return $row->details ? $text . ' · ' . $row->details : $text;
}

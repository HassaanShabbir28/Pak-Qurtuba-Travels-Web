<?php
/**
 * CRM roles and permissions. These are CRM roles only: they are not WordPress roles and give no
 * access to wp-admin. Every screen and action checks permission on the server for the person who
 * is actually signed in.
 *
 * Ranking: CRM Supervisor (owner, exactly one) > Admin > Manager > Team Member / Auto Leads Operator.
 *
 * @package PqtCrm
 */

defined('ABSPATH') || exit;

/** Capabilities and what they allow. */
function pqt_crm_caps() {
	return [
		'pqt_access'          => 'Open the CRM',
		'pqt_own_leads'       => 'Work on leads assigned to them',
		'pqt_view_all_leads'  => 'See every lead',
		'pqt_assign_leads'    => 'Assign and reassign leads',
		'pqt_view_reports'    => 'See reports, team performance and the activity log',
		'pqt_auto_leads'      => 'Use the Auto Leads dashboard',
		'pqt_preview_members' => 'Open read-only previews of team members\' dashboards',
		'pqt_manage_team'     => 'Add, change and deactivate team accounts',
		'pqt_manage_settings' => 'Change CRM settings',
	];
}

/** CRM roles: slug => [label, short description, capabilities, rank]. */
function pqt_crm_roles() {
	$all = array_keys(pqt_crm_caps());
	return [
		'pqt_super'   => ['CRM Supervisor', 'The CRM owner. Full control of the CRM and every account, and the only one who can edit Admins or transfer ownership.', $all, 4],
		'pqt_admin'   => ['Admin - PQT CRM', 'Company management, for example the CEO. Runs the CRM and manages Managers, Team Members and Operators.', $all, 3],
		'pqt_manager' => ['Manager', 'Sees all leads, assigns work, follows team performance and can preview Team Members\' dashboards.', ['pqt_access', 'pqt_own_leads', 'pqt_view_all_leads', 'pqt_assign_leads', 'pqt_view_reports', 'pqt_auto_leads', 'pqt_preview_members'], 2],
		'pqt_agent'   => ['Team Member', 'Works on their own leads, calls and follow-ups.', ['pqt_access', 'pqt_own_leads'], 1],
		'pqt_auto'    => ['Auto Leads Operator', 'Reviews automatically found enquiries and research posts.', ['pqt_access', 'pqt_own_leads', 'pqt_auto_leads'], 1],
	];
}

function pqt_crm_role_label($slug) {
	return pqt_crm_roles()[$slug][0] ?? 'No CRM access';
}

function pqt_crm_role_desc($slug) {
	return pqt_crm_roles()[$slug][1] ?? '';
}

function pqt_crm_role_rank($slug) {
	return pqt_crm_roles()[$slug][3] ?? 0;
}

/** Does this account (default: the signed-in person) have a capability? */
function pqt_crm_can($cap, $a = null) {
	$a = $a ?: pqt_crm_me();
	if (!$a || $a->status !== 'active') return false;
	return in_array($cap, pqt_crm_roles()[$a->role][2] ?? [], true);
}

function pqt_crm_is_owner($a = null) {
	$a = $a ?: pqt_crm_me();
	return $a && $a->role === 'pqt_super' && $a->status === 'active';
}

/**
 * Roles the actor may give to others. The Supervisor role is never given here: it only moves by
 * ownership transfer. The Supervisor and Admins can create Admins.
 */
function pqt_crm_assignable_roles($actor = null) {
	$actor = $actor ?: pqt_crm_me();
	if (!pqt_crm_can('pqt_manage_team', $actor)) return [];
	$roles = pqt_crm_roles();
	unset($roles['pqt_super']);
	if (!in_array($actor->role, ['pqt_super', 'pqt_admin'], true)) unset($roles['pqt_admin']);
	return $roles;
}

/** May the actor manage (edit, reset, deactivate, delete) this account? Never themselves or the Supervisor. */
function pqt_crm_can_manage($target, $actor = null) {
	$actor = $actor ?: pqt_crm_me();
	if (!$actor || !$target || (int) $target->id === (int) $actor->id) return false;
	if ($target->role === 'pqt_super') return false;
	// An Admin may add another Admin, but only the Supervisor edits, deactivates or deletes Admins.
	if ($target->role === 'pqt_admin' && $actor->role !== 'pqt_super') return false;
	return isset(pqt_crm_assignable_roles($actor)[$target->role]);
}

/**
 * May the actor open a read-only preview of this member's dashboard?
 * Supervisor: anyone else. Admin: Managers, Team Members, Operators. Manager: Team Members and Operators.
 * Never yourself, never the Supervisor, never a deactivated or deleted account.
 */
function pqt_crm_can_preview($target, $actor = null) {
	$actor = $actor ?: pqt_crm_me();
	if (!$actor || !$target || (int) $target->id === (int) $actor->id) return false;
	if (!pqt_crm_can('pqt_preview_members', $actor)) return false;
	if ($target->status !== 'active' || $target->role === 'pqt_super') return false;
	return $actor->role === 'pqt_super' || pqt_crm_role_rank($target->role) < pqt_crm_role_rank($actor->role);
}

/** Can the actor see this account in the Team list at all? */
function pqt_crm_can_see_member($target, $actor = null) {
	$actor = $actor ?: pqt_crm_me();
	if (pqt_crm_can('pqt_manage_team', $actor)) return true;
	return pqt_crm_can_preview($target, $actor) || ($actor && (int) $target->id === (int) $actor->id);
}

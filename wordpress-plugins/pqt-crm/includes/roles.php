<?php
/**
 * CRM roles and permissions.
 *
 * Every screen and every action checks a capability on the server, so hiding a button is never
 * the only protection. The WordPress Administrator always has every CRM capability.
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
		'pqt_view_reports'    => 'See reports and team performance',
		'pqt_auto_leads'      => 'Use the Auto Leads dashboard',
		'pqt_manage_team'     => 'Add, change and deactivate team accounts',
		'pqt_manage_settings' => 'Change CRM settings',
	];
}

/** CRM roles: slug => [label, short description, capabilities]. */
function pqt_crm_roles() {
	$all = array_keys(pqt_crm_caps());
	return [
		'pqt_admin'   => ['Admin - PQT CRM', 'Company management, for example the CEO. Full control of the CRM and the team.', $all],
		'pqt_manager' => ['Manager', 'Sees all leads, assigns work, follows team performance.', ['pqt_access', 'pqt_own_leads', 'pqt_view_all_leads', 'pqt_assign_leads', 'pqt_view_reports', 'pqt_auto_leads']],
		'pqt_agent'   => ['Team Member', 'Works on their own leads, calls and follow-ups.', ['pqt_access', 'pqt_own_leads']],
		'pqt_auto'    => ['Auto Leads Operator', 'Reviews automatically found enquiries and research posts.', ['pqt_access', 'pqt_own_leads', 'pqt_auto_leads']],
	];
}

function pqt_crm_install_roles() {
	foreach (pqt_crm_roles() as $slug => [$label, , $caps]) {
		remove_role($slug); // re-create so capability changes in new versions apply
		add_role($slug, $label, array_fill_keys(array_merge(['read'], $caps), true));
	}
	$admin = get_role('administrator');
	if ($admin) foreach (array_keys(pqt_crm_caps()) as $cap) $admin->add_cap($cap);
}

/**
 * The CRM role slug of a user. WordPress Administrators are the "Supervisor": full control of the
 * website and the CRM, and the only people who can create CRM Admins.
 */
function pqt_crm_user_role($user = null) {
	$user = $user ?: wp_get_current_user();
	if (!$user || !$user->exists()) return '';
	if (in_array('administrator', (array) $user->roles, true)) return 'pqt_super';
	foreach (array_keys(pqt_crm_roles()) as $slug) if (in_array($slug, (array) $user->roles, true)) return $slug;
	return '';
}

function pqt_crm_role_label($slug) {
	if ($slug === 'pqt_super') return 'CRM Supervisor';
	return pqt_crm_roles()[$slug][0] ?? 'No CRM access';
}

function pqt_crm_role_desc($slug) {
	if ($slug === 'pqt_super') return 'Full control of the CRM, every account and every dashboard.';
	return pqt_crm_roles()[$slug][1] ?? '';
}

/** Roles the current user may give to others. The Supervisor and CRM Admins can add any CRM role, including other CRM Admins. */
function pqt_crm_assignable_roles() {
	$roles = pqt_crm_roles();
	return current_user_can('pqt_manage_team') ? $roles : [];
}

/** May the current user change this account? Nobody edits themselves or the Supervisor. */
function pqt_crm_can_edit_member(WP_User $member) {
	if ($member->ID === get_current_user_id()) return false;
	$r = pqt_crm_user_role($member);
	if ($r === 'pqt_super') return false;
	return isset(pqt_crm_assignable_roles()[$r]);
}

/** True for users whose only job is the CRM: they are kept out of wp-admin. */
function pqt_crm_is_crm_only($user = null) {
	$user = $user ?: wp_get_current_user();
	if (!$user || !$user->exists()) return false;
	return !array_intersect((array) $user->roles, ['administrator', 'editor', 'author']) && pqt_crm_user_role($user) !== '';
}

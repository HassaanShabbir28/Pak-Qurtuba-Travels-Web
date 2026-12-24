<?php
/**
 * Team: add members, change roles, deactivate. Admin only (pqt_manage_team).
 */
defined('ABSPATH') || exit;
$roles   = pqt_crm_assignable_roles();
$members = pqt_crm_team_members();
$me      = get_current_user_id();
?>
<div class="grid grid--side">
  <section class="card reveal">
    <div class="card__head">
      <h2 class="card__title"><svg class="i"><use href="#i-users"/></svg> Team members <span class="count"><?php echo count($members); ?></span></h2>
      <label class="search"><span class="sr">Search team</span><input class="input input--sm" type="search" placeholder="Search name or email" data-filter="#team-table"></label>
    </div>
    <div class="table-wrap">
      <table class="table" id="team-table">
        <thead><tr><th>Name</th><th>Role</th><th>Status</th><th>Last sign-in</th><th><span class="sr">Actions</span></th></tr></thead>
        <tbody>
        <?php foreach ($members as $m) :
          $r = pqt_crm_user_role($m);
          $off = (bool) get_user_meta($m->ID, 'pqt_disabled', true);
          $editable = pqt_crm_can_edit_member($m); ?>
          <tr data-row>
            <td><div class="who"><span class="avatar avatar--sm"><?php echo esc_html(pqt_crm_initials($m->display_name)); ?></span><span><strong><?php echo esc_html($m->display_name); ?></strong><small><?php echo esc_html($m->user_email); ?></small></span></div></td>
            <td>
              <?php if (!$editable) : ?>
                <span class="role-badge role-badge--<?php echo esc_attr($r); ?>"><?php echo esc_html(pqt_crm_role_label($r)); ?></span>
              <?php else : ?>
                <form method="post" class="inline-form">
                  <?php wp_nonce_field('pqt_crm_team', 'pqt_team_nonce'); ?>
                  <input type="hidden" name="do" value="role"><input type="hidden" name="user_id" value="<?php echo (int) $m->ID; ?>">
                  <label class="sr" for="role-<?php echo (int) $m->ID; ?>">Role for <?php echo esc_attr($m->display_name); ?></label>
                  <select class="input input--sm" id="role-<?php echo (int) $m->ID; ?>" name="role" data-autosubmit>
                    <?php foreach ($roles as $slug => [$label]) : ?><option value="<?php echo esc_attr($slug); ?>"<?php selected($r, $slug); ?>><?php echo esc_html($label); ?></option><?php endforeach; ?>
                  </select>
                </form>
              <?php endif; ?>
            </td>
            <td><span class="pill pill--<?php echo $off ? 'off' : 'on'; ?>"><?php echo $off ? 'Deactivated' : 'Active'; ?></span></td>
            <td class="muted"><?php echo esc_html(pqt_crm_when(get_user_meta($m->ID, 'pqt_last_login', true))); ?></td>
            <td class="right">
              <?php if ($editable) : ?>
                <form method="post" class="inline-form" data-confirm="<?php echo esc_attr($off ? 'Allow ' . $m->display_name . ' to sign in again?' : 'Deactivate ' . $m->display_name . '? They will be signed out of every device at once.'); ?>">
                  <?php wp_nonce_field('pqt_crm_team', 'pqt_team_nonce'); ?>
                  <input type="hidden" name="do" value="<?php echo $off ? 'enable' : 'disable'; ?>"><input type="hidden" name="user_id" value="<?php echo (int) $m->ID; ?>">
                  <button class="btn btn--<?php echo $off ? 'ghost' : 'danger'; ?> btn--sm" type="submit"><?php echo $off ? 'Reactivate' : 'Deactivate'; ?></button>
                </form>
              <?php else : ?>
                <span class="muted small"><?php echo $m->ID === $me ? 'You' : 'Supervisor only'; ?></span>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
      <div class="empty" data-empty hidden><p>No team member matches your search.</p></div>
    </div>
  </section>

  <section class="card reveal">
    <h2 class="card__title"><svg class="i"><use href="#i-plus"/></svg> Add a team member</h2>
    <form method="post" class="form" novalidate data-validate>
      <?php wp_nonce_field('pqt_crm_team', 'pqt_team_nonce'); ?>
      <input type="hidden" name="do" value="add">
      <label class="field"><span class="field__label">Full name</span><input class="input" name="name" required maxlength="80" autocomplete="off"><span class="field__error">Please enter their name.</span></label>
      <label class="field"><span class="field__label">Work email</span><input class="input" type="email" name="email" required maxlength="100" autocomplete="off"><span class="field__error">Please enter a valid email.</span></label>
      <fieldset class="field">
        <legend class="field__label">Role</legend>
        <div class="role-pick">
          <?php foreach ($roles as $slug => [$label, $desc]) : ?>
            <label class="role-pick__opt"><input type="radio" name="role" value="<?php echo esc_attr($slug); ?>" required<?php checked($slug, 'pqt_agent'); ?>><span><strong><?php echo esc_html($label); ?></strong><small><?php echo esc_html($desc); ?></small></span></label>
          <?php endforeach; ?>
        </div>
      </fieldset>
      <p class="hint"><?php echo current_user_can('manage_options') ? '' : 'Only the Supervisor can add CRM Admins. '; ?>They get an email with a link to set their own password. Nobody else ever sees it.</p>
      <button class="btn btn--primary btn--block" type="submit" data-loading-text="Adding…">Add team member</button>
    </form>
  </section>
</div>

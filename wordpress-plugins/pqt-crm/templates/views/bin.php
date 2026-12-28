<?php
/**
 * Bin: deleted accounts the actor may manage. Restore or delete permanently.
 */
defined('ABSPATH') || exit;
$items = pqt_crm_team_members(true);
$csrf  = pqt_crm_csrf_field('team');
?>
<section class="card reveal">
  <div class="card__head">
    <h2 class="card__title"><svg class="i"><use href="#i-trash"/></svg> Bin <span class="count"><?php echo count($items); ?></span></h2>
    <p class="muted small">Accounts here cannot sign in. Restore them, or delete them for good. Their past activity stays in the log either way.</p>
  </div>
  <?php if ($items) : ?>
  <div class="table-wrap">
    <table class="table">
      <thead><tr><th>Member</th><th>Role</th><th>Moved to Bin</th><th class="right">Manage</th></tr></thead>
      <tbody>
      <?php foreach ($items as $m) : $hid = '<input type="hidden" name="user_id" value="' . (int) $m->id . '">'; ?>
        <tr>
          <td><div class="who"><?php echo pqt_crm_avatar($m, 'avatar--sm'); // phpcs:ignore ?><span><strong><?php echo esc_html($m->display_name); ?></strong><small>@<?php echo esc_html($m->username); ?></small></span></div></td>
          <td><span class="role-badge role-badge--<?php echo esc_attr($m->role); ?>"><?php echo esc_html(pqt_crm_role_label($m->role)); ?></span></td>
          <td class="muted nowrap"><?php echo esc_html(pqt_crm_when($m->deleted_at)); ?></td>
          <td class="right"><div class="btn-row btn-row--end">
            <form method="post" action="<?php echo esc_url(pqt_crm_url('bin')); ?>"><?php echo $csrf . $hid; // phpcs:ignore ?><input type="hidden" name="do" value="restore"><button class="btn btn--ghost btn--sm" type="submit">Restore</button></form>
            <form method="post" action="<?php echo esc_url(pqt_crm_url('bin')); ?>" data-confirm="Delete <?php echo esc_attr($m->display_name); ?> permanently? This cannot be undone."><?php echo $csrf . $hid; // phpcs:ignore ?><input type="hidden" name="do" value="purge"><button class="btn btn--danger btn--sm" type="submit">Delete permanently</button></form>
          </div></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php else : ?>
    <div class="empty"><p>The Bin is empty.</p></div>
  <?php endif; ?>
</section>

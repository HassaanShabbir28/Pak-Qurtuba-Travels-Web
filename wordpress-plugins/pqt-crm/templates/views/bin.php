<?php
/**
 * Bin: deleted accounts. Restore or delete permanently.
 */
defined('ABSPATH') || exit;
$items = array_values(array_filter(pqt_crm_team_members(true), 'pqt_crm_can_edit_member'));
$nonce = wp_nonce_field('pqt_crm_team', 'pqt_team_nonce', true, false);
?>
<section class="card reveal">
  <div class="card__head">
    <h2 class="card__title"><svg class="i"><use href="#i-trash"/></svg> Bin <span class="count"><?php echo count($items); ?></span></h2>
    <p class="muted small">Accounts here cannot sign in. Restore them, or delete them for good.</p>
  </div>
  <?php if ($items) : ?>
  <div class="table-wrap">
    <table class="table">
      <thead><tr><th>Member</th><th>Role</th><th>Moved to Bin</th><th class="right">Manage</th></tr></thead>
      <tbody>
      <?php foreach ($items as $m) : $hid = '<input type="hidden" name="user_id" value="' . (int) $m->ID . '">'; ?>
        <tr>
          <td><div class="who"><?php echo pqt_crm_avatar($m, 'avatar--sm'); // phpcs:ignore ?><span><strong><?php echo esc_html($m->display_name); ?></strong><small>@<?php echo esc_html($m->user_login); ?></small></span></div></td>
          <td><span class="role-badge role-badge--<?php echo esc_attr(pqt_crm_user_role($m)); ?>"><?php echo esc_html(pqt_crm_role_label(pqt_crm_user_role($m))); ?></span></td>
          <td class="muted nowrap"><?php echo esc_html(pqt_crm_when(get_user_meta($m->ID, 'pqt_deleted', true))); ?></td>
          <td class="right"><div class="btn-row btn-row--end">
            <form method="post"><?php echo $nonce . $hid; // phpcs:ignore ?><input type="hidden" name="do" value="restore"><button class="btn btn--ghost btn--sm" type="submit">Restore</button></form>
            <form method="post" data-confirm="Delete <?php echo esc_attr($m->display_name); ?> permanently? This cannot be undone."><?php echo $nonce . $hid; // phpcs:ignore ?><input type="hidden" name="do" value="purge"><button class="btn btn--danger btn--sm" type="submit">Delete permanently</button></form>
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

<?php
/**
 * One team member: details, photo, new password, role, status, Bin, and view their dashboard.
 */
defined('ABSPATH') || exit;
$m = get_userdata(absint($_GET['id'] ?? ($_POST['user_id'] ?? 0)));
if (!$m || !pqt_crm_can_edit_member($m)) {
	include __DIR__ . '/denied.php';
	return;
}
$roles = pqt_crm_assignable_roles();
$r     = pqt_crm_user_role($m);
$off   = (bool) get_user_meta($m->ID, 'pqt_disabled', true);
$bin   = (bool) get_user_meta($m->ID, 'pqt_deleted', true);
$req   = get_user_meta($m->ID, 'pqt_pw_request', true);
$acts  = pqt_crm_recent_activity(8, $m->ID);
$nonce = wp_nonce_field('pqt_crm_team', 'pqt_team_nonce', true, false);
$hid   = '<input type="hidden" name="user_id" value="' . (int) $m->ID . '">';
?>
<a class="back-link back-link--inline" href="<?php echo esc_url(pqt_crm_url($bin ? 'bin' : 'team')); ?>"><span class="back-link__icon"><svg class="i"><use href="#i-arrow-left"/></svg></span><?php echo $bin ? 'Back to Bin' : 'Back to team'; ?></a>

<section class="member-head card reveal">
  <?php echo pqt_crm_avatar($m, 'avatar--xl'); // phpcs:ignore ?>
  <div class="member-head__info">
    <h2><?php echo esc_html($m->display_name); ?></h2>
    <p class="muted">@<?php echo esc_html($m->user_login); ?> · <?php echo esc_html($m->user_email); ?></p>
    <div class="tags">
      <span class="role-badge role-badge--<?php echo esc_attr($r); ?>"><?php echo esc_html(pqt_crm_role_label($r)); ?></span>
      <span class="pill pill--<?php echo $off ? 'off' : 'on'; ?>"><?php echo $bin ? 'In Bin' : ($off ? 'Deactivated' : 'Active'); ?></span>
      <?php if ($req) : ?><span class="pill pill--warn">Asked for a new password</span><?php endif; ?>
    </div>
  </div>
  <?php if (!$bin && pqt_crm_can_view_as($m)) : ?>
    <form method="post" class="member-head__act"><?php echo $nonce . $hid; // phpcs:ignore ?><input type="hidden" name="do" value="viewas">
      <button class="btn btn--primary" type="submit"><svg class="i"><use href="#i-eye"/></svg> View their dashboard</button>
    </form>
  <?php endif; ?>
</section>

<?php if ($bin) : ?>
<section class="card card--alert reveal">
  <h3 class="card__title"><svg class="i"><use href="#i-trash"/></svg> This account is in the Bin</h3>
  <p>It cannot sign in. Restore it to keep it, or delete it for good.</p>
  <div class="btn-row">
    <form method="post"><?php echo $nonce . $hid; // phpcs:ignore ?><input type="hidden" name="do" value="restore"><button class="btn btn--ghost" type="submit">Restore</button></form>
    <form method="post" data-confirm="Delete <?php echo esc_attr($m->display_name); ?> permanently? This cannot be undone."><?php echo $nonce . $hid; // phpcs:ignore ?><input type="hidden" name="do" value="purge"><button class="btn btn--danger" type="submit">Delete permanently</button></form>
  </div>
</section>
<?php else : ?>

<div class="grid grid--2">
  <section class="card reveal">
    <h3 class="card__title"><svg class="i"><use href="#i-user"/></svg> Details</h3>
    <form method="post" enctype="multipart/form-data" novalidate data-validate>
      <?php echo $nonce . $hid; // phpcs:ignore ?><input type="hidden" name="do" value="details">
      <label class="field"><span class="field__label">Full name</span><input class="input" name="name" required maxlength="80" value="<?php echo esc_attr($m->display_name); ?>"><span class="field__error">Please enter their name.</span></label>
      <label class="field"><span class="field__label">Email</span><input class="input" type="email" name="email" required maxlength="100" value="<?php echo esc_attr($m->user_email); ?>"><span class="field__error">Please enter a valid email.</span></label>
      <div class="field"><span class="field__label">Username</span><p class="readonly">@<?php echo esc_html($m->user_login); ?> <span class="muted small">· usernames cannot be changed</span></p></div>
      <label class="field photo-field"><span class="field__label">Profile photo</span>
        <span class="photo-pick"><span class="photo-pick__preview" data-photo-preview><?php echo pqt_crm_avatar($m, 'avatar--lg'); // phpcs:ignore ?></span>
        <input type="file" name="avatar" accept="image/jpeg,image/png,image/webp" data-photo></span>
      </label>
      <?php if (get_user_meta($m->ID, 'pqt_avatar', true)) : ?><label class="check"><input type="checkbox" name="remove_avatar" value="1"> Remove photo (show initials)</label><?php endif; ?>
      <div class="form-actions"><button class="btn btn--primary" type="submit" data-loading-text="Saving…">Save details</button></div>
    </form>
  </section>

  <section class="card reveal" id="password">
    <h3 class="card__title"><svg class="i"><use href="#i-key"/></svg> Password</h3>
    <?php $known = pqt_crm_can_see_password($m) ? pqt_crm_vault_get($m->ID) : ''; ?>
    <div class="field"><span class="field__label">Current password</span>
      <?php if ($known) : ?><span class="input-wrap"><input class="input" type="password" readonly value="<?php echo esc_attr($known); ?>" aria-label="Current password"><button class="input-wrap__btn" type="button" data-toggle-password aria-label="Show password">Show</button></span>
      <?php else : ?><p class="readonly muted small">Not saved yet: it was set before passwords were kept. Set a new one below and it will show here.</p><?php endif; ?>
    </div>
    <p class="muted small">A new password signs them out of every device.</p>
    <form method="post" novalidate data-validate>
      <?php echo $nonce . $hid; // phpcs:ignore ?><input type="hidden" name="do" value="password">
      <label class="field"><span class="field__label">New password</span>
        <span class="input-wrap"><input class="input" type="text" name="password" required minlength="10" autocomplete="new-password" data-password><button class="input-wrap__btn" type="button" data-generate>Generate</button></span>
        <span class="field__error">At least 10 characters, with letters and numbers.</span>
      </label>
      <div class="form-actions"><button class="btn btn--primary" type="submit" data-loading-text="Saving…">Set new password</button></div>
    </form>
  </section>

  <section class="card reveal">
    <h3 class="card__title"><svg class="i"><use href="#i-lock"/></svg> Role and access</h3>
    <form method="post" class="role-form">
      <?php echo $nonce . $hid; // phpcs:ignore ?><input type="hidden" name="do" value="role">
      <div class="role-pick">
        <?php foreach ($roles as $slug => [$label, $desc]) : ?>
          <label class="role-pick__opt"><input type="radio" name="role" value="<?php echo esc_attr($slug); ?>"<?php checked($slug, $r); ?>><span><strong><?php echo esc_html($label); ?></strong><small><?php echo esc_html($desc); ?></small></span></label>
        <?php endforeach; ?>
      </div>
      <div class="form-actions"><button class="btn btn--ghost" type="submit">Save role</button></div>
    </form>
  </section>

  <section class="card reveal">
    <h3 class="card__title"><svg class="i"><use href="#i-log"/></svg> Account</h3>
    <dl class="dl">
      <dt>Last sign-in</dt><dd><?php echo esc_html(pqt_crm_when(get_user_meta($m->ID, 'pqt_last_login', true))); ?></dd>
      <dt>Added on</dt><dd><?php echo esc_html(wp_date('j F Y', strtotime($m->user_registered . ' UTC'))); ?></dd>
    </dl>
    <?php if ($acts) : ?>
      <ol class="feed feed--compact">
        <?php foreach ($acts as $row) : ?><li><span class="feed__dot"></span><span><?php echo esc_html(pqt_crm_activity_text($row)); ?></span><time><?php echo esc_html(pqt_crm_when($row->created_at)); ?></time></li><?php endforeach; ?>
      </ol>
    <?php endif; ?>
    <div class="btn-row">
      <form method="post" data-confirm="<?php echo esc_attr($off ? 'Allow ' . $m->display_name . ' to sign in again?' : 'Deactivate ' . $m->display_name . '? They will be signed out of every device at once.'); ?>"><?php echo $nonce . $hid; // phpcs:ignore ?><input type="hidden" name="do" value="<?php echo $off ? 'enable' : 'disable'; ?>"><button class="btn btn--ghost" type="submit"><?php echo $off ? 'Reactivate' : 'Deactivate'; ?></button></form>
      <form method="post" data-confirm="Move <?php echo esc_attr($m->display_name); ?> to the Bin? They cannot sign in, and you can restore them later."><?php echo $nonce . $hid; // phpcs:ignore ?><input type="hidden" name="do" value="trash"><button class="btn btn--danger" type="submit"><svg class="i"><use href="#i-trash"/></svg> Move to Bin</button></form>
    </div>
  </section>
</div>
<?php endif; ?>

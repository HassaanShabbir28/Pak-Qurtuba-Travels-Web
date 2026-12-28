<?php
/**
 * Manage one team member: details, photo, new password or emailed reset link, role, status, Bin.
 * Saved passwords are never shown. The read-only dashboard preview is a separate page.
 */
defined('ABSPATH') || exit;
$m = pqt_crm_account(absint($_GET['id'] ?? ($_POST['user_id'] ?? 0)));
if (!$m || !pqt_crm_can_manage($m)) {
	include __DIR__ . '/denied.php';
	return;
}
$roles = pqt_crm_assignable_roles();
$bin   = $m->status === 'deleted';
$off   = $m->status === 'disabled';
$acts  = pqt_crm_recent_activity(8, $m->id);
$csrf  = pqt_crm_csrf_field('team');
$hid   = '<input type="hidden" name="user_id" value="' . (int) $m->id . '">';
$self  = esc_url(add_query_arg('id', $m->id, pqt_crm_url('member')));
?>
<a class="back-link back-link--inline" href="<?php echo esc_url(pqt_crm_url($bin ? 'bin' : 'team')); ?>"><span class="back-link__icon"><svg class="i"><use href="#i-arrow-left"/></svg></span><?php echo $bin ? 'Back to Bin' : 'Back to team'; ?></a>

<section class="member-head card reveal">
  <?php echo pqt_crm_avatar($m, 'avatar--xl'); // phpcs:ignore ?>
  <div class="member-head__info">
    <h2><?php echo esc_html($m->display_name); ?></h2>
    <p class="muted">@<?php echo esc_html($m->username); ?> · <?php echo esc_html($m->email); ?></p>
    <div class="tags">
      <span class="role-badge role-badge--<?php echo esc_attr($m->role); ?>"><?php echo esc_html(pqt_crm_role_label($m->role)); ?></span>
      <span class="pill pill--<?php echo pqt_crm_status_label($m) === 'Active' ? 'on' : 'off'; ?>"><?php echo esc_html(pqt_crm_status_label($m)); ?></span>
    </div>
  </div>
  <?php if (pqt_crm_can_preview($m)) : ?>
    <a class="btn btn--primary member-head__act" href="<?php echo esc_url(add_query_arg('id', $m->id, pqt_crm_url('member-dashboard'))); ?>"><svg class="i"><use href="#i-eye"/></svg> Preview their dashboard</a>
  <?php endif; ?>
</section>

<?php if ($bin) : ?>
<section class="card card--alert reveal">
  <h3 class="card__title"><svg class="i"><use href="#i-trash"/></svg> This account is in the Bin</h3>
  <p>It cannot sign in. Restore it to keep it, or delete it for good.</p>
  <div class="btn-row">
    <form method="post" action="<?php echo $self; // phpcs:ignore ?>"><?php echo $csrf . $hid; // phpcs:ignore ?><input type="hidden" name="do" value="restore"><button class="btn btn--ghost" type="submit">Restore</button></form>
    <form method="post" action="<?php echo esc_url(pqt_crm_url('bin')); ?>" data-confirm="Delete <?php echo esc_attr($m->display_name); ?> permanently? This cannot be undone."><?php echo $csrf . $hid; // phpcs:ignore ?><input type="hidden" name="do" value="purge"><button class="btn btn--danger" type="submit">Delete permanently</button></form>
  </div>
</section>
<?php else : ?>

<div class="grid grid--2">
  <section class="card reveal">
    <h3 class="card__title"><svg class="i"><use href="#i-user"/></svg> Details</h3>
    <form method="post" action="<?php echo $self; // phpcs:ignore ?>" enctype="multipart/form-data" novalidate data-validate>
      <?php echo $csrf . $hid; // phpcs:ignore ?><input type="hidden" name="do" value="details">
      <label class="field"><span class="field__label">Full name</span><input class="input" name="name" required maxlength="80" value="<?php echo esc_attr($m->display_name); ?>"><span class="field__error">Please enter their name.</span></label>
      <label class="field"><span class="field__label">Email</span><input class="input" type="email" name="email" required maxlength="100" value="<?php echo esc_attr($m->email); ?>"><span class="field__error">Please enter a valid email.</span></label>
      <div class="field"><span class="field__label">Username</span><p class="readonly">@<?php echo esc_html($m->username); ?> <span class="muted small">· usernames cannot be changed</span></p></div>
      <label class="field photo-field"><span class="field__label">Profile photo</span>
        <span class="photo-pick"><span class="photo-pick__preview" data-photo-preview><?php echo pqt_crm_avatar($m, 'avatar--lg'); // phpcs:ignore ?></span>
        <input type="file" name="avatar" accept="image/jpeg,image/png,image/webp" data-photo></span>
      </label>
      <?php if ($m->avatar_id) : ?><label class="check"><input type="checkbox" name="remove_avatar" value="1"> Remove photo (show initials)</label><?php endif; ?>
      <div class="form-actions"><button class="btn btn--primary" type="submit" data-loading-text="Saving…">Save details</button></div>
    </form>
  </section>

  <section class="card reveal" id="password">
    <h3 class="card__title"><svg class="i"><use href="#i-key"/></svg> Password</h3>
    <p class="muted small">Saved passwords are never shown to anyone. <?php echo pqt_crm_has_password($m) ? 'Last changed ' . esc_html(pqt_crm_when($m->pass_changed_at)) . '.' : 'They have not set a password yet (invitation pending).'; ?></p>
    <form method="post" action="<?php echo $self; // phpcs:ignore ?>" class="btn-row">
      <?php echo $csrf . $hid; // phpcs:ignore ?><input type="hidden" name="do" value="reset_link">
      <button class="btn btn--ghost" type="submit" data-loading-text="Sending…"><?php echo pqt_crm_has_password($m) ? 'Email them a reset link' : 'Resend invitation'; ?></button>
    </form>
    <?php if (pqt_crm_mfa_on($m)) : ?>
    <form method="post" action="<?php echo $self; // phpcs:ignore ?>" class="btn-row" data-confirm="Switch off two-step sign-in for this person? Use this only if they lost their phone and backup codes.">
      <?php echo $csrf . $hid; // phpcs:ignore ?><input type="hidden" name="do" value="mfa_off">
      <span class="muted small">Two-step sign-in is on.</span><button class="btn btn--ghost" type="submit">Switch it off (lost phone)</button>
    </form>
    <?php endif; ?>
    <p class="muted small">Or set a new password yourself and give it to them privately. This signs them out of every device.</p>
    <form method="post" action="<?php echo $self; // phpcs:ignore ?>" novalidate data-validate>
      <?php echo $csrf . $hid; // phpcs:ignore ?><input type="hidden" name="do" value="password">
      <label class="field"><span class="field__label">New password</span>
        <span class="input-wrap"><input class="input" type="text" name="password" required minlength="10" autocomplete="new-password" data-password><button class="input-wrap__btn" type="button" data-generate>Generate</button></span>
        <span class="field__error">At least 10 characters, with letters and numbers.</span>
      </label>
      <div class="form-actions"><button class="btn btn--primary" type="submit" data-loading-text="Saving…">Set new password</button></div>
    </form>
  </section>

  <section class="card reveal">
    <h3 class="card__title"><svg class="i"><use href="#i-lock"/></svg> Role and access</h3>
    <form method="post" action="<?php echo $self; // phpcs:ignore ?>" class="role-form">
      <?php echo $csrf . $hid; // phpcs:ignore ?><input type="hidden" name="do" value="role">
      <div class="role-pick">
        <?php foreach ($roles as $slug => [$label, $desc]) : ?>
          <label class="role-pick__opt"><input type="radio" name="role" value="<?php echo esc_attr($slug); ?>"<?php checked($slug, $m->role); ?>><span><strong><?php echo esc_html($label); ?></strong><small><?php echo esc_html($desc); ?></small></span></label>
        <?php endforeach; ?>
      </div>
      <p class="hint">Changing the role signs them out, so the new permissions apply at once.</p>
      <div class="form-actions"><button class="btn btn--ghost" type="submit">Save role</button></div>
    </form>
  </section>

  <section class="card reveal">
    <h3 class="card__title"><svg class="i"><use href="#i-log"/></svg> Account</h3>
    <dl class="dl">
      <dt>Last sign-in</dt><dd><?php echo esc_html(pqt_crm_when($m->last_login_at)); ?></dd>
      <dt>Added on</dt><dd><?php echo esc_html(wp_date('j F Y', strtotime($m->created_at . ' UTC'))); ?></dd>
    </dl>
    <?php if ($acts) : ?>
      <ol class="feed feed--compact">
        <?php foreach ($acts as $row) : ?><li><span class="feed__dot"></span><span><?php echo esc_html(pqt_crm_activity_text($row)); ?></span><time><?php echo esc_html(pqt_crm_when($row->created_at)); ?></time></li><?php endforeach; ?>
      </ol>
    <?php endif; ?>
    <div class="btn-row">
      <form method="post" action="<?php echo $self; // phpcs:ignore ?>" data-confirm="<?php echo esc_attr($off ? 'Allow ' . $m->display_name . ' to sign in again?' : 'Deactivate ' . $m->display_name . '? They will be signed out of every device at once.'); ?>"><?php echo $csrf . $hid; // phpcs:ignore ?><input type="hidden" name="do" value="<?php echo $off ? 'enable' : 'disable'; ?>"><button class="btn btn--ghost" type="submit"><?php echo $off ? 'Reactivate' : 'Deactivate'; ?></button></form>
      <form method="post" action="<?php echo $self; // phpcs:ignore ?>" data-confirm="Move <?php echo esc_attr($m->display_name); ?> to the Bin? They cannot sign in, and you can restore them later."><?php echo $csrf . $hid; // phpcs:ignore ?><input type="hidden" name="do" value="trash"><button class="btn btn--danger" type="submit"><svg class="i"><use href="#i-trash"/></svg> Move to Bin</button></form>
    </div>
  </section>
</div>
<?php endif; ?>

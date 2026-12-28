<?php
/**
 * My account: always the signed-in person's own account. No saved password is ever shown.
 */
defined('ABSPATH') || exit;
$me      = pqt_crm_me();
$csrf    = pqt_crm_csrf_field('self');
$pending = pqt_crm_token_open($me->id, 'email');
$owner   = pqt_crm_is_owner($me);
$pwfield = function ($name, $label, $auto, $gen = false) {
	echo '<label class="field"><span class="field__label">' . esc_html($label) . '</span><span class="input-wrap"><input class="input" type="password" name="' . esc_attr($name) . '" required' . ($auto === 'new-password' ? ' minlength="10"' : '') . ' autocomplete="' . esc_attr($auto) . '"' . ($gen ? ' data-password' : '') . '>';
	echo '<button class="input-wrap__btn" type="button" data-toggle-password aria-label="Show what I typed">Show</button>';
	echo '</span><span class="field__error">' . ($auto === 'new-password' ? 'At least 10 characters, with letters and numbers.' : 'Please enter your current password.') . '</span></label>';
};
?>
<div class="grid grid--2">
  <section class="card reveal">
    <div class="profile">
      <?php echo pqt_crm_avatar($me, 'avatar--xl'); // phpcs:ignore ?>
      <div><h2 class="profile__name"><?php echo esc_html($me->display_name); ?></h2><p class="muted"><?php echo esc_html($me->email); ?></p>
      <span class="role-badge role-badge--<?php echo esc_attr($me->role); ?>"><?php echo esc_html(pqt_crm_role_label($me->role)); ?></span></div>
    </div>
    <dl class="dl">
      <dt>Username</dt><dd><?php echo esc_html($me->username); ?></dd>
      <dt>Password</dt><dd><span class="muted small">Hidden. Nobody can see it, not even admins.<?php if ($me->pass_changed_at) : ?> Last changed <?php echo esc_html(pqt_crm_when($me->pass_changed_at)); ?>.<?php endif; ?></span></dd>
      <dt>Last sign-in</dt><dd><?php echo esc_html(pqt_crm_when($me->last_login_at)); ?></dd>
      <dt>Member since</dt><dd><?php echo esc_html(wp_date('j F Y', strtotime($me->created_at . ' UTC'))); ?></dd>
    </dl>
    <form method="post" class="self-name">
      <?php echo $csrf; // phpcs:ignore ?><input type="hidden" name="do" value="name">
      <label class="field"><span class="field__label">Your name</span><input class="input" name="name" required maxlength="80" value="<?php echo esc_attr($me->display_name); ?>"></label>
      <button class="btn btn--ghost btn--sm" type="submit">Save name</button>
    </form>
    <form method="post" enctype="multipart/form-data" class="self-photo">
      <?php echo $csrf; // phpcs:ignore ?><input type="hidden" name="do" value="photo">
      <span class="field__label">Profile photo</span>
      <span class="photo-pick"><span class="photo-pick__preview" data-photo-preview><?php echo pqt_crm_avatar($me, 'avatar--lg'); // phpcs:ignore ?></span>
      <input type="file" name="avatar" accept="image/jpeg,image/png,image/webp" data-photo><span class="hint">JPG, PNG or WebP, up to 2 MB.</span></span>
      <div class="btn-row">
        <button class="btn btn--primary" type="submit" data-loading-text="Uploading…">Save photo</button>
        <?php if ($me->avatar_id) : ?><button class="btn btn--ghost" type="submit" name="remove_avatar" value="1">Remove photo</button><?php endif; ?>
      </div>
    </form>
  </section>

  <section class="card reveal">
    <h3 class="card__title"><svg class="i"><use href="#i-key"/></svg> Change password</h3>
    <form method="post" novalidate data-validate>
      <?php echo $csrf; // phpcs:ignore ?><input type="hidden" name="do" value="password">
      <?php $pwfield('current', 'Current password', 'current-password'); ?>
      <?php $pwfield('password', 'New password', 'new-password', true); ?>
      <label class="field"><span class="field__label">New password again</span><input class="input" type="password" name="password2" required minlength="10" autocomplete="new-password"><span class="field__error">Please type the new password again.</span></label>
      <div class="form-actions"><button class="btn btn--primary" type="submit" data-loading-text="Saving…">Change password</button></div>
    </form>
    <ul class="tips">
      <li>Other devices are signed out when you change it. Your website (WordPress) password does not change.</li>
      <li>Forgot it? Sign out and press <strong>Forgot password?</strong> to get an emailed link.</li>
    </ul>

    <h3 class="card__title"><svg class="i"><use href="#i-user"/></svg> Change email</h3>
    <?php if ($pending) : ?><p class="notice notice--success">Waiting for confirmation of <strong><?php echo esc_html($pending->data['email'] ?? ''); ?></strong>. Open the link we emailed there.</p><?php endif; ?>
    <form method="post" novalidate data-validate>
      <?php echo $csrf; // phpcs:ignore ?><input type="hidden" name="do" value="email">
      <label class="field"><span class="field__label">New email</span><input class="input" type="email" name="email" required maxlength="100" autocomplete="email"><span class="field__error">Please enter a valid email.</span></label>
      <?php $pwfield('current', 'Current password', 'current-password'); ?>
      <div class="form-actions"><button class="btn btn--ghost" type="submit" data-loading-text="Sending…">Send confirmation link</button></div>
    </form>
    <a class="btn btn--ghost" href="<?php echo esc_url(pqt_crm_logout_url()); ?>">Sign out</a>
  </section>
</div>

<?php if ($owner) :
  $p = pqt_crm_pending_transfer();
  $cands = pqt_crm_transfer_candidates(); ?>
<section class="card reveal transfer" id="transfer">
  <h3 class="card__title"><svg class="i"><use href="#i-lock"/></svg> Transfer CRM ownership</h3>
  <p>Use this when a new person should own the CRM, for example if you leave the company. You never share your password: the new Supervisor accepts from a link emailed to them and chooses their own password. Until they accept, nothing changes and you can cancel.</p>
  <?php if ($p) : $pt = pqt_crm_account($p->account_id); ?>
    <div class="notice notice--success" role="status">Pending: offered to <strong><?php echo esc_html($pt ? $pt->display_name : 'unknown'); ?></strong>, expires <?php echo esc_html(wp_date('j M Y, g:i a', strtotime($p->expires_at . ' UTC'))); ?>. Afterwards you will: <?php echo esc_html(pqt_crm_transfer_outcomes()[$p->data['outcome'] ?? ''] ?? ''); ?>.</div>
    <form method="post" data-confirm="Cancel the ownership transfer? The emailed link will stop working.">
      <?php echo $csrf; // phpcs:ignore ?><input type="hidden" name="do" value="transfer_cancel">
      <button class="btn btn--danger" type="submit">Cancel transfer</button>
    </form>
  <?php elseif (!$cands) : ?>
    <div class="empty"><p>No one can receive ownership yet. Add the person in Team first; once they have set their own password, they appear here.</p></div>
  <?php else : ?>
    <form method="post" novalidate data-validate data-confirm="Offer CRM ownership? You stay Supervisor until they accept.">
      <?php echo $csrf; // phpcs:ignore ?><input type="hidden" name="do" value="transfer">
      <div class="form-grid">
        <label class="field"><span class="field__label">New Supervisor</span>
          <select class="input" name="to" required><option value="">Choose a team member</option>
          <?php foreach ($cands as $c) : ?><option value="<?php echo (int) $c->id; ?>"><?php echo esc_html($c->display_name . ' · @' . $c->username . ' · ' . $c->email . ' · ' . pqt_crm_role_label($c->role)); ?></option><?php endforeach; ?>
          </select><span class="field__error">Please choose who receives ownership.</span></label>
        <label class="field"><span class="field__label">After the transfer, I will</span>
          <select class="input" name="outcome" required><option value="">Choose</option>
          <?php foreach (pqt_crm_transfer_outcomes() as $k => $l) : ?><option value="<?php echo esc_attr($k); ?>"><?php echo esc_html($l); ?></option><?php endforeach; ?>
          </select><span class="field__error">Please choose.</span></label>
      </div>
      <?php $pwfield('current', 'Your current password (to confirm it is you)', 'current-password'); ?>
      <label class="check field"><input type="checkbox" name="confirm" value="1" required> I understand: when they accept, they become the only CRM Supervisor and I lose Supervisor access.</label>
      <div class="form-actions"><button class="btn btn--primary" type="submit" data-loading-text="Sending…">Send transfer offer</button></div>
    </form>
  <?php endif; ?>
  <p class="hint">Security note: this keeps ordinary website logins out of the CRM. Anyone with full access to the hosting account or database could still change it, so keep hosting access limited to people you trust.</p>
</section>
<?php endif; ?>

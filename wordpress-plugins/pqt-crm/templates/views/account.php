<?php
/**
 * My account: details, photo, own password. Read only while viewing someone else's dashboard.
 */
defined('ABSPATH') || exit;
$user  = pqt_crm_subject();
$role  = pqt_crm_user_role($user);
$own   = !pqt_crm_viewed_user();
$known = pqt_crm_can_see_password($user) || (!$own && current_user_can('pqt_manage_team')) ? pqt_crm_vault_get($user->ID) : '';
$nonce = wp_nonce_field('pqt_crm_self', 'pqt_self_nonce', true, false);
?>
<div class="grid grid--2">
  <section class="card reveal">
    <div class="profile">
      <?php echo pqt_crm_avatar($user, 'avatar--xl'); // phpcs:ignore ?>
      <div><h2 class="profile__name"><?php echo esc_html($user->display_name); ?></h2><p class="muted"><?php echo esc_html($user->user_email); ?></p>
      <span class="role-badge role-badge--<?php echo esc_attr($role); ?>"><?php echo esc_html(pqt_crm_role_label($role)); ?></span></div>
    </div>
    <dl class="dl">
      <dt>Username</dt><dd><?php echo esc_html($user->user_login); ?></dd>
      <dt>Password</dt><dd><?php if ($known) : ?><span class="input-wrap input-wrap--inline"><input class="input input--sm" type="password" readonly value="<?php echo esc_attr($known); ?>" aria-label="Password"><button class="input-wrap__btn" type="button" data-toggle-password aria-label="Show password">Show</button></span><?php else : ?><span class="muted small">Not saved yet. It appears here after the next password change.</span><?php endif; ?></dd>
      <dt>Last sign-in</dt><dd><?php echo esc_html(pqt_crm_when(get_user_meta($user->ID, 'pqt_last_login', true))); ?></dd>
      <dt>Member since</dt><dd><?php echo esc_html(wp_date('j F Y', strtotime($user->user_registered . ' UTC'))); ?></dd>
    </dl>
    <?php if ($own) : ?>
    <form method="post" enctype="multipart/form-data" class="self-photo">
      <?php echo $nonce; // phpcs:ignore ?><input type="hidden" name="do" value="photo">
      <span class="field__label">Profile photo</span>
      <span class="photo-pick"><span class="photo-pick__preview" data-photo-preview><?php echo pqt_crm_avatar($user, 'avatar--lg'); // phpcs:ignore ?></span>
      <input type="file" name="avatar" accept="image/jpeg,image/png,image/webp" data-photo><span class="hint">JPG, PNG or WebP, up to 2 MB.</span></span>
      <div class="btn-row">
        <button class="btn btn--primary" type="submit" data-loading-text="Uploading…">Save photo</button>
        <?php if (get_user_meta($user->ID, 'pqt_avatar', true)) : ?><button class="btn btn--ghost" type="submit" name="remove_avatar" value="1">Remove photo</button><?php endif; ?>
      </div>
    </form>
    <?php endif; ?>
  </section>

  <section class="card reveal">
    <h3 class="card__title"><svg class="i"><use href="#i-key"/></svg> Change password</h3>
    <?php if ($own) : ?>
    <form method="post" novalidate data-validate>
      <?php echo $nonce; // phpcs:ignore ?><input type="hidden" name="do" value="password">
      <label class="field"><span class="field__label">Current password</span>
        <span class="input-wrap"><input class="input" type="password" name="current" required autocomplete="current-password"><button class="input-wrap__btn" type="button" data-toggle-password aria-label="Show password">Show</button></span>
        <span class="field__error">Please enter your current password.</span></label>
      <label class="field"><span class="field__label">New password</span>
        <span class="input-wrap"><input class="input" type="text" name="password" required minlength="10" autocomplete="new-password" data-password><button class="input-wrap__btn" type="button" data-generate>Generate</button></span>
        <span class="field__error">At least 10 characters, with letters and numbers.</span></label>
      <div class="form-actions"><button class="btn btn--primary" type="submit" data-loading-text="Saving…">Change password</button></div>
    </form>
    <ul class="tips">
      <li>Forgot it? Sign out and press <strong>Forgot password?</strong>. Your admin sets a new one.</li>
      <li>Sign out on shared computers.</li>
    </ul>
    <a class="btn btn--ghost" href="<?php echo esc_url(wp_nonce_url(pqt_crm_url('logout'), 'pqt_crm_logout')); ?>">Sign out</a>
    <?php else : ?>
      <p class="muted">Read only while viewing. To set a new password for <?php echo esc_html($user->display_name); ?>, open them from Team.</p>
      <a class="btn btn--ghost" href="<?php echo esc_url(add_query_arg('id', $user->ID, pqt_crm_url('member'))); ?>">Open in Team</a>
    <?php endif; ?>
  </section>
</div>

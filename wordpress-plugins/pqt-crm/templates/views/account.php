<?php
/**
 * My account.
 */
defined('ABSPATH') || exit;
$user = wp_get_current_user();
$role = pqt_crm_user_role($user);
?>
<div class="grid grid--2">
  <section class="card reveal">
    <div class="profile">
      <?php echo pqt_crm_avatar($user, 'avatar--lg'); // phpcs:ignore ?>
      <div><h2 class="profile__name"><?php echo esc_html($user->display_name); ?></h2><p class="muted"><?php echo esc_html($user->user_email); ?></p>
      <span class="role-badge role-badge--<?php echo esc_attr($role); ?>"><?php echo esc_html(pqt_crm_role_label($role)); ?></span></div>
    </div>
    <dl class="dl">
      <dt>Username</dt><dd><?php echo esc_html($user->user_login); ?></dd>
      <dt>Last sign-in</dt><dd><?php echo esc_html(pqt_crm_when(get_user_meta($user->ID, 'pqt_last_login', true))); ?></dd>
      <dt>Member since</dt><dd><?php echo esc_html(wp_date('j F Y', strtotime($user->user_registered . ' UTC'))); ?></dd>
    </dl>
  </section>
  <section class="card reveal">
    <h3 class="card__title"><svg class="i"><use href="#i-lock"/></svg> Password and safety</h3>
    <p>Need a new password? Sign out and press <strong>Forgot password?</strong> on the sign-in page. Your admin is told and will set a new one for you.</p>
    <ul class="tips">
      <li>Never share your password, even with colleagues.</li>
      <li>Sign out on shared computers.</li>
      <li>If you think someone used your account, tell your admin straight away. They can set a new password and sign you out of every device.</li>
    </ul>
    <a class="btn btn--ghost" href="<?php echo esc_url(wp_nonce_url(pqt_crm_url('logout'), 'pqt_crm_logout')); ?>">Sign out</a>
  </section>
</div>

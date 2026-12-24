<?php
/**
 * Forgot password: sends a request to the admins, who set a new password.
 *
 * @var array|null $notice
 */
defined('ABSPATH') || exit;
$title = 'Forgot password';
include __DIR__ . '/head.php';
?>
<body class="crm-auth">
<main class="auth">
  <section class="auth__brand" aria-hidden="true">
    <img class="auth__logo" src="<?php echo esc_url(pqt_crm_theme_asset('img/brand/lockup-640.webp')); ?>" alt="" width="320" height="259">
    <p class="auth__tag">Your admin will set a new password for you.</p>
    <p class="auth__small">For your safety, passwords are only reset by the CRM admins.</p>
    <svg class="auth__route" viewBox="0 0 600 140" preserveAspectRatio="none"><path class="auth__path" d="M10 120 C 140 20, 260 140, 390 60 S 540 20, 590 16"/><circle class="auth__dot auth__dot--a" cx="10" cy="120" r="5"/><circle class="auth__dot auth__dot--b" cx="590" cy="16" r="5"/></svg>
  </section>
  <section class="auth__panel">
    <form class="auth__form" method="post" action="<?php echo esc_url(pqt_crm_url('forgot')); ?>" novalidate>
      <h1 class="auth__title">Forgot your password?</h1>
      <p class="auth__lead">Enter your username or email. We will ask your admin to set a new password.</p>
      <?php if ($notice) : ?>
        <div class="notice notice--<?php echo esc_attr($notice[0]); ?>" role="status"><?php echo esc_html($notice[1]); ?></div>
      <?php endif; ?>
      <?php if (!$notice || $notice[0] !== 'success') : ?>
        <label class="field">
          <span class="field__label">Username or email</span>
          <input class="input" type="text" name="who" autocomplete="username" required autofocus maxlength="100">
        </label>
        <?php wp_nonce_field('pqt_crm_forgot', 'pqt_forgot_nonce'); ?>
        <button class="btn btn--primary btn--block" type="submit" data-loading-text="Sending…">Send request to admin</button>
      <?php endif; ?>
      <a class="back-link" href="<?php echo esc_url(pqt_crm_url('login')); ?>"><span class="back-link__icon"><svg class="i" viewBox="0 0 24 24"><path d="M19 12H5M12 19l-7-7 7-7"/></svg></span>Back to sign in</a>
    </form>
  </section>
</main>
<script src="<?php echo esc_url(pqt_crm_asset('crm.js')); ?>" defer></script>
</body>
</html>

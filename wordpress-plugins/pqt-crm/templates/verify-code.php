<?php
/**
 * Two-step sign-in: the 6-digit code from the authenticator app (or a backup code).
 *
 * @var string $error
 */
defined('ABSPATH') || exit;
$title = 'Enter your code';
include __DIR__ . '/head.php';
?>
<body class="crm-auth">
<main class="auth">
  <section class="auth__brand" aria-hidden="true">
    <img class="auth__logo" src="<?php echo esc_url(pqt_crm_theme_asset('img/brand/lockup-640.webp')); ?>" alt="" width="320" height="259">
    <p class="auth__tag">One more step keeps your account safe.</p>
    <p class="auth__small">Even if someone learns your password, they cannot sign in without your phone.</p>
    <svg class="auth__route" viewBox="0 0 600 140" preserveAspectRatio="none"><path class="auth__path" d="M10 120 C 140 20, 260 140, 390 60 S 540 20, 590 16"/><circle class="auth__dot auth__dot--a" cx="10" cy="120" r="5"/><circle class="auth__dot auth__dot--b" cx="590" cy="16" r="5"/></svg>
  </section>
  <section class="auth__panel">
    <form class="auth__form" method="post" action="<?php echo esc_url(pqt_crm_url('verify-code')); ?>" novalidate>
      <h1 class="auth__title">Enter your code</h1>
      <p class="auth__lead">Open your authenticator app and type the 6-digit code for Pak Qurtuba CRM. Lost your phone? Type one of your backup codes.</p>
      <?php if ($error) : ?>
        <div class="notice notice--error" role="alert"><?php echo esc_html($error); ?></div>
      <?php endif; ?>
      <label class="field">
        <span class="field__label">Code</span>
        <input class="input" type="text" name="code" inputmode="numeric" autocomplete="one-time-code" required autofocus maxlength="12" pattern="[0-9A-Za-z\- ]{6,12}">
      </label>
      <?php echo pqt_crm_form_token_field('mfa'); // phpcs:ignore ?>
      <button class="btn btn--primary btn--block" type="submit" data-loading-text="Checking…">Sign in</button>
      <a class="back-link" href="<?php echo esc_url(pqt_crm_url('login')); ?>"><span class="back-link__icon"><svg class="i" viewBox="0 0 24 24"><path d="M19 12H5M12 19l-7-7 7-7"/></svg></span>Back to sign in</a>
    </form>
  </section>
</main>
<script src="<?php echo esc_url(pqt_crm_asset('crm.js')); ?>" defer></script>
</body>
</html>

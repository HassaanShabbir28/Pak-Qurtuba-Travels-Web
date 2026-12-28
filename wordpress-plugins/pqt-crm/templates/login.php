<?php
/**
 * CRM sign-in page.
 *
 * @var string $error
 */
defined('ABSPATH') || exit;
$title = 'Sign in';
include __DIR__ . '/head.php';
$signed_out = isset($_GET['signed_out']);
?>
<body class="crm-auth">
<main class="auth">
  <section class="auth__brand" aria-hidden="true">
    <img class="auth__logo" src="<?php echo esc_url(pqt_crm_theme_asset('img/brand/lockup-640.webp')); ?>" alt="" width="320" height="259">
    <p class="auth__tag">Every enquiry in one place. Every customer followed up.</p>
    <svg class="auth__route" viewBox="0 0 600 140" preserveAspectRatio="none">
      <path class="auth__path" d="M10 120 C 140 20, 260 140, 390 60 S 540 20, 590 16"/>
      <circle class="auth__dot auth__dot--a" cx="10" cy="120" r="5"/>
      <circle class="auth__dot auth__dot--b" cx="590" cy="16" r="5"/>
    </svg>
    <p class="auth__small">Private system for the Pak Qurtuba Travels team.</p>
  </section>

  <section class="auth__panel">
    <form class="auth__form" method="post" action="<?php echo esc_url(pqt_crm_url('login')); ?>" novalidate>
      <h1 class="auth__title">Team sign in</h1>
      <p class="auth__lead">Use your CRM email or username. Your website (WordPress) login does not work here.</p>

      <?php if ($error) : ?>
        <div class="notice notice--error" role="alert"><?php echo esc_html($error); ?></div>
      <?php elseif ($signed_out) : ?>
        <div class="notice notice--success" role="status">You have signed out.</div>
      <?php elseif (isset($_GET['done'])) : ?>
        <div class="notice notice--success" role="status">Saved. Please sign in with your new password.</div>
      <?php endif; ?>

      <label class="field">
        <span class="field__label">Email or username</span>
        <input class="input" type="text" name="log" autocomplete="username" required autofocus value="<?php echo esc_attr(sanitize_text_field(wp_unslash($_POST['log'] ?? ''))); ?>">
      </label>
      <label class="field">
        <span class="field__label">Password</span>
        <span class="input-wrap">
          <input class="input" type="password" name="pwd" autocomplete="current-password" required>
          <button class="input-wrap__btn" type="button" data-toggle-password aria-label="Show password">Show</button>
        </span>
      </label>
      <div class="auth__row">
        <label class="check"><input type="checkbox" name="rememberme" value="1"> Keep me signed in</label>
        <a href="<?php echo esc_url(pqt_crm_url('forgot')); ?>">Forgot password?</a>
      </div>
      <?php echo pqt_crm_form_token_field('login'); // phpcs:ignore ?>
      <input type="hidden" name="redirect_to" value="<?php echo esc_attr(pqt_crm_safe_return((string) wp_unslash($_REQUEST['redirect_to'] ?? ''))); ?>">
      <button class="btn btn--primary btn--block" type="submit" data-loading-text="Signing in…">Sign in</button>
      <p class="auth__foot">Problems signing in? Use Forgot password, or ask your CRM admin. After 5 wrong attempts, sign-in pauses for 15 minutes.</p>
      <a class="back-link" href="<?php echo esc_url(home_url('/')); ?>"><span class="back-link__icon"><svg class="i" viewBox="0 0 24 24"><path d="M19 12H5M12 19l-7-7 7-7"/></svg></span>Back to the website</a>
    </form>
  </section>
</main>
<script src="<?php echo esc_url(pqt_crm_asset('crm.js')); ?>" defer></script>
</body>
</html>

<?php
/**
 * Choose a password from an emailed single-use link (password reset or first-time invitation).
 *
 * @var object|null $tok
 * @var array|null  $notice [type, message, done]
 */
defined('ABSPATH') || exit;
$a     = $tok ? pqt_crm_account($tok->account_id) : null;
$setup = $tok && $tok->type === 'setup';
$title = $setup ? 'Set your password' : 'Choose a new password';
$tag   = 'Only you know your password. Nobody at the company can see it.';
include __DIR__ . '/auth-start.php';
?>
    <div class="auth__form">
      <h1 class="auth__title"><?php echo esc_html($title); ?></h1>
      <?php if ($notice) : ?>
        <div class="notice notice--<?php echo esc_attr($notice[0]); ?>" role="<?php echo $notice[0] === 'error' ? 'alert' : 'status'; ?>"><?php echo esc_html($notice[1]); ?></div>
      <?php endif; ?>
      <?php if (!$tok || !$a || $a->status !== 'active') : ?>
        <?php if (!$notice) : ?><div class="notice notice--error" role="alert">This link has expired or was already used. Ask for a new one with Forgot password, or ask your admin.</div><?php endif; ?>
      <?php elseif (!$notice || empty($notice[2])) : ?>
        <p class="auth__lead"><?php echo esc_html($a->display_name); ?> · username <strong><?php echo esc_html($a->username); ?></strong> · <?php echo esc_html(pqt_crm_role_label($a->role)); ?></p>
        <form method="post" novalidate data-validate>
          <label class="field"><span class="field__label">New password</span>
            <span class="input-wrap"><input class="input" type="password" name="password" required minlength="10" autocomplete="new-password" data-password><button class="input-wrap__btn" type="button" data-toggle-password aria-label="Show password">Show</button></span>
            <span class="field__error">At least 10 characters, with letters and numbers.</span></label>
          <label class="field"><span class="field__label">Type it again</span>
            <input class="input" type="password" name="password2" required minlength="10" autocomplete="new-password">
            <span class="field__error">Please type the same password again.</span></label>
          <p class="hint">At least 10 characters with letters and numbers. This does not change any website (WordPress) password.</p>
          <?php echo pqt_crm_form_token_field('reset'); // phpcs:ignore ?>
          <button class="btn btn--primary btn--block" type="submit" data-loading-text="Saving…">Save password</button>
        </form>
      <?php endif; ?>
<?php include __DIR__ . '/auth-end.php';

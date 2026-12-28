<?php
/**
 * Accept or decline CRM ownership, from the emailed single-use link.
 *
 * @var object|null $tok
 * @var array|null  $notice [type, message, done]
 */
defined('ABSPATH') || exit;
$to    = $tok ? pqt_crm_account($tok->account_id) : null;
$from  = $tok ? pqt_crm_account($tok->data['from'] ?? 0) : null;
$out   = $tok ? (pqt_crm_transfer_outcomes()[$tok->data['outcome'] ?? ''] ?? '') : '';
$title = 'CRM ownership';
$tag   = 'The CRM Supervisor owns the CRM. There is always exactly one.';
include __DIR__ . '/auth-start.php';
?>
    <div class="auth__form">
      <h1 class="auth__title">Accept CRM ownership</h1>
      <?php if ($notice) : ?>
        <div class="notice notice--<?php echo esc_attr($notice[0]); ?>" role="<?php echo $notice[0] === 'error' ? 'alert' : 'status'; ?>"><?php echo esc_html($notice[1]); ?></div>
      <?php endif; ?>
      <?php if (!$tok || !$to || !$from || $to->status !== 'active') : ?>
        <?php if (!$notice) : ?><div class="notice notice--error" role="alert">This link has expired, was cancelled or was already used.</div><?php endif; ?>
      <?php elseif (!$notice || empty($notice[2])) : ?>
        <dl class="dl transfer-dl">
          <dt>Offered by</dt><dd><?php echo esc_html($from->display_name); ?> (current CRM Supervisor)</dd>
          <dt>New Supervisor</dt><dd><?php echo esc_html($to->display_name); ?> · @<?php echo esc_html($to->username); ?></dd>
          <dt>Then <?php echo esc_html($from->display_name); ?> will</dt><dd><?php echo esc_html($out); ?></dd>
          <dt>Expires</dt><dd><?php echo esc_html(wp_date('j M Y, g:i a', strtotime($tok->expires_at . ' UTC'))); ?></dd>
        </dl>
        <p class="hint">You become the only CRM Supervisor, with full control of the CRM and the team. Everyone's leads and history stay as they are. Your website (WordPress) account, if you have one, does not change.</p>
        <form method="post" novalidate data-validate>
          <label class="field"><span class="field__label">Choose your new CRM password</span>
            <span class="input-wrap"><input class="input" type="password" name="password" required minlength="10" autocomplete="new-password"><button class="input-wrap__btn" type="button" data-toggle-password aria-label="Show password">Show</button></span>
            <span class="field__error">At least 10 characters, with letters and numbers.</span></label>
          <label class="field"><span class="field__label">Type it again</span>
            <input class="input" type="password" name="password2" required minlength="10" autocomplete="new-password"><span class="field__error">Please type it again.</span></label>
          <label class="check field"><input type="checkbox" name="confirm" value="1" required> I accept CRM ownership</label>
          <?php echo pqt_crm_form_token_field('accept'); // phpcs:ignore ?>
          <input type="hidden" name="do" value="accept">
          <button class="btn btn--primary btn--block" type="submit" data-loading-text="Completing…">Accept and become Supervisor</button>
        </form>
        <form method="post" class="decline-form" data-confirm="Decline the CRM ownership offer?">
          <?php echo pqt_crm_form_token_field('accept'); // phpcs:ignore ?>
          <input type="hidden" name="do" value="decline">
          <button class="btn btn--ghost btn--block" type="submit">Decline</button>
        </form>
      <?php endif; ?>
<?php include __DIR__ . '/auth-end.php';

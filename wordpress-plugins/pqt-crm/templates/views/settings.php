<?php
/**
 * Automation settings for the Supervisor and Admins, in tabs. Connection keys: Supervisor only,
 * write-only. The emergency stop is always visible at the top.
 */
defined('ABSPATH') || exit;
$tabs = pqt_crm_settings_tabs();
$tab  = sanitize_key($_GET['tab'] ?? ($_POST['tab'] ?? 'general'));
if (!isset($tabs[$tab])) $tab = 'general';
$s    = pqt_crm_settings($tab);
$g    = pqt_crm_settings('general');
$csrf = pqt_crm_csrf_field('settings');
$self = esc_url(add_query_arg('tab', $tab, pqt_crm_url('settings')));
$hid  = '<input type="hidden" name="tab" value="' . esc_attr($tab) . '">';
$owner = pqt_crm_is_owner();
$sw = function ($name, $label, $help, $on) {
	echo '<label class="switch"><input type="checkbox" name="' . esc_attr($name) . '" value="1"' . checked($on, true, false) . '><span class="switch__ui" aria-hidden="true"></span><span><strong>' . esc_html($label) . '</strong><small>' . esc_html($help) . '</small></span></label>';
};
?>
<section class="card estop<?php echo $g['emergency_stop'] ? ' estop--on' : ''; ?> reveal">
  <div>
    <h2 class="card__title"><svg class="i"><use href="#i-alert"/></svg> Emergency stop</h2>
    <p class="small"><?php echo $g['emergency_stop'] ? 'ON: no automatic message, reply or follow-up is sent on any channel. Staff can still work normally.' : 'Stops every automatic message, reply and follow-up at once, on every channel.'; ?></p>
  </div>
  <form method="post" action="<?php echo $self; // phpcs:ignore ?>" data-confirm="<?php echo $g['emergency_stop'] ? 'Switch the emergency stop off? Automation will follow the other settings again.' : 'Stop all automatic outreach now?'; ?>">
    <?php echo $csrf . $hid; // phpcs:ignore ?>
    <button class="btn <?php echo $g['emergency_stop'] ? 'btn--ghost' : 'btn--danger'; ?>" type="submit" name="emergency" value="<?php echo $g['emergency_stop'] ? 'off' : 'on'; ?>"><?php echo $g['emergency_stop'] ? 'Switch off emergency stop' : 'Stop all automation'; ?></button>
  </form>
</section>

<div class="settings">
  <nav class="settings__nav" aria-label="Settings sections">
    <?php foreach ($tabs as $k => [$label]) : ?>
      <a class="settings__link<?php echo $k === $tab ? ' is-active' : ''; ?>" href="<?php echo esc_url(add_query_arg('tab', $k, pqt_crm_url('settings'))); ?>"<?php echo $k === $tab ? ' aria-current="page"' : ''; ?>><?php echo esc_html($label); ?></a>
    <?php endforeach; ?>
  </nav>

  <section class="card settings__body reveal">
    <h2 class="card__title"><?php echo esc_html($tabs[$tab][0]); ?></h2>
    <p class="muted small"><?php echo esc_html($tabs[$tab][1]); ?></p>

    <?php if ($tab === 'security') : ?>
      <h3 class="form-sec">Connection health</h3>
      <ul class="chan">
        <?php foreach (pqt_crm_secret_fields() as $grp => [$label]) : [$st, $cls] = pqt_crm_connection_status($grp); ?>
          <li><strong><?php echo esc_html($label); ?></strong><span class="pill pill--<?php echo esc_attr($cls); ?>"><?php echo esc_html($st); ?></span></li>
        <?php endforeach; ?>
        <li><strong>Automation</strong><span class="pill pill--<?php echo pqt_crm_automation_live() ? 'on' : 'off'; ?>"><?php echo $g['emergency_stop'] ? 'Stopped (emergency stop)' : ($g['automation_enabled'] ? ($g['test_mode'] ? 'On, test mode' : 'On') : 'Off'); ?></span></li>
      </ul>
      <h3 class="form-sec">Opt-outs</h3>
      <p class="small"><?php global $wpdb; echo (int) $wpdb->get_var('SELECT COUNT(*) FROM ' . pqt_crm_table('crm_suppression')); ?> phone numbers or emails are blocked from automatic messages. They are stored as one-way codes, so the list itself reveals no contact details.</p>
      <h3 class="form-sec">Background worker</h3>
      <?php
      global $wpdb;
      $wl = get_option('pqt_crm_worker_last');
      $qs = pqt_crm_queue_stats();
      $late = !$wl || time() - (int) $wl['at'] > 600;
      $fails = $wpdb->get_results('SELECT * FROM ' . pqt_crm_table('crm_integration_log') . ' WHERE ok = 0 ORDER BY id DESC LIMIT 15');
      $dead = $wpdb->get_results('SELECT id, type, attempts, last_error, finished_at FROM ' . pqt_crm_table('crm_jobs') . " WHERE status = 'dead' ORDER BY id DESC LIMIT 15");
      ?>
      <ul class="chan">
        <li><strong>Last run</strong><span class="pill pill--<?php echo $late ? 'off' : 'on'; ?>"><?php echo $wl ? esc_html(pqt_crm_when(gmdate('Y-m-d H:i:s', (int) $wl['at'])) . ' · ' . (int) $wl['done'] . ' done') : 'Never'; ?></span></li>
        <li><strong>Waiting</strong><span class="pill pill--<?php echo $qs['queued'] > 100 ? 'warn' : 'on'; ?>"><?php echo (int) $qs['queued']; ?></span></li>
        <li><strong>Stopped retrying</strong><span class="pill pill--<?php echo $qs['dead'] ? 'off' : 'on'; ?>"><?php echo (int) $qs['dead']; ?></span></li>
      </ul>
      <?php if ($late) : ?><p class="hint">The worker runs every minute from the server's cron. If it has not run for more than 10 minutes, the cron job in hosting is missing or failing.</p><?php endif; ?>

      <h3 class="form-sec">Errors and delivery failures</h3>
      <?php if ($fails) : ?>
        <div class="table-wrap"><table class="table"><thead><tr><th>When</th><th>Service</th><th>What</th><th>Error</th></tr></thead><tbody>
          <?php foreach ($fails as $f) : ?><tr><td class="nowrap"><?php echo esc_html(pqt_crm_when($f->created_at)); ?></td><td><?php echo esc_html($f->channel); ?></td><td><?php echo esc_html(str_replace('_', ' ', $f->action)); ?><?php echo $f->http_code ? ' (' . (int) $f->http_code . ')' : ''; ?></td><td class="small"><?php echo esc_html($f->error); ?></td></tr><?php endforeach; ?>
        </tbody></table></div>
      <?php else : ?><div class="empty"><p>No failed calls to outside services.</p></div><?php endif; ?>
      <?php if ($dead) : ?>
        <h3 class="form-sec">Jobs that stopped retrying</h3>
        <ul class="tasks"><?php foreach ($dead as $j) : ?><li><span><strong><?php echo esc_html(str_replace('_', ' ', $j->type)); ?></strong> · tried <?php echo (int) $j->attempts; ?> times<small><?php echo esc_html($j->last_error); ?></small></span>
          <form method="post" action="<?php echo $self; // phpcs:ignore ?>"><?php echo $csrf . $hid; // phpcs:ignore ?><button class="btn btn--ghost btn--sm" type="submit" name="retry_job" value="<?php echo (int) $j->id; ?>">Retry</button></form></li><?php endforeach; ?></ul>
      <?php endif; ?>

      <h3 class="form-sec">Webhook addresses</h3>
      <p class="small">Give these to Meta (WhatsApp, Messenger, Instagram, Lead Ads) and Google Ads lead forms when the accounts are approved. Requests without the correct signature or key are refused.</p>
      <dl class="dl small"><dt>WhatsApp (YCloud)</dt><dd><code><?php echo esc_html(rest_url(PQT_CRM_REST_NS . '/hook/ycloud')); ?></code></dd><dt>Meta</dt><dd><code><?php echo esc_html(rest_url(PQT_CRM_REST_NS . '/hook/meta')); ?></code></dd><dt>Google Ads</dt><dd><code><?php echo esc_html(rest_url(PQT_CRM_REST_NS . '/hook/google')); ?></code></dd></dl>

      <form method="post" action="<?php echo $self; // phpcs:ignore ?>" class="form">
        <?php echo $csrf . $hid; // phpcs:ignore ?>
        <label class="field"><span class="field__label">Keep the activity log for (days)</span><input class="input input--sm" type="number" name="log_retention_days" min="30" max="3650" value="<?php echo (int) $s['log_retention_days']; ?>"></label>
        <button class="btn btn--primary btn--sm" type="submit">Save</button>
      </form>

    <?php else : ?>
    <form method="post" action="<?php echo $self; // phpcs:ignore ?>" class="form">
      <?php echo $csrf . $hid; // phpcs:ignore ?>

      <?php if ($tab === 'general') : ?>
        <?php $sw('automation_enabled', 'Automation on', 'Allows automatic replies, first messages and follow-ups on connected channels. Off: the CRM only records leads.', (bool) $s['automation_enabled']); ?>
        <?php $sw('test_mode', 'Test mode', 'Automatic messages are written into the conversation as "test mode, not sent" instead of reaching customers. Keep this on until everything is approved.', (bool) $s['test_mode']); ?>
        <div class="form-grid">
          <label class="field"><span class="field__label">Business hours start</span><input class="input" type="time" name="hours_start" value="<?php echo esc_attr($s['hours_start']); ?>"></label>
          <label class="field"><span class="field__label">Business hours end</span><input class="input" type="time" name="hours_end" value="<?php echo esc_attr($s['hours_end']); ?>"></label>
        </div>
        <fieldset class="field"><legend class="field__label">Working days</legend><div class="checks">
          <?php foreach (['mon' => 'Mon', 'tue' => 'Tue', 'wed' => 'Wed', 'thu' => 'Thu', 'fri' => 'Fri', 'sat' => 'Sat', 'sun' => 'Sun'] as $k => $l) : ?><label class="check"><input type="checkbox" name="work_days[]" value="<?php echo esc_attr($k); ?>"<?php checked(in_array($k, (array) $s['work_days'], true)); ?>> <?php echo esc_html($l); ?></label><?php endforeach; ?>
        </div><span class="hint">Follow-ups and handover notices wait for business hours. Replies to customers who write first can go any time.</span></fieldset>
        <label class="field"><span class="field__label">Default language</span><select class="input" name="language"><?php foreach (['auto' => 'Reply in the customer\'s language', 'en' => 'English', 'ur' => 'Urdu', 'roman_ur' => 'Roman Urdu'] as $k => $l) : ?><option value="<?php echo esc_attr($k); ?>"<?php selected($s['language'], $k); ?>><?php echo esc_html($l); ?></option><?php endforeach; ?></select></label>

      <?php elseif ($tab === 'inbound') : ?>
        <?php $sw('website_enabled', 'Website forms', 'Contact, package, Umrah, Hajj, ticket and callback forms create leads automatically.', (bool) $s['website_enabled']); ?>
        <?php $sw('chatbot_enabled', 'Website chatbot', 'Visitors who leave their details in the chat become leads.', (bool) $s['chatbot_enabled']); ?>
        <?php $sw('google_ads_enabled', 'Google Ads lead forms', 'Needs the lead form webhook key (Messaging channels › keys).', (bool) $s['google_ads_enabled']); ?>
        <?php $sw('meta_ads_enabled', 'Facebook & Instagram Lead Ads', 'Needs the Meta app keys and Meta approval.', (bool) $s['meta_ads_enabled']); ?>
        <?php $sw('acknowledge', 'Send a thank-you on eligible channels', 'When someone enquires and agreed to be contacted, send one acknowledgement automatically (only when automation is on).', (bool) $s['acknowledge']); ?>

        <?php $sw('form_whatsapp', 'WhatsApp message after a form', 'About 2 minutes after someone sends a website form, the chat form or the calculator form, they get one WhatsApp message from the company number. If they already wrote to us on WhatsApp, it is skipped. Each message costs about 1.5 US cents.', (bool) $s['form_whatsapp']); ?>
        <?php $tst = pqt_crm_form_tpl_status(); ?>
        <div class="field"><span class="field__label">The message <span class="pill pill--<?php echo $tst === 'APPROVED' ? 'on' : ($tst === 'PENDING' ? 'warn' : 'off'); ?>"><?php echo esc_html($tst === '' ? 'Not sent for approval' : ucfirst(strtolower($tst))); ?></span></span><p class="small"><?php echo nl2br(esc_html(pqt_crm_form_wa_text('Ahmed', 'Umrah'))); ?></p><span class="hint">WhatsApp must approve this text before it can be sent. The name and the service change for each customer.</span></div>
        <label class="field"><span class="field__label">Most form messages per day</span><input class="input" type="number" name="form_wa_daily" min="1" max="500" value="<?php echo (int) $s['form_wa_daily']; ?>"><span class="hint">Protects the number and the cost if someone fills the forms with fake numbers.</span></label>
        <?php $sw('ads_wa_optin', 'Also after Facebook, Instagram and Google lead forms', 'Switch on only when your ad form tells people you will contact them on WhatsApp.', (bool) $s['ads_wa_optin']); ?>

      <?php elseif ($tab === 'outbound') : ?>
        <?php $sw('enabled', 'Automatic search on', 'The CRM searches the internet by itself for people asking for Umrah, Hajj or tickets (forums, Reddit, Quora, public pages). Found posts go to Outbound discovery, where your team replies. Private Facebook groups cannot be searched: add those posts by hand.', (bool) $s['enabled']); ?>
        <label class="field"><span class="field__label">Search phrases (one per line)</span><textarea class="input" name="keywords" rows="8" maxlength="12000"><?php echo esc_textarea($s['keywords']); ?></textarea><span class="hint">English, Urdu and Roman Urdu. The AI also understands posts that do not use these exact words.</span></label>
        <label class="field"><span class="field__label">Ignore posts containing (one per line)</span><textarea class="input" name="exclude" rows="6" maxlength="6000"><?php echo esc_textarea($s['exclude']); ?></textarea></label>
        <label class="field"><span class="field__label">Service areas</span><input class="input" name="areas" maxlength="300" value="<?php echo esc_attr($s['areas']); ?>"></label>
        <div class="form-grid">
          <label class="field"><span class="field__label">How often</span><select class="input" name="frequency"><?php foreach (['30min' => 'Every 30 minutes', 'hourly' => 'Every hour', '2hours' => 'Every 2 hours', 'twicedaily' => 'Twice a day', 'daily' => 'Once a day'] as $k => $l) : ?><option value="<?php echo esc_attr($k); ?>"<?php selected($s['frequency'], $k); ?>><?php echo esc_html($l); ?></option><?php endforeach; ?></select></label>
          <label class="field"><span class="field__label">Only posts newer than (days)</span><input class="input" type="number" name="freshness_days" min="1" max="90" value="<?php echo (int) $s['freshness_days']; ?>"></label>
          <label class="field"><span class="field__label">Minimum relevance (%)</span><input class="input" type="number" name="min_relevance" min="0" max="100" value="<?php echo (int) $s['min_relevance']; ?>"></label>
        </div>
        <?php $sw('review_required', 'A person reviews every found enquiry', 'Recommended. Nothing found automatically is answered before a team member checks it.', (bool) $s['review_required']); ?>
        <label class="field"><span class="field__label">Search only these websites (one per line)</span><textarea class="input" name="sites" rows="4" maxlength="1000"><?php echo esc_textarea($s['sites'] ?? ''); ?></textarea><span class="hint">Used with Serper. Leave empty to search the whole internet. Only public pages are found; private groups never appear.</span></label>
        <label class="field"><span class="field__label">Other travel agencies (one per line)</span><textarea class="input" name="competitors" rows="3" maxlength="2000" placeholder="facebook.com/someagency"><?php echo esc_textarea($s['competitors'] ?? ''); ?></textarea><span class="hint">Part of a page or website address. Their own adverts go to "Filtered out"; a customer asking a question on their page is still kept.</span></label>
        <label class="check"><input type="checkbox" name="reddit_search" value="1"<?php checked(!empty($s['reddit_search'])); ?>> Also search Reddit directly (free, but Reddit currently blocks our server: leave off. Reddit posts still come through the Google search)</label>
        <div class="form-grid">
          <label class="field"><span class="field__label">Search service</span><select class="input" name="provider"><?php foreach (pqt_crm_search_providers() as $k => $l) : ?><option value="<?php echo esc_attr($k); ?>"<?php selected($s['provider'] ?? 'mock', $k); ?>><?php echo esc_html($l); ?></option><?php endforeach; ?></select><span class="hint">Which company does the searching. Demo posts are fake examples with no real link. For real results choose Brave or Google and add its key in Connections.</span></label>
          <label class="field"><span class="field__label">Phrases searched per run</span><input class="input" type="number" name="per_run" min="1" max="10" value="<?php echo (int) ($s['per_run'] ?? 3); ?>"><span class="hint">Phrases are taken in turn, a few each run.</span></label>
          <label class="field"><span class="field__label">Most searches per day</span><input class="input" type="number" name="daily_limit" min="1" max="500" value="<?php echo (int) ($s['daily_limit'] ?? 20); ?>"><span class="hint">Keeps use inside the free quota.</span></label>
        </div>

      <?php elseif ($tab === 'channels') : ?>
        <?php $sw('whatsapp_enabled', 'WhatsApp', 'Official WhatsApp Business Platform on the company number. Never WhatsApp Web bots.', (bool) $s['whatsapp_enabled']); ?>
        <label class="field"><span class="field__label">Connected through</span><select class="input" name="whatsapp_provider"><option value="ycloud"<?php selected($s['whatsapp_provider'], 'ycloud'); ?>>YCloud (the number also stays on the office phone)</option><option value="meta"<?php selected($s['whatsapp_provider'], 'meta'); ?>>Meta directly (the number leaves the phone app)</option></select></label>
        <label class="field"><span class="field__label">Company WhatsApp number</span><input class="input" name="whatsapp_number" maxlength="20" value="<?php echo esc_attr($s['whatsapp_number']); ?>" placeholder="+92 300 1234567"></label>
        <?php $sw('whatsapp_new_only', 'AI answers new customers only', 'People you already chat with on the office phone (old customers, suppliers) get no automatic reply. If they ask about travel, they become a lead for your team. Switch off the greeting and away messages in the phone app: they look like a staff reply and stop the AI.', (bool) $s['whatsapp_new_only']); ?>
        <label class="field"><span class="field__label">Trial numbers (optional)</span><textarea class="input" name="whatsapp_trial" rows="2" maxlength="500" placeholder="One number per line"><?php echo esc_textarea($s['whatsapp_trial']); ?></textarea><span class="hint">While you are testing, automatic WhatsApp messages go only to these numbers. Empty it when you are ready for all new customers.</span></label>
        <?php $sw('messenger_enabled', 'Facebook Messenger', 'Replies to people who message the company Page.', (bool) $s['messenger_enabled']); ?>
        <?php $sw('instagram_enabled', 'Instagram messages', 'Replies to people who message the company Instagram account.', (bool) $s['instagram_enabled']); ?>
        <?php $sw('comments_enabled', 'Comment replies', 'Public and private replies to comments on the company\'s own posts and ads.', (bool) $s['comments_enabled']); ?>
        <?php $sw('email_enabled', 'Email', 'Replies and requested information from the company mailbox.', (bool) $s['email_enabled']); ?>
        <label class="field"><span class="field__label">Send emails from</span><input class="input" type="email" name="email_from" maxlength="190" value="<?php echo esc_attr($s['email_from']); ?>" placeholder="info@pakqurtubatravels.com"></label>
        <button class="btn btn--primary btn--sm" type="submit">Save channels</button>
    </form>

    <form method="post" style="margin-top:16px" action="<?php echo $self; // phpcs:ignore ?>"><?php echo $csrf . $hid; // phpcs:ignore ?><button class="btn btn--ghost btn--sm" type="submit" name="wa_check" value="1">Check WhatsApp connection</button> <span class="hint">Only reads the status. No message is sent.</span></form>

    <h3 class="form-sec">Connection keys</h3>
    <?php if (!$owner) : ?>
      <p class="hint">Only the CRM Supervisor can add or change connection keys.</p>
      <ul class="chan"><?php foreach (pqt_crm_secret_fields() as $grp => [$label]) : [$st, $cls] = pqt_crm_connection_status($grp); ?><li><strong><?php echo esc_html($label); ?></strong><span class="pill pill--<?php echo esc_attr($cls); ?>"><?php echo esc_html($st); ?></span></li><?php endforeach; ?></ul>
    <?php else : ?>
    <form method="post" action="<?php echo $self; // phpcs:ignore ?>" class="form" autocomplete="off">
      <?php echo $csrf . $hid; // phpcs:ignore ?><input type="hidden" name="secrets" value="1">
      <p class="hint">Keys are stored encrypted and never shown again. Leave a box empty to keep what is saved. Add keys only after the related account is approved.</p>
      <?php foreach (pqt_crm_secret_fields() as $grp => [$label, $fields]) : [$st, $cls] = pqt_crm_connection_status($grp); ?>
        <fieldset class="keys">
          <legend><?php echo esc_html($label); ?> <span class="pill pill--<?php echo esc_attr($cls); ?>"><?php echo esc_html($st); ?></span></legend>
          <?php foreach ($fields as $key => [$fl, $fh]) : $at = pqt_crm_secret_saved_at($key); ?>
            <label class="field"><span class="field__label"><?php echo esc_html($fl); ?> <?php if ($at) : ?><span class="pill pill--on">Saved <?php echo esc_html(wp_date('j M Y', $at)); ?></span><?php endif; ?></span>
              <input class="input input--sm" type="password" name="secret_<?php echo esc_attr($key); ?>" autocomplete="new-password" maxlength="2000" placeholder="<?php echo $at ? 'Saved. Type to replace' : 'Not set'; ?>">
              <span class="hint"><?php echo esc_html($fh); ?></span>
              <?php if ($at) : ?><label class="check small"><input type="checkbox" name="clear_<?php echo esc_attr($key); ?>" value="1"> Remove this key</label><?php endif; ?>
            </label>
          <?php endforeach; ?>
        </fieldset>
      <?php endforeach; ?>
      <button class="btn btn--primary btn--sm" type="submit">Save keys</button>
    </form>
    <?php endif; ?>
    <?php $skip_save = true; ?>

      <?php elseif ($tab === 'ai') : ?>
        <?php $sw('enabled', 'AI assistant on', 'Replies by itself when a customer messages on WhatsApp, Facebook, Instagram or email (not the website chatbot). It asks travel dates and passengers, fills the lead, and passes the customer to your team when they want a call or booking. Works only after those channels are connected.', (bool) $s['enabled']); ?>
        <label class="field"><span class="field__label">AI provider</span><select class="input" name="provider"><?php foreach (['' => 'Free built-in answers (no key, no cost)', 'anthropic' => 'Anthropic (Claude, needs a key)', 'openai' => 'OpenAI (not built yet)', 'google' => 'Google Gemini (not built yet)'] as $k => $l) : ?><option value="<?php echo esc_attr($k); ?>"<?php selected($s['provider'], $k); ?>><?php echo esc_html($l); ?></option><?php endforeach; ?></select></label>
        <label class="field"><span class="field__label">How it should talk</span><textarea class="input" name="tone" rows="2" maxlength="600"><?php echo esc_textarea($s['tone']); ?></textarea></label>
        <fieldset class="field"><legend class="field__label">Languages</legend><div class="checks"><?php foreach (['en' => 'English', 'ur' => 'Urdu', 'roman_ur' => 'Roman Urdu'] as $k => $l) : ?><label class="check"><input type="checkbox" name="languages[]" value="<?php echo esc_attr($k); ?>"<?php checked(in_array($k, (array) $s['languages'], true)); ?>> <?php echo esc_html($l); ?></label><?php endforeach; ?></div></fieldset>
        <label class="field"><span class="field__label">Qualification questions (one per line, asked one or two at a time)</span><textarea class="input" name="questions" rows="7" maxlength="3000"><?php echo esc_textarea($s['questions']); ?></textarea></label>
        <fieldset class="field"><legend class="field__label">Hand over to a person when</legend><div class="checks checks--col"><?php foreach (pqt_crm_handover_reasons() as $k => $l) : ?><label class="check"><input type="checkbox" name="handover[]" value="<?php echo esc_attr($k); ?>"<?php checked(in_array($k, (array) $s['handover'], true)); ?>> <?php echo esc_html($l); ?></label><?php endforeach; ?></div></fieldset>
        <div class="form-grid">
          <label class="field"><span class="field__label">AI model</span><input class="input" name="model" maxlength="60" value="<?php echo esc_attr($s['model'] ?? 'claude-haiku-5-5'); ?>"><span class="hint">Only used with a key. Haiku is the cheapest.</span></label>
          <label class="field"><span class="field__label">Most AI replies per day</span><input class="input" type="number" name="daily_limit" min="1" max="5000" value="<?php echo (int) ($s['daily_limit'] ?? 200); ?>"><span class="hint">After this the free built-in answers are used, so costs stay capped.</span></label>
        </div>
        <label class="field"><span class="field__label">Note added to prices</span><input class="input" name="disclaimer" maxlength="400" value="<?php echo esc_attr($s['disclaimer']); ?>"></label>
        <p class="hint">Company knowledge (packages, prices, hotels, inclusions, FAQs) is read live from the website's package data, so the assistant always uses the latest approved prices. It never invents prices, dates or discounts and never claims to be a person.</p>

      <?php elseif ($tab === 'followups') : ?>
        <?php $sw('enabled', 'Automatic follow-ups on', 'When a customer has not been contacted for a while, the lead\'s owner gets a follow-up task in My tasks. ', (bool) $s['enabled']); ?>
        <div class="form-grid">
          <label class="field"><span class="field__label">First follow-up after (hours without reply)</span><input class="input" type="number" name="first_after_h" min="1" max="720" value="<?php echo (int) $s['first_after_h']; ?>"></label>
          <label class="field"><span class="field__label">Then every (hours)</span><input class="input" type="number" name="then_every_h" min="12" max="720" value="<?php echo (int) $s['then_every_h']; ?>"></label>
          <label class="field"><span class="field__label">At most (follow-ups per lead)</span><input class="input" type="number" name="max" min="0" max="5" value="<?php echo (int) $s['max']; ?>"></label>
        </div>
        <?php $sw('customer_enabled', 'Also send the customer a follow-up message', 'Sent on the customer\'s last chat channel (WhatsApp, Messenger, Instagram or email) only when allowed: not opted out, consent given, chat window open, automation on. In test mode messages are only simulated.', (bool) ($s['customer_enabled'] ?? 0)); ?>
        <label class="field"><span class="field__label">Follow-up message text</span><textarea class="input" name="customer_text" rows="3" maxlength="700"><?php echo esc_textarea($s['customer_text'] ?? ''); ?></textarea><span class="hint">{name} becomes the customer's first name. Keep the STOP line.</span></label>
        <label class="field"><span class="field__label">WhatsApp template name (optional)</span><input class="input" name="wa_template" maxlength="80" value="<?php echo esc_attr($s['wa_template'] ?? ''); ?>"><span class="hint">Needed by WhatsApp when the 24 hour chat window is closed. Created and approved in Meta WhatsApp Manager.</span></label>
        <?php $sw('quiet_hours', 'Only during business hours', 'Tasks are only added Monday to Saturday, 10:00 to 21:00.', (bool) $s['quiet_hours']); ?>
        <p class="hint">Only for leads someone is working on (Contacted to Booking pending) that have no open task. Follow-ups always stop when the customer opts out, says they are not interested, books, when a team member takes over, when the limit is reached, or when the channel no longer allows a message.</p>

      <?php elseif ($tab === 'assignment') : $people = pqt_crm_lead_assignees(); ?>
        <fieldset class="field"><legend class="field__label">New leads without an owner</legend><div class="role-pick">
          <?php foreach (['admins' => ['Admins in turn', 'Each new lead goes to one active Admin, taking turns. New Admins join automatically.'], 'manual' => ['Stay unassigned', 'Managers assign them, or team members take them.'], 'round_robin' => ['Round robin', 'Shared in turn between the people ticked below.'], 'service' => ['By service', 'Go to the specialist for that service; round robin among specialists.']] as $k => [$l, $d]) : ?>
            <label class="role-pick__opt"><input type="radio" name="strategy" value="<?php echo esc_attr($k); ?>"<?php checked($s['strategy'], $k); ?>><span><strong><?php echo esc_html($l); ?></strong><small><?php echo esc_html($d); ?></small></span></label>
          <?php endforeach; ?>
        </div><span class="hint">A returning customer always goes back to the person who handled them before.</span></fieldset>
        <?php if ($people) : ?>
        <div class="table-wrap"><table class="table">
          <thead><tr><th>Team member</th><th>Receives leads</th><th>Away</th><?php foreach (pqt_crm_services() as $svc => $l) : if (in_array($svc, ['transport', 'other'], true)) continue; ?><th><?php echo esc_html($l); ?></th><?php endforeach; ?></tr></thead>
          <tbody><?php foreach ($people as $p) : ?><tr>
            <td><?php echo esc_html($p->display_name); ?><small class="lead-sub"><?php echo esc_html(pqt_crm_role_label($p->role)); ?></small></td>
            <td><input type="checkbox" name="pool[]" value="<?php echo (int) $p->id; ?>"<?php checked(in_array((int) $p->id, array_map('intval', (array) $s['pool']), true)); ?> aria-label="<?php echo esc_attr($p->display_name); ?> receives leads"></td>
            <td><input type="checkbox" name="away[]" value="<?php echo (int) $p->id; ?>"<?php checked(!empty($s['away'][$p->id])); ?> aria-label="<?php echo esc_attr($p->display_name); ?> is away"></td>
            <?php foreach (pqt_crm_services() as $svc => $l) : if (in_array($svc, ['transport', 'other'], true)) continue; ?><td><input type="checkbox" name="spec[<?php echo esc_attr($svc); ?>][]" value="<?php echo (int) $p->id; ?>"<?php checked(in_array((int) $p->id, array_map('intval', (array) ($s['specialists'][$svc] ?? [])), true)); ?> aria-label="<?php echo esc_attr($p->display_name . ' ' . $l); ?>"></td><?php endforeach; ?>
          </tr><?php endforeach; ?></tbody>
        </table></div>
        <?php else : ?><div class="empty"><p>No active team members with a password yet.</p></div><?php endif; ?>
        <label class="field"><span class="field__label">If nobody is available, give it to</span><select class="input" name="default_owner"><option value="0">Nobody (leave unassigned)</option><?php foreach ($people as $p) : ?><option value="<?php echo (int) $p->id; ?>"<?php selected((int) $s['default_owner'], (int) $p->id); ?>><?php echo esc_html($p->display_name); ?></option><?php endforeach; ?></select></label>
        <?php $sw('notify', 'Email people when they get a lead', 'The person who receives a new lead gets an email with a link to it.', (bool) $s['notify']); ?>
        <?php $sw('remind', 'Remind staff about late calls', 'If a call or follow-up is late, its owner gets an email. If it is still late much later, the Supervisor and Admins get one too. Sent Monday to Saturday, 10:00 to 21:00 only. Customers get nothing.', (bool) ($s['remind'] ?? 1)); ?>
        <div class="form-grid">
          <label class="field"><span class="field__label">Remind the owner after (hours late)</span><input class="input" type="number" name="remind_after_h" min="1" max="48" value="<?php echo (int) ($s['remind_after_h'] ?? 2); ?>"></label>
          <label class="field"><span class="field__label">Tell the Supervisor and Admins after (hours late)</span><input class="input" type="number" name="escalate_after_h" min="4" max="168" value="<?php echo (int) ($s['escalate_after_h'] ?? 24); ?>"></label>
        </div>
      <?php endif; ?>

      <?php if (empty($skip_save)) : ?><div class="form-actions"><button class="btn btn--primary" type="submit">Save <?php echo esc_html(strtolower($tabs[$tab][0])); ?></button></div>
    </form><?php endif; ?>
    <?php if ($tab === 'outbound') : $dl = get_option('pqt_crm_discovery_last'); ?>
      <h3 class="form-sec">Run a search now</h3>
      <p class="hint">Searches once right now, without waiting for the schedule. Last run: <?php echo $dl ? esc_html(pqt_crm_when(gmdate('Y-m-d H:i:s', (int) $dl['at'])) . ' · ' . (int) $dl['added'] . ' new · ' . ($dl['error'] ?: 'no errors')) : 'never'; ?>. New finds appear on Outbound discovery for review.</p>
      <form method="post" action="<?php echo $self; // phpcs:ignore ?>" class="form"><?php echo $csrf . $hid; // phpcs:ignore ?><button class="btn btn--ghost" type="submit" name="run_discovery" value="1">Run discovery now</button></form>
    <?php elseif ($tab === 'ai') : ?>
      <h3 class="form-sec">Test AI response</h3>
      <form method="post" action="<?php echo $self; // phpcs:ignore ?>" class="form"><?php echo $csrf . $hid; // phpcs:ignore ?>
        <label class="field"><span class="field__label">Customer message</span><textarea class="input" name="ai_test" rows="2" maxlength="1000" placeholder="March mein 4 log Lahore se Umrah jana hai, price kya hai?"></textarea><span class="hint">Type a message as if you were a customer, then press the button. You will see the reply at the top of the page. Nothing is sent to anyone.</span></label>
        <div class="form-actions"><button class="btn btn--ghost" type="submit">Test AI response</button></div>
      </form>
    <?php elseif ($tab === 'inbound') : ?>
    <form method="post" style="margin-top:16px" action="<?php echo $self; // phpcs:ignore ?>"><?php echo $csrf . $hid; // phpcs:ignore ?>
      <button class="btn btn--ghost btn--sm" type="submit" name="form_tpl" value="submit">Send the message for approval</button>
      <button class="btn btn--ghost btn--sm" type="submit" name="form_tpl" value="check">Check approval</button>
    </form>
    <?php endif; ?>
    <?php endif; ?>
  </section>
</div>

<?php
/**
 * Unified inbox: one list of customer conversations from every channel. Team members see only
 * conversations of their own leads; managers and above see all. Replying happens on the lead page.
 */
defined('ABSPATH') || exit;
$channels = pqt_crm_channels();
$ch = sanitize_key($_GET['channel'] ?? '');
if (!isset($channels[$ch])) $ch = '';
$rows = pqt_crm_inbox($ch);
$chan = pqt_crm_settings('channels');
$test = !empty(pqt_crm_settings('general')['test_mode']);
$senders = ['customer' => 'Customer', 'ai' => 'AI assistant', 'human' => 'Team', 'automation' => 'Automation'];
?>
<section class="card card--soft reveal">
  <h2 class="card__title"><svg class="i"><use href="#i-chat"/></svg> Channel status</h2>
  <ul class="chan">
    <?php foreach (['whatsapp' => pqt_crm_wa_provider() === 'ycloud' ? 'ycloud' : 'whatsapp', 'messenger' => 'meta', 'instagram' => 'meta', 'email' => ''] as $k => $grp) :
      $on = !empty($chan[$k . '_enabled']);
      [$st, $cls] = $grp ? pqt_crm_connection_status($grp) : [$on ? 'Uses the company mailbox' : 'Off', $on ? 'on' : 'off']; ?>
      <li><strong><?php echo esc_html($channels[$k]); ?></strong><span class="pill pill--<?php echo esc_attr($on ? $cls : 'off'); ?>"><?php echo esc_html($on ? $st : 'Switched off'); ?></span></li>
    <?php endforeach; ?>
    <li><strong>Website chat</strong><span class="pill pill--warn">Call-back requests become leads</span></li>
  </ul>
  <p class="hint">Messages arrive here automatically once a channel is connected and switched on in Automation settings.<?php echo $test ? ' Test mode is on: outgoing automatic messages are simulated, not sent.' : ''; ?></p>
</section>

<section class="card reveal">
  <div class="card__head">
    <nav class="tabs" aria-label="Channels">
      <a class="tabs__tab<?php echo $ch === '' ? ' is-active' : ''; ?>" href="<?php echo esc_url(pqt_crm_url('inbox')); ?>">All</a>
      <?php foreach ($channels as $k => $l) if ($k !== 'comment') : ?><a class="tabs__tab<?php echo $ch === $k ? ' is-active' : ''; ?>" href="<?php echo esc_url(add_query_arg('channel', $k, pqt_crm_url('inbox'))); ?>"><?php echo esc_html($l); ?></a><?php endif; ?>
    </nav>
  </div>
  <?php if ($rows) : ?>
  <ul class="inbox">
    <?php foreach ($rows as $r) :
      $waiting = $r->last_sender === 'customer';
      $open_window = $r->window_until && strtotime($r->window_until . ' UTC') > time(); ?>
      <li class="<?php echo $waiting ? 'is-waiting' : ''; ?>">
        <a href="<?php echo esc_url(add_query_arg('id', $r->lead_id, pqt_crm_url('lead')) . '#conversation'); ?>">
          <span class="inbox__top"><strong><?php echo esc_html($r->name !== '' ? $r->name : 'Customer'); ?></strong><span class="tag"><?php echo esc_html($channels[$r->channel] ?? $r->channel); ?></span>
            <?php if ($waiting) : ?><span class="flag">Waiting for reply</span><?php endif; ?>
            <?php if ($r->lead_ai_paused) : ?><span class="tag">Human took over</span><?php endif; ?>
            <?php if ($r->opted_out) : ?><span class="flag flag--off">Opted out</span><?php endif; ?>
            <?php if (in_array($r->channel, ['whatsapp', 'messenger', 'instagram'], true)) : ?><span class="tag"><?php echo $open_window ? 'Reply window open' : 'Template needed'; ?></span><?php endif; ?>
            <time><?php echo esc_html(pqt_crm_when($r->last_message_at)); ?></time></span>
          <span class="inbox__last"><em><?php echo esc_html($senders[$r->last_sender] ?? ''); ?>:</em> <?php echo esc_html(wp_trim_words((string) $r->last_body, 22)); ?></span>
        </a>
      </li>
    <?php endforeach; ?>
  </ul>
  <?php else : ?>
    <div class="state"><svg class="i state__icon"><use href="#i-chat"/></svg><p>No conversations yet<?php echo $ch ? ' on ' . esc_html($channels[$ch]) : ''; ?>. Messages written down on a lead also appear here.</p></div>
  <?php endif; ?>
</section>

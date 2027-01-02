<?php
/**
 * One lead: header with stage and owner, the pipeline, details, contact permission and eligibility,
 * conversation, history (notes, calls, handovers, stage changes) and follow-ups.
 */
defined('ABSPATH') || exit;
$me   = pqt_crm_me();
$lead = pqt_crm_lead(absint($_GET['id'] ?? ($_POST['lead_id'] ?? 0)));
if (!$lead || !pqt_crm_can_view_lead($lead)) {
	include __DIR__ . '/denied.php';
	return;
}
$stages   = pqt_crm_stages();
$services = pqt_crm_services();
$sources  = pqt_crm_sources();
$quals    = pqt_crm_qualifications();
$channels = pqt_crm_channels();
$owner    = $lead->owner_id ? pqt_crm_account($lead->owner_id) : null;
$events   = pqt_crm_lead_events($lead->id);
$tasks    = pqt_crm_lead_tasks($lead->id);
$msgs     = pqt_crm_lead_messages($lead->id);
$elig     = pqt_crm_eligibility($lead);
$people   = pqt_crm_lead_assignees();
$assign   = pqt_crm_can_assign_lead($lead);
$csrf     = pqt_crm_csrf_field('lead');
$hid      = '<input type="hidden" name="lead_id" value="' . (int) $lead->id . '">';
$self     = esc_url(add_query_arg('id', $lead->id, pqt_crm_url('lead')));
$consent  = array_filter(explode(',', $lead->consent_channels));
$closed   = in_array($lead->stage, ['booked', 'lost', 'closed', 'opted_out'], true);
$order    = array_keys($stages);
$pos      = array_search($lead->stage, $order, true);
$test     = !empty(pqt_crm_settings('general')['test_mode']);
$kinds    = ['human' => '', 'ai' => 'AI assistant', 'automation' => 'Automation'];
$icons    = ['created' => 'plus', 'assign' => 'swap', 'stage' => 'target', 'call' => 'phone', 'note' => 'log', 'task' => 'calendar', 'opt_out' => 'alert', 'repeat' => 'refresh', 'takeover' => 'user', 'consent' => 'check', 'system' => 'alert', 'edit' => 'log', 'qualification' => 'check', 'meeting' => 'users'];
$local    = fn($gmt) => $gmt ? wp_date('j M Y, g:i a', strtotime($gmt . ' UTC')) : '';
?>
<a class="back-link back-link--inline" href="<?php echo esc_url(pqt_crm_url('leads')); ?>"><span class="back-link__icon"><svg class="i"><use href="#i-arrow-left"/></svg></span>Back to leads</a>

<section class="card lead-head reveal">
  <div class="lead-head__info">
    <p class="eyebrow"><?php echo esc_html(pqt_crm_lead_ref($lead)); ?> · <?php echo $lead->direction === 'outbound' ? 'Outbound' : 'Inbound'; ?> · <?php echo esc_html(pqt_crm_label($sources, $lead->source)); ?></p>
    <h2><?php echo esc_html(pqt_crm_lead_title($lead)); ?></h2>
    <div class="tags">
      <span class="stage stage--<?php echo esc_attr($stages[$lead->stage][2] ?? 'new'); ?>"><?php echo esc_html($stages[$lead->stage][0] ?? $lead->stage); ?></span>
      <span class="tag"><?php echo esc_html($quals[$lead->qualification] ?? $lead->qualification); ?></span>
      <?php if ($lead->service) : ?><span class="tag"><?php echo esc_html($services[$lead->service]); ?></span><?php endif; ?>
      <?php if ($lead->priority === 'high') : ?><span class="flag">High priority</span><?php endif; ?>
      <?php if ($lead->opted_out) : ?><span class="flag flag--off">Opted out</span><?php endif; ?>
      <?php if ($lead->ai_paused) : ?><span class="flag">Human took over</span><?php endif; ?>
    </div>
    <p class="muted small">Created <?php echo esc_html($local($lead->created_at)); ?><?php echo $lead->created_kind !== 'human' ? ' by ' . esc_html($kinds[$lead->created_kind]) : ''; ?> · Last contact: <?php echo esc_html($lead->last_contact_at ? pqt_crm_when($lead->last_contact_at) : 'none yet'); ?></p>
  </div>
  <div class="lead-head__owner">
    <span class="muted small">Handled by</span>
    <?php if ($owner) : ?><div class="who"><?php echo pqt_crm_avatar($owner, 'avatar--sm'); // phpcs:ignore ?><span><strong><?php echo esc_html($owner->display_name); ?></strong><small><?php echo esc_html(pqt_crm_role_label($owner->role)); ?></small></span></div>
    <?php else : ?><strong>Nobody yet</strong><?php endif; ?>
    <?php if (!$owner && $assign) : ?>
      <form method="post" action="<?php echo $self; // phpcs:ignore ?>"><?php echo $csrf . $hid; // phpcs:ignore ?><input type="hidden" name="do" value="take"><button class="btn btn--primary btn--sm" type="submit">Take this lead</button></form>
    <?php endif; ?>
  </div>
</section>

<section class="card reveal" aria-label="Sales pipeline">
  <?php
  $simple = ['new' => ['New', ['captured', 'eligibility'], 'captured', 'The enquiry arrived. Nobody has spoken to the customer yet.'], 'contacted' => ['Contacted', ['contacted', 'responded'], 'contacted', 'We called or messaged the customer.'], 'interested' => ['Interested', ['requirements', 'qualified', 'assigned'], 'requirements', 'The customer is interested and shared what they need.'], 'quote' => ['Price shared', ['quoted', 'follow_up', 'booking_pending'], 'quoted', 'We sent the rates or a written quotation.'], 'booked' => ['Booked', ['booked'], 'booked', 'The booking is confirmed.']];
  $now_key = null; foreach ($simple as $sk => [, $in]) if (in_array($lead->stage, $in, true)) $now_key = $sk;
  $sk_order = array_keys($simple); $now_i = $now_key ? array_search($now_key, $sk_order, true) : -1; ?>
  <p class="card__desc">Where this customer is now. Click a step to move the lead forward.</p>
  <form method="post" action="<?php echo $self; // phpcs:ignore ?>" class="pipe-form">
  <?php echo $csrf . $hid; // phpcs:ignore ?><input type="hidden" name="do" value="stage">
  <ol class="pipe pipe--simple">
    <?php foreach ($simple as $sk => [$slabel, , $sval, $sdesc]) : $si = array_search($sk, $sk_order, true); ?>
      <li class="pipe__step <?php echo $sk === $now_key ? 'is-current' : ($si < $now_i ? 'is-done' : ''); ?>"><button type="submit" name="stage" value="<?php echo esc_attr($sval); ?>" title="<?php echo esc_attr($sdesc); ?>"<?php echo $sk === $now_key ? ' disabled aria-current="step"' : ''; ?><?php echo $sval === 'booked' ? ' data-confirm="Mark this lead as booked? Only do this when the booking is confirmed."' : ''; ?>><?php echo esc_html($slabel); ?></button></li>
    <?php endforeach; ?>
    <?php if (!$now_key) : ?><li class="pipe__step is-current is-closed"><span><?php echo esc_html($stages[$lead->stage][0] ?? $lead->stage); ?></span></li><?php endif; ?>
  </ol>
  </form>
  <?php if ($now_key) : ?><p class="pipe__now"><strong><?php echo esc_html($simple[$now_key][0]); ?>:</strong> <?php echo esc_html($simple[$now_key][3]); ?></p><?php endif; ?>
  <form method="post" action="<?php echo $self; // phpcs:ignore ?>" class="inline-form stage-form">
    <?php echo $csrf . $hid; // phpcs:ignore ?><input type="hidden" name="do" value="stage">
    <label class="field"><span class="field__label">Other progress, or close the lead</span>
      <select class="input input--sm" name="stage" data-stage-select><?php foreach ($stages as $k => [$l]) : ?><option value="<?php echo esc_attr($k); ?>"<?php selected($lead->stage, $k); ?>><?php echo esc_html($l); ?></option><?php endforeach; ?></select></label>
    <label class="field" data-stage-reason hidden><span class="field__label">Reason</span><input class="input input--sm" name="reason" maxlength="190" placeholder="e.g. Booked with another agent"></label>
    <label class="field" data-stage-value hidden><span class="field__label">Booking value (optional)</span><input class="input input--sm" name="booking_value" maxlength="60" placeholder="e.g. PKR 1,360,000"><small class="field__hint">Company record only, for reports. It is never sent to the customer.</small></label>
    <button class="btn btn--ghost btn--sm" type="submit">Save</button>
  </form>
  <?php if ($lead->closed_reason !== '' && in_array($lead->stage, ['lost', 'closed'], true)) : ?><p class="hint">Closed: <?php echo esc_html($lead->closed_reason); ?></p><?php endif; ?>
</section>

<div class="grid grid--side">
  <div class="stack">
    <?php if ($lead->original_enquiry !== '') : ?>
    <section class="card reveal">
      <h3 class="card__title"><svg class="i"><use href="#i-chat"/></svg> Original enquiry</h3>
      <p class="card__desc">What the customer wrote, and where it came from.</p>
      <?php echo pqt_crm_enquiry_html($lead->original_enquiry); ?>
      <?php if ($lead->source_url !== '') : ?><p class="small"><a href="<?php echo esc_url($lead->source_url); ?>" target="_blank" rel="noopener noreferrer nofollow">Open the original post or page</a></p><?php endif; ?>
      <?php if ($lead->campaign !== '' || $lead->source_detail !== '' || $lead->landing_page !== '') : ?>
      <dl class="dl small"><?php if ($lead->source_detail !== '') : ?><dt>Source details</dt><dd><?php echo esc_html($lead->source_detail); ?></dd><?php endif; ?><?php if ($lead->campaign !== '') : ?><dt>Campaign</dt><dd><?php echo esc_html($lead->campaign); ?></dd><?php endif; ?><?php if ($lead->landing_page !== '') : ?><dt>Landing page</dt><dd><?php echo esc_html($lead->landing_page); ?></dd><?php endif; ?></dl>
      <?php endif; ?>
    </section>
    <?php endif; ?>

    <section class="card reveal" id="conversation">
      <div class="card__head">
        <h3 class="card__title"><svg class="i"><use href="#i-chat"/></svg> Conversation</h3>
        <form method="post" action="<?php echo $self; // phpcs:ignore ?>"><?php echo $csrf . $hid; // phpcs:ignore ?><input type="hidden" name="do" value="<?php echo $lead->ai_paused ? 'ai_resume' : 'ai_pause'; ?>"><button class="btn btn--ghost btn--sm" type="submit"><?php echo $lead->ai_paused ? 'Resume automatic replies' : 'Take over from AI'; ?></button></form>
      </div>
      <p class="card__desc">Messages with the customer. "Take over from AI" stops automatic replies, so only your team answers.</p>
      <?php if ($msgs) : ?>
        <ol class="thread">
          <?php foreach ($msgs as $m) :
            $who = $m->sender_kind === 'customer' ? 'Customer' : ($m->sender_kind === 'ai' ? 'AI assistant' : ($m->sender_kind === 'automation' ? 'Automation' : (($x = pqt_crm_account($m->sender_id)) ? $x->display_name : 'Team'))); ?>
            <li class="thread__msg thread__msg--<?php echo esc_attr($m->direction); ?> thread__msg--<?php echo esc_attr($m->sender_kind); ?>">
              <span class="thread__meta"><?php echo esc_html($who); ?> · <?php echo esc_html($channels[$m->channel] ?? $m->channel); ?> · <?php echo esc_html(pqt_crm_when($m->created_at)); ?>
                <?php if ($m->status === 'logged') : ?> · <em>written down by staff</em><?php elseif ($m->status === 'simulated') : ?> · <em>test mode, not sent</em><?php elseif ($m->status === 'failed') : ?> · <strong class="danger">failed</strong><?php elseif ($m->status === 'unknown') : ?> · <strong class="danger">not confirmed, check before sending again</strong><?php elseif (!in_array($m->status, ['received'], true)) : ?> · <?php echo esc_html($m->status); ?><?php endif; ?><?php if ($m->error !== '' && in_array($m->status, ['failed', 'blocked', 'queued'], true)) : ?> · <?php echo esc_html($m->error); ?><?php endif; ?></span>
              <p><?php echo nl2br(esc_html($m->body)); ?></p>
            </li>
          <?php endforeach; ?>
        </ol>
      <?php else : ?>
        <div class="empty"><p>No messages yet. When WhatsApp, Messenger, Instagram and email are connected, conversations appear here automatically. Until then, write down messages you send or receive by phone below.</p></div>
      <?php endif; ?>
      <?php
      $reply = [];
      foreach (['whatsapp', 'messenger', 'instagram'] as $k) if (!empty(pqt_crm_settings('channels')[$k . '_enabled']) && pqt_crm_has_thread($lead->id, $k)) $reply[$k] = pqt_crm_send_blocker($lead, $k, 'human', pqt_crm_conversation_for($lead->id, $k));
      $can_reply = array_keys(array_filter($reply, fn($why) => $why === ''));
      if ($can_reply) : ?>
        <form method="post" action="<?php echo $self; // phpcs:ignore ?>#conversation" class="form" novalidate data-validate>
          <?php echo $csrf . $hid; // phpcs:ignore ?><input type="hidden" name="do" value="reply">
          <?php if (count($can_reply) > 1) : ?><label class="field"><span class="field__label">Reply on</span><select class="input input--sm" name="channel"><?php foreach ($can_reply as $k) : ?><option value="<?php echo esc_attr($k); ?>"><?php echo esc_html($channels[$k]); ?></option><?php endforeach; ?></select></label><?php else : ?><input type="hidden" name="channel" value="<?php echo esc_attr($can_reply[0]); ?>"><?php endif; ?>
          <label class="field"><span class="field__label">Reply to the customer<?php echo count($can_reply) === 1 ? ' on ' . esc_html($channels[$can_reply[0]]) : ''; ?></span><textarea class="input" name="body" rows="3" required maxlength="4000"></textarea><span class="field__error">Please type the message.</span></label>
          <p class="hint"><?php echo $test ? 'Test mode is on: the reply is saved here but not sent.' : 'The customer receives this message. The AI then stops answering this customer until you resume it.'; ?></p>
          <button class="btn btn--primary btn--sm" type="submit">Send reply</button>
        </form>
      <?php elseif ($reply) : ?><p class="hint">You cannot reply from here now. <?php echo esc_html(reset($reply)); ?></p><?php endif; ?>
      <details class="sub">
        <summary>Write down a message sent or received outside the CRM</summary>
        <form method="post" action="<?php echo $self; // phpcs:ignore ?>#conversation" class="form" novalidate data-validate>
          <?php echo $csrf . $hid; // phpcs:ignore ?><input type="hidden" name="do" value="message">
          <div class="form-grid">
            <label class="field"><span class="field__label">Channel</span><select class="input input--sm" name="channel" required><?php foreach ($channels as $k => $l) if ($k !== 'comment') : ?><option value="<?php echo esc_attr($k); ?>"><?php echo esc_html($l); ?></option><?php endif; ?></select></label>
            <label class="field"><span class="field__label">Direction</span><select class="input input--sm" name="direction"><option value="out">We sent it</option><option value="in">Customer sent it</option></select></label>
          </div>
          <label class="field"><span class="field__label">Message</span><textarea class="input" name="body" rows="3" required maxlength="5000"></textarea><span class="field__error">Please add the message.</span></label>
          <p class="hint">This only records the message in the history. Nothing is sent to the customer from here.</p>
          <button class="btn btn--ghost btn--sm" type="submit">Add to conversation</button>
        </form>
      </details>
    </section>

    <section class="card reveal" id="history">
      <h3 class="card__title"><svg class="i"><use href="#i-log"/></svg> Notes and history</h3>
      <p class="card__desc">Write what happened after every call or meeting, so anyone can pick up the lead.</p>
      <form method="post" action="<?php echo $self; // phpcs:ignore ?>#history" class="form note-form" novalidate data-validate>
        <?php echo $csrf . $hid; // phpcs:ignore ?><input type="hidden" name="do" value="note">
        <div class="seg" role="radiogroup" aria-label="Type">
          <label><input type="radio" name="type" value="note" checked><span>Note</span></label>
          <label><input type="radio" name="type" value="call"><span>Call</span></label>
          <label><input type="radio" name="type" value="meeting"><span>Office meeting</span></label>
        </div>
        <label class="field"><span class="sr">Note</span><textarea class="input" name="body" rows="3" required maxlength="5000" placeholder="What happened, what the customer said, what comes next"></textarea><span class="field__error">Please write the note.</span></label>
        <button class="btn btn--primary btn--sm" type="submit">Save</button>
      </form>
      <?php if ($events) : ?>
      <?php $auto_n = count(array_filter($events, fn($e) => $e->actor_kind !== 'human' && $e->type !== 'repeat')); ?>
      <?php if ($auto_n) : ?><button type="button" class="btn btn--ghost btn--sm history-toggle" data-history-toggle aria-expanded="false">Show automatic history (<?php echo (int) $auto_n; ?>)</button><?php endif; ?>
      <ol class="timeline" data-history>
        <?php foreach ($events as $e) : ?>
          <li class="timeline__item timeline__item--<?php echo esc_attr($e->actor_kind); ?>"<?php echo $e->actor_kind !== 'human' && $e->type !== 'repeat' ? ' data-auto hidden' : ''; ?>>
            <span class="timeline__icon"><svg class="i"><use href="#i-<?php echo esc_attr($icons[$e->type] ?? 'log'); ?>"/></svg></span>
            <div>
              <p class="timeline__meta"><strong><?php echo esc_html($e->actor_name ?: ($kinds[$e->actor_kind] ?: 'Someone')); ?></strong><?php if ($e->actor_kind !== 'human') : ?> <span class="tag tag--bot"><?php echo esc_html($kinds[$e->actor_kind]); ?></span><?php endif; ?> · <?php echo esc_html(ucfirst(str_replace('_', ' ', $e->type))); ?> · <time><?php echo esc_html(pqt_crm_when($e->created_at)); ?></time></p>
              <p class="timeline__body"><?php echo nl2br(esc_html($e->body)); ?></p>
            </div>
          </li>
        <?php endforeach; ?>
      </ol>
      <?php endif; ?>
    </section>
  </div>

  <div class="stack">
    <?php if ($assign) : ?>
    <section class="card reveal" id="handover">
      <h3 class="card__title"><svg class="i"><use href="#i-swap"/></svg> <?php echo $owner ? 'Hand over' : 'Assign'; ?></h3>
      <p class="card__desc">Give this lead to a colleague. Your comment tells them what to do next.</p>
      <form method="post" action="<?php echo $self; // phpcs:ignore ?>" class="form" novalidate data-validate>
        <?php echo $csrf . $hid; // phpcs:ignore ?><input type="hidden" name="do" value="assign">
        <label class="field"><span class="field__label">Give to</span><select class="input" name="to" required>
          <option value="">Choose a person</option>
          <?php foreach ($people as $p) if ((int) $p->id !== (int) $lead->owner_id) : ?><option value="<?php echo (int) $p->id; ?>"><?php echo esc_html($p->display_name . ((int) $p->id === (int) $me->id ? ' (me)' : '') . ' · ' . pqt_crm_role_label($p->role)); ?></option><?php endif; ?>
          <?php if ($owner && pqt_crm_can('pqt_assign_leads')) : ?><option value="0">Nobody (back to unassigned)</option><?php endif; ?>
        </select><span class="field__error">Please choose a person.</span></label>
        <label class="field"><span class="field__label">Comment</span><textarea class="input" name="comment" rows="2" required maxlength="1000" placeholder="Why, and what they should do next"></textarea><span class="field__error">Please add a short comment.</span></label>
        <button class="btn btn--primary btn--sm" type="submit">Hand over</button>
      </form>
    </section>
    <?php endif; ?>

    <section class="card reveal" id="tasks">
      <h3 class="card__title"><svg class="i"><use href="#i-calendar"/></svg> Calls and follow-ups</h3>
      <p class="card__desc">Plan the next call or task. It shows in My tasks on the day.</p>
      <?php $open = array_filter($tasks, fn($t) => $t->status === 'open'); if ($open) : ?>
      <ul class="tasks">
        <?php foreach ($open as $t) : $late = strtotime($t->due_at . ' UTC') < time(); $to = pqt_crm_account($t->owner_id); ?>
          <li class="<?php echo $late ? 'is-overdue' : ''; ?>">
            <span><strong><?php echo esc_html(pqt_crm_label(pqt_crm_task_kinds(), $t->kind)); ?></strong> · <?php echo esc_html($local($t->due_at)); ?><?php echo $late ? ' · overdue' : ''; ?><small><?php echo esc_html(($to ? $to->display_name : '') . ($t->note !== '' ? ' · ' . $t->note : '')); ?></small></span>
            <span class="btn-row btn-row--end">
              <form method="post" action="<?php echo $self; // phpcs:ignore ?>#tasks"><?php echo $csrf . $hid; // phpcs:ignore ?><input type="hidden" name="do" value="task_done"><input type="hidden" name="task_id" value="<?php echo (int) $t->id; ?>"><button class="btn btn--ghost btn--sm" type="submit" aria-label="Mark done"><svg class="i"><use href="#i-check"/></svg></button></form>
              <form method="post" action="<?php echo $self; // phpcs:ignore ?>#tasks"><?php echo $csrf . $hid; // phpcs:ignore ?><input type="hidden" name="do" value="task_cancel"><input type="hidden" name="task_id" value="<?php echo (int) $t->id; ?>"><button class="btn btn--ghost btn--sm" type="submit" aria-label="Cancel"><svg class="i"><use href="#i-x"/></svg></button></form>
            </span>
          </li>
        <?php endforeach; ?>
      </ul>
      <?php else : ?><p class="muted small">Nothing scheduled.</p><?php endif; ?>
      <?php if (!$closed) : ?>
      <form method="post" action="<?php echo $self; // phpcs:ignore ?>#tasks" class="form" novalidate data-validate>
        <?php echo $csrf . $hid; // phpcs:ignore ?><input type="hidden" name="do" value="task">
        <div class="form-grid form-grid--tight">
          <label class="field"><span class="field__label">What</span><select class="input input--sm" name="kind"><?php foreach (pqt_crm_task_kinds() as $k => $l) : ?><option value="<?php echo esc_attr($k); ?>"><?php echo esc_html($l); ?></option><?php endforeach; ?></select></label>
          <label class="field"><span class="field__label">When</span><input class="input input--sm" type="datetime-local" name="due" required><span class="field__error">Choose a time.</span></label>
        </div>
        <?php if (pqt_crm_can('pqt_assign_leads')) : ?><label class="field"><span class="field__label">Who</span><select class="input input--sm" name="owner_id"><?php foreach ($people as $p) : ?><option value="<?php echo (int) $p->id; ?>"<?php selected((int) ($lead->owner_id ?: $me->id), (int) $p->id); ?>><?php echo esc_html($p->display_name); ?></option><?php endforeach; ?></select></label><?php endif; ?>
        <label class="field"><span class="field__label">Note</span><input class="input input--sm" name="note" maxlength="500" placeholder="e.g. Share Gold package rates"></label>
        <button class="btn btn--ghost btn--sm" type="submit">Schedule</button>
      </form>
      <?php endif; ?>
    </section>

    <section class="card reveal">
      <details class="more"><summary class="card__title"><svg class="i"><use href="#i-check"/></svg> Permission for automatic messages</summary>
      <p class="card__desc">Did the customer agree to get automatic WhatsApp or email messages? Calling them yourself is always fine.</p>
      <ul class="elig">
        <?php foreach ($elig as $ch => [$ok, $why]) : ?>
          <li class="<?php echo $ok ? 'is-ok' : 'is-no'; ?>"><strong><?php echo esc_html($channels[$ch]); ?></strong><span><?php echo esc_html($why); ?></span></li>
        <?php endforeach; ?>
      </ul>
      <p class="hint">This decides only automatic messages. You can always call or reply yourself.<?php echo $test ? ' Test mode is on: nothing is sent to customers.' : ''; ?></p>
      <?php if (!$lead->opted_out) : ?>
      <details class="sub"><summary>Record permission</summary>
        <form method="post" action="<?php echo $self; // phpcs:ignore ?>" class="form">
          <?php echo $csrf . $hid; // phpcs:ignore ?><input type="hidden" name="do" value="consent">
          <div class="checks"><?php foreach (['whatsapp' => 'WhatsApp', 'email' => 'Email'] as $k => $l) : ?><label class="check"><input type="checkbox" name="consent_channels[]" value="<?php echo esc_attr($k); ?>"<?php checked(in_array($k, $consent, true)); ?>> <?php echo esc_html($l); ?></label><?php endforeach; ?></div>
          <label class="field"><span class="field__label">How they agreed</span><input class="input input--sm" name="consent_note" maxlength="255" value="<?php echo esc_attr($lead->consent_note); ?>"></label>
          <button class="btn btn--ghost btn--sm" type="submit">Save permission</button>
        </form>
      </details>
      <form method="post" action="<?php echo $self; // phpcs:ignore ?>" data-confirm="Mark this customer as opted out? Automation will never contact this phone or email again."><?php echo $csrf . $hid; // phpcs:ignore ?><input type="hidden" name="do" value="opt_out"><input type="hidden" name="reason" value="Customer asked not to be contacted"><button class="btn btn--ghost btn--sm btn--warn" type="submit">Customer opted out</button></form>
      <?php else : ?><p class="small"><strong>Opted out</strong> <?php echo esc_html($local($lead->opted_out_at)); ?>. Automatic messages are blocked for good.</p><?php endif; ?>
      </details>
    </section>

    <?php $others = array_filter(pqt_crm_contact_leads($lead->contact_id, $lead->id), 'pqt_crm_can_view_lead'); if ($others) : ?>
    <section class="card reveal">
      <h3 class="card__title"><svg class="i"><use href="#i-users"/></svg> Other enquiries from this person</h3>
      <ul class="tasks">
        <?php foreach ($others as $o) : ?><li><span><a href="<?php echo esc_url(add_query_arg('id', $o->id, pqt_crm_url('lead'))); ?>"><?php echo esc_html(pqt_crm_lead_title($o) . ' (' . pqt_crm_lead_ref($o) . ')'); ?></a><small><?php echo esc_html(($stages[$o->stage][0] ?? $o->stage) . ' · ' . wp_date('j M Y', strtotime($o->created_at . ' UTC'))); ?></small></span></li><?php endforeach; ?>
      </ul>
    </section>
    <?php endif; ?>

    <section class="card reveal" id="details">
      <h3 class="card__title"><svg class="i"><use href="#i-user"/></svg> Customer and requirements</h3>
      <p class="card__desc">Fill in what you learn on the call. Empty boxes are fine.</p>
      <form method="post" action="<?php echo $self; // phpcs:ignore ?>#details" class="form">
        <?php echo $csrf . $hid; // phpcs:ignore ?><input type="hidden" name="do" value="details">
        <label class="field"><span class="field__label">Name</span><input class="input input--sm" name="name" maxlength="120" value="<?php echo esc_attr($lead->name); ?>"></label>
        <label class="field"><span class="field__label">Phone / WhatsApp</span><input class="input input--sm" name="phone" maxlength="40" inputmode="tel" value="<?php echo esc_attr($lead->phone); ?>"></label>
        <label class="field"><span class="field__label">Email</span><input class="input input--sm" type="email" name="email" maxlength="190" value="<?php echo esc_attr($lead->email); ?>"></label>
        <div class="form-grid form-grid--tight">
          <label class="field"><span class="field__label">City</span><input class="input input--sm" name="city" maxlength="80" value="<?php echo esc_attr($lead->city); ?>"></label>
          <label class="field"><span class="field__label">Country</span><input class="input input--sm" name="country" maxlength="60" value="<?php echo esc_attr($lead->country); ?>"></label>
        </div>
        <label class="field"><span class="field__label">Service</span><select class="input input--sm" name="service"><option value="">Not known yet</option><?php foreach ($services as $k => $l) : ?><option value="<?php echo esc_attr($k); ?>"<?php selected($lead->service, $k); ?>><?php echo esc_html($l); ?></option><?php endforeach; ?></select></label>
        <label class="field"><span class="field__label">Package</span><input class="input input--sm" name="package_ref" maxlength="190" value="<?php echo esc_attr($lead->package_ref); ?>"></label>
        <div class="form-grid form-grid--tight">
          <label class="field"><span class="field__label">When</span><input class="input input--sm" name="travel_when" maxlength="80" value="<?php echo esc_attr($lead->travel_when); ?>"></label>
          <label class="field"><span class="field__label">From city</span><input class="input input--sm" name="departure_city" maxlength="80" value="<?php echo esc_attr($lead->departure_city); ?>"></label>
        </div>
        <div class="field"><span class="field__label">Passengers</span><div class="pax">
          <label><input class="input input--sm" type="number" name="pax_adults" min="0" max="500" value="<?php echo (int) $lead->pax_adults ?: ''; ?>"><small>Adults</small></label>
          <label><input class="input input--sm" type="number" name="pax_children" min="0" max="500" value="<?php echo (int) $lead->pax_children ?: ''; ?>"><small>Children</small></label>
          <label><input class="input input--sm" type="number" name="pax_infants" min="0" max="500" value="<?php echo (int) $lead->pax_infants ?: ''; ?>"><small>Infants</small></label>
        </div></div>
        <div class="form-grid form-grid--tight">
          <label class="field"><span class="field__label">Budget</span><input class="input input--sm" name="budget" maxlength="80" value="<?php echo esc_attr($lead->budget); ?>"></label>
          <label class="field"><span class="field__label">Hotel category</span><input class="input input--sm" name="accommodation" maxlength="80" value="<?php echo esc_attr($lead->accommodation); ?>"></label>
        </div>
        <div class="form-grid form-grid--tight">
          <label class="field"><span class="field__label">Preferred contact</span><select class="input input--sm" name="contact_pref"><option value="">Not stated</option><?php foreach ($channels as $k => $l) if ($k !== 'comment') : ?><option value="<?php echo esc_attr($k); ?>"<?php selected($lead->contact_pref, $k); ?>><?php echo esc_html($l); ?></option><?php endif; ?></select></label>
          <label class="field"><span class="field__label">Priority</span><select class="input input--sm" name="priority"><?php foreach (['normal' => 'Normal', 'high' => 'High', 'low' => 'Low'] as $k => $l) : ?><option value="<?php echo esc_attr($k); ?>"<?php selected($lead->priority, $k); ?>><?php echo esc_html($l); ?></option><?php endforeach; ?></select></label>
        </div>
        <label class="field"><span class="field__label">Other requirements</span><textarea class="input" name="requirements" rows="3" maxlength="5000"><?php echo esc_textarea($lead->requirements); ?></textarea></label>
        <button class="btn btn--primary btn--sm" type="submit">Save details</button>
      </form>
      <form method="post" action="<?php echo $self; // phpcs:ignore ?>" class="inline-form qual-form">
        <?php echo $csrf . $hid; // phpcs:ignore ?><input type="hidden" name="do" value="qualification">
        <label class="field"><span class="field__label">How serious is this customer?</span><select class="input input--sm" name="qualification" data-autosubmit-plain><?php foreach ($quals as $k => $l) : ?><option value="<?php echo esc_attr($k); ?>"<?php selected($lead->qualification, $k); ?>><?php echo esc_html($l); ?></option><?php endforeach; ?></select></label>
        <noscript><button class="btn btn--ghost btn--sm" type="submit">Save</button></noscript>
      </form>
    </section>

    <?php if (pqt_crm_can('pqt_manage_settings')) : ?>
    <form method="post" action="<?php echo $self; // phpcs:ignore ?>" class="danger-zone" data-confirm="Delete <?php echo esc_attr(pqt_crm_lead_ref($lead)); ?>? It disappears from every list."><?php echo $csrf . $hid; // phpcs:ignore ?><input type="hidden" name="do" value="delete"><button class="btn btn--ghost btn--sm btn--warn" type="submit"><svg class="i"><use href="#i-trash"/></svg> Delete lead</button></form>
    <?php endif; ?>
  </div>
</div>

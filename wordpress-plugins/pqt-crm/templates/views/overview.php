<?php
/**
 * Overview: who you are, what you can do, and recent activity.
 * Lead figures arrive in Step 2; until then no numbers are shown, so nothing here is invented.
 */
defined('ABSPATH') || exit;
$me    = pqt_crm_me(); // always the person signed in
$role  = $me->role;
$roles = pqt_crm_roles();
$caps  = pqt_crm_caps();
$hour  = (int) wp_date('G');
$greet = $hour < 12 ? 'Good morning' : ($hour < 17 ? 'Good afternoon' : 'Good evening');
$team  = pqt_crm_can('pqt_manage_team') ? pqt_crm_team_members() : [];
$recent = pqt_crm_can('pqt_view_reports') ? pqt_crm_recent_activity(6) : pqt_crm_recent_activity(6, $me->id);
?>
<section class="hero reveal">
  <div>
    <p class="eyebrow"><?php echo esc_html(wp_date('l, j F Y')); ?></p>
    <h2 class="hero__title"><?php echo esc_html($greet . ', ' . (preg_split('/\s+/', trim($me->display_name))[0] ?? $me->display_name)); ?></h2>
    <p class="hero__text">You are signed in as <strong><?php echo esc_html(pqt_crm_role_label($role)); ?></strong>. <?php echo esc_html(pqt_crm_role_desc($role)); ?></p>
  </div>
  <svg class="hero__art" viewBox="0 0 220 120" aria-hidden="true"><path class="hero__path" d="M10 100 C 60 20, 120 110, 170 40 S 210 20, 214 14"/><path class="hero__plane" d="M0 0l14 5-14 5 3-5z"/></svg>
</section>

<?php if (pqt_crm_can('pqt_own_leads')) :
  $lc = pqt_crm_lead_counts();
  $mc = pqt_crm_lead_counts($me->id);
  $due = array_filter(pqt_crm_tasks_for($me->id), fn($t) => strtotime($t->due_at . ' UTC') < (new DateTime('tomorrow', wp_timezone()))->getTimestamp()); ?>
<section class="stats stats--strip reveal" aria-label="Lead numbers">
  <a class="stat" href="<?php echo esc_url(add_query_arg('view', 'mine', pqt_crm_url('leads'))); ?>"><span class="stat__num" data-count="<?php echo (int) $mc['open']; ?>"><?php echo (int) $mc['open']; ?></span><span class="stat__label">My open leads</span></a>
  <a class="stat" href="<?php echo esc_url(pqt_crm_url('tasks')); ?>"><span class="stat__num" data-count="<?php echo count($due); ?>"><?php echo count($due); ?></span><span class="stat__label">Tasks due today</span></a>
  <a class="stat" href="<?php echo esc_url(add_query_arg('view', 'unassigned', pqt_crm_url('leads'))); ?>"><span class="stat__num" data-count="<?php echo (int) $lc['unassigned']; ?>"><?php echo (int) $lc['unassigned']; ?></span><span class="stat__label">Unassigned leads</span></a>
  <div class="stat"><span class="stat__num" data-count="<?php echo (int) $lc['today']; ?>"><?php echo (int) $lc['today']; ?></span><span class="stat__label">New today</span></div>
  <div class="stat"><span class="stat__num" data-count="<?php echo (int) $mc['booked']; ?>"><?php echo (int) $mc['booked']; ?></span><span class="stat__label">My confirmed bookings</span></div>
</section>
<?php endif; ?>

<div class="grid grid--2">
  <section class="card reveal">
    <h3 class="card__title"><svg class="i"><use href="#i-lock"/></svg> Your access</h3>
    <ul class="access">
      <?php foreach ($caps as $cap => $text) : $ok = pqt_crm_can($cap); ?>
        <li class="<?php echo $ok ? 'is-on' : 'is-off'; ?>">
          <span class="access__mark"><?php echo $ok ? '<svg class="i"><use href="#i-check"/></svg>' : '–'; ?></span><?php echo esc_html($text); ?>
        </li>
      <?php endforeach; ?>
    </ul>
  </section>

  <section class="card reveal">
    <h3 class="card__title"><svg class="i"><use href="#i-log"/></svg> <?php echo pqt_crm_can('pqt_view_reports') ? 'Recent team activity' : 'Your recent activity'; ?></h3>
    <?php if ($recent) : ?>
      <ol class="feed">
        <?php foreach ($recent as $row) : ?>
          <li><span class="feed__dot feed__dot--<?php echo esc_attr(strpos($row->action, 'fail') !== false || strpos($row->action, 'lock') !== false ? 'warn' : 'ok'); ?>"></span><span><?php echo esc_html(pqt_crm_activity_text($row)); ?></span><time><?php echo esc_html(pqt_crm_when($row->created_at)); ?></time></li>
        <?php endforeach; ?>
      </ol>
    <?php else : ?>
      <div class="empty"><p>No activity yet. Sign-ins and changes will appear here.</p></div>
    <?php endif; ?>
  </section>
</div>

<?php if (pqt_crm_can('pqt_manage_team')) : ?>
<section class="card reveal">
  <div class="card__head">
    <h3 class="card__title"><svg class="i"><use href="#i-users"/></svg> Team at a glance</h3>
    <a class="btn btn--ghost btn--sm" href="<?php echo esc_url(pqt_crm_url('team')); ?>">Manage team</a>
  </div>
  <div class="stats">
    <?php foreach ($roles as $slug => [$label]) :
      $n = count(array_filter($team, fn($a) => $a->role === $slug && $a->status === 'active')); ?>
      <div class="stat"><span class="stat__num" data-count="<?php echo (int) $n; ?>"><?php echo (int) $n; ?></span><span class="stat__label"><?php echo esc_html($label); ?></span></div>
    <?php endforeach; ?>
  </div>
</section>
<?php endif; ?>

<section class="card card--soft reveal">
  <h3 class="card__title">What comes next</h3>
  <ol class="steps">
    <li><strong>Website forms and the chatbot</strong> create leads here automatically, with the page and package they came from.</li>
    <li><strong>WhatsApp, Messenger, Instagram and email</strong> conversations arrive in the Inbox (after the company accounts are approved).</li>
    <li><strong>The AI assistant</strong> answers customers from approved package data, asks qualification questions and hands over to the team.</li>
    <li><strong>Reports</strong> comparing inbound and outbound results, conversions and team performance.</li>
  </ol>
</section>

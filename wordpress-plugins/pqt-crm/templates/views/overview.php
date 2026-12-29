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
$recent = pqt_crm_can('pqt_view_reports') ? pqt_crm_recent_activity(6, 0, true) : pqt_crm_recent_activity(6, $me->id, true);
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
  <details class="card reveal more">
    <summary class="card__title"><svg class="i"><use href="#i-lock"/></svg> What I can do here</summary>
    <ul class="access">
      <?php foreach ($caps as $cap => $text) : $ok = pqt_crm_can($cap); ?>
        <li class="<?php echo $ok ? 'is-on' : 'is-off'; ?>">
          <span class="access__mark"><?php echo $ok ? '<svg class="i"><use href="#i-check"/></svg>' : '–'; ?></span><?php echo esc_html($text); ?>
        </li>
      <?php endforeach; ?>
    </ul>
  </details>

  <section class="card reveal">
    <h3 class="card__title"><svg class="i"><use href="#i-log"/></svg> <?php echo pqt_crm_can('pqt_view_reports') ? 'Recent team activity' : 'Your recent activity'; ?></h3>
    <?php if ($recent) : ?>
      <ol class="feed">
        <?php foreach ($recent as $row) : ?>
          <li><span class="feed__dot feed__dot--<?php echo esc_attr(strpos($row->action, 'fail') !== false || strpos($row->action, 'lock') !== false ? 'warn' : 'ok'); ?>"></span><span><?php echo esc_html(pqt_crm_activity_text($row)); ?></span><time><?php echo esc_html(pqt_crm_when($row->created_at)); ?></time></li>
        <?php endforeach; ?>
      </ol>
    <?php else : ?>
      <div class="empty"><p>No work recorded yet. Leads, hand-overs and updates will show here.</p></div>
    <?php endif; ?>
  </section>
</div>

<?php if (pqt_crm_can('pqt_view_reports') && function_exists('pqt_crm_click_stats')) : $cs = pqt_crm_click_stats(7); ?>
<section class="card reveal">
  <h3 class="card__title"><svg class="i"><use href="#i-globe"/></svg> WhatsApp and call buttons on the website</h3>
  <p class="card__desc">How many times visitors pressed a WhatsApp or call button in the last 7 days. These people talk to the team directly, so they do not appear as leads here.</p>
  <div class="stats">
    <div class="stat"><span class="stat__num"><?php echo (int) $cs['wa']; ?></span><span class="stat__label">WhatsApp clicks</span></div>
    <div class="stat"><span class="stat__num"><?php echo (int) $cs['call']; ?></span><span class="stat__label">Call clicks</span></div>
    <div class="stat"><span class="stat__num"><?php echo (int) $cs['today_wa']; ?></span><span class="stat__label">WhatsApp today</span></div>
  </div>
  <?php if ($cs['pages']) : ?>
  <div class="table-wrap"><table class="table">
    <thead><tr><th>Page</th><th class="right">WhatsApp</th><th class="right">Call</th></tr></thead>
    <tbody><?php foreach ($cs['pages'] as $pg) : ?><tr><td><a href="<?php echo esc_url(home_url($pg->path)); ?>" target="_blank" rel="noopener"><?php echo esc_html($pg->path === '/' ? 'Home' : trim($pg->path, '/')); ?></a></td><td class="right"><?php echo (int) $pg->wa; ?></td><td class="right"><?php echo (int) $pg->calls; ?></td></tr><?php endforeach; ?></tbody>
  </table></div>
  <?php else : ?><p class="muted small">No clicks yet. Numbers appear here as soon as visitors use the buttons.</p><?php endif; ?>
</section>
<?php endif; ?>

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


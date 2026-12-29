<?php
/**
 * Activity log (Supervisor, Admins and Managers). Every row is credited to the person who actually did it.
 */
defined('ABSPATH') || exit;
$who    = absint($_GET['member'] ?? 0);
$people = pqt_crm_accounts(['active', 'disabled', 'deleted']);
$rows   = pqt_crm_recent_activity(200, $who);
$picked = $who ? pqt_crm_account($who) : null;
?>
<section class="card reveal">
  <div class="card__head">
    <h2 class="card__title"><svg class="i"><use href="#i-log"/></svg> <?php echo $picked ? esc_html($picked->display_name . "'s activity") : 'Everyone · last 200 events'; ?></h2>
    <div class="card__tools">
    <form method="get" action="<?php echo esc_url(pqt_crm_url('activity')); ?>" class="who-filter">
      <label class="sr" for="who">Team member</label>
      <select class="input input--sm" id="who" name="member" data-autosubmit-plain>
        <option value="0">Everyone</option>
        <?php foreach ($people as $p) : ?><option value="<?php echo (int) $p->id; ?>"<?php selected($who, (int) $p->id); ?>><?php echo esc_html($p->display_name . ' · ' . pqt_crm_role_label($p->role)); ?></option><?php endforeach; ?>
      </select>
      <noscript><button class="btn btn--sm btn--ghost" type="submit">Show</button></noscript>
    </form>
    <label class="search"><span class="sr">Search activity</span><input class="input input--sm" type="search" placeholder="Search" data-filter="#log-table"></label>
    </div>
  </div>
  <?php if ($rows) : ?>
  <div class="table-wrap">
    <table class="table" id="log-table">
      <thead><tr><th>When</th><th>What happened</th><th>IP address</th></tr></thead>
      <tbody>
      <?php foreach ($rows as $row) : ?>
        <tr data-row><td class="muted nowrap"><?php echo esc_html(pqt_crm_when($row->created_at)); ?></td><td><?php echo esc_html(pqt_crm_activity_text($row)); ?></td><td class="muted nowrap"><?php echo esc_html($row->ip); ?></td></tr>
      <?php endforeach; ?>
      </tbody>
    </table>
    <div class="empty" data-empty hidden><p>Nothing matches your search.</p></div>
  </div>
  <?php else : ?>
    <div class="empty"><p>No activity recorded yet.</p></div>
  <?php endif; ?>
</section>

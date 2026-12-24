<?php
/**
 * Activity log (admins and managers).
 */
defined('ABSPATH') || exit;
$rows = pqt_crm_recent_activity(100);
?>
<section class="card reveal">
  <div class="card__head">
    <h2 class="card__title"><svg class="i"><use href="#i-log"/></svg> Last 100 events</h2>
    <label class="search"><span class="sr">Search activity</span><input class="input input--sm" type="search" placeholder="Search" data-filter="#log-table"></label>
  </div>
  <?php if ($rows) : ?>
  <div class="table-wrap">
    <table class="table" id="log-table">
      <thead><tr><th>When</th><th>What happened</th><th>IP address</th></tr></thead>
      <tbody>
      <?php foreach ($rows as $row) : ?>
        <tr data-row><td class="muted nowrap"><?php echo esc_html(pqt_crm_when($row->created_at)); ?></td><td><?php echo esc_html(pqt_crm_activity_text($row)); ?></td><td class="muted"><?php echo esc_html($row->ip); ?></td></tr>
      <?php endforeach; ?>
      </tbody>
    </table>
    <div class="empty" data-empty hidden><p>Nothing matches your search.</p></div>
  </div>
  <?php else : ?>
    <div class="empty"><p>No activity recorded yet.</p></div>
  <?php endif; ?>
</section>

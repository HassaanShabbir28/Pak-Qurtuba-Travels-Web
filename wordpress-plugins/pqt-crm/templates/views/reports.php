<?php
/**
 * Reports for management: inbound and outbound enquiries, the pipeline, bookings, sources, services,
 * website clicks and team performance, for a chosen period. Only real records are counted.
 */
defined('ABSPATH') || exit;
global $wpdb;
$ranges = [7 => 'Last 7 days', 30 => 'Last 30 days', 90 => 'Last 90 days', 365 => 'Last 12 months'];
$days = absint($_GET['days'] ?? 30);
if (!isset($ranges[$days])) $days = 30;
$from = gmdate('Y-m-d H:i:s', time() - $days * DAY_IN_SECONDS);
$lt = pqt_crm_table('crm_leads');
$tt = pqt_crm_table('crm_tasks');
$dt = pqt_crm_table('crm_discoveries');
$base = "FROM $lt WHERE deleted_at IS NULL AND created_at >= %s";

$total = (int) $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) $base", $from));
$dir = ['inbound' => 0, 'outbound' => 0];
foreach ($wpdb->get_results($wpdb->prepare("SELECT direction, COUNT(*) n $base GROUP BY direction", $from)) as $r) $dir[$r->direction] = (int) $r->n;
$stages = [];
foreach ($wpdb->get_results($wpdb->prepare("SELECT stage, COUNT(*) n $base GROUP BY stage", $from)) as $r) $stages[$r->stage] = (int) $r->n;
$src = $wpdb->get_results($wpdb->prepare("SELECT source, COUNT(*) n, SUM(stage = 'booked') b $base GROUP BY source ORDER BY n DESC", $from));
$svc = $wpdb->get_results($wpdb->prepare("SELECT service, COUNT(*) n, SUM(stage = 'booked') b $base GROUP BY service ORDER BY n DESC", $from));
$detail = $wpdb->get_results($wpdb->prepare("SELECT source_detail, COUNT(*) n $base AND source = 'website_form' AND source_detail <> '' GROUP BY source_detail ORDER BY n DESC LIMIT 8", $from));

// Funnel: how many reached each step (a lead further down the pipeline also passed the steps before it).
$order = array_keys(pqt_crm_stages());
$reached = function ($stage) use ($order, $stages) {
	$i = array_search($stage, $order, true);
	$n = 0;
	foreach ($stages as $s => $c) { $j = array_search($s, $order, true); if ($j !== false && $j >= $i && !in_array($s, ['lost', 'closed', 'opted_out'], true)) $n += $c; }
	return $n;
};
$booked = (int) ($stages['booked'] ?? 0);
$funnel = [
	'All enquiries'       => $total,
	'Contacted'           => $reached('contacted'),
	'Customer replied'    => $reached('responded'),
	'Qualified'           => $reached('qualified'),
	'Quotation sent'      => $reached('quoted'),
	'Booking confirmed'   => $booked,
];
$lost = (int) ($stages['lost'] ?? 0);
$opted = (int) ($stages['opted_out'] ?? 0);
$open = $total - $booked - $lost - $opted - (int) ($stages['closed'] ?? 0);
$rate = $total ? round($booked * 100 / $total, 1) : 0;

$disc = ['found' => 0, 'relevant' => 0, 'answered' => 0, 'replied' => 0, 'converted' => 0];
$dr = $wpdb->get_row($wpdb->prepare("SELECT COUNT(*) found, SUM(status NOT IN ('irrelevant','duplicate')) relevant, SUM(status IN ('sent','responded','converted')) answered,
	SUM(status IN ('responded','converted')) replied, SUM(status = 'converted') converted FROM $dt WHERE created_at >= %s", $from), ARRAY_A);
if ($dr) foreach ($dr as $k => $v) $disc[$k] = (int) $v;

$clicks = function_exists('pqt_crm_click_stats') ? pqt_crm_click_stats(min($days, 365)) : null;

$people = pqt_crm_lead_assignees();
$team = [];
foreach ($people as $p) {
	$row = $wpdb->get_row($wpdb->prepare("SELECT COUNT(*) leads, SUM(last_contact_at IS NOT NULL) contacted, SUM(stage = 'booked') booked, SUM(stage IN ('lost','closed','opted_out')) closed
		FROM $lt WHERE deleted_at IS NULL AND owner_id = %d AND created_at >= %s", $p->id, $from));
	$late = (int) $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM $tt WHERE owner_id = %d AND status = 'open' AND due_at < %s", $p->id, gmdate('Y-m-d H:i:s')));
	$done = (int) $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM $tt WHERE owner_id = %d AND status = 'done' AND done_at >= %s", $p->id, $from));
	$team[] = ['who' => $p, 'leads' => (int) $row->leads, 'contacted' => (int) $row->contacted, 'booked' => (int) $row->booked, 'closed' => (int) $row->closed, 'late' => $late, 'done' => $done];
}

$ch = pqt_crm_settings('channels');
$paid_on = array_filter(['WhatsApp API' => $ch['whatsapp_enabled'] ?? 0, 'Messenger' => $ch['messenger_enabled'] ?? 0, 'Instagram' => $ch['instagram_enabled'] ?? 0, 'AI assistant' => pqt_crm_settings('ai')['enabled'] ?? 0]);

$names = pqt_crm_sources();
$services = pqt_crm_services();
$bars = function (array $rows, $max) {
	$h = '<ul class="bars">';
	foreach ($rows as [$label, $n, $extra]) {
		$w = $max ? max(1, round($n * 100 / $max)) : 0;
		$h .= '<li><span>' . esc_html($label) . ($extra !== '' ? ' <small class="muted">' . esc_html($extra) . '</small>' : '') . '</span><span class="bars__track"><span class="bars__fill" style="width:' . (int) $w . '%"></span></span><span class="bars__n">' . (int) $n . '</span></li>';
	}
	return $h . '</ul>';
};
?>
<section class="card card--soft reveal">
  <div class="card__head">
    <h2 class="card__title"><svg class="i"><use href="#i-chart"/></svg> Reports</h2>
    <nav class="rep-range" aria-label="Period">
      <?php foreach ($ranges as $d => $l) : ?><a class="btn btn--sm <?php echo $d === $days ? 'btn--primary' : 'btn--ghost'; ?>" href="<?php echo esc_url(add_query_arg('days', $d, pqt_crm_url('reports'))); ?>"><?php echo esc_html($l); ?></a><?php endforeach; ?>
    </nav>
  </div>
  <p class="hint">Numbers for enquiries that arrived in the chosen period. Only real records are counted: nothing is estimated. Deleted leads are left out.</p>
</section>

<section class="stats stats--strip reveal" aria-label="Main numbers">
  <div class="stat"><span class="stat__num"><?php echo $total; ?></span><span class="stat__label">Enquiries</span></div>
  <div class="stat"><span class="stat__num"><?php echo $dir['inbound']; ?></span><span class="stat__label">Inbound (came to us)</span></div>
  <div class="stat"><span class="stat__num"><?php echo $dir['outbound']; ?></span><span class="stat__label">Outbound (we found them)</span></div>
  <div class="stat"><span class="stat__num"><?php echo $booked; ?></span><span class="stat__label">Bookings confirmed</span></div>
  <div class="stat"><span class="stat__num"><?php echo esc_html($rate); ?>%</span><span class="stat__label">Became bookings</span></div>
</section>

<div class="grid grid--2">
  <section class="card reveal">
    <h3 class="card__title"><svg class="i"><use href="#i-target"/></svg> Pipeline</h3>
    <p class="card__desc">How far the enquiries from this period have gone. Still open: <?php echo max(0, $open); ?> · Lost: <?php echo $lost; ?> · Opted out: <?php echo $opted; ?>.</p>
    <?php echo $bars(array_map(fn($l, $n) => [$l, $n, ''], array_keys($funnel), $funnel), $total); // phpcs:ignore ?>
  </section>

  <section class="card reveal">
    <h3 class="card__title"><svg class="i"><use href="#i-globe"/></svg> Where enquiries came from</h3>
    <?php if ($src) : $m = max(array_map(fn($r) => (int) $r->n, $src));
      echo $bars(array_map(fn($r) => [$names[$r->source][0] ?? $r->source, (int) $r->n, $r->b ? $r->b . ' booked' : ''], $src), $m); // phpcs:ignore
      if ($detail) : ?><p class="small muted">Website forms: <?php echo esc_html(implode(' · ', array_map(fn($r) => $r->source_detail . ' ' . $r->n, $detail))); ?></p><?php endif;
    else : ?><div class="empty"><p>No enquiries in this period.</p></div><?php endif; ?>
  </section>

  <section class="card reveal">
    <h3 class="card__title"><svg class="i"><use href="#i-spark"/></svg> Services asked for</h3>
    <?php if ($svc) : $m = max(array_map(fn($r) => (int) $r->n, $svc));
      echo $bars(array_map(fn($r) => [$r->service !== '' ? ($services[$r->service] ?? $r->service) : 'Not stated', (int) $r->n, $r->b ? $r->b . ' booked' : ''], $svc), $m); // phpcs:ignore
    else : ?><div class="empty"><p>No enquiries in this period.</p></div><?php endif; ?>
  </section>

  <section class="card reveal">
    <h3 class="card__title"><svg class="i"><use href="#i-search"/></svg> Outbound discovery</h3>
    <p class="card__desc">Public posts the team found online in this period, and what came of them.</p>
    <?php echo $bars([['Posts found', $disc['found'], ''], ['Relevant', $disc['relevant'], ''], ['Answered', $disc['answered'], ''], ['They replied', $disc['replied'], ''], ['Became leads', $disc['converted'], '']], $disc['found']); // phpcs:ignore ?>
  </section>
</div>

<?php if ($clicks) : ?>
<section class="card reveal">
  <h3 class="card__title"><svg class="i"><use href="#i-phone"/></svg> WhatsApp and call buttons on the website</h3>
  <p class="card__desc">Visitors who pressed a WhatsApp or call button in this period. They talk to the team directly, so they are not counted as leads above.</p>
  <div class="stats">
    <div class="stat"><span class="stat__num"><?php echo (int) $clicks['wa']; ?></span><span class="stat__label">WhatsApp clicks</span></div>
    <div class="stat"><span class="stat__num"><?php echo (int) $clicks['call']; ?></span><span class="stat__label">Call clicks</span></div>
  </div>
</section>
<?php endif; ?>

<section class="card reveal">
  <h3 class="card__title"><svg class="i"><use href="#i-users"/></svg> Team performance</h3>
  <p class="card__desc">Leads each person received in this period, how many they contacted and booked, tasks done in the period and tasks late right now.</p>
  <?php if ($team) : ?>
  <div class="table-wrap"><table class="table">
    <thead><tr><th>Team member</th><th class="right">Leads</th><th class="right">Contacted</th><th class="right">Booked</th><th class="right">Closed / lost</th><th class="right">Tasks done</th><th class="right">Late now</th></tr></thead>
    <tbody><?php foreach ($team as $r) : ?><tr>
      <td><?php echo esc_html($r['who']->display_name); ?><small class="lead-sub"><?php echo esc_html(pqt_crm_role_label($r['who']->role)); ?></small></td>
      <td class="right"><?php echo $r['leads']; ?></td><td class="right"><?php echo $r['contacted']; ?></td><td class="right"><?php echo $r['booked']; ?></td>
      <td class="right"><?php echo $r['closed']; ?></td><td class="right"><?php echo $r['done']; ?></td>
      <td class="right"><?php echo $r['late'] ? '<strong class="danger">' . $r['late'] . '</strong>' : '0'; ?></td>
    </tr><?php endforeach; ?></tbody>
  </table></div>
  <?php else : ?><div class="empty"><p>No active team members with a password yet.</p></div><?php endif; ?>
</section>

<section class="card reveal">
  <h3 class="card__title"><svg class="i"><use href="#i-key"/></svg> Running costs</h3>
  <?php if ($paid_on) : ?>
    <p>Switched on: <?php echo esc_html(implode(', ', array_keys($paid_on))); ?>. Their message and usage costs are shown by each provider (Meta, the AI provider) in their own billing page.</p>
  <?php else : ?>
    <p><strong>Rs 0.</strong> No paid service is switched on. Website forms, the chatbot, the calculator, reminders and follow-ups run on the existing hosting at no extra cost.</p>
  <?php endif; ?>
  <p class="hint">Advertising spend is not tracked here. Google Ads and Meta Ads show it in their own accounts once ads run.</p>
</section>

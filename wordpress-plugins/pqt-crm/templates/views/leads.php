<?php
/**
 * Leads list: tabs (mine, unassigned, inbound, outbound, qualified, all open, closed), filters and the
 * add-lead form. Everyone who works leads sees the team overview with lead owners; contact details of
 * leads they may not open are masked.
 */
defined('ABSPATH') || exit;
$me      = pqt_crm_me();
$all     = pqt_crm_can('pqt_view_all_leads');
$g       = wp_unslash($_GET);
$view    = sanitize_key($g['view'] ?? ($all ? 'open' : 'mine'));
$f = [
	'view'    => $view === 'open' ? 'open' : $view,
	'q'       => sanitize_text_field($g['q'] ?? ''),
	'source'  => isset(pqt_crm_sources()[$g['source'] ?? '']) ? $g['source'] : '',
	'stage'   => isset(pqt_crm_stages()[$g['stage'] ?? '']) ? $g['stage'] : '',
	'service' => isset(pqt_crm_services()[$g['service'] ?? '']) ? $g['service'] : '',
	'owner'   => absint($g['owner'] ?? 0),
	'from'    => preg_match('/^\d{4}-\d{2}-\d{2}$/', $g['from'] ?? '') ? $g['from'] : '',
	'to'      => preg_match('/^\d{4}-\d{2}-\d{2}$/', $g['to'] ?? '') ? $g['to'] : '',
];
$pg      = max(1, absint($g['pg'] ?? 1));
$total   = 0;
$leads   = pqt_crm_lead_list($f, 50, $pg, $total);
// Leads whose customer enquired again in the last 7 days get an "Asked again" badge.
$again = [];
if ($leads) {
	global $wpdb;
	$ids = implode(',', array_map(fn($x) => (int) $x->id, $leads));
	$again = array_flip(array_map('intval', $wpdb->get_col($wpdb->prepare('SELECT DISTINCT lead_id FROM ' . pqt_crm_table('crm_lead_events') . " WHERE type = 'repeat' AND lead_id IN ($ids) AND created_at > %s", gmdate('Y-m-d H:i:s', time() - 7 * DAY_IN_SECONDS)))));
}
$pages   = max(1, (int) ceil($total / 50));
$c       = pqt_crm_lead_counts();
$mine    = pqt_crm_lead_counts($me->id);
$people  = pqt_crm_lead_assignees();
$pick_csrf = pqt_crm_csrf_field('lead');
$names   = [];
foreach (pqt_crm_accounts(['active', 'disabled', 'deleted']) as $a) $names[(int) $a->id] = $a->display_name;
$stages  = pqt_crm_stages();
$sources = pqt_crm_sources();
$services = pqt_crm_services();
$tabs = [
	'mine'       => ['My leads', $mine['open'], 'Leads given to you'],
	'unassigned' => ['Unassigned', $c['unassigned'], 'Nobody has these yet'],
	'inbound'    => ['Inbound', $c['inbound'], 'Customers who contacted us: website, ads, chat'],
	'outbound'   => ['Outbound', $c['outbound'], 'People we found asking online'],
	'qualified'  => ['Qualified', $c['qualified'], 'Serious customers, ready for a price'],
	'open'       => ['All open', $c['open'], 'Every lead that is still in progress'],
	'booked'     => ['Booked', $c['booked'], 'Confirmed bookings. Open one to see the full history'],
	'closed'     => ['Closed', null, 'Lost, closed or the customer asked us to stop'],
];
$filtered = $f['q'] || $f['source'] || $f['stage'] || $f['service'] || $f['owner'] || $f['from'] || $f['to'];
$base = pqt_crm_url('leads');
?>
<section class="stats stats--strip reveal" aria-label="Lead numbers">
  <div class="stat"><span class="stat__num" data-count="<?php echo (int) $mine['open']; ?>"><?php echo (int) $mine['open']; ?></span><span class="stat__label">My open leads</span></div>
  <div class="stat"><span class="stat__num" data-count="<?php echo (int) $c['unassigned']; ?>"><?php echo (int) $c['unassigned']; ?></span><span class="stat__label">Unassigned</span></div>
  <div class="stat"><span class="stat__num" data-count="<?php echo (int) $c['today']; ?>"><?php echo (int) $c['today']; ?></span><span class="stat__label">New today</span></div>
  <div class="stat"><span class="stat__num" data-count="<?php echo (int) $c['qualified']; ?>"><?php echo (int) $c['qualified']; ?></span><span class="stat__label">Qualified</span></div>
  <div class="stat"><span class="stat__num" data-count="<?php echo (int) $c['booked']; ?>"><?php echo (int) $c['booked']; ?></span><span class="stat__label">Bookings confirmed</span></div>
</section>

<section class="card reveal">
  <div class="card__head">
    <nav class="tabs" aria-label="Lead lists">
      <?php foreach ($tabs as $k => [$label, $n, $tdesc]) : ?>
        <a class="tabs__tab<?php echo $view === $k ? ' is-active' : ''; ?>" href="<?php echo esc_url(add_query_arg('view', $k, $base)); ?>" title="<?php echo esc_attr($tdesc); ?>"<?php echo $view === $k ? ' aria-current="page"' : ''; ?>><?php echo esc_html($label); ?><?php if ($n !== null) : ?> <span class="count"><?php echo (int) $n; ?></span><?php endif; ?></a>
      <?php endforeach; ?>
    </nav>
    <?php if (!empty($tabs[$view][2])) : ?><p class="tabs__desc"><?php echo esc_html($tabs[$view][2]); ?>.</p><?php endif; ?>
    <a class="btn btn--primary btn--sm" href="#add-lead"><svg class="i"><use href="#i-plus"/></svg> Add lead</a>
  </div>

  <details class="filters"<?php echo $filtered ? ' open' : ''; ?>>
    <summary><svg class="i"><use href="#i-search"/></svg> Search and filters<?php echo $filtered ? ' <span class="pill pill--warn">On</span>' : ''; ?></summary>
    <form method="get" action="<?php echo esc_url($base); ?>" class="filters__form">
      <input type="hidden" name="view" value="<?php echo esc_attr($view); ?>">
      <label class="field"><span class="field__label">Search</span><input class="input input--sm" type="search" name="q" value="<?php echo esc_attr($f['q']); ?>" placeholder="<?php echo $all ? 'Name, phone, email, city or enquiry' : 'Name or enquiry'; ?>"></label>
      <label class="field"><span class="field__label">Source</span><select class="input input--sm" name="source"><option value="">All sources</option><?php foreach ($sources as $k => [$l]) : ?><option value="<?php echo esc_attr($k); ?>"<?php selected($f['source'], $k); ?>><?php echo esc_html($l); ?></option><?php endforeach; ?></select></label>
      <label class="field"><span class="field__label">Stage</span><select class="input input--sm" name="stage"><option value="">All stages</option><?php foreach ($stages as $k => [$l]) : ?><option value="<?php echo esc_attr($k); ?>"<?php selected($f['stage'], $k); ?>><?php echo esc_html($l); ?></option><?php endforeach; ?></select></label>
      <label class="field"><span class="field__label">Service</span><select class="input input--sm" name="service"><option value="">All services</option><?php foreach ($services as $k => $l) : ?><option value="<?php echo esc_attr($k); ?>"<?php selected($f['service'], $k); ?>><?php echo esc_html($l); ?></option><?php endforeach; ?></select></label>
      <label class="field"><span class="field__label">Owner</span><select class="input input--sm" name="owner"><option value="">Anyone</option><?php foreach ($people as $p) : ?><option value="<?php echo (int) $p->id; ?>"<?php selected($f['owner'], (int) $p->id); ?>><?php echo esc_html($p->display_name); ?></option><?php endforeach; ?></select></label>
      <label class="field"><span class="field__label">From</span><input class="input input--sm" type="date" name="from" value="<?php echo esc_attr($f['from']); ?>"></label>
      <label class="field"><span class="field__label">To</span><input class="input input--sm" type="date" name="to" value="<?php echo esc_attr($f['to']); ?>"></label>
      <div class="filters__act"><button class="btn btn--primary btn--sm" type="submit">Apply</button><?php if ($filtered) : ?><a class="btn btn--ghost btn--sm" href="<?php echo esc_url(add_query_arg('view', $view, $base)); ?>">Clear</a><?php endif; ?></div>
    </form>
  </details>

  <?php if ($leads) : ?>
  <div class="table-wrap">
    <table class="table table--leads">
      <thead><tr><th>Lead</th><th>Service</th><th>Source</th><th>Stage</th><th>Owner</th><th>Next action</th></tr></thead>
      <tbody>
      <?php foreach ($leads as $l) :
        $open = pqt_crm_can_view_lead($l);
        $overdue = $l->next_action_at && strtotime($l->next_action_at . ' UTC') < time();
        $pax = (int) $l->pax_adults + (int) $l->pax_children + (int) $l->pax_infants; ?>
        <tr>
          <td>
            <?php if ($open) : ?><a class="lead-link" href="<?php echo esc_url(add_query_arg('id', $l->id, pqt_crm_url('lead'))); ?>"><?php endif; ?>
            <strong><?php echo esc_html(pqt_crm_lead_title($l)); ?></strong>
            <?php if ($open) : ?></a><?php endif; ?>
            <small class="lead-sub"><?php echo esc_html(pqt_crm_lead_ref($l)); ?>
              <?php if ($l->phone !== '') echo ' · ' . esc_html($open ? $l->phone : pqt_crm_mask($l->phone)); ?>
              <?php if ($l->city !== '') echo ' · ' . esc_html($l->city); ?>
              <?php if (isset($again[(int) $l->id])) echo ' · <span class="flag flag--again" title="The same customer sent another enquiry in the last 7 days">Asked again</span>'; ?>
              <?php if ($l->priority === 'high') echo ' · <span class="flag">High priority</span>'; ?>
              <?php if ($l->opted_out) echo ' · <span class="flag flag--off">Opted out</span>'; ?></small>
          </td>
          <td><?php echo esc_html($l->service ? $services[$l->service] : '—'); ?><?php if ($pax) : ?><small class="lead-sub"><?php echo (int) $pax; ?> passenger<?php echo $pax > 1 ? 's' : ''; ?></small><?php endif; ?></td>
          <td><span class="dir dir--<?php echo esc_attr($l->direction); ?>"><?php echo $l->direction === 'outbound' ? 'Out' : 'In'; ?></span> <?php echo esc_html(pqt_crm_label($sources, $l->source)); ?></td>
          <td><span class="stage stage--<?php echo esc_attr($stages[$l->stage][2] ?? 'new'); ?>"><?php echo esc_html($stages[$l->stage][0] ?? $l->stage); ?></span></td>
          <td class="nowrap owner-cell">
            <?php $oname = $l->owner_id ? ($names[(int) $l->owner_id] ?? 'Former member') : '';
            if (pqt_crm_can_assign_lead($l)) : ?>
            <details class="picker">
              <summary class="picker__btn<?php echo $oname ? '' : ' is-empty'; ?>" aria-label="Change who handles <?php echo esc_attr(pqt_crm_lead_title($l)); ?>">
                <span class="avatar avatar--xs" aria-hidden="true"><?php echo esc_html($oname ? mb_strtoupper(mb_substr($oname, 0, 1)) : '+'); ?></span>
                <span><?php echo esc_html($oname ?: 'Assign'); ?></span><span class="picker__caret" aria-hidden="true"></span>
              </summary>
              <form method="post" action="<?php echo esc_url(add_query_arg($_GET, pqt_crm_url('leads'))); ?>" class="picker__panel" data-picker>
                <?php echo $pick_csrf; // phpcs:ignore ?><input type="hidden" name="do" value="assign"><input type="hidden" name="lead_id" value="<?php echo (int) $l->id; ?>">
                <input class="input input--sm" type="search" placeholder="Search name" data-picker-search aria-label="Search team member">
                <ul class="picker__list" role="listbox">
                  <?php foreach ($people as $p) if ((int) $p->id !== (int) $l->owner_id) : ?>
                  <li><label class="picker__opt"><input type="radio" name="to" value="<?php echo (int) $p->id; ?>" required>
                    <span class="avatar avatar--xs" aria-hidden="true"><?php echo esc_html(mb_strtoupper(mb_substr($p->display_name, 0, 1))); ?></span>
                    <span class="picker__name"><?php echo esc_html($p->display_name . ((int) $p->id === (int) $me->id ? ' (me)' : '')); ?><small><?php echo esc_html(pqt_crm_role_label($p->role)); ?></small></span></label></li>
                  <?php endif; ?>
                  <?php if ($l->owner_id && pqt_crm_can('pqt_assign_leads')) : ?><li><label class="picker__opt"><input type="radio" name="to" value="0"><span class="avatar avatar--xs" aria-hidden="true">–</span><span class="picker__name">Nobody<small>Back to unassigned</small></span></label></li><?php endif; ?>
                </ul>
                <textarea class="input input--sm" name="comment" rows="2" maxlength="1000" required placeholder="Short note: why, and what to do next"></textarea>
                <button class="btn btn--primary btn--sm btn--block" type="submit">Assign</button>
              </form>
            </details>
            <?php else : echo $oname ? esc_html($oname) : '<span class="muted">Unassigned</span>'; endif; ?>
          </td>
          <td class="nowrap<?php echo $overdue ? ' is-overdue' : ''; ?>"><?php echo $l->next_action_at ? esc_html(wp_date('j M, g:i a', strtotime($l->next_action_at . ' UTC'))) . ($overdue ? ' <small>overdue</small>' : '') : '<span class="muted">—</span>'; ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php if ($pages > 1) : ?>
  <nav class="pager" aria-label="Pages">
    <span class="muted small"><?php echo (int) (($pg - 1) * 50 + 1); ?>–<?php echo (int) min($total, $pg * 50); ?> of <?php echo (int) $total; ?></span>
    <?php if ($pg > 1) : ?><a class="btn btn--ghost btn--sm" href="<?php echo esc_url(add_query_arg('pg', $pg - 1)); ?>" rel="prev">Previous</a><?php endif; ?>
    <?php if ($pg < $pages) : ?><a class="btn btn--ghost btn--sm" href="<?php echo esc_url(add_query_arg('pg', $pg + 1)); ?>" rel="next">Next</a><?php endif; ?>
  </nav>
  <?php endif; ?>
  <?php if (!$all) : ?><p class="hint">You can open leads that are yours<?php echo pqt_crm_can('pqt_auto_leads') ? ' and unassigned ones' : ''; ?>. Other people's leads are shown so you know who is handling whom; their contact details are hidden.</p><?php endif; ?>
  <?php else : ?>
    <div class="state">
      <svg class="i state__icon"><use href="#i-target"/></svg>
      <p><?php echo $filtered ? 'No lead matches these filters.' : ($view === 'booked' ? 'No confirmed bookings yet. When a lead is marked Booked it moves here.' : ($view === 'mine' ? 'You have no open leads yet. New ones assigned to you will appear here.' : 'No leads here yet. Website forms, the chatbot and ads will add them automatically once connected; until then add them by hand.')); ?></p>
      <a class="btn btn--ghost btn--sm" href="#add-lead">Add a lead by hand</a>
    </div>
  <?php endif; ?>
</section>

<details class="card reveal more" id="add-lead">
  <summary class="card__title"><svg class="i"><use href="#i-plus"/></svg> Add a lead by hand</summary>
  <p class="muted small">For phone calls, office visits, referrals and messages that reached you directly. If the same phone or email already has an open lead, the enquiry is added to that lead instead of making a duplicate.</p>
  <form method="post" action="<?php echo esc_url($base); ?>" class="form" novalidate data-validate>
    <?php echo pqt_crm_csrf_field('leads'); // phpcs:ignore ?>
    <input type="hidden" name="do" value="add">
    <h3 class="form-sec">Customer</h3>
    <div class="form-grid">
      <label class="field"><span class="field__label">Name</span><input class="input" name="name" maxlength="120" autocomplete="off"></label>
      <label class="field"><span class="field__label">Phone / WhatsApp</span><input class="input" name="phone" maxlength="40" inputmode="tel" autocomplete="off" placeholder="03xx xxxxxxx or +44…"></label>
      <label class="field"><span class="field__label">Email</span><input class="input" type="email" name="email" maxlength="190" autocomplete="off"></label>
      <label class="field"><span class="field__label">City</span><input class="input" name="city" maxlength="80" autocomplete="off"></label>
    </div>
    <h3 class="form-sec">What they need</h3>
    <div class="form-grid">
      <label class="field"><span class="field__label">Service</span><select class="input" name="service"><option value="">Not known yet</option><?php foreach ($services as $k => $l) : ?><option value="<?php echo esc_attr($k); ?>"><?php echo esc_html($l); ?></option><?php endforeach; ?></select></label>
      <label class="field"><span class="field__label">Package (if any)</span><input class="input" name="package_ref" maxlength="190" placeholder="e.g. Ramadan Umrah Gold"></label>
      <label class="field"><span class="field__label">When</span><input class="input" name="travel_when" maxlength="80" placeholder="e.g. March 2027, last 10 days of Ramadan"></label>
      <label class="field"><span class="field__label">Departure city</span><input class="input" name="departure_city" maxlength="80"></label>
      <div class="field"><span class="field__label">Passengers</span><div class="pax">
        <label><input class="input" type="number" name="pax_adults" min="0" max="500" inputmode="numeric"><small>Adults</small></label>
        <label><input class="input" type="number" name="pax_children" min="0" max="500" inputmode="numeric"><small>Children</small></label>
        <label><input class="input" type="number" name="pax_infants" min="0" max="500" inputmode="numeric"><small>Infants</small></label>
      </div></div>
      <label class="field"><span class="field__label">Budget</span><input class="input" name="budget" maxlength="80" placeholder="As the customer said it"></label>
    </div>
    <label class="field"><span class="field__label">The enquiry, in the customer's words</span><textarea class="input" name="original_enquiry" rows="3" maxlength="5000"></textarea></label>
    <h3 class="form-sec">Source and permission</h3>
    <div class="form-grid">
      <label class="field"><span class="field__label">Where it came from</span><select class="input" name="source"><?php foreach ($sources as $k => [$l]) : ?><option value="<?php echo esc_attr($k); ?>"<?php selected($k, 'phone_call'); ?>><?php echo esc_html($l); ?></option><?php endforeach; ?></select></label>
      <label class="field"><span class="field__label">Source details</span><input class="input" name="source_detail" maxlength="190" placeholder="e.g. referred by Mr Akram, campaign name"></label>
      <label class="field"><span class="field__label">Preferred contact</span><select class="input" name="contact_pref"><option value="">Not stated</option><?php foreach (pqt_crm_channels() as $k => $l) if ($k !== 'comment') : ?><option value="<?php echo esc_attr($k); ?>"><?php echo esc_html($l); ?></option><?php endif; ?></select></label>
      <label class="field"><span class="field__label">Priority</span><select class="input" name="priority"><option value="normal">Normal</option><option value="high">High</option><option value="low">Low</option></select></label>
    </div>
    <fieldset class="field">
      <legend class="field__label">The customer agreed to receive messages on</legend>
      <div class="checks"><?php foreach (['whatsapp' => 'WhatsApp', 'email' => 'Email'] as $k => $l) : ?><label class="check"><input type="checkbox" name="consent_channels[]" value="<?php echo esc_attr($k); ?>"> <?php echo esc_html($l); ?></label><?php endforeach; ?></div>
      <input class="input input--sm" name="consent_note" maxlength="255" placeholder="How they agreed, e.g. &quot;Asked on the phone for details on WhatsApp&quot;">
      <span class="hint">Only tick this if the customer really asked or agreed. Automatic messages are sent only on channels ticked here.</span>
    </fieldset>
    <?php if (pqt_crm_can('pqt_assign_leads')) : ?>
    <label class="field"><span class="field__label">Give it to</span><select class="input" name="owner_id"><option value="<?php echo (int) $me->id; ?>">Me</option><option value="0">Nobody yet (unassigned)</option><?php foreach ($people as $p) if ((int) $p->id !== (int) $me->id) : ?><option value="<?php echo (int) $p->id; ?>"><?php echo esc_html($p->display_name); ?></option><?php endif; ?></select></label>
    <?php else : ?><input type="hidden" name="owner_id" value="<?php echo (int) $me->id; ?>"><p class="hint">The lead will be yours. You can hand it over to someone else with a comment afterwards.</p><?php endif; ?>
    <div class="form-actions"><button class="btn btn--primary" type="submit" data-loading-text="Saving…">Add lead</button></div>
  </form>
</details>

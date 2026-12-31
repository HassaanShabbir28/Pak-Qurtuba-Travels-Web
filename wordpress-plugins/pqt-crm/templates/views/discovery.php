<?php
/**
 * Outbound discovery: public enquiries found online (by the search engine once connected, or added by
 * the team), reviewed, answered through a permitted method and turned into leads.
 */
defined('ABSPATH') || exit;
$st_list  = pqt_crm_discovery_statuses();
$views    = pqt_crm_discovery_views();
$view     = sanitize_key($_GET['view'] ?? 'new');
if (!isset($views[$view])) $view = 'new';
$only     = absint($_GET['only'] ?? 0); // the side panel asks for one post again after saving
$sources  = pqt_crm_discovery_sources();
$f_src    = sanitize_key($_GET['src'] ?? '');
if (!isset($sources[$f_src])) $f_src = '';
$f_svc    = sanitize_key($_GET['svc'] ?? '');
if (!isset(pqt_crm_services()[$f_svc])) $f_svc = '';
$per      = 10;
$pg       = max(1, (int) ($_GET['pg'] ?? 1));
[$rows, $found] = pqt_crm_discovery_query($view, $f_src, $f_svc, $pg, $per, $only);
$pages    = max(1, (int) ceil($found / $per));
$vcounts  = pqt_crm_discovery_view_counts();
$people   = pqt_crm_lead_assignees();
$status   = '';
$counts   = pqt_crm_discovery_counts();
$services = pqt_crm_services();
$set      = pqt_crm_settings('outbound');
$csrf     = pqt_crm_csrf_field('discovery');
$self     = esc_url(add_query_arg(array_filter(['view' => $view, 'src' => $f_src, 'svc' => $f_svc, 'pg' => $pg > 1 ? $pg : '']), pqt_crm_url('discovery')));
$total    = array_sum($counts);
?>
<details class="card card--soft reveal more">
  <summary class="card__head">
    <h2 class="card__title"><svg class="i"><use href="#i-search"/></svg> How outbound discovery works</h2>
    <span class="pill pill--<?php echo !empty($set['enabled']) ? 'on' : 'off'; ?>">Automatic search: <?php echo !empty($set['enabled']) ? 'on' : 'off'; ?></span>
  </summary>
  <ol class="steps steps--row">
    <li><strong>Find</strong> people who publicly ask for Umrah, Hajj, tickets or visas.</li>
    <li><strong>Review</strong> whether it is a real, fresh enquiry we can help with.</li>
    <li><strong>Reply</strong> where the platform allows, using the suggested answer.</li>
    <li><strong>Convert</strong> to a lead when the person shares contact details or replies.</li>
  </ol>
  <p class="hint">Use the ready-made searches below to find posts, then add them here. The CRM reads each post and suggests the service, a relevance score and a reply. Posts in Facebook groups are always answered by a person from the company page. No fake profiles and no bulk messages.</p>
  <p class="hint">You do not need to run anything: automatic search adds new posts by itself (<?php echo esc_html(['30min' => 'every 30 minutes', 'hourly' => 'every hour', '2hours' => 'every 2 hours', 'twicedaily' => 'twice a day', 'daily' => 'once a day'][$set['frequency']] ?? 'on a schedule'); ?>). New posts appear in the New tab. Open one to mark it seen, give it to a team member, or reply.</p>
</details>

<section class="stats stats--strip reveal" aria-label="Discovery numbers">
  <div class="stat" title="Every post the search has found, ads included."><span class="stat__num"><?php echo (int) $total; ?></span><span class="stat__label">Found in total</span></div>
  <div class="stat" title="Not opened by anyone yet."><span class="stat__num"><?php echo (int) $vcounts['new']; ?></span><span class="stat__label">New</span></div>
  <div class="stat" title="Opened, but nobody has commented, made a lead or closed it."><span class="stat__num"><?php echo (int) $vcounts['todo']; ?></span><span class="stat__label">Opened</span></div>
  <div class="stat"><span class="stat__num"><?php echo (int) $vcounts['sent']; ?></span><span class="stat__label">Commented</span></div>
  <div class="stat"><span class="stat__num"><?php echo (int) $vcounts['leads']; ?></span><span class="stat__label">Became leads</span></div>
  <div class="stat" title="Travel agency adverts and spam, set aside automatically. No need to review."><span class="stat__num"><?php echo (int) $vcounts['rejected']; ?></span><span class="stat__label">Ads filtered out</span></div>
</section>

<details class="card reveal more" id="search-now">
  <summary class="card__title"><svg class="i"><use href="#i-search"/></svg> Search for new enquiries</summary>
  <p class="hint">Optional: automatic search already does this for you. Use these buttons only to look by hand. Each one opens a search in a new tab. "Facebook search" works only if you are logged in to Facebook in this browser; the other buttons use Google. Open the posts where someone is asking for a service, then paste them in "Add a found enquiry". Keywords are changed in Settings › Outbound discovery.</p>
  <?php $srs = pqt_crm_discovery_searches(); ?>
  <input class="input" type="search" data-filter="#kw-table" placeholder="Find a keyword (<?php echo count($srs); ?> in total, first 10 shown)" aria-label="Find a keyword">
  <div class="table-wrap"><table class="table" id="kw-table">
    <thead><tr><th>Keyword</th><th>Search on</th></tr></thead>
    <tbody><?php foreach ($srs as $i => $sr) : ?><tr data-row<?php echo $i >= 10 ? ' hidden' : ''; ?>>
      <td><?php echo esc_html($sr['keyword']); ?></td>
      <td><div class="btn-row"><?php foreach ($sr['links'] as $l => $u) : ?><a class="btn btn--ghost btn--sm" href="<?php echo esc_url($u); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html($l); ?></a><?php endforeach; ?></div></td>
    </tr><?php endforeach; ?></tbody>
  </table></div>
</details>

<section class="card reveal">
  <div class="card__head">
    <nav class="tabs" aria-label="Show">
      <?php foreach ($views as $k => [$l, $c, $hl]) : ?><a title="<?php echo esc_attr($hl); ?>" data-vtab="<?php echo esc_attr($k); ?>" class="tabs__tab<?php echo $view === $k ? ' is-active' : ''; ?>" href="<?php echo esc_url(add_query_arg(array_filter(['view' => $k, 'src' => $f_src, 'svc' => $f_svc]), pqt_crm_url('discovery'))); ?>"><?php echo esc_html($l); ?> <span class="count"><?php echo (int) $vcounts[$k]; ?></span></a><?php endforeach; ?>
    </nav>
    <a class="btn btn--primary btn--sm" href="#add-found"><svg class="i"><use href="#i-plus"/></svg> Add a found enquiry</a>
  </div>
  <p class="hint" data-vhelp><?php echo esc_html($views[$view][2]); ?></p>
  <form method="get" action="<?php echo esc_url(pqt_crm_url('discovery')); ?>" class="disc-filter">
    <input type="hidden" name="view" value="<?php echo esc_attr($view); ?>">
    <select class="input input--sm" name="src" aria-label="Where" onchange="this.form.submit()"><option value="">All places</option><?php foreach ($sources as $k => $l) : ?><option value="<?php echo esc_attr($k); ?>"<?php selected($f_src, $k); ?>><?php echo esc_html($l); ?></option><?php endforeach; ?></select>
    <select class="input input--sm" name="svc" aria-label="Service" onchange="this.form.submit()"><option value="">All services</option><?php foreach (pqt_crm_services() as $k => $l) : ?><option value="<?php echo esc_attr($k); ?>"<?php selected($f_svc, $k); ?>><?php echo esc_html($l); ?></option><?php endforeach; ?></select>
    <noscript><button class="btn btn--ghost btn--sm" type="submit">Filter</button></noscript>
    <?php if ($f_src || $f_svc) : ?><a class="btn btn--ghost btn--sm" href="<?php echo esc_url(add_query_arg('view', $view, pqt_crm_url('discovery'))); ?>">Clear</a><?php endif; ?>
  </form>
  <?php if ($rows) : ?>
  <ul class="found">
    <?php foreach ($rows as $d) : $by = $d->found_by ? pqt_crm_account($d->found_by) : null; $asg = $d->assigned_to ? pqt_crm_account($d->assigned_to) : null; ?>
      <li data-id="<?php echo (int) $d->id; ?>"<?php if ($only) echo ' data-in-view="' . (pqt_crm_discovery_in_view($d->id, $view) ? '1' : '0') . '"'; ?> class="found__item<?php echo $d->viewed_at ? '' : ' found__item--new'; ?>">
        <div class="found__head">
          <span class="tag"><?php echo esc_html($sources[$d->source] ?? $d->source); ?></span>
          <?php if ($d->service) : ?><span class="tag"><?php echo esc_html($services[$d->service]); ?></span><?php endif; ?>
          <span class="pill pill--<?php echo in_array($d->status, ['converted', 'responded'], true) ? 'on' : (in_array($d->status, ['irrelevant', 'duplicate', 'closed', 'rejected'], true) ? 'off' : 'warn'); ?>"><?php echo esc_html($st_list[$d->status]); ?></span>
          <?php if (!$d->viewed_at) : ?><span class="pill pill--on" data-new-pill>New</span><?php endif; ?>
          <?php if ($asg) : ?><span class="tag" data-with>With <?php echo esc_html($asg->display_name); ?></span><?php endif; ?>
          <?php if ($d->relevance) : ?><span class="muted small">Relevance <?php echo (int) $d->relevance; ?>%</span><?php endif; ?>
          <time class="muted small" title="<?php echo esc_attr(wp_date('j M Y, g:i a', strtotime($d->created_at . ' UTC'))); ?>"><?php echo esc_html(($d->found_kind === 'human' ? 'Added by ' . ($by ? $by->display_name : 'team') : 'Found automatically') . ' · ' . pqt_crm_when($d->created_at)); ?></time>
        </div>
        <?php if ($d->intent !== '') : $ints = pqt_crm_intents(); ?><p class="small"><strong><?php echo esc_html($ints[$d->intent] ?? $d->intent); ?>.</strong> <span class="muted"><?php echo esc_html($d->intent_reason); ?></span></p><?php endif; ?>
        <blockquote class="quote"><?php echo nl2br(esc_html($d->enquiry)); ?></blockquote>
        <?php if ($d->travel_info !== '' || $d->note !== '') : ?><p class="small"><?php if ($d->travel_info !== '') echo '<strong>Mentions:</strong> ' . esc_html($d->travel_info) . ' '; ?><?php if ($d->note !== '') echo '<span class="muted">' . esc_html($d->note) . '</span>'; ?></p><?php endif; ?>
        <p class="small muted">
          <?php if ($d->author !== '') echo 'By ' . esc_html($d->author) . ' · '; ?>
          <?php if ($d->published_at) echo 'Posted ' . esc_html(wp_date('j M Y', strtotime($d->published_at . ' UTC'))) . ' · '; ?>
          <?php if ($d->keyword !== '') echo 'Keyword: ' . esc_html($d->keyword) . ' · '; ?>
          <?php if (strpos($d->source_url, '.example.com/') !== false) : ?><span class="small">Test post, it has no real link</span><?php elseif ($d->source_url !== '') : ?><a href="<?php echo esc_url($d->source_url); ?>" target="_blank" rel="noopener noreferrer nofollow">Open original</a><?php endif; ?>
        </p>
        <?php if ($d->status === 'rejected') : ?>
          <form method="post" action="<?php echo $self; // phpcs:ignore ?>" class="btn-row"><?php echo $csrf; // phpcs:ignore ?><input type="hidden" name="discovery_id" value="<?php echo (int) $d->id; ?>"><input type="hidden" name="do" value="restore"><button class="btn btn--ghost btn--sm" type="submit">Not an advert, put back in To do</button></form>
        <?php else : ?>
        <details class="sub" data-viewed="<?php echo $d->viewed_at ? '' : (int) $d->id; ?>">
          <summary class="btn btn--primary btn--sm">Open details</summary>
          <div class="drawer__backdrop" data-drawer-close></div>
          <div class="drawer" role="dialog" aria-label="Post #<?php echo (int) $d->id; ?>">
          <?php
            $real = $d->source_url !== '' && strpos($d->source_url, '.example.com/') === false;
            $wa = '';
            if (preg_match('/(?:\+?92|0)\s?3\d{2}[\s-]?\d{7}/', $d->enquiry, $pm)) { $n = preg_replace('/\D/', '', $pm[0]); $wa = '92' . substr($n, -10); }
            $hid = $csrf . '<input type="hidden" name="discovery_id" value="' . (int) $d->id . '">';
          ?>
          <header class="drawer__head">
            <div class="drawer__title">
              <span class="drawer__src"><?php echo esc_html($sources[$d->source] ?? $d->source); ?></span>
              <?php if ($d->service) : ?><span class="tag"><?php echo esc_html($services[$d->service]); ?></span><?php endif; ?>
              <?php if ($d->relevance) : ?><span class="drawer__score"><?php echo (int) $d->relevance; ?>% match</span><?php endif; ?>
            </div>
            <button class="drawer__x" type="button" data-drawer-close aria-label="Close">✕</button>
          </header>

          <div class="drawer__post">
            <p><?php echo nl2br(esc_html($d->enquiry)); ?></p>
            <div class="drawer__meta">
              <?php if ($d->published_at) : ?><span>Posted <?php echo esc_html(wp_date('j M Y', strtotime($d->published_at . ' UTC'))); ?></span><?php endif; ?>
              <?php if ($d->travel_info !== '') : ?><span><?php echo esc_html($d->travel_info); ?></span><?php endif; ?>
              <?php if ($real) : ?><a href="<?php echo esc_url($d->source_url); ?>" target="_blank" rel="noopener noreferrer nofollow">View post ↗</a><?php endif; ?>
            </div>
          </div>

          <section class="drawer__step">
            <h4><span>1</span> Reply on the post</h4>
            <form method="post" action="<?php echo $self; // phpcs:ignore ?>" id="dr-status-<?php echo (int) $d->id; ?>">
              <?php echo $hid; // phpcs:ignore ?><input type="hidden" name="do" value="status">
              <textarea class="input drawer__reply" name="suggested_reply" rows="4" maxlength="3000" data-copy-src><?php echo esc_textarea($d->suggested_reply ?: "Assalamualaikum! Pak Qurtuba Travels arranges " . ($d->service ? $services[$d->service] : 'Umrah and Hajj') . " packages from Pakistan with different hotel options to suit your budget. You are welcome to message us on WhatsApp at +92 311 1276454 or visit pakqurtubatravels.com for details."); ?></textarea>
              <div class="drawer__actions">
                <?php if ($real) : ?><button class="btn btn--primary" type="button" data-copy-open="<?php echo esc_url($d->source_url); ?>">Copy reply &amp; open post</button><?php endif; ?>
                <?php if ($wa) : ?><button class="btn btn--primary" type="button" data-wa="<?php echo esc_attr($wa); ?>">WhatsApp them</button><?php endif; ?>
                <button class="btn btn--ghost" type="button" data-copy>Copy</button>
              </div>
              <p class="hint">On the post press Ctrl+V and post it from the company page. Then tap "I commented" below.</p>
            </form>
          </section>

          <?php if ($d->lead_id) : $ld = pqt_crm_lead($d->lead_id); $lo = $ld && $ld->owner_id ? pqt_crm_account($ld->owner_id) : null; ?>
          <section class="drawer__step drawer__done">
            <h4><span>✓</span> This post is a lead</h4>
            <p>Lead <strong><?php echo esc_html(pqt_crm_lead_ref($d->lead_id)); ?></strong><?php echo $lo ? ', with ' . esc_html($lo->display_name) : ', nobody has it yet'; ?>. Calls, follow-ups and handover happen on the lead page.</p>
            <a class="btn btn--primary btn--block" href="<?php echo esc_url(add_query_arg('id', $d->lead_id, pqt_crm_url('lead'))); ?>">Open lead <?php echo esc_html(pqt_crm_lead_ref($d->lead_id)); ?></a>
          </section>
          <?php else : ?>
          <section class="drawer__step">
            <h4><span>2</span> After you reply</h4>
            <div class="drawer__grid drawer__grid--3">
              <button class="choice<?php echo in_array($d->status, ['sent', 'responded'], true) ? ' is-active' : ''; ?>" type="submit" form="dr-status-<?php echo (int) $d->id; ?>" name="status" value="sent"<?php echo in_array($d->status, ['sent', 'responded'], true) ? ' aria-pressed="true"' : ''; ?>><strong>I commented</strong><small>Moves it to Commented. Make it a lead when they answer</small></button>
              <button class="choice choice--go" type="submit" form="dr-lead-<?php echo (int) $d->id; ?>"><strong>Make lead</strong><small>Interested customer. Goes to the person below, or to you</small></button>
              <button class="choice<?php echo in_array($d->status, ['irrelevant', 'duplicate', 'closed'], true) ? ' is-active' : ''; ?>" type="submit" form="dr-status-<?php echo (int) $d->id; ?>" name="status" value="irrelevant"><strong>Not relevant</strong><small>Agency ad, spam, old or already have it</small></button>
            </div>
            <form method="post" action="<?php echo $self; // phpcs:ignore ?>" id="dr-lead-<?php echo (int) $d->id; ?>" hidden><?php echo $hid; // phpcs:ignore ?><input type="hidden" name="do" value="quicklead"></form>
          </section>

          <section class="drawer__step">
            <h4><span>3</span> Who handles it</h4>
            <form method="post" action="<?php echo $self; // phpcs:ignore ?>" class="drawer__row">
              <?php echo $hid; // phpcs:ignore ?><input type="hidden" name="do" value="assign">
              <select class="input" name="assigned_to" aria-label="Who handles this post"><option value="0">Nobody yet</option><?php foreach ($people as $pp) : ?><option value="<?php echo (int) $pp->id; ?>"<?php selected((int) $d->assigned_to, (int) $pp->id); ?>><?php echo esc_html($pp->display_name); ?></option><?php endforeach; ?></select>
              <button class="btn btn--ghost" type="submit">Give to them</button>
            </form>
            <p class="hint">Shows in their "Given to me" tab. When it becomes a lead, the lead goes to them too.</p>
            <details class="drawer__more">
              <summary>They shared a phone or email? Make the lead with it</summary>
              <form method="post" action="<?php echo $self; // phpcs:ignore ?>" class="form">
                <?php echo $hid; // phpcs:ignore ?><input type="hidden" name="do" value="convert">
                <label class="field"><span class="field__label">Name</span><input class="input" name="name" maxlength="120" value="<?php echo esc_attr($d->author); ?>"></label>
                <label class="field"><span class="field__label">Phone</span><input class="input" name="phone" maxlength="40"></label>
                <label class="field"><span class="field__label">Email</span><input class="input" type="email" name="email" maxlength="190"></label>
                <div class="checks"><label class="check"><input type="checkbox" name="consent_channels[]" value="whatsapp"> They asked for WhatsApp</label><label class="check"><input type="checkbox" name="consent_channels[]" value="email"> They asked for email</label></div>
                <input class="input" name="consent_note" maxlength="255" placeholder="How, e.g. replied to our comment asking for prices">
                <button class="btn btn--primary" type="submit">Make lead with these details</button>
              </form>
            </details>
          </section>
          <?php endif; ?>
          </div>
        </details>
        <?php endif; ?>
      </li>
    <?php endforeach; ?>
  </ul>
  <form id="disc-viewed" method="post" action="<?php echo $self; // phpcs:ignore ?>" hidden><?php echo $csrf; // phpcs:ignore ?><input type="hidden" name="do" value="viewed"><input type="hidden" name="discovery_id" value=""></form>
  <?php if ($pages > 1) : ?>
  <nav class="pager" aria-label="Pages">
    <span class="muted small"><?php echo (int) (($pg - 1) * $per + 1); ?>–<?php echo (int) min($found, $pg * $per); ?> of <?php echo (int) $found; ?></span>
    <?php if ($pg > 1) : ?><a class="btn btn--ghost btn--sm" href="<?php echo esc_url(add_query_arg('pg', $pg - 1)); ?>" rel="prev">Previous</a><?php endif; ?>
    <?php if ($pg < $pages) : ?><a class="btn btn--ghost btn--sm" href="<?php echo esc_url(add_query_arg('pg', $pg + 1)); ?>" rel="next">Next</a><?php endif; ?>
  </nav>
  <?php endif; ?>
  <?php else : ?>
    <div class="state"><svg class="i state__icon"><use href="#i-search"/></svg><p><?php echo ($f_src || $f_svc) ? 'No post matches these filters.' : ($view === 'new' ? 'No new posts right now. The automatic search adds them by itself. Automatic search adds them by itself; you can also add one by hand below.' : 'Nothing in this tab yet.'); ?></p></div>
  <?php endif; ?>
</section>

<details class="card reveal more" id="add-found">
  <summary class="card__title"><svg class="i"><use href="#i-plus"/></svg> Add a found enquiry</summary>
  <form method="post" action="<?php echo esc_url(pqt_crm_url('discovery')); ?>" class="form" novalidate data-validate>
    <?php echo $csrf; // phpcs:ignore ?><input type="hidden" name="do" value="add">
    <div class="form-grid">
      <label class="field"><span class="field__label">Where</span><select class="input" name="source"><?php foreach ($sources as $k => $l) : ?><option value="<?php echo esc_attr($k); ?>"><?php echo esc_html($l); ?></option><?php endforeach; ?></select></label>
      <label class="field"><span class="field__label">Link to the post</span><input class="input" type="url" name="source_url" maxlength="500" placeholder="https://"></label>
      <label class="field"><span class="field__label">Service</span><select class="input" name="service"><option value="">Not sure</option><?php foreach ($services as $k => $l) : ?><option value="<?php echo esc_attr($k); ?>"><?php echo esc_html($l); ?></option><?php endforeach; ?></select></label>
      <label class="field"><span class="field__label">Posted on</span><input class="input" type="date" name="published_at"></label>
      <label class="field"><span class="field__label">Posted by (public name)</span><input class="input" name="author" maxlength="120"></label>
      <label class="field"><span class="field__label">Dates / passengers mentioned</span><input class="input" name="travel_info" maxlength="255" placeholder="e.g. Ramadan, 4 adults, from Lahore"></label>
    </div>
    <label class="field"><span class="field__label">What they wrote</span><textarea class="input" name="enquiry" rows="3" required maxlength="5000"></textarea><span class="field__error">Please paste the enquiry text.</span></label>
    <p class="hint">Only public posts where someone asks for a travel service. Leave Service and the dates box empty to let the CRM fill them in. The same link or text cannot be added twice.</p>
    <button class="btn btn--primary btn--sm" type="submit">Save for review</button>
  </form>
</details>

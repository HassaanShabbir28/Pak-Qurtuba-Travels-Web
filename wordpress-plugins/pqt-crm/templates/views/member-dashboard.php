<?php
/**
 * Read-only preview of one team member's dashboard.
 *
 * The signed-in person (actor) stays who they are: sidebar, header, account and permissions are all
 * theirs. The member being viewed (subject) comes only from ?id= on this page, is checked against the
 * actor's scope on every load, and is never stored anywhere. Nothing here can change anything, and
 * the router rejects any POST to this page.
 */
defined('ABSPATH') || exit;
$me = pqt_crm_me();
$m  = pqt_crm_account(absint($_GET['id'] ?? 0));
if (!$m || !pqt_crm_can_preview($m, $me)) {
	status_header(403); ?>
	<section class="card state reveal">
	  <svg class="i state__icon"><use href="#i-lock"/></svg>
	  <h2>This preview is not available</h2>
	  <p>The account may be deactivated or deleted, or it is outside the people you can preview.</p>
	  <a class="btn btn--primary" href="<?php echo esc_url(pqt_crm_url('team')); ?>">Back to team</a>
	</section>
	<?php return;
}
if (!pqt_crm_is_post()) pqt_crm_log('member_preview', 'Previewed ' . $m->display_name, $m->id);
$caps   = pqt_crm_caps();
$first  = preg_split('/\s+/', trim($m->display_name))[0] ?? $m->display_name;
$counts = pqt_crm_lead_counts($m->id);
$tasks  = pqt_crm_tasks_for($m->id);
$late   = count(array_filter($tasks, fn($t) => strtotime($t->due_at . ' UTC') < time()));
$recent = pqt_crm_can('pqt_view_reports', $me) ? pqt_crm_recent_activity(8, $m->id) : [];
?>
<section class="preview-head card reveal" aria-labelledby="preview-title">
  <?php echo pqt_crm_avatar($m, 'avatar--xl'); // phpcs:ignore ?>
  <div class="preview-head__info">
    <p class="preview-tag"><svg class="i"><use href="#i-eye"/></svg> Read-only preview</p>
    <h2 id="preview-title">Viewing <?php echo esc_html($m->display_name); ?>'s dashboard</h2>
    <div class="tags">
      <span class="role-badge role-badge--<?php echo esc_attr($m->role); ?>"><?php echo esc_html(pqt_crm_role_label($m->role)); ?></span>
      <span class="pill pill--on"><?php echo esc_html(pqt_crm_status_label($m)); ?></span>
    </div>
    <p class="muted small">You are signed in as <?php echo esc_html($me->display_name); ?> (<?php echo esc_html(pqt_crm_role_label($me->role)); ?>). This page only shows <?php echo esc_html($first); ?>'s information; nothing can be changed here.</p>
  </div>
  <div class="btn-row preview-head__act">
    <a class="btn btn--ghost" href="<?php echo esc_url(pqt_crm_url('team')); ?>"><svg class="i"><use href="#i-arrow-left"/></svg> Back to Team</a>
    <a class="btn btn--primary" href="<?php echo esc_url(pqt_crm_url()); ?>">Return to my dashboard</a>
  </div>
</section>

<div class="grid grid--2">
  <section class="card reveal">
    <h3 class="card__title"><svg class="i"><use href="#i-user"/></svg> Summary</h3>
    <dl class="dl">
      <dt>Name</dt><dd><?php echo esc_html($m->display_name); ?></dd>
      <dt>Role</dt><dd><?php echo esc_html(pqt_crm_role_label($m->role)); ?></dd>
      <dt>Status</dt><dd><?php echo esc_html(pqt_crm_status_label($m)); ?></dd>
      <dt>Last sign-in</dt><dd><?php echo esc_html(pqt_crm_when($m->last_login_at)); ?></dd>
      <dt>Member since</dt><dd><?php echo esc_html(wp_date('j F Y', strtotime($m->created_at . ' UTC'))); ?></dd>
    </dl>
  </section>

  <section class="card reveal">
    <h3 class="card__title"><svg class="i"><use href="#i-lock"/></svg> <?php echo esc_html($first); ?>'s access</h3>
    <ul class="access">
      <?php foreach ($caps as $cap => $text) : $ok = pqt_crm_can($cap, $m); ?>
        <li class="<?php echo $ok ? 'is-on' : 'is-off'; ?>"><span class="access__mark"><?php echo $ok ? '<svg class="i"><use href="#i-check"/></svg>' : '–'; ?></span><?php echo esc_html($text); ?></li>
      <?php endforeach; ?>
    </ul>
  </section>

  <section class="card reveal">
    <h3 class="card__title"><svg class="i"><use href="#i-users"/></svg> Leads, tasks and follow-ups</h3>
    <dl class="dl">
      <dt>Open leads</dt><dd><?php echo (int) $counts['open']; ?></dd>
      <dt>Qualified leads</dt><dd><?php echo (int) $counts['qualified']; ?></dd>
      <dt>Booked</dt><dd><?php echo (int) $counts['booked']; ?></dd>
      <dt>Open tasks and calls</dt><dd><?php echo count($tasks); ?></dd>
      <dt>Overdue</dt><dd><?php echo (int) $late; ?></dd>
    </dl>
  </section>

  <?php if (pqt_crm_can('pqt_view_reports', $me)) : ?>
  <section class="card reveal">
    <h3 class="card__title"><svg class="i"><use href="#i-log"/></svg> <?php echo esc_html($first); ?>'s recent activity</h3>
    <?php if ($recent) : ?>
      <ol class="feed">
        <?php foreach ($recent as $row) : ?><li><span class="feed__dot"></span><span><?php echo esc_html(pqt_crm_activity_text($row)); ?></span><time><?php echo esc_html(pqt_crm_when($row->created_at)); ?></time></li><?php endforeach; ?>
      </ol>
    <?php else : ?>
      <div class="empty"><p>No activity yet.</p></div>
    <?php endif; ?>
  </section>
  <?php endif; ?>
</div>

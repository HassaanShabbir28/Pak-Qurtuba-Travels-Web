<?php
/**
 * My tasks: calls, callbacks and follow-ups, overdue first. Managers can switch to the whole team.
 */
defined('ABSPATH') || exit;
$me    = pqt_crm_me();
$team  = pqt_crm_can('pqt_assign_leads') && ($_GET['who'] ?? '') === 'team';
$tasks = pqt_crm_tasks_for($team ? 0 : $me->id);
$now   = time();
$today_end = (new DateTime('tomorrow', wp_timezone()))->getTimestamp();
$groups = ['overdue' => [], 'today' => [], 'later' => []];
foreach ($tasks as $t) {
	$ts = strtotime($t->due_at . ' UTC');
	$groups[$ts < $now ? 'overdue' : ($ts < $today_end ? 'today' : 'later')][] = $t;
}
$labels = ['overdue' => 'Overdue', 'today' => 'Later today', 'later' => 'Coming up'];
$csrf = pqt_crm_csrf_field('tasks');
$self = esc_url(pqt_crm_url('tasks') . ($team ? '?who=team' : ''));
?>
<section class="card reveal">
  <div class="card__head">
    <h2 class="card__title"><svg class="i"><use href="#i-calendar"/></svg> <?php echo $team ? 'Team tasks' : 'My tasks'; ?> <span class="count"><?php echo count($tasks); ?></span></h2>
    <?php if (pqt_crm_can('pqt_assign_leads')) : ?>
    <nav class="tabs" aria-label="Whose tasks">
      <a class="tabs__tab<?php echo $team ? '' : ' is-active'; ?>" href="<?php echo esc_url(pqt_crm_url('tasks')); ?>">Mine</a>
      <a class="tabs__tab<?php echo $team ? ' is-active' : ''; ?>" href="<?php echo esc_url(add_query_arg('who', 'team', pqt_crm_url('tasks'))); ?>">Whole team</a>
    </nav>
    <?php endif; ?>
  </div>
  <?php if (!$tasks) : ?>
    <div class="state"><svg class="i state__icon"><use href="#i-check"/></svg><p>Nothing to do right now. Calls and follow-ups you schedule on a lead appear here.</p></div>
  <?php endif; ?>
  <?php foreach ($groups as $g => $list) : if (!$list) continue; ?>
    <h3 class="group-title group-title--<?php echo esc_attr($g); ?>"><?php echo esc_html($labels[$g]); ?> <span class="count"><?php echo count($list); ?></span></h3>
    <ul class="tasks">
      <?php foreach ($list as $t) : $lead = $t->lead_id ? pqt_crm_lead($t->lead_id) : null; $who = pqt_crm_account($t->owner_id); ?>
        <li class="<?php echo $g === 'overdue' ? 'is-overdue' : ''; ?>">
          <span>
            <strong><?php echo esc_html(pqt_crm_label(pqt_crm_task_kinds(), $t->kind)); ?></strong> · <?php echo esc_html(wp_date('D j M, g:i a', strtotime($t->due_at . ' UTC'))); ?>
            <?php if ($lead && pqt_crm_can_view_lead($lead)) : ?> · <a href="<?php echo esc_url(add_query_arg('id', $lead->id, pqt_crm_url('lead')) . '#tasks'); ?>"><?php echo esc_html(pqt_crm_lead_title($lead) . ' (' . pqt_crm_lead_ref($lead) . ')'); ?></a><?php endif; ?>
            <small><?php echo esc_html(($team && $who ? $who->display_name . ' · ' : '') . $t->note); ?><?php echo $t->created_kind !== 'human' ? ' · scheduled by automation' : ''; ?></small>
          </span>
          <span class="btn-row btn-row--end">
            <form method="post" action="<?php echo $self; // phpcs:ignore ?>"><?php echo $csrf; // phpcs:ignore ?><input type="hidden" name="do" value="done"><input type="hidden" name="task_id" value="<?php echo (int) $t->id; ?>"><button class="btn btn--ghost btn--sm" type="submit"><svg class="i"><use href="#i-check"/></svg> Done</button></form>
          </span>
        </li>
      <?php endforeach; ?>
    </ul>
  <?php endforeach; ?>
</section>

<section class="card reveal">
  <h3 class="card__title"><svg class="i"><use href="#i-plus"/></svg> Add a personal task</h3>
  <form method="post" action="<?php echo $self; // phpcs:ignore ?>" class="form" novalidate data-validate>
    <?php echo $csrf; // phpcs:ignore ?><input type="hidden" name="do" value="add">
    <div class="form-grid">
      <label class="field"><span class="field__label">What</span><input class="input" name="note" required maxlength="500" placeholder="e.g. Prepare group quotation"><span class="field__error">Please write the task.</span></label>
      <label class="field"><span class="field__label">When</span><input class="input" type="datetime-local" name="due" required><span class="field__error">Choose a time.</span></label>
    </div>
    <p class="hint">For a task about a customer, open the lead and schedule it there, so it shows in their history.</p>
    <button class="btn btn--primary btn--sm" type="submit">Add task</button>
  </form>
</section>

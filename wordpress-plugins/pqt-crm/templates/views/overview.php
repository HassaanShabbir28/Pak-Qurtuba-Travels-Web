<?php
/**
 * Overview: who you are, what you can do, and recent activity.
 * Lead figures arrive in Step 2; until then no numbers are shown, so nothing here is invented.
 */
defined('ABSPATH') || exit;
$user  = pqt_crm_subject();
$role  = pqt_crm_user_role($user);
$roles = pqt_crm_roles();
$caps  = pqt_crm_caps();
$hour  = (int) wp_date('G');
$greet = $hour < 12 ? 'Good morning' : ($hour < 17 ? 'Good afternoon' : 'Good evening');
$team  = pqt_crm_subject_can('pqt_manage_team') ? pqt_crm_team_members() : [];
$recent = pqt_crm_subject_can('pqt_view_reports') ? pqt_crm_recent_activity(6) : pqt_crm_recent_activity(6, $user->ID);
?>
<section class="hero reveal">
  <div>
    <p class="eyebrow"><?php echo esc_html(wp_date('l, j F Y')); ?></p>
    <h2 class="hero__title"><?php echo esc_html($greet . ', ' . ($user->first_name ?: $user->display_name)); ?></h2>
    <p class="hero__text">You are signed in as <strong><?php echo esc_html(pqt_crm_role_label($role)); ?></strong>. <?php echo esc_html(pqt_crm_role_desc($role)); ?></p>
  </div>
  <svg class="hero__art" viewBox="0 0 220 120" aria-hidden="true"><path class="hero__path" d="M10 100 C 60 20, 120 110, 170 40 S 210 20, 214 14"/><path class="hero__plane" d="M0 0l14 5-14 5 3-5z"/></svg>
</section>

<div class="grid grid--2">
  <section class="card reveal">
    <h3 class="card__title"><svg class="i"><use href="#i-lock"/></svg> Your access</h3>
    <ul class="access">
      <?php foreach ($caps as $cap => $text) : $ok = pqt_crm_subject_can($cap); ?>
        <li class="<?php echo $ok ? 'is-on' : 'is-off'; ?>">
          <span class="access__mark"><?php echo $ok ? '<svg class="i"><use href="#i-check"/></svg>' : '–'; ?></span><?php echo esc_html($text); ?>
        </li>
      <?php endforeach; ?>
    </ul>
  </section>

  <section class="card reveal">
    <h3 class="card__title"><svg class="i"><use href="#i-log"/></svg> <?php echo pqt_crm_subject_can('pqt_view_reports') ? 'Recent team activity' : 'Your recent activity'; ?></h3>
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

<?php if (pqt_crm_subject_can('pqt_manage_team')) : ?>
<section class="card reveal">
  <div class="card__head">
    <h3 class="card__title"><svg class="i"><use href="#i-users"/></svg> Team at a glance</h3>
    <a class="btn btn--ghost btn--sm" href="<?php echo esc_url(pqt_crm_url('team')); ?>">Manage team</a>
  </div>
  <div class="stats">
    <?php foreach ($roles as $slug => [$label]) :
      $n = count(array_filter($team, fn($u) => pqt_crm_user_role($u) === $slug && !get_user_meta($u->ID, 'pqt_disabled', true))); ?>
      <div class="stat"><span class="stat__num" data-count="<?php echo (int) $n; ?>"><?php echo (int) $n; ?></span><span class="stat__label"><?php echo esc_html($label); ?></span></div>
    <?php endforeach; ?>
  </div>
</section>
<?php endif; ?>

<section class="card card--soft reveal">
  <h3 class="card__title">What is coming in the next steps</h3>
  <ol class="steps">
    <li><strong>Leads</strong> from the website, chatbot and manual entry, with search and filters.</li>
    <li><strong>Working a lead:</strong> status, notes, calls and full history, with duplicate checks.</li>
    <li><strong>Assignment</strong> to team members, automatic or by hand, with notifications.</li>
    <li><strong>Dashboards</strong> for team members and admins, with reports.</li>
  </ol>
</section>

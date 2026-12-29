<?php
/**
 * Dashboard shell: sidebar, top bar, the page view and the CRM assistant.
 *
 * @var string     $page
 * @var string     $view
 * @var string     $title
 * @var array|null $notice [type, message]
 */
defined('ABSPATH') || exit;

$me    = pqt_crm_me();                // the person actually signed in: everything here is theirs
$role  = $me->role;
$pages = pqt_crm_pages();
include __DIR__ . '/head.php';

// What the assistant knows about: only the pages this person can open.
$first = preg_split('/\s+/', trim($me->display_name))[0] ?? $me->display_name;
$assistant = [
	'name'  => $first,
	'role'  => $role,
	'roleLabel' => pqt_crm_role_label($role),
	'page'  => $page,
	'pages' => [],
	'caps'  => [],
];
foreach ($pages as $slug => [$label, , $cap, , $desc, $in_menu]) {
	if (pqt_crm_can($cap) && $in_menu) $assistant['pages'][] = ['slug' => $slug, 'label' => $label, 'desc' => $desc, 'url' => pqt_crm_url($slug === 'overview' ? '' : $slug)];
}
foreach (pqt_crm_caps() as $cap => $text) if (pqt_crm_can($cap)) $assistant['caps'][] = $cap;
?>
<body class="crm">
<?php include __DIR__ . '/icons.php'; ?>
<a class="skip" href="#main">Skip to content</a>
<div class="app">
  <aside class="side" id="side" aria-label="CRM menu">
    <div class="side__top">
      <a class="side__brand" href="<?php echo esc_url(pqt_crm_url()); ?>">
        <img src="<?php echo esc_url(pqt_crm_theme_asset('img/brand/mark-96.webp')); ?>" alt="" width="36" height="36">
        <span><strong>Pak Qurtuba</strong><small>CRM</small></span>
      </a>
      <button class="side__close" type="button" data-side-close aria-label="Close menu"><svg class="i"><use href="#i-x"/></svg></button>
    </div>
    <nav class="nav">
      <?php foreach ($pages as $slug => [$label, $icon, $cap, , , $in_menu]) :
        if (!$in_menu || !pqt_crm_can($cap)) continue;
        $active = $slug === $page || (in_array($page, ['member', 'member-dashboard'], true) && $slug === 'team') || ($page === 'lead' && $slug === 'leads'); ?>
        <a class="nav__link<?php echo $active ? ' is-active' : ''; ?>" href="<?php echo esc_url(pqt_crm_url($slug === 'overview' ? '' : $slug)); ?>"<?php echo $active ? ' aria-current="page"' : ''; ?>>
          <svg class="i"><use href="#i-<?php echo esc_attr($icon); ?>"/></svg><span><?php echo esc_html($label); ?></span>
        </a>
      <?php endforeach; ?>
    </nav>
    <div class="side__foot">
      <a class="nav__link" href="<?php echo esc_url(home_url('/')); ?>" target="_blank" rel="noopener"><svg class="i"><use href="#i-globe"/></svg><span>View website</span></a>
    </div>
  </aside>
  <div class="side-scrim" data-side-close hidden></div>

  <div class="main">
    <header class="top">
      <button class="top__menu" type="button" data-side-open aria-controls="side" aria-label="Open menu"><svg class="i"><use href="#i-menu"/></svg></button>
      <h1 class="top__title"><?php echo esc_html($title); ?></h1>
      <div class="top__user">
        <span class="role-badge role-badge--<?php echo esc_attr($role); ?>"><?php echo esc_html(pqt_crm_role_label($role)); ?></span>
        <details class="menu">
          <summary class="menu__btn" aria-label="Account menu"><?php echo pqt_crm_avatar($me); // phpcs:ignore -- escaped inside ?></summary>
          <div class="menu__list">
            <p class="menu__name"><?php echo esc_html($me->display_name); ?><small><?php echo esc_html($me->email); ?></small></p>
            <a href="<?php echo esc_url(pqt_crm_url('account')); ?>">My account</a>
            <a href="<?php echo esc_url(pqt_crm_logout_url()); ?>">Sign out</a>
          </div>
        </details>
      </div>
    </header>

    <main class="content" id="main" tabindex="-1">
      <?php
      // One plain line under the title, so staff know what the page is for.
      $intros = [
        'overview'  => 'Your day at a glance: your leads, today\'s calls and what the team did recently.',
        'leads'     => 'Every customer enquiry. Open a lead to call, write notes and update progress. Use the Owner button to give a lead to someone.',
        'lead'      => 'Everything about one customer. Work from top to bottom: call, write a note, move the progress bar.',
        'tasks'     => 'Calls and follow-ups with a time. When a lead is given to you, a "contact the customer" call appears here. Your leads themselves are in Leads > My leads.',
        'inbox'     => 'WhatsApp, Messenger, Instagram and email chats will show here once those accounts are connected.',
        'discovery' => 'Posts where people ask online for Umrah, Hajj or tickets. Add one, answer it, and turn it into a lead.',
        'team'      => 'Everyone who uses the CRM, their role, and whether they can sign in.',
        'member'    => 'Change this person\'s role, reset their password, or deactivate them. Their open leads move to an Admin if they leave.',
        'bin'       => 'Removed team accounts. You can bring them back from here.',
        'activity'  => 'A record of who did what and when. Useful if something needs checking later.',
        'settings'  => 'Switches for automatic messages and lead sharing. Leave these as they are unless you are sure.',
        'account'   => 'Your own name, photo, email and password.',
      ];
      if (!empty($intros[$page])) : ?><p class="page-intro"><?php echo esc_html($intros[$page]); ?></p><?php endif; ?>
      <?php
      // Late calls: a short line on every page except My tasks itself, so nobody misses a waiting customer.
      $me_now = pqt_crm_me();
      if ($me_now && $page !== 'tasks' && pqt_crm_can('pqt_own_leads')) {
        global $wpdb;
        $late_n = (int) $wpdb->get_var($wpdb->prepare('SELECT COUNT(*) FROM ' . pqt_crm_table('crm_tasks') . " t JOIN " . pqt_crm_table('crm_leads') . " l ON l.id = t.lead_id WHERE t.owner_id = %d AND t.status = 'open' AND t.due_at < %s AND l.deleted_at IS NULL", $me_now->id, pqt_crm_now()));
        if ($late_n) : ?><a class="late-bar" href="<?php echo esc_url(pqt_crm_url('tasks')); ?>"><svg class="i" aria-hidden="true"><use href="#i-alert"/></svg> <?php echo esc_html($late_n === 1 ? '1 call is late. A customer is waiting.' : $late_n . ' calls are late. Customers are waiting.'); ?> <strong>Open My tasks</strong></a><?php endif;
      } ?>
      <?php if ($notice) : ?>
        <div class="notice notice--<?php echo esc_attr($notice[0]); ?> reveal" role="<?php echo $notice[0] === 'error' ? 'alert' : 'status'; ?>"><?php echo esc_html($notice[1]); ?></div>
      <?php endif; ?>
      <?php include __DIR__ . '/views/' . basename($view) . '.php'; ?>
    </main>
  </div>
</div>

<button class="ai-fab" type="button" data-ai-open aria-controls="ai" aria-expanded="false">
  <svg class="i"><use href="#i-spark"/></svg><span>CRM help</span>
</button>
<section class="ai" id="ai" aria-label="CRM assistant" hidden>
  <header class="ai__head">
    <span class="ai__avatar"><svg class="i"><use href="#i-spark"/></svg></span>
    <div><strong>CRM assistant</strong><small>Ask how to do anything here</small></div>
    <button type="button" data-ai-close aria-label="Close assistant"><svg class="i"><use href="#i-x"/></svg></button>
  </header>
  <div class="ai__log" data-ai-log aria-live="polite"></div>
  <div class="ai__chips" data-ai-chips></div>
  <form class="ai__form" data-ai-form>
    <label class="sr" for="ai-q">Your question</label>
    <input id="ai-q" class="input" type="text" placeholder="For example: how do I add a team member?" autocomplete="off" maxlength="200">
    <button class="btn btn--primary" type="submit" aria-label="Send"><svg class="i"><use href="#i-send"/></svg></button>
  </form>
</section>

<?php if (pqt_crm_is_post()) : ?><script>history.replaceState(null, "", location.pathname + location.search);</script><?php endif; ?>
<script>window.PQCRM = <?php echo wp_json_encode($assistant); ?>;</script>
<script src="<?php echo esc_url(pqt_crm_asset('crm.js')); ?>" defer></script>
</body>
</html>

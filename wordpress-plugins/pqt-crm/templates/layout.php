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

$user   = wp_get_current_user();      // who is signed in (top bar)
$role   = pqt_crm_user_role($user);
$viewed = pqt_crm_viewed_user();       // whose dashboard is shown, when viewing someone
$subj   = $viewed ?: $user;
$pages = pqt_crm_pages();
include __DIR__ . '/head.php';

// What the assistant knows about: only the pages this person can open.
$assistant = [
	'name'  => $user->first_name ?: $user->display_name,
	'role'  => $role,
	'roleLabel' => pqt_crm_role_label($role),
	'page'  => $page,
	'pages' => [],
	'caps'  => [],
];
foreach ($pages as $slug => [$label, , $cap, , $desc, $in_menu]) {
	if (pqt_crm_subject_can($cap) && $in_menu) $assistant['pages'][] = ['slug' => $slug, 'label' => $label, 'desc' => $desc, 'url' => pqt_crm_url($slug === 'overview' ? '' : $slug)];
}
foreach (pqt_crm_caps() as $cap => $text) if (pqt_crm_subject_can($cap)) $assistant['caps'][] = $cap;
?>
<body class="crm<?php echo $viewed ? ' is-viewing' : ''; ?>">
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
        if (!$in_menu || !pqt_crm_subject_can($cap)) continue;
        $active = $slug === $page || ($page === 'member' && $slug === 'team'); ?>
        <a class="nav__link<?php echo $active ? ' is-active' : ''; ?>" href="<?php echo esc_url(pqt_crm_url($slug === 'overview' ? '' : $slug)); ?>"<?php echo $active ? ' aria-current="page"' : ''; ?>>
          <svg class="i"><use href="#i-<?php echo esc_attr($icon); ?>"/></svg><span><?php echo esc_html($label); ?></span>
        </a>
      <?php endforeach; ?>
    </nav>
    <div class="side__soon">
      <p class="side__soon-title">Coming next</p>
      <p>Leads, assignments, follow-ups and reports are being added step by step.</p>
    </div>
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
          <summary class="menu__btn" aria-label="Account menu"><?php echo pqt_crm_avatar($user); // phpcs:ignore -- escaped inside ?></summary>
          <div class="menu__list">
            <p class="menu__name"><?php echo esc_html($user->display_name); ?><small><?php echo esc_html($user->user_email); ?></small></p>
            <a href="<?php echo esc_url(pqt_crm_url('account')); ?>">My account</a>
            <a href="<?php echo esc_url(wp_nonce_url(pqt_crm_url('logout'), 'pqt_crm_logout')); ?>">Sign out</a>
          </div>
        </details>
      </div>
    </header>

    <?php if ($viewed) : ?>
      <div class="viewas" role="status">
        <?php echo pqt_crm_avatar($viewed); // phpcs:ignore ?>
        <span>Viewing <strong><?php echo esc_html($viewed->display_name); ?></strong>'s dashboard (<?php echo esc_html(pqt_crm_role_label(pqt_crm_user_role($viewed))); ?>). Read only: you are still signed in as yourself.</span>
        <a class="btn btn--sm btn--gold" href="<?php echo esc_url(pqt_crm_url('return')); ?>"><svg class="i"><use href="#i-arrow-left"/></svg> Return to my dashboard</a>
      </div>
    <?php endif; ?>
    <main class="content" id="main" tabindex="-1">
      <?php if ($notice) : ?>
        <div class="notice notice--<?php echo esc_attr($notice[0]); ?> reveal" role="<?php echo $notice[0] === 'error' ? 'alert' : 'status'; ?>"><?php echo esc_html($notice[1]); ?></div>
        <?php if (!empty($notice[2]['password'])) : ?>
          <div class="creds reveal">
            <p class="creds__title"><svg class="i"><use href="#i-key"/></svg> Sign-in details · shown once</p>
            <dl class="creds__list">
              <dt>Sign-in page</dt><dd><code><?php echo esc_html($notice[2]['url']); ?></code></dd>
              <dt>Username</dt><dd><code><?php echo esc_html($notice[2]['username']); ?></code></dd>
              <dt>Password</dt><dd><code data-secret><?php echo esc_html($notice[2]['password']); ?></code></dd>
            </dl>
            <button class="btn btn--sm btn--ghost" type="button" data-copy-creds>Copy details</button>
            <p class="hint">Share privately (in person or a direct message). After you leave this page the password cannot be shown again, only replaced.</p>
          </div>
        <?php endif; ?>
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

<script>window.PQCRM = <?php echo wp_json_encode($assistant); ?>;</script>
<script src="<?php echo esc_url(pqt_crm_asset('crm.js')); ?>" defer></script>
</body>
</html>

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

$user  = wp_get_current_user();
$role  = pqt_crm_user_role($user);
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
foreach ($pages as $slug => [$label, , $cap, , $desc]) {
	if (current_user_can($cap)) $assistant['pages'][] = ['slug' => $slug, 'label' => $label, 'desc' => $desc, 'url' => pqt_crm_url($slug === 'overview' ? '' : $slug)];
}
foreach (pqt_crm_caps() as $cap => $text) if (current_user_can($cap)) $assistant['caps'][] = $cap;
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
      <?php foreach ($pages as $slug => [$label, $icon, $cap]) :
        if (!current_user_can($cap)) continue; ?>
        <a class="nav__link<?php echo $slug === $page ? ' is-active' : ''; ?>" href="<?php echo esc_url(pqt_crm_url($slug === 'overview' ? '' : $slug)); ?>"<?php echo $slug === $page ? ' aria-current="page"' : ''; ?>>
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
          <summary class="avatar" aria-label="Account menu"><?php echo esc_html(pqt_crm_initials($user->display_name)); ?></summary>
          <div class="menu__list">
            <p class="menu__name"><?php echo esc_html($user->display_name); ?><small><?php echo esc_html($user->user_email); ?></small></p>
            <a href="<?php echo esc_url(pqt_crm_url('account')); ?>">My account</a>
            <a href="<?php echo esc_url(wp_nonce_url(pqt_crm_url('logout'), 'pqt_crm_logout')); ?>">Sign out</a>
          </div>
        </details>
      </div>
    </header>

    <main class="content" id="main" tabindex="-1">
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

<script>window.PQCRM = <?php echo wp_json_encode($assistant); ?>;</script>
<script src="<?php echo esc_url(pqt_crm_asset('crm.js')); ?>" defer></script>
</body>
</html>

<?php
/**
 * Shared opening of the signed-out pages (brand panel on the left).
 *
 * @var string $title
 * @var string $tag   line shown on the brand panel
 */
defined('ABSPATH') || exit;
include __DIR__ . '/head.php';
?>
<body class="crm-auth">
<main class="auth">
  <section class="auth__brand" aria-hidden="true">
    <img class="auth__logo" src="<?php echo esc_url(pqt_crm_theme_asset('img/brand/lockup-640.webp')); ?>" alt="" width="320" height="259">
    <p class="auth__tag"><?php echo esc_html($tag); ?></p>
    <svg class="auth__route" viewBox="0 0 600 140" preserveAspectRatio="none"><path class="auth__path" d="M10 120 C 140 20, 260 140, 390 60 S 540 20, 590 16"/><circle class="auth__dot auth__dot--a" cx="10" cy="120" r="5"/><circle class="auth__dot auth__dot--b" cx="590" cy="16" r="5"/></svg>
    <p class="auth__small">Private system for the Pak Qurtuba Travels team.</p>
  </section>
  <section class="auth__panel">

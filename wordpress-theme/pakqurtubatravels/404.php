<?php
/**
 * 404 page. Texts: Theme Options > 404 Page. Popular links: Appearance > Menus > "404 page: Popular pages".
 *
 * @package PakQurtubaTravels
 */
defined('ABSPATH') || exit;
get_header();
$b1 = pq_opt('error_button', ['url' => '/', 'title' => 'Back to the homepage', 'target' => '']);
$b2 = pq_opt('error_button_2', ['url' => '{whatsapp}', 'title' => 'Ask us on WhatsApp', 'target' => '_blank']);
?>
<section class="error-page">
  <div class="container error-page__inner">
    <div class="error-page__art" aria-hidden="true">
      <svg viewBox="0 0 240 120" class="error-page__path">
        <path d="M10 100 C 70 10, 170 10, 230 100" fill="none" stroke="currentColor" stroke-width="2" stroke-dasharray="6 8"/>
      </svg>
      <svg class="icon error-page__plane"><use href="#i-plane"/></svg>
    </div>
    <p class="eyebrow"><?php pq_h(pq_opt('error_eyebrow', 'Error 404')); ?></p>
    <h1><?php pq_h(pq_opt('error_title', 'This page has <em>not landed yet</em>')); ?></h1>
    <p class="lead"><?php pq_h(pq_opt('error_text', 'The link may be old or mistyped. Try one of the pages below, or message us and we will point you the right way.')); ?></p>
    <div class="error-page__actions">
      <a class="btn btn--lg"<?php pq_link_attrs($b1); ?>><?php pq_link_title($b1); ?></a>
      <a class="btn btn--ghost btn--lg"<?php pq_link_attrs($b2); ?>><svg class="icon icon--fill" aria-hidden="true"><use href="#i-whatsapp"/></svg><?php pq_link_title($b2); ?></a>
    </div>
    <nav class="error-page__links" aria-label="Popular pages">
      <?php pq_menu_links('error_links'); ?>
    </nav>
  </div>
</section>
<?php
get_footer();

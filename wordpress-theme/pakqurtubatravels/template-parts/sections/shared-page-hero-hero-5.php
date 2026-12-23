<?php
/**
 * Section template. Used by: holiday-packages:hero, hotel-reservations:hero, transportation:hero.
 * Markup is identical to the approved static design. Content comes from ACF fields
 * named {prefix}_{field}; $a holds the section's id attributes.
 *
 * @package PakQurtubaTravels
 */
defined('ABSPATH') || exit;
$prefix = $args['prefix'];
$p = $prefix . '_';
$a = $args['a'] ?? [];
if (!pq_section_on($prefix)) return;
?>
<section class="<?php echo esc_attr($a['a0']); ?>">
  <div class="page-hero__media">
    <?php pq_picture(pq_f($p, 'image'), ['sizes' => '100vw', 'loading' => 'eager', 'fetchpriority' => 'high']); ?>
  </div>
  <div class="container page-hero__inner">
    <?php pq_breadcrumbs(); ?>
    <h1><?php pq_h(pq_f($p, 'title')); ?></h1>
    <p class="lead"><?php pq_h(pq_f($p, 'intro')); ?></p>
    <div class="page-hero__actions">
      <a class="btn btn--gold btn--lg"<?php pq_link_attrs(pq_f($p, 'button')); ?>><?php pq_link_title(pq_f($p, 'button')); ?></a>
      <a class="btn btn--whatsapp btn--lg"<?php pq_link_attrs(pq_f($p, 'button_2')); ?>><svg class="icon icon--fill" aria-hidden="true"><use href="#i-whatsapp"/></svg> <?php pq_link_title(pq_f($p, 'button_2')); ?></a>
    </div>
  </div>
</section>

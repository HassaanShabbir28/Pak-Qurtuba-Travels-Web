<?php
/**
 * Section template. Used by: holiday-packages:holiday_enquiry, hotel-reservations:hotel_enquiry, transportation:transport_enquiry.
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
<section class="<?php echo esc_attr($a['a0']); ?>" id="<?php echo esc_attr($a['a1']); ?>" aria-labelledby="<?php echo esc_attr($a['a2']); ?>">
  <div class="container layout-aside">
    <div>
      <div class="section-head" data-reveal>
        <p class="eyebrow"><?php pq_h(pq_f($p, 'eyebrow')); ?></p>
        <h2 id="<?php echo esc_attr($a['a3']); ?>"><?php pq_h(pq_f($p, 'title')); ?></h2>
        <p class="lead"><?php pq_h(pq_f($p, 'intro')); ?></p>
      </div>
      <?php pq_form(pq_f($p, 'form'), ['p' => $a['a4'], 'subject' => pq_f($p, 'form_subject')]); ?>
    </div>
    <aside class="layout-aside__side side-card side-card--dark">
      <h3><?php pq_h(pq_f($p, 'heading')); ?></h3>
      <p><?php pq_h(pq_f($p, 'text')); ?></p>
      <div class="contact-lines">
        <a<?php pq_link_attrs(pq_f($p, 'link')); ?>><svg class="icon" aria-hidden="true"><use href="#i-phone"/></svg> <?php pq_link_title(pq_f($p, 'link')); ?></a>
        <a<?php pq_link_attrs(pq_f($p, 'link_2')); ?>><svg class="icon icon--fill" aria-hidden="true"><use href="#i-whatsapp"/></svg> <?php pq_link_title(pq_f($p, 'link_2')); ?></a>
        <span><svg class="icon" aria-hidden="true"><use href="#i-clock"/></svg> <?php pq_h(pq_f($p, 'text_2')); ?></span>
      </div>
      <p><?php pq_h(pq_f($p, 'text_3')); ?></p>
    </aside>
  </div>
</section>

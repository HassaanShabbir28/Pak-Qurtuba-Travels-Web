<?php
/**
 * Section template. Used by: international-flights:request_flight_quote.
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
<section class="<?php echo esc_attr($a['a0']); ?>" id="<?php echo esc_attr($a['a1']); ?>">
  <div class="container layout-aside">
    <?php pq_form(pq_f($p, 'form'), ['p' => $a['a2'], 'heading' => pq_f($p, 'form_heading'), 'subject' => pq_f($p, 'form_subject')]); ?>
    <aside class="layout-aside__side side-card side-card--dark">
      <h2><?php pq_h(pq_f($p, 'title')); ?></h2>
      <p><?php pq_h(pq_f($p, 'text')); ?></p>
      <ul class="contact-lines">
        <li><a<?php pq_link_attrs(pq_f($p, 'item')); ?>><svg class="icon" aria-hidden="true"><use href="#i-phone"/></svg> <?php pq_link_title(pq_f($p, 'item')); ?></a></li>
        <li><a<?php pq_link_attrs(pq_f($p, 'item_2')); ?>><svg class="icon icon--fill" aria-hidden="true"><use href="#i-whatsapp"/></svg> <?php pq_link_title(pq_f($p, 'item_2')); ?></a></li>
        <li><a<?php pq_link_attrs(pq_f($p, 'item_3')); ?>><svg class="icon" aria-hidden="true"><use href="#i-mail"/></svg> <?php pq_link_title(pq_f($p, 'item_3')); ?></a></li>
        <li><span><svg class="icon" aria-hidden="true"><use href="#i-clock"/></svg> <?php pq_h(pq_f($p, 'item_4')); ?></span></li>
      </ul>
      <p><?php pq_h(pq_f($p, 'text_2')); ?></p>
    </aside>
  </div>
</section>

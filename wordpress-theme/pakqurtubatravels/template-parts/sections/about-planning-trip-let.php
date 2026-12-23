<?php
/**
 * Section template. Used by: about:planning_trip_let.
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
<section class="<?php echo esc_attr($a['a0']); ?>" aria-label="Contact Pak Qurtuba Travels">
  <div class="container">
    <div class="cta-band" data-reveal>
      <div>
        <h2><?php pq_h(pq_f($p, 'title')); ?></h2>
        <p><?php pq_h(pq_f($p, 'text')); ?></p>
      </div>
      <div class="cta-band__actions">
        <a class="btn btn--gold"<?php pq_link_attrs(pq_f($p, 'button')); ?>><?php pq_link_title(pq_f($p, 'button')); ?></a>
        <a class="btn btn--whatsapp"<?php pq_link_attrs(pq_f($p, 'button_2')); ?>><svg class="icon icon--fill" aria-hidden="true"><use href="#i-whatsapp"/></svg><?php pq_link_title(pq_f($p, 'button_2')); ?></a>
        <a class="btn btn--ghost-light"<?php pq_link_attrs(pq_f($p, 'button_3')); ?>><svg class="icon" aria-hidden="true"><use href="#i-phone"/></svg><?php pq_link_title(pq_f($p, 'button_3')); ?></a>
      </div>
    </div>
  </div>
</section>

<?php
/**
 * Section template. Used by: blog:ready_plan_trip.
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
<section class="<?php echo esc_attr($a['a0']); ?>" aria-labelledby="<?php echo esc_attr($a['a1']); ?>">
  <div class="container">
    <div class="cta-band" data-reveal>
      <div>
        <h2 id="<?php echo esc_attr($a['a2']); ?>"><?php pq_h(pq_f($p, 'title')); ?></h2>
        <p><?php pq_h(pq_f($p, 'text')); ?></p>
      </div>
      <div class="cta-band__actions">
        <a class="btn btn--whatsapp"<?php pq_link_attrs(pq_f($p, 'button')); ?>><svg class="icon icon--fill" aria-hidden="true"><use href="#i-whatsapp"/></svg> <?php pq_link_title(pq_f($p, 'button')); ?></a>
        <a class="btn btn--gold"<?php pq_link_attrs(pq_f($p, 'button_2')); ?>><?php pq_link_title(pq_f($p, 'button_2')); ?></a>
      </div>
    </div>
  </div>
</section>

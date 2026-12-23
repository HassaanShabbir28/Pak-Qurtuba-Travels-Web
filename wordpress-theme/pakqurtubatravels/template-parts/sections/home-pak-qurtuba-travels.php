<?php
/**
 * Section template. Used by: home:pak_qurtuba_travels.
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
<section class="<?php echo esc_attr($a['a0']); ?>" aria-label="Pak Qurtuba Travels at a glance">
  <div class="container">
    <ul class="facts__list" role="list" data-module="counters">
      <li class="fact" data-reveal>
        <span class="fact__value" data-count="2002" data-count-from="1990"><?php pq_h(pq_f($p, 'fact_value')); ?></span>
        <span class="fact__label"><?php pq_h(pq_f($p, 'fact_label')); ?></span>
      </li>
      <li class="fact" data-reveal style="--reveal-delay:80ms">
        <span class="fact__value"><span data-count="24"><?php pq_h(pq_f($p, 'text')); ?></span><small><?php pq_h(pq_f($p, 'note')); ?></small></span>
        <span class="fact__label"><?php pq_h(pq_f($p, 'fact_label_2')); ?></span>
      </li>
      <li class="fact" data-reveal style="--reveal-delay:160ms">
        <span class="fact__value"><span data-count="5"><?php pq_h(pq_f($p, 'text_2')); ?></span><small><?php pq_h(pq_f($p, 'note_2')); ?></small></span>
        <span class="fact__label"><?php pq_h(pq_f($p, 'fact_label_3')); ?></span>
      </li>
      <li class="fact" data-reveal style="--reveal-delay:240ms">
        <span class="fact__value"><span data-count="9"><?php pq_h(pq_f($p, 'text_3')); ?></span><small><?php pq_h(pq_f($p, 'note_3')); ?></small></span>
        <span class="fact__label"><?php pq_h(pq_f($p, 'fact_label_4')); ?></span>
      </li>
    </ul>
  </div>
</section>

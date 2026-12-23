<?php
/**
 * Section template. Used by: international-flights:good_know.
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
  <div class="container">
    <div class="section-head" data-reveal>
      <p class="eyebrow"><?php pq_h(pq_f($p, 'eyebrow')); ?></p>
      <h2><?php pq_h(pq_f($p, 'title')); ?></h2>
    </div>
    <div class="info-cols" data-reveal>
      <div class="info-col">
        <h3><?php pq_h(pq_f($p, 'heading')); ?></h3>
        <p><?php pq_h(pq_f($p, 'text')); ?></p>
        <p><?php pq_h(pq_f($p, 'text_2')); ?></p>
      </div>
      <div class="info-col">
        <h3><?php pq_h(pq_f($p, 'heading_2')); ?></h3>
        <p><?php pq_h(pq_f($p, 'text_3')); ?></p>
      </div>
      <div class="info-col">
        <h3><?php pq_h(pq_f($p, 'heading_3')); ?></h3>
        <p><?php pq_h(pq_f($p, 'text_4')); ?></p>
      </div>
    </div>
  </div>
</section>

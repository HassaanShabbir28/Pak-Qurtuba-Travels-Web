<?php
/**
 * Section template. Used by: holiday-packages:included.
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
  <div class="container layout-aside">
    <div data-reveal>
      <p class="eyebrow"><?php pq_h(pq_f($p, 'eyebrow')); ?></p>
      <h2 id="<?php echo esc_attr($a['a2']); ?>"><?php pq_h(pq_f($p, 'title')); ?></h2>
      <ul class="ticks ticks--cols">
        <?php foreach (pq_rows(pq_f($p, 'items')) as $i => $row) : ?>
        <li><svg class="icon" aria-hidden="true"><use href="#i-check"/></svg> <?php pq_h($row['item']); ?></li><?php endforeach; ?>
      </ul>
      <p><?php pq_h(pq_f($p, 'text')); ?></p>
    </div>
    <aside class="layout-aside__side side-card" data-reveal>
      <h3><?php pq_h(pq_f($p, 'heading')); ?></h3>
      <dl class="seasons">
        <dt><?php pq_h(pq_f($p, 'term')); ?></dt><dd><?php pq_h(pq_f($p, 'detail')); ?></dd>
        <dt><?php pq_h(pq_f($p, 'term_2')); ?></dt><dd><?php pq_h(pq_f($p, 'detail_2')); ?></dd>
        <dt><?php pq_h(pq_f($p, 'term_3')); ?></dt><dd><?php pq_h(pq_f($p, 'detail_3')); ?></dd>
        <dt><?php pq_h(pq_f($p, 'term_4')); ?></dt><dd><?php pq_h(pq_f($p, 'detail_4')); ?></dd>
        <dt><?php pq_h(pq_f($p, 'term_5')); ?></dt><dd><?php pq_h(pq_f($p, 'detail_5')); ?></dd>
        <dt><?php pq_h(pq_f($p, 'term_6')); ?></dt><dd><?php pq_h(pq_f($p, 'detail_6')); ?></dd>
      </dl>
    </aside>
  </div>
</section>

<?php
/**
 * Section template. Used by: transportation:ziyarat.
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
    <div class="section-head section-head--split" data-reveal>
      <div>
        <p class="eyebrow"><?php pq_h(pq_f($p, 'eyebrow')); ?></p>
        <h2 id="<?php echo esc_attr($a['a2']); ?>"><?php pq_h(pq_f($p, 'title')); ?></h2>
      </div>
      <p class="lead"><?php pq_h(pq_f($p, 'intro')); ?></p>
    </div>
    <div class="ziyarat" data-reveal>
      <?php foreach (pq_rows(pq_f($p, 'columns')) as $i => $row) : ?>
      <div class="ziyarat__col">
        <h3><?php pq_h($row['heading']); ?></h3>
        <ul class="ticks">
          <?php foreach (pq_rows($row['items']) as $i2 => $row2) : ?>
          <li><svg class="icon" aria-hidden="true"><use href="#i-check"/></svg> <?php pq_h($row2['item']); ?></li><?php endforeach; ?>
        </ul>
      </div><?php endforeach; ?>
    </div>
  </div>
</section>
